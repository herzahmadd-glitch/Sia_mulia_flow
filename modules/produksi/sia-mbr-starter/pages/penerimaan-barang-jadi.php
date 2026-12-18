<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'produksi';
require_once __DIR__ . '/../../../../config/guard.php';
// Modul Penerimaan Barang Jadi (PR-3)
$pdo = getPDO();
$flash = flash();
$activeUser = function_exists('currentUser') ? currentUser() : ($user ?? null);
$activeUserId = (int) ($activeUser['id_user'] ?? 0);

$orders = $pdo->query("
    SELECT pp.no_perintah, pp.id_barang, pp.qty_rencana, j.nama_produk, j.satuan
    FROM pr_perintah_produksi pp
    JOIN pr_barang_jadi j ON j.id_barang = pp.id_barang
    WHERE pp.status_produksi IN ('Berjalan', 'Pemeriksaan Mutu', 'Disetujui')
    ORDER BY pp.no_perintah DESC
")->fetchAll();

// Generate nomor PBJ-YYYYMM-XXXX
$prefix = 'PBJ-' . date('Ym') . '-';
$stmtLastNo = $pdo->prepare("SELECT no_pbj FROM pr_penerimaan_barang_jadi WHERE no_pbj LIKE :prefix ORDER BY no_pbj DESC LIMIT 1");
$stmtLastNo->execute([':prefix' => $prefix . '%']);
$lastNo = $stmtLastNo->fetchColumn();
$nextSeq = $lastNo ? ((int) substr($lastNo, -4) + 1) : 1;
$autoNoPbj = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $noPbj       = trim($_POST['no_pbj'] ?? $autoNoPbj);
        $noPerintah  = trim($_POST['no_perintah'] ?? '');
        $qtyDiterima = filter_var($_POST['qty_diterima'] ?? null, FILTER_VALIDATE_INT);

        if ($activeUserId <= 0) {
            throw new RuntimeException('ID pengguna yang sedang login tidak ditemukan. Silakan keluar lalu masuk kembali.');
        }
        $userCheck = $pdo->prepare('SELECT id_user FROM ak_pengguna WHERE id_user = ? AND status_aktif = TRUE LIMIT 1');
        $userCheck->execute([$activeUserId]);
        if (!$userCheck->fetchColumn()) {
            throw new RuntimeException('Akun yang sedang login tidak ditemukan atau tidak aktif pada tabel ak_pengguna. Masuk kembali menggunakan akun yang terdaftar.');
        }

        if ($noPerintah === '') {
            throw new RuntimeException('Pilih nomor perintah produksi terlebih dahulu.');
        }
        if ($qtyDiterima === false || $qtyDiterima === null || $qtyDiterima <= 0) {
            throw new RuntimeException('Qty barang jadi yang diterima harus bilangan bulat lebih dari 0.');
        }

        $pdo->beginTransaction();
        // Kunci perintah produksi agar dua PBJ bersamaan tidak memakai sisa QC yang sama.
        $stmtOrd = $pdo->prepare("SELECT id_barang, status_produksi FROM pr_perintah_produksi WHERE no_perintah = :no FOR UPDATE");
        $stmtOrd->execute([':no' => $noPerintah]);
        $order = $stmtOrd->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            throw new RuntimeException('Data perintah produksi tidak ditemukan.');
        }
        if (!in_array($order['status_produksi'], ['Berjalan', 'Pemeriksaan Mutu', 'Disetujui'], true)) {
            throw new RuntimeException('Status perintah produksi belum memungkinkan penerimaan barang jadi.');
        }

        $qcQ = $pdo->prepare("SELECT COALESCE(SUM(qty_lolos), 0) FROM pr_pemeriksaan_mutu WHERE no_perintah = :no");
        $qcQ->execute([':no' => $noPerintah]);
        $qtyLolosQc = (int) $qcQ->fetchColumn();

        // Reservasi juga menghitung PBJ Menunggu agar beberapa dokumen tidak mengklaim qty QC yang sama.
        $reservedQ = $pdo->prepare("SELECT COALESCE(SUM(qty_diterima), 0)
            FROM pr_penerimaan_barang_jadi
            WHERE no_perintah = :no AND status_persetujuan IN ('Menunggu', 'Disetujui')");
        $reservedQ->execute([':no' => $noPerintah]);
        $qtySudahDipesan = (int) $reservedQ->fetchColumn();

        if ($qtyDiterima > ($qtyLolosQc - $qtySudahDipesan)) {
            throw new RuntimeException('Qty PBJ melebihi sisa hasil QC yang lolos setelah memperhitungkan PBJ menunggu persetujuan.');
        }

        // Jika perintah sudah dialokasikan ke SO, PBJ wajib dibagi eksplisit ke alokasi tersebut.
        $allocationQ = $pdo->prepare("SELECT a.id_alokasi, a.qty_alokasi, q.no_so
            FROM sia_alokasi_produksi_so a
            JOIN sia_permintaan_produksi_so q ON q.id=a.id_permintaan
            WHERE a.no_perintah=? ORDER BY a.id_alokasi FOR UPDATE");
        $allocationQ->execute([$noPerintah]);
        $allocations = $allocationQ->fetchAll(PDO::FETCH_ASSOC);
        $distributionRows = [];
        if ($allocations) {
            $distributionTotal = 0.0;
            foreach ($allocations as $allocation) {
                $allocationId = (int)$allocation['id_alokasi'];
                $distributionQty = filter_var($_POST['distribusi'][$allocationId] ?? 0, FILTER_VALIDATE_FLOAT);
                if ($distributionQty === false || $distributionQty < 0) {
                    throw new RuntimeException('Qty distribusi PBJ harus angka nol atau lebih.');
                }
                if ($distributionQty > 0) {
                    $distributionRows[] = [$allocationId, (float)$distributionQty];
                    $distributionTotal += (float)$distributionQty;
                }
            }
            if (abs($distributionTotal - $qtyDiterima) > 0.0005) {
                throw new RuntimeException('Total distribusi ke SO harus sama persis dengan qty PBJ.');
            }
        }

        $pdo->prepare("
            INSERT INTO pr_penerimaan_barang_jadi
                (no_pbj, tanggal, no_perintah, id_barang, qty_diterima, id_user_gudang, status_persetujuan)
            VALUES (:pbj, CURRENT_DATE, :prd, :brg, :qty, :uid, 'Menunggu')
        ")->execute([
            ':pbj' => $noPbj,
            ':prd' => $noPerintah,
            ':brg' => $order['id_barang'],
            ':qty' => $qtyDiterima,
            ':uid' => $activeUserId
        ]);
        if ($distributionRows) {
            $distributionInsert = $pdo->prepare("INSERT INTO sia_distribusi_pbj_alokasi (no_pbj,id_alokasi,qty_distribusi) VALUES (?,?,?)");
            foreach ($distributionRows as [$allocationId,$distributionQty]) {
                $distributionInsert->execute([$noPbj,$allocationId,$distributionQty]);
            }
        }
        $pdo->commit();

        flash("Dokumen Penerimaan Barang Jadi {$noPbj} berhasil dibuat (menunggu persetujuan Manajer Produksi).");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($e->getMessage(), 'error');
    }
    header('Location: index.php?page=penerimaan-barang-jadi');
    exit;
}

$allAllocations = [];
try {
    $allAllocations = $pdo->query("SELECT a.id_alokasi,a.no_perintah,a.qty_alokasi,a.qty_diterima,q.no_so,q.kode_barang
        FROM sia_alokasi_produksi_so a
        JOIN sia_permintaan_produksi_so q ON q.id=a.id_permintaan
        ORDER BY a.no_perintah,a.id_alokasi")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $allAllocations = [];
}

$receipts = $pdo->query("
    SELECT p.*, j.nama_produk, j.satuan
    FROM pr_penerimaan_barang_jadi p
    JOIN pr_barang_jadi j ON j.id_barang = p.id_barang
    ORDER BY p.no_pbj DESC
")->fetchAll();
?>

<div class="welcome-row">
    <div>
        <p class="eyebrow">SIA MBR / MODUL PR-3</p>
        <h1>Penerimaan Barang Jadi</h1>
        <p class="muted">Pencatatan penyerahan hasil produksi ke gudang barang jadi sebelum dihitung HPP.</p>
    </div>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= h($flash['message']) ?></div>
<?php endif; ?>

<section class="panel master-form-panel">
    <div class="panel-heading">
        <div>
            <h2>Buat Dokumen Penerimaan Barang Jadi (PBJ)</h2>
            <p>Setelah disetujui Manajer Produksi, saldo stok barang jadi otomatis bertambah.</p>
        </div>
    </div>
    <form method="post">
        <?= csrfField() ?>
        <div class="form-grid">
            <label class="form-field">
                <span>No. PBJ</span>
                <input type="text" name="no_pbj" class="form-control" value="<?= h($autoNoPbj) ?>" readonly>
            </label>
            <label class="form-field">
                <span>No. Perintah Produksi *</span>
                <select name="no_perintah" class="form-control" required>
                    <option value="">-- Pilih Perintah Produksi --</option>
                    <?php foreach ($orders as $o): ?>
                        <option value="<?= h($o['no_perintah']) ?>"><?= h($o['no_perintah'] . ' - ' . $o['nama_produk'] . ' (Target: ' . $o['qty_rencana'] . ' ' . $o['satuan'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-field">
                <span>Qty Barang Jadi Diterima *</span>
                <input type="number" name="qty_diterima" class="form-control" min="1" required placeholder="0">
            </label>
        </div>
        <?php if ($allAllocations): ?>
        <div class="panel-heading" style="margin-top:18px"><div><h3>Distribusi PBJ ke Sales Order</h3><p>Isi qty untuk alokasi yang menerima hasil dari perintah produksi terpilih. Total distribusi harus sama dengan qty PBJ.</p></div></div>
        <div class="table-wrap"><table class="master-table"><thead><tr><th>Perintah</th><th>Sales Order</th><th>Barang</th><th>Qty Alokasi</th><th>Sudah Diterima</th><th>Distribusi PBJ</th></tr></thead><tbody>
        <?php foreach ($allAllocations as $a): ?><tr>
        <td><?= h($a['no_perintah']) ?></td><td><?= h($a['no_so']) ?></td><td><?= h($a['kode_barang']) ?></td>
        <td><?= number_format((float)$a['qty_alokasi'], 3, ',', '.') ?></td><td><?= number_format((float)$a['qty_diterima'], 3, ',', '.') ?></td>
        <td><input class="form-control" type="number" name="distribusi[<?= (int)$a['id_alokasi'] ?>]" min="0" max="<?= h($a['qty_alokasi']) ?>" step="0.001" value="0"></td>
        </tr><?php endforeach; ?>
        </tbody></table></div>
        <?php endif; ?>
        <div class="form-actions">
            <button type="submit" class="button button-primary">Simpan Penerimaan Barang</button>
        </div>
    </form>
</section>

<section class="panel table-panel">
    <div class="panel-heading">
        <div>
            <h2>Daftar Dokumen Penerimaan Barang Jadi</h2>
        </div>
    </div>
    <div class="table-wrap">
        <table class="master-table">
            <thead>
                <tr>
                    <th>No. PBJ</th>
                    <th>Tanggal</th>
                    <th>No. Perintah</th>
                    <th>Produk Jadi</th>
                    <th>Qty Diterima</th>
                    <th>Status Persetujuan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$receipts): ?>
                    <tr><td colspan="6" class="empty-cell">Belum ada dokumen penerimaan barang jadi.</td></tr>
                <?php endif; ?>
                <?php foreach ($receipts as $r): ?>
                    <tr>
                        <td class="table-strong"><?= h($r['no_pbj']) ?></td>
                        <td><?= h($r['tanggal']) ?></td>
                        <td><?= h($r['no_perintah']) ?></td>
                        <td class="table-strong"><?= h($r['nama_produk']) ?></td>
                        <td class="stock-ok">+ <?= number_format((int) $r['qty_diterima'], 0, ',', '.') ?> <?= h($r['satuan']) ?></td>
                        <td>
                            <span class="status-pill <?= $r['status_persetujuan'] === 'Disetujui' ? 'status-green' : ($r['status_persetujuan'] === 'Ditolak' ? 'status-amber' : 'status-blue') ?>">
                                <?= h($r['status_persetujuan']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>