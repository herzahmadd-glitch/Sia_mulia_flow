<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        throw new Exception('Data item tidak valid.');
    }

    $categoryMap = [
        'Bahan Baku' => 'BAHAN_BAKU',
        'Kemasan' => 'PENOLONG',
        'Barang Jadi' => 'BARANG_JADI',
        'Lainnya' => 'LAINNYA'
    ];

    $itemId = (int)($input['item_id'] ?? 0);
    $code = trim($input['id'] ?? '');
    $name = trim($input['name'] ?? '');
    $category = $categoryMap[$input['category'] ?? ''] ?? null;
    $unit = trim($input['unit'] ?? '');
    $minimum = (float)($input['minimum'] ?? 0);

    if ($itemId <= 0 || $code === '' || $name === '' || !$category || $unit === '') {
        throw new Exception('Data item belum lengkap.');
    }

    if ($minimum < 0) {
        throw new Exception('Stok minimum tidak boleh negatif.');
    }

    $stmt = $pdo->prepare("
        UPDATE pg_items
        SET item_code = ?,
            item_name = ?,
            item_type = ?,
            unit = ?,
            min_stock = ?
        WHERE item_id = ?
    ");

    $stmt->execute([
        $code,
        $name,
        $category,
        $unit,
        $minimum,
        $itemId
    ]);

    if ($stmt->rowCount() === 0) {
        $check = $pdo->prepare("SELECT item_id FROM pg_items WHERE item_id = ?");
        $check->execute([$itemId]);

        if (!$check->fetch()) {
            throw new Exception('Item tidak ditemukan.');
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Item berhasil diperbarui.'
    ]);

} catch (Throwable $e) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
