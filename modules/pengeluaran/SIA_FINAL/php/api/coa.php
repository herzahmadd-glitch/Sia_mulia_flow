<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("
        SELECT
            account_id,
            account_code AS code,
            account_name AS name,
            account_type AS type,
            normal_balance AS normal,
            parent_account_id AS parent,
            CASE
                WHEN is_active = 1 THEN 'Aktif'
                ELSE 'Nonaktif'
            END AS status
        FROM pg_chart_of_accounts
        WHERE is_active = 1
        ORDER BY account_code ASC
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
