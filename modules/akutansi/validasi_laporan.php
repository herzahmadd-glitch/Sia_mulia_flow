<?php
require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$user = currentUser();
$userId = (int)($user['id_user'] ?? 0);
$userRole = (string)($user['nama_role'] ?? '');
$pageTitle = 'Validasi Laporan';
$activePage = 'validasi_laporan.php';

$access = akutansiAccess($pdo, $userId, 'Jurnal & Laporan');
if (!$access || (int)$access['bisa_lihat'] !== 1) {
    http_response_code(403);
    exit('Akun Anda tidak memiliki akses untuk melihat Validasi Laporan.');
}

function validationRedirect(string $period): never
{
    header('Location: ' . appUrl('validasi_laporan.php') . '?periode=' . rawurlencode($period));
    exit;
}

function validationCall(PDO $pdo, string $sql, array $params): array
{
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $rows = [];
    do {
        if ($statement->columnCount() > 0) {
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        }
    } while ($statement->nextRowset());
    $statement->closeCursor();
    return $rows;
}

$period = trim((string)($_GET['periode'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
    $period = date('Y-m');
}
$flash = $_SESSION['validation_flash'] ?? null;
unset($_SESSION['validation_flash']);
$isManager = (isFullAdmin() || $userRole === 'Manajer Keuangan & Akuntansi') && (int)$access['bisa_setujui'] === 1;
$canRunValidation = (int)$access['bisa_input'] === 1 || $isManager;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string)($_POST['action'] ?? '');
    $postPeriod = trim((string)($_POST['periode'] ?? $period));
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $postPeriod)) {
        $postPeriod = $period;
    }

    try {
        if ($action === 'run_validation') {
            if (!$canRunValidation) {
                throw new RuntimeException('Akun Anda tidak memiliki hak untuk menjalankan validasi periode.');
            }
            validationCall($pdo, 'CALL sp_validasi_periode(?, ?)', [$postPeriod, $userId]);
            $_SESSION['validation_flash'] = ['type' => 'success', 'message' => 'Pemeriksaan periode ' . $postPeriod . ' berhasil dijalankan ulang.'];
        } elseif ($action === 'lock_period') {
            if (!$isManager) {
                throw new RuntimeException('Penguncian periode hanya dapat dilakukan Manajer Keuangan & Akuntansi.');
            }
            validationCall($pdo, 'CALL sp_kunci_periode(?, ?)', [$postPeriod, $userId]);
            $_SESSION['validation_flash'] = ['type' => 'success', 'message' => 'Periode ' . $postPeriod . ' berhasil dikunci. Buku besar periode tersebut telah disimpan.'];
        } elseif ($action === 'approve_report' || $action === 'request_correction') {
            if (!$isManager) {
                throw new RuntimeException('Validasi laporan hanya dapat dilakukan Manajer Keuangan & Akuntansi.');
            }
            $reportId = (int)($_POST['id_laporan'] ?? 0);
            $report = fetchOne($pdo,
                'SELECT id_laporan, status_validasi, id_user_penyusun
                 FROM ak_laporan_siklus WHERE id_laporan = :id AND periode = :periode LIMIT 1',
                ['id' => $reportId, 'periode' => $postPeriod]
            );
            if (!$report) {
                throw new RuntimeException('Laporan yang akan divalidasi tidak ditemukan.');
            }
            if ((int)$report['id_user_penyusun'] === $userId) {
                throw new RuntimeException('Penyusun laporan tidak boleh memvalidasi laporannya sendiri.');
            }
            if ($report['status_validasi'] === 'Valid') {
                throw new RuntimeException('Laporan sudah Valid dan terkunci.');
            }

            if ($action === 'approve_report') {
                $checkSummary = fetchOne($pdo,
                    "SELECT COUNT(*) AS total,
                            SUM(CASE WHEN status = 'Lulus' THEN 0 ELSE 1 END) AS belum_lulus
                     FROM ak_hasil_validasi_periode
                     WHERE periode = :periode",
                    ['periode' => $postPeriod]
                );
                if (!$checkSummary || (int)$checkSummary['total'] < 6 || (int)$checkSummary['belum_lulus'] > 0) {
                    throw new RuntimeException('Laporan belum dapat disetujui. Jalankan validasi periode dan pastikan keenam pemeriksaan berstatus Lulus.');
                }
                $stmt = $pdo->prepare(
                    "UPDATE ak_laporan_siklus
                     SET status_validasi = 'Valid', id_user_validator = :validator_set,
                         tgl_validasi = NOW(), catatan_koreksi = NULL
                     WHERE id_laporan = :id AND id_user_penyusun <> :validator_check
                       AND status_validasi IN ('Draft', 'Perlu Koreksi')"
                );
                $stmt->execute(['validator_set' => $userId, 'validator_check' => $userId, 'id' => $reportId]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('Laporan tidak berubah. Periksa status laporan dan pemisahan tugas.');
                }
                $_SESSION['validation_flash'] = ['type' => 'success', 'message' => 'Laporan berhasil divalidasi dan dikunci.'];
            } else {
                $note = trim((string)($_POST['catatan_koreksi'] ?? ''));
                if ($note === '') {
                    throw new RuntimeException('Catatan koreksi wajib diisi ketika mengembalikan laporan.');
                }
                if (mb_strlen($note) > 255) {
                    $note = mb_substr($note, 0, 255);
                }
                $stmt = $pdo->prepare(
                    "UPDATE ak_laporan_siklus
                     SET status_validasi = 'Perlu Koreksi', id_user_validator = :validator_set,
                         catatan_koreksi = :catatan
                     WHERE id_laporan = :id AND id_user_penyusun <> :validator_check
                       AND status_validasi IN ('Draft', 'Perlu Koreksi')"
                );
                $stmt->execute(['validator_set' => $userId, 'validator_check' => $userId, 'catatan' => $note, 'id' => $reportId]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('Laporan tidak berubah. Periksa status laporan dan pemisahan tugas.');
                }
                $_SESSION['validation_flash'] = ['type' => 'success', 'message' => 'Laporan dikembalikan kepada penyusun dengan catatan koreksi.'];
            }
        } else {
            throw new RuntimeException('Tindakan tidak dikenali.');
        }
    } catch (Throwable $exception) {
        $_SESSION['validation_flash'] = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
    validationRedirect($postPeriod);
}

$periodInfo = fetchOne($pdo,
    'SELECT periode, status, tgl_kunci FROM ak_periode_akuntansi WHERE periode = :periode LIMIT 1',
    ['periode' => $period]
);
$checks = fetchAll($pdo,
    "SELECT kode_cek, judul, detail, status, dijalankan_at
     FROM ak_hasil_validasi_periode
     WHERE periode = :periode
     ORDER BY CASE kode_cek WHEN 'DEBIT_KREDIT' THEN 1 WHEN 'MIN_2_BARIS' THEN 2 WHEN 'JURNAL_DRAFT' THEN 3 WHEN 'MUTASI_TANPA_JURNAL' THEN 4 WHEN 'ANTREAN_SINKRON' THEN 5 WHEN 'REKONSILIASI' THEN 6 ELSE 99 END",
    ['periode' => $period]
);
$allChecksPassed = count($checks) === 6;
foreach ($checks as $check) {
    if ($check['status'] !== 'Lulus') {
        $allChecksPassed = false;
        break;
    }
}

$reportRows = fetchAll($pdo,
    "SELECT l.id_laporan, l.siklus, l.total_nilai, l.status_validasi, l.catatan_koreksi,
            l.id_user_penyusun, l.id_user_validator, l.created_at, l.tgl_validasi,
            p.nama_lengkap AS nama_penyusun, v.nama_lengkap AS nama_validator
     FROM ak_laporan_siklus l
     LEFT JOIN ak_pengguna p ON p.id_user = l.id_user_penyusun
     LEFT JOIN ak_pengguna v ON v.id_user = l.id_user_validator
     WHERE l.jenis_laporan = 'Laporan Siklus'
       AND l.periode = :periode
     ORDER BY CASE l.siklus WHEN 'Pendapatan' THEN 1 WHEN 'Pengeluaran' THEN 2 WHEN 'Produksi' THEN 3 WHEN 'Penggajian' THEN 4 ELSE 99 END",
    ['periode' => $period]
);
$activeManagerCount = (int)(fetchOne($pdo,
    "SELECT COUNT(*) AS jumlah
     FROM ak_pengguna p INNER JOIN ak_role r ON r.id_role = p.id_role
     WHERE LOWER(CAST(p.status_aktif AS TEXT)) IN ('1','t','true') AND r.nama_role = 'Manajer Keuangan & Akuntansi'"
)['jumlah'] ?? 0);
$periodIsLocked = ($periodInfo['status'] ?? '') === 'Dikunci';
$statusClass = static fn(string $status): string => match ($status) {
    'Lulus', 'Valid' => 'pill-success',
    'Perlu Ditinjau', 'Draft' => 'pill-warning',
    'Gagal', 'Perlu Koreksi' => 'pill-danger',
    default => 'pill-warning',
};

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="hasil-validasi-' . $period . '.csv"');
    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Kode cek', 'Pemeriksaan', 'Detail', 'Status', 'Waktu pemeriksaan'], ';');
    foreach ($checks as $check) {
        fputcsv($output, [$check['kode_cek'], $check['judul'], $check['detail'], $check['status'], $check['dijalankan_at']], ';');
    }
    fclose($output);
    exit;
}

require __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="<?= e(appUrl('assets/reports.css')) ?>">
<div class="page-heading">
    <div><h1>Validasi Laporan</h1><p>Pemeriksaan sebelum laporan dan periode akuntansi dikunci.</p></div>
    <form method="get" class="validation-period-form no-print"><label for="periode">Periode</label><input id="periode" type="month" name="periode" value="<?= e($period) ?>"><button class="btn btn-outline" type="submit">Tampilkan</button></form>
</div>

<?php if ($flash): ?>
    <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-danger' ?> no-print"><?= e($flash['message']) ?></div>
<?php endif; ?>

<section class="panel validation-panel">
    <div class="panel-heading">
        <div><h2>Hasil pemeriksaan · <?= e($period) ?></h2><p class="muted">Status periode: <strong><?= e($periodInfo['status'] ?? 'Belum dibuat') ?></strong></p></div>
        <?php if ($canRunValidation && !$periodIsLocked): ?>
            <form method="post" class="no-print"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="run_validation"><input type="hidden" name="periode" value="<?= e($period) ?>"><button class="btn btn-primary" type="submit">Jalankan ulang</button></form>
        <?php endif; ?>
    </div>
    <?php if (!$checks): ?>
        <div class="empty-state">Belum ada hasil pemeriksaan untuk periode ini. Tekan <strong>Jalankan ulang</strong> untuk memulai enam pemeriksaan.</div>
    <?php else: ?>
        <div class="validation-check-list">
            <?php foreach ($checks as $check): ?>
                <?php $symbol = $check['status'] === 'Lulus' ? '✓' : ($check['status'] === 'Perlu Ditinjau' ? '!' : '×'); ?>
                <article class="validation-check-row">
                    <span class="validation-symbol <?= e($statusClass($check['status'])) ?>"><?= e($symbol) ?></span>
                    <div class="validation-check-text"><strong><?= e($check['judul']) ?></strong><small><?= e($check['detail'] ?? '') ?></small></div>
                    <span class="pill <?= e($statusClass($check['status'])) ?>"><?= e($check['status']) ?></span>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="validation-actions no-print">
            <a class="btn btn-outline" href="<?= e(appUrl('validasi_laporan.php?periode=' . rawurlencode($period) . '&export=csv')) ?>">Ekspor hasil CSV</a>
            <?php if ($isManager && !$periodIsLocked): ?>
                <form method="post" onsubmit="return confirm('Kunci periode <?= e($period) ?>? Setelah dikunci, periode tidak dapat dibuka kembali melalui aplikasi.');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="lock_period"><input type="hidden" name="periode" value="<?= e($period) ?>">
                    <button class="btn btn-primary" type="submit" <?= !$allChecksPassed ? 'disabled title="Semua enam pemeriksaan harus Lulus"' : '' ?>>Kunci periode</button>
                </form>
            <?php elseif (!$isManager && !$periodIsLocked): ?>
                <span class="muted">Penguncian periode hanya tersedia untuk Manajer Keuangan &amp; Akuntansi.</span>
            <?php endif; ?>
        </div>
        <p class="report-footnote">Periode hanya dapat dikunci jika seluruh enam pemeriksaan berstatus Lulus. Periode yang sudah dikunci tidak dapat dibuka kembali lewat aplikasi.</p>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel-heading"><div><h2>Validasi laporan siklus</h2><p class="muted">Penyusun dan validator wajib merupakan dua pengguna berbeda.</p></div></div>
    <?php if (!$reportRows): ?>
        <p class="empty-state">Belum ada draft laporan. Buka menu Laporan Siklus dan simpan draft laporan per siklus terlebih dahulu.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Siklus</th><th class="text-right">Nilai laporan</th><th>Status</th><th>Penyusun</th><th>Validator</th><th class="no-print">Tindakan</th></tr></thead>
            <tbody>
            <?php foreach ($reportRows as $report): ?>
                <tr>
                    <td><?= e($report['siklus'] === 'Pendapatan' ? 'Penerimaan' : $report['siklus']) ?></td>
                    <td class="text-right"><?= e(rupiah($report['total_nilai'])) ?></td>
                    <td><span class="pill <?= e($statusClass($report['status_validasi'])) ?>"><?= e($report['status_validasi']) ?></span><?php if (!empty($report['catatan_koreksi'])): ?><small class="report-inline-note"><?= e($report['catatan_koreksi']) ?></small><?php endif; ?></td>
                    <td><?= e($report['nama_penyusun'] ?? '—') ?></td>
                    <td><?= e($report['nama_validator'] ?? '—') ?></td>
                    <td class="no-print">
                        <?php if ($isManager && !$periodIsLocked && (int)$report['id_user_penyusun'] !== $userId && $report['status_validasi'] !== 'Valid'): ?>
                            <div class="approval-actions">
                                <form method="post" onsubmit="return confirm('Setujui laporan ini?');"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="approve_report"><input type="hidden" name="periode" value="<?= e($period) ?>"><input type="hidden" name="id_laporan" value="<?= (int)$report['id_laporan'] ?>"><button class="btn btn-primary btn-small" type="submit" <?= !$allChecksPassed ? 'disabled title="Jalankan validasi dan pastikan semua cek Lulus"' : '' ?>>Validasi</button></form>
                                <form method="post" class="correction-form"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="request_correction"><input type="hidden" name="periode" value="<?= e($period) ?>"><input type="hidden" name="id_laporan" value="<?= (int)$report['id_laporan'] ?>"><input type="text" name="catatan_koreksi" maxlength="255" placeholder="Catatan koreksi" required><button class="btn btn-outline btn-small" type="submit">Kembalikan</button></form>
                            </div>
                        <?php elseif ($report['status_validasi'] === 'Valid'): ?>
                            <span class="muted">Terkunci</span>
                        <?php else: ?>
                            <span class="muted">Menunggu validator</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>

<?php if ($activeManagerCount === 0 && in_array($userRole, ['Staff Akuntansi', 'Administrator Sistem'], true)): ?>
    <section class="panel no-print manager-setup-notice">
        <h2>Belum ada akun Manajer Keuangan &amp; Akuntansi aktif</h2>
        <p class="muted">Buat akun manajer terpisah agar persetujuan laporan dan penguncian periode dapat diuji. Untuk penerapan sebenarnya, akun ini harus digunakan oleh orang yang berbeda dari penyusun laporan.</p>
        <a class="btn btn-outline" href="<?= e(appUrl('buat_akun_manajer.php')) ?>">Buat akun Manajer Keuangan &amp; Akuntansi</a>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
