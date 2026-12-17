<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

try {
    $bank_account_id = $data['bank_account_id'] ?? null;
    $account_name = trim($data['name'] ?? '');
    $bank_name = trim($data['bank'] ?? '');
    $account_number = trim($data['number'] ?? '');
    $account_holder = trim($data['owner'] ?? '');
    $balance = $data['balance'] ?? 0;
    $is_active = ($data['status'] ?? 'Aktif') === 'Aktif' ? 1 : 0;

    if (!$bank_account_id) {
        throw new Exception("ID rekening tidak ditemukan.");
    }

    if (
        $account_name === '' ||
        $bank_name === '' ||
        $account_number === '' ||
        $account_holder === ''
    ) {
        throw new Exception("Semua informasi rekening wajib diisi.");
    }

    if (!is_numeric($balance) || $balance < 0) {
        throw new Exception("Saldo tidak valid.");
    }

    $stmt = $pdo->prepare("
        UPDATE pg_bank_accounts
        SET
            account_name = ?,
            bank_name = ?,
            account_number = ?,
            account_holder = ?,
            current_balance = ?,
            is_active = ?
        WHERE bank_account_id = ?
    ");

    $stmt->execute([
        $account_name,
        $bank_name,
        $account_number,
        $account_holder,
        $balance,
        $is_active,
        $bank_account_id
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Rekening bank berhasil diperbarui.'
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getCode() == 23000
            ? 'Nomor rekening sudah digunakan rekening lain.'
            : $e->getMessage()
    ]);

} catch (Exception $e) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
