<?php
require_once __DIR__ . '/includes/bootstrap.php';
$target = empty($_SESSION['user']) ? 'login.php' : 'dashboard.php';
header('Location: ' . appUrl($target));
exit;
