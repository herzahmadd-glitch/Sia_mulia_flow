<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'produksi';
require_once __DIR__ . '/../../../../config/guard.php';
$pdo = getPDO();
$flash = flash();
$activeUser = function_exists('currentUser') ? currentUser() : ($user ?? null);

function generateNoPB(PDO $pdo): string {
    $prefix = 'PB-' . date('Ym') . '-';
    $stmt = $pdo->prepare("SELECT no_pb FROM pr_permintaan_bahan WHERE no_pb LIKE :prefix ORDER BY no_pb DESC LIMIT 1");
    $stmt->execute([':prefix' => $prefix . '%']);
    $last = $stmt->fetchColumn();
    $num = $last ? ((int) substr($last, -4)) + 1 : 1;
    return $prefix . str_pad((string) $num, 4, '0', STR_PAD_LEFT);
}

/**
 * Pastikan pemohon permintaan produksi memiliki identitas karyawan di Siklus Pengeluaran.
 * Jika akun belum dipetakan di pg_users, buat satu profil karyawan penghubung yang stabil.
 */
function getPurchaseRequesterId(PDO $pdo, array $activeUser): int {
    $username = trim((string)($_SESSION['sia_user']['username'] ?? ''));
    if ($username !== '') {
        $byUser = $pdo->prepare("SELECT e.employee_id
            FROM pg_users u
            JOIN pg_employees e ON e.employee_id = u.employee_id
            WHERE u.username = ? AND u.is_active IS TRUE AND e.is_active IS TRUE
            LIMIT 1");
        $byUser->execute([$username]);
        $employeeId = (int)$byUser->fetchColumn();
        if ($employeeId > 0) return $employeeId;
    }

    $name = trim((string)($activeUser['nama_lengkap'] ?? 'Produksi / PPIC'));
    if ($name === '') $name = 'Produksi / PPIC';

    $byName = $pdo->prepare('SELECT employee_id FROM pg_employees WHERE employee_name = ? AND is_active IS TRUE ORDER BY employee_id LIMIT 1');
    $byName->execute([$name]);
    $employeeId = (int)$byName->fetchColumn();
    if ($employeeId > 0) return $employeeId;

    $userId = max(1, (int)($activeUser['id_user'] ?? 1));
    $employeeCode = 'PROD-USER-' . str_pad((string)$userId, 6, '0', STR_PAD_LEFT);
    $create = $pdo->prepare("INSERT INTO pg_employees (employee_code, employee_name, position_name, is_active)
        VALUES (?, ?, 'Produksi / PPIC', 1)
        ON CONFLICT (employee_code) DO UPDATE SET employee_name = EXCLUDED.employee_name, is_active = TRUE");
    $create->execute([$employeeCode, $name]);

    $find = $pdo->prepare('SELECT employee_id FROM pg_employees WHERE employee_code = ? LIMIT 1');
    $find->execute([$employeeCode]);
    $employeeId = (int)$find->fetchColumn();
    if ($employeeId <= 0) throw new RuntimeException('Tidak dapat menautkan pemohon Produksi ke data karyawan Siklus Pengeluaran.');
    return $employeeId;
}

function generateAutoPRNumber(PDO $pdo): string {
    // Suffix acak membuat nomor tetap unik meskipun beberapa permintaan dibuat berdekatan.
    return 'PR-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $action = $_POST['action'] ?? '';
        $uid = (int) ($activeUser['id_user'] ?? ($user['id_user'] ?? 0));
        if ($uid <= 0) {
            throw new RuntimeException('Pengguna aktif belum diatur di database.');
        }

        if ($action === 'create_pb') {
            $noPerintah = trim($_POST['no_perintah'] ?? '');
            if ($noPerintah === '') {
                throw new RuntimeException('Pilih perintah produksi terlebih dahulu.');
            }

            $pdo->beginTransaction();

            // Ambil qty_rencana & id_bom langsung dari perintah produksi secara otomatis
            $stmtPrd = $pdo->prepare("SELECT id_bom, qty_rencana FROM pr_perintah_produksi WHERE no_perintah = :prd");
            $stmtPrd->execute([':prd' => $noPerintah]);
            $prd = $stmtPrd->fetch();
            if (!$prd) {
                throw new RuntimeException('Perintah produksi tidak ditemukan.');
            }

            // Jika form mengirim pengali manual > 1 gunakan itu, jika tidak otomatis pakai qty_rencana
            $inputBatch = (float) ($_POST['jumlah_batch'] ?? 0);
            $batchMultiplier = $inputBatch > 0 ? $inputBatch : max(1, (float) $prd['qty_rencana']);

            $noPb = generateNoPB($pdo);
            $stmt = $pdo->prepare("INSERT INTO pr_permintaan_bahan (no_pb, tanggal, no_perintah, id_user_produksi) VALUES (:pb, CURRENT_DATE, :prd, :uid)");
            $stmt->execute([':pb' => $noPb, ':prd' => $noPerintah, ':uid' => $uid]);

            $bomItems = $pdo->prepare("
                SELECT db.id_bahan, db.qty_per_batch, b.nama_bahan, b.satuan
                FROM pr_detail_bom db
                JOIN pr_bahan_baku b ON b.id_bahan = db.id_bahan
                WHERE db.id_bom = :bom
                ORDER BY db.id_detail
            ");
            $bomItems->execute([':bom' => $prd['id_bom']]);
            $items = $bomItems->fetchAll(PDO::FETCH_ASSOC);
            if (!$items) {
                throw new RuntimeException('BOM pada perintah produksi ini belum memiliki rincian bahan.');
            }

            $insDet = $pdo->prepare("INSERT INTO pr_detail_permintaan_bahan (no_pb, id_bahan, qty_diminta) VALUES (:pb, :bhn, :qty)");
            $stockLock = $pdo->prepare("SELECT stok_saat_ini FROM pr_bahan_baku WHERE id_bahan = ? FOR UPDATE");
            $pendingQuery = $pdo->prepare("SELECT COALESCE(SUM(GREATEST(d.qty_diminta - COALESCE(d.qty_dikeluarkan, 0), 0)), 0)
                FROM pr_detail_permintaan_bahan d
                JOIN pr_permintaan_bahan pb ON pb.no_pb = d.no_pb
                WHERE d.id_bahan = ? AND pb.status_pb = 'Diajukan' AND pb.no_pb <> ?");
            $mappingQuery = $pdo->prepare("SELECT m.id_sumber, m.faktor_konversi, i.item_name, i.unit
                FROM sia_pemetaan_persediaan m
                JOIN pg_items i ON i.item_id = CAST(m.id_sumber AS INTEGER) AND i.is_active IS TRUE
                WHERE m.jenis_integrasi = 'PEMBELIAN_KE_PRODUKSI'
                  AND m.id_tujuan = ? AND m.aktif IS TRUE
                LIMIT 1");

            $shortagesForPR = [];
            foreach ($items as $item) {
                $qtyDiminta = round((float)$item['qty_per_batch'] * $batchMultiplier, 2);
                if ($qtyDiminta <= 0) continue;
                $insDet->execute([':pb' => $noPb, ':bhn' => $item['id_bahan'], ':qty' => $qtyDiminta]);

                // Perhitungan kebutuhan beli mempertimbangkan stok fisik dikurangi PB lain yang masih menunggu gudang.
                $stockLock->execute([$item['id_bahan']]);
                $stokFisik = $stockLock->fetchColumn();
                if ($stokFisik === false) throw new RuntimeException('Master bahan ' . $item['nama_bahan'] . ' tidak ditemukan.');
                $pendingQuery->execute([$item['id_bahan'], $noPb]);
                $qtySudahDiminta = (float)$pendingQuery->fetchColumn();
                $stokTersedia = max(0, (float)$stokFisik - $qtySudahDiminta);
                $qtyKurang = max(0, round($qtyDiminta - $stokTersedia, 3));

                if ($qtyKurang > 0.0001) {
                    $mappingQuery->execute([$item['id_bahan']]);
                    $mapping = $mappingQuery->fetch(PDO::FETCH_ASSOC);
                    if (!$mapping) {
                        throw new RuntimeException('Bahan ' . $item['nama_bahan'] . ' kekurangan ' . formatQuantity($qtyKurang) . ' ' . $item['satuan'] . ', tetapi belum dipetakan ke Item Siklus Pengeluaran. Buka menu Integrasi Persediaan dan buat pemetaan Pengeluaran → Produksi terlebih dahulu.');
                    }
                    $factor = (float)$mapping['faktor_konversi'];
                    if ($factor <= 0) throw new RuntimeException('Faktor konversi untuk bahan ' . $item['nama_bahan'] . ' tidak valid.');
                    // Faktor = unit Produksi per 1 unit item Pengeluaran; pembelian dibulatkan ke atas 3 desimal.
                    $qtyPurchase = ceil((($qtyKurang / $factor) * 1000) - 0.0000001) / 1000;
                    $shortagesForPR[] = [
                        'item_id' => (int)$mapping['id_sumber'],
                        'item_name' => (string)$mapping['item_name'],
                        'unit' => (string)$mapping['unit'],
                        'quantity' => $qtyPurchase,
                        'material_name' => (string)$item['nama_bahan'],
                        'material_qty' => $qtyKurang,
                        'material_unit' => (string)$item['satuan'],
                        'factor' => $factor,
                    ];
                }
            }

            $prNumber = null;
            if ($shortagesForPR) {
                $requesterId = getPurchaseRequesterId($pdo, $activeUser ?: []);
                $prNumber = generateAutoPRNumber($pdo);
                $purpose = 'Pengadaan otomatis atas kekurangan bahan dari Siklus Produksi. Referensi PB: ' . $noPb . '; Perintah Produksi: ' . $noPerintah . '; kebutuhan: ' . $prd['qty_rencana'] . ' unit rencana.';
                $createPR = $pdo->prepare("INSERT INTO pg_purchase_requisitions
                    (pr_number, request_date, requested_by, department, purpose, status)
                    VALUES (?, CURRENT_DATE, ?, 'Produksi', ?, 'DIAJUKAN')
                    RETURNING pr_id");
                $createPR->execute([$prNumber, $requesterId, $purpose]);
                $prId = (int)$createPR->fetchColumn();
                $createPRDetail = $pdo->prepare("INSERT INTO pg_purchase_requisition_details
                    (pr_id, item_id, quantity, needed_date, notes) VALUES (?, ?, ?, NULL, ?)");
                foreach ($shortagesForPR as $shortage) {
                    $notes = 'Kekurangan ' . $shortage['material_name'] . ': ' . formatQuantity($shortage['material_qty']) . ' ' . $shortage['material_unit'] . ' untuk PB ' . $noPb . ' (faktor konversi ' . rtrim(rtrim(number_format($shortage['factor'], 6, '.', ''), '0'), '.') . ').';
                    $createPRDetail->execute([$prId, $shortage['item_id'], $shortage['quantity'], $notes]);
                }
            }

            $pdo->commit();
            if ($prNumber) {
                flash("Permintaan bahan {$noPb} berhasil dibuat. Kekurangan stok otomatis dikirim ke Purchase Requisition {$prNumber} (status Diajukan) pada Siklus Pengeluaran.");
            } else {
                flash("Permintaan bahan {$noPb} berhasil dibuat. Stok tersedia masih mencukupi, sehingga Purchase Requisition tidak diperlukan.");
            }

        } elseif ($action === 'keluarkan_gudang') {
            $noPb = trim($_POST['no_pb'] ?? '');
            if ($noPb === '') throw new RuntimeException('Nomor permintaan bahan wajib diisi.');
            $pdo->beginTransaction();

            $lockPb = $pdo->prepare("SELECT status_pb, no_perintah FROM pr_permintaan_bahan WHERE no_pb=? FOR UPDATE");
            $lockPb->execute([$noPb]);
            $pbHeader = $lockPb->fetch(PDO::FETCH_ASSOC);
            if (!$pbHeader || $pbHeader['status_pb'] !== 'Diajukan') {
                throw new RuntimeException('Permintaan bahan tidak ditemukan atau sudah diproses. Pengeluaran stok hanya boleh sekali.');
            }

            $stmtDet = $pdo->prepare("
                SELECT d.id_bahan, d.qty_diminta, b.*
                FROM pr_detail_permintaan_bahan d
                JOIN pr_bahan_baku b ON b.id_bahan = d.id_bahan
                WHERE d.no_pb = :pb
                FOR UPDATE
            ");
            $stmtDet->execute([':pb' => $noPb]);
            $detItems = $stmtDet->fetchAll();

            if (!$detItems) {
                throw new RuntimeException('Rincian permintaan bahan tidak ditemukan.');
            }

            $updStok = $pdo->prepare("UPDATE pr_bahan_baku SET stok_saat_ini = stok_saat_ini - :qty WHERE id_bahan = :bhn");
            $insMutasi = $pdo->prepare("
                INSERT INTO pr_mutasi_stok (tanggal, jenis_item, id_item, jenis_mutasi, qty, no_referensi, id_user, nilai_mutasi)
                VALUES (NOW(), 'Bahan', :bhn, 'Keluar', :qty, :ref, :uid, :nilai)
            ");

            $peringatanStok = [];

            foreach ($detItems as $item) {
                $qtyKeluar = (float) $item['qty_diminta'];
                $stokAda   = (float) ($item['stok_saat_ini'] ?? 0);
                $stokMin   = (float) ($item['stok_minimum'] ?? 0);

                if ($stokAda < $qtyKeluar) {
                    throw new RuntimeException("Stok {$item['nama_bahan']} tidak mencukupi (tersedia: {$stokAda}, diminta: {$qtyKeluar}).");
                }

                // 1. Potong stok bahan baku
                $updStok->execute([':qty' => $qtyKeluar, ':bhn' => $item['id_bahan']]);
                $sisaStok = $stokAda - $qtyKeluar;

                // 2. Cek otomatis jika sisa stok menyentuh / di bawah stok minimum
                if ($sisaStok <= $stokMin) {
                    $peringatanStok[] = "{$item['nama_bahan']} (sisa {$sisaStok}, min {$stokMin})";
                }

                // 3. Catat ke kartu stok / pr_mutasi_stok
                $cekMutasi = $pdo->prepare("SELECT 1 FROM pr_mutasi_stok WHERE no_referensi = :ref AND id_item = :bhn AND jenis_mutasi = 'Keluar'");
                $cekMutasi->execute([':ref' => $noPb, ':bhn' => $item['id_bahan']]);
                if (!$cekMutasi->fetchColumn()) {
                    $harga = (float) ($item['harga_rata_rata'] ?? $item['harga_satuan'] ?? $item['harga_per_satuan'] ?? $item['harga_beli'] ?? $item['harga'] ?? 0);
                    $nilaiMutasi = round($qtyKeluar * $harga, 2);
                    if ($nilaiMutasi <= 0) throw new RuntimeException('Harga rata-rata bahan ' . $item['nama_bahan'] . ' belum valid; biaya BB tidak dapat dibentuk.');
                    $insMutasi->execute([
                        ':bhn'   => $item['id_bahan'],
                        ':qty'   => $qtyKeluar,
                        ':ref'   => $noPb,
                        ':uid'   => $uid,
                        ':nilai' => $nilaiMutasi
                    ]);

                    // Bahan yang dikeluarkan langsung dibebankan ke perintah produksi.
                    $costIns = $pdo->prepare("INSERT INTO pr_biaya_produksi
                        (no_perintah, jenis_biaya, keterangan, jumlah_biaya, tanggal_catat, id_user_akuntansi)
                        VALUES (?, 'BB', ?, ?, CURRENT_DATE, ?) RETURNING id_biaya");
                    $costIns->execute([$pbHeader['no_perintah'], 'Pemakaian bahan ' . $noPb . ' / ' . $item['id_bahan'], $nilaiMutasi, $uid]);
                    $costId = (int)$costIns->fetchColumn();
                    $auditCost = $pdo->prepare("INSERT INTO sia_integrasi_bb_produksi (no_pb, id_bahan, id_biaya, no_perintah, nilai_bb) VALUES (?,?,?,?,?)");
                    $auditCost->execute([$noPb, $item['id_bahan'], $costId, $pbHeader['no_perintah'], $nilaiMutasi]);
                }
            }

            $pdo->prepare("UPDATE pr_detail_permintaan_bahan SET qty_dikeluarkan = qty_diminta WHERE no_pb = :pb")
                ->execute([':pb' => $noPb]);

            $pdo->prepare("UPDATE pr_permintaan_bahan SET status_pb = 'Dikeluarkan', id_user_gudang = :uid WHERE no_pb = :pb")
                ->execute([':uid' => $uid, ':pb' => $noPb]);

            $pdo->commit();

            if ($peringatanStok) {
                flash("Bahan {$noPb} dikeluarkan. PERINGATAN STOK MENIPIS: " . implode(', ', $peringatanStok) . "!", 'error');
            } else {
                flash("Bahan untuk {$noPb} berhasil dikeluarkan gudang, stok berkurang & kartu mutasi tercatat.");
            }

        } elseif ($action === 'tolak_pb') {
            $noPb = $_POST['no_pb'] ?? '';
            $stmt = $pdo->prepare("UPDATE pr_permintaan_bahan SET status_pb = 'Ditolak', id_user_gudang = :uid WHERE no_pb = :pb");
            $stmt->execute([':uid' => $uid, ':pb' => $noPb]);
            flash("Permintaan bahan {$noPb} ditolak.");
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash($e->getMessage(), 'error');
    }
    header('Location: index.php?page=permintaan-bahan');
    exit;
}

$activeOrders = $pdo->query("
    SELECT pp.no_perintah, pp.qty_rencana, j.nama_produk
    FROM pr_perintah_produksi pp
    JOIN pr_barang_jadi j ON j.id_barang = pp.id_barang
    WHERE pp.status_produksi IN ('Direncanakan', 'Berjalan', 'Produksi Ulang')
    ORDER BY pp.no_perintah DESC
")->fetchAll();

$pbList = $pdo->query("
    SELECT pb.*, j.nama_produk, pr.pr_number AS no_pr
    FROM pr_permintaan_bahan pb
    JOIN pr_perintah_produksi pp ON pp.no_perintah = pb.no_perintah
    JOIN pr_barang_jadi j ON j.id_barang = pp.id_barang
    LEFT JOIN pg_purchase_requisitions pr
      ON strpos(COALESCE(pr.purpose, ''), CONCAT('Referensi PB: ', pb.no_pb, ';')) > 0
    ORDER BY pb.tanggal DESC, pb.no_pb DESC
")->fetchAll();

$detailStmt = $pdo->query("
    SELECT d.*, b.nama_bahan, b.satuan, b.stok_saat_ini
    FROM pr_detail_permintaan_bahan d
    JOIN pr_bahan_baku b ON b.id_bahan = d.id_bahan
");
$detailsByPb = [];
foreach ($detailStmt->fetchAll() as $d) {
    $detailsByPb[$d['no_pb']][] = $d;
}
?>

<div class="welcome-row">
    <div>
        <p class="eyebrow">SIA MBR / MODUL PR-1</p>
        <h1>Permintaan & Pengeluaran Bahan Baku</h1>
        <p class="muted">Pengajuan bahan dihitung dari BOM. Jika stok tidak mencukupi, kekurangannya otomatis dikirim sebagai Purchase Requisition ke Siklus Pengeluaran.</p>
    </div>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= h($flash['message']) ?></div>
<?php endif; ?>

<section class="panel master-form-panel">
    <div class="panel-heading">
        <div>
            <h2>Buat Permintaan Bahan Baru</h2>
            <p>Sistem otomatis menghitung kebutuhan bahan dari BOM sesuai Qty Rencana Produksi.</p>
        </div>
    </div>
    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create_pb">
        <div class="form-grid">
            <label class="form-field">
                <span>No. Perintah Produksi Aktif</span>
                <select name="no_perintah" class="form-control" required>
                    <option value="">-- Pilih Perintah Produksi --</option>
                    <?php foreach ($activeOrders as $o): ?>
                        <option value="<?= h($o['no_perintah']) ?>"><?= h($o['no_perintah'] . ' - ' . $o['nama_produk'] . ' (Qty: ' . $o['qty_rencana'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-field">
                <span>Pengali Batch BOM (Opsional - kosongkan untuk otomatis sesuai Qty)</span>
                <input type="number" name="jumlah_batch" class="form-control" step="0.5" min="0" placeholder="Otomatis ikut Qty Perintah Produksi">
            </label>
        </div>
        <div class="form-actions">
            <button type="submit" class="button button-primary">+ Ajukan Permintaan Bahan</button>
        </div>
    </form>
</section>

<section class="panel table-panel">
    <div class="panel-heading">
        <div>
            <h2>Daftar Dokumen Permintaan Bahan</h2>
            <p>Jika stok kurang, nomor PR otomatis ditampilkan dan dapat diproses oleh bagian Pengeluaran. Gudang dapat mengeluarkan bahan setelah stok tersedia.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="master-table">
            <thead>
                <tr>
                    <th>No. PB</th>
                    <th>Tanggal</th>
                    <th>No. Perintah</th>
                    <th>Produk</th>
                    <th>Rincian Bahan Diminta</th>
                    <th>Referensi PR</th>
                    <th>Status</th>
                    <th>Aksi Gudang</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$pbList): ?>
                    <tr><td colspan="8" class="empty-cell">Belum ada dokumen permintaan bahan.</td></tr>
                <?php endif; ?>
                <?php foreach ($pbList as $pb): ?>
                    <tr>
                        <td class="table-strong"><?= h($pb['no_pb']) ?></td>
                        <td><?= h($pb['tanggal']) ?></td>
                        <td><?= h($pb['no_perintah']) ?></td>
                        <td><?= h($pb['nama_produk']) ?></td>
                        <td>
                            <?php foreach ($detailsByPb[$pb['no_pb']] ?? [] as $item): ?>
                                <div>• <?= h($item['nama_bahan']) ?>: <strong><?= formatQuantity($item['qty_diminta']) ?> <?= h($item['satuan']) ?></strong> <small class="muted">(Stok: <?= formatQuantity($item['stok_saat_ini']) ?>)</small></div>
                            <?php endforeach; ?>
                        </td>
                        <td>
                            <?php if (!empty($pb['no_pr'])): ?>
                                <strong><?= h($pb['no_pr']) ?></strong><br><small class="muted">Masuk ke Siklus Pengeluaran</small>
                            <?php else: ?>
                                <span class="muted">Tidak diperlukan (stok cukup)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php $cls = $pb['status_pb'] === 'Dikeluarkan' ? 'status-green' : ($pb['status_pb'] === 'Ditolak' ? 'status-amber' : 'status-blue'); ?>
                            <span class="status-pill <?= $cls ?>"><?= h($pb['status_pb']) ?></span>
                        </td>
                        <td>
                            <?php if ($pb['status_pb'] === 'Diajukan'): ?>
                                <div class="row-actions">
                                    <form method="post" class="inline-form">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="keluarkan_gudang">
                                        <input type="hidden" name="no_pb" value="<?= h($pb['no_pb']) ?>">
                                        <button type="submit" class="table-action">Keluarkan Bahan</button>
                                    </form>
                                    <form method="post" class="inline-form">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="tolak_pb">
                                        <input type="hidden" name="no_pb" value="<?= h($pb['no_pb']) ?>">
                                        <button type="submit" class="button button-danger" style="min-height:28px;padding:4px 8px;font-size:10px;">Tolak</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="muted">Selesai diproses</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>