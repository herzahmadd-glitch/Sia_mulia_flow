<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../../../../../includes/intercycle.php';

header('Content-Type: application/json');

try {

    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        throw new InvalidArgumentException("Data penerimaan tidak valid.");
    }

    $receiptNumber = trim($input['receipt_number'] ?? '');
    $poId = (int)($input['po_id'] ?? 0);
    $receiptDate = $input['receipt_date'] ?? '';
    $receivedBy = (int)($input['received_by'] ?? 0);
    $inspectedBy = (int)($input['inspected_by'] ?? 0);
    $deliveryNote = trim($input['delivery_note_no'] ?? '');
    $notes = $input['notes'] ?? null;
    $details = $input['details'] ?? [];

    if (
        !$receiptNumber ||
        !$poId ||
        !$receiptDate ||
        !$receivedBy ||
        !$inspectedBy
    ) {
        throw new InvalidArgumentException(
            "Lengkapi seluruh informasi penerimaan dan QC."
        );
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $receiptDate);

    if (!$date || $date->format('Y-m-d') !== $receiptDate) {
        throw new InvalidArgumentException("Tanggal penerimaan tidak valid.");
    }

    if (!is_array($details) || count($details) === 0) {
        throw new InvalidArgumentException("Minimal harus ada satu barang.");
    }

    $pdo->beginTransaction();

    // Periksa dan kunci PO
    $stmt = $pdo->prepare("
        SELECT po_id, status
        FROM pg_purchase_orders
        WHERE po_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$poId]);
    $po = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$po) {
        throw new InvalidArgumentException("Purchase Order tidak ditemukan.");
    }

    // Barang tidak boleh diterima dari PO yang masih berupa draft.
    // Penerimaan hanya dapat dilakukan setelah PO disetujui atau dikirim.
    if (!in_array($po['status'], [
        'DISETUJUI',
        'DIKIRIM',
        'SEBAGIAN_DITERIMA'
    ], true)) {
        throw new InvalidArgumentException(
            "Status PO tidak memungkinkan penerimaan barang."
        );
    }

    // Periksa karyawan penerima dan pemeriksa QC
    foreach ([$receivedBy, $inspectedBy] as $employeeId) {

        $stmt = $pdo->prepare("
            SELECT employee_id
            FROM pg_employees
            WHERE employee_id = ? AND is_active IS TRUE
        ");

        $stmt->execute([$employeeId]);

        if (!$stmt->fetch()) {
            throw new InvalidArgumentException(
                "Karyawan penerima atau pemeriksa QC tidak ditemukan."
            );
        }
    }

    // Ambil dan kunci rincian PO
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
    $totalReceived = 0;
    $totalAccepted = 0;

    foreach ($details as $detail) {

        if (!is_array($detail)) {
            throw new InvalidArgumentException("Format rincian penerimaan tidak valid.");
        }

        $poDetailId = (int)($detail['po_detail_id'] ?? 0);

        $receivedRaw = $detail['quantity_received'] ?? null;
        $acceptedRaw = $detail['quantity_accepted'] ?? null;
        $rejectedRaw = $detail['quantity_rejected'] ?? null;

        if (
            !is_numeric($receivedRaw) || !is_finite((float)$receivedRaw) ||
            !is_numeric($acceptedRaw) || !is_finite((float)$acceptedRaw) ||
            !is_numeric($rejectedRaw) || !is_finite((float)$rejectedRaw)
        ) {
            throw new InvalidArgumentException(
                "Jumlah diterima, lolos QC, dan ditolak harus berupa angka yang valid."
            );
        }

        $received = (float)$receivedRaw;
        $accepted = (float)$acceptedRaw;
        $rejected = (float)$rejectedRaw;

        if (
            !$poDetailId ||
            !isset($poDetails[$poDetailId]) ||
            isset($seen[$poDetailId])
        ) {
            throw new InvalidArgumentException(
                "Rincian PO tidak valid atau terduplikasi."
            );
        }

        $seen[$poDetailId] = true;

        if (
            !is_finite($received) ||
            !is_finite($accepted) ||
            !is_finite($rejected) ||
            $received <= 0 ||
            $accepted < 0 ||
            $rejected < 0
        ) {
            throw new InvalidArgumentException(
                "Jumlah penerimaan dan hasil QC tidak valid."
            );
        }

        $received = round($received, 3);
        $accepted = round($accepted, 3);
        $rejected = round($rejected, 3);

        if (abs(($accepted + $rejected) - $received) > 0.001) {
            throw new InvalidArgumentException(
                "Jumlah lolos QC dan ditolak harus sama dengan jumlah diterima."
            );
        }

        $poDetail = $poDetails[$poDetailId];

        $remaining = (float)$poDetail['quantity']
            - (float)$poDetail['received_quantity'];

        // Jumlah fisik yang datang (termasuk barang yang ditolak QC)
        // tidak boleh melampaui sisa kuantitas PO. Barang ditolak dapat
        // diganti pada penerimaan berikutnya karena hanya kuantitas accepted
        // yang menambah received_quantity PO.
        if ($received > $remaining + 0.001) {
            throw new InvalidArgumentException(
                "Jumlah fisik diterima melebihi sisa kuantitas pesanan PO."
            );
        }

        if ($accepted > 0 && $rejected > 0) {
            $qcResult = 'LOLOS_SEBAGIAN';
        } elseif ($accepted > 0) {
            $qcResult = 'LOLOS';
        } else {
            $qcResult = 'GAGAL';
        }

        $cleanDetails[] = [
            'po_detail_id' => $poDetailId,
            'received' => $received,
            'accepted' => $accepted,
            'rejected' => $rejected,
            'result' => $qcResult,
            'notes' => $detail['notes'] ?? null
        ];

        $totalReceived += $received;
        $totalAccepted += $accepted;
    }

    // Tentukan status penerimaan
    if ($totalAccepted <= 0) {
        $receiptStatus = 'DITOLAK';
    } elseif (abs($totalAccepted - $totalReceived) < 0.001) {
        $receiptStatus = 'DITERIMA';
    } else {
        $receiptStatus = 'DITERIMA_SEBAGIAN';
    }

    // Simpan header penerimaan
    $stmt = $pdo->prepare("
        INSERT INTO pg_goods_receipts (
            receipt_number,
            po_id,
            receipt_date,
            received_by,
            delivery_note_no,
            status,
            notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
        RETURNING receipt_id
    ");

    $stmt->execute([
        $receiptNumber,
        $poId,
        $receiptDate,
        $receivedBy,
        $deliveryNote,
        $receiptStatus,
        $notes
    ]);

    $receiptId = (int)$stmt->fetchColumn();
    if ($receiptId <= 0) throw new RuntimeException('ID penerimaan gagal dibuat oleh PostgreSQL.');

    // Simpan detail penerimaan dan hasil pemeriksaan QC
    foreach ($cleanDetails as $detail) {

        $stmt = $pdo->prepare("
            INSERT INTO pg_goods_receipt_details (
                receipt_id,
                po_detail_id,
                quantity_received,
                quantity_accepted,
                quantity_rejected
            ) VALUES (?, ?, ?, ?, ?)
            RETURNING receipt_detail_id
        ");

        $stmt->execute([
            $receiptId,
            $detail['po_detail_id'],
            $detail['received'],
            $detail['accepted'],
            $detail['rejected']
        ]);

        $receiptDetailId = (int)$stmt->fetchColumn();
        if ($receiptDetailId <= 0) throw new RuntimeException('ID detail penerimaan gagal dibuat oleh PostgreSQL.');

        $stmt = $pdo->prepare("
            INSERT INTO pg_quality_inspections (
                receipt_detail_id,
                inspection_date,
                inspected_by,
                result,
                accepted_quantity,
                rejected_quantity,
                notes
            ) VALUES (?, NOW(), ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $receiptDetailId,
            $inspectedBy,
            $detail['result'],
            $detail['accepted'],
            $detail['rejected'],
            $detail['notes']
        ]);

        // Jumlah yang lolos QC dihitung sebagai penerimaan PO
        $stmt = $pdo->prepare("
            UPDATE pg_purchase_order_details
            SET received_quantity = received_quantity + ?
            WHERE po_detail_id = ?
        ");

        $stmt->execute([
            $detail['accepted'],
            $detail['po_detail_id']
        ]);

        // Barang hanya menambah stok setelah dinyatakan lolos QC.
        if ($detail['accepted'] > 0) {
            $poDetail = $poDetails[$detail['po_detail_id']];
            $movement = $pdo->prepare("
                INSERT INTO pg_inventory_movements (
                    item_id, movement_type, reference_type, reference_id,
                    quantity_in, quantity_out, unit_cost
                ) VALUES (?, 'PENERIMAAN_PEMBELIAN', 'GOODS_RECEIPT', ?, ?, 0, ?)
            ");
            $movement->execute([
                (int)$poDetail['item_id'],
                $receiptId,
                $detail['accepted'],
                (float)$poDetail['unit_price']
            ]);

            // Jika item dipetakan, stok bahan baku Produksi ikut bertambah
            // setelah lolos QC. Referensi per detail mencegah mutasi ganda.
            $mapQ = $pdo->prepare("SELECT id_tujuan, faktor_konversi FROM sia_pemetaan_persediaan
                WHERE jenis_integrasi='PEMBELIAN_KE_PRODUKSI' AND id_sumber=? AND aktif IS TRUE");
            $mapQ->execute([(string)$poDetail['item_id']]);
            $map = $mapQ->fetch(PDO::FETCH_ASSOC);
            if ($map) {
                $conversionFactor = (float)$map['faktor_konversi'];
                if (!is_finite($conversionFactor) || $conversionFactor <= 0) {
                    throw new RuntimeException('Faktor konversi pemetaan persediaan harus lebih besar dari nol.');
                }
                $targetQty = round((float)$detail['accepted'] * $conversionFactor, 3);
                $targetUnitCost = (float)$poDetail['unit_price'] / $conversionFactor;
                if (!is_finite($targetQty) || !is_finite($targetUnitCost)) {
                    throw new RuntimeException('Nilai konversi kuantitas atau biaya persediaan tidak valid.');
                }
                $materialQ = $pdo->prepare("SELECT id_bahan, stok_saat_ini, harga_rata_rata
                    FROM pr_bahan_baku WHERE id_bahan=? AND status_aktif=1 FOR UPDATE");
                $materialQ->execute([$map['id_tujuan']]);
                $material = $materialQ->fetch(PDO::FETCH_ASSOC);
                if (!$material) {
                    throw new RuntimeException('Pemetaan persediaan mengarah ke bahan Produksi yang tidak aktif/tidak ditemukan.');
                }
                $sourceRef = 'PGD' . $receiptDetailId;
                $dupQ = $pdo->prepare("SELECT 1 FROM pr_mutasi_stok WHERE no_referensi=? AND id_item=? AND jenis_item='Bahan' AND jenis_mutasi='Masuk' LIMIT 1");
                $dupQ->execute([$sourceRef, $map['id_tujuan']]);
                if (!$dupQ->fetchColumn()) {
                    $oldQty = (float)$material['stok_saat_ini'];
                    $oldCost = (float)$material['harga_rata_rata'];
                    $newQty = $oldQty + $targetQty;
                    $newAverage = $newQty > 0 ? (($oldQty * $oldCost) + ($targetQty * $targetUnitCost)) / $newQty : $targetUnitCost;
                    $updMaterial = $pdo->prepare("UPDATE pr_bahan_baku SET stok_saat_ini=?, harga_rata_rata=? WHERE id_bahan=?");
                    $updMaterial->execute([$newQty, round($newAverage, 2), $map['id_tujuan']]);
                    $insMaterialMove = $pdo->prepare("INSERT INTO pr_mutasi_stok
                        (tanggal,jenis_item,id_item,jenis_mutasi,qty,no_referensi,nilai_mutasi)
                        VALUES (NOW(),'Bahan',?,'Masuk',?,?,?)");
                    $insMaterialMove->execute([$map['id_tujuan'], $targetQty, $sourceRef, round($targetQty * $targetUnitCost, 2)]);
                }
            }
        }
    }

    // Perbarui status PO
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_items,
            SUM(
                CASE
                    WHEN received_quantity >= quantity
                    THEN 1 ELSE 0
                END
            ) AS completed_items,
            SUM(received_quantity) AS total_accepted
        FROM pg_purchase_order_details
        WHERE po_id = ?
    ");

    $stmt->execute([$poId]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        (int)$summary['total_items'] > 0 &&
        (int)$summary['total_items'] === (int)$summary['completed_items']
    ) {
        $poStatus = 'SELESAI';
    } elseif ((float)$summary['total_accepted'] > 0) {
        $poStatus = 'SEBAGIAN_DITERIMA';
    } else {
        $poStatus = 'DIKIRIM';
    }

    $stmt = $pdo->prepare("
        UPDATE pg_purchase_orders
        SET status = ?
        WHERE po_id = ?
    ");

    $stmt->execute([$poStatus, $poId]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Penerimaan barang dan pemeriksaan QC berhasil disimpan.',
        'data' => [
            'receipt_id' => $receiptId,
            'receipt_number' => $receiptNumber,
            'receipt_status' => $receiptStatus,
            'po_status' => $poStatus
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
