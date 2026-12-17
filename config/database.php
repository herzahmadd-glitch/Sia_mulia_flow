
<?php
// Koneksi MuliaFlow ke Supabase PostgreSQL

$host = getenv('DB_HOST') ?: 'db.bcflsnzwpcjdwrwhnqjo.supabase.co';
$port = getenv('DB_PORT') ?: '5432';
$name = getenv('DB_NAME') ?: 'postgres';
$user = getenv('DB_USER') ?: 'postgres';
$pass = getenv('DB_PASS') ?: 'siamuliaflow';

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    if ($pass === '') {
        throw new RuntimeException('DB_PASS belum diatur');
    }

    $pdo = new PDO(
        "pgsql:host={$host};port={$port};dbname={$name};sslmode=require",
        $user,
        $pass,
        $options
    );

    $pdo->exec('SET search_path TO public');

} catch (Throwable $e) {
    http_response_code(503);
    error_log('MuliaFlow DB Error: ' . $e->getMessage());
    exit('Database MuliaFlow belum tersambung.');
}
