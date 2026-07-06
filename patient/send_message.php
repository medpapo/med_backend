<?php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['appointment_id']) || !isset($data['sender_id']) || !isset($data['message'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing required fields: appointment_id, sender_id, and message"
    ]);
    exit();
}

if (empty(trim($data['message']))) {
    echo json_encode([
        "status" => "error",
        "message" => "Message cannot be empty"
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO messages (appointment_id, sender_id, message, attachment_url, is_read, sent_at)
        VALUES (?, ?, ?, ?, 0, NOW())
    ");
    $stmt->execute([
        $data['appointment_id'],
        $data['sender_id'],
        $data['message'],
        $data['attachment_url'] ?? null
    ]);
    
    $message_id = $pdo->lastInsertId();
    
    // Get receiver
    $stmt = $pdo->prepare("SELECT patient_id, doctor_id FROM appointments WHERE id = ?");
    $stmt->execute([$data['appointment_id']]);
    $appointment = $stmt->fetch();
    
    $receiver_id = ($data['sender_id'] == $appointment['patient_id']) 
        ? $appointment['doctor_id'] 
        : $appointment['patient_id'];
    
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
    $stmt->execute([
        $receiver_id,
        'New Message',
        "You have a new message regarding your consultation."
    ]);
    
    echo json_encode([
        "status" => "success",
        "message" => "Message sent successfully",
        "data" => [
            "message_id" => (string)$message_id,
            "sent_at" => date('Y-m-d H:i:s')
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>