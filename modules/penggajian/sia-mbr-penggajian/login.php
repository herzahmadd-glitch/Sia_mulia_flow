<?php
// Use the central PostgreSQL-backed session and authentication flow.
// Do not start a local PHP session from a legacy module endpoint.
$scriptPath = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
$modulePos = strpos($scriptPath, '/modules/');
$base = $modulePos === false ? '' : substr($scriptPath, 0, $modulePos);
header('Location: ' . $base . '/login.php?siklus=penggajian', true, 303);
exit;
