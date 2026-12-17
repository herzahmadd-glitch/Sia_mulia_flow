<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $itemId = (int)($input['item_id'] ?? 0);

    if ($itemId <= 0) {
        throw new Exception('ID item tidak valid.');
    }

    // Jika item pernah dipakai pada transaksi atau memiliki mutasi stok,
    // nonaktifkan agar seluruh riwayat tetap utuh.
    $check = $pdo->prepare("
        SELECT
            (SELECT COUNT(*) FROM pg_inventory_movements WHERE item_id = ?) +
            (SELECT COUNT(*) FROM pg_purchase_requisition_details WHERE item_id = ?) +
            (SELECT COUNT(*) FROM pg_purchase_order_details WHERE item_id = ?) AS usage_count
    ");
    $check->execute([$itemId, $itemId, $itemId]);

    if ((int)$check->fetchColumn() > 0) {
        $stmt = $pdo->prepare("UPDATE pg_items SET is_active = 0 WHERE item_id = ? AND is_active = 1");
    } else {
        $stmt = $pdo->prepare("DELETE FROM pg_items WHERE item_id = ?");
    }

    $stmt->execute([$itemId]);

    if ($stmt->rowCount() === 0) {
        throw new Exception('Item tidak ditemukan atau sudah dihapus.');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Item berhasil dihapus atau dinonaktifkan.'
    ]);

} catch (Throwable $e) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
