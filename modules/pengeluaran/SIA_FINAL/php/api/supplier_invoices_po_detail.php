<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $poId = filter_var(
        $_GET['po_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$poId) {
        throw new Exception('ID Purchase Order tidak valid.');
    }

    $stmt = $pdo->prepare("
        SELECT
            po.po_id,
            po.po_number,
            po.supplier_id,
            s.supplier_name,
            po.status
        FROM pg_purchase_orders po
        JOIN pg_suppliers s
            ON s.supplier_id = po.supplier_id
        WHERE po.po_id = ?
          AND po.status IN (
              'DIKIRIM',
              'SEBAGIAN_DITERIMA',
              'SELESAI'
          )
    ");

    $stmt->execute([$poId]);
    $po = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$po) {
        throw new Exception(
            'Purchase Order tidak ditemukan atau belum dapat ditagihkan.'
        );
    }

    $detailStmt = $pdo->prepare("
        SELECT
            pod.po_detail_id,
            pod.item_id,
            i.item_code,
            i.item_name,
            i.unit,
            pod.quantity,
            pod.unit_price,
            pod.received_quantity,

            (
                pod.received_quantity - COALESCE((
                    SELECT SUM(id.quantity)
                    FROM pg_invoice_details id
                    JOIN pg_supplier_invoices si
                        ON si.invoice_id = id.invoice_id
                    WHERE id.po_detail_id = pod.po_detail_id
                      AND si.status <> 'DITOLAK'
                ), 0)
            ) AS remaining_quantity

        FROM pg_purchase_order_details pod

        JOIN pg_items i
            ON i.item_id = pod.item_id

        WHERE pod.po_id = ?

        HAVING remaining_quantity > 0
    ");

    $detailStmt->execute([$poId]);

    $po['details'] = $detailStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $po
    ]);

} catch (Throwable $e) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}