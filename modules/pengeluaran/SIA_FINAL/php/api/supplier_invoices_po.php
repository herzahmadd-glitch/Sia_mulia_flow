<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $sql = "
        SELECT
            po.po_id,
            po.po_number,
            po.supplier_id,
            s.supplier_name,
            po.status
        FROM pg_purchase_orders po
        JOIN pg_suppliers s
            ON s.supplier_id = po.supplier_id
        WHERE po.status IN (
            'DIKIRIM',
            'SEBAGIAN_DITERIMA',
            'SELESAI'
        )
        AND EXISTS (
            SELECT 1
            FROM pg_purchase_order_details pod
            WHERE pod.po_id = po.po_id
              AND pod.received_quantity > (
                  SELECT COALESCE(SUM(id.quantity), 0)
                  FROM pg_invoice_details id
                  JOIN pg_supplier_invoices si
                    ON si.invoice_id = id.invoice_id
                  WHERE id.po_detail_id = pod.po_detail_id
                    AND si.status <> 'DITOLAK'
              )
        )
        ORDER BY po.po_id DESC
    ";

    $stmt = $pdo->query($sql);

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
