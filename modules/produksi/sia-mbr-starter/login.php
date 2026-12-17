<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$base = rtrim((string)($_SESSION['sia_base'] ?? ''), '/');
if ($base === '') {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $pos = strpos($scriptDir, '/modules/');
    $base = $pos !== false ? substr($scriptDir, 0, $pos) : ($scriptDir === '/' ? '' : $scriptDir);
}

header('Location: ' . $base . '/login.php?siklus=produksi');
exit;