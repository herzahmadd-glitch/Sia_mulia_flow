<?php
// Daftarkan penyimpanan session PostgreSQL sebelum session_start().
require_once __DIR__ . '/config/session.php';
if (function_exists('sia_register_mysql_session_handler')) {
    sia_register_mysql_session_handler();
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$base = rtrim((string)($_SESSION['sia_base'] ?? ''), '/');
$_SESSION=[];
if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']); }
session_destroy();
header('Location: '.$base.'/login.php'); exit;
