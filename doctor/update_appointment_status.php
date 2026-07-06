<?php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['appointment_id']) || !isset($data['status'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing required fields: appointment_id and status"
    ]);
    exit();
}

$allowedStatuses = ['pending', 'active', 'accepted', 'completed', 'rejected'];
if (!in_array($data['status'], $allowedStatuses)) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid status. Allowed: " . implode(', ', $allowedStatuses)
    ]);
    exit();
}

try {
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->execute([$data['status'], $data['appointment_id']]);
    
    if (isset($data['consultation_status'])) {
        $stmt = $pdo->prepare("UPDATE consultations SET status = ? WHERE appointment_id = ?");
        $stmt->execute([$data['consultation_status'], $data['appointment_id']]);
    }
    
    $pdo->commit();
    
    echo json_encode([
        "status" => "success",
        "message" => "Appointment status updated successfully"
    ]);
} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>