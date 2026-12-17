<?php
// Pengeluaran menggunakan koneksi PostgreSQL pusat MuliaFlow.
require_once dirname(__DIR__, 5) . '/config/database.php';

// Variabel $pdo disediakan oleh config/database.php pusat.
if (!$pdo instanceof PDO) {
    throw new RuntimeException('Koneksi PostgreSQL pusat MuliaFlow belum tersedia.');
}
