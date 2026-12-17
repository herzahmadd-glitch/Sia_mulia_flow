<?php
// Open the shared database connection once, then attach session storage to it.
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
if (function_exists('sia_register_mysql_session_handler')) {
    sia_register_mysql_session_handler();
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$destinations = [
    'produksi'    => 'modules/produksi/sia-mbr-starter/index.php',
    'pengeluaran' => 'modules/pengeluaran/SIA_FINAL/index.php',
    'penerimaan'  => 'modules/penerimaan/sia-mbr-starter/index.php',
    'penggajian'  => 'modules/penggajian/sia-mbr-penggajian/index.php',
    'akuntansi'   => 'modules/akutansi/index.php',
];

$cycles = [
    'produksi'    => ['nama' => 'Siklus Produksi', 'desc' => 'Master Bahan, BOM, Perintah Produksi, QC Mutu, Barang Jadi & HPP.'],
    'pengeluaran' => ['nama' => 'Siklus Pengeluaran', 'desc' => 'Pemasok, Purchase Requisition, Purchase Order, Terima + QC, Faktur & Utang.'],
    'penerimaan'  => ['nama' => 'Siklus Penerimaan', 'desc' => 'Pelanggan, Sales Order, Surat Jalan, Invoice, Penerimaan Kas & Rekonsiliasi.'],
    'penggajian'  => ['nama' => 'Siklus SDM & Penggajian', 'desc' => 'Karyawan, Absensi, Jam Kerja TKL, Daftar Gaji, Persetujuan & Pembayaran.'],
    'akuntansi'   => ['nama' => 'Siklus Akuntansi', 'desc' => 'COA, Entri Jurnal, Jurnal Umum, Buku Besar, Rekonsiliasi & Laporan Keuangan.'],
];

$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($base === '.' || $base === '/') {
    $base = '';
}

if (empty($_SESSION['sia_user'])) {
    header('Location: ' . $base . '/login.php');
    exit;
}

if (isset($_GET['switch']) && isset($destinations[$_GET['switch']])) {
    $target = $_GET['switch'];
    $allowed = array_map(
        static fn($s) => strtolower(trim($s)),
        explode(',', (string)($_SESSION['sia_user']['siklus_akses'] ?? ''))
    );
    if (in_array('semua', $allowed, true) || in_array('*', $allowed, true) || in_array($target, $allowed, true)) {
        $_SESSION['sia_cycle'] = $target;
        header('Location: ' . $base . '/' . $destinations[$target]);
        exit;
    }
    header('Location: ' . $base . '/login.php?siklus=' . rawurlencode($target));
    exit;
}

$active = $_SESSION['sia_cycle'] ?? 'produksi';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Portal 5 Siklus · MuliaFlow SIA</title>
<style>
  body { margin:0; font-family:Inter,system-ui,-apple-system,sans-serif; background:#f1f5f9; color:#0f172a; padding:32px 20px; }
  .wrap { max-width:1040px; margin:0 auto; }
  .top { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px; }
  .brand { font-size:20px; font-weight:800; color:#075b5c; }
  .actions a { display:inline-block; padding:9px 14px; border-radius:8px; text-decoration:none; font-size:13px; font-weight:600; background:#087b78; color:#fff; }
  .actions a.sec { background:#e2e8f0; color:#0f172a; margin-right:8px; }
  .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); gap:16px; }
  .card { background:#fff; border-radius:14px; padding:20px; border:1px solid #e2e8f0; box-shadow:0 4px 16px rgba(15,23,42,.05); display:flex; flex-direction:column; justify-content:space-between; }
  .card h3 { margin:0 0 8px; color:#075b5c; font-size:17px; }
  .card p { margin:0 0 16px; font-size:13.5px; color:#475569; line-height:1.5; }
  .btn { display:inline-block; text-align:center; padding:10px 14px; border-radius:8px; background:#087b78; color:#fff; text-decoration:none; font-weight:600; font-size:13px; }
  .btn:hover { background:#065f5c; }
  .badge { display:inline-block; font-size:11px; padding:2px 8px; border-radius:99px; background:#ccfbf1; color:#0f766e; font-weight:700; margin-left:6px; }
</style>
</head>
<body>
  <div class="wrap">
    <div class="top">
      <div>
        <div class="brand">MuliaFlow · Portal Terpadu 5 Siklus SIA</div>
        <div style="font-size:13px;color:#64748b;">Login sebagai: <strong><?= htmlspecialchars($_SESSION['sia_user']['name'] ?? $_SESSION['sia_user']['username'] ?? 'User') ?></strong></div>
      </div>
      <div class="actions">
        <?php if (isset($destinations[$active])): ?>
          <a class="sec" href="<?= htmlspecialchars($base . '/' . $destinations[$active]) ?>">Lanjut ke Siklus Aktif</a>
        <?php endif; ?>
        <a href="logout.php">Logout</a>
      </div>
    </div>
    <div class="grid">
      <?php foreach ($cycles as $key => $info): ?>
        <div class="card">
          <div>
            <h3><?= htmlspecialchars($info['nama']) ?><?php if ($active === $key): ?><span class="badge">Aktif</span><?php endif; ?></h3>
            <p><?= htmlspecialchars($info['desc']) ?></p>
          </div>
          <a class="btn" href="?switch=<?= urlencode($key) ?>">Buka <?= htmlspecialchars($info['nama']) ?></a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</body>
</html>