<?php
date_default_timezone_set('Asia/Jakarta');

// Use the same persistent PostgreSQL session store as the central login.
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/session.php';
if (function_exists('sia_register_mysql_session_handler')) {
    sia_register_mysql_session_handler();
}
if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

set_exception_handler(function (Throwable $e): void {
    http_response_code(500);
    echo '<div style="font-family:sans-serif;max-width:600px;margin:60px auto;padding:24px;border:1px solid #fecaca;background:#fff1f2;border-radius:12px;color:#991b1b;">'
        . '<h3 style="margin-top:0;">Terjadi kesalahan pada Modul Akuntansi</h3>'
        . '<p style="font-size:14px;line-height:1.5;">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p style="font-size:13px;color:#475569;">Pastikan database <code>sia_mulia_flow</code> sudah di-import penuh dari <code>sia_mulia_flow.sql</code> versi terbaru.</p>'
        . '<p><a href="../../index.php" style="color:#0d6267;font-weight:700;">← Kembali ke Portal</a></p>'
        . '</div>';
});
