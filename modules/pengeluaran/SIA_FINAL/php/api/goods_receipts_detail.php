<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {

    $receiptId = filter_var(
        $_GET['receipt_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$receiptId) {
        throw new Exception('ID penerimaan tidak valid.');
    }

    $stmt = $pdo->prepare("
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
            gr.notes
        FROM pg_goods_receipts gr
        JOIN pg_purchase_orders po ON po.po_id = gr.po_id
        JOIN pg_employees e ON e.employee_id = gr.received_by
        WHERE gr.receipt_id = ?
    ");

    $stmt->execute([$receiptId]);
    $receipt = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$receipt) {
        throw new Exception('Penerimaan barang tidak ditemukan.');
    }

    $detailStmt = $pdo->prepare("
        SELECT
            grd.receipt_detail_id,
            grd.po_detail_id,
            i.item_code,
            i.item_name,
            i.unit,
            grd.quantity_received,
            grd.quantity_accepted,
            grd.quantity_rejected,
            qi.inspection_date,
            qi.result,
            qi.inspected_by,
            inspector.employee_name AS inspector_name,
            qi.notes AS qc_notes
        FROM pg_goods_receipt_details grd
        JOIN pg_purchase_order_details pod
            ON pod.po_detail_id = grd.po_detail_id
        JOIN pg_items i ON i.item_id = pod.item_id
        LEFT JOIN pg_quality_inspections qi
            ON qi.receipt_detail_id = grd.receipt_detail_id
        LEFT JOIN pg_employees inspector
            ON inspector.employee_id = qi.inspected_by
        WHERE grd.receipt_id = ?
    ");

    $detailStmt->execute([$receiptId]);
    $receipt['details'] = $detailStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $receipt
    ]);

} catch (Throwable $e) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}