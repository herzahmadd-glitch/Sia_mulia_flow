<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../config/guard.php';

$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$baseUrl = $scriptDir === '' ? '.' : $scriptDir;
$cssHref = htmlspecialchars($baseUrl . '/css/style.css', ENT_QUOTES, 'UTF-8');
$jsSrc = htmlspecialchars($baseUrl . '/js/app.js?v=20261219-2', ENT_QUOTES, 'UTF-8');
$logoutHref = htmlspecialchars($baseUrl . '/../../../logout.php', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SIA MBR | Sistem Informasi Pengeluaran</title>
  <link rel="stylesheet" href="<?= $cssHref ?>">
  <style>
    .app-shell {
      display: flex;
      min-height: 100vh;
      width: 100%;
    }
    .sidebar {
      width: 248px;
      min-width: 248px;
      max-width: 248px;
      flex-shrink: 0;
      box-sizing: border-box;
    }
    .main-area {
      flex: 1 1 auto;
      min-width: 0;
      display: flex;
      flex-direction: column;
      box-sizing: border-box;
    }
    .content {
      flex: 1 1 auto;
      min-width: 0;
    }
  </style>
</head>
<body>
  <div class="app-shell">
    <aside class="sidebar" id="sidebar">
      <div class="brand">
        <div class="brand-mark">M</div>
        <div><strong>MuliaFlow</strong><small>Sistem Informasi Pengeluaran</small></div>
      </div>
      <div class="side-label">MENU UTAMA</div>
      <nav id="navigation"></nav>
      <div class="sidebar-bottom">
        <div class="user-chip"><div class="avatar">AK</div><div><b>Admin Master Data</b><small>Administrator</small></div></div>
        <button class="logout" id="resetDemo" type="button">↻ Reset data demo</button>
      </div>
    </aside>

    <main class="main-area">
      <header class="topbar">
        <button class="mobile-menu" id="mobileMenu" type="button" aria-label="Buka menu">☰</button>
        <div class="crumb" id="breadcrumb">Sistem Informasi Pengeluaran / Dashboard</div>
        <div class="top-actions"><span class="status-dot"></span><span class="today" id="today"></span><button class="top-avatar" type="button">AK</button></div>
      </header>
      <section class="content" id="content"></section>
      <footer>Sistem Informasi Pengeluaran · Siklus Pengeluaran <span>© 2026 SIA MBR</span></footer>
    </main>
  </div>
  <div class="toast" id="toast"></div>
  <div class="modal-backdrop" id="modalBackdrop">
    <div class="modal" role="dialog" aria-modal="true">
      <div class="modal-head"><div><h2 id="modalTitle">Tambah Data</h2><p id="modalDescription">Lengkapi informasi berikut.</p></div><button class="icon-btn" id="closeModal" type="button">×</button></div>
      <form id="dataForm"><div class="form-grid" id="formFields"></div><div class="modal-actions"><button type="button" class="btn btn-light" id="cancelModal">Batal</button><button class="btn btn-primary" type="submit">Simpan Data</button></div></form>
    </div>
  </div>
  <script src="<?= $jsSrc ?>"></script>
  <a href="<?= $logoutHref ?>" style="position:fixed;right:20px;bottom:20px;z-index:9999;background:#08736f;color:#fff;padding:10px 14px;border-radius:8px;text-decoration:none;font-weight:700">Logout</a>
</body>
</html>