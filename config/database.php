<?php
// Koneksi MuliaFlow ke Supabase PostgreSQL.
// Password wajib disimpan di Vercel Environment Variables sebagai DB_PASS.

$host = getenv('DB_HOST') ?: 'db.bcflsnzwpcjdwrwhnqjo.supabase.co';
$port = getenv('DB_PORT') ?: '5432';
$name = getenv('DB_NAME') ?: 'postgres';
$user = getenv('DB_USER') ?: 'postgres';
$pass = getenv('DB_PASS') ?: '';

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    if ($pass === '') {
        throw new RuntimeException('DB_PASS belum diatur pada environment.');
    }

    if (!extension_loaded('pdo_pgsql')) {
        throw new RuntimeException('Driver PHP pdo_pgsql tidak tersedia pada runtime.');
    }

    $pdo = new PDO(
        "pgsql:host={$host};port={$port};dbname={$name};sslmode=require",
        $user,
        $pass,
        $options
    );

    $pdo->exec('SET search_path TO public');
} catch (Throwable $e) {
<<<<<<< HEAD
    if (!headers_sent()) {
        http_response_code(503);
    }

    error_log('MuliaFlow PostgreSQL connection failed: ' . $e->getMessage());
    exit('Database MuliaFlow belum tersambung. Periksa konfigurasi dan Runtime Logs.');
}
=======
    http_response_code(503);
    error_log('MuliaFlow DB Error: ' . $e->getMessage());
    exit('Database MuliaFlow belum tersambung.');
}
>>>>>>> a60c374 (Fix config/database.php)
