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

function kembaliPersetujuan() {
    header('Location: persetujuan.php');
    exit;
}

if (empty($_SESSION['csrf_persetujuan'])) {
    $_SESSION['csrf_persetujuan'] = bin2hex(random_bytes(32));
}

// PROSES KEPUTUSAN PERSETUJUAN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (
            empty($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_persetujuan'], $_POST['csrf_token'])
        ) {
            throw new Exception('Sesi tidak valid. Silakan muat ulang halaman.');
        }

        // Otorisasi keputusan harus berasal dari akun pusat yang sedang login,
        // bukan hanya dari ID manajer yang dikirim melalui form.
        $sessionRole = trim((string)($_SESSION['sia_user']['role'] ?? ''));
        if (stripos($sessionRole, 'Manajer') === false) {
            throw new Exception('Hanya akun manajer yang berwenang memberikan keputusan.');
        }

        $aksi = $_POST['aksi'] ?? '';
        $idPersetujuan = (int)($_POST['id_persetujuan'] ?? 0);
        $keputusan = $_POST['keputusan'] ?? '';
        $idPenyetuju = (int)($_POST['diputuskan_oleh'] ?? 0);
        $alasanTolak = trim($_POST['alasan_tolak'] ?? '');

        if ($aksi !== 'putusan' || $idPersetujuan <= 0) {
            throw new Exception('Data persetujuan tidak valid.');
        }

        if (!in_array($keputusan, ['Disetujui', 'Ditolak'], true)) {
            throw new Exception('Pilih keputusan Setujui atau Tolak.');
        }

        if ($idPenyetuju <= 0) {
            throw new Exception('Pilih nama manajer yang memberikan keputusan.');
        }

        if ($keputusan === 'Ditolak' && $alasanTolak === '') {
            throw new Exception('Alasan penolakan wajib diisi.');
        }

        if (strlen($alasanTolak) > 200) {
            throw new Exception('Alasan penolakan maksimal 200 karakter.');
        }

        // Periksa akun penyetuju
        $cekUser = $pdo->prepare("
            SELECT id_pengguna, nama, peran
            FROM pd_pengguna
            WHERE id_pengguna = ?
        ");
        $cekUser->execute([$idPenyetuju]);
        $penyetuju = $cekUser->fetch(PDO::FETCH_ASSOC);

        if (!$penyetuju) {
            throw new Exception('Pengguna penyetuju tidak ditemukan.');
        }

        if (
            !in_array($penyetuju['peran'], [
                'Manajer Pemasaran & Penjualan',
                'Manajer Keuangan & Akuntansi'
            ], true) ||
            strcasecmp((string)$penyetuju['peran'], $sessionRole) !== 0
        ) {
            throw new Exception(
                'Keputusan ini hanya dapat dicatat menggunakan akun manajer.'
            );
        }

        $pdo->beginTransaction();

        // Ambil dan kunci data persetujuan
        $stmt = $pdo->prepare("
            SELECT *
            FROM pd_persetujuan
            WHERE id_persetujuan = ?
            FOR UPDATE
        ");
        $stmt->execute([$idPersetujuan]);
        $persetujuan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$persetujuan) {
            throw new Exception('Data persetujuan tidak ditemukan.');
        }

        if ($persetujuan['status'] !== 'Menunggu') {
            throw new Exception('Pengajuan ini sudah pernah diputuskan.');
        }

        // PROSES SALES ORDER
        $pesanKeputusan = '';
        if ($persetujuan['jenis'] === 'Sales Order') {

            $noSO = $persetujuan['no_so'];

            if (!$noSO) {
                throw new Exception('Nomor Sales Order tidak ditemukan.');
            }

            $stmtSO = $pdo->prepare("
                SELECT no_so, status
                FROM pd_sales_order
                WHERE no_so = ?
                FOR UPDATE
            ");
            $stmtSO->execute([$noSO]);
            $salesOrder = $stmtSO->fetch(PDO::FETCH_ASSOC);

            if (!$salesOrder) {
                throw new Exception('Sales Order tidak ditemukan.');
            }

            if (!in_array($salesOrder['status'], ['Draft', 'Menunggu'], true)) {
                throw new Exception('Status Sales Order tidak sesuai untuk pd_persetujuan.');
            }

            // Setelah manajer menyetujui, periksa ulang stok terkini dengan row lock.
            // Status pengajuan tetap Disetujui, sedangkan status SO menjadi Pending
            // bila stok belum cukup. Dengan demikian otorisasi dan pemenuhan stok terpisah.
            $statusAkhirSO = $keputusan;
            $stokKurangSaatPutusan = false;

            if ($keputusan === 'Disetujui') {
                $stmtStokSO = $pdo->prepare("
                    SELECT sod.kode_barang, sod.qty, b.stok
                    FROM pd_sales_order_detail sod
                    INNER JOIN pd_barang b ON b.kode_barang = sod.kode_barang
                    WHERE sod.no_so = ?
                    FOR UPDATE
                ");
                $stmtStokSO->execute([$noSO]);
                $barisStokSO = $stmtStokSO->fetchAll(PDO::FETCH_ASSOC);

                if (!$barisStokSO) {
                    throw new Exception('Detail barang Sales Order tidak ditemukan.');
                }

                foreach ($barisStokSO as $baris) {
                    if ((float)$baris['stok'] < (float)$baris['qty']) {
                        $stokKurangSaatPutusan = true;
                        break;
                    }
                }

                $statusAkhirSO = $stokKurangSaatPutusan ? 'Pending' : 'Disetujui';
            }

            $updateSO = $pdo->prepare("
                UPDATE pd_sales_order
                SET status = ?
                WHERE no_so = ?
            ");
            $updateSO->execute([$statusAkhirSO, $noSO]);

            if ($keputusan === 'Disetujui') {
                siaQueueSalesOrderForPpic($pdo, $noSO);
                $pesanKeputusan = $stokKurangSaatPutusan
                    ? 'Sales Order disetujui manajer, tetapi stok belum mencukupi. Status SO menjadi Pending dan masuk proses pemenuhan stok.'
                    : 'Sales Order disetujui manajer dan diteruskan ke proses PPIC/pengiriman.';
            } else {
                $pesanKeputusan = 'Sales Order ditolak. Alasan penolakan tersimpan dan status SO menjadi Ditolak.';
            }

        // PROSES DISKON
        } elseif ($persetujuan['jenis'] === 'Diskon') {

            $kodeDiskon = $persetujuan['kode_diskon'];

            if (!$kodeDiskon) {
                throw new Exception('Kode pengajuan diskon tidak ditemukan.');
            }

            $stmtDiskon = $pdo->prepare("
                SELECT kode_diskon, status
                FROM pd_diskon_penjualan
                WHERE kode_diskon = ?
                FOR UPDATE
            ");
            $stmtDiskon->execute([$kodeDiskon]);
            $diskon = $stmtDiskon->fetch(PDO::FETCH_ASSOC);

            if (!$diskon) {
                throw new Exception('Data pengajuan diskon tidak ditemukan.');
            }

            if ($diskon['status'] !== 'Menunggu') {
                throw new Exception('Status pengajuan diskon sudah berubah.');
            }

            $updateDiskon = $pdo->prepare("
                UPDATE pd_diskon_penjualan
                SET status = ?
                WHERE kode_diskon = ?
            ");

            $updateDiskon->execute([
                $keputusan,
                $kodeDiskon
            ]);

            $pesanKeputusan = $keputusan === 'Disetujui'
                ? 'Pengajuan diskon berhasil disetujui.'
                : 'Pengajuan diskon ditolak dan alasan penolakan disimpan.';

        } else {
            throw new Exception('Jenis persetujuan tidak dikenali.');
        }

        // SIMPAN KEPUTUSAN
        $updatePersetujuan = $pdo->prepare("
            UPDATE pd_persetujuan
            SET status = ?,
                diputuskan_oleh = ?,
                tgl_keputusan = NOW(),
                alasan_tolak = ?
            WHERE id_persetujuan = ?
              AND status = 'Menunggu'
        ");

        $updatePersetujuan->execute([
            $keputusan,
            $idPenyetuju,
            $keputusan === 'Ditolak' ? $alasanTolak : null,
            $idPersetujuan
        ]);

        if ($updatePersetujuan->rowCount() !== 1) {
            throw new Exception('Keputusan gagal disimpan.');
        }

        $pdo->commit();

        $_SESSION['sia_popup'] = [
            'type' => 'success',
            'title' => $keputusan === 'Disetujui'
                ? 'Keputusan tersimpan'
                : 'Pengajuan ditolak',
            'message' => $pesanKeputusan !== ''
                ? $pesanKeputusan
                : ($keputusan === 'Disetujui'
                    ? 'Pengajuan sudah disetujui dan berhasil diproses.'
                    : 'Pengajuan sudah ditolak. Alasan penolakan berhasil disimpan.'),
            'primary' => 'Lihat hasil'
        ];

        kembaliPersetujuan();

    } catch (PDOException $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION['sia_popup'] = [
            'type' => 'error',
            'title' => 'Proses gagal',
            'message' => 'Kesalahan database: ' . $ex->getMessage(),
            'primary' => 'Coba Lagi'
        ];

        kembaliPersetujuan();

    } catch (Exception $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION['sia_popup'] = [
            'type' => 'warning',
            'title' => 'Data belum lengkap',
            'message' => $ex->getMessage(),
            'primary' => 'Lengkapi Data'
        ];

        kembaliPersetujuan();
    }
}

// DAFTAR PENGGUNA MANAJER
$manajer = $pdo->query("
    SELECT id_pengguna, nama, peran
    FROM pd_pengguna
    WHERE peran IN (
        'Manajer Pemasaran & Penjualan',
        'Manajer Keuangan & Akuntansi'
    )
    ORDER BY nama
")->fetchAll(PDO::FETCH_ASSOC);

// DAFTAR PENGAJUAN
$sql = "
    SELECT
        ps.id_persetujuan,
        ps.jenis,
        ps.no_so,
        ps.kode_diskon,
        ps.alasan_pengajuan,
        ps.status,
        ps.tgl_keputusan,
        ps.alasan_tolak,
        ps.diputuskan_oleh,

        so.tanggal AS tanggal_so,
        so.total_bruto,
        so.total_diskon,
        so.status AS status_so,
        so.catatan AS catatan_so,
        pel.nama_pelanggan AS pelanggan_so,
        pembuat_so.nama AS pembuat_so,

        dp.tanggal AS tanggal_diskon,
        dp.jumlah AS jumlah_diskon,
        dp.status AS status_diskon,
        pelanggan_diskon.nama_pelanggan AS pelanggan_diskon,
        pembuat_diskon.nama AS pembuat_diskon,

        penyetuju.nama AS nama_penyetuju

    FROM pd_persetujuan ps

    LEFT JOIN pd_sales_order so
        ON ps.no_so = so.no_so

    LEFT JOIN pd_pelanggan pel
        ON so.kode_pelanggan = pel.kode_pelanggan

    LEFT JOIN pd_pengguna pembuat_so
        ON so.dibuat_oleh = pembuat_so.id_pengguna

    LEFT JOIN pd_diskon_penjualan dp
        ON ps.kode_diskon = dp.kode_diskon

    LEFT JOIN pd_pelanggan pelanggan_diskon
        ON dp.kode_pelanggan = pelanggan_diskon.kode_pelanggan

    LEFT JOIN pd_pengguna pembuat_diskon
        ON dp.diajukan_oleh = pembuat_diskon.id_pengguna

    LEFT JOIN pd_pengguna penyetuju
        ON ps.diputuskan_oleh = penyetuju.id_pengguna

    ORDER BY
        CASE WHEN ps.status = 'Menunggu' THEN 0 ELSE 1 END,
        ps.id_persetujuan DESC
";

$daftar = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// RINGKASAN
$totalMenunggu = 0;
$totalDisetujui = 0;
$totalDitolak = 0;

foreach ($daftar as $item) {
    if ($item['status'] === 'Menunggu') {
        $totalMenunggu++;
    } elseif ($item['status'] === 'Disetujui') {
        $totalDisetujui++;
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

<title>Persetujuan - SIA MBR</title>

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
    gap: 9px;
    flex-wrap: wrap;
    margin-bottom: 23px;
}

h1 {
    color: #075b59;
    margin-top: 0;
}

.subtitle {
    color: #738783;
    margin-bottom: 25px;
}

.button {
    display: inline-block;
    padding: 10px 15px;
    border: 0;
    border-radius: 7px;
    background: #0d8983;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 12px;
    font-weight: bold;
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
    border: 1px solid #a6c9c3;
}

.button-red {
    background: #d64f54;
}

.button-green {
    background: #0d8983;
}

.summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 15px;
    margin-bottom: 25px;
}

.summary-card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    border: 1px solid #dfebe8;
    box-shadow: 0 2px 9px rgba(7, 91, 89, .04);
}

.summary-card small {
    color: #70827e;
}

.summary-card h2 {
    color: #0d8983;
    font-size: 28px;
    margin: 10px 0 0;
}

.panel {
    background: white;
    padding: 22px;
    border: 1px solid #dfebe8;
    border-radius: 10px;
    margin-bottom: 24px;
    box-shadow: 0 2px 9px rgba(7, 91, 89, .04);
}

.panel h2 {
    color: #075b59;
    margin-top: 0;
}

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 12px;
    min-width: 850px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #e3eeeb;
    text-align: left;
    font-size: 13px;
    vertical-align: middle;
}

th {
    color: #075b59;
    background: #e8f4f1;
}

tr:hover td {
    background: #f8fbfa;
}

.status {
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    display: inline-block;
}

.status-menunggu {
    color: #946500;
    background: #fff3cd;
}

.status-disetujui {
    color: #166534;
    background: #d9f2e4;
}

.status-ditolak {
    color: #991b1b;
    background: #fee2e2;
}

.form-putusan {
    min-width: 220px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-putusan select,
.form-putusan textarea {
    width: 100%;
    border: 1px solid #c8ded9;
    border-radius: 6px;
    padding: 9px;
    font-size: 12px;
    font-family: Arial, sans-serif;
}

.form-putusan textarea {
    min-height: 55px;
    resize: vertical;
}

.form-putusan select:focus,
.form-putusan textarea:focus {
    outline: none;
    border-color: #0d8983;
}

.info {
    background: #e8f4f1;
    color: #075b59;
    padding: 13px 15px;
    border-radius: 8px;
    font-size: 12px;
    line-height: 1.6;
    margin-bottom: 15px;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #81908d;
}

.detail-text {
    color: #617570;
    font-size: 12px;
    line-height: 1.6;
}

.action-group {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.action-group form {
    width: 100%;
}

@media(max-width: 700px) {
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

        <a href="../../../../logout.php" class="button button-light">
            Portal Utama
        </a>

    </div>

    <h1>Persetujuan / Konfirmasi</h1>

    <p class="subtitle">
        Pengelolaan keputusan Sales Order dan pengajuan diskon penjualan.
    </p>

    <!-- RINGKASAN -->
    <div class="summary">

        <div class="summary-card">
            <small>Menunggu Persetujuan</small>
            <h2><?= number_format($totalMenunggu) ?></h2>
        </div>

        <div class="summary-card">
            <small>Sudah Disetujui</small>
            <h2><?= number_format($totalDisetujui) ?></h2>
        </div>

        <div class="summary-card">
            <small>Ditolak</small>
            <h2><?= number_format($totalDitolak) ?></h2>
        </div>

    </div>

    <!-- PENGAJUAN MENUNGGU -->
    <section class="panel">

        <h2>Pengajuan Menunggu Persetujuan</h2>

        <div class="info">
            Setiap Sales Order baru menunggu otorisasi Manajer Pemasaran & Penjualan.
            Periksa detail pesanan dan status stok sebelum memberi keputusan. Untuk penolakan, alasan wajib diisi.
        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Jenis Pengajuan</th>
                        <th>Nomor Pengajuan</th>
                        <th>Pelanggan</th>
                        <th>Jumlah</th>
                        <th>Alasan Pengajuan</th>
                        <th>Status</th>
                        <th>Keputusan</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                $nomor = 0;
                ?>

                <?php foreach ($daftar as $item): ?>

                    <?php if ($item['status'] !== 'Menunggu') continue; ?>

                    <?php
                    $nomor++;

                    if ($item['jenis'] === 'Sales Order') {
                        $nomorPengajuan = $item['no_so'];
                        $namaPelanggan = $item['pelanggan_so'];
                        $tanggalPengajuan = $item['tanggal_so'];
                        $jumlahPengajuan = (float)$item['total_bruto'];
                        $pembuat = $item['pembuat_so'];
                    } else {
                        $nomorPengajuan = $item['kode_diskon'];
                        $namaPelanggan = $item['pelanggan_diskon'];
                        $tanggalPengajuan = $item['tanggal_diskon'];
                        $jumlahPengajuan = (float)$item['jumlah_diskon'];
                        $pembuat = $item['pembuat_diskon'];
                    }
                    ?>

                    <tr>

                        <td><?= $nomor ?></td>

                        <td><?= e($item['jenis']) ?></td>

                        <td>
                            <strong><?= e($nomorPengajuan) ?></strong>
                            <div class="detail-text">
                                <?= e($tanggalPengajuan ?? '-') ?>
                            </div>
                        </td>

                        <td><?= e($namaPelanggan ?? '-') ?></td>

                        <td>
                            Rp <?= number_format($jumlahPengajuan, 0, ',', '.') ?>
                        </td>

                        <td>
                            <?= e($item['alasan_pengajuan'] ?? '-') ?>
                        </td>

                        <td>
                            <span class="status status-menunggu">
                                Menunggu
                            </span>
                        </td>

                        <td>

                            <div class="action-group">

                                <!-- FORM SETUJUI -->
                                <form
                                    method="POST"
                                    class="form-putusan"
                                    data-popup-confirm
                                    data-popup-type="info"
                                    data-popup-title="Setujui <?= e($item['jenis']) ?>?"
                                    data-popup-message="Pastikan seluruh informasi pengajuan sudah diperiksa sebelum menyetujui."
                                    data-popup-primary="Jalankan"
                                    data-popup-secondary="Batal"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($_SESSION['csrf_persetujuan']) ?>"
                                    >

                                    <input type="hidden" name="aksi" value="putusan">

                                    <input
                                        type="hidden"
                                        name="id_persetujuan"
                                        value="<?= (int)$item['id_persetujuan'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="keputusan"
                                        value="Disetujui"
                                    >

                                    <label>Diputuskan Oleh</label>

                                    <select name="diputuskan_oleh" required>
                                        <option value="">Pilih Manajer</option>

                                        <?php foreach ($manajer as $user): ?>
                                            <option value="<?= (int)$user['id_pengguna'] ?>">
                                                <?= e($user['nama']) ?>
                                            </option>
                                        <?php endforeach; ?>

                                    </select>

                                    <button type="submit" class="button button-green">
                                        ✓ Setujui
                                    </button>

                                </form>

                                <!-- FORM TOLAK -->
                                <form
                                    method="POST"
                                    class="form-putusan"
                                    data-popup-confirm
                                    data-popup-type="error"
                                    data-popup-title="Tolak pengajuan?"
                                    data-popup-message="Pengajuan akan ditolak dan alasan penolakan akan disimpan."
                                    data-popup-primary="Tolak"
                                    data-popup-secondary="Batal"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($_SESSION['csrf_persetujuan']) ?>"
                                    >

                                    <input type="hidden" name="aksi" value="putusan">

                                    <input
                                        type="hidden"
                                        name="id_persetujuan"
                                        value="<?= (int)$item['id_persetujuan'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="keputusan"
                                        value="Ditolak"
                                    >

                                    <label>Diputuskan Oleh</label>

                                    <select name="diputuskan_oleh" required>
                                        <option value="">Pilih Manajer</option>

                                        <?php foreach ($manajer as $user): ?>
                                            <option value="<?= (int)$user['id_pengguna'] ?>">
                                                <?= e($user['nama']) ?>
                                            </option>
                                        <?php endforeach; ?>

                                    </select>

                                    <label>Alasan Penolakan</label>

                                    <textarea
                                        name="alasan_tolak"
                                        maxlength="200"
                                        required
                                        placeholder="Tulis alasan penolakan..."
                                    ></textarea>

                                    <button type="submit" class="button button-red">
                                        × Tolak
                                    </button>

                                </form>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if ($nomor === 0): ?>

                    <tr>
                        <td colspan="8" class="empty">
                            Belum ada pengajuan yang menunggu pd_persetujuan.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- RIWAYAT KEPUTUSAN -->
    <section class="panel">

        <h2>Riwayat Keputusan Persetujuan</h2>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Jenis</th>
                        <th>Nomor Pengajuan</th>
                        <th>Pelanggan</th>
                        <th>Status</th>
                        <th>Diputuskan Oleh</th>
                        <th>Tanggal Keputusan</th>
                        <th>Alasan Penolakan</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                $nomorRiwayat = 0;
                ?>

                <?php foreach ($daftar as $item): ?>

                    <?php if ($item['status'] === 'Menunggu') continue; ?>

                    <?php
                    $nomorRiwayat++;

                    if ($item['jenis'] === 'Sales Order') {
                        $nomorPengajuan = $item['no_so'];
                        $namaPelanggan = $item['pelanggan_so'];
                    } else {
                        $nomorPengajuan = $item['kode_diskon'];
                        $namaPelanggan = $item['pelanggan_diskon'];
                    }

                    $classStatus = $item['status'] === 'Disetujui'
                        ? 'status-disetujui'
                        : 'status-ditolak';
                    ?>

                    <tr>

                        <td><?= $nomorRiwayat ?></td>

                        <td><?= e($item['jenis']) ?></td>

                        <td><?= e($nomorPengajuan) ?></td>

                        <td><?= e($namaPelanggan ?? '-') ?></td>

                        <td>
                            <span class="status <?= $classStatus ?>">
                                <?= e($item['status']) ?>
                            </span>
                            <?php if ($item['jenis'] === 'Sales Order' && $item['status'] === 'Disetujui' && ($item['status_so'] ?? '') === 'Pending'): ?>
                                <div class="detail-text">SO menunggu pemenuhan stok</div>
                            <?php endif; ?>
                        </td>

                        <td><?= e($item['nama_penyetuju'] ?? '-') ?></td>

                        <td><?= e($item['tgl_keputusan'] ?? '-') ?></td>

                        <td><?= e($item['alasan_tolak'] ?? '-') ?></td>

                    </tr>

                <?php endforeach; ?>

                <?php if ($nomorRiwayat === 0): ?>

                    <tr>
                        <td colspan="8" class="empty">
                            Belum ada riwayat keputusan.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<!-- INCLUDE POPUP BERSAMA -->
<?php require __DIR__ . '/popup.php'; ?>

</body>
</html>