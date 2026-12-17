<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("
        SELECT
            supplier_id,
            supplier_code AS id,
            supplier_name AS name,
            supplier_type AS type,
            phone,
            payment_term_days AS term,
            CASE
                WHEN is_active = 1 THEN 'Aktif'
                ELSE 'Nonaktif'
            END AS status,
            address
        FROM pg_suppliers
        ORDER BY supplier_id ASC
    ");

    echo json_encode([
        'success' => true,
        'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
