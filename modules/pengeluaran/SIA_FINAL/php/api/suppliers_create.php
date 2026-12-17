<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);

    $stmt = $pdo->prepare("
        INSERT INTO pg_suppliers (
            supplier_code,
            supplier_name,
            supplier_type,
            phone,
            payment_term_days,
            address,
            is_active
        ) VALUES (
            :code,
            :name,
            :type,
            :phone,
            :term,
            :address,
            :status
        )
    ");

    $stmt->execute([
        ':code' => $input['id'],
        ':name' => $input['name'],
        ':type' => $input['type'] ?? null,
        ':phone' => $input['phone'] ?? null,
        ':term' => $input['term'] ?? null,
        ':address' => $input['address'] ?? null,
        ':status' => ($input['status'] ?? 'Aktif') === 'Aktif' ? 1 : 0
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Pemasok berhasil ditambahkan'
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
