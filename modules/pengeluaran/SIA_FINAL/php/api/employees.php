<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/database.php";

try {
    $sql = "SELECT
                employee_id,
                employee_code AS id,
                employee_name AS name,
                position_name AS role,
                phone,
                CASE
                    WHEN is_active IS TRUE THEN 'Aktif'
                    ELSE 'Nonaktif'
                END AS status
            FROM pg_employees
            ORDER BY employee_id DESC";

    $stmt = $pdo->query($sql);

    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "data" => $employees
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Gagal mengambil data karyawan."
    ]);
}
