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
    $stmt = $pdo->prepare("
        SELECT 
            vs.id as session_id,
            vs.appointment_id,
            vs.session_link,
            vs.status as session_status,
            vs.duration_minutes,
            vs.started_at,
            a.patient_id,
            a.patient_name,
            a.doctor_id,
            a.appointment_date,
            a.scheduled_time,
            a.consultation_type,
            u.full_name as doctor_name
        FROM video_sessions vs
        INNER JOIN appointments a ON vs.appointment_id = a.id
        LEFT JOIN users u ON a.doctor_id = u.id
        WHERE vs.appointment_id = ?
    ");
    $stmt->execute([$appointment_id]);
    $session = $stmt->fetch();
    
    if ($session) {
        echo json_encode([
            "status" => "success",
            "data" => $session
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Video session not found"
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>