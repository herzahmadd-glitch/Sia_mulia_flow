<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../../../../../includes/intercycle.php';
header('Content-Type: application/json');

try {
    $sessionRole = trim((string)($_SESSION['sia_user']['role'] ?? ''));
    if (stripos($sessionRole, 'Manajer') === false) {
        throw new RuntimeException('Hanya akun manajer yang dapat menyetujui hasil review matching.');
    }
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Data review tidak valid.');
    }

    $matchingId = (int)($input['matching_id'] ?? 0);
    $userId = (int)($_SESSION['sia_user_id'] ?? 0);
    $notes = trim($input['notes'] ?? '');

    if (!$matchingId || !$userId) {
        throw new InvalidArgumentException('Sesi login tidak valid. Silakan login kembali.');
    }
    if ($notes === '') {
        throw new InvalidArgumentException('Catatan review wajib diisi sebagai alasan persetujuan selisih.');
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("\n        SELECT m.matching_id, m.invoice_id, m.result, m.notes AS matching_notes,\n               si.status AS invoice_status\n        FROM pg_three_way_matchings m\n        JOIN pg_supplier_invoices si ON si.invoice_id = m.invoice_id\n        WHERE m.matching_id = ?\n        FOR UPDATE\n    ");
    $stmt->execute([$matchingId]);
    $matching = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$matching) {
        throw new InvalidArgumentException('Catatan matching tidak ditemukan.');
    }
    if ($matching['result'] !== 'PERLU_REVIEW' || $matching['invoice_status'] !== 'MENUNGGU_MATCHING') {
        throw new InvalidArgumentException('Catatan ini tidak lagi menunggu review.');
    }

    $stmt = $pdo->prepare("SELECT e.employee_id
                           FROM pg_employee_user_map m
                           JOIN pg_employees e ON e.employee_id=m.employee_id
                           WHERE m.id_user=? AND m.is_active=TRUE AND e.is_active=1
                           LIMIT 1");
    $stmt->execute([$userId]);
    $reviewedBy = (int)$stmt->fetchColumn();
    if (!$reviewedBy) {
        throw new InvalidArgumentException('Akun manajer belum dipetakan ke karyawan aktif. Hubungi administrator untuk mengatur pemetaan akun-karyawan.');
    }

    $reviewNote = 'Review disetujui oleh karyawan #' . $reviewedBy . ': ' . $notes;
    $combinedNotes = trim(($matching['matching_notes'] ?? '') . "\n" . $reviewNote);

    $stmt = $pdo->prepare("UPDATE pg_three_way_matchings SET result = 'COCOK', notes = ?, reviewed_by = ? WHERE matching_id = ?");
    $stmt->execute([$combinedNotes, $reviewedBy, $matchingId]);

    $stmt = $pdo->prepare("UPDATE pg_supplier_invoices SET status = 'TERVERIFIKASI' WHERE invoice_id = ?");
    $stmt->execute([$matching['invoice_id']]);

    // Review selisih disetujui: faktur resmi terverifikasi dan dijurnal satu kali.
    siaPostPurchaseInvoice($pdo, (int)$matching['invoice_id']);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Review disetujui. Faktur telah terverifikasi dan dapat diproses untuk pembayaran.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
