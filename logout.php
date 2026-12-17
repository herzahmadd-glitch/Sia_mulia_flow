<?php
// Use the same PostgreSQL-backed session store as the login and all modules.
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
if (function_exists('sia_register_mysql_session_handler')) {
    sia_register_mysql_session_handler();
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$base = rtrim((string) ($_SESSION['sia_base'] ?? ''), '/');
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

// Remove all authentication state before sending the browser to the login page.
$_SESSION = [];
if (session_status() === PHP_SESSION_ACTIVE) {
    session_unset();
    session_destroy();
}

// Expire both secure and non-secure variants to cover cookies created behind
// a reverse proxy with a different HTTPS detection result.
foreach ([true, false] as $secure) {
    setcookie('sia_auth', '', [
        'expires' => time() - 86400,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    setcookie(session_name(), '', [
        'expires' => time() - 86400,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// Also expire legacy/default-path variants used by older deployments.
setcookie('sia_auth', '', time() - 86400, '/');
setcookie(session_name(), '', time() - 86400, '/');

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Location: ' . $base . '/login.php?siklus=produksi&logged_out=1', true, 303);
exit;
