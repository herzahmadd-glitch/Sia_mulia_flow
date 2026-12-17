<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penerimaan';
require_once __DIR__ . '/../../../../config/guard.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../../../../config/integrasi_siklus.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$pdo = getPDO();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function kembaliInvoice() {
    header('Location: invoice.php');
    exit;
}

function popupInvoice($type, $title, $message, $primary = 'Mengerti') {
    $_SESSION['sia_popup'] = [
        'type' => $type,
        'title' => $title,
        'message' => $message,
        'primary' => $primary
    ];
}

function rupiahInvoice($nilai) {
    return 'Rp ' . number_format((float)$nilai, 2, ',', '.');
}

if (empty($_SESSION['csrf_invoice'])) {
    $_SESSION['csrf_invoice'] = bin2hex(random_bytes(32));
}

// ==================================================
// PROSES PENERBITAN INVOICE
// ==================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (
            empty($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_invoice'], $_POST['csrf_token'])
        ) {
            throw new Exception('Sesi tidak valid. Silakan muat ulang halaman.');
        }

        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'terbitkan') {

            $noSJ = trim($_POST['no_sj'] ?? '');
            $tanggalInvoice = trim($_POST['tanggal'] ?? '');

            if ($noSJ === '' || $tanggalInvoice === '') {
                throw new Exception('Pilih Surat Jalan dan tanggal pd_invoice.');
            }

            $tanggalObj = DateTime::createFromFormat(
                '!Y-m-d',
                $tanggalInvoice
            );

            if (
                !$tanggalObj ||
                $tanggalObj->format('Y-m-d') !== $tanggalInvoice
            ) {
                throw new Exception('Tanggal invoice tidak valid.');
            }

            if ($tanggalInvoice > date('Y-m-d')) {
                throw new Exception('Tanggal invoice tidak boleh melebihi tanggal hari ini.');
            }

            $pdo->beginTransaction();

            // KUNCI SURAT JALAN
            $stmtSJ = $pdo->prepare("
                SELECT no_sj, no_so, status
                FROM pd_surat_jalan
                WHERE no_sj = ?
                FOR UPDATE
            ");

            $stmtSJ->execute([$noSJ]);
            $suratJalan = $stmtSJ->fetch(PDO::FETCH_ASSOC);

            if (!$suratJalan) {
                throw new Exception('Surat Jalan tidak ditemukan.');
            }

            if ($suratJalan['status'] !== 'Diterima') {
                throw new Exception(
                    'Invoice hanya dapat diterbitkan setelah Surat Jalan berstatus Diterima.'
                );
            }

            // CEK APAKAH SUDAH ADA INVOICE
            $cekInvoice = $pdo->prepare("
                SELECT no_invoice
                FROM pd_invoice
                WHERE no_sj = ?
                LIMIT 1
            ");

            $cekInvoice->execute([$noSJ]);

            if ($cekInvoice->fetchColumn()) {
                throw new Exception(
                    'Surat Jalan ini sudah memiliki pd_invoice.'
                );
            }

            // AMBIL DATA SALES ORDER DAN PELANGGAN
            $stmtSO = $pdo->prepare("
                SELECT
                    so.no_so,
                    so.kode_pelanggan,
                    so.total_bruto,
                    so.total_diskon,
                    p.nama_pelanggan,
                    p.termin_hari
                FROM pd_sales_order so
                INNER JOIN pd_pelanggan p
                    ON p.kode_pelanggan = so.kode_pelanggan
                WHERE so.no_so = ?
            ");

            $stmtSO->execute([$suratJalan['no_so']]);
            $salesOrder = $stmtSO->fetch(PDO::FETCH_ASSOC);

            if (!$salesOrder) {
                throw new Exception('Data Sales Order atau pelanggan tidak ditemukan.');
            }

            // HITUNG NILAI INVOICE
            $totalBruto = (float)$salesOrder['total_bruto'];
            $diskon = (float)$salesOrder['total_diskon'];
            $nilaiInvoice = $totalBruto - $diskon;

            if ($nilaiInvoice <= 0) {
                throw new Exception('Nilai invoice harus lebih dari nol.');
            }

            // HITUNG TANGGAL JATUH TEMPO
            $terminHari = (int)$salesOrder['termin_hari'];

            $tanggalJatuhTempo = $tanggalObj
                ->modify('+' . $terminHari . ' days')
                ->format('Y-m-d');

            // NOMOR INVOICE UNIK
            $noInvoice = 'INV-' . date('ymdHis') . random_int(100, 999);

            // SIMPAN INVOICE
            $stmtSimpan = $pdo->prepare("
                INSERT INTO pd_invoice (
                    no_invoice,
                    no_sj,
                    no_so,
                    kode_pelanggan,
                    tanggal,
                    nilai,
                    diskon,
                    jatuh_tempo,
                    status_bayar
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Belum dibayar')
            ");

            $stmtSimpan->execute([
                $noInvoice,
                $noSJ,
                $salesOrder['no_so'],
                $salesOrder['kode_pelanggan'],
                $tanggalInvoice,
                $nilaiInvoice,
                $diskon,
                $tanggalJatuhTempo
            ]);

            // Sinkronisasi otomatis ke Jurnal & Laporan dalam transaksi yang sama.
            // Nilai invoice = bruto - diskon; PPN pada modul pendapatan saat ini 0.
            siaKirimPeristiwa(
                $pdo,
                'PD-INVOICE',
                $noInvoice,
                $tanggalInvoice,
                [
                    ['k' => 'total', 'n' => $nilaiInvoice],
                    ['k' => 'diskon', 'n' => $diskon],
                    ['k' => 'subtotal', 'n' => $totalBruto],
                    ['k' => 'ppn', 'n' => 0]
                ],
                null,
                null,
                'Invoice penjualan ' . $noInvoice
            );

            $pdo->commit();

            popupInvoice(
                'success',
                'Invoice berhasil diterbitkan',
                'Nomor invoice ' . $noInvoice .
                ' untuk pelanggan ' . $salesOrder['nama_pelanggan'] .
                ' berhasil diterbitkan. Total tagihan ' .
                rupiahInvoice($nilaiInvoice) .
                '. Jatuh tempo ' .
                date('d/m/Y', strtotime($tanggalJatuhTempo)) . '.',
                'Lihat Invoice'
            );

            kembaliInvoice();
        }

        throw new Exception('Aksi invoice tidak dikenali.');

    } catch (PDOException $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        popupInvoice(
            'error',
            'Invoice gagal diterbitkan',
            'Kesalahan database: ' . $ex->getMessage(),
            'Coba Lagi'
        );

        kembaliInvoice();

    } catch (Exception $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        popupInvoice(
            'warning',
            'Invoice belum dapat diterbitkan',
            $ex->getMessage(),
            'Periksa Kembali'
        );

        kembaliInvoice();
    }
}

// ==================================================
// DAFTAR SURAT JALAN SIAP DIBUATKAN INVOICE
// ==================================================

$daftarSJ = $pdo->query("
    SELECT
        sj.no_sj,
        sj.no_so,
        sj.tgl_diterima,
        so.tanggal AS tanggal_so,
        so.total_bruto,
        so.total_diskon,
        p.kode_pelanggan,
        p.nama_pelanggan,
        p.termin_hari,
        (
            so.total_bruto - so.total_diskon
        ) AS nilai_invoice

    FROM pd_surat_jalan sj

    INNER JOIN pd_sales_order so
        ON so.no_so = sj.no_so

    INNER JOIN pd_pelanggan p
        ON p.kode_pelanggan = so.kode_pelanggan

    WHERE sj.status = 'Diterima'

      AND NOT EXISTS (
          SELECT 1
          FROM pd_invoice i
          WHERE i.no_sj = sj.no_sj
      )

    ORDER BY sj.tgl_diterima DESC, sj.no_sj DESC
")->fetchAll(PDO::FETCH_ASSOC);

// ==================================================
// DAFTAR INVOICE DAN SISA TAGIHAN
// ==================================================

$daftarInvoice = $pdo->query("
    SELECT
        i.no_invoice,
        i.no_sj,
        i.no_so,
        i.kode_pelanggan,
        i.tanggal,
        i.nilai,
        i.diskon,
        i.jatuh_tempo,
        i.status_bayar,
        p.nama_pelanggan,

        COALESCE(al.total_alokasi, 0) AS total_dibayar,

        GREATEST(
            i.nilai - COALESCE(al.total_alokasi, 0),
            0
        ) AS sisa_tagihan

    FROM pd_invoice i

    INNER JOIN pd_pelanggan p
        ON p.kode_pelanggan = i.kode_pelanggan

    LEFT JOIN (
        SELECT
            no_invoice,
            SUM(jumlah_alokasi) AS total_alokasi
        FROM pd_alokasi_penerimaan
        GROUP BY no_invoice
    ) al
        ON al.no_invoice = i.no_invoice

    ORDER BY i.tanggal DESC, i.no_invoice DESC
")->fetchAll(PDO::FETCH_ASSOC);

// ==================================================
// DETAIL INVOICE
// ==================================================

$detailInvoice = null;
$detailBarang = [];

if (isset($_GET['detail'])) {

    $stmtDetail = $pdo->prepare("
        SELECT
            i.*,
            p.nama_pelanggan,
            p.termin_hari,
            sj.tgl_kirim,
            sj.tgl_diterima,
            so.total_bruto,
            so.total_diskon

        FROM pd_invoice i

        INNER JOIN pd_pelanggan p
            ON p.kode_pelanggan = i.kode_pelanggan

        INNER JOIN pd_surat_jalan sj
            ON sj.no_sj = i.no_sj

        INNER JOIN pd_sales_order so
            ON so.no_so = i.no_so

        WHERE i.no_invoice = ?
    ");

    $stmtDetail->execute([$_GET['detail']]);
    $detailInvoice = $stmtDetail->fetch(PDO::FETCH_ASSOC);

    if ($detailInvoice) {

        $stmtBarang = $pdo->prepare("
            SELECT
                sod.kode_barang,
                b.nama_barang,
                b.satuan,
                sod.qty,
                sod.harga_satuan,
                sod.subtotal

            FROM pd_sales_order_detail sod

            INNER JOIN pd_barang b
                ON b.kode_barang = sod.kode_barang

            WHERE sod.no_so = ?

            ORDER BY sod.id_detail
        ");

        $stmtBarang->execute([$detailInvoice['no_so']]);
        $detailBarang = $stmtBarang->fetchAll(PDO::FETCH_ASSOC);
    }
}

// ==================================================
// RINGKASAN
// ==================================================

$totalInvoice = count($daftarInvoice);
$totalNilai = 0;
$totalDibayar = 0;
$totalSisa = 0;
$totalBelumBayar = 0;
$totalSebagian = 0;
$totalLunas = 0;

foreach ($daftarInvoice as $item) {

    $totalNilai += (float)$item['nilai'];
    $totalDibayar += (float)$item['total_dibayar'];
    $totalSisa += (float)$item['sisa_tagihan'];

    if ($item['status_bayar'] === 'Belum dibayar') {
        $totalBelumBayar++;
    } elseif ($item['status_bayar'] === 'Sebagian dibayar') {
        $totalSebagian++;
    } elseif ($item['status_bayar'] === 'Lunas') {
        $totalLunas++;
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Invoice dan Penagihan - SIA MBR</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f1f6f5;
    color: #29413e;
}

.container {
    max-width: 1250px;
    margin: auto;
}

.top-navigation {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    margin-bottom: 22px;
}

h1 {
    color: #075b59;
    margin-top: 0;
}

.subtitle {
    color: #718580;
    margin-bottom: 25px;
}

.button {
    display: inline-block;
    padding: 10px 15px;
    background: #0d8983;
    color: white;
    border: 0;
    border-radius: 7px;
    cursor: pointer;
    font-size: 12px;
    font-weight: bold;
    text-decoration: none;
    font-family: Arial, sans-serif;
}

.button:hover {
    filter: brightness(.94);
}

.button-dark {
    background: #075b59;
}

.button-light {
    background: white;
    color: #075b59;
    border: 1px solid #9fc5be;
}

.button-green {
    background: #0d8983;
}

.button-gray {
    background: #64748b;
}

.summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
    margin-bottom: 25px;
}

.summary-card {
    background: white;
    padding: 20px;
    border: 1px solid #dcebe8;
    border-radius: 10px;
    box-shadow: 0 2px 9px rgba(7,91,89,.04);
}

.summary-card small {
    color: #718580;
}

.summary-card h2 {
    color: #0d8983;
    font-size: 23px;
    margin: 10px 0 0;
}

.panel {
    background: white;
    padding: 22px;
    border: 1px solid #dcebe8;
    border-radius: 10px;
    margin-bottom: 24px;
    box-shadow: 0 2px 9px rgba(7,91,89,.04);
}

.panel h2 {
    margin-top: 0;
    color: #075b59;
    font-size: 18px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 15px;
}

label {
    display: block;
    margin-bottom: 7px;
    color: #35564f;
    font-size: 13px;
    font-weight: bold;
}

input, select {
    width: 100%;
    padding: 11px;
    border: 1px solid #c9ded9;
    border-radius: 7px;
    background: white;
    font-size: 13px;
    font-family: Arial, sans-serif;
}

input:focus, select:focus {
    outline: none;
    border-color: #0d8983;
    box-shadow: 0 0 0 2px rgba(13,137,131,.08);
}

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 850px;
    border-collapse: collapse;
    margin-top: 13px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #e3eeeb;
    text-align: left;
    font-size: 12px;
    vertical-align: middle;
}

th {
    background: #e8f4f1;
    color: #075b59;
    white-space: nowrap;
}

tr:hover td {
    background: #f8fbfa;
}

.status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    white-space: nowrap;
}

.status-Belum-dibayar {
    background: #fff3cd;
    color: #946500;
}

.status-Sebagian-dibayar {
    background: #dcefea;
    color: #075b59;
}

.status-Lunas {
    background: #d9f2e4;
    color: #166534;
}

.info {
    background: #e8f4f1;
    color: #075b59;
    border: 1px solid #cce5df;
    padding: 13px 15px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 12px;
    line-height: 1.7;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #81908d;
}

.detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}

.detail-box {
    padding: 13px;
    background: #f1f8f6;
    border: 1px solid #dcebe8;
    border-radius: 8px;
}

.detail-box small {
    display: block;
    color: #738580;
    font-size: 11px;
    margin-bottom: 7px;
}

.detail-box strong {
    color: #075b59;
    font-size: 13px;
}

.total-box {
    background: #e8f4f1;
    color: #075b59;
    padding: 14px;
    border-radius: 8px;
    margin-top: 15px;
    text-align: right;
    line-height: 1.8;
    font-size: 13px;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}

@media(max-width:700px) {

    body {
        padding: 12px;
    }

    .panel {
        padding: 15px;
    }

}

</style>

</head>

<body>

<div class="container">

    <!-- NAVIGASI -->
    <div class="top-navigation">

        <a href="../index.php" class="button button-dark">
            ← Menu Utama
        </a>

        <a href="pengiriman.php" class="button button-light">
            Pengiriman Barang
        </a>

        <a href="penerimaan.php" class="button button-light">
            Penerimaan Kas
        </a>

    </div>

    <h1>Invoice / Penagihan</h1>

    <p class="subtitle">
        Penerbitan invoice, pencatatan tagihan pelanggan, dan pemantauan status pembayaran.
    </p>

    <!-- RINGKASAN -->
    <div class="summary">

        <div class="summary-card">
            <small>Total Invoice</small>
            <h2><?= number_format($totalInvoice) ?></h2>
        </div>

        <div class="summary-card">
            <small>Total Nilai Invoice</small>
            <h2><?= rupiahInvoice($totalNilai) ?></h2>
        </div>

        <div class="summary-card">
            <small>Total Sudah Dibayar</small>
            <h2><?= rupiahInvoice($totalDibayar) ?></h2>
        </div>

        <div class="summary-card">
            <small>Sisa Tagihan</small>
            <h2><?= rupiahInvoice($totalSisa) ?></h2>
        </div>

    </div>

    <!-- STATUS PEMBAYARAN -->
    <section class="panel">

        <h2>Ringkasan Status Pembayaran</h2>

        <div class="summary">

            <div class="summary-card">
                <small>Belum Dibayar</small>
                <h2><?= number_format($totalBelumBayar) ?></h2>
            </div>

            <div class="summary-card">
                <small>Sebagian Dibayar</small>
                <h2><?= number_format($totalSebagian) ?></h2>
            </div>

            <div class="summary-card">
                <small>Lunas</small>
                <h2><?= number_format($totalLunas) ?></h2>
            </div>

        </div>

    </section>

    <!-- FORM PENERBITAN INVOICE -->
    <section class="panel">

        <h2>Terbitkan Invoice Baru</h2>

        <div class="info">
            Invoice hanya dapat diterbitkan dari Surat Jalan yang berstatus
            Diterima. Nilai tagihan dihitung otomatis dari total bruto Sales Order
            dikurangi diskon. Jatuh tempo mengikuti termin pembayaran pd_pelanggan.
        </div>

        <?php if (count($daftarSJ) > 0): ?>

            <form
                method="POST"
                data-popup-confirm
                data-popup-title="Terbitkan Invoice?"
                data-popup-message="Pastikan Surat Jalan sudah diterima pd_pelanggan. Invoice akan dibuat sebagai tagihan resmi."
                data-popup-primary="Terbitkan"
                data-popup-secondary="Batal"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_invoice']) ?>"
                >

                <input type="hidden" name="aksi" value="terbitkan">

                <div class="form-grid">

                    <div>
                        <label>Surat Jalan</label>

                        <select name="no_sj" required>
                            <option value="">-- Pilih Surat Jalan --</option>

                            <?php foreach ($daftarSJ as $sj): ?>

                                <option value="<?= e($sj['no_sj']) ?>">

                                    <?= e($sj['no_sj']) ?>
                                    -
                                    <?= e($sj['nama_pelanggan']) ?>
                                    -
                                    <?= rupiahInvoice($sj['nilai_invoice']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div>
                        <label>Tanggal Invoice</label>

                        <input
                            type="date"
                            name="tanggal"
                            value="<?= date('Y-m-d') ?>"
                            max="<?= date('Y-m-d') ?>"
                            required
                        >
                    </div>

                </div>

                <br>

                <button type="submit" class="button button-green">
                    + Terbitkan Invoice
                </button>

            </form>

        <?php else: ?>

            <div class="empty">
                Belum ada Surat Jalan berstatus Diterima yang belum memiliki pd_invoice.
                Selesaikan pengiriman terlebih dahulu.
            </div>

        <?php endif; ?>

    </section>

    <!-- DETAIL INVOICE -->
    <?php if ($detailInvoice): ?>

        <section class="panel">

            <h2>Detail Invoice</h2>

            <div class="detail-grid">

                <div class="detail-box">
                    <small>Nomor Invoice</small>
                    <strong><?= e($detailInvoice['no_invoice']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Pelanggan</small>
                    <strong><?= e($detailInvoice['nama_pelanggan']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Nomor Sales Order</small>
                    <strong><?= e($detailInvoice['no_so']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Nomor Surat Jalan</small>
                    <strong><?= e($detailInvoice['no_sj']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Tanggal Invoice</small>
                    <strong><?= e($detailInvoice['tanggal']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Jatuh Tempo</small>
                    <strong><?= e($detailInvoice['jatuh_tempo']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Status Pembayaran</small>
                    <strong><?= e($detailInvoice['status_bayar']) ?></strong>
                </div>

            </div>

            <h3 style="color:#075b59;font-size:15px;">
                Detail Barang yang Ditagihkan
            </h3>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Qty</th>
                            <th>Satuan</th>
                            <th>Harga Satuan</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($detailBarang as $i => $barang): ?>

                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($barang['kode_barang']) ?></td>
                                <td><?= e($barang['nama_barang']) ?></td>
                                <td><?= number_format((float)$barang['qty'],3,',','.') ?></td>
                                <td><?= e($barang['satuan']) ?></td>
                                <td><?= rupiahInvoice($barang['harga_satuan']) ?></td>
                                <td><?= rupiahInvoice($barang['subtotal']) ?></td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <div class="total-box">

                Total Bruto:
                <?= rupiahInvoice($detailInvoice['total_bruto']) ?>
                <br>

                Diskon:
                <?= rupiahInvoice($detailInvoice['diskon']) ?>
                <br>

                <strong>
                    Nilai Invoice:
                    <?= rupiahInvoice($detailInvoice['nilai']) ?>
                </strong>

            </div>

            <br>

            <button
                type="button"
                class="button"
                onclick="window.print()"
            >
                Cetak Invoice
            </button>

            <a href="invoice.php" class="button button-light">
                Tutup Detail
            </a>

        </section>

    <?php endif; ?>

    <!-- DAFTAR INVOICE -->
    <section class="panel">

        <h2>Daftar Invoice dan Tagihan Pelanggan</h2>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nomor Invoice</th>
                        <th>Surat Jalan</th>
                        <th>Sales Order</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Jatuh Tempo</th>
                        <th>Nilai Invoice</th>
                        <th>Dibayar</th>
                        <th>Sisa Tagihan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($daftarInvoice) > 0): ?>

                        <?php foreach ($daftarInvoice as $i => $item): ?>

                            <?php
                            $statusClass = str_replace(
                                ' ',
                                '-',
                                $item['status_bayar']
                            );
                            ?>

                            <tr>

                                <td><?= $i + 1 ?></td>

                                <td>
                                    <strong><?= e($item['no_invoice']) ?></strong>
                                </td>

                                <td><?= e($item['no_sj']) ?></td>

                                <td><?= e($item['no_so']) ?></td>

                                <td><?= e($item['nama_pelanggan']) ?></td>

                                <td><?= e($item['tanggal']) ?></td>

                                <td><?= e($item['jatuh_tempo']) ?></td>

                                <td><?= rupiahInvoice($item['nilai']) ?></td>

                                <td><?= rupiahInvoice($item['total_dibayar']) ?></td>

                                <td><?= rupiahInvoice($item['sisa_tagihan']) ?></td>

                                <td>
                                    <span class="status status-<?= e($statusClass) ?>">
                                        <?= e($item['status_bayar']) ?>
                                    </span>
                                </td>

                                <td>
                                    <a
                                        href="invoice.php?detail=<?= urlencode($item['no_invoice']) ?>"
                                        class="button"
                                    >
                                        Detail
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="12" class="empty">
                                Belum ada invoice yang diterbitkan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<!-- POPUP BERSAMA -->
<?php require __DIR__ . '/popup.php'; ?>

</body>
</html>