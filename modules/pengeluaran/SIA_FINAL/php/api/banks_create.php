<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

try {
    $account_name = trim($data['name'] ?? '');
    $bank_name = trim($data['bank'] ?? '');
    $account_number = trim($data['number'] ?? '');
    $account_holder = trim($data['owner'] ?? '');
    $balance = $data['balance'] ?? 0;
    $is_active = ($data['status'] ?? 'Aktif') === 'Aktif' ? 1 : 0;

    if (
        $account_name === '' ||
        $bank_name === '' ||
        $account_number === '' ||
        $account_holder === ''
    ) {
        throw new Exception("Semua informasi rekening wajib diisi.");
    }

    if (!is_numeric($balance) || $balance < 0) {
        throw new Exception("Saldo awal tidak valid.");
    }

    $stmt = $pdo->prepare("
        INSERT INTO pg_bank_accounts (
            account_name,
            bank_name,
            account_number,
            account_holder,
            current_balance,
            is_active
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $account_name,
        $bank_name,
        $account_number,
        $account_holder,
        $balance,
        $is_active
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Rekening bank berhasil ditambahkan.'
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getCode() == 23000
            ? 'Nomor rekening sudah terdaftar.'
            : $e->getMessage()
    ]);

} catch (Exception $e) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
