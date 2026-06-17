<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];

// FETCH ALL USERS FOR MANAGEMENT
if ($method === 'GET') {
    try {
        $stmt = $pdo->query("SELECT id, name, email, role, is_active, created_at FROM users WHERE role != 'admin' ORDER BY created_at DESC");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(["status" => "success", "data" => $users]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}

// TOGGLE USER LIFECYCLE (SUSPEND/ACTIVATE)
if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['user_id']) || !isset($data['is_active'])) {
        echo json_encode(["status" => "error", "message" => "Missing arguments."]);
        exit();
    }

    try {
        $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        $stmt->execute([$data['is_active'], $data['user_id']]);

        // Log this lifecycle update action to audit records
        $logStmt = $pdo->prepare("INSERT INTO admin_logs (action_type, description, target_user_id) VALUES (?, ?, ?)");
        $statusText = $data['is_active'] ? 'Reactivated' : 'Suspended';
        $logStmt->execute(['USER_LIFECYCLE', "User account status changed to: $statusText", $data['user_id']]);

        echo json_encode(["status" => "success", "message" => "User record updated successfully."]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}
?>