<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['admin_id']) || !isset($data['is_2fa_enabled'])) {
        echo json_encode(["status" => "error", "message" => "Missing core status data parameters."]);
        exit();
    }

    $adminId = intval($data['admin_id']);
    $status = $data['is_2fa_enabled'] ? 1 : 0;

    try {
        $query = "UPDATE users SET is_2fa_enabled = ? WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$status, $adminId]);

        echo json_encode(["status" => "success", "message" => "Security gateway array flags updated successfully."]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}
?>