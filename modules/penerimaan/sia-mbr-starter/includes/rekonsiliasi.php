<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penerimaan';
require_once __DIR__ . '/../../../../config/guard.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$pdo = getPDO();

// Tampilkan pesan diagnostik yang terbaca jika query PostgreSQL gagal,
// alih-alih membiarkan pengguna melihat halaman putih.
set_exception_handler(static function (Throwable $error): void {
    error_log('[Siklus Pendapatan] ' . $error->getMessage());
    http_response_code(500);
    $detail = htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>Data belum dapat dimuat</title><body style="font-family:Arial,sans-serif;background:#f3f7f7;padding:32px;color:#173b3c">';
    echo '<main style="max-width:760px;margin:8vh auto;background:#fff;padding:28px;border:1px solid #dce8e7;border-radius:14px">';
    echo '<h2 style="margin-top:0">Halaman belum dapat dimuat</h2><p>Terjadi kendala saat membaca data Siklus Pendapatan. Detail teknis:</p>';
    echo '<pre style="white-space:pre-wrap;overflow-wrap:anywhere;background:#fff4f4;color:#8b2525;padding:14px;border-radius:8px">' . $detail . '</pre>';
    echo '<p>Silakan kembali ke menu sebelumnya dan coba lagi setelah perbaikan.</p><button onclick="history.back()" style="padding:10px 16px;border:0;border-radius:8px;background:#087e78;color:white">Kembali</button>';
    echo '</main></body></html>';
    exit;
});

$pesan = '';
$jenisPesan = 'info';

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka): string {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function tanggalIndo($tanggal): string {
    if (!$tanggal) {
        return '-';
    }

    return date('d-m-Y', strtotime($tanggal));
}

function cekOperator(PDO $pdo, int $id, array $peranDiizinkan): ?array {
    if ($id <= 0) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT id_pengguna, nama, peran
        FROM pd_pengguna
        WHERE id_pengguna = ?
        LIMIT 1
    ");
    $stmt->execute([$id]);

    $operator = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$operator || !in_array($operator['peran'], $peranDiizinkan, true)) {
        return null;
    }

    return $operator;
}

function buatNomorJurnal(): string {
    return 'JK-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/*
|--------------------------------------------------------------------------
| Daftar peran yang diizinkan
|--------------------------------------------------------------------------
*/

$peranRekonsiliasi = [
    'Staff Kasir/Keuangan',
    'Staff Akuntansi',
    'Manajer Keuangan & Akuntansi'
];

$peranJurnal = [
    'Staff Akuntansi',
    'Manajer Keuangan & Akuntansi'
];

/*
|--------------------------------------------------------------------------
| Operator dari session, jika tersedia
|--------------------------------------------------------------------------
*/

$sessionUserId = (int)(
    $_SESSION['id_pengguna']
    ?? $_SESSION['user_id']
    ?? ($_SESSION['user']['id_pengguna'] ?? 0)
);

$operatorRekonsiliasi = cekOperator($pdo, $sessionUserId, $peranRekonsiliasi);
$operatorJurnal = cekOperator($pdo, $sessionUserId, $peranJurnal);

/*
|--------------------------------------------------------------------------
| Pesan setelah redirect
|--------------------------------------------------------------------------
*/

if (isset($_GET['berhasil'])) {
    if ($_GET['berhasil'] === 'rekonsiliasi') {
        $pesan = 'Rekonsiliasi bank berhasil disimpan.';
        $jenisPesan = 'success';
    } elseif ($_GET['berhasil'] === 'jurnal') {
        $pesan = 'Jurnal koreksi berhasil dicatat.';
        $jenisPesan = 'success';
    } elseif ($_GET['berhasil'] === 'mutasi') {
        $pesan = 'Mutasi bank berhasil dicatat dan tersedia untuk proses rekonsiliasi.';
        $jenisPesan = 'success';
    }
}

/*
|--------------------------------------------------------------------------
| PROSES FORM
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {

        /*
        |--------------------------------------------------------------------------
        | AKSI 1: CATAT MUTASI BANK DARI REKENING KORAN
        |--------------------------------------------------------------------------
        */

        if ($aksi === 'simpan_mutasi') {
            $operatorId = $operatorRekonsiliasi
                ? (int)$operatorRekonsiliasi['id_pengguna']
                : (int)($_POST['operator_id'] ?? 0);

            $operatorValid = cekOperator($pdo, $operatorId, $peranRekonsiliasi);
            if (!$operatorValid) {
                throw new Exception('Pilih petugas Kasir/Keuangan, Akuntansi, atau Manajer Keuangan & Akuntansi.');
            }

            $idRekening = (int)($_POST['id_rekening_mutasi'] ?? 0);
            $referensiMutasi = trim($_POST['referensi_mutasi'] ?? '');
            $tanggalMutasi = trim($_POST['tanggal_mutasi'] ?? '');
            $keteranganMutasi = trim($_POST['keterangan_mutasi'] ?? '');
            $jumlahMutasiInput = trim($_POST['jumlah_mutasi'] ?? '');

            if ($idRekening <= 0 || $referensiMutasi === '' || $tanggalMutasi === '' || $jumlahMutasiInput === '') {
                throw new Exception('Rekening, referensi bank, tanggal, dan nominal mutasi wajib diisi.');
            }

            if (strlen($referensiMutasi) > 20 || !preg_match('/^[A-Za-z0-9._\/-]+$/D', $referensiMutasi)) {
                throw new Exception('Referensi bank maksimal 20 karakter dan hanya boleh berisi huruf, angka, titik, garis miring, garis bawah, atau tanda hubung.');
            }

            if (mb_strlen($keteranganMutasi) > 100) {
                throw new Exception('Keterangan mutasi maksimal 100 karakter.');
            }

            $tanggalMutasiObj = DateTime::createFromFormat('!Y-m-d', $tanggalMutasi);
            if (!$tanggalMutasiObj || $tanggalMutasiObj->format('Y-m-d') !== $tanggalMutasi) {
                throw new Exception('Tanggal mutasi bank tidak valid.');
            }

            if (!is_numeric($jumlahMutasiInput) || (float)$jumlahMutasiInput <= 0) {
                throw new Exception('Nominal mutasi masuk harus lebih besar dari nol.');
            }
            $jumlahMutasi = round((float)$jumlahMutasiInput, 2);

            $stmtRekening = $pdo->prepare("
                SELECT id_rekening, nama_bank, no_rekening
                FROM ak_rekening_bank
                WHERE id_rekening = ? AND LOWER(CAST(status_aktif AS TEXT)) IN ('1', 't', 'true')
                LIMIT 1
            ");
            $stmtRekening->execute([$idRekening]);
            $rekeningMutasi = $stmtRekening->fetch(PDO::FETCH_ASSOC);
            if (!$rekeningMutasi) {
                throw new Exception('Rekening bank tidak ditemukan atau sudah tidak aktif.');
            }

            $stmtDuplikat = $pdo->prepare("
                SELECT referensi_bank
                FROM pd_mutasi_bank
                WHERE referensi_bank = ?
                LIMIT 1
            ");
            $stmtDuplikat->execute([$referensiMutasi]);
            if ($stmtDuplikat->fetch()) {
                throw new Exception('Referensi mutasi bank tersebut sudah tercatat. Periksa kembali rekening koran.');
            }

            // Mutasi yang dicatat di sini adalah uang MASUK dari rekening koran.
            // Data ini tidak dibuat otomatis dari penerimaan kas agar pencocokan tetap independen.
            $stmtInsertMutasi = $pdo->prepare("
                INSERT INTO pd_mutasi_bank (referensi_bank, id_rekening, tanggal, keterangan, jumlah)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtInsertMutasi->execute([
                $referensiMutasi,
                $idRekening,
                $tanggalMutasi,
                $keteranganMutasi !== '' ? $keteranganMutasi : 'Mutasi masuk rekening koran',
                $jumlahMutasi
            ]);

            header('Location: rekonsiliasi.php?berhasil=mutasi');
            exit;
        }

        /*
        |--------------------------------------------------------------------------
        | AKSI 2: SIMPAN REKONSILIASI
        |--------------------------------------------------------------------------
        */

        if ($aksi === 'simpan_rekonsiliasi') {

            $operatorId = $operatorRekonsiliasi
                ? (int)$operatorRekonsiliasi['id_pengguna']
                : (int)($_POST['operator_id'] ?? 0);

            $operatorValid = cekOperator($pdo, $operatorId, $peranRekonsiliasi);

            if (!$operatorValid) {
                throw new Exception(
                    'Pilih petugas Kasir/Keuangan, Akuntansi, atau Manajer Keuangan & Akuntansi.'
                );
            }

            $noBukti = trim($_POST['no_bukti'] ?? '');
            $referensiBank = trim($_POST['referensi_bank'] ?? '');
            $periode = trim($_POST['periode'] ?? '');
            $tanggalRekon = $_POST['tanggal_rekon'] ?? date('Y-m-d');

            if ($noBukti === '' || $referensiBank === '') {
                throw new Exception('Pilih penerimaan kas dan mutasi bank terlebih dahulu.');
            }

            /*
             * Validasi format periode YYYY-MM.
             */
            $tanggalPeriode = DateTime::createFromFormat('!Y-m', $periode);

            if (
                !$tanggalPeriode ||
                $tanggalPeriode->format('Y-m') !== $periode
            ) {
                throw new Exception('Format periode harus berupa YYYY-MM.');
            }

            /*
             * Validasi tanggal pd_rekonsiliasi.
             */
            $tanggalObj = DateTime::createFromFormat('!Y-m-d', $tanggalRekon);

            if (
                !$tanggalObj ||
                $tanggalObj->format('Y-m-d') !== $tanggalRekon
            ) {
                throw new Exception('Tanggal rekonsiliasi tidak valid.');
            }

            $pdo->beginTransaction();

            /*
             * Kunci penerimaan kas.
             */
            $stmtKas = $pdo->prepare("
                SELECT *
                FROM pd_penerimaan_kas
                WHERE no_bukti = ?
                FOR UPDATE
            ");
            $stmtKas->execute([$noBukti]);
            $kas = $stmtKas->fetch(PDO::FETCH_ASSOC);

            if (!$kas) {
                throw new Exception('Data penerimaan kas tidak ditemukan.');
            }

            if (($kas['metode_bayar'] ?? '') !== 'Transfer') {
                throw new Exception('Hanya penerimaan dengan metode Transfer yang dapat direkonsiliasi ke bank.');
            }

            if (empty($kas['id_rekening'])) {
                throw new Exception('Penerimaan transfer belum terhubung ke rekening bank. Periksa data penerimaan kas.');
            }

            /*
             * Kunci mutasi bank.
             */
            $stmtBank = $pdo->prepare("
                SELECT *
                FROM pd_mutasi_bank
                WHERE referensi_bank = ?
                FOR UPDATE
            ");
            $stmtBank->execute([$referensiBank]);
            $bank = $stmtBank->fetch(PDO::FETCH_ASSOC);

            if (!$bank) {
                throw new Exception('Data mutasi bank tidak ditemukan.');
            }

            if ((int)($bank['id_rekening'] ?? 0) !== (int)$kas['id_rekening']) {
                throw new Exception('Rekening pada mutasi bank tidak sama dengan rekening yang dipilih saat penerimaan kas.');
            }

            /*
             * Pastikan penerimaan kas belum pernah direkonsiliasi.
             */
            $stmtCekKas = $pdo->prepare("
                SELECT id_rekon
                FROM pd_rekonsiliasi
                WHERE no_bukti = ?
                LIMIT 1
            ");
            $stmtCekKas->execute([$noBukti]);

            if ($stmtCekKas->fetch()) {
                throw new Exception('Penerimaan kas ini sudah pernah direkonsiliasi.');
            }

            /*
             * Pastikan mutasi bank belum pernah direkonsiliasi.
             */
            $stmtCekBank = $pdo->prepare("
                SELECT id_rekon
                FROM pd_rekonsiliasi
                WHERE referensi_bank = ?
                LIMIT 1
            ");
            $stmtCekBank->execute([$referensiBank]);

            if ($stmtCekBank->fetch()) {
                throw new Exception('Mutasi bank ini sudah pernah direkonsiliasi.');
            }

            /*
             * Jika penerimaan kas sudah memiliki referensi bank,
             * referensi yang dipilih harus sama.
             */
            if (
                !empty($kas['referensi_bank']) &&
                $kas['referensi_bank'] !== $referensiBank
            ) {
                throw new Exception(
                    'Referensi bank penerimaan kas sudah terhubung ke mutasi yang berbeda.'
                );
            }

            /*
             * Pastikan mutasi bank tidak sedang terhubung dengan
             * penerimaan kas milik transaksi lain.
             */
            $stmtBankTerpakai = $pdo->prepare("
                SELECT no_bukti
                FROM pd_penerimaan_kas
                WHERE referensi_bank = ?
                  AND no_bukti <> ?
                LIMIT 1
            ");
            $stmtBankTerpakai->execute([$referensiBank, $noBukti]);

            if ($stmtBankTerpakai->fetch()) {
                throw new Exception(
                    'Mutasi bank tersebut sudah terhubung dengan penerimaan kas lain.'
                );
            }

            /*
             * Hubungkan referensi bank apabila penerimaan kas
             * sebelumnya belum memiliki referensi.
             */
            if (empty($kas['referensi_bank'])) {
                $stmtUpdateKas = $pdo->prepare("
                    UPDATE pd_penerimaan_kas
                    SET referensi_bank = ?
                    WHERE no_bukti = ?
                ");
                $stmtUpdateKas->execute([$referensiBank, $noBukti]);
            }

            /*
             * Hitung selisih nominal.
             */
            $jumlahKas = (float)$kas['jumlah'];
            $jumlahBank = (float)$bank['jumlah'];

            $selisih = round($jumlahBank - $jumlahKas, 2);

            $status = (abs($selisih) < 0.005)
                ? 'Sesuai'
                : 'Selisih';

            /*
             * Simpan hasil pd_rekonsiliasi.
             * Kolom selisih dihitung otomatis oleh database.
             */
            $stmtInsert = $pdo->prepare("
                INSERT INTO pd_rekonsiliasi (
                    periode,
                    no_bukti,
                    referensi_bank,
                    jumlah_kas,
                    jumlah_bank,
                    status,
                    tanggal_rekon,
                    dijalankan_oleh
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmtInsert->execute([
                $periode,
                $noBukti,
                $referensiBank,
                $jumlahKas,
                $jumlahBank,
                $status,
                $tanggalRekon,
                $operatorId
            ]);

            $pdo->commit();

            header('Location: rekonsiliasi.php?berhasil=rekonsiliasi');
            exit;
        }

        /*
        |--------------------------------------------------------------------------
        | AKSI 2: CATAT JURNAL KOREKSI
        |--------------------------------------------------------------------------
        */

        if ($aksi === 'simpan_jurnal') {

            $operatorId = $operatorJurnal
                ? (int)$operatorJurnal['id_pengguna']
                : (int)($_POST['operator_id'] ?? 0);

            $operatorValid = cekOperator($pdo, $operatorId, $peranJurnal);

            if (!$operatorValid) {
                throw new Exception(
                    'Jurnal koreksi hanya dapat dicatat oleh Staff Akuntansi atau Manajer Keuangan & Akuntansi.'
                );
            }

            $idRekon = (int)($_POST['id_rekon'] ?? 0);
            $tanggalJurnal = $_POST['tanggal'] ?? date('Y-m-d');
            $akunDebit = trim($_POST['akun_debit'] ?? '');
            $akunKredit = trim($_POST['akun_kredit'] ?? '');
            $alasan = trim($_POST['alasan'] ?? '');

            if ($idRekon <= 0) {
                throw new Exception('Pilih data rekonsiliasi yang akan dikoreksi.');
            }

            if ($akunDebit === '' || $akunKredit === '' || $alasan === '') {
                throw new Exception('Akun debit, akun kredit, dan alasan wajib diisi.');
            }

            if (
                mb_strlen($akunDebit) > 50 ||
                mb_strlen($akunKredit) > 50 ||
                mb_strlen($alasan) > 200
            ) {
                throw new Exception('Panjang nama akun atau alasan melebihi batas kolom database.');
            }

            if ($akunDebit === $akunKredit) {
                throw new Exception('Akun debit dan akun kredit tidak boleh sama.');
            }

            $tanggalJurnalObj = DateTime::createFromFormat('!Y-m-d', $tanggalJurnal);

            if (
                !$tanggalJurnalObj ||
                $tanggalJurnalObj->format('Y-m-d') !== $tanggalJurnal
            ) {
                throw new Exception('Tanggal jurnal tidak valid.');
            }

            $pdo->beginTransaction();

            /*
             * Kunci hasil pd_rekonsiliasi.
             */
            $stmtRekon = $pdo->prepare("
                SELECT *
                FROM pd_rekonsiliasi
                WHERE id_rekon = ?
                FOR UPDATE
            ");
            $stmtRekon->execute([$idRekon]);
            $rekon = $stmtRekon->fetch(PDO::FETCH_ASSOC);

            if (!$rekon) {
                throw new Exception('Data rekonsiliasi tidak ditemukan.');
            }

            if ($rekon['status'] !== 'Selisih') {
                throw new Exception(
                    'Jurnal koreksi hanya dapat dibuat untuk rekonsiliasi dengan status Selisih.'
                );
            }

            /*
             * Cegah jurnal koreksi ganda.
             */
            $stmtCekJurnal = $pdo->prepare("
                SELECT no_jurnal
                FROM pd_jurnal_koreksi
                WHERE id_rekon = ?
                LIMIT 1
            ");
            $stmtCekJurnal->execute([$idRekon]);

            if ($stmtCekJurnal->fetch()) {
                throw new Exception('Jurnal koreksi untuk rekonsiliasi ini sudah pernah dibuat.');
            }

            /*
             * Nilai jurnal koreksi mengikuti nilai selisih.
             */
            $jumlahKoreksi = abs((float)$rekon['selisih']);

            if ($jumlahKoreksi <= 0) {
                throw new Exception('Nilai selisih tidak valid untuk dibuatkan jurnal koreksi.');
            }

            $noJurnal = buatNomorJurnal();

            $stmtJurnal = $pdo->prepare("
                INSERT INTO pd_jurnal_koreksi (
                    no_jurnal,
                    tanggal,
                    id_rekon,
                    akun_debit,
                    akun_kredit,
                    jumlah,
                    alasan,
                    dibuat_oleh
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmtJurnal->execute([
                $noJurnal,
                $tanggalJurnal,
                $idRekon,
                $akunDebit,
                $akunKredit,
                $jumlahKoreksi,
                $alasan,
                $operatorId
            ]);

            /*
             * Ubah status rekonsiliasi menjadi Dikoreksi.
             */
            $stmtUpdateStatus = $pdo->prepare("
                UPDATE pd_rekonsiliasi
                SET status = 'Dikoreksi'
                WHERE id_rekon = ?
            ");
            $stmtUpdateStatus->execute([$idRekon]);

            $pdo->commit();

            header('Location: rekonsiliasi.php?berhasil=jurnal');
            exit;
        }

        throw new Exception('Aksi tidak dikenali.');

    } catch (Throwable $error) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $pesan = $error->getMessage();
        $jenisPesan = 'error';
    }
}

/*
|--------------------------------------------------------------------------
| DATA DROPDOWN
|--------------------------------------------------------------------------
*/

/*
 * Penerimaan kas yang belum pernah direkonsiliasi.
 */
$penerimaanTersedia = $pdo->query("
    SELECT
        pk.no_bukti,
        pk.tanggal,
        pk.jumlah,
        pk.referensi_bank,
        pk.id_rekening,
        rb.nama_bank,
        p.nama_pelanggan
    FROM pd_penerimaan_kas pk
    JOIN pd_pelanggan p
        ON p.kode_pelanggan = pk.kode_pelanggan
    LEFT JOIN ak_rekening_bank rb
        ON rb.id_rekening = pk.id_rekening
    WHERE pk.metode_bayar = 'Transfer'
      AND pk.id_rekening IS NOT NULL
      AND NOT EXISTS (
        SELECT 1
        FROM pd_rekonsiliasi r
        WHERE r.no_bukti = pk.no_bukti
    )
    ORDER BY pk.tanggal DESC, pk.no_bukti DESC
")->fetchAll(PDO::FETCH_ASSOC);

/*
 * Mutasi bank yang belum pernah direkonsiliasi.
 */
$mutasiTersedia = $pdo->query("
    SELECT
        mb.referensi_bank,
        mb.id_rekening,
        rb.nama_bank,
        mb.tanggal,
        mb.keterangan,
        mb.jumlah,
        pk.no_bukti AS terhubung_ke
    FROM pd_mutasi_bank mb
    LEFT JOIN ak_rekening_bank rb
        ON rb.id_rekening = mb.id_rekening
    LEFT JOIN pd_penerimaan_kas pk
        ON pk.referensi_bank = mb.referensi_bank
    WHERE mb.jumlah > 0
      AND NOT EXISTS (
        SELECT 1
        FROM pd_rekonsiliasi r
        WHERE r.referensi_bank = mb.referensi_bank
    )
    ORDER BY mb.tanggal DESC, mb.referensi_bank DESC
")->fetchAll(PDO::FETCH_ASSOC);

/*
 * Rekening bank aktif untuk pencatatan mutasi rekening koran.
 */
$daftarRekeningBank = $pdo->query("
    SELECT id_rekening, nama_bank, no_rekening, atas_nama
    FROM ak_rekening_bank
    WHERE LOWER(CAST(status_aktif AS TEXT)) IN ('1', 't', 'true')
    ORDER BY nama_bank, no_rekening
")->fetchAll(PDO::FETCH_ASSOC);

/*
 * Operator yang dapat menjalankan pd_rekonsiliasi.
 */
$stmtOperatorRekon = $pdo->query("
    SELECT id_pengguna, nama, peran
    FROM pd_pengguna
    WHERE peran IN (
        'Staff Kasir/Keuangan',
        'Staff Akuntansi',
        'Manajer Keuangan & Akuntansi'
    )
    ORDER BY nama
");
$daftarOperatorRekon = $stmtOperatorRekon->fetchAll(PDO::FETCH_ASSOC);

/*
 * Operator yang dapat mencatat jurnal koreksi.
 */
$stmtOperatorJurnal = $pdo->query("
    SELECT id_pengguna, nama, peran
    FROM pd_pengguna
    WHERE peran IN (
        'Staff Akuntansi',
        'Manajer Keuangan & Akuntansi'
    )
    ORDER BY nama
");
$daftarOperatorJurnal = $stmtOperatorJurnal->fetchAll(PDO::FETCH_ASSOC);

/*
 * Rekonsiliasi yang masih membutuhkan jurnal koreksi.
 */
$rekonPerluKoreksi = $pdo->query("
    SELECT
        r.id_rekon,
        r.periode,
        r.no_bukti,
        r.referensi_bank,
        r.jumlah_kas,
        r.jumlah_bank,
        r.selisih,
        r.tanggal_rekon,
        p.nama_pelanggan
    FROM pd_rekonsiliasi r
    JOIN pd_penerimaan_kas pk
        ON pk.no_bukti = r.no_bukti
    JOIN pd_pelanggan p
        ON p.kode_pelanggan = pk.kode_pelanggan
    WHERE r.status = 'Selisih'
      AND NOT EXISTS (
          SELECT 1
          FROM pd_jurnal_koreksi jk
          WHERE jk.id_rekon = r.id_rekon
      )
    ORDER BY r.tanggal_rekon DESC
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| RIWAYAT REKONSILIASI
|--------------------------------------------------------------------------
*/

$riwayatRekonsiliasi = $pdo->query("
    SELECT
        r.id_rekon,
        r.periode,
        r.no_bukti,
        r.referensi_bank,
        r.jumlah_kas,
        r.jumlah_bank,
        r.selisih,
        r.status,
        r.tanggal_rekon,
        p.nama_pelanggan,
        mb.tanggal AS tanggal_bank,
        mb.keterangan AS keterangan_bank,
        u.nama AS nama_petugas
    FROM pd_rekonsiliasi r
    JOIN pd_penerimaan_kas pk
        ON pk.no_bukti = r.no_bukti
    JOIN pd_pelanggan p
        ON p.kode_pelanggan = pk.kode_pelanggan
    JOIN pd_mutasi_bank mb
        ON mb.referensi_bank = r.referensi_bank
    JOIN pd_pengguna u
        ON u.id_pengguna = r.dijalankan_oleh
    ORDER BY r.tanggal_rekon DESC, r.id_rekon DESC
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| RIWAYAT JURNAL KOREKSI
|--------------------------------------------------------------------------
*/

$riwayatJurnal = $pdo->query("
    SELECT
        jk.no_jurnal,
        jk.tanggal,
        jk.id_rekon,
        jk.akun_debit,
        jk.akun_kredit,
        jk.jumlah,
        jk.alasan,
        r.no_bukti,
        r.referensi_bank,
        u.nama AS nama_petugas
    FROM pd_jurnal_koreksi jk
    JOIN pd_rekonsiliasi r
        ON r.id_rekon = jk.id_rekon
    JOIN pd_pengguna u
        ON u.id_pengguna = jk.dibuat_oleh
    ORDER BY jk.tanggal DESC, jk.no_jurnal DESC
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| RINGKASAN
|--------------------------------------------------------------------------
*/

$stmtTotalRekon = $pdo->prepare("
    SELECT COUNT(*)
    FROM pd_rekonsiliasi
    WHERE periode = ?
");
$stmtTotalRekon->execute([date('Y-m')]);
$totalRekonBulanIni = (int)$stmtTotalRekon->fetchColumn();

$stmtTotalSesuai = $pdo->prepare("
    SELECT COUNT(*)
    FROM pd_rekonsiliasi
    WHERE periode = ?
      AND status = 'Sesuai'
");
$stmtTotalSesuai->execute([date('Y-m')]);
$totalSesuaiBulanIni = (int)$stmtTotalSesuai->fetchColumn();

$stmtTotalSelisih = $pdo->prepare("
    SELECT COUNT(*)
    FROM pd_rekonsiliasi
    WHERE periode = ?
      AND status = 'Selisih'
");
$stmtTotalSelisih->execute([date('Y-m')]);
$totalSelisihBulanIni = (int)$stmtTotalSelisih->fetchColumn();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekonsiliasi Bank | SIA MBR</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            background: #f1f6f5;
            color: #243b3a;
        }

        .topbar {
            min-height: 65px;
            background: #075b59;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 30px;
            box-shadow: 0 3px 12px rgba(0,0,0,.08);
        }

        .brand {
            font-size: 18px;
            font-weight: 750;
            letter-spacing: .3px;
        }

        .topbar a {
            color: white;
            text-decoration: none;
            font-size: 13px;
            padding: 9px 14px;
            border: 1px solid rgba(255,255,255,.35);
            border-radius: 8px;
        }

        .container {
            width: min(1450px, 94%);
            margin: 28px auto 50px;
        }

        .page-heading {
            margin-bottom: 22px;
        }

        .page-heading h1 {
            margin: 0 0 7px;
            color: #075b59;
            font-size: 27px;
        }

        .page-heading p {
            margin: 0;
            color: #718482;
            font-size: 14px;
        }

        .section-label {
            color: #0d8983;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.1px;
            margin-bottom: 7px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 23px;
        }

        .summary-card {
            background: white;
            border: 1px solid #dcebe8;
            border-radius: 14px;
            padding: 19px 21px;
            box-shadow: 0 4px 14px rgba(15,70,65,.035);
        }

        .summary-title {
            color: #718482;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .summary-value {
            color: #075b59;
            font-size: 25px;
            font-weight: 750;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            align-items: start;
            margin-bottom: 20px;
        }

        .card {
            background: white;
            border: 1px solid #dcebe8;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 4px 14px rgba(15,70,65,.035);
            margin-bottom: 19px;
        }

        .card h2 {
            color: #075b59;
            font-size: 17px;
            margin: 0 0 6px;
        }

        .card-wide {
            grid-column: 1 / -1;
        }

        .flash-message {
            padding: 13px 16px;
            margin: 0 0 18px;
            border-radius: 9px;
            font-size: 13px;
            line-height: 1.5;
        }

        .flash-success {
            color: #166534;
            background: #e5f5ed;
            border: 1px solid #bde5ce;
        }

        .flash-error {
            color: #991b1b;
            background: #fee2e2;
            border: 1px solid #fecaca;
        }

        .form-grid-bank {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 14px;
        }

        @media (max-width: 650px) {
            .form-grid-bank {
                grid-template-columns: 1fr;
            }
        }

        .card-description {
            color: #778985;
            font-size: 12px;
            line-height: 1.6;
            margin: 0 0 19px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            font-size: 12px;
            color: #49615e;
            font-weight: 700;
            margin-bottom: 7px;
        }

        input, select, textarea {
            width: 100%;
            min-height: 42px;
            padding: 9px 11px;
            border: 1px solid #ccdedb;
            border-radius: 8px;
            color: #263d3b;
            background: #fff;
            outline: none;
            font-family: inherit;
            font-size: 13px;
        }

        textarea {
            min-height: 80px;
            resize: vertical;
        }

        input:focus, select:focus, textarea:focus {
            border-color: #0d8983;
            box-shadow: 0 0 0 3px rgba(13,137,131,.10);
        }

        .help-text {
            color: #82928f;
            font-size: 11px;
            margin-top: 6px;
            line-height: 1.5;
        }

        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 41px;
            padding: 10px 17px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }

        .btn-primary {
            background: #0d8983;
            color: white;
        }

        .btn-primary:hover {
            background: #08736e;
        }

        .btn-block {
            width: 100%;
        }

        .note {
            border-left: 3px solid #0d8983;
            padding: 10px 13px;
            background: #f0f8f6;
            color: #54706b;
            font-size: 11px;
            line-height: 1.6;
            border-radius: 0 7px 7px 0;
            margin-top: 14px;
        }

        .table-card {
            background: white;
            border: 1px solid #dcebe8;
            border-radius: 14px;
            padding: 21px;
            margin-bottom: 20px;
            box-shadow: 0 4px 14px rgba(15,70,65,.035);
        }

        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }

        .table-heading h2 {
            color: #075b59;
            font-size: 17px;
            margin: 0;
        }

        .table-count {
            background: #e8f4f1;
            color: #08736e;
            border-radius: 20px;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 750;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th {
            background: #f0f7f5;
            color: #49615e;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .35px;
            text-align: left;
            padding: 12px 11px;
            white-space: nowrap;
        }

        td {
            border-bottom: 1px solid #edf2f1;
            padding: 12px 11px;
            font-size: 12px;
            color: #435855;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #fbfdfc;
        }

        .main-text {
            color: #075b59;
            font-weight: 750;
        }

        .sub-text {
            display: block;
            color: #899894;
            font-size: 10px;
            margin-top: 4px;
        }

        .status {
            display: inline-block;
            border-radius: 20px;
            padding: 5px 9px;
            font-size: 10px;
            font-weight: 750;
            white-space: nowrap;
        }

        .status-success {
            color: #16734f;
            background: #e5f5ed;
        }

        .status-warning {
            color: #936617;
            background: #fff4d9;
        }

        .status-info {
            color: #356a87;
            background: #eaf3f8;
        }

        .empty-state {
            text-align: center;
            color: #81918e;
            padding: 25px 10px;
            font-size: 13px;
        }

        .amount-positive {
            color: #16734f;
            font-weight: 750;
        }

        .amount-negative {
            color: #b45d32;
            font-weight: 750;
        }

        @media (max-width: 900px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 650px) {
            .summary-grid {
                grid-template-columns: 1fr;
            }

            .topbar {
                padding: 13px 17px;
            }

            .container {
                width: 92%;
                margin-top: 20px;
            }

            .page-heading h1 {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<header class="topbar">
    <div class="brand">
        SIA MBR <span style="font-weight:400;opacity:.8;">| Siklus Pendapatan</span>
    </div>
    <a href="../index.php">← Kembali ke Dashboard</a>
</header>

<main class="container">

    <div class="page-heading">
        <div class="section-label">Siklus Pendapatan · Tahap PN-5</div>
        <h1>Rekonsiliasi Bank</h1>
        <p>Cocokkan catatan penerimaan kas dengan mutasi pada rekening bank.</p>
    </div>

    <!-- RINGKASAN -->
    <section class="summary-grid">

        <div class="summary-card">
            <div class="summary-title">Rekonsiliasi Bulan Ini</div>
            <div class="summary-value"><?= e($totalRekonBulanIni) ?></div>
        </div>

        <div class="summary-card">
            <div class="summary-title">Hasil Sesuai Bulan Ini</div>
            <div class="summary-value"><?= e($totalSesuaiBulanIni) ?></div>
        </div>

        <div class="summary-card">
            <div class="summary-title">Masih Selisih Bulan Ini</div>
            <div class="summary-value"><?= e($totalSelisihBulanIni) ?></div>
        </div>

    </section>

    <?php if ($pesan !== ''): ?>
        <div class="flash-message <?= $jenisPesan === 'success' ? 'flash-success' : 'flash-error' ?>">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- FORM PENCATATAN MUTASI BANK -->
    <section class="card card-wide">
        <h2>Catat Mutasi Bank dari Rekening Koran</h2>
        <p class="card-description">
            Masukkan transaksi uang masuk sesuai rekening koran atau data bank simulasi yang disediakan untuk pengujian.
            Mutasi tidak dibuat otomatis dari penerimaan kas, agar pencocokan tetap independen.
        </p>

        <?php if (!$daftarRekeningBank): ?>
            <div class="help-text">Belum ada rekening bank aktif. Aktifkan atau daftarkan rekening pada master Rekening Bank terlebih dahulu.</div>
        <?php else: ?>
            <form method="POST" data-popup-confirm="Simpan mutasi masuk sesuai rekening koran ini?">
                <input type="hidden" name="aksi" value="simpan_mutasi">

                <div class="form-grid-bank">
                    <div class="form-group">
                        <label for="id_rekening_mutasi">Rekening Bank</label>
                        <select id="id_rekening_mutasi" name="id_rekening_mutasi" required>
                            <option value="">-- Pilih Rekening Bank --</option>
                            <?php foreach ($daftarRekeningBank as $rek): ?>
                                <option value="<?= (int)$rek['id_rekening'] ?>">
                                    <?= e($rek['nama_bank']) ?> | <?= e($rek['no_rekening']) ?> | <?= e($rek['atas_nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="referensi_mutasi">Referensi Mutasi Bank</label>
                        <input
                            type="text"
                            id="referensi_mutasi"
                            name="referensi_mutasi"
                            maxlength="20"
                            placeholder="Contoh: trf-10298"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="tanggal_mutasi">Tanggal Mutasi</label>
                        <input
                            type="date"
                            id="tanggal_mutasi"
                            name="tanggal_mutasi"
                            value="<?= e(date('Y-m-d')) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="jumlah_mutasi">Nominal Uang Masuk (Rp)</label>
                        <input
                            type="number"
                            id="jumlah_mutasi"
                            name="jumlah_mutasi"
                            min="0.01"
                            step="0.01"
                            placeholder="Contoh: 1000000"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="keterangan_mutasi">Keterangan Rekening Koran</label>
                    <input
                        type="text"
                        id="keterangan_mutasi"
                        name="keterangan_mutasi"
                        maxlength="100"
                        placeholder="Contoh: Transfer masuk dari pelanggan"
                    >
                </div>

                <div class="form-group">
                    <label>Dimasukkan Oleh</label>
                    <?php if ($operatorRekonsiliasi): ?>
                        <input
                            type="text"
                            value="<?= e($operatorRekonsiliasi['nama']) ?> - <?= e($operatorRekonsiliasi['peran']) ?>"
                            readonly
                        >
                    <?php else: ?>
                        <select name="operator_id" required>
                            <option value="">-- Pilih Petugas --</option>
                            <?php foreach ($daftarOperatorRekon as $op): ?>
                                <option value="<?= (int)$op['id_pengguna'] ?>">
                                    <?= e($op['nama']) ?> - <?= e($op['peran']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary">
                    Simpan Mutasi Bank
                </button>
            </form>
        <?php endif; ?>

        <div class="note">
            Isi berdasarkan rekening koran. Untuk demo akademik, gunakan data rekening koran simulasi yang dinyatakan sebagai data uji; jangan mengakuinya sebagai transaksi bank sungguhan.
            Referensi tidak boleh digunakan dua kali.
        </div>
    </section>

    <!-- FORM -->
    <section class="content-grid">

        <!-- FORM REKONSILIASI -->
        <div class="card">
            <h2>Proses Rekonsiliasi</h2>
            <p class="card-description">
                Pilih penerimaan kas dan mutasi bank yang akan dicocokkan.
                Sistem menghitung selisih nominal secara otomatis.
            </p>

            <form method="POST" data-popup-confirm="Simpan hasil rekonsiliasi bank ini?">

                <input type="hidden" name="aksi" value="simpan_rekonsiliasi">

                <div class="form-group">
                    <label for="periode">Periode Rekonsiliasi</label>
                    <input
                        type="month"
                        id="periode"
                        name="periode"
                        value="<?= e(date('Y-m')) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="tanggal_rekon">Tanggal Rekonsiliasi</label>
                    <input
                        type="date"
                        id="tanggal_rekon"
                        name="tanggal_rekon"
                        value="<?= e(date('Y-m-d')) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="no_bukti">Penerimaan Kas</label>
                    <select id="no_bukti" name="no_bukti" required>
                        <option value="">-- Pilih Penerimaan Kas --</option>

                        <?php foreach ($penerimaanTersedia as $pk): ?>
                            <option value="<?= e($pk['no_bukti']) ?>">
                                <?= e($pk['no_bukti']) ?>
                                | <?= e($pk['nama_pelanggan']) ?>
                                | <?= e(tanggalIndo($pk['tanggal'])) ?>
                                | <?= e(rupiah($pk['jumlah'])) ?>
                                | <?= e($pk['nama_bank'] ?? 'Rekening belum bernama') ?>
                                <?php if (!empty($pk['referensi_bank'])): ?>
                                    | Ref: <?= e($pk['referensi_bank']) ?>
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <?php if (!$penerimaanTersedia): ?>
                        <div class="help-text">
                            Tidak ada penerimaan Transfer yang belum direkonsiliasi.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="referensi_bank">Mutasi Bank</label>
                    <select id="referensi_bank" name="referensi_bank" required>
                        <option value="">-- Pilih Mutasi Bank --</option>

                        <?php foreach ($mutasiTersedia as $mb): ?>
                            <option value="<?= e($mb['referensi_bank']) ?>">
                                <?= e($mb['referensi_bank']) ?>
                                | <?= e(tanggalIndo($mb['tanggal'])) ?>
                                | <?= e(rupiah($mb['jumlah'])) ?>
                                | <?= e($mb['nama_bank'] ?? 'Bank') ?>
                                | <?= e($mb['keterangan'] ?? '-') ?>
                                <?php if (!empty($mb['terhubung_ke'])): ?>
                                    | Terhubung: <?= e($mb['terhubung_ke']) ?>
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <?php if (!$mutasiTersedia): ?>
                        <div class="help-text">
                            Tidak ada mutasi bank yang belum direkonsiliasi.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Dijalankan Oleh</label>

                    <?php if ($operatorRekonsiliasi): ?>
                        <input
                            type="text"
                            value="<?= e($operatorRekonsiliasi['nama']) ?> - <?= e($operatorRekonsiliasi['peran']) ?>"
                            readonly
                        >
                        <input
                            type="hidden"
                            name="operator_id"
                            value="<?= e($operatorRekonsiliasi['id_pengguna']) ?>"
                        >
                    <?php else: ?>
                        <select name="operator_id" required>
                            <option value="">-- Pilih Petugas --</option>
                            <?php foreach ($daftarOperatorRekon as $op): ?>
                                <option value="<?= e($op['id_pengguna']) ?>">
                                    <?= e($op['nama']) ?> - <?= e($op['peran']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <button
                    type="submit"
                    class="btn btn-primary btn-block"
                    <?= (!$penerimaanTersedia || !$mutasiTersedia) ? 'disabled style="opacity:.5;cursor:not-allowed;"' : '' ?>
                >
                    Simpan Rekonsiliasi
                </button>

            </form>

            <div class="note">
                Hanya penerimaan dengan metode Transfer yang tampil di sini.
                Referensi mutasi dan rekening bank harus sama dengan data pada penerimaan kas.
                Nominal yang berbeda tetap dapat dicatat sebagai status Selisih untuk pemeriksaan.
            </div>
        </div>

        <!-- FORM JURNAL KOREKSI -->
        <div class="card">
            <h2>Jurnal Koreksi</h2>
            <p class="card-description">
                Catat jurnal untuk rekonsiliasi yang memiliki selisih.
                Nominal jurnal mengikuti nilai selisih secara otomatis.
            </p>

            <form method="POST" data-popup-confirm="Simpan jurnal koreksi ini?">

                <input type="hidden" name="aksi" value="simpan_jurnal">

                <div class="form-group">
                    <label for="id_rekon">Rekonsiliasi yang Akan Dikoreksi</label>
                    <select id="id_rekon" name="id_rekon" required>
                        <option value="">-- Pilih Rekonsiliasi --</option>

                        <?php foreach ($rekonPerluKoreksi as $rk): ?>
                            <option value="<?= e($rk['id_rekon']) ?>">
                                ID <?= e($rk['id_rekon']) ?>
                                | <?= e($rk['no_bukti']) ?>
                                | Selisih: <?= e(rupiah(abs($rk['selisih']))) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <?php if (!$rekonPerluKoreksi): ?>
                        <div class="help-text">
                            Tidak ada rekonsiliasi yang membutuhkan jurnal koreksi.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="tanggal">Tanggal Jurnal</label>
                    <input
                        type="date"
                        id="tanggal"
                        name="tanggal"
                        value="<?= e(date('Y-m-d')) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="akun_debit">Akun Debit</label>
                    <input
                        type="text"
                        id="akun_debit"
                        name="akun_debit"
                        maxlength="50"
                        placeholder="Contoh: Kas di Bank"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="akun_kredit">Akun Kredit</label>
                    <input
                        type="text"
                        id="akun_kredit"
                        name="akun_kredit"
                        maxlength="50"
                        placeholder="Contoh: Piutang Usaha"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Jumlah Koreksi</label>
                    <input
                        type="text"
                        value="Mengikuti nilai selisih rekonsiliasi yang dipilih"
                        readonly
                    >
                    <div class="help-text">
                        Sistem menggunakan nilai absolut dari selisih bank dan kas.
                    </div>
                </div>

                <div class="form-group">
                    <label for="alasan">Alasan Koreksi</label>
                    <textarea
                        id="alasan"
                        name="alasan"
                        maxlength="200"
                        placeholder="Jelaskan alasan dilakukannya koreksi..."
                        required
                    ></textarea>
                </div>

                <div class="form-group">
                    <label>Dibuat Oleh</label>

                    <?php if ($operatorJurnal): ?>
                        <input
                            type="text"
                            value="<?= e($operatorJurnal['nama']) ?> - <?= e($operatorJurnal['peran']) ?>"
                            readonly
                        >
                        <input
                            type="hidden"
                            name="operator_id"
                            value="<?= e($operatorJurnal['id_pengguna']) ?>"
                        >
                    <?php else: ?>
                        <select name="operator_id" required>
                            <option value="">-- Pilih Petugas Akuntansi --</option>
                            <?php foreach ($daftarOperatorJurnal as $op): ?>
                                <option value="<?= e($op['id_pengguna']) ?>">
                                    <?= e($op['nama']) ?> - <?= e($op['peran']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <button
                    type="submit"
                    class="btn btn-primary btn-block"
                    <?= !$rekonPerluKoreksi ? 'disabled style="opacity:.5;cursor:not-allowed;"' : '' ?>
                >
                    Simpan Jurnal Koreksi
                </button>

            </form>

            <div class="note">
                Pencatatan jurnal koreksi dibatasi untuk Staff Akuntansi
                dan Manajer Keuangan & Akuntansi. Modul ini mencatat jurnal
                koreksi pada tabel jurnal_koreksi; belum melakukan posting
                ke buku besar.
            </div>
        </div>

    </section>

    <!-- RIWAYAT REKONSILIASI -->
    <section class="table-card">
        <div class="table-heading">
            <h2>Riwayat Rekonsiliasi Bank</h2>
            <span class="table-count"><?= count($riwayatRekonsiliasi) ?> data</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Periode</th>
                        <th>No. Bukti</th>
                        <th>Pelanggan</th>
                        <th>Referensi Bank</th>
                        <th>Jumlah Kas</th>
                        <th>Jumlah Bank</th>
                        <th>Selisih</th>
                        <th>Status</th>
                        <th>Tanggal Rekon</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!$riwayatRekonsiliasi): ?>
                        <tr>
                            <td colspan="11" class="empty-state">
                                Belum ada rekonsiliasi bank.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($riwayatRekonsiliasi as $row): ?>
                            <tr>
                                <td><?= e($row['id_rekon']) ?></td>

                                <td><?= e($row['periode']) ?></td>

                                <td class="main-text">
                                    <?= e($row['no_bukti']) ?>
                                </td>

                                <td><?= e($row['nama_pelanggan']) ?></td>

                                <td>
                                    <?= e($row['referensi_bank']) ?>
                                    <span class="sub-text">
                                        <?= e($row['keterangan_bank'] ?? '-') ?>
                                    </span>
                                </td>

                                <td><?= e(rupiah($row['jumlah_kas'])) ?></td>

                                <td><?= e(rupiah($row['jumlah_bank'])) ?></td>

                                <td class="<?= ((float)$row['selisih'] === 0.0) ? 'amount-positive' : 'amount-negative' ?>">
                                    <?= e(rupiah($row['selisih'])) ?>
                                </td>

                                <td>
                                    <?php if ($row['status'] === 'Sesuai'): ?>
                                        <span class="status status-success">Sesuai</span>
                                    <?php elseif ($row['status'] === 'Selisih'): ?>
                                        <span class="status status-warning">Selisih</span>
                                    <?php else: ?>
                                        <span class="status status-info">Dikoreksi</span>
                                    <?php endif; ?>
                                </td>

                                <td><?= e(tanggalIndo($row['tanggal_rekon'])) ?></td>

                                <td><?= e($row['nama_petugas']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- RIWAYAT JURNAL -->
    <section class="table-card">
        <div class="table-heading">
            <h2>Riwayat Jurnal Koreksi</h2>
            <span class="table-count"><?= count($riwayatJurnal) ?> data</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No. Jurnal</th>
                        <th>Tanggal</th>
                        <th>ID Rekonsiliasi</th>
                        <th>No. Bukti</th>
                        <th>Referensi Bank</th>
                        <th>Akun Debit</th>
                        <th>Akun Kredit</th>
                        <th>Jumlah</th>
                        <th>Alasan</th>
                        <th>Dibuat Oleh</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!$riwayatJurnal): ?>
                        <tr>
                            <td colspan="10" class="empty-state">
                                Belum ada jurnal koreksi.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($riwayatJurnal as $jk): ?>
                            <tr>
                                <td class="main-text"><?= e($jk['no_jurnal']) ?></td>
                                <td><?= e(tanggalIndo($jk['tanggal'])) ?></td>
                                <td><?= e($jk['id_rekon']) ?></td>
                                <td><?= e($jk['no_bukti']) ?></td>
                                <td><?= e($jk['referensi_bank']) ?></td>
                                <td><?= e($jk['akun_debit']) ?></td>
                                <td><?= e($jk['akun_kredit']) ?></td>
                                <td><?= e(rupiah($jk['jumlah'])) ?></td>
                                <td><?= e($jk['alasan']) ?></td>
                                <td><?= e($jk['nama_petugas']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<?php require __DIR__ . '/popup.php'; ?>

</body>
</html>