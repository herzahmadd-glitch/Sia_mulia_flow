<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');
try {
    $sql = "SELECT m.matching_id, m.invoice_id, si.invoice_number, si.supplier_invoice_no,
                   m.po_id, po.po_number, m.receipt_id, gr.receipt_number,
                   m.matched_by, e.employee_name AS matched_by_name, m.matched_at,
                   m.result, m.difference_amount, m.notes
            FROM pg_three_way_matchings m
            JOIN pg_supplier_invoices si ON si.invoice_id=m.invoice_id
            JOIN pg_purchase_orders po ON po.po_id=m.po_id
            JOIN pg_goods_receipts gr ON gr.receipt_id=m.receipt_id
            JOIN pg_employees e ON e.employee_id=m.matched_by
            ORDER BY m.matching_id DESC";
    echo json_encode(['success'=>true,'data'=>$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC)]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
