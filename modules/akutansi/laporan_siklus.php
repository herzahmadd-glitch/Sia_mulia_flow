<?php
require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$user = currentUser();
$userId = (int)($user['id_user'] ?? 0);
$pageTitle = 'Laporan Siklus';
$activePage = 'laporan_siklus.php';

$access = akutansiAccess($pdo, $userId, 'Jurnal & Laporan');
if (!$access || (int)$access['bisa_lihat'] !== 1) {
    http_response_code(403);
    exit('Akun Anda tidak memiliki akses untuk melihat Laporan Siklus.');
}

function reportRedirect(string $period, string $range): never
{
    header('Location: ' . appUrl('laporan_siklus.php') . '?periode=' . rawurlencode($period) . '&rentang=' . rawurlencode($range));
    exit;
}

$period = trim((string)($_GET['periode'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
    $period = date('Y-m');
}
$range = (string)($_GET['rentang'] ?? 'bulanan');
if (!in_array($range, ['bulanan', 'triwulan', 'tahunan'], true)) {
    $range = 'bulanan';
}

$anchor = new DateTimeImmutable($period . '-01');
if ($range === 'triwulan') {
    $quarterStartMonth = intdiv(((int)$anchor->format('n')) - 1, 3) * 3 + 1;
    $rangeStartDate = $anchor->setDate((int)$anchor->format('Y'), $quarterStartMonth, 1);
    $rangeEndDate = $rangeStartDate->modify('+2 months');
    $rangeLabel = 'Triwulan ' . (int)ceil(((int)$anchor->format('n')) / 3) . ' ' . $anchor->format('Y');
} elseif ($range === 'tahunan') {
    $rangeStartDate = $anchor->setDate((int)$anchor->format('Y'), 1, 1);
    $rangeEndDate = $anchor->setDate((int)$anchor->format('Y'), 12, 1);
    $rangeLabel = 'Tahun ' . $anchor->format('Y');
} else {
    $rangeStartDate = $anchor;
    $rangeEndDate = $anchor;
    $rangeLabel = $anchor->format('m/Y');
}
$rangeStart = $rangeStartDate->format('Y-m');
$rangeEnd = $rangeEndDate->format('Y-m');
$endPeriod = $rangeEnd;
$periodNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
$endPeriodLabel = $periodNames[(int)$rangeEndDate->format('n')] . ' ' . $rangeEndDate->format('Y');

$flash = $_SESSION['report_flash'] ?? null;
unset($_SESSION['report_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string)($_POST['action'] ?? '');
    $postPeriod = trim((string)($_POST['periode'] ?? $period));
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $postPeriod)) {
        $postPeriod = $period;
    }

    try {
        if ($action !== 'save_draft') {
            throw new RuntimeException('Tindakan laporan tidak dikenali.');
        }
        if ((int)$access['bisa_input'] !== 1) {
            throw new RuntimeException('Akun Anda tidak memiliki hak untuk menyusun laporan.');
        }
        if ($range !== 'bulanan') {
            throw new RuntimeException('Pembuatan draft laporan dilakukan per bulan. Pilih rentang Bulanan terlebih dahulu.');
        }
        $cycle = (string)($_POST['siklus'] ?? '');
        $allowedCycles = ['Pendapatan', 'Pengeluaran', 'Produksi', 'Penggajian'];
        if (!in_array($cycle, $allowedCycles, true)) {
            throw new RuntimeException('Siklus laporan tidak valid.');
        }

        $periodInfo = fetchOne($pdo,
            'SELECT status FROM ak_periode_akuntansi WHERE BINARY periode = BINARY :periode LIMIT 1',
            ['periode' => $postPeriod]
        );
        if ($periodInfo && $periodInfo['status'] === 'Dikunci') {
            throw new RuntimeException('Periode sudah dikunci. Laporan pada periode ini tidak dapat dibuat atau diubah.');
        }

        $amountRow = fetchOne($pdo,
            "SELECT COUNT(DISTINCT j.no_jurnal) AS jumlah_jurnal,
                    COALESCE(SUM(d.debit), 0) AS total_nilai
             FROM ak_jurnal_umum j
             INNER JOIN ak_detail_jurnal d ON d.no_jurnal = j.no_jurnal
             WHERE BINARY j.periode = BINARY :periode
               AND BINARY j.siklus = BINARY :siklus
               AND BINARY j.status_posting = BINARY 'Posted'",
            ['periode' => $postPeriod, 'siklus' => $cycle]
        );
        if (!$amountRow || (int)$amountRow['jumlah_jurnal'] === 0) {
            throw new RuntimeException('Belum ada jurnal Posted untuk siklus dan periode tersebut.');
        }

        $existing = fetchOne($pdo,
            "SELECT id_laporan, status_validasi, id_user_penyusun
             FROM ak_laporan_siklus
             WHERE BINARY jenis_laporan = BINARY 'Laporan Siklus'
               AND BINARY siklus = BINARY :siklus
               AND BINARY periode = BINARY :periode
             LIMIT 1",
            ['siklus' => $cycle, 'periode' => $postPeriod]
        );

        if ($existing && $existing['status_validasi'] === 'Valid') {
            throw new RuntimeException('Laporan sudah berstatus Valid dan terkunci. Buat koreksi sesuai prosedur perusahaan.');
        }
        if ($existing && (int)$existing['id_user_penyusun'] !== $userId) {
            throw new RuntimeException('Draft laporan ini disusun oleh pengguna lain. Hubungi penyusun laporan untuk melakukan perubahan.');
        }

        if ($existing) {
            $stmt = $pdo->prepare(
                "UPDATE ak_laporan_siklus
                 SET total_nilai = :nilai, status_validasi = 'Draft', catatan_koreksi = NULL,
                     tgl_validasi = NULL, id_user_validator = NULL
                 WHERE id_laporan = :id AND BINARY periode = BINARY :periode"
            );
            $stmt->execute(['nilai' => $amountRow['total_nilai'], 'id' => $existing['id_laporan'], 'periode' => $postPeriod]);
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO ak_laporan_siklus
                    (jenis_laporan, siklus, periode, total_nilai, status_validasi, id_user_penyusun)
                 VALUES ('Laporan Siklus', :siklus, :periode, :nilai, 'Draft', :user_id)"
            );
            $stmt->execute([
                'siklus' => $cycle,
                'periode' => $postPeriod,
                'nilai' => $amountRow['total_nilai'],
                'user_id' => $userId,
            ]);
        }

        $_SESSION['report_flash'] = ['type' => 'success', 'message' => 'Draft laporan ' . $cycle . ' periode ' . $postPeriod . ' berhasil disimpan.'];
    } catch (Throwable $exception) {
        $_SESSION['report_flash'] = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
    reportRedirect($postPeriod, 'bulanan');
}

$cycleNames = [
    'Pendapatan' => 'Siklus Penerimaan',
    'Pengeluaran' => 'Siklus Pengeluaran',
    'Produksi' => 'Siklus Produksi',
    'Penggajian' => 'Siklus Penggajian',
];
$cycleSummaryRows = fetchAll($pdo,
    "SELECT siklus, SUM(jumlah_jurnal) AS jumlah_jurnal,
            COALESCE(SUM(nilai_transaksi), 0) AS nilai_transaksi
     FROM v_laporan_siklus_ringkas
     WHERE BINARY periode >= BINARY :mulai AND BINARY periode <= BINARY :akhir
     GROUP BY siklus",
    ['mulai' => $rangeStart, 'akhir' => $rangeEnd]
);
$cycleSummary = [];
foreach ($cycleSummaryRows as $row) {
    $cycleSummary[(string)$row['siklus']] = $row;
}

$cycleReports = [];
if ($range === 'bulanan') {
    $reportRows = fetchAll($pdo,
        "SELECT l.id_laporan, l.siklus, l.total_nilai, l.status_validasi, l.catatan_koreksi,
                l.id_user_penyusun, l.id_user_validator, l.created_at,
                p.nama_lengkap AS nama_penyusun, v.nama_lengkap AS nama_validator
         FROM ak_laporan_siklus l
         LEFT JOIN ak_pengguna p ON p.id_user = l.id_user_penyusun
         LEFT JOIN ak_pengguna v ON v.id_user = l.id_user_validator
         WHERE BINARY l.jenis_laporan = BINARY 'Laporan Siklus'
           AND BINARY l.periode = BINARY :periode
         ORDER BY FIELD(l.siklus, 'Pendapatan', 'Pengeluaran', 'Produksi', 'Penggajian')",
        ['periode' => $period]
    );
    foreach ($reportRows as $row) {
        $cycleReports[(string)$row['siklus']] = $row;
    }
}

$trialBalance = fetchAll($pdo,
    'SELECT kode_akun, nama_akun, debit, kredit
     FROM v_neraca_saldo
     WHERE BINARY periode = BINARY :periode
     ORDER BY kode_akun',
    ['periode' => $endPeriod]
);
$trialDebit = 0.0;
$trialCredit = 0.0;
foreach ($trialBalance as $row) {
    $trialDebit += (float)$row['debit'];
    $trialCredit += (float)$row['kredit'];
}

$currentProfitLoss = fetchOne($pdo,
    'SELECT COALESCE(SUM(pendapatan), 0) AS pendapatan,
            COALESCE(SUM(beban), 0) AS beban,
            COALESCE(SUM(laba_bersih), 0) AS laba_bersih
     FROM v_laba_rugi
     WHERE BINARY periode >= BINARY :mulai AND BINARY periode <= BINARY :akhir',
    ['mulai' => $rangeStart, 'akhir' => $rangeEnd]
) ?? ['pendapatan' => 0, 'beban' => 0, 'laba_bersih' => 0];

$rangeMonthCount = ((int)$rangeEndDate->format('Y') - (int)$rangeStartDate->format('Y')) * 12
    + ((int)$rangeEndDate->format('n') - (int)$rangeStartDate->format('n')) + 1;
$previousEndDate = $rangeStartDate->modify('-1 month');
$previousStartDate = $rangeStartDate->modify('-' . $rangeMonthCount . ' months');
$previousStart = $previousStartDate->format('Y-m');
$previousEnd = $previousEndDate->format('Y-m');
$previousProfitLoss = fetchOne($pdo,
    'SELECT COALESCE(SUM(pendapatan), 0) AS pendapatan,
            COALESCE(SUM(beban), 0) AS beban,
            COALESCE(SUM(laba_bersih), 0) AS laba_bersih
     FROM v_laba_rugi
     WHERE BINARY periode >= BINARY :mulai AND BINARY periode <= BINARY :akhir',
    ['mulai' => $previousStart, 'akhir' => $previousEnd]
) ?? ['pendapatan' => 0, 'beban' => 0, 'laba_bersih' => 0];

$selectedPeriodStatus = fetchOne($pdo,
    'SELECT status FROM ak_periode_akuntansi WHERE BINARY periode = BINARY :periode LIMIT 1',
    ['periode' => $period]
);
$canPrepare = (int)$access['bisa_input'] === 1;
$periodLocked = ($selectedPeriodStatus['status'] ?? '') === 'Dikunci';
$statusClass = static fn(string $status): string => match ($status) {
    'Valid' => 'pill-success',
    'Draft' => 'pill-warning',
    'Perlu Koreksi' => 'pill-danger',
    default => 'pill-warning',
};
$changePercent = static function (float $current, float $previous): ?float {
    if ($previous == 0.0) {
        return $current == 0.0 ? 0.0 : null;
    }
    return (($current - $previous) / abs($previous)) * 100;
};

require __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="<?= e(appUrl('assets/reports.css')) ?>">
<div class="page-heading">
    <div><h1>Laporan Siklus</h1><p>Laporan keuangan per siklus akuntansi · PT Mulia Boga Raya Tbk</p></div>
    <button class="btn btn-primary no-print" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<?php if ($flash): ?>
    <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-danger' ?> no-print"><?= e($flash['message']) ?></div>
<?php endif; ?>

<form method="get" class="panel report-filter no-print">
    <label>Periode acuan<input type="month" name="periode" value="<?= e($period) ?>"></label>
    <label>Rentang laporan<select name="rentang">
        <option value="bulanan" <?= $range === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
        <option value="triwulan" <?= $range === 'triwulan' ? 'selected' : '' ?>>Triwulan</option>
        <option value="tahunan" <?= $range === 'tahunan' ? 'selected' : '' ?>>Tahunan</option>
    </select></label>
    <button class="btn btn-outline" type="submit">Tampilkan</button>
    <span class="muted report-period-label"><?= e($rangeLabel) ?></span>
</form>

<div class="report-cycle-grid">
    <?php foreach ($cycleNames as $cycleCode => $cycleLabel): ?>
        <?php
            $cycleData = $cycleSummary[$cycleCode] ?? ['jumlah_jurnal' => 0, 'nilai_transaksi' => 0];
            $reportRecord = $cycleReports[$cycleCode] ?? null;
            $reportStatus = $reportRecord['status_validasi'] ?? 'Belum dibuat';
            $reportPill = $statusClass($reportStatus);
        ?>
        <article class="panel report-cycle-card">
            <div class="report-card-top"><h2><?= e($cycleLabel) ?></h2><span class="pill <?= e($reportPill) ?>"><?= e($reportStatus) ?></span></div>
            <p class="muted"><?= number_format((int)$cycleData['jumlah_jurnal'], 0, ',', '.') ?> jurnal Posted dalam <?= e($rangeLabel) ?></p>
            <strong class="report-cycle-value"><?= e(rupiah($cycleData['nilai_transaksi'])) ?></strong>
            <small class="muted">Total debit jurnal Posted</small>
            <?php if ($range === 'bulanan' && $canPrepare && !$periodLocked && (int)$cycleData['jumlah_jurnal'] > 0 && $reportStatus !== 'Valid'): ?>
                <form method="post" class="no-print">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="save_draft">
                    <input type="hidden" name="periode" value="<?= e($period) ?>">
                    <input type="hidden" name="siklus" value="<?= e($cycleCode) ?>">
                    <button class="btn btn-outline btn-small" type="submit"><?= $reportRecord ? 'Perbarui Draft' : 'Simpan Draft Laporan' ?></button>
                </form>
            <?php elseif ($range !== 'bulanan'): ?>
                <small class="muted">Penyimpanan dan validasi dilakukan per bulan.</small>
            <?php elseif ($reportStatus === 'Valid'): ?>
                <small class="muted">Disusun oleh <?= e($reportRecord['nama_penyusun'] ?? '—') ?></small>
            <?php elseif ((int)$cycleData['jumlah_jurnal'] === 0): ?>
                <small class="muted">Belum ada jurnal untuk siklus ini.</small>
            <?php elseif ($periodLocked): ?>
                <small class="muted">Periode sudah dikunci.</small>
            <?php endif; ?>
            <?php if ($reportRecord && !empty($reportRecord['catatan_koreksi'])): ?>
                <p class="report-correction-note"><strong>Catatan koreksi:</strong> <?= e($reportRecord['catatan_koreksi']) ?></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>

<section class="panel">
    <div class="panel-heading"><h2>Neraca saldo ringkas</h2><span class="muted">Posisi sampai <?= e($endPeriodLabel) ?></span></div>
    <?php if (!$trialBalance): ?>
        <p class="empty-state">Belum ada saldo akun pada periode ini.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Kode</th><th>Akun</th><th class="text-right">Debit</th><th class="text-right">Kredit</th></tr></thead>
            <tbody>
            <?php foreach ($trialBalance as $row): ?>
                <tr><td><?= e($row['kode_akun']) ?></td><td><?= e($row['nama_akun']) ?></td><td class="text-right"><?= e(rupiah($row['debit'])) ?></td><td class="text-right"><?= e(rupiah($row['kredit'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="2">Total</th><th class="text-right"><?= e(rupiah($trialDebit)) ?></th><th class="text-right"><?= e(rupiah($trialCredit)) ?></th></tr></tfoot>
        </table></div>
        <p class="report-footnote">Neraca saldo bersifat kumulatif sampai akhir periode yang dipilih. Nilai debit dan kredit dihitung dari saldo normal ak_akun.</p>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel-heading"><h2>Laba rugi ringkas</h2><span class="muted"><?= e($rangeLabel) ?> dibanding <?= e($previousStart . ' s.d. ' . $previousEnd) ?></span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Pos</th><th class="text-right"><?= e($rangeLabel) ?></th><th class="text-right">Periode sebelumnya</th><th class="text-right">Perubahan</th></tr></thead>
        <tbody>
        <?php foreach ([
            'Pendapatan' => 'pendapatan',
            'Beban operasional' => 'beban',
            'Laba bersih' => 'laba_bersih',
        ] as $label => $key): ?>
            <?php
                $currentValue = (float)$currentProfitLoss[$key];
                $previousValue = (float)$previousProfitLoss[$key];
                $change = $changePercent($currentValue, $previousValue);
            ?>
            <tr>
                <td><?= e($label) ?></td>
                <td class="text-right"><?= e(rupiah($currentValue)) ?></td>
                <td class="text-right"><?= e(rupiah($previousValue)) ?></td>
                <td class="text-right">
                    <?php if ($change === null): ?><span class="muted">—</span>
                    <?php else: ?><span class="change-chip <?= $change >= 0 ? 'change-positive' : 'change-negative' ?>"><?= ($change > 0 ? '+' : '') . number_format($change, 1, ',', '.') ?>%</span><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p class="report-footnote">Laporan laba rugi mengikuti jurnal Posted pada periode. Untuk rentang triwulan dan tahunan, nilai bulanan dijumlahkan oleh aplikasi.</p>
</section>

<section class="panel no-print">
    <div class="panel-heading"><h2>Riwayat laporan periode <?= e($period) ?></h2><a href="<?= e(appUrl('validasi_laporan.php?periode=' . rawurlencode($period))) ?>">Buka Validasi Laporan</a></div>
    <?php if (!$cycleReports): ?>
        <p class="empty-state">Belum ada draft laporan yang disimpan untuk bulan ini. Gunakan tombol Simpan Draft Laporan pada kartu siklus.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Siklus</th><th class="text-right">Nilai laporan</th><th>Status</th><th>Penyusun</th><th>Validator</th></tr></thead>
            <tbody>
            <?php foreach ($cycleReports as $cycleCode => $record): ?>
                <tr><td><?= e($cycleNames[$cycleCode] ?? $cycleCode) ?></td><td class="text-right"><?= e(rupiah($record['total_nilai'])) ?></td><td><span class="pill <?= e($statusClass($record['status_validasi'])) ?>"><?= e($record['status_validasi']) ?></span></td><td><?= e($record['nama_penyusun'] ?? '—') ?></td><td><?= e($record['nama_validator'] ?? '—') ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
