<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Data Purchase Order tidak valid.');
    }

    $poId = (int)($input['po_id'] ?? 0);
    $prId = (int)($input['pr_id'] ?? 0);
    $supplierId = (int)($input['supplier_id'] ?? 0);
    $createdBy = (int)($input['created_by'] ?? 0);
    $orderDate = $input['order_date'] ?? '';
    $expectedDate = $input['expected_date'] ?? null;
    $tax = $input['tax_amount'] ?? null;
    $notes = trim($input['notes'] ?? '');
    $details = $input['details'] ?? [];

    if (!$poId || !$prId || !$supplierId || !$createdBy || !$orderDate) {
        throw new InvalidArgumentException('Lengkapi seluruh informasi PO.');
    }
    if (!is_numeric($tax) || !is_finite((float)$tax) || (float)$tax < 0) {
        throw new InvalidArgumentException('Pajak tidak boleh negatif.');
    }
    $tax = round((float)$tax, 2);

    foreach ([$orderDate] as $dateValue) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateValue);
        if (!$date || $date->format('Y-m-d') !== $dateValue) {
            throw new InvalidArgumentException('Tanggal pemesanan tidak valid.');
        }
    }
    if ($expectedDate !== null && $expectedDate !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $expectedDate);
        if (!$date || $date->format('Y-m-d') !== $expectedDate) {
            throw new InvalidArgumentException('Tanggal estimasi kedatangan tidak valid.');
        }
        if ($expectedDate < $orderDate) {
            throw new InvalidArgumentException('Tanggal estimasi kedatangan tidak boleh sebelum tanggal PO.');
        }
    } else {
        $expectedDate = null;
    }
    if (!is_array($details) || count($details) === 0) {
        throw new InvalidArgumentException('PO harus memiliki minimal satu barang.');
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT po_id, pr_id, status FROM pg_purchase_orders WHERE po_id = ? FOR UPDATE');
    $stmt->execute([$poId]);
    $po = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$po) {
        throw new InvalidArgumentException('Purchase Order tidak ditemukan.');
    }
    if ($po['status'] !== 'DRAFT') {
        throw new InvalidArgumentException('Hanya PO berstatus DRAFT yang dapat diedit.');
    }
    if ((int)$po['pr_id'] !== $prId) {
        throw new InvalidArgumentException('Referensi PR pada PO tidak boleh diubah.');
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM pg_goods_receipts WHERE po_id = ?');
    $stmt->execute([$poId]);
    if ((int)$stmt->fetchColumn() > 0) {
        throw new InvalidArgumentException('PO yang sudah memiliki penerimaan barang tidak dapat diedit.');
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM pg_supplier_invoices WHERE po_id = ?');
    $stmt->execute([$poId]);
    if ((int)$stmt->fetchColumn() > 0) {
        throw new InvalidArgumentException('PO yang sudah memiliki faktur tidak dapat diedit.');
    }

    $stmt = $pdo->prepare("SELECT pr_id, status FROM pg_purchase_requisitions WHERE pr_id = ? FOR UPDATE");
    $stmt->execute([$prId]);
    $pr = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pr || $pr['status'] !== 'DIPROSES') {
        throw new InvalidArgumentException('Purchase Requisition sumber PO tidak valid atau statusnya sudah berubah.');
    }

    $stmt = $pdo->prepare('SELECT supplier_id FROM pg_suppliers WHERE supplier_id = ? AND is_active = 1');
    $stmt->execute([$supplierId]);
    if (!$stmt->fetch()) {
        throw new InvalidArgumentException('Pemasok tidak ditemukan atau tidak aktif.');
    }
    $stmt = $pdo->prepare('SELECT employee_id FROM pg_employees WHERE employee_id = ? AND is_active = 1');
    $stmt->execute([$createdBy]);
    if (!$stmt->fetch()) {
        throw new InvalidArgumentException('Karyawan pembuat PO tidak aktif atau tidak ditemukan.');
    }

    $stmt = $pdo->prepare('SELECT prd.item_id, SUM(prd.quantity) AS requested_quantity, i.is_active FROM pg_purchase_requisition_details prd JOIN pg_items i ON i.item_id = prd.item_id WHERE prd.pr_id = ? GROUP BY prd.item_id, i.is_active');
    $stmt->execute([$prId]);
    $prItems = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $prItems[(int)$row['item_id']] = $row;
    }

    $cleanDetails = [];
    $usedQuantities = [];
    $subtotal = 0.0;
    foreach ($details as $detail) {
        $itemId = (int)($detail['item_id'] ?? 0);
        $quantity = $detail['quantity'] ?? null;
        $unitPrice = $detail['unit_price'] ?? null;

        if (!$itemId || !isset($prItems[$itemId])) {
            throw new InvalidArgumentException('Barang PO tidak valid atau bukan bagian dari PR.');
        }
        if (!is_numeric($quantity) || !is_finite((float)$quantity) || !is_numeric($unitPrice) || !is_finite((float)$unitPrice)) {
            throw new InvalidArgumentException('Jumlah atau harga barang tidak valid.');
        }
        $quantity = round((float)$quantity, 3);
        $unitPrice = round((float)$unitPrice, 2);
        if ($quantity <= 0 || $unitPrice < 0) {
            throw new InvalidArgumentException('Jumlah harus lebih dari nol dan harga tidak boleh negatif.');
        }
        if ((int)$prItems[$itemId]['is_active'] !== 1) {
            throw new InvalidArgumentException('Item tidak aktif dan tidak dapat digunakan pada PO.');
        }
        if ($quantity > (float)$prItems[$itemId]['requested_quantity'] + 0.001) {
            throw new InvalidArgumentException('Jumlah PO melebihi jumlah permintaan pada PR.');
        }

        $usedQuantities[$itemId] = ($usedQuantities[$itemId] ?? 0) + $quantity;
        if ($usedQuantities[$itemId] > (float)$prItems[$itemId]['requested_quantity'] + 0.001) {
            throw new InvalidArgumentException('Jumlah PO melebihi jumlah permintaan pada PR.');
        }
        $lineTotal = round($quantity * $unitPrice, 2);
        $subtotal += $lineTotal;
        $cleanDetails[] = [
            'item_id' => $itemId,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => $lineTotal
        ];
    }

    $subtotal = round($subtotal, 2);
    $total = round($subtotal + $tax, 2);

    // Identitas pembuat adalah jejak audit saat PO pertama kali dibuat.
    // Jangan izinkan klien mengganti created_by saat mengedit PO draft.
    $stmt = $pdo->prepare('UPDATE pg_purchase_orders SET supplier_id = ?, order_date = ?, expected_date = ?, subtotal = ?, tax_amount = ?, total_amount = ?, notes = ? WHERE po_id = ?');
    $stmt->execute([$supplierId, $orderDate, $expectedDate, $subtotal, $tax, $total, $notes !== '' ? $notes : null, $poId]);

    $stmt = $pdo->prepare('DELETE FROM pg_purchase_order_details WHERE po_id = ?');
    $stmt->execute([$poId]);

    $stmt = $pdo->prepare('INSERT INTO pg_purchase_order_details (po_id, item_id, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?)');
    foreach ($cleanDetails as $detail) {
        $stmt->execute([$poId, $detail['item_id'], $detail['quantity'], $detail['unit_price'], $detail['line_total']]);
    }

    $pdo->commit();
    echo json_encode([
        'success' => true,
        'message' => 'Purchase Order berhasil diperbarui.',
        'data' => ['po_id' => $poId, 'subtotal' => $subtotal, 'tax_amount' => $tax, 'total_amount' => $total]
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code($e instanceof InvalidArgumentException ? 422 : 500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
