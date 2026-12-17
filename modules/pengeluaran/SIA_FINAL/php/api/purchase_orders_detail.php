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
            po.pr_id,
            pr.pr_number,
            po.supplier_id,
            s.supplier_code,
            s.supplier_name,
            po.order_date,
            po.expected_date,
            po.status,
            po.subtotal,
            po.tax_amount,
            po.total_amount,
            po.created_by,
            e.employee_name,
            po.notes

        FROM pg_purchase_orders po

        LEFT JOIN pg_purchase_requisitions pr
            ON pr.pr_id = po.pr_id

        JOIN pg_suppliers s
            ON s.supplier_id = po.supplier_id

        JOIN pg_employees e
            ON e.employee_id = po.created_by

        WHERE po.po_id = ?
    ");

    $stmt->execute([$poId]);

    $po = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$po) {
        throw new Exception('Purchase Order tidak ditemukan.');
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
            pod.line_total,
            pod.received_quantity

        FROM pg_purchase_order_details pod

        JOIN pg_items i
            ON i.item_id = pod.item_id

        WHERE pod.po_id = ?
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