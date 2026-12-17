<?php
require_once __DIR__ . '/includes/bootstrap.php';
try {
    $pdo = db();
    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    $tables = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'")->fetchColumn();
    $views = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.views WHERE table_schema = DATABASE()")->fetchColumn();
    $roleExists = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'role'")->fetchColumn() > 0;
    ?>
    <!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Tes Koneksi SIA MBR</title><link rel="stylesheet" href="<?= e(appUrl('assets/style.css')) ?>"></head>
    <body class="login-page"><div class="login-card"><h1>Koneksi database berhasil</h1>
    <div class="status-row"><span>Server database</span><strong><?= e($version) ?></strong></div>
    <div class="status-row"><span>Database aktif</span><strong><?= e(DB_NAME) ?></strong></div>
    <div class="status-row"><span>Jumlah tabel</span><strong><?= $tables ?></strong></div>
    <div class="status-row"><span>Jumlah view</span><strong><?= $views ?></strong></div>
    <?php if (stripos($version, 'mariadb') !== false || version_compare(preg_replace('/[^0-9.].*/', '', $version), '8.0.19', '<')): ?>
      <div class="alert alert-danger">Perhatian: skrip database meminta MySQL 8.0.19 atau lebih baru. Server ini terdeteksi bukan MySQL 8.0.19+. Mungkin ada fitur SQL yang tidak kompatibel.</div>
    <?php else: ?><div class="alert alert-success">Versi server memenuhi syarat minimum pada panduan database.</div><?php endif; ?>
    <?php if (!$roleExists): ?><div class="alert alert-danger">Tabel role belum ditemukan. Import database terlebih dahulu.</div><?php endif; ?>
    <p class="login-help">Setelah pemeriksaan, hapus file <strong>tes_koneksi.php</strong> dari folder website.</p>
    <a class="btn btn-primary btn-full" href="<?= e(appUrl('login.php')) ?>">Lanjut ke login</a></div></body></html>
    <?php
} catch (Throwable $exception) {
    http_response_code(500);
    echo '<h1>Koneksi gagal</h1><p>' . e($exception->getMessage()) . '</p><p>Periksa config/database.php dan pastikan MySQL XAMPP sedang berjalan.</p>';
}
