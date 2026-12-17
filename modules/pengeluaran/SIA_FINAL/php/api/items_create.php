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

    $code = trim($input['id'] ?? '');
    $name = trim($input['name'] ?? '');
    $category = $categoryMap[$input['category'] ?? ''] ?? null;
    $unit = trim($input['unit'] ?? '');
    $stock = (float)($input['stock'] ?? 0);
    $minimum = (float)($input['minimum'] ?? 0);

    if ($code === '' || $name === '' || !$category || $unit === '') {
        throw new Exception('Kode, nama, kategori, dan satuan wajib diisi.');
    }

    if ($stock < 0 || $minimum < 0) {
        throw new Exception('Stok tidak boleh negatif.');
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO pg_items
        (item_code, item_name, item_type, unit, min_stock)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $code,
        $name,
        $category,
        $unit,
        $minimum
    ]);

    $itemId = $pdo->lastInsertId();

    if ($stock > 0) {
        $movement = $pdo->prepare("
            INSERT INTO pg_inventory_movements
            (item_id, movement_type, reference_type, reference_id,
             quantity_in, quantity_out, unit_cost)
            VALUES (?, 'SALDO_AWAL', 'MASTER_ITEM', ?, ?, 0, 0)
        ");

        $movement->execute([
            $itemId,
            $itemId,
            $stock
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Item berhasil ditambahkan.'
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
