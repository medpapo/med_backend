<?php
// patient/delete_notification.php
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
        DELETE FROM notifications 
        WHERE id = ?
    ");
    $stmt->execute([$notification_id]);
    
    echo json_encode([
        "status" => "success",
        "message" => "Notification deleted"
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>