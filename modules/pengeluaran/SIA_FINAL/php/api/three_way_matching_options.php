<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');
try {
    $invoices = $pdo->query("SELECT si.invoice_id, si.invoice_number, si.supplier_invoice_no,
                                    si.po_id, po.po_number, s.supplier_name, si.total_amount, si.status
                             FROM pg_supplier_invoices si
                             JOIN pg_purchase_orders po ON po.po_id=si.po_id
                             JOIN pg_suppliers s ON s.supplier_id=si.supplier_id
                             WHERE si.status='MENUNGGU_MATCHING'
                               AND NOT EXISTS (SELECT 1 FROM pg_three_way_matchings m WHERE m.invoice_id=si.invoice_id AND m.result IN ('COCOK','PERLU_REVIEW'))
                             ORDER BY si.invoice_id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $receipts = $pdo->query("SELECT gr.receipt_id, gr.receipt_number, gr.po_id, po.po_number,
                                    gr.receipt_date, gr.status
                             FROM pg_goods_receipts gr
                             JOIN pg_purchase_orders po ON po.po_id=gr.po_id
                             WHERE gr.status IN ('DITERIMA','DITERIMA_SEBAGIAN')
                             ORDER BY gr.receipt_id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $employees = $pdo->query("SELECT employee_id, employee_name FROM pg_employees WHERE is_active IS TRUE ORDER BY employee_name")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'data'=>['invoices'=>$invoices,'receipts'=>$receipts,'employees'=>$employees]]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
