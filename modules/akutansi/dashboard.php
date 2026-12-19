<?php
require_once __DIR__ . '/includes/auth.php';
$pdo = db();
$pageTitle = 'Dashboard';
$activePage = 'dashboard.php';
$user = currentUser();
$daysId = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
$monthsId = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
$now = new DateTimeImmutable('now');
$dateLabel = $daysId[$now->format('l')] . ', ' . $now->format('d') . ' ' . $monthsId[(int)$now->format('n')] . ' ' . $now->format('Y');
$periode = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['periode'] ?? '')) ? $_GET['periode'] : date('Y-m');

$summary = fetchOne($pdo, 'SELECT * FROM v_ringkasan_dashboard WHERE periode = :periode', ['periode' => $periode]) ?? [
    'total_jurnal' => 0,
    'saldo_kas_bank' => 0,
    'jurnal_belum_diposting' => 0,
    'selisih_rekonsiliasi' => 0,
    'status_periode' => 'Belum dibuat',
];
$statuses = fetchAll($pdo, "SELECT siklus, status_siklus FROM v_status_siklus WHERE periode = :periode ORDER BY CASE siklus WHEN 'Pendapatan' THEN 1 WHEN 'Pengeluaran' THEN 2 WHEN 'Produksi' THEN 3 WHEN 'Penggajian' THEN 4 WHEN 'Penutupan' THEN 5 ELSE 99 END", ['periode' => $periode]);
$recentJournals = fetchAll($pdo,
    'SELECT no_jurnal, tanggal, siklus, keterangan, total_debit, status_posting
     FROM v_jurnal_umum_list WHERE periode = :periode ORDER BY tanggal DESC, no_jurnal DESC LIMIT 5',
    ['periode' => $periode]
);

$monthStart = new DateTimeImmutable($periode . '-01');
$months = [];
for ($i = 4; $i >= 0; $i--) {
    $month = $monthStart->modify('-' . $i . ' months');
    $months[$month->format('Y-m')] = ['label' => $month->format('M'), 'value' => 0];
}
$firstMonth = array_key_first($months);
$lastMonth = array_key_last($months);
$chartRows = fetchAll($pdo,
    'SELECT periode, SUM(penerimaan) AS total FROM v_penerimaan_per_siklus WHERE periode BETWEEN :mulai AND :akhir GROUP BY periode ORDER BY periode',
    ['mulai' => $firstMonth, 'akhir' => $lastMonth]
);
foreach ($chartRows as $row) {
    if (isset($months[$row['periode']])) {
        $months[$row['periode']]['value'] = (float)$row['total'];
    }
}
$maxChart = max(array_merge([1], array_column($months, 'value')));
$roleLabel = static fn(string $value): string => $value === 'Pendapatan' ? 'Penerimaan' : $value;
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div>
        <h1>Selamat datang, <?= e($user['nama_role'] ?? 'Pengguna') ?></h1>
        <p><?= e($dateLabel) ?> · Siklus Akuntansi PT Mulia Boga Raya Tbk</p>
    </div>
    <a class="btn btn-primary" href="<?= e(appUrl('entri_jurnal.php')) ?>">＋ Entri Jurnal Baru</a>
</div>
<form method="get" class="period-filter">
    <label for="periode">Periode</label>
    <input id="periode" type="month" name="periode" value="<?= e($periode) ?>">
    <button class="btn btn-outline" type="submit">Tampilkan</button>
    <span class="muted">Status periode: <?= e($summary['status_periode']) ?></span>
</form>

<div class="stats-grid">
    <article class="stat-card"><span>Total jurnal</span><strong><?= number_format((int)$summary['total_jurnal'], 0, ',', '.') ?></strong><small>Periode terpilih</small></article>
    <article class="stat-card"><span>Saldo kas &amp; bank</span><strong><?= e(rupiah($summary['saldo_kas_bank'])) ?></strong><small>Saldo akun kas/bank</small></article>
    <article class="stat-card"><span>Jurnal belum diposting</span><strong><?= number_format((int)$summary['jurnal_belum_diposting'], 0, ',', '.') ?></strong><small>Perlu ditinjau</small></article>
    <article class="stat-card"><span>Selisih rekonsiliasi</span><strong><?= e(rupiah($summary['selisih_rekonsiliasi'])) ?></strong><small><?= (float)$summary['selisih_rekonsiliasi'] == 0.0 ? 'Seimbang' : 'Perlu diperiksa' ?></small></article>
</div>

<section class="panel chart-panel">
    <div class="panel-heading"><h2>Penerimaan per periode</h2><span class="muted">Lima bulan sampai <?= e($periode) ?></span></div>
    <div class="bar-chart">
        <?php foreach ($months as $month): ?>
            <?php $height = $month['value'] > 0 ? max(4, (int)round(($month['value'] / $maxChart) * 100)) : 2; ?>
            <div class="bar-column" title="<?= e($month['label']) ?>: <?= e(rupiah($month['value'])) ?>">
                <div class="bar-value"><?= $month['value'] > 0 ? e(number_format($month['value'] / 1000000, 1, ',', '.')) : '' ?></div>
                <div class="bar" style="height:<?= $height ?>%"></div>
                <span><?= e($month['label']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<div class="bottom-grid">
    <section class="panel">
        <div class="panel-heading"><h2>Status siklus <?= e($periode) ?></h2></div>
        <?php if (!$statuses): ?><p class="empty-state">Belum ada data periode. Data akan tampil setelah transaksi atau periode dibuat.</p><?php else: ?>
            <div class="status-list">
                <?php foreach ($statuses as $status): ?>
                    <?php $statusClass = match ($status['status_siklus']) { 'Selesai' => 'success', 'Berjalan' => 'warning', default => 'danger' }; ?>
                    <div class="status-item"><span><?= e($roleLabel($status['siklus'])) ?></span><span class="pill pill-<?= e($statusClass) ?>"><?= e($status['status_siklus']) ?></span></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <section class="panel">
        <div class="panel-heading"><h2>Jurnal terbaru</h2><a href="<?= e(appUrl('jurnal_umum.php')) ?>">Lihat semua</a></div>
        <?php if (!$recentJournals): ?><p class="empty-state">Belum ada jurnal pada periode ini.</p><?php else: ?>
            <div class="recent-list">
                <?php foreach ($recentJournals as $journal): ?>
                    <div class="recent-item">
                        <div><strong><?= e($journal['no_jurnal']) ?></strong><small><?= e($journal['keterangan']) ?></small></div>
                        <span class="pill <?= $journal['status_posting'] === 'Posted' ? 'pill-success' : 'pill-warning' ?>"><?= e($journal['status_posting']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
