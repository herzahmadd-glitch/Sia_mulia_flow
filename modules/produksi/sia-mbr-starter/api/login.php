<?php
// Redirect legacy module entry points to the central authentication flow.
// Do not start a PHP session here: the central flow registers PostgreSQL storage.
$scriptPath = str_replace('\\\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
$modulePos = strpos($scriptPath, '/modules/');
$base = $modulePos === false ? '' : substr($scriptPath, 0, $modulePos);
header('Location: ' . $base . '/login.php?siklus=produksi', true, 303);
exit;
