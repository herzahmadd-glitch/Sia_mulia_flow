<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("
        SELECT
            i.item_id,
            i.item_code AS id,
            i.item_name AS name,
            CASE
                WHEN i.item_type = 'BAHAN_BAKU' THEN 'Bahan Baku'
                WHEN i.item_type = 'PENOLONG' THEN 'Kemasan'
                WHEN i.item_type = 'BARANG_JADI' THEN 'Barang Jadi'
                ELSE 'Lainnya'
            END AS category,
            i.unit,
            COALESCE(SUM(m.quantity_in - m.quantity_out), 0) AS stock,
            i.min_stock AS minimum,
            i.standard_cost,
            i.selling_price
        FROM pg_items i
        LEFT JOIN pg_inventory_movements m
            ON i.item_id = m.item_id
        WHERE i.is_active = 1
        GROUP BY
            i.item_id,
            i.item_code,
            i.item_name,
            i.item_type,
            i.unit,
            i.min_stock,
            i.standard_cost,
            i.selling_price
        ORDER BY i.item_id ASC
    ");

    echo json_encode([
        'success' => true,
        'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
