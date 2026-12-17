<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penerimaan';
require_once __DIR__ . '/../../../../config/guard.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../../../../config/integrasi_siklus.php';

$pdo = getPDO();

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

/*
|--------------------------------------------------------------------------
| Identifikasi pengguna aktif
|--------------------------------------------------------------------------
| Jika aplikasi sudah menyimpan id pengguna di session, gunakan pengguna
| tersebut. Jika belum, halaman menampilkan pilihan petugas.
*/

$sessionUserId = $_SESSION['id_pengguna']
    ?? $_SESSION['user_id']
    ?? ($_SESSION['user']['id_pengguna'] ?? null);

$operatorTetap = null;

if ($sessionUserId) {
    $stmtOperator = $pdo->prepare("
        SELECT id_pengguna, nama, peran
        FROM pd_pengguna
        WHERE id_pengguna = ?
          AND peran IN ('Staff Kasir/Keuangan', 'Staff Akuntansi')
        LIMIT 1
    ");
    $stmtOperator->execute([$sessionUserId]);
    $operatorTetap = $stmtOperator->fetch(PDO::FETCH_ASSOC) ?: null;
}

/*
|--------------------------------------------------------------------------
| Pesan setelah redirect
|--------------------------------------------------------------------------
*/

if (isset($_GET['berhasil'])) {
    if ($_GET['berhasil'] === 'penerimaan') {
        $pesan = 'Penerimaan kas berhasil dicatat.';
        $jenisPesan = 'success';
    } elseif ($_GET['berhasil'] === 'alokasi') {
        $pesan = 'Alokasi penerimaan berhasil disimpan.';
        $jenisPesan = 'success';
    }
}

/*
|--------------------------------------------------------------------------
| Proses form
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        /*
        |--------------------------------------------------------------------------
        | Validasi petugas
        |--------------------------------------------------------------------------
        */

        $operatorId = $operatorTetap
            ? (int)$operatorTetap['id_pengguna']
            : (int)($_POST['operator_id'] ?? 0);

        $stmtValidasiOperator = $pdo->prepare("
            SELECT id_pengguna, nama, peran
            FROM pd_pengguna
            WHERE id_pengguna = ?
              AND peran IN ('Staff Kasir/Keuangan', 'Staff Akuntansi')
            LIMIT 1
        ");
        $stmtValidasiOperator->execute([$operatorId]);
        $operatorValid = $stmtValidasiOperator->fetch(PDO::FETCH_ASSOC);

        if (!$operatorValid) {
            throw new Exception('Pilih petugas Kasir/Keuangan atau Akuntansi yang valid.');
        }

        /*
        |--------------------------------------------------------------------------
        | AKSI 1: CATAT PENERIMAAN KAS
        |--------------------------------------------------------------------------
        */

        if ($aksi === 'simpan_penerimaan') {
            $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
            $kodePelanggan = trim($_POST['kode_pelanggan'] ?? '');
            $jumlah = (float)($_POST['jumlah'] ?? 0);
            $referensiBank = trim($_POST['referensi_bank'] ?? '');

            if ($tanggal === '' || $kodePelanggan === '') {
                throw new Exception('Tanggal dan pelanggan wajib diisi.');
            }

            if ($jumlah <= 0) {
                throw new Exception('Jumlah penerimaan harus lebih besar dari nol.');
            }

            $stmtPelanggan = $pdo->prepare("
                SELECT kode_pelanggan
                FROM pd_pelanggan
                WHERE kode_pelanggan = ?
                LIMIT 1
            ");
            $stmtPelanggan->execute([$kodePelanggan]);

            if (!$stmtPelanggan->fetch()) {
                throw new Exception('Pelanggan tidak ditemukan.');
            }

            /*
             * Referensi bank boleh kosong.
             * Jika diisi, referensinya harus tersedia dan belum dipakai
             * oleh penerimaan kas lain.
             */
            $referensiBank = ($referensiBank === '') ? null : $referensiBank;

            if ($referensiBank !== null) {
                $stmtBank = $pdo->prepare("
                    SELECT mb.referensi_bank
                    FROM pd_mutasi_bank mb
                    LEFT JOIN pd_penerimaan_kas pk
                        ON pk.referensi_bank = mb.referensi_bank
                    WHERE mb.referensi_bank = ?
                      AND pk.no_bukti IS NULL
                    LIMIT 1
                ");
                $stmtBank->execute([$referensiBank]);

                if (!$stmtBank->fetch()) {
                    throw new Exception(
                        'Referensi bank tidak tersedia atau sudah digunakan oleh penerimaan kas lain.'
                    );
                }
            }

            /*
             * Nomor bukti dibuat otomatis.
             * Contoh: BKM-20261207-A1B2C3
             */
            $noBukti = 'BKM-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $pdo->beginTransaction();
            $stmtInsert = $pdo->prepare("
                INSERT INTO pd_penerimaan_kas
                    (
                        no_bukti,
                        tanggal,
                        kode_pelanggan,
                        jumlah,
                        referensi_bank,
                        dicatat_oleh
                    )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmtInsert->execute([
                $noBukti,
                $tanggal,
                $kodePelanggan,
                $jumlah,
                $referensiBank,
                $operatorId
            ]);

            // Kas pelanggan langsung membentuk jurnal penerimaan dan mengurangi piutang.
            siaKirimPeristiwa(
                $pdo,
                'PD-KAS',
                $noBukti,
                $tanggal,
                [['k' => 'jumlah', 'n' => $jumlah, 'akun' => '1102']],
                null,
                $referensiBank,
                'Penerimaan kas pelanggan ' . $noBukti
            );
            $pdo->commit();

            header('Location: penerimaan.php?berhasil=penerimaan');
            exit;
        }

        /*
        |--------------------------------------------------------------------------
        | AKSI 2: ALOKASI PENERIMAAN KE INVOICE
        |--------------------------------------------------------------------------
        */

        if ($aksi === 'simpan_alokasi') {
            $noBukti = trim($_POST['no_bukti'] ?? '');
            $noInvoice = trim($_POST['no_invoice'] ?? '');
            $jumlahAlokasi = (float)($_POST['jumlah_alokasi'] ?? 0);

            if ($noBukti === '' || $noInvoice === '') {
                throw new Exception('Pilih penerimaan kas dan invoice terlebih dahulu.');
            }

            if ($jumlahAlokasi <= 0) {
                throw new Exception('Jumlah alokasi harus lebih besar dari nol.');
            }

            $pdo->beginTransaction();

            /*
             * Kunci data penerimaan agar tidak dialokasikan melebihi saldo.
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

            /*
             * Kunci invoice dan pastikan invoice milik pelanggan yang sama.
             */
            $stmtInvoice = $pdo->prepare("
                SELECT *
                FROM pd_invoice
                WHERE no_invoice = ?
                FOR UPDATE
            ");
            $stmtInvoice->execute([$noInvoice]);
            $invoice = $stmtInvoice->fetch(PDO::FETCH_ASSOC);

            if (!$invoice) {
                throw new Exception('Invoice tidak ditemukan.');
            }

            if ($kas['kode_pelanggan'] !== $invoice['kode_pelanggan']) {
                throw new Exception(
                    'Pelanggan pada penerimaan kas harus sama dengan pelanggan pada pd_invoice.'
                );
            }

            /*
             * Hitung total yang sudah dialokasikan pada penerimaan ini.
             */
            $stmtTotalKas = $pdo->prepare("
                SELECT COALESCE(SUM(jumlah_alokasi), 0)
                FROM pd_alokasi_penerimaan
                WHERE no_bukti = ?
            ");
            $stmtTotalKas->execute([$noBukti]);
            $totalAlokasiKas = (float)$stmtTotalKas->fetchColumn();

            /*
             * Hitung total pembayaran pd_invoice.
             */
            $stmtTotalInvoice = $pdo->prepare("
                SELECT COALESCE(SUM(jumlah_alokasi), 0)
                FROM pd_alokasi_penerimaan
                WHERE no_invoice = ?
            ");
            $stmtTotalInvoice->execute([$noInvoice]);
            $totalAlokasiInvoice = (float)$stmtTotalInvoice->fetchColumn();

            $sisaKas = (float)$kas['jumlah'] - $totalAlokasiKas;
            $sisaInvoice = (float)$invoice['nilai'] - $totalAlokasiInvoice;

            if ($sisaKas <= 0) {
                throw new Exception('Penerimaan kas ini sudah habis dialokasikan.');
            }

            if ($sisaInvoice <= 0) {
                throw new Exception('Invoice ini sudah lunas.');
            }

            if ($jumlahAlokasi > $sisaKas) {
                throw new Exception(
                    'Jumlah alokasi melebihi sisa penerimaan kas (' . rupiah($sisaKas) . ').'
                );
            }

            if ($jumlahAlokasi > $sisaInvoice) {
                throw new Exception(
                    'Jumlah alokasi melebihi sisa piutang invoice (' . rupiah($sisaInvoice) . ').'
                );
            }

            /*
             * Insert alokasi.
             * Trigger database akan memperbarui status invoice dan penerimaan.
             */
            $stmtAlokasi = $pdo->prepare("
                INSERT INTO pd_alokasi_penerimaan
                    (
                        no_bukti,
                        no_invoice,
                        jumlah_alokasi,
                        dialokasi_oleh
                    )
                VALUES (?, ?, ?, ?)
            ");

            $stmtAlokasi->execute([
                $noBukti,
                $noInvoice,
                $jumlahAlokasi,
                $operatorId
            ]);

            $pdo->commit();

            header('Location: penerimaan.php?berhasil=alokasi');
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
| Data dropdown
|--------------------------------------------------------------------------
*/

$pelanggan = $pdo->query("
    SELECT kode_pelanggan, nama_pelanggan
    FROM pd_pelanggan
    ORDER BY nama_pelanggan
")->fetchAll(PDO::FETCH_ASSOC);

$operatorList = $pdo->query("
    SELECT id_pengguna, nama, peran
    FROM pd_pengguna
    WHERE peran IN ('Staff Kasir/Keuangan', 'Staff Akuntansi')
    ORDER BY nama
")->fetchAll(PDO::FETCH_ASSOC);

/*
 * Mutasi bank yang belum terhubung ke penerimaan kas.
 */
$mutasiBank = $pdo->query("
    SELECT
        mb.referensi_bank,
        mb.tanggal,
        mb.keterangan,
        mb.jumlah
    FROM pd_mutasi_bank mb
    LEFT JOIN pd_penerimaan_kas pk
        ON pk.referensi_bank = mb.referensi_bank
    WHERE pk.no_bukti IS NULL
    ORDER BY mb.tanggal DESC, mb.referensi_bank DESC
")->fetchAll(PDO::FETCH_ASSOC);

/*
 * Penerimaan kas yang masih memiliki saldo belum dialokasikan.
 */
$penerimaanBelumAlokasi = $pdo->query("
    SELECT
        pk.no_bukti,
        pk.tanggal,
        pk.kode_pelanggan,
        p.nama_pelanggan,
        pk.jumlah,
        COALESCE(SUM(ap.jumlah_alokasi), 0) AS total_alokasi,
        pk.jumlah - COALESCE(SUM(ap.jumlah_alokasi), 0) AS sisa_kas
    FROM pd_penerimaan_kas pk
    JOIN pd_pelanggan p
        ON p.kode_pelanggan = pk.kode_pelanggan
    LEFT JOIN pd_alokasi_penerimaan ap
        ON ap.no_bukti = pk.no_bukti
    GROUP BY
        pk.no_bukti,
        pk.tanggal,
        pk.kode_pelanggan,
        p.nama_pelanggan,
        pk.jumlah
    HAVING sisa_kas > 0
    ORDER BY pk.tanggal DESC
")->fetchAll(PDO::FETCH_ASSOC);

/*
 * Invoice yang belum lunas.
 */
$invoiceBelumLunas = $pdo->query("
    SELECT
        i.no_invoice,
        i.no_so,
        i.kode_pelanggan,
        p.nama_pelanggan,
        i.tanggal,
        i.jatuh_tempo,
        i.nilai,
        i.status_bayar,
        COALESCE(SUM(ap.jumlah_alokasi), 0) AS total_dibayar,
        i.nilai - COALESCE(SUM(ap.jumlah_alokasi), 0) AS sisa_piutang
    FROM pd_invoice i
    JOIN pd_pelanggan p
        ON p.kode_pelanggan = i.kode_pelanggan
    LEFT JOIN pd_alokasi_penerimaan ap
        ON ap.no_invoice = i.no_invoice
    GROUP BY
        i.no_invoice,
        i.no_so,
        i.kode_pelanggan,
        p.nama_pelanggan,
        i.tanggal,
        i.jatuh_tempo,
        i.nilai,
        i.status_bayar
    HAVING sisa_piutang > 0
    ORDER BY i.jatuh_tempo ASC
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Data tabel riwayat penerimaan
|--------------------------------------------------------------------------
*/

$riwayatPenerimaan = $pdo->query("
    SELECT
        pk.no_bukti,
        pk.tanggal,
        pk.jumlah,
        pk.referensi_bank,
        pk.status_alokasi,
        p.nama_pelanggan,
        u.nama AS nama_petugas,
        COALESCE(SUM(ap.jumlah_alokasi), 0) AS total_alokasi,
        pk.jumlah - COALESCE(SUM(ap.jumlah_alokasi), 0) AS sisa_kas
    FROM pd_penerimaan_kas pk
    JOIN pd_pelanggan p
        ON p.kode_pelanggan = pk.kode_pelanggan
    JOIN pd_pengguna u
        ON u.id_pengguna = pk.dicatat_oleh
    LEFT JOIN pd_alokasi_penerimaan ap
        ON ap.no_bukti = pk.no_bukti
    GROUP BY
        pk.no_bukti,
        pk.tanggal,
        pk.jumlah,
        pk.referensi_bank,
        pk.status_alokasi,
        p.nama_pelanggan,
        u.nama
    ORDER BY pk.tanggal DESC, pk.no_bukti DESC
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Riwayat alokasi
|--------------------------------------------------------------------------
*/

$riwayatAlokasi = $pdo->query("
    SELECT
        ap.id_alokasi,
        ap.no_bukti,
        ap.no_invoice,
        ap.jumlah_alokasi,
        pk.kode_pelanggan,
        p.nama_pelanggan,
        u.nama AS nama_petugas
    FROM pd_alokasi_penerimaan ap
    JOIN pd_penerimaan_kas pk
        ON pk.no_bukti = ap.no_bukti
    JOIN pd_invoice i
        ON i.no_invoice = ap.no_invoice
    JOIN pd_pelanggan p
        ON p.kode_pelanggan = pk.kode_pelanggan
    JOIN pd_pengguna u
        ON u.id_pengguna = ap.dialokasi_oleh
    ORDER BY ap.id_alokasi DESC
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Ringkasan
|--------------------------------------------------------------------------
*/

$totalPenerimaanBulanIni = $pdo->query("
    SELECT COALESCE(SUM(jumlah), 0)
    FROM pd_penerimaan_kas
    WHERE DATE_FORMAT(tanggal, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
")->fetchColumn();

$totalBelumDialokasikan = $pdo->query("
    SELECT COALESCE(SUM(sisa), 0)
    FROM (
        SELECT
            pk.jumlah - COALESCE(SUM(ap.jumlah_alokasi), 0) AS sisa
        FROM pd_penerimaan_kas pk
        LEFT JOIN pd_alokasi_penerimaan ap
            ON ap.no_bukti = pk.no_bukti
        GROUP BY pk.no_bukti, pk.jumlah
    ) AS data_sisa
")->fetchColumn();

$totalPiutangTerbuka = $pdo->query("
    SELECT COALESCE(SUM(sisa), 0)
    FROM (
        SELECT
            i.nilai - COALESCE(SUM(ap.jumlah_alokasi), 0) AS sisa
        FROM pd_invoice i
        LEFT JOIN pd_alokasi_penerimaan ap
            ON ap.no_invoice = i.no_invoice
        GROUP BY i.no_invoice, i.nilai
    ) AS data_piutang
")->fetchColumn();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penerimaan Kas | SIA MBR</title>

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
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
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
            font-size: 23px;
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

        .card-description {
            color: #778985;
            font-size: 12px;
            line-height: 1.6;
            margin: 0 0 19px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            font-size: 12px;
            color: #49615e;
            font-weight: 700;
            margin-bottom: 7px;
        }

        input, select {
            width: 100%;
            height: 42px;
            padding: 9px 11px;
            border: 1px solid #ccdedb;
            border-radius: 8px;
            color: #263d3b;
            background: #fff;
            outline: none;
            font-family: inherit;
            font-size: 13px;
        }

        input:focus, select:focus {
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
            min-width: 780px;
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

        .status-neutral {
            color: #55716c;
            background: #edf3f2;
        }

        .empty-state {
            text-align: center;
            color: #81918e;
            padding: 25px 10px;
            font-size: 13px;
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

        .muted {
            color: #879592;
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

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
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
    <div class="brand">SIA MBR <span style="font-weight:400;opacity:.8;">| Siklus Pendapatan</span></div>
    <a href="../index.php">← Kembali ke Dashboard</a>
</header>

<main class="container">

    <div class="page-heading">
        <div>
            <div class="section-label">Siklus Pendapatan · Tahap PN-5</div>
            <h1>Penerimaan Kas</h1>
            <p>Catat pembayaran pelanggan dan alokasikan penerimaan ke pd_invoice.</p>
        </div>
    </div>

    <!-- RINGKASAN -->
    <section class="summary-grid">

        <div class="summary-card">
            <div class="summary-title">Penerimaan Bulan Ini</div>
            <div class="summary-value"><?= e(rupiah($totalPenerimaanBulanIni)) ?></div>
        </div>

        <div class="summary-card">
            <div class="summary-title">Kas Belum Dialokasikan</div>
            <div class="summary-value"><?= e(rupiah($totalBelumDialokasikan)) ?></div>
        </div>

        <div class="summary-card">
            <div class="summary-title">Total Piutang Terbuka</div>
            <div class="summary-value"><?= e(rupiah($totalPiutangTerbuka)) ?></div>
        </div>

    </section>

    <!-- FORM INPUT -->
    <section class="content-grid">

        <!-- FORM PENERIMAAN -->
        <div class="card">
            <h2>Catat Penerimaan Kas</h2>
            <p class="card-description">
                Masukkan pembayaran yang diterima dari pd_pelanggan.
                Nomor bukti penerimaan dibuat otomatis oleh sistem.
            </p>

            <form method="POST" data-popup-confirm="Simpan penerimaan kas ini?">

                <input type="hidden" name="aksi" value="simpan_penerimaan">

                <div class="form-grid">

                    <div class="form-group">
                        <label for="tanggal">Tanggal Penerimaan</label>
                        <input
                            type="date"
                            id="tanggal"
                            name="tanggal"
                            value="<?= e(date('Y-m-d')) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="kode_pelanggan">Pelanggan</label>
                        <select id="kode_pelanggan" name="kode_pelanggan" required>
                            <option value="">-- Pilih Pelanggan --</option>
                            <?php foreach ($pelanggan as $p): ?>
                                <option value="<?= e($p['kode_pelanggan']) ?>">
                                    <?= e($p['kode_pelanggan']) ?> - <?= e($p['nama_pelanggan']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group full">
                        <label for="jumlah">Jumlah Penerimaan (Rp)</label>
                        <input
                            type="number"
                            id="jumlah"
                            name="jumlah"
                            min="1"
                            step="0.01"
                            placeholder="Contoh: 5000000"
                            required
                        >
                    </div>

                    <div class="form-group full">
                        <label for="referensi_bank">Referensi Mutasi Bank</label>
                        <select id="referensi_bank" name="referensi_bank">
                            <option value="">-- Belum dihubungkan / Tidak tersedia --</option>

                            <?php foreach ($mutasiBank as $mb): ?>
                                <option value="<?= e($mb['referensi_bank']) ?>">
                                    <?= e($mb['referensi_bank']) ?>
                                    | <?= e(tanggalIndo($mb['tanggal'])) ?>
                                    | <?= e(rupiah($mb['jumlah'])) ?>
                                    | <?= e($mb['keterangan'] ?? '-') ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                        <div class="help-text">
                            Pilih mutasi bank yang sesuai jika datanya sudah tersedia.
                            Referensi ini dapat digunakan saat proses pd_rekonsiliasi.
                        </div>
                    </div>

                    <div class="form-group full">
                        <label>Dicatat Oleh</label>

                        <?php if ($operatorTetap): ?>
                            <input
                                type="text"
                                value="<?= e($operatorTetap['nama']) ?> - <?= e($operatorTetap['peran']) ?>"
                                readonly
                            >
                            <input
                                type="hidden"
                                name="operator_id"
                                value="<?= e($operatorTetap['id_pengguna']) ?>"
                            >
                        <?php else: ?>
                            <select name="operator_id" required>
                                <option value="">-- Pilih Petugas --</option>
                                <?php foreach ($operatorList as $op): ?>
                                    <option value="<?= e($op['id_pengguna']) ?>">
                                        <?= e($op['nama']) ?> - <?= e($op['peran']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>

                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    + Simpan Penerimaan Kas
                </button>

            </form>

            <div class="note">
                Penerimaan kas yang baru dicatat belum otomatis mengurangi piutang.
                Lakukan proses alokasi pada bagian sebelah kanan.
            </div>
        </div>

        <!-- FORM ALOKASI -->
        <div class="card">
            <h2>Alokasi Penerimaan ke Invoice</h2>
            <p class="card-description">
                Gunakan penerimaan kas untuk membayar invoice pd_pelanggan.
                Sistem akan memeriksa sisa kas dan sisa piutang.
            </p>

            <form method="POST" data-popup-confirm="Simpan alokasi pembayaran ke invoice ini?">

                <input type="hidden" name="aksi" value="simpan_alokasi">

                <div class="form-group">
                    <label for="no_bukti">Pilih Penerimaan Kas</label>
                    <select id="no_bukti" name="no_bukti" required>
                        <option value="">-- Pilih Nomor Bukti --</option>

                        <?php foreach ($penerimaanBelumAlokasi as $pk): ?>
                            <option value="<?= e($pk['no_bukti']) ?>">
                                <?= e($pk['no_bukti']) ?>
                                | <?= e($pk['nama_pelanggan']) ?>
                                | Sisa: <?= e(rupiah($pk['sisa_kas'])) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                    <?php if (!$penerimaanBelumAlokasi): ?>
                        <div class="help-text">Belum ada penerimaan kas dengan saldo yang dapat dialokasikan.</div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="no_invoice">Pilih Invoice</label>
                    <select id="no_invoice" name="no_invoice" required>
                        <option value="">-- Pilih Invoice --</option>

                        <?php foreach ($invoiceBelumLunas as $inv): ?>
                            <option value="<?= e($inv['no_invoice']) ?>">
                                <?= e($inv['no_invoice']) ?>
                                | <?= e($inv['nama_pelanggan']) ?>
                                | Sisa: <?= e(rupiah($inv['sisa_piutang'])) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                    <?php if (!$invoiceBelumLunas): ?>
                        <div class="help-text">Tidak ada invoice dengan piutang terbuka.</div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="jumlah_alokasi">Jumlah yang Dialokasikan (Rp)</label>
                    <input
                        type="number"
                        id="jumlah_alokasi"
                        name="jumlah_alokasi"
                        min="0.01"
                        step="0.01"
                        placeholder="Contoh: 2500000"
                        required
                    >
                    <div class="help-text">
                        Jumlah alokasi tidak boleh melebihi sisa penerimaan maupun sisa pd_invoice.
                    </div>
                </div>

                <div class="form-group">
                    <label>Dialokasikan Oleh</label>

                    <?php if ($operatorTetap): ?>
                        <input
                            type="text"
                            value="<?= e($operatorTetap['nama']) ?> - <?= e($operatorTetap['peran']) ?>"
                            readonly
                        >
                        <input
                            type="hidden"
                            name="operator_id"
                            value="<?= e($operatorTetap['id_pengguna']) ?>"
                        >
                    <?php else: ?>
                        <select name="operator_id" required>
                            <option value="">-- Pilih Petugas --</option>
                            <?php foreach ($operatorList as $op): ?>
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
                    <?= (!$penerimaanBelumAlokasi || !$invoiceBelumLunas) ? 'disabled style="opacity:.5;cursor:not-allowed;"' : '' ?>
                >
                    Simpan Alokasi Pembayaran
                </button>

            </form>

            <div class="note">
                Pelanggan pada penerimaan kas harus sama dengan pelanggan pada pd_invoice.
                Satu penerimaan dapat dialokasikan ke beberapa invoice secara bertahap.
            </div>
        </div>

    </section>

    <!-- RIWAYAT PENERIMAAN -->
    <section class="table-card">
        <div class="table-heading">
            <h2>Riwayat Penerimaan Kas</h2>
            <span class="table-count"><?= count($riwayatPenerimaan) ?> data</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No. Bukti</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Jumlah Diterima</th>
                        <th>Sudah Dialokasikan</th>
                        <th>Sisa Kas</th>
                        <th>Referensi Bank</th>
                        <th>Status</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!$riwayatPenerimaan): ?>
                        <tr>
                            <td colspan="9" class="empty-state">
                                Belum ada penerimaan kas yang dicatat.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($riwayatPenerimaan as $row): ?>
                            <tr>
                                <td class="main-text"><?= e($row['no_bukti']) ?></td>
                                <td><?= e(tanggalIndo($row['tanggal'])) ?></td>
                                <td><?= e($row['nama_pelanggan']) ?></td>
                                <td><?= e(rupiah($row['jumlah'])) ?></td>
                                <td><?= e(rupiah($row['total_alokasi'])) ?></td>
                                <td class="main-text"><?= e(rupiah($row['sisa_kas'])) ?></td>
                                <td><?= e($row['referensi_bank'] ?: '-') ?></td>
                                <td>
                                    <?php if ($row['status_alokasi'] === 'Dialokasikan'): ?>
                                        <span class="status status-success">Dialokasikan</span>
                                    <?php else: ?>
                                        <span class="status status-warning">Belum dialokasikan penuh</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($row['nama_petugas']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- DAFTAR INVOICE -->
    <section class="table-card">
        <div class="table-heading">
            <h2>Daftar Invoice dan Sisa Piutang</h2>
            <span class="table-count"><?= count($invoiceBelumLunas) ?> invoice terbuka</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No. Invoice</th>
                        <th>No. SO</th>
                        <th>Pelanggan</th>
                        <th>Tanggal Invoice</th>
                        <th>Jatuh Tempo</th>
                        <th>Nilai Invoice</th>
                        <th>Sudah Dibayar</th>
                        <th>Sisa Piutang</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!$invoiceBelumLunas): ?>
                        <tr>
                            <td colspan="9" class="empty-state">
                                Semua invoice sudah lunas atau belum ada pd_invoice.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoiceBelumLunas as $inv): ?>
                            <tr>
                                <td class="main-text"><?= e($inv['no_invoice']) ?></td>
                                <td><?= e($inv['no_so']) ?></td>
                                <td><?= e($inv['nama_pelanggan']) ?></td>
                                <td><?= e(tanggalIndo($inv['tanggal'])) ?></td>
                                <td><?= e(tanggalIndo($inv['jatuh_tempo'])) ?></td>
                                <td><?= e(rupiah($inv['nilai'])) ?></td>
                                <td><?= e(rupiah($inv['total_dibayar'])) ?></td>
                                <td class="main-text"><?= e(rupiah($inv['sisa_piutang'])) ?></td>
                                <td>
                                    <?php if ($inv['status_bayar'] === 'Sebagian dibayar'): ?>
                                        <span class="status status-warning">Sebagian dibayar</span>
                                    <?php else: ?>
                                        <span class="status status-neutral">Belum dibayar</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- RIWAYAT ALOKASI -->
    <section class="table-card">
        <div class="table-heading">
            <h2>Riwayat Alokasi Pembayaran</h2>
            <span class="table-count"><?= count($riwayatAlokasi) ?> data</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Alokasi</th>
                        <th>No. Bukti Penerimaan</th>
                        <th>No. Invoice</th>
                        <th>Pelanggan</th>
                        <th>Jumlah Alokasi</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!$riwayatAlokasi): ?>
                        <tr>
                            <td colspan="6" class="empty-state">
                                Belum ada alokasi pembayaran.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($riwayatAlokasi as $alokasi): ?>
                            <tr>
                                <td><?= e($alokasi['id_alokasi']) ?></td>
                                <td class="main-text"><?= e($alokasi['no_bukti']) ?></td>
                                <td><?= e($alokasi['no_invoice']) ?></td>
                                <td><?= e($alokasi['nama_pelanggan']) ?></td>
                                <td><?= e(rupiah($alokasi['jumlah_alokasi'])) ?></td>
                                <td><?= e($alokasi['nama_petugas']) ?></td>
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