<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        $stmt = $conn->query("SELECT id, full_name, role, email, is_active FROM users WHERE role != 'admin' ORDER BY id DESC");
        echo json_encode(["status" => "success", "users" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $action = $data['action'] ?? '';

    try {
        if ($action === 'toggle_status') {
            $stmt = $conn->prepare("UPDATE users SET is_active = !is_active WHERE id = ?");
            $stmt->execute([intval($data['id'])]);
            echo json_encode(["status" => "success", "message" => "Account lifecycle state toggled."]);
        }
        
        if ($action === 'create') {
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)");
            $stmt->execute([$data['full_name'], $data['email'], $hashedPassword, $data['role']]);
            echo json_encode(["status" => "success", "message" => "New user record provisioned successfully."]);
        }

        if ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([intval($data['id'])]);
            echo json_encode(["status" => "success", "message" => "Account dropped from ecosystem."]);
        }
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}