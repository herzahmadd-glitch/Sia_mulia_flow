<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("
        SELECT
            bank_account_id,
            account_name AS name,
            bank_name AS bank,
            account_number AS number,
            account_holder AS owner,
            coa_account_id,
            current_balance AS balance,
            CASE
                WHEN is_active = 1 THEN 'Aktif'
                ELSE 'Nonaktif'
            END AS status
        FROM pg_bank_accounts
        WHERE is_active = 1
        ORDER BY bank_account_id ASC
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
