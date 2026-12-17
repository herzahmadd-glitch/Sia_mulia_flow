<?php
// Penerimaan menggunakan koneksi PostgreSQL pusat MuliaFlow.
require_once dirname(__DIR__, 4) . '/config/database.php';

function getPDO(): PDO
{
    global $pdo;
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Koneksi PostgreSQL pusat MuliaFlow belum tersedia.');
    }
    return $pdo;
}
