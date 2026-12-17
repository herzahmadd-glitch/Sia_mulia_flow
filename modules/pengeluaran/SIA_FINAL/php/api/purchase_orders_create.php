<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {

    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        throw new InvalidArgumentException("Data PO tidak valid.");
    }

    $poNumber = trim($input['po_number'] ?? '');
    $prId = (int)($input['pr_id'] ?? 0);
    $supplierId = (int)($input['supplier_id'] ?? 0);
    $createdBy = (int)($input['created_by'] ?? 0);
    $orderDate = $input['order_date'] ?? '';
    $expectedDate = $input['expected_date'] ?? null;
    $taxRaw = $input['tax_amount'] ?? 0;
    $notes = $input['notes'] ?? null;
    $details = $input['details'] ?? [];

    if (!$poNumber || !$prId || !$supplierId || !$createdBy || !$orderDate) {
        throw new InvalidArgumentException("Lengkapi semua informasi PO.");
    }
    if (!preg_match('/^[A-Za-z0-9-]+$/', $poNumber)) {
        throw new InvalidArgumentException("Nomor PO tidak valid.");
    }
    $orderDateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $orderDate);
    if (!$orderDateValue || $orderDateValue->format('Y-m-d') !== $orderDate) {
        throw new InvalidArgumentException("Tanggal pemesanan tidak valid.");
    }
    if ($expectedDate !== null && $expectedDate !== '') {
        $expectedDateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $expectedDate);
        if (!$expectedDateValue || $expectedDateValue->format('Y-m-d') !== $expectedDate) {
            throw new InvalidArgumentException("Tanggal estimasi kedatangan tidak valid.");
        }
        if ($expectedDate < $orderDate) {
            throw new InvalidArgumentException("Tanggal estimasi kedatangan tidak boleh sebelum tanggal PO.");
        }
    } else {
        $expectedDate = null;
    }
    if (!is_numeric($taxRaw) || !is_finite((float)$taxRaw) || (float)$taxRaw < 0) {
        throw new InvalidArgumentException("Pajak tidak boleh negatif.");
    }
    $tax = round((float)$taxRaw, 2);

    if (!is_array($details) || count($details) === 0) {
        throw new InvalidArgumentException("PO harus memiliki minimal satu barang.");
    }

    $pdo->beginTransaction();

    // Periksa PR
    $stmt = $pdo->prepare("
        SELECT pr_id, status
        FROM pg_purchase_requisitions
        WHERE pr_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$prId]);
    $pr = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pr) {
        throw new InvalidArgumentException("Purchase Requisition tidak ditemukan.");
    }

    if ($pr['status'] !== 'DISETUJUI') {
        throw new InvalidArgumentException("PO hanya dapat dibuat dari PR yang sudah disetujui Manajer.");
    }

    // Satu PR hanya dibuatkan satu PO aktif pada versi ini
    $checkPO = $pdo->prepare("
        SELECT COUNT(*)
        FROM pg_purchase_orders
        WHERE pr_id = ? AND status <> 'DIBATALKAN'
    ");

    $checkPO->execute([$prId]);

    if ((int)$checkPO->fetchColumn() > 0) {
        throw new InvalidArgumentException("PR ini sudah memiliki Purchase Order.");
    }

    // Periksa pemasok
    $stmt = $pdo->prepare("
        SELECT supplier_id
        FROM pg_suppliers
        WHERE supplier_id = ? AND is_active IS TRUE
    ");

    $stmt->execute([$supplierId]);

    if (!$stmt->fetch()) {
        throw new InvalidArgumentException("Pemasok tidak ditemukan atau tidak aktif.");
    }

    // Periksa karyawan pembuat
    $stmt = $pdo->prepare("
        SELECT employee_id
        FROM pg_employees
        WHERE employee_id = ? AND is_active IS TRUE
    ");

    $stmt->execute([$createdBy]);

    if (!$stmt->fetch()) {
        throw new InvalidArgumentException("Karyawan tidak ditemukan atau tidak aktif.");
    }

    // Ambil barang yang terdaftar pada PR
    $stmt = $pdo->prepare("
        SELECT
            prd.item_id,
            SUM(prd.quantity) AS requested_quantity,
            (i.is_active IS TRUE) AS item_is_active
        FROM pg_purchase_requisition_details prd
        JOIN pg_items i ON i.item_id = prd.item_id
        WHERE prd.pr_id = ?
        GROUP BY prd.item_id, i.is_active
    ");

    $stmt->execute([$prId]);

    $prItems = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $prItems[(int)$item['item_id']] = $item;
    }

    $subtotal = 0;
    $usedQuantities = [];
    $cleanDetails = [];

    foreach ($details as $detail) {

        $itemId = (int)($detail['item_id'] ?? 0);
        $quantityRaw = $detail['quantity'] ?? null;
        $unitPriceRaw = $detail['unit_price'] ?? null;

        if (!$itemId || !is_numeric($quantityRaw) || !is_finite((float)$quantityRaw) || !is_numeric($unitPriceRaw) || !is_finite((float)$unitPriceRaw)) {
            throw new InvalidArgumentException("Jumlah dan harga barang tidak valid.");
        }
        $quantity = round((float)$quantityRaw, 3);
        $unitPrice = round((float)$unitPriceRaw, 2);

        if ($quantity <= 0 || $unitPrice < 0) {
            throw new InvalidArgumentException("Jumlah dan harga barang tidak valid.");
        }

        if (!isset($prItems[$itemId])) {
            throw new InvalidArgumentException("Barang tidak terdaftar pada PR.");
        }

        if (!$prItems[$itemId]['item_is_active']) {
            throw new InvalidArgumentException("Barang tidak aktif.");
        }

        $usedQuantities[$itemId] =
            ($usedQuantities[$itemId] ?? 0) + $quantity;

        if ($usedQuantities[$itemId] > (float)$prItems[$itemId]['requested_quantity'] + 0.001) {
            throw new InvalidArgumentException("Jumlah PO melebihi jumlah permintaan PR.");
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

    // Simpan PO utama
    $stmt = $pdo->prepare("
        INSERT INTO pg_purchase_orders (
            po_number,
            pr_id,
            supplier_id,
            order_date,
            expected_date,
            status,
            subtotal,
            tax_amount,
            total_amount,
            created_by,
            notes
        ) VALUES (
            :po_number,
            :pr_id,
            :supplier_id,
            :order_date,
            :expected_date,
            'DRAFT',
            :subtotal,
            :tax_amount,
            :total_amount,
            :created_by,
            :notes
        )
        RETURNING po_id
    ");

    $stmt->execute([
        ':po_number' => $poNumber,
        ':pr_id' => $prId,
        ':supplier_id' => $supplierId,
        ':order_date' => $orderDate,
        ':expected_date' => $expectedDate ?: null,
        ':subtotal' => $subtotal,
        ':tax_amount' => $tax,
        ':total_amount' => $total,
        ':created_by' => $createdBy,
        ':notes' => $notes
    ]);

    $poId = (int)$stmt->fetchColumn();
    if ($poId <= 0) {
        throw new RuntimeException("ID PO gagal dibuat oleh PostgreSQL.");
    }

    // Simpan rincian PO
    $stmt = $pdo->prepare("
        INSERT INTO pg_purchase_order_details (
            po_id,
            item_id,
            quantity,
            unit_price,
            line_total
        ) VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($cleanDetails as $detail) {
        $stmt->execute([
            $poId,
            $detail['item_id'],
            $detail['quantity'],
            $detail['unit_price'],
            $detail['line_total']
        ]);
    }

    // Tandai PR sedang diproses
    $stmt = $pdo->prepare("
        UPDATE pg_purchase_requisitions
        SET status = 'DIPROSES'
        WHERE pr_id = ?
    ");

    $stmt->execute([$prId]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Purchase Order berhasil dibuat.',
        'data' => [
            'po_id' => $poId,
            'po_number' => $poNumber,
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'total' => $total
        ]
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(
        $e instanceof InvalidArgumentException ? 422 : 500
    );

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}