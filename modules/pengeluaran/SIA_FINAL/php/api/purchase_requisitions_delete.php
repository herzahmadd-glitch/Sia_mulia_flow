<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);

    $prId = filter_var(
        $input['pr_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$prId) {
        throw new Exception('ID Purchase Requisition tidak valid.');
    }

    $pdo->beginTransaction();

    $check = $pdo->prepare("SELECT status FROM pg_purchase_requisitions WHERE pr_id = ? FOR UPDATE");
    $check->execute([$prId]);
    $pr = $check->fetch(PDO::FETCH_ASSOC);

    if (!$pr) {
        throw new Exception('Purchase Requisition tidak ditemukan.');
    }
    if ($pr['status'] !== 'DRAFT') {
        throw new Exception('Hanya PR berstatus DRAFT yang dapat dihapus.');
    }

    $hasPO = $pdo->prepare("SELECT COUNT(*) FROM pg_purchase_orders WHERE pr_id = ?");
    $hasPO->execute([$prId]);
    if ((int)$hasPO->fetchColumn() > 0) {
        throw new Exception('PR yang sudah memiliki Purchase Order tidak dapat dihapus.');
    }

    $stmt = $pdo->prepare("DELETE FROM pg_purchase_requisitions WHERE pr_id = ?");
    $stmt->execute([$prId]);
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Purchase Requisition berhasil dihapus.'
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}