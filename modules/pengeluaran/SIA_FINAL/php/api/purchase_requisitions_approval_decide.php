<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $user = $_SESSION['sia_user'] ?? [];
    $role = strtolower(trim((string)($user['role'] ?? '')));
    if (strpos($role, 'manajer') === false) {
        http_response_code(403);
        throw new RuntimeException('Hanya Manajer yang berwenang menyetujui atau menolak PR.');
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Data persetujuan PR tidak valid.');
    }

    $prId = filter_var($input['pr_id'] ?? null, FILTER_VALIDATE_INT);
    $decision = strtoupper(trim((string)($input['decision'] ?? '')));
    if (!$prId || !in_array($decision, ['DISETUJUI', 'DITOLAK'], true)) {
        throw new InvalidArgumentException('ID PR atau keputusan tidak valid.');
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT status FROM pg_purchase_requisitions WHERE pr_id = ? FOR UPDATE');
    $stmt->execute([$prId]);
    $pr = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pr) {
        throw new InvalidArgumentException('Purchase Requisition tidak ditemukan.');
    }
    if ($pr['status'] !== 'DRAFT') {
        throw new InvalidArgumentException('PR hanya dapat diputuskan saat berstatus DRAFT.');
    }

    $update = $pdo->prepare('UPDATE pg_purchase_requisitions SET status = ? WHERE pr_id = ? AND status = ?');
    $update->execute([$decision, $prId, 'DRAFT']);
    if ($update->rowCount() !== 1) {
        throw new RuntimeException('Status PR berubah. Muat ulang data sebelum mencoba lagi.');
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => $decision === 'DISETUJUI' ? 'PR berhasil disetujui.' : 'PR berhasil ditolak.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (http_response_code() < 400) {
        http_response_code($e instanceof InvalidArgumentException ? 422 : 500);
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
