<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

try {
    $id = (int)($data['account_id'] ?? 0);

    if ($id <= 0) {
        throw new Exception("ID akun tidak valid.");
    }

    $stmt = $pdo->prepare("
        UPDATE pg_chart_of_accounts
        SET is_active = 0
        WHERE account_id = ?
    ");

    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        throw new Exception("Akun tidak ditemukan atau sudah nonaktif.");
    }

    echo json_encode([
        'success' => true,
        'message' => 'Akun COA berhasil dinonaktifkan.'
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
