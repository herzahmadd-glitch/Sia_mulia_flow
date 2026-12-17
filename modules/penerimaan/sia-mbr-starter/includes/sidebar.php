<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penerimaan';
require_once __DIR__ . '/../../../../config/guard.php';

// Bangun URL berdasarkan lokasi aplikasi agar berfungsi di Vercel maupun subfolder XAMPP.
$scriptPath = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/'));
$moduleMarker = '/modules/penerimaan/sia-mbr-starter/';
$modulePosition = strpos($scriptPath, $moduleMarker);
$appBaseUrl = $modulePosition === false ? '' : substr($scriptPath, 0, $modulePosition);
$siaPendapatanBaseUrl = $appBaseUrl . $moduleMarker;
$portalLogoutUrl = $appBaseUrl . '/logout.php';

// Menu hanya memuat fitur dalam ruang lingkup Siklus Pendapatan.
$sidebarMenus = [
    'dashboard' => ['label' => 'Dashboard', 'icon' => '▦', 'url' => $siaPendapatanBaseUrl . 'index.php?page=dashboard'],
    'pelanggan' => ['label' => 'Data Pelanggan', 'icon' => '♙', 'url' => $siaPendapatanBaseUrl . 'index.php?page=master-pelanggan'],
    'barang' => ['label' => 'Data Barang', 'icon' => '▤', 'url' => $siaPendapatanBaseUrl . 'barang.php'],
    'pesanan' => ['label' => 'Pesanan Penjualan', 'icon' => '▣', 'url' => $siaPendapatanBaseUrl . 'includes/pesanan.php'],
    'persetujuan' => ['label' => 'Persetujuan', 'icon' => '✓', 'url' => $siaPendapatanBaseUrl . 'includes/persetujuan.php'],
    'pengiriman' => ['label' => 'Pengiriman Barang', 'icon' => '⇧', 'url' => $siaPendapatanBaseUrl . 'includes/pengiriman.php'],
    'invoice' => ['label' => 'Invoice / Penagihan', 'icon' => '▧', 'url' => $siaPendapatanBaseUrl . 'includes/invoice.php'],
    'penerimaan' => ['label' => 'Penerimaan Kas', 'icon' => 'Rp', 'url' => $siaPendapatanBaseUrl . 'includes/penerimaan.php'],
    'rekonsiliasi' => ['label' => 'Rekonsiliasi Bank', 'icon' => '⇄', 'url' => $siaPendapatanBaseUrl . 'includes/rekonsiliasi.php'],
    'laporan' => ['label' => 'Laporan', 'icon' => '▥', 'url' => $siaPendapatanBaseUrl . 'includes/laporan.php'],
];

$current = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$activeMap = [
    'index.php' => 'dashboard',
    'barang.php' => 'barang',
    'pesanan.php' => 'pesanan',
    'persetujuan.php' => 'persetujuan',
    'pengiriman.php' => 'pengiriman',
    'invoice.php' => 'invoice',
    'penerimaan.php' => 'penerimaan',
    'rekonsiliasi.php' => 'rekonsiliasi',
    'laporan.php' => 'laporan',
];
$active = $activeMap[$current] ?? '';
?>
<aside class="sidebar">
    <a class="brand" href="<?= htmlspecialchars($siaPendapatanBaseUrl . 'index.php?page=dashboard', ENT_QUOTES, 'UTF-8') ?>">
        <span class="brand-mark">▦</span>
        <span class="brand-text"><strong>SIA MBR</strong><small>Siklus Pendapatan</small></span>
    </a>

    <p class="sidebar-section-label">MENU UTAMA</p>
    <nav class="sidebar-nav" aria-label="Navigasi utama">
        <?php foreach ($sidebarMenus as $key => $menu): ?>
            <a class="nav-link <?= $active === $key ? 'active' : '' ?>"
               href="<?= htmlspecialchars($menu['url'], ENT_QUOTES, 'UTF-8') ?>">
                <span class="nav-icon"><?= htmlspecialchars($menu['icon'], ENT_QUOTES, 'UTF-8') ?></span>
                <span><?= htmlspecialchars($menu['label'], ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <a class="logout-link" href="<?= htmlspecialchars($portalLogoutUrl, ENT_QUOTES, 'UTF-8') ?>">
        <span class="nav-icon">⇥</span>Keluar
    </a>
</aside>
