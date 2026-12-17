<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

try {
    $bank_account_id = $data['bank_account_id'] ?? null;

    if (!$bank_account_id) {
        throw new Exception("ID rekening tidak ditemukan.");
    }

    $stmt = $pdo->prepare("
        UPDATE pg_bank_accounts
        SET is_active = 0
        WHERE bank_account_id = ?
    ");

    $stmt->execute([$bank_account_id]);

    if ($stmt->rowCount() === 0) {
        throw new Exception("Rekening tidak ditemukan atau sudah nonaktif.");
    }

    echo json_encode([
        'success' => true,
        'message' => 'Rekening berhasil dinonaktifkan.'
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);

} catch (Exception $e) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
