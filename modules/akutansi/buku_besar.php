<?php
require_once __DIR__ . '/includes/auth.php';
$pdo = db();
$pageTitle = 'Buku Besar';
$activePage = 'buku_besar.php';
$user = currentUser();

$access = akutansiAccess($pdo, (int)$user['id_user'], 'Jurnal & Laporan');
if (!$access || (int)$access['bisa_lihat'] !== 1) {
    http_response_code(403);
    exit('Akun Anda tidak memiliki akses untuk melihat Jurnal & Laporan.');
}

$accounts = fetchAll($pdo,
    "SELECT kode_akun, nama_akun, kelompok, saldo_normal
     FROM ak_akun WHERE tipe = 'Detail' AND status_aktif = 1 ORDER BY kode_akun"
);
$selectedAccount = trim((string)($_GET['akun'] ?? '1102'));
if (!array_filter($accounts, static fn($a) => $a['kode_akun'] === $selectedAccount)) {
    $selectedAccount = $accounts[0]['kode_akun'] ?? '';
}
$period = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['periode'] ?? '')) ? $_GET['periode'] : date('Y-m');
$account = null;
$opening = 0.0;
$totalDebit = 0.0;
$totalCredit = 0.0;
$closing = 0.0;
$transactions = [];

if ($selectedAccount !== '') {
    foreach ($accounts as $row) {
        if ($row['kode_akun'] === $selectedAccount) {
            $account = $row;
            break;
        }
    }
    $openingRow = fetchOne($pdo,
        "SELECT a.saldo_normal,
                COALESCE((SELECT CASE WHEN a.saldo_normal = 'Debit' THEN s.saldo_debit - s.saldo_kredit ELSE s.saldo_kredit - s.saldo_debit END
                          FROM ak_saldo_awal_akun s WHERE s.kode_akun = a.kode_akun), 0)
                + COALESCE((SELECT SUM(CASE WHEN a.saldo_normal = 'Debit' THEN d.debit - d.kredit ELSE d.kredit - d.debit END)
                            FROM ak_detail_jurnal d JOIN ak_jurnal_umum j ON j.no_jurnal = d.no_jurnal
                            WHERE d.kode_akun = a.kode_akun AND j.status_posting = 'Posted' AND j.tanggal < :awal), 0) AS saldo_awal
         FROM ak_akun a WHERE a.kode_akun = :akun",
        ['awal' => $period . '-01', 'akun' => $selectedAccount]
    );
    $opening = (float)($openingRow['saldo_awal'] ?? 0);
    $transactions = fetchAll($pdo,
        "SELECT j.tanggal, j.no_jurnal, j.keterangan AS keterangan_jurnal,
                d.debit, d.kredit, d.keterangan AS keterangan_baris, d.urutan
         FROM ak_detail_jurnal d
         JOIN ak_jurnal_umum j ON j.no_jurnal = d.no_jurnal
         WHERE d.kode_akun = :akun AND j.status_posting = 'Posted' AND j.periode = :periode
         ORDER BY j.tanggal, j.no_jurnal, d.urutan",
        ['akun' => $selectedAccount, 'periode' => $period]
    );
    foreach ($transactions as $transaction) {
        $totalDebit += (float)$transaction['debit'];
        $totalCredit += (float)$transaction['kredit'];
    }
    $normal = $account['saldo_normal'] ?? 'Debit';
    $periodMovement = $normal === 'Debit' ? $totalDebit - $totalCredit : $totalCredit - $totalDebit;
    $closing = $opening + $periodMovement;
}
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><h1>Buku Besar</h1><p>Mutasi dan saldo berjalan berdasarkan jurnal yang sudah diposting.</p></div><a class="btn btn-primary" href="<?= e(appUrl('entri_jurnal.php')) ?>">＋ Entri Jurnal</a></div>
<section class="panel">
    <form method="get" class="ledger-filter">
        <label>Akun
            <select name="akun">
                <?php foreach ($accounts as $item): ?><option value="<?= e($item['kode_akun']) ?>" <?= $selectedAccount === $item['kode_akun'] ? 'selected' : '' ?>><?= e($item['kode_akun'] . ' · ' . $item['nama_akun']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Periode<input type="month" name="periode" value="<?= e($period) ?>"></label>
        <button class="btn btn-primary" type="submit">Tampilkan</button>
    </form>
</section>
<?php if ($account): ?>
<section class="stats-grid ledger-stats">
    <article class="stat-card"><span>Akun</span><strong class="ledger-account-title"><?= e($account['kode_akun']) ?></strong><small><?= e($account['nama_akun']) ?></small></article>
    <article class="stat-card"><span>Saldo awal</span><strong><?= e(rupiah(abs($opening))) ?></strong><small><?= $opening < 0 ? 'Saldo pada sisi berlawanan' : 'Sesuai sisi normal' ?></small></article>
    <article class="stat-card"><span>Total debit</span><strong><?= e(rupiah($totalDebit)) ?></strong><small>Periode <?= e($period) ?></small></article>
    <article class="stat-card"><span>Total kredit</span><strong><?= e(rupiah($totalCredit)) ?></strong><small>Periode <?= e($period) ?></small></article>
</section>
<section class="panel">
    <div class="panel-heading"><h2><?= e($account['kode_akun'] . ' · ' . $account['nama_akun']) ?></h2><span class="muted">Periode <?= e($period) ?></span></div>
    <div class="table-wrap"><table class="ledger-table"><thead><tr><th>Tanggal</th><th>No. Jurnal</th><th>Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th><th class="text-right">Saldo</th></tr></thead><tbody>
        <tr class="opening-row"><td>01 <?= e(date('M Y', strtotime($period . '-01'))) ?></td><td>—</td><td>Saldo awal</td><td class="text-right">—</td><td class="text-right">—</td><td class="text-right"><strong><?= e(rupiah(abs($opening))) ?></strong></td></tr>
        <?php $running = $opening; foreach ($transactions as $transaction): ?>
            <?php $movement = $account['saldo_normal'] === 'Debit' ? (float)$transaction['debit'] - (float)$transaction['kredit'] : (float)$transaction['kredit'] - (float)$transaction['debit']; $running += $movement; ?>
            <tr><td><?= e(date('d M', strtotime($transaction['tanggal']))) ?></td><td><strong><?= e($transaction['no_jurnal']) ?></strong></td><td><?= e($transaction['keterangan_baris'] ?: $transaction['keterangan_jurnal']) ?></td><td class="text-right"><?= (float)$transaction['debit'] > 0 ? e(rupiah($transaction['debit'])) : '—' ?></td><td class="text-right"><?= (float)$transaction['kredit'] > 0 ? e(rupiah($transaction['kredit'])) : '—' ?></td><td class="text-right"><strong><?= e(rupiah(abs($running))) ?></strong></td></tr>
        <?php endforeach; ?>
        <?php if (!$transactions): ?><tr><td colspan="6" class="empty-cell">Belum ada transaksi Posted untuk akun dan periode ini.</td></tr><?php endif; ?>
    </tbody><tfoot><tr><th colspan="3" class="text-right">Total mutasi</th><th class="text-right"><?= e(rupiah($totalDebit)) ?></th><th class="text-right"><?= e(rupiah($totalCredit)) ?></th><th class="text-right"><?= e(rupiah(abs($closing))) ?></th></tr></tfoot></table></div>
    <p class="ledger-note">Saldo dihitung mengikuti sisi normal akun (<?= e($account['saldo_normal']) ?>). Hanya jurnal berstatus Posted yang ditampilkan.</p>
</section>
<?php else: ?>
<section class="panel"><p class="empty-state">Belum ada akun Detail aktif yang tersedia.</p></section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
