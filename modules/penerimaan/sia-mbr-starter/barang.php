<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penerimaan';
require_once __DIR__ . '/../../../config/guard.php';

require_once __DIR__ . '/config/database.php';

$pdo = getPDO();
$error = '';
$success = '';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// TAMBAH BARANG
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    try {
        $kode = trim((string)($_POST['kode_barang'] ?? ''));
        $nama = trim((string)($_POST['nama_barang'] ?? ''));
        $satuan = trim((string)($_POST['satuan'] ?? ''));
        $harga = $_POST['harga_standar'] ?? null;
        $stokAwal = $_POST['stok'] ?? null;

        if ($kode === '' || $nama === '' || $satuan === '' ||
            !is_numeric($harga) || (float)$harga < 0 ||
            !is_numeric($stokAwal) || (float)$stokAwal < 0) {
            throw new RuntimeException('Lengkapi data barang dengan harga dan stok awal yang valid.');
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO pd_barang
            (kode_barang, nama_barang, satuan, harga_standar, stok)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$kode, $nama, $satuan, $harga, $stokAwal]);

        // Saldo awal wajib masuk kartu mutasi agar stok master dan ledger selaras.
        if ((float)$stokAwal > 0) {
            $refSaldoAwal = 'SALDO-AWAL-' . $kode;
            $mutasiAwal = $pdo->prepare("
                INSERT INTO pd_mutasi_persediaan
                    (kode_barang, tanggal, jenis_mutasi, referensi_sumber, kuantitas, harga_satuan, nilai_mutasi)
                VALUES (?, CURRENT_TIMESTAMP, 'PENYESUAIAN', ?, ?, ?, ROUND(? * ?, 2))
            ");
            $mutasiAwal->execute([$kode, $refSaldoAwal, $stokAwal, $harga, $stokAwal, $harga]);
        }

        $pdo->commit();
        header('Location: barang.php?pesan=tambah');
        exit;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Gagal menambah barang: ' . $ex->getMessage();
    }
}

// EDIT BARANG: stok tidak boleh diubah langsung dari master.
// Perubahan saldo harus melalui transaksi/mutasi persediaan.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    try {
        $harga = $_POST['harga_standar'] ?? null;
        if (!is_numeric($harga) || (float)$harga < 0) {
            throw new RuntimeException('Harga standar harus berupa angka nol atau lebih.');
        }

        $stmt = $pdo->prepare("
            UPDATE pd_barang SET
                nama_barang = ?,
                satuan = ?,
                harga_standar = ?
            WHERE kode_barang = ?
        ");
        $stmt->execute([
            trim((string)($_POST['nama_barang'] ?? '')),
            trim((string)($_POST['satuan'] ?? '')),
            $harga,
            trim((string)($_POST['kode_barang'] ?? ''))
        ]);

        header('Location: barang.php?pesan=edit');
        exit;
    } catch (Throwable $ex) {
        $error = 'Gagal mengedit barang: ' . $ex->getMessage();
    }
}

// HAPUS BARANG
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM pd_barang WHERE kode_barang = ?");
        $stmt->execute([$_POST['kode_barang']]);

        header('Location: barang.php?pesan=hapus');
        exit;
    } catch (PDOException $ex) {
        $error = 'Barang tidak dapat dihapus karena mungkin sudah digunakan transaksi.';
    }
}

// AMBIL DATA EDIT
$editBarang = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM pd_barang WHERE kode_barang = ?");
    $stmt->execute([$_GET['edit']]);
    $editBarang = $stmt->fetch();
}

// AMBIL SEMUA BARANG
$barang = $pdo->query("
    SELECT * FROM pd_barang ORDER BY kode_barang ASC
")->fetchAll();

if (isset($_GET['pesan'])) {
    $pesan = [
        'tambah' => 'Barang berhasil ditambahkan!',
        'edit' => 'Data barang berhasil diperbarui!',
        'hapus' => 'Barang berhasil dihapus!'
    ];
    $success = $pesan[$_GET['pesan']] ?? '';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Barang - SIA MBR</title>

<style>
* {
    box-sizing: border-box;
}
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f5f4;
    color: #334b4b;
}
header {
    background: #075c5d;
    color: white;
    padding: 22px 35px;
}
header h2 {
    margin: 0;
}
main {
    padding: 30px;
}
h1 {
    color: #126b69;
    margin-bottom: 8px;
}
.panel {
    background: white;
    padding: 24px;
    border-radius: 13px;
    margin-bottom: 22px;
    box-shadow: 0 4px 15px #00000008;
}
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}
label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
}
input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccd7d5;
    border-radius: 5px;
}
button, .btn {
    border: none;
    padding: 11px 18px;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    font-size: 14px;
}
.submit {
    background: #07847d;
    color: white;
    margin-top: 20px;
}
.edit {
    background: #e6a23c;
    color: white;
}
.delete {
    background: #c94b4b;
    color: white;
}
.cancel {
    background: #687879;
    color: white;
    margin-top: 20px;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}
th {
    background: #087b76;
    color: white;
    padding: 13px;
    text-align: left;
}
td {
    padding: 13px;
    border-bottom: 1px solid #e8eeee;
}
tr:nth-child(even) {
    background: #f4f8f7;
}
.alert {
    padding: 13px;
    background: #d9f3e5;
    color: #17633e;
    margin-bottom: 15px;
    border-radius: 6px;
}
.error {
    background: #ffe2e2;
    color: #a22;
}
.actions {
    display: flex;
    gap: 7px;
}
@media(max-width:700px) {
    main { padding: 15px; }
    .form-grid { grid-template-columns: 1fr; }
    .panel { overflow-x: auto; }
}
</style>
</head>

<body>

<header>
    <h2>SIA MBR | Sistem Informasi Akuntansi</h2>
    <p>Siklus Pendapatan - Master Barang</p>
</header>

<main>

<h1>Data Barang</h1>
<p>Kelola data barang, harga standar, satuan, dan stok perusahaan.</p>

<?php if ($success): ?>
<div class="alert"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<section class="panel">

<h2><?= $editBarang ? 'Edit Data Barang' : 'Tambah Barang Baru' ?></h2>

<form method="POST">

<div class="form-grid">

<div>
<label>Kode Barang</label>
<input
    type="text"
    name="kode_barang"
    placeholder="Contoh: B-001"
    value="<?= e($editBarang['kode_barang'] ?? '') ?>"
    <?= $editBarang ? 'readonly' : '' ?>
    required>
</div>

<div>
<label>Nama Barang</label>
<input
    type="text"
    name="nama_barang"
    placeholder="Masukkan nama barang"
    value="<?= e($editBarang['nama_barang'] ?? '') ?>"
    required>
</div>

<div>
<label>Satuan</label>
<input
    type="text"
    name="satuan"
    placeholder="Contoh: kg, pcs, box"
    value="<?= e($editBarang['satuan'] ?? 'kg') ?>"
    required>
</div>

<div>
<label>Harga Standar (Rp)</label>
<input
    type="number"
    name="harga_standar"
    min="0"
    step="0.01"
    value="<?= e($editBarang['harga_standar'] ?? '0') ?>"
    required>
</div>

<?php if (!$editBarang): ?>
<div>
<label>Stok Awal</label>
<input
    type="number"
    name="stok"
    min="0"
    step="0.001"
    value="0"
    required>
<small>Stok awal otomatis dicatat ke kartu mutasi persediaan.</small>
</div>
<?php else: ?>
<div>
<label>Stok Saat Ini</label>
<input type="text" value="<?= e($editBarang['stok']) ?>" readonly>
<small>Saldo stok tidak dapat diubah dari master barang. Gunakan transaksi persediaan agar kartu mutasi tetap sesuai.</small>
</div>
<?php endif; ?>

</div>

<?php if ($editBarang): ?>
    <button class="submit" type="submit" name="edit">Simpan Perubahan</button>
    <a href="barang.php" class="btn cancel">Batal</a>
<?php else: ?>
    <button class="submit" type="submit" name="tambah">Tambah Barang</button>
<?php endif; ?>

</form>
</section>

<section class="panel">

<h2>Daftar Barang</h2>
<p>Total barang: <?= count($barang) ?></p>

<table>
<thead>
<tr>
    <th>No</th>
    <th>Kode Barang</th>
    <th>Nama Barang</th>
    <th>Satuan</th>
    <th>Harga Standar</th>
    <th>Stok</th>
    <th>Aksi</th>
</tr>
</thead>

<tbody>

<?php if (empty($barang)): ?>
<tr>
    <td colspan="7" style="text-align:center">
        Belum ada data pd_barang.
    </td>
</tr>
<?php else: ?>

<?php foreach ($barang as $i => $b): ?>
<tr>
    <td><?= $i + 1 ?></td>
    <td><?= e($b['kode_barang']) ?></td>
    <td><?= e($b['nama_barang']) ?></td>
    <td><?= e($b['satuan']) ?></td>
    <td>Rp <?= number_format((float)$b['harga_standar'], 0, ',', '.') ?></td>
    <td><?= e($b['stok']) ?></td>
    <td>
        <div class="actions">
            <a class="btn edit"
               href="barang.php?edit=<?= urlencode($b['kode_barang']) ?>">
               Edit
            </a>

            <form method="POST"
                  onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                <input type="hidden"
                       name="kode_barang"
                       value="<?= e($b['kode_barang']) ?>">
                <button class="delete" type="submit" name="hapus">
                    Hapus
                </button>
            </form>
        </div>
    </td>
</tr>
<?php endforeach; ?>

<?php endif; ?>

</tbody>
</table>

</section>

<a href="index.php" class="btn cancel">Kembali ke Sistem</a>

</main>
</body>
</html>