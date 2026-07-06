<?php
require_once '../config.php';

$appointment_id = isset($_GET['appointment_id']) ? intval($_GET['appointment_id']) : 0;

if (!$appointment_id) {
    echo json_encode([
        "status" => "error",
        "message" => "Appointment ID required"
    ]);
    exit();
}

try {
    // Get appointment details
    $stmt = $pdo->prepare("
        SELECT 
            a.id,
            a.patient_id,
            a.patient_name,
            a.doctor_id,
            a.consultation_type,
            a.status,
            u.full_name as doctor_name,
            u.profile_photo_url as doctor_image
        FROM appointments a
        LEFT JOIN users u ON a.doctor_id = u.id
        WHERE a.id = ? AND a.consultation_type = 'Chat'
    ");
    $stmt->execute([$appointment_id]);
    $appointment = $stmt->fetch();
    
    if (!$appointment) {
        echo json_encode([
            "status" => "error",
            "message" => "Chat session not found"
        ]);
        exit();
    }
    
    // Get messages
    $stmt = $pdo->prepare("
        SELECT id, sender_id, message, attachment_url, is_read, sent_at
        FROM messages
        WHERE appointment_id = ?
        ORDER BY sent_at ASC
    ");
    $stmt->execute([$appointment_id]);
    $messages = $stmt->fetchAll();
    
    echo json_encode([
        "status" => "success",
        "data" => [
            "appointment" => $appointment,
            "messages" => $messages
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>