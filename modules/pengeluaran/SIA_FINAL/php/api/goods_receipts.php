<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {

    $stmt = $pdo->query("
        SELECT
            gr.receipt_id,
            gr.receipt_number,
            gr.po_id,
            po.po_number,
            gr.receipt_date,
            gr.received_by,
            e.employee_name AS received_by_name,
            gr.delivery_note_no,
            gr.status,
            COALESCE(SUM(grd.quantity_received), 0) AS total_qty,
            gr.notes

        FROM pg_goods_receipts gr

        JOIN pg_purchase_orders po
            ON po.po_id = gr.po_id

        JOIN pg_employees e
            ON e.employee_id = gr.received_by

        LEFT JOIN pg_goods_receipt_details grd
            ON grd.receipt_id = gr.receipt_id

        GROUP BY
            gr.receipt_id,
            gr.receipt_number,
            gr.po_id,
            po.po_number,
            gr.receipt_date,
            gr.received_by,
            e.employee_name,
            gr.delivery_note_no,
            gr.status,
            gr.notes

        ORDER BY gr.receipt_id DESC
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