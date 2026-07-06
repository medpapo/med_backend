<?php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['appointment_id'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing appointment ID"
    ]);
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Update appointment status
    $stmt = $pdo->prepare("
        UPDATE appointments 
        SET status = 'cancelled' 
        WHERE id = ?
    ");
    $stmt->execute([$data['appointment_id']]);
    
    // Update consultation status
    $stmt = $pdo->prepare("
        UPDATE consultations 
        SET status = 'cancelled' 
        WHERE appointment_id = ?
    ");
    $stmt->execute([$data['appointment_id']]);
    
    $pdo->commit();
    
    echo json_encode([
        "status" => "success",
        "message" => "Consultation cancelled successfully"
    ]);
} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode([
        "status" => "error",
        "message" => "Failed to cancel consultation: " . $e->getMessage()
    ]);
}
?>