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

    $number = trim($input['pr_number'] ?? '');
    $requestDate = $input['request_date'] ?? '';
    $employeeId = (int)($input['requested_by'] ?? 0);
    $department = trim($input['department'] ?? '');
    $purpose = trim($input['purpose'] ?? '');
    $details = $input['details'] ?? [];

    if (!$number || !$requestDate || !$employeeId || !is_array($details) || count($details) === 0) {
        throw new InvalidArgumentException('Lengkapi nomor, tanggal, pemohon, dan minimal satu barang PR.');
    }
    if (!preg_match('/^[A-Za-z0-9-]+$/', $number)) {
        throw new InvalidArgumentException('Nomor PR tidak valid.');
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $requestDate);
    if (!$date || $date->format('Y-m-d') !== $requestDate) {
        throw new InvalidArgumentException('Tanggal permintaan tidak valid.');
    }

    $pdo->beginTransaction();

    $check = $pdo->prepare('SELECT COUNT(*) FROM pg_purchase_requisitions WHERE pr_number = ?');
    $check->execute([$number]);
    if ((int)$check->fetchColumn() > 0) {
        throw new InvalidArgumentException('Nomor PR sudah digunakan.');
    }

    $employeeCheck = $pdo->prepare('SELECT employee_id FROM pg_employees WHERE employee_id = ? AND is_active IS TRUE');
    $employeeCheck->execute([$employeeId]);
    if (!$employeeCheck->fetch()) {
        throw new InvalidArgumentException('Pemohon tidak ditemukan atau tidak aktif.');
    }

    $itemCheck = $pdo->prepare('SELECT item_id FROM pg_items WHERE item_id = ? AND is_active IS TRUE');
    $detailInsert = $pdo->prepare('INSERT INTO pg_purchase_requisition_details (pr_id, item_id, quantity, needed_date, notes) VALUES (?, ?, ?, ?, ?)');

    $insert = $pdo->prepare("INSERT INTO pg_purchase_requisitions (pr_number, request_date, requested_by, department, purpose, status) VALUES (?, ?, ?, ?, ?, 'DRAFT') RETURNING pr_id");
    $insert->execute([$number, $requestDate, $employeeId, $department ?: null, $purpose ?: null]);
    $prId = (int)$insert->fetchColumn();
    if ($prId <= 0) {
        throw new RuntimeException('ID PR gagal dibuat oleh PostgreSQL.');
    }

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
        } else {
            $neededDate = null;
        }

        $itemCheck->execute([$itemId]);
        if (!$itemCheck->fetch()) {
            throw new InvalidArgumentException('Item tidak ditemukan atau tidak aktif.');
        }

        $detailInsert->execute([$prId, $itemId, round((float)$quantity, 3), $neededDate, trim($detail['notes'] ?? '') ?: null]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Purchase Requisition berhasil dibuat.', 'pr_id' => $prId]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code($e instanceof InvalidArgumentException ? 422 : 500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
