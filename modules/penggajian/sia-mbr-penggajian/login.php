<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$base = rtrim((string)($_SESSION['sia_base'] ?? ''), '/');
header('Location: ' . $base . '/login.php?siklus=penggajian'); exit;
