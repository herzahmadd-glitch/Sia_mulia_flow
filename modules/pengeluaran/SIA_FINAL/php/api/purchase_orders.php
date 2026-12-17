<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {

    $stmt = $pdo->query("
        SELECT
            po.po_id,
            po.po_number,
            po.pr_id,
            pr.pr_number,
            po.supplier_id,
            s.supplier_name,
            po.order_date,
            po.expected_date,
            po.status,
            po.subtotal,
            po.tax_amount,
            po.total_amount AS total,
            po.created_by,
            COUNT(pod.po_detail_id) AS total_items,
            COALESCE(SUM(pod.quantity), 0) AS total_qty

        FROM pg_purchase_orders po

        LEFT JOIN pg_purchase_requisitions pr
            ON pr.pr_id = po.pr_id

        JOIN pg_suppliers s
            ON s.supplier_id = po.supplier_id

        LEFT JOIN pg_purchase_order_details pod
            ON pod.po_id = po.po_id

        GROUP BY
            po.po_id,
            po.po_number,
            po.pr_id,
            pr.pr_number,
            po.supplier_id,
            s.supplier_name,
            po.order_date,
            po.expected_date,
            po.status,
            po.subtotal,
            po.tax_amount,
            po.total_amount,
            po.created_by

        ORDER BY po.po_id DESC
    ");

    echo json_encode([
        'success' => true,
        'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}