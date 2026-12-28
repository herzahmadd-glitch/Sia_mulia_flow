<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penerimaan';
require_once __DIR__ . '/../../../config/guard.php';
require_once __DIR__ . '/config/database.php';

$menus = [
    'dashboard' => ['label' => 'Dashboard', 'icon' => '▦'],
    'master-pelanggan' => ['label' => 'Data Pelanggan', 'icon' => '♙'],
    'master-barang' => ['label' => 'Data Barang', 'icon' => '▤'],
    'sales-order' => ['label' => 'Pesanan Penjualan', 'icon' => '▣'],
    'persetujuan' => ['label' => 'Persetujuan', 'icon' => '✓'],
    'surat-jalan' => ['label' => 'Pengiriman Barang', 'icon' => '⇧'],
    'invoice' => ['label' => 'Invoice / Penagihan', 'icon' => '▧'],
    'penerimaan-kas' => ['label' => 'Penerimaan Kas', 'icon' => 'Rp'],
    'rekonsiliasi' => ['label' => 'Rekonsiliasi Bank', 'icon' => '⇄'],
    'laporan' => ['label' => 'Laporan', 'icon' => '▥'],
];

$page = $_GET['page'] ?? 'dashboard';
if (!array_key_exists($page, $menus)) {
    $page = 'dashboard';
}
$activePage = $page;
$pageTitle = $menus[$page]['label'];
$role = 'Staff Pendapatan';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
$customerMessage = '';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['customer_action'])
) {
    try {
        $pdo = getPDO();
        $action = $_POST['customer_action'];

        if ($action === 'delete') {
            $stmt = $pdo->prepare(
                "DELETE FROM pd_pelanggan WHERE kode_pelanggan = ?"
            );
            $stmt->execute([$_POST['kode_pelanggan']]);
            $customerMessage = 'Data pelanggan berhasil dihapus.';
        } else {
            $kode = trim($_POST['kode_pelanggan'] ?? '');
            $nama = trim($_POST['nama_pelanggan'] ?? '');
            $relasi = isset($_POST['pihak_berelasi']) ? 1 : 0;
            $kredit = (float) ($_POST['batas_kredit'] ?? 0);
            $termin = (int) ($_POST['termin_hari'] ?? 0);

            if ($kode === '' || $nama === '' || $kredit < 0 || $termin < 0) {
                throw new Exception('Lengkapi data pelanggan dengan benar.');
            }

            if ($action === 'add') {
                $stmt = $pdo->prepare(
                    "INSERT INTO pd_pelanggan
                    (kode_pelanggan, nama_pelanggan, pihak_berelasi, batas_kredit, termin_hari)
                    VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->execute([$kode, $nama, $relasi, $kredit, $termin]);
                $customerMessage = 'Pelanggan berhasil ditambahkan.';
            }

            if ($action === 'update') {
                $stmt = $pdo->prepare(
                    "UPDATE pd_pelanggan SET
                    nama_pelanggan = ?,
                    pihak_berelasi = ?,
                    batas_kredit = ?,
                    termin_hari = ?
                    WHERE kode_pelanggan = ?"
                );
                $stmt->execute([$nama, $relasi, $kredit, $termin, $kode]);
                $customerMessage = 'Data pelanggan berhasil diperbarui.';
            }
        }
    } catch (Throwable $e) {
        $customerMessage = 'Gagal: ' . $e->getMessage();
    }
}
$databaseError = null;
$stats = [
    'orders' => 0,
    'unpaid' => 0,
    'unallocated' => 0,
    'approvals' => 0,
];
$latestOrders = [];
$pendingActions = [];
$customers = [];

if ($page === 'dashboard') {
    try {
        $pdo = getPDO();

        // Pesanan yang belum selesai dan belum ditolak.
        $stats['orders'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM pd_sales_order WHERE status NOT IN ('Selesai', 'Ditolak')"
        )->fetchColumn();

        // Invoice yang masih memiliki tagihan.
        $stats['unpaid'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM pd_invoice WHERE status_bayar <> 'Lunas'"
        )->fetchColumn();

        // Penerimaan kas yang belum dialokasikan ke pd_invoice.
        $stats['unallocated'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM pd_penerimaan_kas WHERE status_alokasi = 'Belum dialokasikan'"
        )->fetchColumn();

        // Pengajuan yang menunggu keputusan.
        $stats['approvals'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM pd_persetujuan WHERE status = 'Menunggu'"
        )->fetchColumn();

        $latestOrders = $pdo->query(
            "SELECT so.no_so, so.tanggal, p.nama_pelanggan, so.total_bruto, so.status
             FROM pd_sales_order AS so
             INNER JOIN pd_pelanggan AS p ON p.kode_pelanggan = so.kode_pelanggan
             ORDER BY so.tanggal DESC, so.no_so DESC
             LIMIT 5"
        )->fetchAll(PDO::FETCH_ASSOC);

        $pendingActions = $pdo->query(
            "SELECT jenis, COALESCE(no_so, kode_diskon, '-') AS nomor, status
             FROM pd_persetujuan
             WHERE status = 'Menunggu'
             ORDER BY id_persetujuan DESC
             LIMIT 5"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $exception) {
        $databaseError = $exception->getMessage();
    }
}

if ($page === 'master-pelanggan') {
    try {
        $customers = getPDO()->query(
            "SELECT kode_pelanggan, nama_pelanggan, pihak_berelasi, batas_kredit, termin_hari
             FROM pd_pelanggan
             ORDER BY kode_pelanggan ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $exception) {
        $databaseError = $exception->getMessage();
    }
}
$summaryCards = [
    ['label' => 'Pesanan Belum Selesai', 'value' => $stats['orders'], 'icon' => '▣', 'tone' => 'teal', 'note' => 'Sales order aktif'],
    ['label' => 'Invoice Belum Lunas', 'value' => $stats['unpaid'], 'icon' => '▧', 'tone' => 'blue', 'note' => 'Masih ada piutang'],
    ['label' => 'Kas Belum Dialokasikan', 'value' => $stats['unallocated'], 'icon' => 'Rp', 'tone' => 'amber', 'note' => 'Perlu dipasangkan ke invoice'],
    ['label' => 'Persetujuan Menunggu', 'value' => $stats['approvals'], 'icon' => '◷', 'tone' => 'green', 'note' => 'Menunggu keputusan'],
];

$cycleSteps = [
    ['code' => 'PN-1', 'title' => 'Pesanan Penjualan', 'status' => 'Staff Penjualan mencatat Sales Order'],
    ['code' => 'PN-2', 'title' => 'Persetujuan & Cek Stok', 'status' => 'Jika stok kurang, SO berstatus Pending dan ditindaklanjuti melalui modul terkait'],
    ['code' => 'PN-3', 'title' => 'Pengiriman Barang', 'status' => 'Buat Surat Jalan dan konfirmasi barang diterima'],
    ['code' => 'PN-4', 'title' => 'Invoice & Piutang', 'status' => 'Terbitkan invoice setelah pengiriman diterima'],
    ['code' => 'PN-5', 'title' => 'Penerimaan & Rekonsiliasi', 'status' => 'Catat dan alokasikan kas; rekonsiliasi untuk transfer'],
];

$statusClasses = [
    'Draft' => 'status-blue',
    'Menunggu' => 'status-amber',
    'Disetujui' => 'status-green',
    'Pending' => 'status-amber',
    'Ditolak' => 'status-amber',
    'Selesai' => 'status-green',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#07575b">
    <title><?= h($pageTitle) ?> | SIA MBR</title>
    <link rel="stylesheet" href="assets/css/style.css?v=5">
</head>
<body>
<?php require __DIR__ . '/includes/sidebar.php'; ?>

<div class="app-main">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <main class="page-content">
        <?php if ($page === 'dashboard'): ?>
            <section class="welcome-row">
                <div>
                    <p class="eyebrow">SISTEM INFORMASI AKUNTANSI SIKLUS PENDAPATAN</p>
                    <h1>Selamat datang, <?= h($role) ?></h1>
                    <p class="muted">Ringkasan aktivitas penjualan, piutang, penerimaan kas, dan pd_persetujuan.</p>
                </div>
                <a class="button button-primary" href="includes/pesanan.php">+ Lihat Pesanan Penjualan</a>
            </section>

            <?php if ($databaseError !== null): ?>
                <section class="panel" style="padding:16px; margin-bottom:16px; border-color:#e9c5c5;">
                    <strong style="color:#9c3434;">Data dashboard belum berhasil dimuat.</strong>
                    <p class="muted" style="margin-bottom:6px;">Periksa koneksi di config/database.php dan pastikan MySQL aktif.</p>
                    <small><?= h($databaseError) ?></small>
                </section>
            <?php endif; ?>

            <section class="dashboard-top-grid">
                <div class="summary-grid">
                    <?php foreach ($summaryCards as $card): ?>
                        <article class="summary-card">
                            <div class="summary-icon <?= h($card['tone']) ?>"><?= h($card['icon']) ?></div>
                            <div class="summary-copy">
                                <p><?= h($card['label']) ?></p>
                                <strong><?= number_format((int) $card['value'], 0, ',', '.') ?></strong>
                                <small><?= h($card['note']) ?></small>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <aside class="panel action-panel">
                    <div class="panel-heading">
                        <div>
                            <h2>Persetujuan Menunggu</h2>
                            <p class="muted">Pengajuan yang belum diputuskan</p>
                        </div>
                        <span class="notification-count"><?= count($pendingActions) ?></span>
                    </div>
                    <div class="action-list">
                        <?php if (!$pendingActions): ?>
                            <div class="action-item">
                                <div><strong>Tidak ada persetujuan tertunda.</strong><p>Belum ada pengajuan yang menunggu keputusan.</p></div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($pendingActions as $action): ?>
                                <div class="action-item">
                                    <span class="action-dot"></span>
                                    <div>
                                        <small><?= h($action['jenis']) ?></small>
                                        <strong><?= h($action['nomor']) ?></strong>
                                        <p>Status: <?= h($action['status']) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </aside>
            </section>

            <section class="panel workflow-panel">
                <div class="panel-heading">
                    <div>
                        <h2>Alur Siklus Pendapatan</h2>
                        <p class="muted">Urutan proses utama; pemenuhan stok dilakukan bila diperlukan</p>
                    </div>
                    <span class="soft-label">5 Tahap Utama</span>
                </div>
                <div class="workflow-grid">
                    <?php foreach ($cycleSteps as $step): ?>
                        <div class="workflow-step">
                            <span class="step-code"><?= h($step['code']) ?></span>
                            <strong><?= h($step['title']) ?></strong>
                            <small><?= h($step['status']) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="panel table-panel">
                <div class="panel-heading">
                    <div>
                        <h2>Pesanan Penjualan Terbaru</h2>
                        <p class="muted">Data berasal dari sales_order dan pelanggan</p>
                    </div>
                    <a class="text-link" href="includes/pesanan.php">Lihat modul <span aria-hidden="true">→</span></a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No. SO</th>
                                <th>Pelanggan</th>
                                <th>Tanggal</th>
                                <th>Total Bruto</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$latestOrders): ?>
                                <tr><td colspan="5" style="text-align:center; padding:24px;">Belum ada data pesanan penjualan.</td></tr>
                            <?php else: ?>
                                <?php foreach ($latestOrders as $order): ?>
                                    <?php $statusClass = $statusClasses[$order['status']] ?? 'status-blue'; ?>
                                    <tr>
                                        <td class="table-strong"><?= h($order['no_so']) ?></td>
                                        <td><?= h($order['nama_pelanggan']) ?></td>
                                        <td><?= h(date('d M Y', strtotime($order['tanggal']))) ?></td>
                                        <td>Rp <?= number_format((float) $order['total_bruto'], 0, ',', '.') ?></td>
                                        <td><span class="status-pill <?= h($statusClass) ?>"><?= h($order['status']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <p class="demo-notice"><strong>Catatan:</strong> ringkasan dashboard membaca data dari tabel Siklus Pendapatan. Gunakan menu di samping untuk mengelola seluruh proses siklus pendapatan.</p>
        <?php elseif ($page === 'master-pelanggan'): ?>

<?php
$customerMessage = '';
$customerError = '';
$customerEdit = null;

try {
    $pdo = getPDO();

    // PROSES TAMBAH, EDIT, DAN HAPUS
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $action = $_POST['action'] ?? '';

        // HAPUS PELANGGAN
        if ($action === 'delete') {
            $kode = $_POST['kode_pelanggan'] ?? '';

            $stmt = $pdo->prepare(
                "DELETE FROM pd_pelanggan WHERE kode_pelanggan = ?"
            );
            $stmt->execute([$kode]);

            $customerMessage = 'Data pelanggan berhasil dihapus.';
        }

        // TAMBAH ATAU EDIT PELANGGAN
        elseif ($action === 'save') {
            $kode = trim($_POST['kode_pelanggan'] ?? '');
            $nama = trim($_POST['nama_pelanggan'] ?? '');
            $relasi = isset($_POST['pihak_berelasi']) ? 1 : 0;
            $kredit = (float) ($_POST['batas_kredit'] ?? 0);
            $termin = (int) ($_POST['termin_hari'] ?? 0);
            $mode = $_POST['mode'] ?? 'add';

            if ($kode === '' || $nama === '') {
                throw new Exception('Kode dan nama pelanggan wajib diisi.');
            }

            if ($kredit < 0 || $termin < 0) {
                throw new Exception('Kredit dan termin tidak boleh negatif.');
            }

            if ($mode === 'edit') {
                $stmt = $pdo->prepare(
                    "UPDATE pd_pelanggan
                     SET nama_pelanggan = ?,
                         pihak_berelasi = ?,
                         batas_kredit = ?,
                         termin_hari = ?
                     WHERE kode_pelanggan = ?"
                );

                $stmt->execute([
                    $nama, $relasi, $kredit, $termin, $kode
                ]);

                $customerMessage = 'Data pelanggan berhasil diperbarui.';
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO pd_pelanggan
                     (kode_pelanggan, nama_pelanggan, pihak_berelasi,
                      batas_kredit, termin_hari)
                     VALUES (?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $kode, $nama, $relasi, $kredit, $termin
                ]);

                $customerMessage = 'Pelanggan baru berhasil ditambahkan.';
            }
        }
    }

    // AMBIL DATA PELANGGAN
    $customers = $pdo->query(
        "SELECT kode_pelanggan, nama_pelanggan,
                pihak_berelasi, batas_kredit, termin_hari
         FROM pd_pelanggan
         ORDER BY kode_pelanggan ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    // AMBIL DATA UNTUK DIEDIT
    if (isset($_GET['edit'])) {
        $stmt = $pdo->prepare(
            "SELECT * FROM pd_pelanggan WHERE kode_pelanggan = ?"
        );
        $stmt->execute([$_GET['edit']]);
        $customerEdit = $stmt->fetch(PDO::FETCH_ASSOC);
    }

} catch (Throwable $e) {
    $customerError = $e->getMessage();
}
?>

<section class="welcome-row">
    <div>
        <p class="eyebrow">SIA MBR / SIKLUS PENDAPATAN</p>
        <h1>Data Pelanggan</h1>
        <p class="muted">Kelola data pelanggan perusahaan.</p>
    </div>
</section>

<?php if ($customerMessage): ?>
<section class="panel" style="color:green;">
    <?= h($customerMessage) ?>
</section>
<?php endif; ?>

<?php if ($customerError): ?>
<section class="panel" style="color:#b91c1c;">
    <h2>Terjadi Kesalahan</h2>
    <p><?= h($customerError) ?></p>
</section>
<?php endif; ?>

<!-- FORM TAMBAH DAN EDIT -->
<section class="panel" style="padding:28px 30px 30px; margin-bottom:30px;">
    <h2 style="margin:0 0 22px 6px;">
        <?= $customerEdit ? 'Edit Pelanggan' : 'Tambah Pelanggan Baru' ?>
    </h2>

    <form method="POST" action="?page=master-pelanggan">

        <input type="hidden" name="action" value="save">

        <input type="hidden" name="mode"
               value="<?= $customerEdit ? 'edit' : 'add' ?>">

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;">

            <div>
                <label>Kode Pelanggan</label>
                <input
                    type="text"
                    name="kode_pelanggan"
                    placeholder="Contoh: C-005"
                    value="<?= h($customerEdit['kode_pelanggan'] ?? '') ?>"
                    <?= $customerEdit ? 'readonly' : '' ?>
                    required
                    style="width:100%;padding:12px;margin-top:6px;"
                >
            </div>

            <div>
                <label>Nama Pelanggan</label>
                <input
                    type="text"
                    name="nama_pelanggan"
                    placeholder="Masukkan nama pelanggan"
                    value="<?= h($customerEdit['nama_pelanggan'] ?? '') ?>"
                    required
                    style="width:100%;padding:12px;margin-top:6px;"
                >
            </div>

            <div>
                <label>Batas Kredit (Rp)</label>
                <input
                    type="number"
                    name="batas_kredit"
                    min="0"
                    step="0.01"
                    value="<?= h($customerEdit['batas_kredit'] ?? '0') ?>"
                    required
                    style="width:100%;padding:12px;margin-top:6px;"
                >
            </div>

            <div>
                <label>Termin Pembayaran (Hari)</label>
                <input
                    type="number"
                    name="termin_hari"
                    min="0"
                    value="<?= h($customerEdit['termin_hari'] ?? '14') ?>"
                    required
                    style="width:100%;padding:12px;margin-top:6px;"
                >
            </div>

        </div>

        <div style="margin-top:16px;">
            <label>
                <input
                    type="checkbox"
                    name="pihak_berelasi"
                    value="1"
                    <?= !empty($customerEdit['pihak_berelasi']) ? 'checked' : '' ?>
                >
                Pelanggan merupakan pihak berelasi
            </label>
        </div>

        <div style="margin-top:22px;display:flex;justify-content:flex-end;align-items:center;gap:10px;">

            <button type="submit"
                    style="background:#087e78;color:white;padding:12px 22px;border:0;border-radius:8px;cursor:pointer;">
                <?= $customerEdit ? 'Simpan Perubahan' : 'Tambah Pelanggan' ?>
            </button>

            <?php if ($customerEdit): ?>
                <a href="?page=master-pelanggan"
                   style="padding:12px 22px;background:#ddd;border-radius:8px;text-decoration:none;color:#333;">
                    Batal
                </a>
            <?php endif; ?>

        </div>
    </form>
</section>

<!-- TABEL DATA PELANGGAN -->
<section class="panel table-panel" style="margin-top:30px; padding:24px 22px;">

    <div class="panel-heading">
        <div>
            <h2>Daftar Pelanggan</h2>
            <p class="muted">
                Total pelanggan: <?= count($customers) ?>
            </p>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode Pelanggan</th>
                    <th>Nama Pelanggan</th>
                    <th>Pihak Berelasi</th>
                    <th>Batas Kredit</th>
                    <th>Termin Hari</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:24px;">
                            Belum ada data pd_pelanggan.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td class="table-strong">
                                <?= h($customer['kode_pelanggan']) ?>
                            </td>

                            <td>
                                <?= h($customer['nama_pelanggan']) ?>
                            </td>

                            <td>
                                <?= $customer['pihak_berelasi'] ? 'Ya' : 'Tidak' ?>
                            </td>

                            <td>
                                Rp <?= number_format((float)$customer['batas_kredit'], 0, ',', '.') ?>
                            </td>

                            <td>
                                <?= h($customer['termin_hari']) ?> hari
                            </td>

                            <td style="white-space:nowrap;">
                                <a href="?page=master-pelanggan&edit=<?= urlencode($customer['kode_pelanggan']) ?>"
                                   style="color:#087e78;text-decoration:none;">
                                    Edit
                                </a>

                                <form method="POST"
                                      action="?page=master-pelanggan"
                                      style="display:inline;"
                                      onsubmit="return confirm('Yakin ingin menghapus pelanggan ini?')">

                                    <input type="hidden" name="action" value="delete">

                                    <input type="hidden"
                                           name="kode_pelanggan"
                                           value="<?= h($customer['kode_pelanggan']) ?>">

                                    <button type="submit"
                                            style="border:0;background:none;color:#dc2626;cursor:pointer;margin-left:10px;">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php else: ?>

<section class="panel table-panel">
    <div class="panel-heading">
        <div>
            <h2>Daftar Pelanggan</h2>
            <p class="muted">
                Total pelanggan: <?= count($customers) ?>
            </p>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode Pelanggan</th>
                    <th>Nama Pelanggan</th>
                    <th>Pihak Berelasi</th>
                    <th>Batas Kredit</th>
                    <th>Termin Hari</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center; padding:24px;">
                            Belum ada data pd_pelanggan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td class="table-strong">
                                <?= h($customer['kode_pelanggan']) ?>
                            </td>
                            <td>
                                <?= h($customer['nama_pelanggan']) ?>
                            </td>
                            <td>
                                <?= $customer['pihak_berelasi'] ? 'Ya' : 'Tidak' ?>
                            </td>
                            <td>
                                Rp <?= number_format((float) $customer['batas_kredit'], 0, ',', '.') ?>
                            </td>
                            <td>
                                <?= h($customer['termin_hari']) ?> hari
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php endif; ?>
</main>
</div>
<a href="../../../logout.php" style="position:fixed;right:20px;bottom:20px;z-index:9999;background:#08736f;color:#fff;padding:10px 14px;border-radius:8px;text-decoration:none;font-weight:700">Logout</a>
</body>
</html>
