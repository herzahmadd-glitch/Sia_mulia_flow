<?php
// Akuntansi menggunakan koneksi PostgreSQL pusat MuliaFlow.
require_once dirname(__DIR__, 3) . '/config/database.php';

if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: '');
if (!defined('DB_PORT')) define('DB_PORT', getenv('DB_PORT') ?: '5432');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'postgres');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'postgres');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') ?: '');

function db(): PDO
{
    global $pdo;
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Koneksi PostgreSQL pusat MuliaFlow belum tersedia.');
    }
    return $pdo;
}
