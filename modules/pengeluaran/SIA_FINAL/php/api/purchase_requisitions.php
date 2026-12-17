<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("
        SELECT
            pr.pr_id,
            pr.pr_number AS id,
            pr.request_date AS date,
            e.employee_name AS requester,
            pr.department,
            pr.purpose,
            pr.status,
            COUNT(d.pr_detail_id) AS total_items,
            COALESCE(SUM(d.quantity), 0) AS total_qty
        FROM pg_purchase_requisitions pr
        JOIN pg_employees e
            ON e.employee_id = pr.requested_by
        LEFT JOIN pg_purchase_requisition_details d
            ON d.pr_id = pr.pr_id
        GROUP BY
            pr.pr_id,
            pr.pr_number,
            pr.request_date,
            e.employee_name,
            pr.department,
            pr.purpose,
            pr.status
        ORDER BY pr.pr_id DESC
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
