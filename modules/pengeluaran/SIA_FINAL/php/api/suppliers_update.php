<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);

    $stmt = $pdo->prepare("
        UPDATE pg_suppliers SET
            supplier_code = :code,
            supplier_name = :name,
            supplier_type = :type,
            phone = :phone,
            payment_term_days = :term,
            address = :address,
            is_active = :status
        WHERE supplier_id = :supplier_id
    ");

    $stmt->execute([
        ':code' => $input['id'],
        ':name' => $input['name'],
        ':type' => $input['type'] ?? null,
        ':phone' => $input['phone'] ?? null,
        ':term' => $input['term'] ?? null,
        ':address' => $input['address'] ?? null,
        ':status' => ($input['status'] ?? 'Aktif') === 'Aktif' ? 1 : 0,
        ':supplier_id' => $input['supplier_id']
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Pemasok berhasil diperbarui'
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
