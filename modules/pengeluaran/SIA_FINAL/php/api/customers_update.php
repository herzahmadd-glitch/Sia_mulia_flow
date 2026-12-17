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
        UPDATE pg_customers SET
            customer_code = :id,
            customer_name = :name,
            customer_type = :type,
            phone = :phone,
            email = :email,
            credit_limit = :credit,
            is_active = :active,
            address = :address
        WHERE customer_id = :customer_id
    ");

    $stmt->execute([
        ':id' => $data['id'] ?? '',
        ':name' => $data['name'] ?? '',
        ':type' => $data['type'] ?? null,
        ':phone' => $data['phone'] ?? null,
        ':email' => $data['email'] ?? null,
        ':credit' => $data['credit'] ?? 0,
        ':active' => ($data['status'] ?? 'Aktif') === 'Aktif' ? 1 : 0,
        ':address' => $data['address'] ?? null,
        ':customer_id' => $data['customer_id']
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Pelanggan berhasil diperbarui.'
    ]);

} catch (Throwable $e) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
