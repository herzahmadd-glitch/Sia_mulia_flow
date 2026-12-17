<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

try {
    $id = (int)($data['account_id'] ?? 0);
    $code = trim($data['code'] ?? '');
    $name = trim($data['name'] ?? '');
    $type = strtoupper(trim($data['type'] ?? ''));
    $normal = strtoupper(trim($data['normal'] ?? ''));
    $parent = $data['parent'] ?? null;
    $status = ($data['status'] ?? 'Aktif') === 'Aktif' ? 1 : 0;

    $validTypes = ['ASET', 'LIABILITAS', 'EKUITAS', 'PENDAPATAN', 'BEBAN'];
    $validNormal = ['DEBIT', 'KREDIT'];

    if ($id <= 0 || $code === '' || $name === '') {
        throw new Exception("Data akun tidak lengkap.");
    }

    if (!in_array($type, $validTypes, true)) {
        throw new Exception("Kelompok akun tidak valid.");
    }

    if (!in_array($normal, $validNormal, true)) {
        throw new Exception("Saldo normal tidak valid.");
    }

    if ($parent === '') {
        $parent = null;
    }

    if ($parent !== null && (!ctype_digit((string)$parent) || (int)$parent <= 0 || (int)$parent === $id)) {
        throw new Exception("ID akun induk tidak valid.");
    }

    $stmt = $pdo->prepare("
        UPDATE pg_chart_of_accounts
        SET
            account_code = ?,
            account_name = ?,
            account_type = ?,
            normal_balance = ?,
            parent_account_id = ?,
            is_active = ?
        WHERE account_id = ?
    ");

    $stmt->execute([
        $code,
        $name,
        $type,
        $normal,
        $parent,
        $status,
        $id
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Akun COA berhasil diperbarui.'
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getCode() == 23000
            ? 'Kode akun sudah digunakan atau akun induk tidak valid.'
            : $e->getMessage()
    ]);

} catch (Exception $e) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
