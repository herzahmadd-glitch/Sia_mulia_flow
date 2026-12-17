<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {

    $prId = filter_var(
        $_GET['pr_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$prId) {
        throw new Exception('ID Purchase Requisition tidak valid.');
    }

    $stmt = $pdo->prepare("
        SELECT
            pr_id,
            pr_number,
            request_date,
            requested_by,
            department,
            purpose,
            status
        FROM pg_purchase_requisitions
        WHERE pr_id = ?
    ");

    $stmt->execute([$prId]);
    $pr = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pr) {
        throw new Exception('Purchase Requisition tidak ditemukan.');
    }

    $detailStmt = $pdo->prepare("
        SELECT
            pr_detail_id,
            item_id,
            quantity,
            needed_date,
            notes
        FROM pg_purchase_requisition_details
        WHERE pr_id = ?
    ");

    $detailStmt->execute([$prId]);

    $pr['details'] = $detailStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $pr
    ]);

} catch (Throwable $e) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}