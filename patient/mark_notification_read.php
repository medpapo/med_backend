<?php
// patient/mark_notification_read.php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

$notification_id = isset($data['notification_id']) ? intval($data['notification_id']) : 0;

if ($notification_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid notification ID"
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET is_read = 1 
        WHERE id = ?
    ");
    $stmt->execute([$notification_id]);
    
    echo json_encode([
        "status" => "success",
        "message" => "Notification marked as read"
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>