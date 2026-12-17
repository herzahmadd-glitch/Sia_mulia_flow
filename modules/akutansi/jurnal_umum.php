<?php
require_once __DIR__ . '/includes/auth.php';
$pdo = db();
$pageTitle = 'Jurnal Umum';
$activePage = 'jurnal_umum.php';
$periode = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['periode'] ?? '')) ? $_GET['periode'] : date('Y-m');
$siklus = trim((string)($_GET['siklus'] ?? ''));
$keyword = trim((string)($_GET['q'] ?? ''));
$allowedCycles = ['Pendapatan', 'Pengeluaran', 'Produksi', 'Penggajian', 'Penutupan'];
$sql = 'SELECT j.*, COALESCE(u.nama_lengkap, CONCAT("User #", j.id_user)) AS nama_pembuat
        FROM v_jurnal_umum_list j
        LEFT JOIN ak_pengguna u ON u.id_user = j.id_user
        WHERE j.periode = :periode';
$params = ['periode' => $periode];
if (in_array($siklus, $allowedCycles, true)) {
    $sql .= ' AND j.siklus = :siklus';
    $params['siklus'] = $siklus;
}
if ($keyword !== '') {
    $sql .= ' AND (j.no_jurnal LIKE :keyword OR j.no_referensi LIKE :keyword OR j.keterangan LIKE :keyword)';
    $params['keyword'] = '%' . $keyword . '%';
}
$sql .= ' ORDER BY j.tanggal DESC, j.no_jurnal DESC LIMIT 200';
$jurnals = fetchAll($pdo, $sql, $params);
$sumDebit = array_sum(array_map(static fn($row) => (float)$row['total_debit'], $jurnals));
$sumCredit = array_sum(array_map(static fn($row) => (float)$row['total_kredit'], $jurnals));
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><h1>Jurnal Umum</h1><p>Daftar jurnal akuntansi yang tercatat pada sistem.</p></div><div class="d-flex gap-2"><button class="btn btn-outline" type="button" onclick="window.print()">Cetak Jurnal</button><a class="btn btn-primary" href="<?= e(appUrl('entri_jurnal.php')) ?>">＋ Entri Jurnal</a></div></div>
<section class="panel">
    <form method="get" class="filter-row">
        <input type="search" name="q" placeholder="Cari no. jurnal / keterangan" value="<?= e($keyword) ?>">
        <input type="month" name="periode" value="<?= e($periode) ?>">
        <select name="siklus"><option value="">Semua siklus</option>
            <?php foreach ($allowedCycles as $cycle): ?><option value="<?= e($cycle) ?>" <?= $siklus === $cycle ? 'selected' : '' ?>><?= e($cycle === 'Pendapatan' ? 'Penerimaan' : $cycle) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit">Terapkan</button>
    </form>
    <div class="table-wrap"><table><thead><tr><th>No. jurnal</th><th>Tanggal</th><th>Siklus</th><th>Keterangan</th><th>Disusun oleh</th><th class="text-right">Debit</th><th class="text-right">Kredit</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    <?php if (!$jurnals): ?><tr><td colspan="9" class="empty-cell">Belum ada jurnal untuk filter yang dipilih.</td></tr><?php endif; ?>
    <?php foreach ($jurnals as $journal): ?>
        <tr><td><strong><?= e($journal['no_jurnal']) ?></strong></td><td><?= e(date('d-m-Y', strtotime($journal['tanggal']))) ?></td><td><?= e($journal['siklus'] === 'Pendapatan' ? 'Penerimaan' : $journal['siklus']) ?></td><td><?= e($journal['keterangan']) ?></td><td><?= e($journal['nama_pembuat']) ?></td><td class="text-right"><?= e(rupiah($journal['total_debit'])) ?></td><td class="text-right"><?= e(rupiah($journal['total_kredit'])) ?></td><td><span class="pill <?= $journal['status_posting'] === 'Posted' ? 'pill-success' : 'pill-warning' ?>"><?= e($journal['status_posting']) ?></span></td><td><?php if ($journal['status_posting'] === 'Draft' && $journal['sumber'] === 'Manual'): ?><a class="btn btn-outline btn-small" href="<?= e(appUrl('entri_jurnal.php?edit=' . rawurlencode($journal['no_jurnal']))) ?>">Edit draft</a><?php else: ?><span class="muted">Terkunci</span><?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody><tfoot><tr><th colspan="5">Total hasil filter (maksimal 200 baris)</th><th class="text-right"><?= e(rupiah($sumDebit)) ?></th><th class="text-right"><?= e(rupiah($sumCredit)) ?></th><th></th><th></th></tr></tfoot></table></div>
</section>
<style>
@media print {
    .sidebar, .topbar, .filter-row, .page-heading .btn { display: none !important; }
    .app-shell, .main-area, .page-content, .panel { display: block !important; width: 100% !important; margin: 0 !important; padding: 0 !important; box-shadow: none !important; }
    body { background: #fff !important; }
}
</style>
<?php require __DIR__ . '/includes/footer.php'; ?>
