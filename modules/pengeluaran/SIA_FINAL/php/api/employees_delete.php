<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $employeeId = (int)($input['employee_id'] ?? 0);
    if ($employeeId <= 0) {
        throw new InvalidArgumentException('ID karyawan tidak valid.');
    }

    // Riwayat transaksi tetap terhubung dengan karyawan; nonaktifkan, jangan hapus fisik.
    $stmt = $pdo->prepare('UPDATE pg_employees SET is_active = 0 WHERE employee_id = ? AND is_active = 1');
    $stmt->execute([$employeeId]);
    if ($stmt->rowCount() === 0) {
        throw new InvalidArgumentException('Karyawan tidak ditemukan atau sudah nonaktif.');
    }

    echo json_encode(['success' => true, 'message' => 'Karyawan berhasil dinonaktifkan.']);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
