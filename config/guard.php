<?php
// The application bootstrap normally starts the session. Only start it here
// when safe; never attempt to send session headers after page output has begun.
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

$cycle  = isset($GLOBALS['SIA_REQUIRED_CYCLE']) ? strtolower(trim((string)$GLOBALS['SIA_REQUIRED_CYCLE'])) : null;
$active = isset($_SESSION['sia_cycle']) ? strtolower(trim((string)$_SESSION['sia_cycle'])) : null;

if (empty($_SESSION['sia_user']) || ($cycle && $active !== $cycle)) {
    $base = rtrim((string)($_SESSION['sia_base'] ?? ''), '/');
    if ($base === '') {
        // Fallback otomatis ke root folder aplikasi (misal /SIA-Mulia-Flow)
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $pos = strpos($scriptDir, '/modules/');
        $base = $pos !== false ? substr($scriptDir, 0, $pos) : ($scriptDir === '/' ? '' : $scriptDir);
    }

    $target = $base . '/login.php' . ($cycle ? '?siklus=' . rawurlencode($cycle) : '');
    header('Location: ' . $target);
    exit;
}