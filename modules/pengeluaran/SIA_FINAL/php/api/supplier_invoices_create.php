<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {

    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        throw new InvalidArgumentException("Data faktur tidak valid.");
    }

    $invoiceNumber = trim($input['invoice_number'] ?? '');
    $supplierInvoiceNo = trim($input['supplier_invoice_no'] ?? '');
    $poId = (int)($input['po_id'] ?? 0);
    $invoiceDate = $input['invoice_date'] ?? '';
    $dueDate = $input['due_date'] ?? '';
    $createdBy = (int)($input['created_by'] ?? 0);
    $tax = $input['tax_amount'] ?? 0;
    $details = $input['details'] ?? [];

    if (
        !$invoiceNumber ||
        !$supplierInvoiceNo ||
        !$poId ||
        !$invoiceDate ||
        !$dueDate ||
        !$createdBy
    ) {
        throw new InvalidArgumentException(
            "Lengkapi seluruh informasi faktur."
        );
    }

    foreach ([$invoiceDate, $dueDate] as $dateValue) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateValue);

        if (!$date || $date->format('Y-m-d') !== $dateValue) {
            throw new InvalidArgumentException("Format tanggal faktur tidak valid.");
        }
    }

    if ($dueDate < $invoiceDate) {
        throw new InvalidArgumentException(
            "Tanggal jatuh tempo tidak boleh sebelum tanggal faktur."
        );
    }

    if (!is_numeric($tax) || !is_finite((float)$tax) || (float)$tax < 0) {
        throw new InvalidArgumentException("Nilai pajak tidak valid.");
    }

    $tax = round((float)$tax, 2);

    if (!is_array($details) || count($details) === 0) {
        throw new InvalidArgumentException(
            "Faktur harus memiliki minimal satu barang."
        );
    }

    $pdo->beginTransaction();

    // Kunci PO agar faktur tidak diproses bersamaan secara tidak aman
    $stmt = $pdo->prepare("
        SELECT po_id, supplier_id, status
        FROM pg_purchase_orders
        WHERE po_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$poId]);
    $po = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$po) {
        throw new InvalidArgumentException(
            "Purchase Order tidak ditemukan."
        );
    }

    // Pastikan PO memiliki barang yang sudah diterima
    if (!in_array($po['status'], [
        'DIKIRIM',
        'SEBAGIAN_DITERIMA',
        'SELESAI'
    ], true)) {
        throw new InvalidArgumentException(
            "PO belum memiliki status penerimaan yang valid."
        );
    }

    $supplierId = (int)$po['supplier_id'];

    // Periksa karyawan pembuat faktur
    $stmt = $pdo->prepare("
        SELECT employee_id
        FROM pg_employees
        WHERE employee_id = ? AND is_active IS TRUE
    ");

    $stmt->execute([$createdBy]);

    if (!$stmt->fetch()) {
        throw new InvalidArgumentException(
            "Karyawan pembuat faktur tidak ditemukan atau tidak aktif."
        );
    }

    // Ambil dan kunci detail PO
    $stmt = $pdo->prepare("
        SELECT
            po_detail_id,
            item_id,
            quantity,
            unit_price,
            received_quantity
        FROM pg_purchase_order_details
        WHERE po_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$poId]);

    $poDetails = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $poDetails[(int)$row['po_detail_id']] = $row;
    }

    $cleanDetails = [];
    $seen = [];
    $subtotal = 0;

    foreach ($details as $detail) {

        if (!is_array($detail)) {
            throw new InvalidArgumentException(
                "Format rincian faktur tidak valid."
            );
        }

        $poDetailId = (int)($detail['po_detail_id'] ?? 0);
        $quantity = $detail['quantity'] ?? null;
        $unitPrice = $detail['unit_price'] ?? null;

        if (
            !$poDetailId ||
            !isset($poDetails[$poDetailId]) ||
            isset($seen[$poDetailId])
        ) {
            throw new InvalidArgumentException(
                "Rincian barang PO tidak valid atau terduplikasi."
            );
        }

        $seen[$poDetailId] = true;

        if (
            !is_numeric($quantity) ||
            !is_numeric($unitPrice) ||
            !is_finite((float)$quantity) ||
            !is_finite((float)$unitPrice)
        ) {
            throw new InvalidArgumentException(
                "Kuantitas atau harga faktur tidak valid."
            );
        }

        $quantity = round((float)$quantity, 3);
        $unitPrice = round((float)$unitPrice, 2);

        if ($quantity <= 0 || $unitPrice < 0) {
            throw new InvalidArgumentException(
                "Kuantitas harus lebih dari nol dan harga tidak boleh negatif."
            );
        }

        $poDetail = $poDetails[$poDetailId];

        // Simpan harga yang benar-benar tercantum pada faktur pemasok.
        // Perbedaan harga akan ditandai PERLU_REVIEW saat Three-Way Matching.

        // Hitung jumlah yang sudah tercatat pada faktur sebelumnya
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(id.quantity), 0)
            FROM pg_invoice_details id
            JOIN pg_supplier_invoices si
                ON si.invoice_id = id.invoice_id
            WHERE id.po_detail_id = ?
              AND si.status <> 'DITOLAK'
        ");

        $stmt->execute([$poDetailId]);
        $alreadyInvoiced = (float)$stmt->fetchColumn();

        $acceptedQuantity = (float)$poDetail['received_quantity'];

        $remaining = $acceptedQuantity - $alreadyInvoiced;

        if ($quantity > $remaining + 0.001) {
            throw new InvalidArgumentException(
                "Kuantitas faktur melebihi jumlah barang yang lolos QC dan belum ditagihkan."
            );
        }

        $lineTotal = round($quantity * $unitPrice, 2);

        $cleanDetails[] = [
            'po_detail_id' => $poDetailId,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => $lineTotal
        ];

        $subtotal += $lineTotal;
    }

    $subtotal = round($subtotal, 2);
    $total = round($subtotal + $tax, 2);

    // Simpan header faktur
    $stmt = $pdo->prepare("
        INSERT INTO pg_supplier_invoices (
            invoice_number,
            supplier_invoice_no,
            supplier_id,
            po_id,
            invoice_date,
            due_date,
            subtotal,
            tax_amount,
            total_amount,
            outstanding_amount,
            status,
            created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'MENUNGGU_MATCHING', ?)
        RETURNING invoice_id
    ");

    $stmt->execute([
        $invoiceNumber,
        $supplierInvoiceNo,
        $supplierId,
        $poId,
        $invoiceDate,
        $dueDate,
        $subtotal,
        $tax,
        $total,
        $total,
        $createdBy
    ]);

    $invoiceId = (int)$stmt->fetchColumn();
    if ($invoiceId <= 0) throw new RuntimeException("ID faktur gagal dibuat oleh PostgreSQL.");

    // Simpan rincian faktur
    $stmt = $pdo->prepare("
        INSERT INTO pg_invoice_details (
            invoice_id,
            po_detail_id,
            quantity,
            unit_price,
            line_total
        ) VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($cleanDetails as $detail) {
        $stmt->execute([
            $invoiceId,
            $detail['po_detail_id'],
            $detail['quantity'],
            $detail['unit_price'],
            $detail['line_total']
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Faktur Pembelian berhasil disimpan.',
        'data' => [
            'invoice_id' => $invoiceId,
            'invoice_number' => $invoiceNumber,
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'total_amount' => $total,
            'status' => 'MENUNGGU_MATCHING'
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