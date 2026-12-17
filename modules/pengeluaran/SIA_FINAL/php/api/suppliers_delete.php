<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $supplierId = (int)($input['supplier_id'] ?? 0);
    if ($supplierId <= 0) {
        throw new InvalidArgumentException('ID pemasok tidak valid.');
    }

    // Data pemasok disimpan untuk menjaga riwayat PO dan faktur.
    $stmt = $pdo->prepare('UPDATE pg_suppliers SET is_active = 0 WHERE supplier_id = ? AND is_active = 1');
    $stmt->execute([$supplierId]);
    if ($stmt->rowCount() === 0) {
        throw new InvalidArgumentException('Pemasok tidak ditemukan atau sudah nonaktif.');
    }

    echo json_encode(['success' => true, 'message' => 'Pemasok berhasil dinonaktifkan.']);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
