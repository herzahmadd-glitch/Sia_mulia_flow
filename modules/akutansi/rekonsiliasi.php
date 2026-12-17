<?php
require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$pageTitle = 'Rekonsiliasi Kas-Bank';
$activePage = 'rekonsiliasi.php';
$user = currentUser();
$userId = (int)($user['id_user'] ?? 0);
$userRole = (string)($user['nama_role'] ?? '');

$access = akutansiAccess($pdo, $userId, 'Jurnal & Laporan');
if (isFullAdmin()) { $userRole = 'Staff Akuntansi'; }
if (!$access || (int)$access['bisa_lihat'] !== 1) {
    http_response_code(403);
    exit('Akun Anda tidak memiliki akses untuk melihat Rekonsiliasi Kas-Bank.');
}

function reconDrain(PDOStatement $statement): void
{
    try {
        while ($statement->nextRowset()) {
            // Bersihkan seluruh result set dari CALL agar koneksi PDO siap dipakai lagi.
        }
    } catch (Throwable $ignored) {
        // Beberapa driver MariaDB tidak mengizinkan nextRowset setelah result set terakhir.
    }
    $statement->closeCursor();
}

function reconParseDate(string $value): ?string
{
    $value = trim($value);
    foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y'] as $format) {
        $date = DateTimeImmutable::createFromFormat($format, $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
            return $date->format('Y-m-d');
        }
    }
    return null;
}

function reconParseAmount(string $value): ?float
{
    $value = trim(str_replace(["\xC2\xA0", ' '], '', $value));
    if ($value === '') {
        return null;
    }
    $negative = false;
    if (str_starts_with($value, '(') && str_ends_with($value, ')')) {
        $negative = true;
        $value = substr($value, 1, -1);
    }
    $value = preg_replace('/^(Rp|IDR)/iu', '', $value);
    $value = str_replace(["'", '`'], '', $value);
    if (str_starts_with($value, '-')) {
        $negative = !$negative;
        $value = substr($value, 1);
    } elseif (str_starts_with($value, '+')) {
        $value = substr($value, 1);
    }
    if ($value === '' || !preg_match('/^[0-9.,]+$/', $value)) {
        return null;
    }

    $lastComma = strrpos($value, ',');
    $lastDot = strrpos($value, '.');
    if ($lastComma !== false && $lastDot !== false) {
        if ($lastComma > $lastDot) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } else {
            $value = str_replace(',', '', $value);
        }
    } elseif ($lastComma !== false) {
        $decimals = strlen($value) - $lastComma - 1;
        $value = ($decimals === 3) ? str_replace(',', '', $value) : str_replace(',', '.', $value);
    } elseif ($lastDot !== false) {
        $decimals = strlen($value) - $lastDot - 1;
        if ($decimals === 3) {
            $value = str_replace('.', '', $value);
        }
    }
    if (!is_numeric($value)) {
        return null;
    }
    $amount = (float)$value;
    return $negative ? -$amount : $amount;
}

function reconStatusClass(string $status): string
{
    return match ($status) {
        'Cocok', 'Sesuai' => 'pill-success',
        'Belum Dicocokkan', 'Menunggu' => 'pill-warning',
        'Belum Ada Jurnal', 'Tidak Sesuai', 'Gagal' => 'pill-danger',
        default => 'pill-warning',
    };
}

function reconRedirect(int $accountId, string $period): never
{
    header('Location: ' . appUrl('rekonsiliasi.php') . '?id_rekening=' . $accountId . '&periode=' . rawurlencode($period));
    exit;
}

$success = (string)($_SESSION['recon_success'] ?? '');
$error = (string)($_SESSION['recon_error'] ?? '');
unset($_SESSION['recon_success'], $_SESSION['recon_error']);

$activeBanks = fetchAll($pdo,
    "SELECT r.id_rekening, r.nama_bank, r.no_rekening, r.atas_nama, r.kode_akun, a.nama_akun
     FROM ak_rekening_bank r
     INNER JOIN ak_akun a ON a.kode_akun = r.kode_akun
     WHERE r.status_aktif = 1
     ORDER BY r.nama_bank, r.id_rekening"
);
$period = trim((string)($_GET['periode'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
    $period = date('Y-m');
}
$accountId = (int)($_GET['id_rekening'] ?? ($activeBanks[0]['id_rekening'] ?? 0));
$selectedBank = null;
foreach ($activeBanks as $bank) {
    if ((int)$bank['id_rekening'] === $accountId) {
        $selectedBank = $bank;
        break;
    }
}
if (!$selectedBank && $activeBanks) {
    $selectedBank = $activeBanks[0];
    $accountId = (int)$selectedBank['id_rekening'];
}

$staffKasir = fetchAll($pdo,
    "SELECT p.id_user, p.nama_lengkap, p.username, r.nama_role
     FROM ak_pengguna p INNER JOIN ak_role r ON r.id_role = p.id_role
     WHERE p.status_aktif = 1 AND r.nama_role = 'Staff Kasir'
     ORDER BY p.nama_lengkap"
);
$staffAkuntansi = fetchAll($pdo,
    "SELECT p.id_user, p.nama_lengkap, p.username, r.nama_role
     FROM ak_pengguna p INNER JOIN ak_role r ON r.id_role = p.id_role
     WHERE p.status_aktif = 1 AND r.nama_role = 'Staff Akuntansi'
     ORDER BY p.nama_lengkap"
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string)($_POST['action'] ?? '');
    $postAccountId = (int)($_POST['id_rekening'] ?? 0);
    $postPeriod = trim((string)($_POST['periode'] ?? ''));
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $postPeriod)) {
        $postPeriod = date('Y-m');
    }

    try {
        if (!$selectedBank && !in_array($postAccountId, array_map(static fn($b) => (int)$b['id_rekening'], $activeBanks), true)) {
            throw new RuntimeException('Pilih rekening bank yang aktif.');
        }
        $postBankExists = fetchOne($pdo,
            'SELECT id_rekening FROM ak_rekening_bank WHERE id_rekening = :id AND status_aktif = 1',
            ['id' => $postAccountId]
        );
        if (!$postBankExists) {
            throw new RuntimeException('Rekening bank tidak ditemukan atau tidak aktif.');
        }
        if ((int)$access['bisa_input'] !== 1 && $action !== 'match') {
            throw new RuntimeException('Akun Anda tidak memiliki hak input untuk tindakan ini.');
        }

        if ($action === 'upload') {
            if (empty($_FILES['file_rekening_koran']) || $_FILES['file_rekening_koran']['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Pilih file CSV rekening koran yang valid.');
            }
            $file = $_FILES['file_rekening_koran'];
            if ((int)$file['size'] > 2 * 1024 * 1024) {
                throw new RuntimeException('Ukuran file maksimal 2 MB.');
            }
            $originalName = basename((string)$file['name']);
            if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'csv') {
                throw new RuntimeException('Tahap ini menerima file CSV. PDF belum diaktifkan pada versi ini.');
            }
            $saldoRaw = trim((string)($_POST['saldo_akhir_bank'] ?? ''));
            $saldoAkhir = reconParseAmount($saldoRaw);
            if ($saldoAkhir === null || !is_finite($saldoAkhir)) {
                throw new RuntimeException('Saldo akhir rekening koran harus berupa angka yang valid.');
            }
            // Satu unggahan per rekening-periode untuk mencegah mutasi yang sama masuk dua kali.
            $existingUpload = fetchOne($pdo,
                'SELECT id_upload FROM ak_rekening_koran_upload WHERE id_rekening = :rekening AND BINARY periode = BINARY :periode LIMIT 1',
                ['rekening' => $postAccountId, 'periode' => $postPeriod]
            );
            if ($existingUpload) {
                throw new RuntimeException('Rekening koran untuk rekening dan periode ini sudah pernah diunggah. Impor ulang diblokir agar mutasi tidak tercatat dua kali.');
            }
            $handle = fopen($file['tmp_name'], 'rb');
            if (!$handle) {
                throw new RuntimeException('File CSV tidak dapat dibaca.');
            }
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                fclose($handle);
                throw new RuntimeException('File CSV kosong.');
            }
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            rewind($handle);
            $header = fgetcsv($handle, null, $delimiter, '"', '');
            if (!$header || count($header) < 3) {
                fclose($handle);
                throw new RuntimeException('Header CSV tidak sesuai. Gunakan template yang disediakan.');
            }
            $header = array_map(static function ($column) {
                $column = preg_replace('/^\xEF\xBB\xBF/', '', (string)$column);
                return strtolower(trim($column));
            }, $header);
            $requiredHeaders = ['tanggal', 'uraian', 'nominal'];
            foreach ($requiredHeaders as $requiredHeader) {
                if (!in_array($requiredHeader, $header, true)) {
                    fclose($handle);
                    throw new RuntimeException('Kolom wajib CSV: tanggal, uraian, nominal. Kolom no_referensi_bank bersifat opsional.');
                }
            }
            $indexDate = array_search('tanggal', $header, true);
            $indexDescription = array_search('uraian', $header, true);
            $indexAmount = array_search('nominal', $header, true);
            $indexReference = array_search('no_referensi_bank', $header, true);
            $rows = [];
            $lineNumber = 1;
            while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
                $lineNumber++;
                if ($row === [null] || (count($row) === 1 && trim((string)$row[0]) === '')) {
                    continue;
                }
                $date = reconParseDate((string)($row[$indexDate] ?? ''));
                $description = trim((string)($row[$indexDescription] ?? ''));
                $amount = reconParseAmount((string)($row[$indexAmount] ?? ''));
                $reference = $indexReference !== false ? trim((string)($row[$indexReference] ?? '')) : '';
                if (!$date) {
                    throw new RuntimeException("Tanggal pada baris {$lineNumber} tidak valid. Gunakan YYYY-MM-DD atau DD/MM/YYYY.");
                }
                if (substr($date, 0, 7) !== $postPeriod) {
                    throw new RuntimeException("Tanggal pada baris {$lineNumber} tidak berada pada periode {$postPeriod}.");
                }
                if ($description === '' || mb_strlen($description) > 200) {
                    throw new RuntimeException("Uraian pada baris {$lineNumber} wajib diisi dan maksimal 200 karakter.");
                }
                if ($amount === null || !is_finite($amount) || abs($amount) < 0.00001) {
                    throw new RuntimeException("Nominal pada baris {$lineNumber} tidak valid atau bernilai nol.");
                }
                if (mb_strlen($reference) > 30) {
                    throw new RuntimeException("Referensi bank pada baris {$lineNumber} maksimal 30 karakter.");
                }
                $rows[] = [
                    'tanggal' => $date,
                    'uraian' => $description,
                    'nominal' => $amount,
                    'referensi' => $reference !== '' ? $reference : null,
                ];
            }
            fclose($handle);
            if (!$rows) {
                throw new RuntimeException('Tidak ada baris mutasi yang dapat diimpor.');
            }

            $pdo->beginTransaction();
            $insertUpload = $pdo->prepare(
                'INSERT INTO ak_rekening_koran_upload
                 (id_rekening, periode, nama_berkas, jumlah_mutasi, saldo_akhir_bank, id_user)
                 VALUES (:rekening, :periode, :berkas, :jumlah, :saldo, :user)'
            );
            $insertUpload->execute([
                'rekening' => $postAccountId,
                'periode' => $postPeriod,
                'berkas' => mb_substr($originalName, 0, 150),
                'jumlah' => count($rows),
                'saldo' => $saldoAkhir,
                'user' => $userId,
            ]);
            $uploadId = (int)$pdo->lastInsertId();
            $insertMutation = $pdo->prepare(
                'INSERT INTO ak_mutasi_bank
                 (id_upload, id_rekening, tanggal, uraian, nominal, no_referensi_bank)
                 VALUES (:upload, :rekening, :tanggal, :uraian, :nominal, :referensi)'
            );
            foreach ($rows as $row) {
                $insertMutation->execute([
                    'upload' => $uploadId,
                    'rekening' => $postAccountId,
                    'tanggal' => $row['tanggal'],
                    'uraian' => $row['uraian'],
                    'nominal' => $row['nominal'],
                    'referensi' => $row['referensi'],
                ]);
            }
            $pdo->commit();
            $_SESSION['recon_success'] = count($rows) . ' mutasi berhasil diimpor dari rekening koran.';
            reconRedirect($postAccountId, $postPeriod);
        }

        if ($action === 'match') {
            $stmt = $pdo->prepare('CALL sp_cocokkan_mutasi(:rekening, :periode)');
            $stmt->execute(['rekening' => $postAccountId, 'periode' => $postPeriod]);
            reconDrain($stmt);
            $_SESSION['recon_success'] = 'Pencocokan otomatis selesai. Periksa status setiap mutasi di bawah.';
            reconRedirect($postAccountId, $postPeriod);
        }

        if ($action === 'auto_journal') {
            $mutationId = (int)($_POST['id_mutasi_bank'] ?? 0);
            $postPeriodStart = DateTimeImmutable::createFromFormat('!Y-m-d', $postPeriod . '-01');
            $postPeriodEnd = $postPeriodStart->modify('+1 month')->format('Y-m-d');
            $mutation = fetchOne($pdo,
                'SELECT id_mutasi_bank, status_cocok, nominal FROM ak_mutasi_bank
                 WHERE id_mutasi_bank = :id AND id_rekening = :rekening
                   AND tanggal >= :period_start AND tanggal < :period_end',
                ['id' => $mutationId, 'rekening' => $postAccountId, 'period_start' => $postPeriodStart->format('Y-m-d'), 'period_end' => $postPeriodEnd]
            );
            if (!$mutation || $mutation['status_cocok'] !== 'Belum Ada Jurnal') {
                throw new RuntimeException('Mutasi tidak ditemukan atau statusnya bukan Belum Ada Jurnal. Jalankan pencocokan otomatis terlebih dahulu.');
            }
            if ((float)$mutation['nominal'] > 0 && (string)($_POST['konfirmasi_bunga'] ?? '') !== '1') {
                throw new RuntimeException('Mutasi masuk hanya boleh dijurnal otomatis jika benar-benar merupakan bunga atau jasa giro bank.');
            }
            $call = $pdo->prepare('CALL sp_buat_jurnal_mutasi(:id_mutasi, :id_user, @recon_no_jurnal)');
            $call->execute(['id_mutasi' => $mutationId, 'id_user' => $userId]);
            reconDrain($call);
            $out = $pdo->query('SELECT @recon_no_jurnal AS no_jurnal')->fetchColumn();
            if (!$out) {
                throw new RuntimeException('Jurnal tidak berhasil dibuat. Periksa antrean_jurnal untuk melihat pesan kegagalan.');
            }
            $_SESSION['recon_success'] = 'Jurnal otomatis berhasil dibuat: ' . $out;
            reconRedirect($postAccountId, $postPeriod);
        }

        if ($action === 'reconcile') {
            if (!in_array($userRole, ['Staff Akuntansi', 'Staff Kasir'], true)) {
                throw new RuntimeException('Rekonsiliasi harus dilakukan oleh Staff Kasir dan Staff Akuntansi. Login dengan salah satu peran tersebut.');
            }
            $otherUserId = (int)($_POST['other_user_id'] ?? 0);
            if ($userRole === 'Staff Akuntansi') {
                $idAkuntansi = $userId;
                $idKasir = $otherUserId;
                $allowedOther = array_map(static fn($person) => (int)$person['id_user'], $staffKasir);
            } else {
                $idKasir = $userId;
                $idAkuntansi = $otherUserId;
                $allowedOther = array_map(static fn($person) => (int)$person['id_user'], $staffAkuntansi);
            }
            if ($otherUserId === $userId || !in_array($otherUserId, $allowedOther, true)) {
                throw new RuntimeException('Pilih pengguna aktif dengan peran berlawanan (Staff Kasir dan Staff Akuntansi harus berbeda).');
            }
            $hasUpload = fetchOne($pdo,
                'SELECT id_upload FROM ak_rekening_koran_upload WHERE id_rekening = :rekening AND periode = :periode ORDER BY uploaded_at DESC, id_upload DESC LIMIT 1',
                ['rekening' => $postAccountId, 'periode' => $postPeriod]
            );
            if (!$hasUpload) {
                throw new RuntimeException('Unggah rekening koran untuk rekening dan periode ini terlebih dahulu.');
            }
            $call = $pdo->prepare('CALL sp_rekonsiliasi(:rekening, :periode, :kasir, :akuntansi)');
            $call->execute([
                'rekening' => $postAccountId,
                'periode' => $postPeriod,
                'kasir' => $idKasir,
                'akuntansi' => $idAkuntansi,
            ]);
            $result = $call->fetch(PDO::FETCH_ASSOC) ?: null;
            reconDrain($call);
            if (!$result) {
                $result = fetchOne($pdo,
                    'SELECT saldo_bank AS saldo_rekening_koran, saldo_buku, selisih, status
                     FROM ak_rekonsiliasi_kas_bank WHERE id_rekening = :rekening AND BINARY periode = BINARY :periode',
                    ['rekening' => $postAccountId, 'periode' => $postPeriod]
                );
            }
            $_SESSION['recon_success'] = 'Perhitungan rekonsiliasi selesai. Status: ' . ($result['status'] ?? 'diproses') . '.';
            reconRedirect($postAccountId, $postPeriod);
        }

        throw new RuntimeException('Tindakan tidak dikenali.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['recon_error'] = 'Proses gagal: ' . $exception->getMessage();
        reconRedirect($postAccountId > 0 ? $postAccountId : $accountId, $postPeriod);
    }
}

$latestUpload = null;
$mutations = [];
$reconciliation = null;
$uploadHistory = [];
if ($selectedBank) {
    $latestUpload = fetchOne($pdo,
        'SELECT id_upload, nama_berkas, jumlah_mutasi, saldo_akhir_bank, uploaded_at
         FROM ak_rekening_koran_upload WHERE id_rekening = :rekening AND BINARY periode = BINARY :periode
         ORDER BY uploaded_at DESC, id_upload DESC LIMIT 1',
        ['rekening' => $accountId, 'periode' => $period]
    );
    $periodStart = DateTimeImmutable::createFromFormat('!Y-m-d', $period . '-01');
    $periodEnd = $periodStart->modify('+1 month')->format('Y-m-d');
    $mutations = fetchAll($pdo,
        'SELECT m.id_mutasi_bank, m.tanggal, m.uraian, m.nominal, m.no_referensi_bank,
                m.status_cocok, m.no_jurnal, j.status_posting
         FROM ak_mutasi_bank m LEFT JOIN ak_jurnal_umum j ON j.no_jurnal = m.no_jurnal
         WHERE m.id_rekening = :rekening AND m.tanggal >= :period_start AND m.tanggal < :period_end
         ORDER BY m.tanggal, m.id_mutasi_bank',
        ['rekening' => $accountId, 'period_start' => $periodStart->format('Y-m-d'), 'period_end' => $periodEnd]
    );
    $reconciliation = fetchOne($pdo,
        'SELECT r.*, uk.nama_lengkap AS nama_kasir, ua.nama_lengkap AS nama_akuntansi
         FROM ak_rekonsiliasi_kas_bank r
         INNER JOIN ak_pengguna uk ON uk.id_user = r.id_user_kasir
         LEFT JOIN ak_pengguna ua ON ua.id_user = r.id_user_akuntansi
         WHERE r.id_rekening = :rekening AND r.periode = :periode',
        ['rekening' => $accountId, 'periode' => $period]
    );
    $uploadHistory = fetchAll($pdo,
        'SELECT id_upload, nama_berkas, jumlah_mutasi, saldo_akhir_bank, uploaded_at
         FROM ak_rekening_koran_upload WHERE id_rekening = :rekening AND BINARY periode = BINARY :periode
         ORDER BY uploaded_at DESC, id_upload DESC LIMIT 5',
        ['rekening' => $accountId, 'periode' => $period]
    );
}

$counterpartUsers = $userRole === 'Staff Akuntansi' ? $staffKasir : ($userRole === 'Staff Kasir' ? $staffAkuntansi : []);
$needsKasirAccount = $userRole === 'Staff Akuntansi' && count($staffKasir) === 0;
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div>
        <h1>Rekonsiliasi Kas-Bank</h1>
        <p>Unggah rekening koran, cocokkan mutasi, dan hitung selisih saldo bank dengan buku.</p>
    </div>
</div>

<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<?php if (!$activeBanks): ?>
    <section class="panel">
        <div class="alert alert-danger">Belum ada rekening bank aktif. Tambahkan rekening terlebih dahulu pada master ak_rekening_bank.</div>
    </section>
<?php else: ?>
    <section class="panel recon-filter-panel">
        <form method="get" class="recon-filter">
            <label>Rekening bank
                <select name="id_rekening" required>
                    <?php foreach ($activeBanks as $bank): ?>
                        <option value="<?= (int)$bank['id_rekening'] ?>" <?= (int)$bank['id_rekening'] === $accountId ? 'selected' : '' ?>>
                            <?= e($bank['nama_bank']) ?> · <?= e($bank['no_rekening']) ?> · <?= e($bank['nama_akun']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Periode
                <input type="month" name="periode" value="<?= e($period) ?>" required>
            </label>
            <button class="btn btn-outline" type="submit">Tampilkan</button>
        </form>
    </section>

    <?php if ($selectedBank): ?>
        <div class="recon-summary-grid">
            <article class="recon-summary-card"><span>Rekening</span><strong><?= e($selectedBank['nama_bank']) ?></strong><small><?= e($selectedBank['no_rekening']) ?> · Akun <?= e($selectedBank['kode_akun']) ?></small></article>
            <article class="recon-summary-card"><span>Saldo rekening koran terakhir</span><strong><?= $latestUpload ? rupiah($latestUpload['saldo_akhir_bank']) : 'Belum diunggah' ?></strong><small><?= $latestUpload ? e($latestUpload['nama_berkas']) : 'Belum ada unggahan periode ini' ?></small></article>
            <article class="recon-summary-card"><span>Jumlah mutasi</span><strong><?= number_format(count($mutations), 0, ',', '.') ?></strong><small><?= count(array_filter($mutations, static fn($m) => $m['status_cocok'] === 'Cocok')) ?> mutasi cocok</small></article>
            <article class="recon-summary-card"><span>Status rekonsiliasi</span><strong><?= e($reconciliation['status'] ?? 'Belum dihitung') ?></strong><small><?= $reconciliation ? 'Selisih ' . rupiah($reconciliation['selisih']) : 'Lakukan rekonsiliasi setelah pemeriksaan mutasi' ?></small></article>
        </div>

        <section class="panel">
            <div class="panel-heading"><h2>1. Unggah rekening koran</h2><a href="<?= e(appUrl('assets/contoh_rekening_koran.csv')) ?>" download>Unduh template CSV</a></div>
            <p class="recon-help">Unggah file CSV maksimal 2 MB. Kolom wajib: <code>tanggal, uraian, nominal</code>. Kolom <code>no_referensi_bank</code> opsional. Nominal positif berarti uang masuk dan negatif berarti uang keluar.</p>
            <form method="post" enctype="multipart/form-data" class="recon-upload-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="action" value="upload">
                <input type="hidden" name="id_rekening" value="<?= $accountId ?>">
                <input type="hidden" name="periode" value="<?= e($period) ?>">
                <label>File rekening koran (CSV)<input type="file" name="file_rekening_koran" accept=".csv,text/csv" required></label>
                <label>Saldo akhir menurut bank (Rp)<input type="text" name="saldo_akhir_bank" placeholder="Contoh: 12500000 atau 12.500.000" required></label>
                <button class="btn btn-primary" type="submit" <?= (int)$access['bisa_input'] !== 1 ? 'disabled' : '' ?>>Unggah rekening koran</button>
            </form>
        </section>

        <section class="panel">
            <div class="panel-heading"><h2>2. Pencocokan mutasi</h2>
                <form method="post" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="match">
                    <input type="hidden" name="id_rekening" value="<?= $accountId ?>">
                    <input type="hidden" name="periode" value="<?= e($period) ?>">
                    <button class="btn btn-outline" type="submit" <?= !$mutations || (int)$access['bisa_input'] !== 1 ? 'disabled' : '' ?>>Cocokkan otomatis</button>
                </form>
            </div>
            <p class="recon-help">Sistem mencocokkan mutasi dengan jurnal Posted pada akun bank berdasarkan nominal, referensi bank, dan tanggal. Mutasi yang tidak cocok perlu diperiksa sebelum rekonsiliasi.</p>
            <div class="table-wrap">
                <table class="recon-table">
                    <thead><tr><th>Tanggal</th><th>Uraian</th><th>Referensi bank</th><th class="text-right">Nominal</th><th>Status</th><th>No. jurnal</th><th>Tindakan</th></tr></thead>
                    <tbody>
                    <?php if (!$mutations): ?>
                        <tr><td colspan="7" class="empty-cell">Belum ada mutasi untuk periode ini. Unggah rekening koran terlebih dahulu.</td></tr>
                    <?php else: foreach ($mutations as $mutation): ?>
                        <tr>
                            <td><?= e(date('d/m/Y', strtotime($mutation['tanggal']))) ?></td>
                            <td class="recon-description"><?= e($mutation['uraian']) ?></td>
                            <td><?= e($mutation['no_referensi_bank'] ?: '—') ?></td>
                            <td class="text-right <?= (float)$mutation['nominal'] < 0 ? 'amount-negative' : 'amount-positive' ?>"><?= rupiah($mutation['nominal']) ?></td>
                            <td><span class="pill <?= e(reconStatusClass($mutation['status_cocok'])) ?>"><?= e($mutation['status_cocok']) ?></span></td>
                            <td><?= e($mutation['no_jurnal'] ?: '—') ?></td>
                            <td>
                                <?php if ($mutation['status_cocok'] === 'Belum Ada Jurnal' && (float)$mutation['nominal'] < 0): ?>
                                    <form method="post" class="inline-form" onsubmit="return confirm('Buat jurnal biaya administrasi bank untuk mutasi ini?')">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="auto_journal">
                                        <input type="hidden" name="id_rekening" value="<?= $accountId ?>"><input type="hidden" name="periode" value="<?= e($period) ?>"><input type="hidden" name="id_mutasi_bank" value="<?= (int)$mutation['id_mutasi_bank'] ?>">
                                        <button class="btn btn-small btn-outline" type="submit">Jurnal biaya bank</button>
                                    </form>
                                <?php elseif ($mutation['status_cocok'] === 'Belum Ada Jurnal' && (float)$mutation['nominal'] > 0): ?>
                                    <form method="post" class="recon-interest-form" onsubmit="return confirm('Pastikan mutasi masuk ini benar-benar bunga atau jasa giro bank. Lanjutkan membuat jurnal pendapatan bunga?')">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="auto_journal">
                                        <input type="hidden" name="id_rekening" value="<?= $accountId ?>"><input type="hidden" name="periode" value="<?= e($period) ?>"><input type="hidden" name="id_mutasi_bank" value="<?= (int)$mutation['id_mutasi_bank'] ?>"><input type="hidden" name="konfirmasi_bunga" value="1">
                                        <button class="btn btn-small btn-outline" type="submit">Jurnal bunga bank</button>
                                    </form>
                                    <small class="recon-caution">Hanya jika mutasi ini bunga/jasa giro.</small>
                                <?php else: ?><span class="muted">—</span><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><h2>3. Hitung rekonsiliasi</h2></div>
            <?php if ($userRole === 'Staff Akuntansi' && $needsKasirAccount): ?>
                <div class="alert alert-danger">Belum ada akun Staff Kasir aktif. Database mewajibkan rekonsiliasi dilakukan oleh dua pengguna berbeda.</div>
                <a class="btn btn-primary" href="<?= e(appUrl('buat_akun_kasir.php')) ?>">Buat akun Staff Kasir</a>
            <?php elseif ($userRole === 'Staff Akuntansi' || $userRole === 'Staff Kasir'): ?>
                <?php if (!$latestUpload): ?><div class="alert alert-danger">Unggah rekening koran untuk periode ini sebelum menghitung rekonsiliasi.</div><?php endif; ?>
                <form method="post" class="recon-run-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="reconcile">
                    <input type="hidden" name="id_rekening" value="<?= $accountId ?>"><input type="hidden" name="periode" value="<?= e($period) ?>">
                    <div class="recon-user-note">Pengguna yang sedang login: <strong><?= e($user['nama_lengkap'] ?? '') ?></strong> (<?= e($userRole) ?>). Pilih petugas dari peran berbeda untuk memenuhi pemisahan tugas.</div>
                    <label><?= $userRole === 'Staff Akuntansi' ? 'Petugas Kasir' : 'Petugas Akuntansi' ?>
                        <select name="other_user_id" required>
                            <option value="">Pilih petugas berbeda</option>
                            <?php foreach ($counterpartUsers as $person): ?>
                                <option value="<?= (int)$person['id_user'] ?>"><?= e($person['nama_lengkap']) ?> (<?= e($person['username']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button class="btn btn-primary" type="submit" <?= !$latestUpload || !$counterpartUsers ? 'disabled' : '' ?>>Hitung rekonsiliasi</button>
                </form>
            <?php else: ?>
                <div class="alert alert-danger">Untuk menghitung rekonsiliasi, login dengan akun Staff Akuntansi atau Staff Kasir.</div>
            <?php endif; ?>

            <?php if ($reconciliation): ?>
                <div class="recon-result-grid">
                    <div><span>Saldo rekening koran</span><strong><?= rupiah($reconciliation['saldo_bank']) ?></strong></div>
                    <div><span>Saldo menurut buku</span><strong><?= rupiah($reconciliation['saldo_buku']) ?></strong></div>
                    <div><span>Selisih (bank − buku)</span><strong><?= rupiah($reconciliation['selisih']) ?></strong></div>
                    <div><span>Status</span><strong><span class="pill <?= e(reconStatusClass($reconciliation['status'])) ?>"><?= e($reconciliation['status']) ?></span></strong></div>
                </div>
                <p class="recon-help">Petugas Kasir: <?= e($reconciliation['nama_kasir']) ?> · Petugas Akuntansi: <?= e($reconciliation['nama_akuntansi'] ?? '—') ?> · Terakhir dihitung: <?= e($reconciliation['tgl_rekonsiliasi']) ?></p>
            <?php endif; ?>
        </section>

        <?php if ($uploadHistory): ?>
            <section class="panel">
                <div class="panel-heading"><h2>Riwayat unggahan periode <?= e($period) ?></h2></div>
                <div class="table-wrap"><table><thead><tr><th>Waktu unggah</th><th>Nama berkas</th><th>Jumlah mutasi</th><th class="text-right">Saldo akhir bank</th></tr></thead><tbody>
                    <?php foreach ($uploadHistory as $upload): ?><tr><td><?= e($upload['uploaded_at']) ?></td><td><?= e($upload['nama_berkas']) ?></td><td><?= number_format((int)$upload['jumlah_mutasi'], 0, ',', '.') ?></td><td class="text-right"><?= rupiah($upload['saldo_akhir_bank']) ?></td></tr><?php endforeach; ?>
                </tbody></table></div>
                <p class="recon-help">Prosedur rekonsiliasi menggunakan saldo akhir dari unggahan terbaru untuk rekening dan periode yang dipilih.</p>
            </section>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
