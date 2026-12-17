<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/../config/database.php";

try {
    $input = json_decode(file_get_contents("php://input"), true);

    if (empty($input["employee_id"]) || empty($input["id"]) || empty($input["name"])) {
        throw new Exception("Data belum lengkap.");
    }

    $sql = "UPDATE pg_employees SET
            employee_code = :code,
            employee_name = :name,
            phone = :phone,
            position_name = :position,
            is_active = :active
            WHERE employee_id = :employee_id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ":code" => $input["id"],
        ":name" => $input["name"],
        ":phone" => $input["phone"] ?? null,
        ":position" => $input["role"] ?? null,
        ":active" => ($input["status"] ?? "Aktif") === "Aktif" ? 1 : 0,
        ":employee_id" => $input["employee_id"]
    ]);

    echo json_encode(["success" => true]);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Gagal memperbarui data."]);
}
