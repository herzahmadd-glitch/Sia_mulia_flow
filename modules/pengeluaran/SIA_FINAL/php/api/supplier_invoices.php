<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $sql = "SELECT
                si.invoice_id,
                si.invoice_number,
                si.supplier_invoice_no,
                si.supplier_id,
                s.supplier_name,
                si.po_id,
                po.po_number,
                si.invoice_date,
                si.due_date,
                si.subtotal,
                si.tax_amount,
                si.total_amount,
                si.outstanding_amount,
                si.status
            FROM pg_supplier_invoices si
            JOIN pg_suppliers s ON s.supplier_id = si.supplier_id
            JOIN pg_purchase_orders po ON po.po_id = si.po_id
            ORDER BY si.invoice_id DESC";

    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "data" => $rows
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
