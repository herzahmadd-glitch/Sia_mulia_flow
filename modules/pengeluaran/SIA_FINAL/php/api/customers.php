<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("
        SELECT
            customer_id,
            customer_code AS id,
            customer_name AS name,
            customer_type AS type,
            phone,
            credit_limit AS credit,
            CASE
                WHEN is_active = 1 THEN 'Aktif'
                ELSE 'Nonaktif'
            END AS status,
            address
        FROM pg_customers
        ORDER BY customer_id ASC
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
