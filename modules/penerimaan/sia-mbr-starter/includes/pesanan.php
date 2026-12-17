<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penerimaan';
require_once __DIR__ . '/../../../../config/guard.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../../../../includes/intercycle.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$pdo = getPDO();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function formatQty($value): string {
    $formatted = number_format((float)$value, 3, ',', '.');
    return rtrim(rtrim($formatted, '0'), ',');
}

function kembaliPesanan() {
    header('Location: pesanan.php');
    exit;
}

function popupPesanan($type, $title, $message, $primary = 'Mengerti') {
    $_SESSION['sia_popup'] = [
        'type' => $type,
        'title' => $title,
        'message' => $message,
        'primary' => $primary
    ];
}

// TOKEN KEAMANAN
if (empty($_SESSION['csrf_pesanan'])) {
    $_SESSION['csrf_pesanan'] = bin2hex(random_bytes(32));
}

// PROSES FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (
            empty($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_pesanan'], $_POST['csrf_token'])
        ) {
            throw new Exception('Sesi formulir tidak valid. Muat ulang halaman.');
        }

        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'buat') {

            $tanggal = trim($_POST['tanggal'] ?? '');
            $kodePelanggan = trim($_POST['kode_pelanggan'] ?? '');
            $dibuatOleh = (int)($_POST['dibuat_oleh'] ?? 0);
            $catatan = trim($_POST['catatan'] ?? '');

            $kodeBarang = $_POST['kode_barang'] ?? [];
            $qtyBarang = $_POST['qty'] ?? [];

            if ($tanggal === '' || $kodePelanggan === '' || $dibuatOleh <= 0) {
                throw new Exception('Tanggal, pelanggan, dan petugas wajib diisi.');
            }

            if (!is_array($kodeBarang) || !is_array($qtyBarang) || count($kodeBarang) === 0) {
                throw new Exception('Tambahkan minimal satu barang ke pesanan.');
            }

            if (strlen($catatan) > 200) {
                throw new Exception('Catatan maksimal 200 karakter.');
            }

            $tanggalObj = DateTime::createFromFormat('!Y-m-d', $tanggal);

            if (!$tanggalObj || $tanggalObj->format('Y-m-d') !== $tanggal) {
                throw new Exception('Tanggal pesanan tidak valid.');
            }

            // CEK PELANGGAN
            $stmtPelanggan = $pdo->prepare("
                SELECT *
                FROM pd_pelanggan
                WHERE kode_pelanggan = ?
            ");
            $stmtPelanggan->execute([$kodePelanggan]);
            $pelanggan = $stmtPelanggan->fetch(PDO::FETCH_ASSOC);

            if (!$pelanggan) {
                throw new Exception('Pelanggan tidak ditemukan.');
            }

            // CEK PETUGAS
            $stmtUser = $pdo->prepare("
                SELECT id_pengguna, nama
                FROM pd_pengguna
                WHERE id_pengguna = ?
                  AND peran IN ('Staff Penjualan', 'Staff Marketing')
            ");
            $stmtUser->execute([$dibuatOleh]);
            $petugas = $stmtUser->fetch(PDO::FETCH_ASSOC);

            if (!$petugas) {
                throw new Exception('Petugas penjualan tidak ditemukan.');
            }

            // GABUNGKAN BARANG YANG SAMA
            $items = [];

            foreach ($kodeBarang as $i => $kode) {
                $kode = trim((string)$kode);
                $qtyInput = $qtyBarang[$i] ?? '';

                if ($kode === '' || $qtyInput === '') {
                    throw new Exception('Data barang dan jumlah pesanan wajib lengkap.');
                }

                if (!is_numeric($qtyInput) || (float)$qtyInput <= 0) {
                    throw new Exception('Jumlah pesanan harus lebih dari nol.');
                }

                $qty = (float)$qtyInput;

                if (isset($items[$kode])) {
                    $items[$kode] += $qty;
                } else {
                    $items[$kode] = $qty;
                }
            }

            if (count($items) === 0) {
                throw new Exception('Minimal satu barang harus dipilih.');
            }

            $pdo->beginTransaction();

            // AMBIL DATA BARANG DAN PERIKSA STOK
            $totalBrutoPerkiraan = 0;
            $stokKurang = false;
            $detailBarang = [];

            $stmtBarang = $pdo->prepare("
                SELECT kode_barang, nama_barang, satuan, harga_standar, stok
                FROM pd_barang
                WHERE kode_barang = ?
                FOR UPDATE
            ");

            foreach ($items as $kode => $qty) {

                $stmtBarang->execute([$kode]);
                $barang = $stmtBarang->fetch(PDO::FETCH_ASSOC);

                if (!$barang) {
                    throw new Exception('Barang dengan kode ' . $kode . ' tidak ditemukan.');
                }

                $subtotal = $qty * (float)$barang['harga_standar'];

                $totalBrutoPerkiraan += $subtotal;

                if ((float)$barang['stok'] < $qty) {
                    $stokKurang = true;
                }

                $detailBarang[] = [
                    'kode_barang' => $barang['kode_barang'],
                    'nama_barang' => $barang['nama_barang'],
                    'qty' => $qty,
                    'harga_satuan' => $barang['harga_standar'],
                    'stok' => $barang['stok']
                ];
            }

            // HITUNG SISA PIUTANG PELANGGAN
            $stmtPiutang = $pdo->prepare("
                SELECT COALESCE(
                    SUM(
                        GREATEST(
                            i.nilai - COALESCE(al.total_alokasi, 0),
                            0
                        )
                    ), 0
                )
                FROM pd_invoice i
                LEFT JOIN (
                    SELECT no_invoice, SUM(jumlah_alokasi) AS total_alokasi
                    FROM pd_alokasi_penerimaan
                    GROUP BY no_invoice
                ) al ON al.no_invoice = i.no_invoice
                WHERE i.kode_pelanggan = ?
                  AND i.status_bayar <> 'Lunas'
            ");

            $stmtPiutang->execute([$kodePelanggan]);
            $piutangBerjalan = (float)$stmtPiutang->fetchColumn();

            $batasKredit = (float)$pelanggan['batas_kredit'];
            $kreditTerpakai = $piutangBerjalan + $totalBrutoPerkiraan;

            // TENTUKAN STATUS PESANAN
            if ($kreditTerpakai > $batasKredit) {
                $statusSO = 'Menunggu';
            } elseif ($stokKurang) {
                $statusSO = 'Pending';
            } else {
                $statusSO = 'Disetujui';
            }

            // NOMOR SALES ORDER OTOMATIS
            $prefix = 'SO-' . date('Ym') . '-';

            $stmtNomor = $pdo->prepare("
                SELECT no_so
                FROM pd_sales_order
                WHERE no_so LIKE ?
                ORDER BY no_so DESC
                LIMIT 1
            ");

            $stmtNomor->execute([$prefix . '%']);
            $nomorTerakhir = $stmtNomor->fetchColumn();

            $urutan = 1;

            if ($nomorTerakhir) {
                $bagianNomor = (int)substr($nomorTerakhir, strlen($prefix));
                $urutan = $bagianNomor + 1;
            }

            $noSO = $prefix . str_pad((string)$urutan, 4, '0', STR_PAD_LEFT);

            // SIMPAN HEADER SALES ORDER
            $stmtHeader = $pdo->prepare("
                INSERT INTO pd_sales_order (
                    no_so,
                    tanggal,
                    kode_pelanggan,
                    catatan,
                    status,
                    total_bruto,
                    total_diskon,
                    dibuat_oleh
                ) VALUES (?, ?, ?, ?, 'Draft', 0, 0, ?)
            ");

            $stmtHeader->execute([
                $noSO,
                $tanggal,
                $kodePelanggan,
                $catatan !== '' ? $catatan : null,
                $dibuatOleh
            ]);

            // SIMPAN DETAIL SALES ORDER
            $stmtDetail = $pdo->prepare("
                INSERT INTO pd_sales_order_detail (
                    no_so,
                    kode_barang,
                    qty,
                    harga_satuan
                ) VALUES (?, ?, ?, ?)
            ");

            foreach ($detailBarang as $item) {
                $stmtDetail->execute([
                    $noSO,
                    $item['kode_barang'],
                    $item['qty'],
                    $item['harga_satuan']
                ]);
            }

            // HITUNG DAN SIMPAN TOTAL BRUTO DARI SUBTOTAL DETAIL DI DATABASE.
            // Sebelumnya header Sales Order selalu disimpan dengan total_bruto = 0,
            // sehingga daftar SO, persetujuan, laporan, dan invoice membaca nilai nol.
            $stmtTotalBruto = $pdo->prepare("
                SELECT COALESCE(SUM(subtotal), 0)
                FROM pd_sales_order_detail
                WHERE no_so = ?
            ");
            $stmtTotalBruto->execute([$noSO]);
            $totalBrutoFinal = (float)$stmtTotalBruto->fetchColumn();

            $stmtUpdateBruto = $pdo->prepare("
                UPDATE pd_sales_order
                SET total_bruto = ?
                WHERE no_so = ?
            ");
            $stmtUpdateBruto->execute([$totalBrutoFinal, $noSO]);

            // UPDATE STATUS AKHIR
            $updateSO = $pdo->prepare("
                UPDATE pd_sales_order
                SET status = ?
                WHERE no_so = ?
            ");

            $updateSO->execute([$statusSO, $noSO]);

            // Sales Order yang disetujui atau tertahan karena stok masuk antrean PPIC.
            if (in_array($statusSO, ['Disetujui', 'Pending'], true)) {
                siaQueueSalesOrderForPpic($pdo, $noSO);
            }

            // JIKA MELEBIHI KREDIT, BUAT PERSETUJUAN
            if ($statusSO === 'Menunggu') {

                $alasan = 'Total pesanan ' . number_format($kreditTerpakai, 0, ',', '.') .
                    ' melebihi batas kredit pelanggan Rp' .
                    number_format($batasKredit, 0, ',', '.');

                $stmtPersetujuan = $pdo->prepare("
                    INSERT INTO pd_persetujuan (
                        jenis,
                        no_so,
                        alasan_pengajuan,
                        status
                    ) VALUES ('Sales Order', ?, ?, 'Menunggu')
                ");

                $stmtPersetujuan->execute([
                    $noSO,
                    $alasan
                ]);
            }

            $pdo->commit();

            if ($statusSO === 'Menunggu') {
                popupPesanan(
                    'info',
                    'Sales Order menunggu persetujuan',
                    $noSO . ' melebihi batas kredit Rp' .
                    number_format($batasKredit, 0, ',', '.') .
                    '. Pengajuan sudah dikirim ke menu Persetujuan.',
                    'Lihat hasil'
                );

            } elseif ($statusSO === 'Pending') {
                popupPesanan(
                    'warning',
                    'Pesanan berstatus Pending',
                    $noSO . ' berhasil dicatat, tetapi ada barang yang stoknya belum mencukupi.',
                    'Mengerti'
                );

            } else {
                popupPesanan(
                    'success',
                    'Sales Order berhasil dibuat',
                    'Nomor Sales Order ' . $noSO .
                    ' berhasil disimpan dan disetujui.',
                    'Lihat hasil'
                );
            }

            kembaliPesanan();
        }

    } catch (PDOException $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        popupPesanan(
            'error',
            'Sales Order gagal disimpan',
            'Terjadi kesalahan database: ' . $ex->getMessage(),
            'Coba Lagi'
        );

        kembaliPesanan();

    } catch (Exception $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        popupPesanan(
            'warning',
            'Data belum lengkap',
            $ex->getMessage(),
            'Lengkapi Data'
        );

        kembaliPesanan();
    }
}

// DATA DROPDOWN PELANGGAN
$pelangganList = $pdo->query("
    SELECT kode_pelanggan, nama_pelanggan, batas_kredit, termin_hari
    FROM pd_pelanggan
    ORDER BY nama_pelanggan
")->fetchAll(PDO::FETCH_ASSOC);

// DATA BARANG
$barangList = $pdo->query("
    SELECT kode_barang, nama_barang, satuan, harga_standar, stok
    FROM pd_barang
    ORDER BY nama_barang
")->fetchAll(PDO::FETCH_ASSOC);

// DATA PENGGUNA
$petugasList = $pdo->query("
    SELECT id_pengguna, nama, peran
    FROM pd_pengguna
    WHERE peran IN ('Staff Penjualan', 'Staff Marketing')
    ORDER BY nama
")->fetchAll(PDO::FETCH_ASSOC);

// DAFTAR SALES ORDER
$daftarSO = $pdo->query("
    SELECT
        so.no_so,
        so.tanggal,
        so.kode_pelanggan,
        p.nama_pelanggan,
        so.total_bruto,
        so.total_diskon,
        so.status,
        pg.nama AS nama_pembuat,
        (
            SELECT COALESCE(SUM(sod.qty), 0)
            FROM pd_sales_order_detail sod
            WHERE sod.no_so = so.no_so
        ) AS total_qty
    FROM pd_sales_order so
    INNER JOIN pd_pelanggan p
        ON p.kode_pelanggan = so.kode_pelanggan
    INNER JOIN pd_pengguna pg
        ON pg.id_pengguna = so.dibuat_oleh
    ORDER BY so.tanggal DESC, so.no_so DESC
")->fetchAll(PDO::FETCH_ASSOC);

// DETAIL SALES ORDER
$detailSO = null;
$detailBarangSO = [];

if (isset($_GET['detail'])) {

    $stmt = $pdo->prepare("
        SELECT
            so.*,
            p.nama_pelanggan,
            p.batas_kredit,
            p.termin_hari,
            pg.nama AS nama_pembuat
        FROM pd_sales_order so
        INNER JOIN pd_pelanggan p
            ON p.kode_pelanggan = so.kode_pelanggan
        INNER JOIN pd_pengguna pg
            ON pg.id_pengguna = so.dibuat_oleh
        WHERE so.no_so = ?
    ");

    $stmt->execute([$_GET['detail']]);
    $detailSO = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($detailSO) {
        $stmtDetail = $pdo->prepare("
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

        $stmtDetail->execute([$detailSO['no_so']]);
        $detailBarangSO = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);
    }
}

// RINGKASAN
$totalSO = count($daftarSO);
$totalMenunggu = 0;
$totalDisetujui = 0;
$totalPending = 0;
$totalDitolak = 0;

foreach ($daftarSO as $item) {
    if ($item['status'] === 'Menunggu') {
        $totalMenunggu++;
    } elseif ($item['status'] === 'Disetujui') {
        $totalDisetujui++;
    } elseif ($item['status'] === 'Pending') {
        $totalPending++;
    } elseif ($item['status'] === 'Ditolak') {
        $totalDitolak++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pesanan Penjualan - SIA MBR</title>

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

.button-red {
    background: #d64f54;
}

.button-gray {
    background: #64748b;
}

.summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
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
    margin: 10px 0 0;
    color: #0d8983;
    font-size: 27px;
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

input, select, textarea {
    width: 100%;
    padding: 11px;
    background: white;
    border: 1px solid #c9ded9;
    border-radius: 7px;
    font-size: 13px;
    font-family: Arial, sans-serif;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #0d8983;
    box-shadow: 0 0 0 2px rgba(13,137,131,.08);
}

textarea {
    min-height: 70px;
    resize: vertical;
}

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 750px;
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
}

.status-Draft {
    color: #475569;
    background: #e9eef0;
}

.status-Menunggu {
    color: #946500;
    background: #fff3cd;
}

.status-Disetujui {
    color: #166534;
    background: #d9f2e4;
}

.status-Pending {
    color: #8a5c11;
    background: #fff1ce;
}

.status-Ditolak {
    color: #991b1b;
    background: #fee2e2;
}

.status-Selesai {
    color: #075b59;
    background: #dcefea;
}

.info {
    background: #e8f4f1;
    color: #075b59;
    border: 1px solid #cce5df;
    padding: 13px 15px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 12px;
    line-height: 1.6;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #81908d;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}

.detail-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 12px;
    margin-bottom: 15px;
}

.detail-box {
    background: #f1f8f6;
    border: 1px solid #dcebe8;
    border-radius: 8px;
    padding: 13px;
}

.detail-box small {
    display: block;
    color: #758782;
    margin-bottom: 6px;
}

.detail-box strong {
    color: #075b59;
    font-size: 14px;
}

.item-row {
    display: grid;
    grid-template-columns: minmax(180px, 2fr) minmax(100px, 1fr) 90px;
    gap: 10px;
    align-items: end;
    margin-bottom: 12px;
}

.item-row .remove-item {
    background: #d64f54;
    color: white;
    border: none;
    border-radius: 7px;
    padding: 11px;
    cursor: pointer;
}

.total-box {
    text-align: right;
    padding: 14px;
    margin-top: 15px;
    background: #e8f4f1;
    border-radius: 8px;
    color: #075b59;
    font-weight: bold;
}

@media(max-width:700px) {
    body {
        padding: 12px;
    }

    .panel {
        padding: 15px;
    }

    .item-row {
        grid-template-columns: 1fr 1fr;
    }

    .item-row .product-field {
        grid-column: 1 / -1;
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

        <a href="../../../../logout.php" class="button button-light">
            Portal Utama
        </a>

    </div>

    <h1>Pesanan Penjualan</h1>

    <p class="subtitle">
        Pencatatan pesanan pelanggan, detail barang, dan status Sales Order.
    </p>

    <!-- RINGKASAN -->
    <div class="summary">

        <div class="summary-card">
            <small>Total Sales Order</small>
            <h2><?= number_format($totalSO) ?></h2>
        </div>

        <div class="summary-card">
            <small>Menunggu Persetujuan</small>
            <h2><?= number_format($totalMenunggu) ?></h2>
        </div>

        <div class="summary-card">
            <small>Disetujui</small>
            <h2><?= number_format($totalDisetujui) ?></h2>
        </div>

        <div class="summary-card">
            <small>Pending Stok</small>
            <h2><?= number_format($totalPending) ?></h2>
        </div>

    </div>

    <!-- FORM PESANAN BARU -->
    <section class="panel">

        <h2>Buat Pesanan Penjualan Baru</h2>

        <div class="info">
            Harga barang otomatis menggunakan harga standar dari master Data Barang.
            Jika pesanan melebihi batas kredit pelanggan, sistem akan mengirimkannya
            ke menu Persetujuan. Jika stok tidak cukup, status pesanan menjadi Pending.
        </div>

        <?php if (count($pelangganList) > 0 && count($barangList) > 0 && count($petugasList) > 0): ?>

            <form
                method="POST"
                data-popup-confirm
                data-popup-type="info"
                data-popup-title="Simpan Sales Order?"
                data-popup-message="Pastikan pelanggan dan seluruh detail barang sudah benar sebelum menyimpan pesanan."
                data-popup-primary="Simpan"
                data-popup-secondary="Periksa Lagi"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_pesanan']) ?>"
                >

                <input type="hidden" name="aksi" value="buat">

                <div class="form-grid">

                    <div>
                        <label>Tanggal Pesanan</label>

                        <input
                            type="date"
                            name="tanggal"
                            value="<?= date('Y-m-d') ?>"
                            required
                        >
                    </div>

                    <div>
                        <label>Pelanggan</label>

                        <select name="kode_pelanggan" required>
                            <option value="">-- Pilih Pelanggan --</option>

                            <?php foreach ($pelangganList as $p): ?>
                                <option
                                    value="<?= e($p['kode_pelanggan']) ?>"
                                >
                                    <?= e($p['kode_pelanggan']) ?>
                                    - <?= e($p['nama_pelanggan']) ?>
                                    (Limit Rp<?= number_format((float)$p['batas_kredit'],0,',','.') ?>)
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div>
                        <label>Dibuat Oleh</label>

                        <select name="dibuat_oleh" required>
                            <option value="">-- Pilih Petugas --</option>

                            <?php foreach ($petugasList as $user): ?>
                                <option value="<?= (int)$user['id_pengguna'] ?>">
                                    <?= e($user['nama']) ?>
                                    - <?= e($user['peran']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

                <br>

                <h3 style="color:#075b59;font-size:15px;">
                    Detail Barang Pesanan
                </h3>

                <div id="itemContainer">

                    <div class="item-row">

                        <div class="product-field">
                            <label>Barang</label>

                            <select name="kode_barang[]" class="product-select" required>
                                <option value="">-- Pilih Barang --</option>

                                <?php foreach ($barangList as $b): ?>
                                    <option
                                        value="<?= e($b['kode_barang']) ?>"
                                        data-price="<?= e($b['harga_standar']) ?>"
                                        data-stock="<?= e($b['stok']) ?>"
                                        data-unit="<?= e($b['satuan']) ?>"
                                    >
                                        <?= e($b['kode_barang']) ?>
                                        - <?= e($b['nama_barang']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div>
                            <label>Jumlah</label>

                            <input
                                type="number"
                                name="qty[]"
                                class="qty-input"
                                min="0.001"
                                step="0.001"
                                placeholder="Jumlah"
                                required
                            >
                        </div>

                        <button
                            type="button"
                            class="remove-item"
                            onclick="hapusBaris(this)"
                            disabled
                        >
                            Hapus
                        </button>

                    </div>

                </div>

                <button
                    type="button"
                    class="button button-light"
                    onclick="tambahBaris()"
                >
                    + Tambah Barang
                </button>

                <div class="total-box">
                    Perkiraan Total Pesanan:
                    <span id="totalPreview">Rp 0</span>
                </div>

                <br>

                <label>Catatan Pesanan</label>

                <textarea
                    name="catatan"
                    maxlength="200"
                    placeholder="Catatan tambahan pesanan (opsional)"
                ></textarea>

                <br><br>

                <button type="submit" class="button button-green">
                    Simpan Pesanan
                </button>

            </form>

        <?php else: ?>

            <div class="empty">
                Pastikan sudah tersedia data pelanggan, barang, dan petugas penjualan.
            </div>

        <?php endif; ?>

    </section>

    <!-- DETAIL PESANAN -->
    <?php if ($detailSO): ?>

        <section class="panel">

            <h2>Detail Sales Order</h2>

            <div class="detail-summary">

                <div class="detail-box">
                    <small>Nomor SO</small>
                    <strong><?= e($detailSO['no_so']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Pelanggan</small>
                    <strong><?= e($detailSO['nama_pelanggan']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Tanggal</small>
                    <strong><?= e($detailSO['tanggal']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Status</small>
                    <strong><?= e($detailSO['status']) ?></strong>
                </div>

            </div>

            <p>
                <strong>Petugas:</strong>
                <?= e($detailSO['nama_pembuat']) ?>
            </p>

            <p>
                <strong>Catatan:</strong>
                <?= e($detailSO['catatan'] ?? '-') ?>
            </p>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Qty</th>
                            <th>Harga Satuan</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($detailBarangSO as $i => $item): ?>

                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($item['kode_barang']) ?></td>
                                <td><?= e($item['nama_barang']) ?></td>
                                <td><?= number_format((float)$item['qty'],3,',','.') ?> <?= e($item['satuan']) ?></td>
                                <td>Rp <?= number_format((float)$item['harga_satuan'],2,',','.') ?></td>
                                <td>Rp <?= number_format((float)$item['subtotal'],2,',','.') ?></td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <div class="total-box">
                Total Bruto:
                Rp <?= number_format((float)$detailSO['total_bruto'],2,',','.') ?>
            </div>

            <br>

            <a href="pesanan.php" class="button button-light">
                Tutup Detail
            </a>

        </section>

    <?php endif; ?>

    <!-- DAFTAR SALES ORDER -->
    <section class="panel">

        <h2>Daftar Pesanan Penjualan</h2>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nomor SO</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Total Qty</th>
                        <th>Total Bruto</th>
                        <th>Status</th>
                        <th>Dibuat Oleh</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($daftarSO) > 0): ?>

                        <?php foreach ($daftarSO as $i => $item): ?>

                            <tr>

                                <td><?= $i + 1 ?></td>

                                <td>
                                    <strong><?= e($item['no_so']) ?></strong>
                                </td>

                                <td><?= e($item['tanggal']) ?></td>

                                <td><?= e($item['nama_pelanggan']) ?></td>

                                <td><?= formatQty($item['total_qty']) ?></td>

                                <td>
                                    Rp <?= number_format((float)$item['total_bruto'],2,',','.') ?>
                                </td>

                                <td>
                                    <span class="status status-<?= e($item['status']) ?>">
                                        <?= e($item['status']) ?>
                                    </span>
                                </td>

                                <td><?= e($item['nama_pembuat']) ?></td>

                                <td>
                                    <a
                                        href="pesanan.php?detail=<?= urlencode($item['no_so']) ?>"
                                        class="button"
                                    >
                                        Detail
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="empty">
                                Belum ada pesanan penjualan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<script>
// TAMBAH BARIS BARANG
function tambahBaris() {

    const container = document.getElementById('itemContainer');

    const firstRow = container.querySelector('.item-row');

    const newRow = firstRow.cloneNode(true);

    newRow.querySelector('.product-select').selectedIndex = 0;
    newRow.querySelector('.qty-input').value = '';
    newRow.querySelector('.remove-item').disabled = false;

    container.appendChild(newRow);

    hitungTotal();
}

// HAPUS BARIS BARANG
function hapusBaris(button) {

    const container = document.getElementById('itemContainer');
    const rows = container.querySelectorAll('.item-row');

    if (rows.length <= 1) {
        return;
    }

    button.closest('.item-row').remove();

    hitungTotal();
}

// HITUNG PERKIRAAN TOTAL
function hitungTotal() {

    let total = 0;

    document.querySelectorAll('.item-row').forEach(function(row) {

        const select = row.querySelector('.product-select');
        const qty = parseFloat(row.querySelector('.qty-input').value) || 0;

        const option = select.options[select.selectedIndex];

        if (option && option.dataset.price) {

            const harga = parseFloat(option.dataset.price) || 0;

            total += qty * harga;
        }

    });

    document.getElementById('totalPreview').textContent =
        'Rp ' + total.toLocaleString('id-ID', {
            maximumFractionDigits: 2
        });
}

// EVENT PERUBAHAN INPUT
document.addEventListener('input', function(event) {

    if (
        event.target.classList.contains('qty-input') ||
        event.target.classList.contains('product-select')
    ) {
        hitungTotal();
    }

});

document.addEventListener('change', function(event) {

    if (
        event.target.classList.contains('product-select') ||
        event.target.classList.contains('qty-input')
    ) {
        hitungTotal();
    }

});
</script>

<!-- INCLUDE POPUP BERSAMA -->
<?php require __DIR__ . '/popup.php'; ?>

</body>
</html>