<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data) {
        throw new Exception('Data pelanggan tidak valid.');
    }

    $stmt = $pdo->prepare("
        INSERT INTO pg_customers
        (customer_code, customer_name, customer_type, phone, email, credit_limit, is_active, address)
        VALUES
        (:id, :name, :type, :phone, :email, :credit, :active, :address)
    ");

    $stmt->execute([
        ':id' => $data['id'] ?? '',
        ':name' => $data['name'] ?? '',
        ':type' => $data['type'] ?? null,
        ':phone' => $data['phone'] ?? null,
        ':email' => $data['email'] ?? null,
        ':credit' => $data['credit'] ?? 0,
        ':active' => ($data['status'] ?? 'Aktif') === 'Aktif' ? 1 : 0,
        ':address' => $data['address'] ?? null
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Pelanggan berhasil ditambahkan.',
        'customer_id' => $pdo->lastInsertId()
    ]);

} catch (Throwable $e) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
