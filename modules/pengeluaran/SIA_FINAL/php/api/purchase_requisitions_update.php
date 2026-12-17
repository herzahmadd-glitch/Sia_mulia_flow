<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Data PR tidak valid.');
    }

    $prId = filter_var($input['pr_id'] ?? null, FILTER_VALIDATE_INT);
    $requestDate = $input['request_date'] ?? '';
    $employeeId = filter_var($input['requested_by'] ?? null, FILTER_VALIDATE_INT);
    $department = trim($input['department'] ?? '');
    $purpose = trim($input['purpose'] ?? '');
    $details = $input['details'] ?? [];

    if (!$prId || !$employeeId || !$requestDate || !is_array($details) || count($details) === 0) {
        throw new InvalidArgumentException('Lengkapi data PR dan minimal satu barang.');
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $requestDate);
    if (!$date || $date->format('Y-m-d') !== $requestDate) {
        throw new InvalidArgumentException('Tanggal permintaan tidak valid.');
    }

    $pdo->beginTransaction();

    $check = $pdo->prepare('SELECT status FROM pg_purchase_requisitions WHERE pr_id = ? FOR UPDATE');
    $check->execute([$prId]);
    $pr = $check->fetch(PDO::FETCH_ASSOC);
    if (!$pr) {
        throw new InvalidArgumentException('Purchase Requisition tidak ditemukan.');
    }
    if ($pr['status'] !== 'DRAFT') {
        throw new InvalidArgumentException('Hanya PR berstatus DRAFT yang dapat diedit.');
    }

    $employeeCheck = $pdo->prepare('SELECT employee_id FROM pg_employees WHERE employee_id = ? AND is_active IS TRUE');
    $employeeCheck->execute([$employeeId]);
    if (!$employeeCheck->fetch()) {
        throw new InvalidArgumentException('Pemohon tidak ditemukan atau tidak aktif.');
    }

    $itemCheck = $pdo->prepare('SELECT item_id FROM pg_items WHERE item_id = ? AND is_active IS TRUE');
    foreach ($details as $detail) {
        $itemId = filter_var($detail['item_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = $detail['quantity'] ?? null;
        if (!$itemId || !is_numeric($quantity) || !is_finite((float)$quantity) || (float)$quantity <= 0) {
            throw new InvalidArgumentException('Item atau jumlah barang tidak valid.');
        }
        $neededDate = $detail['needed_date'] ?? null;
        if ($neededDate !== null && $neededDate !== '') {
            $needed = DateTimeImmutable::createFromFormat('!Y-m-d', $neededDate);
            if (!$needed || $needed->format('Y-m-d') !== $neededDate) {
                throw new InvalidArgumentException('Tanggal dibutuhkan tidak valid.');
            }
        }
        $itemCheck->execute([$itemId]);
        if (!$itemCheck->fetch()) {
            throw new InvalidArgumentException('Item tidak ditemukan atau tidak aktif.');
        }
    }

    $update = $pdo->prepare('UPDATE pg_purchase_requisitions SET request_date = ?, requested_by = ?, department = ?, purpose = ? WHERE pr_id = ?');
    $update->execute([$requestDate, $employeeId, $department ?: null, $purpose ?: null, $prId]);

    $delete = $pdo->prepare('DELETE FROM pg_purchase_requisition_details WHERE pr_id = ?');
    $delete->execute([$prId]);
    $insert = $pdo->prepare('INSERT INTO pg_purchase_requisition_details (pr_id, item_id, quantity, needed_date, notes) VALUES (?, ?, ?, ?, ?)');

    foreach ($details as $detail) {
        $neededDate = $detail['needed_date'] ?? null;
        $insert->execute([
            $prId,
            (int)$detail['item_id'],
            round((float)$detail['quantity'], 3),
            $neededDate ?: null,
            trim($detail['notes'] ?? '') ?: null
        ]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Purchase Requisition berhasil diperbarui.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code($e instanceof InvalidArgumentException ? 422 : 500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
