<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/../config/database.php";

try {
    $input = json_decode(file_get_contents("php://input"), true);

    if (
        empty($input["id"]) ||
        empty($input["name"])
    ) {
        throw new Exception("ID dan nama karyawan wajib diisi.");
    }

    $sql = "INSERT INTO pg_employees
            (employee_code, employee_name, phone, position_name, is_active)
            VALUES (:code, :name, :phone, :position, :active)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":code" => $input["id"],
        ":name" => $input["name"],
        ":phone" => $input["phone"] ?? null,
        ":position" => $input["role"] ?? null,
        ":active" => ($input["status"] ?? "Aktif") === "Aktif" ? 1 : 0
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Karyawan berhasil ditambahkan."
    ]);

} catch (PDOException $e) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Gagal menambahkan karyawan. Pastikan ID belum digunakan."
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
