<?php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['appointment_id']) || !isset($data['user_id'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing required fields: appointment_id and user_id"
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("
        UPDATE messages 
        SET is_read = 1 
        WHERE appointment_id = ? AND sender_id != ? AND is_read = 0
    ");
    $stmt->execute([$data['appointment_id'], $data['user_id']]);
    
    echo json_encode([
        "status" => "success",
        "message" => "Messages marked as read"
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>