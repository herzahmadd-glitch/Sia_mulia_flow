<?php
// Front-controller Vercel untuk SIA Mulia Flow
$root = dirname(__DIR__);

// Aktifkan MySQL session handler saat berjalan di Vercel / serverless
if (getenv('VERCEL') || getenv('DB_SESSION_DRIVER') === 'mysql') {
    $sessionCfg = $root . '/config/session.php';
    if (is_file($sessionCfg)) {
        require_once $sessionCfg;
        if (function_exists('sia_register_mysql_session_handler')) {
            sia_register_mysql_session_handler();
        }
    }
}

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$rel = ltrim(rawurldecode($uriPath), '/');

if (strpos($rel, '..') !== false) {
    http_response_code(403);
    exit('Forbidden');
}

$candidate = $rel === '' ? $root . '/index.php' : $root . '/' . $rel;
if (is_dir($candidate)) {
    $candidate = rtrim($candidate, '/') . '/index.php';
}

$realRoot = realpath($root);
$realTarget = realpath($candidate);

if ($realTarget === false || strpos($realTarget, $realRoot) !== 0 || !is_file($realTarget)) {
    http_response_code(404);
    exit('404 Not Found');
}

$ext = strtolower(pathinfo($realTarget, PATHINFO_EXTENSION));
if ($ext !== 'php') {
    $mimes = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'application/javascript; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'pdf' => 'application/pdf',
        'csv' => 'text/csv; charset=utf-8',
    ];
    header('Content-Type: ' . ($mimes[$ext] ?? 'application/octet-stream'));
    readfile($realTarget);
    exit;
}

$scriptName = '/' . ltrim(str_replace('\\', '/', substr($realTarget, strlen($realRoot))), '/');
$_SERVER['SCRIPT_NAME'] = $scriptName;
$_SERVER['PHP_SELF'] = $scriptName;
$_SERVER['SCRIPT_FILENAME'] = $realTarget;

chdir(dirname($realTarget));
require $realTarget;
