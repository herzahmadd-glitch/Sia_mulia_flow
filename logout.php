<?php
// Load shared PostgreSQL connection before registering the persistent session handler.
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';

if (function_exists('sia_register_mysql_session_handler')) {
    sia_register_mysql_session_handler();
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Keep the application base path before clearing the session.
$base = rtrim((string) ($_SESSION['sia_base'] ?? ''), '/');

// Remove the persistent login cookie as well; otherwise the production
// bootstrap can recreate the session immediately after logout.
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

setcookie('sia_auth', '', [
    'expires' => time() - 3600,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'] ?: '/',
        'domain' => $params['domain'] ?? '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

session_destroy();
header('Location: ' . $base . '/login.php?siklus=produksi');
exit;
