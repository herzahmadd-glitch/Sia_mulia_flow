<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data || empty($data['customer_id'])) {
        throw new Exception('ID pelanggan tidak valid.');
    }

    $stmt = $pdo->prepare("
        DELETE FROM pg_customers
        WHERE customer_id = :customer_id
    ");

    $stmt->execute([
        ':customer_id' => $data['customer_id']
    ]);

    if ($stmt->rowCount() === 0) {
        throw new Exception('Pelanggan tidak ditemukan.');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Pelanggan berhasil dihapus.'
    ]);

} catch (Throwable $e) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
