<?php
// Koneksi Pengeluaran memakai schema pusat yang sama dengan semua siklus lain.
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: 'sia_mulia_flow';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false];
$ssl = strtolower((string)(getenv('DB_SSL') ?: ''));
if (in_array($ssl, ['1','true','yes','required'], true) && defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
}
try {
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4", $username, $password, $options);
} catch (PDOException $e) {
    http_response_code(503);
    error_log('MuliaFlow expense DB connection failed: ' . $e->getMessage());
    exit('Database MuliaFlow belum tersambung. Periksa DB_HOST, DB_PORT, DB_NAME, DB_USER, dan DB_PASS.');
}
