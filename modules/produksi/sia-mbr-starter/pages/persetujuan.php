<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'produksi';
require_once __DIR__ . '/../../../../config/guard.php';
// Modul Persetujuan Transaksi Produksi (Manajer Produksi)
$pdo = getPDO();
$flash = flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $action = $_POST['action'] ?? '';
        $uid = (int) ($user['id_user'] ?? 0);

        if ($action === 'approve_pp' || $action === 'reject_pp') {
            $noPerintah = trim($_POST['no_perintah'] ?? '');
            if ($noPerintah === '') {
                throw new RuntimeException('Nomor perintah produksi tidak ditemukan.');
            }

            if ($action === 'approve_pp') {
                // Keputusan dicatat pada status_persetujuan. Trigger trg_pp_bu menjaga gerbang
                // Pemeriksaan Mutu dan otomatis menyetel status_produksi = 'Disetujui'.
                $stmt = $pdo->prepare("UPDATE pr_perintah_produksi
                    SET status_persetujuan = 'Disetujui', id_user_penyetuju = :uid, tgl_persetujuan = NOW()
                    WHERE no_perintah = :no AND status_persetujuan = 'Menunggu'");
                $stmt->execute([':uid' => $uid ?: null, ':no' => $noPerintah]);
                if ($stmt->rowCount() === 0) {
                    throw new RuntimeException("Perintah produksi {$noPerintah} tidak sedang menunggu persetujuan.");
                }
                flash("Perintah produksi {$noPerintah} telah disetujui.");
            } else {
                // Ditolak: kembali ke perencana untuk direvisi dan diajukan ulang.
                $stmt = $pdo->prepare("UPDATE pr_perintah_produksi
                    SET status_persetujuan = 'Belum Diajukan', id_user_penyetuju = :uid, tgl_persetujuan = NOW(),
                        catatan_persetujuan = 'Ditolak manajer produksi; revisi lalu ajukan ulang'
                    WHERE no_perintah = :no AND status_persetujuan = 'Menunggu'");
                $stmt->execute([':uid' => $uid ?: null, ':no' => $noPerintah]);
                if ($stmt->rowCount() === 0) {
                    throw new RuntimeException("Perintah produksi {$noPerintah} tidak sedang menunggu persetujuan.");
                }
                flash("Perintah produksi {$noPerintah} dikembalikan untuk direvisi.");
            }
        } elseif ($action === 'approve_pbj' || $action === 'reject_pbj') {
            $noPbj = trim($_POST['no_pbj'] ?? '');
            $keputusan = ($action === 'approve_pbj') ? 'Disetujui' : 'Ditolak';

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT * FROM pr_penerimaan_barang_jadi WHERE no_pbj = :no FOR UPDATE");
            $stmt->execute([':no' => $noPbj]);
            $pbj = $stmt->fetch();

            if (!$pbj) {
                throw new RuntimeException('Dokumen penerimaan barang jadi tidak ditemukan.');
            }
            if (($pbj['status_persetujuan'] ?? '') !== 'Menunggu') {
                throw new RuntimeException('Dokumen PBJ sudah diproses atau belum diajukan untuk persetujuan.');
            }

            if ($keputusan === 'Disetujui') {
                if ((float) $pbj['qty_diterima'] <= 0) {
                    throw new RuntimeException('Qty penerimaan barang jadi harus lebih dari 0.');
                }
                $orderLock = $pdo->prepare("SELECT no_perintah, id_barang FROM pr_perintah_produksi WHERE no_perintah = :no FOR UPDATE");
                $orderLock->execute([':no' => $pbj['no_perintah']]);
                if (!$orderLock->fetch(PDO::FETCH_ASSOC)) {
                    throw new RuntimeException('Perintah produksi sumber PBJ tidak ditemukan.');
                }
                $qcQ = $pdo->prepare("SELECT COALESCE(SUM(qty_lolos), 0) FROM pr_pemeriksaan_mutu WHERE no_perintah = :no");
                $qcQ->execute([':no' => $pbj['no_perintah']]);
                $qtyLolosQc = (float) $qcQ->fetchColumn();
                $pbjQ = $pdo->prepare("SELECT COALESCE(SUM(qty_diterima), 0) FROM pr_penerimaan_barang_jadi WHERE no_perintah = :no AND status_persetujuan = 'Disetujui' AND no_pbj <> :pbj");
                $pbjQ->execute([':no' => $pbj['no_perintah'], ':pbj' => $noPbj]);
                $qtySudahDiterima = (float) $pbjQ->fetchColumn();
                if ($qtySudahDiterima + (float) $pbj['qty_diterima'] > $qtyLolosQc) {
                    throw new RuntimeException('Qty PBJ melebihi total hasil produksi yang lolos QC.');
                }

                // PBJ dari perintah yang sudah dialokasikan wajib memiliki distribusi penuh ke SO.
                $hasAllocQ = $pdo->prepare("SELECT COUNT(*) FROM sia_alokasi_produksi_so WHERE no_perintah=?");
                $hasAllocQ->execute([$pbj['no_perintah']]);
                $allocationCount = (int)$hasAllocQ->fetchColumn();
                if ($allocationCount > 0) {
                    $distributionQ = $pdo->prepare("SELECT d.id_alokasi, SUM(d.qty_distribusi) AS qty
                        FROM sia_distribusi_pbj_alokasi d
                        WHERE d.no_pbj=? GROUP BY d.id_alokasi ORDER BY d.id_alokasi");
                    $distributionQ->execute([$noPbj]);
                    $distributionRows = $distributionQ->fetchAll(PDO::FETCH_ASSOC);
                    $distributedTotal = array_sum(array_map(static fn($r) => (float)$r['qty'], $distributionRows));
                    if (!$distributionRows || abs($distributedTotal - (float)$pbj['qty_diterima']) > 0.0005) {
                        throw new RuntimeException('PBJ belum didistribusikan penuh ke alokasi SO. Periksa distribusi sebelum persetujuan.');
                    }
                    $updateAllocationReceived = $pdo->prepare("UPDATE sia_alokasi_produksi_so
                        SET qty_diterima=qty_diterima+?, diperbarui_pada=CURRENT_TIMESTAMP
                        WHERE id_alokasi=? AND qty_diterima+? <= qty_alokasi");
                    foreach ($distributionRows as $distribution) {
                        $distributedQty = (float)$distribution['qty'];
                        $updateAllocationReceived->execute([$distributedQty,(int)$distribution['id_alokasi'],$distributedQty]);
                        if ($updateAllocationReceived->rowCount() !== 1) {
                            throw new RuntimeException('Distribusi PBJ melebihi sisa alokasi SO.');
                        }
                    }
                }
            }

            $pdo->prepare("UPDATE pr_penerimaan_barang_jadi SET status_persetujuan = :st, id_user_penyetuju = :uid, tgl_persetujuan = NOW() WHERE no_pbj = :no")
                ->execute([':st' => $keputusan, ':uid' => $uid ?: null, ':no' => $noPbj]);

            if ($keputusan === 'Disetujui') {
                // Tambah stok barang jadi & catat mutasi masuk
                $pdo->prepare("UPDATE pr_barang_jadi SET stok_saat_ini = stok_saat_ini + :qty WHERE id_barang = :brg")
                    ->execute([':qty' => $pbj['qty_diterima'], ':brg' => $pbj['id_barang']]);

                $pdo->prepare("
                    INSERT INTO pr_mutasi_stok (tanggal, jenis_item, id_item, jenis_mutasi, qty, no_referensi)
                    VALUES (NOW(), 'Barang Jadi', :item, 'Masuk', :qty, :ref)
                ")->execute([
                    ':item' => $pbj['id_barang'],
                    ':qty'  => $pbj['qty_diterima'],
                    ':ref'  => $noPbj
                ]);

                // Sinkronkan stok barang jadi ke modul Pendapatan agar tersedia
                // pada validasi stok Sales Order dan proses pengiriman.
                $mapQ = $pdo->prepare("SELECT id_tujuan, faktor_konversi FROM sia_pemetaan_persediaan
                    WHERE jenis_integrasi='PRODUKSI_KE_PENDAPATAN' AND id_sumber=? AND aktif IS TRUE");
                $mapQ->execute([$pbj['id_barang']]);
                $map = $mapQ->fetch(PDO::FETCH_ASSOC);
                if (!$map) {
                    throw new RuntimeException('Barang jadi belum memiliki pemetaan aktif ke Persediaan Pendapatan. Lengkapi pemetaan sebelum menyetujui PBJ.');
                }

                $factor = (float)$map['faktor_konversi'];
                if ($factor <= 0) {
                    throw new RuntimeException('Faktor konversi Produksi ke Pendapatan harus lebih besar dari 0.');
                }
                $pdQty = round((float)$pbj['qty_diterima'] * $factor, 3);
                if ($pdQty <= 0) {
                    throw new RuntimeException('Kuantitas hasil konversi PBJ tidak valid.');
                }

                $pdItemQ = $pdo->prepare("SELECT kode_barang, harga_standar FROM pd_barang WHERE kode_barang=? FOR UPDATE");
                $pdItemQ->execute([$map['id_tujuan']]);
                $pdItem = $pdItemQ->fetch(PDO::FETCH_ASSOC);
                if (!$pdItem) {
                    throw new RuntimeException('Pemetaan PBJ mengarah ke barang Pendapatan yang tidak ditemukan.');
                }

                $dupeQ = $pdo->prepare("SELECT 1 FROM pd_mutasi_persediaan WHERE kode_barang=? AND jenis_mutasi='MASUK_PRODUKSI' AND referensi_sumber=? LIMIT 1");
                $dupeQ->execute([$map['id_tujuan'], $noPbj]);
                if ($dupeQ->fetchColumn()) {
                    throw new RuntimeException('Mutasi stok untuk PBJ ini sudah tercatat. Persetujuan ganda dibatalkan untuk menjaga saldo.');
                }

                $costQ = $pdo->prepare('SELECT hpp_per_unit FROM pr_barang_jadi WHERE id_barang=?');
                $costQ->execute([$pbj['id_barang']]);
                $productionCost = (float)$costQ->fetchColumn();
                $salesUnitCost = $productionCost > 0 ? $productionCost / $factor : (float)$pdItem['harga_standar'];
                if ($salesUnitCost < 0) {
                    throw new RuntimeException('Biaya per unit hasil konversi tidak valid.');
                }

                $updatePdStock = $pdo->prepare('UPDATE pd_barang SET stok = stok + ? WHERE kode_barang=?');
                $updatePdStock->execute([$pdQty, $map['id_tujuan']]);
                if ($updatePdStock->rowCount() !== 1) {
                    throw new RuntimeException('Saldo Persediaan Pendapatan gagal diperbarui.');
                }

                $pdo->prepare("INSERT INTO pd_mutasi_persediaan (kode_barang,jenis_mutasi,referensi_sumber,kuantitas,harga_satuan,nilai_mutasi)
                    VALUES (?,'MASUK_PRODUKSI',?,?,?,?)")->execute([$map['id_tujuan'],$noPbj,$pdQty,$salesUnitCost,round($pdQty*$salesUnitCost,2)]);
            }

            $pdo->commit();
            flash("Penerimaan barang jadi {$noPbj} berhasil {$keputusan}.");
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash($e->getMessage(), 'error');
    }
    header('Location: index.php?page=persetujuan');
    exit;
}

// Daftar perintah produksi yang butuh persetujuan
$pendingOrders = $pdo->query("
    SELECT pp.*, j.nama_produk, j.satuan
    FROM pr_perintah_produksi pp
    JOIN pr_barang_jadi j ON j.id_barang = pp.id_barang
    WHERE pp.status_persetujuan = 'Menunggu'
    ORDER BY pp.tanggal DESC, pp.no_perintah DESC
")->fetchAll();

// Daftar penerimaan barang jadi yang menunggu persetujuan
$pendingPbj = [];
try {
    $pendingPbj = $pdo->query("
        SELECT p.*, j.nama_produk, j.satuan
        FROM pr_penerimaan_barang_jadi p
        JOIN pr_barang_jadi j ON j.id_barang = p.id_barang
        WHERE p.status_persetujuan = 'Menunggu'
        ORDER BY p.no_pbj DESC
    ")->fetchAll();
} catch (PDOException $e) {
}
?>

<div class="welcome-row">
    <div>
        <p class="eyebrow">SIA MBR / OTORISASI MANAJER PRODUKSI</p>
        <h1>Persetujuan Transaksi Produksi</h1>
        <p class="muted">Validasi dan otorisasi dokumen perintah produksi serta penerimaan barang jadi ke gudang.</p>
    </div>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= h($flash['message']) ?></div>
<?php endif; ?>

<section class="panel table-panel">
    <div class="panel-heading">
        <div>
            <h2>1. Persetujuan Perintah Produksi</h2>
            <p>Menyetujui perintah produksi agar dapat diproses ke tahap pencatatan biaya &amp; HPP.</p>
        </div>
        <span class="notification-count"><?= count($pendingOrders) ?></span>
    </div>
    <div class="table-wrap">
        <table class="master-table">
            <thead>
                <tr>
                    <th>No. Perintah</th>
                    <th>Tanggal</th>
                    <th>Produk Jadi</th>
                    <th>Qty Rencana</th>
                    <th>Status Saat Ini</th>
                    <th>Aksi Manajer</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$pendingOrders): ?>
                    <tr><td colspan="6" class="empty-cell">Tidak ada perintah produksi yang menunggu persetujuan.</td></tr>
                <?php endif; ?>
                <?php foreach ($pendingOrders as $o): ?>
                    <tr>
                        <td class="table-strong"><?= h($o['no_perintah']) ?></td>
                        <td><?= h($o['tanggal']) ?></td>
                        <td class="table-strong"><?= h($o['nama_produk']) ?></td>
                        <td><?= number_format((int) $o['qty_rencana'], 0, ',', '.') ?> <?= h($o['satuan']) ?></td>
                        <td><span class="status-pill status-amber"><?= h($o['status_produksi']) ?></span></td>
                        <td>
                            <div class="row-actions">
                                <form method="post" class="inline-form">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="approve_pp">
                                    <input type="hidden" name="no_perintah" value="<?= h($o['no_perintah']) ?>">
                                    <button type="submit" class="button button-primary" style="min-height:30px; padding:0 12px;">Setujui</button>
                                </form>
                                <form method="post" class="inline-form">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="reject_pp">
                                    <input type="hidden" name="no_perintah" value="<?= h($o['no_perintah']) ?>">
                                    <button type="submit" class="button button-danger" style="min-height:30px; padding:0 12px;">Tolak</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel table-panel">
    <div class="panel-heading">
        <div>
            <h2>2. Persetujuan Penerimaan Barang Jadi (PBJ)</h2>
            <p>Menyetujui PBJ akan otomatis menambah saldo stok barang jadi dan mencatat mutasi masuk.</p>
        </div>
        <span class="notification-count"><?= count($pendingPbj) ?></span>
    </div>
    <div class="table-wrap">
        <table class="master-table">
            <thead>
                <tr>
                    <th>No. PBJ</th>
                    <th>No. Perintah</th>
                    <th>Produk Jadi</th>
                    <th>Qty Diterima</th>
                    <th>Status</th>
                    <th>Aksi Manajer</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$pendingPbj): ?>
                    <tr><td colspan="6" class="empty-cell">Tidak ada dokumen penerimaan barang jadi yang menunggu persetujuan.</td></tr>
                <?php endif; ?>
                <?php foreach ($pendingPbj as $p): ?>
                    <tr>
                        <td class="table-strong"><?= h($p['no_pbj']) ?></td>
                        <td><?= h($p['no_perintah']) ?></td>
                        <td class="table-strong"><?= h($p['nama_produk']) ?></td>
                        <td class="stock-ok">+ <?= number_format((int) $p['qty_diterima'], 0, ',', '.') ?> <?= h($p['satuan']) ?></td>
                        <td><span class="status-pill status-amber"><?= h($p['status_persetujuan']) ?></span></td>
                        <td>
                            <div class="row-actions">
                                <form method="post" class="inline-form">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="approve_pbj">
                                    <input type="hidden" name="no_pbj" value="<?= h($p['no_pbj']) ?>">
                                    <button type="submit" class="button button-primary" style="min-height:30px; padding:0 12px;">Setujui &amp; Masuk Stok</button>
                                </form>
                                <form method="post" class="inline-form">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="reject_pbj">
                                    <input type="hidden" name="no_pbj" value="<?= h($p['no_pbj']) ?>">
                                    <button type="submit" class="button button-danger" style="min-height:30px; padding:0 12px;">Tolak</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>