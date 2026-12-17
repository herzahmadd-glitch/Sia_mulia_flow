<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penerimaan';
require_once __DIR__ . '/../../../../config/guard.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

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
    if (!$tanggal) return '-';
    return date('d-m-Y', strtotime($tanggal));
}

function validasiPeriode(string $periode): bool {
    $tanggal = DateTime::createFromFormat('!Y-m', $periode);
    return $tanggal && $tanggal->format('Y-m') === $periode;
}

function namaBulan(string $periode): string {
    $bulanNama = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
        4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September',
        10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $bulan = (int)substr($periode, 5, 2);
    return ($bulanNama[$bulan] ?? '') . ' ' . substr($periode, 0, 4);
}

/*
|--------------------------------------------------------------------------
| PILIHAN JENIS LAPORAN
|--------------------------------------------------------------------------
*/

$jenisLaporan = [
    'Laporan Penjualan',
    'Laporan Piutang & Aging',
    'Laporan Penerimaan Kas & Rekonsiliasi'
];

$jenis = $_GET['jenis'] ?? 'Laporan Penjualan';

if (!in_array($jenis, $jenisLaporan, true)) {
    $jenis = 'Laporan Penjualan';
}

/*
|--------------------------------------------------------------------------
| PERIODE DAN FILTER
|--------------------------------------------------------------------------
*/

$periode = $_GET['periode'] ?? date('Y-m');

if (!validasiPeriode($periode)) {
    $periode = date('Y-m');
}

$tanggalAwal = $periode . '-01';

$tanggalAkhirObj = DateTime::createFromFormat('!Y-m-d', $tanggalAwal);
$tanggalAkhirObj->modify('last day of this month');

$tanggalAkhir = $tanggalAkhirObj->format('Y-m-d');

$kodePelanggan = trim($_GET['kode_pelanggan'] ?? '');

/*
|--------------------------------------------------------------------------
| DATA MASTER
|--------------------------------------------------------------------------
*/

$pelanggan = $pdo->query("
    SELECT kode_pelanggan, nama_pelanggan
    FROM pd_pelanggan
    ORDER BY nama_pelanggan
")->fetchAll(PDO::FETCH_ASSOC);

$pengguna = $pdo->query("
    SELECT id_pengguna, nama, peran
    FROM pd_pengguna
    ORDER BY nama
")->fetchAll(PDO::FETCH_ASSOC);

$kodeValid = array_column($pelanggan, 'kode_pelanggan');

if ($kodePelanggan !== '' && !in_array($kodePelanggan, $kodeValid, true)) {
    $kodePelanggan = '';
}

/*
|--------------------------------------------------------------------------
| PESAN SESSION
|--------------------------------------------------------------------------
*/

if (isset($_SESSION['flash_laporan'])) {
    $pesan = $_SESSION['flash_laporan']['pesan'];
    $jenisPesan = $_SESSION['flash_laporan']['jenis'];
    unset($_SESSION['flash_laporan']);
}

/*
|--------------------------------------------------------------------------
| SIMPAN METADATA LAPORAN
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['aksi'] ?? '') === 'simpan_laporan'
) {
    try {
        $jenisSimpan = trim($_POST['jenis'] ?? '');
        $periodeSimpan = trim($_POST['periode'] ?? '');
        $pelangganSimpan = trim($_POST['kode_pelanggan'] ?? '');

        $disusunOleh = (int)($_POST['disusun_oleh'] ?? 0);
        $diketahuiOleh = (int)($_POST['diketahui_oleh'] ?? 0);
        $disetujuiOleh = (int)($_POST['disetujui_oleh'] ?? 0);

        if (!in_array($jenisSimpan, $jenisLaporan, true)) {
            throw new Exception('Jenis laporan tidak valid.');
        }

        if (!validasiPeriode($periodeSimpan)) {
            throw new Exception('Periode laporan tidak valid.');
        }

        if (
            $pelangganSimpan !== ''
            && !in_array($pelangganSimpan, $kodeValid, true)
        ) {
            throw new Exception('Pelanggan yang dipilih tidak valid.');
        }

        if (
            $disusunOleh <= 0 ||
            $diketahuiOleh <= 0 ||
            $disetujuiOleh <= 0
        ) {
            throw new Exception('Penyusun, pemeriksa, dan penyetuju laporan wajib dipilih.');
        }

        foreach ([$disusunOleh, $diketahuiOleh, $disetujuiOleh] as $idPengguna) {
            $stmtCek = $pdo->prepare("
                SELECT id_pengguna
                FROM pd_pengguna
                WHERE id_pengguna = ?
                LIMIT 1
            ");
            $stmtCek->execute([$idPengguna]);

            if (!$stmtCek->fetch()) {
                throw new Exception('Data pengguna laporan tidak ditemukan.');
            }
        }

        $nomorLaporan = 'LPR-' . date('Ymd') . '-' .
            strtoupper(bin2hex(random_bytes(3)));

        $stmtInsert = $pdo->prepare("
            INSERT INTO pd_laporan (
                nomor_laporan,
                jenis,
                periode,
                kode_pelanggan,
                disusun_oleh,
                diketahui_oleh,
                disetujui_oleh,
                tgl_cetak
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmtInsert->execute([
            $nomorLaporan,
            $jenisSimpan,
            $periodeSimpan,
            ($pelangganSimpan === '' ? null : $pelangganSimpan),
            $disusunOleh,
            $diketahuiOleh,
            $disetujuiOleh,
            date('Y-m-d')
        ]);

        $_SESSION['flash_laporan'] = [
            'pesan' => 'Metadata laporan berhasil disimpan. Nomor laporan: ' . $nomorLaporan,
            'jenis' => 'success'
        ];

        header('Location: laporan.php?' . http_build_query([
            'jenis' => $jenisSimpan,
            'periode' => $periodeSimpan,
            'kode_pelanggan' => $pelangganSimpan,
            'nomor_laporan' => $nomorLaporan
        ]));
        exit;

    } catch (Throwable $error) {
        $pesan = $error->getMessage();
        $jenisPesan = 'error';
    }
}

/*
|--------------------------------------------------------------------------
| FILTER QUERY
|--------------------------------------------------------------------------
*/

$filterPenjualan = '';
$filterInvoice = '';
$filterKas = '';

$params = [
    ':awal' => $tanggalAwal,
    ':akhir' => $tanggalAkhir
];

if ($kodePelanggan !== '') {
    $filterPenjualan = ' AND so.kode_pelanggan = :kode_pelanggan';
    $filterInvoice = ' AND i.kode_pelanggan = :kode_pelanggan';
    $filterKas = ' AND pk.kode_pelanggan = :kode_pelanggan';

    $params[':kode_pelanggan'] = $kodePelanggan;
}

/*
|--------------------------------------------------------------------------
| AMBIL DATA LAPORAN
|--------------------------------------------------------------------------
*/

$dataLaporan = [];
$totalBruto = 0;
$totalDiskon = 0;
$totalBersih = 0;
$totalPiutang = 0;
$totalDibayar = 0;
$totalPenerimaan = 0;
$totalAlokasi = 0;
$totalSisaKas = 0;

$judulLaporan = $jenis;
$subJudulLaporan = 'Periode ' . namaBulan($periode);

/*
|--------------------------------------------------------------------------
| LAPORAN PENJUALAN
|--------------------------------------------------------------------------
*/

if ($jenis === 'Laporan Penjualan') {

    $sql = "
        SELECT
            so.no_so,
            so.tanggal,
            so.kode_pelanggan,
            COALESCE(p.nama_pelanggan, CONCAT('Pelanggan terhapus (', so.kode_pelanggan, ')')) AS nama_pelanggan,
            so.status,
            so.total_bruto,
            so.total_diskon,
            (so.total_bruto - so.total_diskon) AS nilai_bersih,
            u.nama AS nama_petugas
        FROM pd_sales_order so
        LEFT JOIN pd_pelanggan p
            ON p.kode_pelanggan = so.kode_pelanggan
        LEFT JOIN pd_pengguna u
            ON u.id_pengguna = so.dibuat_oleh
        WHERE so.tanggal BETWEEN :awal AND :akhir
        $filterPenjualan
        ORDER BY so.tanggal DESC, so.no_so DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $dataLaporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($dataLaporan as $row) {
        $totalBruto += (float)$row['total_bruto'];
        $totalDiskon += (float)$row['total_diskon'];
        $totalBersih += (float)$row['nilai_bersih'];
    }
}

/*
|--------------------------------------------------------------------------
| LAPORAN PIUTANG DAN AGING
|--------------------------------------------------------------------------
*/

if ($jenis === 'Laporan Piutang & Aging') {

    $sql = "
        SELECT
            i.no_invoice,
            i.no_so,
            i.kode_pelanggan,
            COALESCE(p.nama_pelanggan, CONCAT('Pelanggan terhapus (', i.kode_pelanggan, ')')) AS nama_pelanggan,
            i.tanggal,
            i.jatuh_tempo,
            i.nilai,
            i.diskon,
            i.status_bayar,
            COALESCE(SUM(ap.jumlah_alokasi), 0) AS total_dibayar,
            (
                i.nilai - COALESCE(SUM(ap.jumlah_alokasi), 0)
            ) AS sisa_piutang,
            DATEDIFF(CURDATE(), i.jatuh_tempo) AS umur_hari
        FROM pd_invoice i
        LEFT JOIN pd_pelanggan p
            ON p.kode_pelanggan = i.kode_pelanggan
        LEFT JOIN pd_alokasi_penerimaan ap
            ON ap.no_invoice = i.no_invoice
        WHERE i.tanggal BETWEEN :awal AND :akhir
        $filterInvoice
        GROUP BY
            i.no_invoice,
            i.no_so,
            i.kode_pelanggan,
            p.nama_pelanggan,
            i.tanggal,
            i.jatuh_tempo,
            i.nilai,
            i.diskon,
            i.status_bayar
        HAVING (
            i.nilai - COALESCE(SUM(ap.jumlah_alokasi), 0)
        ) > 0
        ORDER BY i.jatuh_tempo ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $dataLaporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($dataLaporan as $row) {
        $totalPiutang += (float)$row['sisa_piutang'];
        $totalDibayar += (float)$row['total_dibayar'];
    }
}

/*
|--------------------------------------------------------------------------
| LAPORAN PENERIMAAN KAS DAN REKONSILIASI
|--------------------------------------------------------------------------
*/

if ($jenis === 'Laporan Penerimaan Kas & Rekonsiliasi') {

    $sql = "
        SELECT
            pk.no_bukti,
            pk.tanggal,
            pk.kode_pelanggan,
            COALESCE(p.nama_pelanggan, CONCAT('Pelanggan terhapus (', pk.kode_pelanggan, ')')) AS nama_pelanggan,
            pk.jumlah,
            pk.referensi_bank,
            pk.status_alokasi,
            COALESCE(SUM(ap.jumlah_alokasi), 0) AS total_alokasi,
            (
                pk.jumlah - COALESCE(SUM(ap.jumlah_alokasi), 0)
            ) AS sisa_kas,
            r.id_rekon,
            r.periode AS periode_rekon,
            r.jumlah_bank,
            r.selisih,
            r.status AS status_rekon,
            mb.keterangan AS keterangan_bank
        FROM pd_penerimaan_kas pk
        LEFT JOIN pd_pelanggan p
            ON p.kode_pelanggan = pk.kode_pelanggan
        LEFT JOIN pd_alokasi_penerimaan ap
            ON ap.no_bukti = pk.no_bukti
        LEFT JOIN pd_rekonsiliasi r
            ON r.no_bukti = pk.no_bukti
        LEFT JOIN pd_mutasi_bank mb
            ON mb.referensi_bank = pk.referensi_bank
        WHERE pk.tanggal BETWEEN :awal AND :akhir
        $filterKas
        GROUP BY
            pk.no_bukti,
            pk.tanggal,
            pk.kode_pelanggan,
            p.nama_pelanggan,
            pk.jumlah,
            pk.referensi_bank,
            pk.status_alokasi,
            r.id_rekon,
            r.periode,
            r.jumlah_bank,
            r.selisih,
            r.status,
            mb.keterangan
        ORDER BY pk.tanggal DESC, pk.no_bukti DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $dataLaporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($dataLaporan as $row) {
        $totalPenerimaan += (float)$row['jumlah'];
        $totalAlokasi += (float)$row['total_alokasi'];
        $totalSisaKas += (float)$row['sisa_kas'];
    }
}

/*
|--------------------------------------------------------------------------
| TOTAL BARIS DAN PILIHAN PELANGGAN
|--------------------------------------------------------------------------
*/

$totalBaris = count($dataLaporan);

$namaPelangganTerpilih = 'Semua Pelanggan';

foreach ($pelanggan as $p) {
    if ($p['kode_pelanggan'] === $kodePelanggan) {
        $namaPelangganTerpilih = $p['nama_pelanggan'];
        break;
    }
}

$nomorLaporanTersimpan = trim($_GET['nomor_laporan'] ?? '');

/*
|--------------------------------------------------------------------------
| METADATA UNTUK TANDA TANGAN LAPORAN
| Hanya tampilkan metadata dari nomor laporan yang sedang dibuka.
| Jika tidak ada nomor laporan, tanda tangan tetap kosong.
|--------------------------------------------------------------------------
*/

$metadataLaporan = null;

if ($nomorLaporanTersimpan !== '') {
    $stmtMetadata = $pdo->prepare("
        SELECT
            l.nomor_laporan,
            l.disusun_oleh,
            l.diketahui_oleh,
            l.disetujui_oleh,
            u1.nama AS nama_penyusun,
            u2.nama AS nama_pemeriksa,
            u3.nama AS nama_penyetuju
        FROM pd_laporan l
        LEFT JOIN pd_pengguna u1
            ON u1.id_pengguna = l.disusun_oleh
        LEFT JOIN pd_pengguna u2
            ON u2.id_pengguna = l.diketahui_oleh
        LEFT JOIN pd_pengguna u3
            ON u3.id_pengguna = l.disetujui_oleh
        WHERE l.nomor_laporan = ?
          AND l.jenis = ?
          AND l.periode = ?
          AND (
              (l.kode_pelanggan IS NULL AND ? = '')
              OR l.kode_pelanggan = ?
          )
        LIMIT 1
    ");

    $stmtMetadata->execute([
        $nomorLaporanTersimpan,
        $jenis,
        $periode,
        $kodePelanggan,
        $kodePelanggan
    ]);

    $metadataLaporan = $stmtMetadata->fetch(PDO::FETCH_ASSOC) ?: null;
}


/*
|--------------------------------------------------------------------------
| DATA METADATA LAPORAN TERAKHIR
|--------------------------------------------------------------------------
*/

$riwayatLaporan = $pdo->query("
    SELECT
        l.nomor_laporan,
        l.jenis,
        l.periode,
        l.kode_pelanggan,
        l.tgl_cetak,
        u1.nama AS nama_penyusun,
        u2.nama AS nama_pemeriksa,
        u3.nama AS nama_penyetuju,
        p.nama_pelanggan
    FROM pd_laporan l
    JOIN pd_pengguna u1
        ON u1.id_pengguna = l.disusun_oleh
    JOIN pd_pengguna u2
        ON u2.id_pengguna = l.diketahui_oleh
    JOIN pd_pengguna u3
        ON u3.id_pengguna = l.disetujui_oleh
    LEFT JOIN pd_pelanggan p
        ON p.kode_pelanggan = l.kode_pelanggan
    ORDER BY l.id_laporan DESC
    LIMIT 20
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan | SIA MBR</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            background: #f1f6f5;
            color: #263d3b;
        }

        .topbar {
            min-height: 65px;
            background: #075b59;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 30px;
        }

        .brand {
            font-size: 18px;
            font-weight: 750;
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
            width: min(1500px, 95%);
            margin: 26px auto 50px;
        }

        .page-heading {
            margin-bottom: 22px;
        }

        .page-heading h1 {
            color: #075b59;
            font-size: 27px;
            margin: 0 0 7px;
        }

        .page-heading p {
            color: #718482;
            font-size: 13px;
            margin: 0;
        }

        .section-label {
            color: #0d8983;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 7px;
        }

        .layout {
            display: grid;
            grid-template-columns: 320px minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }

        .card {
            background: white;
            border: 1px solid #dcebe8;
            border-radius: 14px;
            padding: 21px;
            box-shadow: 0 4px 14px rgba(15,70,65,.035);
            margin-bottom: 18px;
        }

        .card h2 {
            color: #075b59;
            font-size: 17px;
            margin: 0 0 7px;
        }

        .description {
            color: #788985;
            font-size: 12px;
            line-height: 1.6;
            margin: 0 0 18px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            color: #49615e;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 7px;
        }

        input, select {
            width: 100%;
            min-height: 41px;
            padding: 9px 11px;
            border: 1px solid #ccdedb;
            border-radius: 8px;
            color: #263d3b;
            background: white;
            outline: none;
            font-family: inherit;
            font-size: 12px;
        }

        input:focus, select:focus {
            border-color: #0d8983;
            box-shadow: 0 0 0 3px rgba(13,137,131,.10);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 10px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
            font-size: 12px;
            font-weight: 750;
            text-decoration: none;
        }

        .btn-primary {
            background: #0d8983;
            color: white;
        }

        .btn-primary:hover {
            background: #08736e;
        }

        .btn-light {
            background: #e8f4f1;
            color: #075b59;
        }

        .btn-block {
            width: 100%;
        }

        .preview {
            background: white;
            border: 1px solid #dcebe8;
            border-radius: 14px;
            padding: 26px;
            min-width: 0;
            box-shadow: 0 4px 14px rgba(15,70,65,.035);
        }

        .report-header {
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 2px solid #075b59;
            margin-bottom: 20px;
        }

        .report-company {
            color: #075b59;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .report-header h2 {
            color: #075b59;
            font-size: 18px;
            margin: 13px 0 5px;
        }

        .report-header p {
            font-size: 12px;
            color: #748681;
            margin: 4px 0;
        }

        .report-meta {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 11px;
            color: #718482;
            margin-bottom: 15px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }

        .summary-item {
            border: 1px solid #dcebe8;
            background: #f7fbfa;
            border-radius: 9px;
            padding: 13px;
        }

        .summary-item span {
            display: block;
            color: #718482;
            font-size: 10px;
            margin-bottom: 7px;
        }

        .summary-item strong {
            color: #075b59;
            font-size: 15px;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th {
            background: #edf6f3;
            color: #42605b;
            text-align: left;
            font-size: 10px;
            padding: 11px 9px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        td {
            border-bottom: 1px solid #e8efed;
            padding: 10px 9px;
            font-size: 11px;
            color: #465b57;
            vertical-align: top;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .total-row td {
            background: #f0f7f5;
            color: #075b59;
            font-weight: 800;
        }

        .empty-state {
            text-align: center;
            color: #80908c;
            padding: 30px 12px;
        }

        .status {
            display: inline-block;
            padding: 5px 8px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 750;
            white-space: nowrap;
        }

        .success {
            color: #16734f;
            background: #e5f5ed;
        }

        .warning {
            color: #936617;
            background: #fff4d9;
        }

        .neutral {
            color: #55716c;
            background: #edf3f2;
        }

        .note {
            border-left: 3px solid #0d8983;
            background: #f0f8f6;
            color: #54706b;
            border-radius: 0 7px 7px 0;
            padding: 10px 12px;
            font-size: 11px;
            line-height: 1.6;
            margin-top: 15px;
        }

        .report-actions {
            display: flex;
            gap: 9px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        .saved-number {
            background: #e8f4f1;
            border: 1px solid #d5eae5;
            color: #075b59;
            border-radius: 8px;
            padding: 11px 13px;
            font-size: 12px;
            margin-bottom: 17px;
            font-weight: 700;
        }

        .signature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-top: 42px;
            page-break-inside: avoid;
        }

        .signature {
            text-align: center;
            font-size: 11px;
            color: #536a65;
            min-height: 105px;
        }

        .signature .line {
            border-top: 1px solid #78918b;
            margin-top: 65px;
            padding-top: 7px;
            font-weight: 700;
        }

        .history-table {
            margin-top: 20px;
        }

        @media(max-width: 1050px) {
            .layout {
                grid-template-columns: 1fr;
            }
        }

        @media(max-width: 650px) {
            .summary-grid {
                grid-template-columns: 1fr;
            }

            .signature-grid {
                grid-template-columns: 1fr;
                gap: 5px;
            }

            .topbar {
                padding: 13px 16px;
            }

            .preview {
                padding: 15px;
            }

            .container {
                width: 93%;
            }
        }

        @media print {
            body {
                background: white;
                color: #000;
            }

            .topbar,
            .page-heading,
            .settings-card,
            .history-table,
            .report-actions,
            .no-print {
                display: none !important;
            }

            .container {
                width: 100%;
                margin: 0;
            }

            .layout {
                display: block;
            }

            .preview {
                border: none;
                box-shadow: none;
                padding: 0;
            }

            .report-header {
                border-bottom: 2px solid #333;
            }

            th, td {
                color: #000;
                border-color: #bbb;
                font-size: 9px;
            }

            th {
                background: #eee !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .summary-item {
                border: 1px solid #aaa;
                background: white;
            }

            .signature-grid {
                margin-top: 55px;
            }

            @page {
                size: landscape;
                margin: 15mm;
            }
        }
    </style>
</head>

<body>

<header class="topbar">
    <div class="brand">SIA MBR | Laporan</div>
    <a href="../index.php">← Kembali ke Dashboard</a>
</header>

<main class="container">

    <div class="page-heading">
        <div class="section-label">Siklus Pendapatan · Pelaporan</div>
        <h1>Laporan Sistem Informasi Akuntansi</h1>
        <p>Pengaturan periode, filter data, pratinjau, dan pencatatan metadata pd_laporan.</p>
    </div>

    <div class="layout">

        <!-- PANEL PENGATURAN -->
        <aside>

            <section class="card settings-card">
                <h2>Pengaturan Laporan</h2>
                <p class="description">
                    Tentukan jenis laporan, periode, dan pelanggan untuk menampilkan data.
                </p>

                <form method="GET" action="laporan.php">

                    <div class="form-group">
                        <label for="jenis">Jenis Laporan</label>
                        <select name="jenis" id="jenis" required>
                            <?php foreach ($jenisLaporan as $j): ?>
                                <option
                                    value="<?= e($j) ?>"
                                    <?= $jenis === $j ? 'selected' : '' ?>
                                >
                                    <?= e($j) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="periode">Periode Laporan</label>
                        <input
                            type="month"
                            name="periode"
                            id="periode"
                            value="<?= e($periode) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="kode_pelanggan">Pelanggan</label>
                        <select name="kode_pelanggan" id="kode_pelanggan">
                            <option value="">Semua Pelanggan</option>

                            <?php foreach ($pelanggan as $p): ?>
                                <option
                                    value="<?= e($p['kode_pelanggan']) ?>"
                                    <?= $kodePelanggan === $p['kode_pelanggan'] ? 'selected' : '' ?>
                                >
                                    <?= e($p['kode_pelanggan']) ?> -
                                    <?= e($p['nama_pelanggan']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        Tampilkan Laporan
                    </button>

                </form>

                <div class="note">
                    Filter pelanggan bersifat opsional. Kosongkan pilihan pelanggan
                    untuk menampilkan seluruh pd_pelanggan.
                </div>
            </section>

            <section class="card settings-card">
                <h2>Simpan Metadata Laporan</h2>
                <p class="description">
                    Simpan nomor laporan dan nama penyusun, pemeriksa, serta penyetuju.
                </p>

                <form method="POST" data-popup-confirm="Simpan metadata laporan ini?">

                    <input type="hidden" name="aksi" value="simpan_laporan">
                    <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
                    <input type="hidden" name="periode" value="<?= e($periode) ?>">
                    <input type="hidden" name="kode_pelanggan" value="<?= e($kodePelanggan) ?>">

                    <div class="form-group">
                        <label for="disusun_oleh">Disusun Oleh</label>
                        <select name="disusun_oleh" id="disusun_oleh" required>
                            <option value="">-- Pilih Penyusun --</option>
                            <?php foreach ($pengguna as $u): ?>
                                <option
                                    value="<?= e($u['id_pengguna']) ?>"
                                    data-nama="<?= e($u['nama']) ?>"
                                    <?= (string)($metadataLaporan['disusun_oleh'] ?? '') === (string)$u['id_pengguna'] ? 'selected' : '' ?>
                                >
                                    <?= e($u['nama']) ?> - <?= e($u['peran']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="diketahui_oleh">Diketahui Oleh</label>
                        <select name="diketahui_oleh" id="diketahui_oleh" required>
                            <option value="">-- Pilih Pemeriksa --</option>
                            <?php foreach ($pengguna as $u): ?>
                                <option
                                    value="<?= e($u['id_pengguna']) ?>"
                                    data-nama="<?= e($u['nama']) ?>"
                                    <?= (string)($metadataLaporan['diketahui_oleh'] ?? '') === (string)$u['id_pengguna'] ? 'selected' : '' ?>
                                >
                                    <?= e($u['nama']) ?> - <?= e($u['peran']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="disetujui_oleh">Disetujui Oleh</label>
                        <select name="disetujui_oleh" id="disetujui_oleh" required>
                            <option value="">-- Pilih Penyetuju --</option>
                            <?php foreach ($pengguna as $u): ?>
                                <option
                                    value="<?= e($u['id_pengguna']) ?>"
                                    data-nama="<?= e($u['nama']) ?>"
                                    <?= (string)($metadataLaporan['disetujui_oleh'] ?? '') === (string)$u['id_pengguna'] ? 'selected' : '' ?>
                                >
                                    <?= e($u['nama']) ?> - <?= e($u['peran']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        Simpan Metadata Laporan
                    </button>

                </form>

                <div class="note">
                    Penyimpanan ini mencatat metadata ke tabel pd_laporan.
                    Isi laporan tetap ditampilkan dari data transaksi pada database.
                </div>
            </section>

        </aside>

        <!-- PRATINJAU LAPORAN -->
        <section>

            <div class="preview" id="areaLaporan">

                <?php if ($nomorLaporanTersimpan !== ''): ?>
                    <div class="saved-number">
                        Nomor Laporan: <?= e($nomorLaporanTersimpan) ?>
                    </div>
                <?php endif; ?>

                <div class="report-header">
                    <div class="report-company">SIA MBR</div>
                    <div style="font-size:11px;color:#718482;">
                        SISTEM INFORMASI AKUNTANSI SIKLUS PENDAPATAN
                    </div>

                    <h2><?= e($judulLaporan) ?></h2>
                    <p>Periode: <?= e(namaBulan($periode)) ?></p>
                    <p>Pelanggan: <?= e($namaPelangganTerpilih) ?></p>
                </div>

                <div class="report-meta">
                    <span>Tanggal cetak: <?= e(tanggalIndo(date('Y-m-d'))) ?></span>
                    <span>Jumlah data: <?= e($totalBaris) ?> baris</span>
                </div>

                <!-- RINGKASAN PENJUALAN -->
                <?php if ($jenis === 'Laporan Penjualan'): ?>

                    <div class="summary-grid">
                        <div class="summary-item">
                            <span>Total Penjualan Bruto</span>
                            <strong><?= e(rupiah($totalBruto)) ?></strong>
                        </div>

                        <div class="summary-item">
                            <span>Total Diskon</span>
                            <strong><?= e(rupiah($totalDiskon)) ?></strong>
                        </div>

                        <div class="summary-item">
                            <span>Total Penjualan Bersih</span>
                            <strong><?= e(rupiah($totalBersih)) ?></strong>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>No. Sales Order</th>
                                    <th>Tanggal</th>
                                    <th>Pelanggan</th>
                                    <th>Status</th>
                                    <th class="text-right">Bruto</th>
                                    <th class="text-right">Diskon</th>
                                    <th class="text-right">Bersih</th>
                                    <th>Petugas</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!$dataLaporan): ?>
                                    <tr>
                                        <td colspan="9" class="empty-state">
                                            Tidak ada data penjualan pada periode ini.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($dataLaporan as $i => $row): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td><strong><?= e($row['no_so']) ?></strong></td>
                                            <td><?= e(tanggalIndo($row['tanggal'])) ?></td>
                                            <td>
                                                <?= e($row['nama_pelanggan']) ?>
                                                <br>
                                                <span style="color:#899894;">
                                                    <?= e($row['kode_pelanggan']) ?>
                                                </span>
                                            </td>
                                            <td><?= e($row['status']) ?></td>
                                            <td class="text-right"><?= e(rupiah($row['total_bruto'])) ?></td>
                                            <td class="text-right"><?= e(rupiah($row['total_diskon'])) ?></td>
                                            <td class="text-right"><strong><?= e(rupiah($row['nilai_bersih'])) ?></strong></td>
                                            <td><?= e($row['nama_petugas'] ?? '-') ?></td>
                                        </tr>
                                    <?php endforeach; ?>

                                    <tr class="total-row">
                                        <td colspan="5">TOTAL</td>
                                        <td class="text-right"><?= e(rupiah($totalBruto)) ?></td>
                                        <td class="text-right"><?= e(rupiah($totalDiskon)) ?></td>
                                        <td class="text-right"><?= e(rupiah($totalBersih)) ?></td>
                                        <td></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>

                <!-- RINGKASAN PIUTANG -->
                <?php if ($jenis === 'Laporan Piutang & Aging'): ?>

                    <div class="summary-grid">
                        <div class="summary-item">
                            <span>Total Piutang Terbuka</span>
                            <strong><?= e(rupiah($totalPiutang)) ?></strong>
                        </div>

                        <div class="summary-item">
                            <span>Total Sudah Dibayar</span>
                            <strong><?= e(rupiah($totalDibayar)) ?></strong>
                        </div>

                        <div class="summary-item">
                            <span>Jumlah Invoice Terbuka</span>
                            <strong><?= e($totalBaris) ?></strong>
                        </div>
                    </div>

                    <div class="note" style="margin-bottom:15px;">
                        Umur piutang dihitung berdasarkan tanggal hari ini
                        dibandingkan dengan tanggal jatuh tempo pd_invoice.
                        Periode digunakan untuk memilih tanggal pd_invoice.
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>No. Invoice</th>
                                    <th>No. SO</th>
                                    <th>Pelanggan</th>
                                    <th>Tgl. Invoice</th>
                                    <th>Jatuh Tempo</th>
                                    <th>Nilai Invoice</th>
                                    <th>Sudah Dibayar</th>
                                    <th>Sisa Piutang</th>
                                    <th>Umur</th>
                                    <th>Kategori Aging</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!$dataLaporan): ?>
                                    <tr>
                                        <td colspan="11" class="empty-state">
                                            Tidak ada invoice dengan piutang terbuka pada periode ini.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($dataLaporan as $i => $row): ?>
                                        <?php
                                        $umur = (int)$row['umur_hari'];

                                        if ($umur < 0) {
                                            $kategoriAging = 'Belum jatuh tempo';
                                            $kelasAging = 'success';
                                            $labelUmur = abs($umur) . ' hari lagi';
                                        } elseif ($umur <= 30) {
                                            $kategoriAging = '0–30 hari';
                                            $kelasAging = 'warning';
                                            $labelUmur = $umur . ' hari';
                                        } elseif ($umur <= 60) {
                                            $kategoriAging = '31–60 hari';
                                            $kelasAging = 'warning';
                                            $labelUmur = $umur . ' hari';
                                        } elseif ($umur <= 90) {
                                            $kategoriAging = '61–90 hari';
                                            $kelasAging = 'warning';
                                            $labelUmur = $umur . ' hari';
                                        } else {
                                            $kategoriAging = 'Di atas 90 hari';
                                            $kelasAging = 'warning';
                                            $labelUmur = $umur . ' hari';
                                        }
                                        ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td><strong><?= e($row['no_invoice']) ?></strong></td>
                                            <td><?= e($row['no_so']) ?></td>
                                            <td><?= e($row['nama_pelanggan']) ?></td>
                                            <td><?= e(tanggalIndo($row['tanggal'])) ?></td>
                                            <td><?= e(tanggalIndo($row['jatuh_tempo'])) ?></td>
                                            <td><?= e(rupiah($row['nilai'])) ?></td>
                                            <td><?= e(rupiah($row['total_dibayar'])) ?></td>
                                            <td><strong><?= e(rupiah($row['sisa_piutang'])) ?></strong></td>
                                            <td><?= e($labelUmur) ?></td>
                                            <td>
                                                <span class="status <?= e($kelasAging) ?>">
                                                    <?= e($kategoriAging) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                    <tr class="total-row">
                                        <td colspan="7">TOTAL PIUTANG TERBUKA</td>
                                        <td><?= e(rupiah($totalDibayar)) ?></td>
                                        <td><?= e(rupiah($totalPiutang)) ?></td>
                                        <td colspan="2"></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>

                <!-- RINGKASAN PENERIMAAN KAS -->
                <?php if ($jenis === 'Laporan Penerimaan Kas & Rekonsiliasi'): ?>

                    <div class="summary-grid">
                        <div class="summary-item">
                            <span>Total Penerimaan Kas</span>
                            <strong><?= e(rupiah($totalPenerimaan)) ?></strong>
                        </div>

                        <div class="summary-item">
                            <span>Total Dialokasikan</span>
                            <strong><?= e(rupiah($totalAlokasi)) ?></strong>
                        </div>

                        <div class="summary-item">
                            <span>Sisa Belum Dialokasikan</span>
                            <strong><?= e(rupiah($totalSisaKas)) ?></strong>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>No. Bukti</th>
                                    <th>Tanggal</th>
                                    <th>Pelanggan</th>
                                    <th>Jumlah Kas</th>
                                    <th>Dialokasikan</th>
                                    <th>Sisa Kas</th>
                                    <th>Referensi Bank</th>
                                    <th>Jumlah Bank</th>
                                    <th>Selisih</th>
                                    <th>Status Rekon</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!$dataLaporan): ?>
                                    <tr>
                                        <td colspan="11" class="empty-state">
                                            Tidak ada data penerimaan kas pada periode ini.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($dataLaporan as $i => $row): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td><strong><?= e($row['no_bukti']) ?></strong></td>
                                            <td><?= e(tanggalIndo($row['tanggal'])) ?></td>
                                            <td><?= e($row['nama_pelanggan']) ?></td>
                                            <td><?= e(rupiah($row['jumlah'])) ?></td>
                                            <td><?= e(rupiah($row['total_alokasi'])) ?></td>
                                            <td><?= e(rupiah($row['sisa_kas'])) ?></td>
                                            <td><?= e($row['referensi_bank'] ?: '-') ?></td>
                                            <td>
                                                <?= $row['jumlah_bank'] !== null
                                                    ? e(rupiah($row['jumlah_bank']))
                                                    : '-' ?>
                                            </td>
                                            <td>
                                                <?= $row['selisih'] !== null
                                                    ? e(rupiah($row['selisih']))
                                                    : '-' ?>
                                            </td>
                                            <td>
                                                <?php if ($row['status_rekon'] === 'Sesuai'): ?>
                                                    <span class="status success">Sesuai</span>
                                                <?php elseif ($row['status_rekon'] === 'Selisih'): ?>
                                                    <span class="status warning">Selisih</span>
                                                <?php elseif ($row['status_rekon'] === 'Dikoreksi'): ?>
                                                    <span class="status neutral">Dikoreksi</span>
                                                <?php else: ?>
                                                    <span class="status neutral">Belum direkonsiliasi</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                    <tr class="total-row">
                                        <td colspan="4">TOTAL</td>
                                        <td><?= e(rupiah($totalPenerimaan)) ?></td>
                                        <td><?= e(rupiah($totalAlokasi)) ?></td>
                                        <td><?= e(rupiah($totalSisaKas)) ?></td>
                                        <td colspan="4"></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>

                <!-- TANDA TANGAN -->
                

<!-- TANDA TANGAN -->
                <div class="signature-grid">
                    <div class="signature">
                        Disusun Oleh,
                        <div class="line">
                            ( <span id="preview_penyusun"><?= e($metadataLaporan['nama_penyusun'] ?? '........................') ?></span> )
                        </div>
                    </div>

                    <div class="signature">
                        Diketahui Oleh,
                        <div class="line">
                            ( <span id="preview_pemeriksa"><?= e($metadataLaporan['nama_pemeriksa'] ?? '........................') ?></span> )
                        </div>
                    </div>

                    <div class="signature">
                        Disetujui Oleh,
                        <div class="line">
                            ( <span id="preview_penyetuju"><?= e($metadataLaporan['nama_penyetuju'] ?? '........................') ?></span> )
                        </div>
                    </div>
                </div>

                <div class="report-actions no-print">
                    <button
                        type="button"
                        class="btn btn-primary"
                        onclick="window.print()"
                    >
                        Cetak / Simpan PDF
                    </button>

                    <a
                        href="laporan.php?<?= e(http_build_query([
                            'jenis' => $jenis,
                            'periode' => $periode,
                            'kode_pelanggan' => $kodePelanggan
                        ])) ?>"
                        class="btn btn-light"
                    >
                        Refresh Laporan
                    </a>
                </div>

            </div>

            <!-- RIWAYAT METADATA LAPORAN -->
            <section class="card history-table">
                <h2>Riwayat Laporan Tersimpan</h2>
                <p class="description">
                    Daftar metadata laporan yang telah disimpan.
                </p>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nomor Laporan</th>
                                <th>Jenis</th>
                                <th>Periode</th>
                                <th>Pelanggan</th>
                                <th>Disusun Oleh</th>
                                <th>Diketahui Oleh</th>
                                <th>Disetujui Oleh</th>
                                <th>Tanggal Cetak</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (!$riwayatLaporan): ?>
                                <tr>
                                    <td colspan="8" class="empty-state">
                                        Belum ada metadata laporan yang disimpan.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($riwayatLaporan as $lap): ?>
                                    <tr>
                                        <td><strong><?= e($lap['nomor_laporan']) ?></strong></td>
                                        <td><?= e($lap['jenis']) ?></td>
                                        <td><?= e($lap['periode']) ?></td>
                                        <td><?= e($lap['nama_pelanggan'] ?? 'Semua Pelanggan') ?></td>
                                        <td><?= e($lap['nama_penyusun']) ?></td>
                                        <td><?= e($lap['nama_pemeriksa']) ?></td>
                                        <td><?= e($lap['nama_penyetuju']) ?></td>
                                        <td><?= e(tanggalIndo($lap['tgl_cetak'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </section>

    </div>

</main>

<?php require __DIR__ . '/popup.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const signatureFields = [
        { selectId: 'disusun_oleh', previewId: 'preview_penyusun' },
        { selectId: 'diketahui_oleh', previewId: 'preview_pemeriksa' },
        { selectId: 'disetujui_oleh', previewId: 'preview_penyetuju' }
    ];

    signatureFields.forEach(function (field) {
        const select = document.getElementById(field.selectId);
        const preview = document.getElementById(field.previewId);

        if (!select || !preview) return;

        function updatePreview() {
            const selectedOption = select.options[select.selectedIndex];
            const name = selectedOption ? selectedOption.getAttribute('data-nama') : '';
            preview.textContent = name || '........................';
        }

        select.addEventListener('change', updatePreview);
        updatePreview();
    });
});
</script>

</body>
</html>