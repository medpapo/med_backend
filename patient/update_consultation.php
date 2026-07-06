<?php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['appointment_id']) || !isset($data['clinical_issue'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing required fields: appointment_id and clinical_issue"
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("
        UPDATE appointments 
        SET clinical_issue = ? 
        WHERE id = ?
    ");
    $stmt->execute([$data['clinical_issue'], $data['appointment_id']]);
    
    echo json_encode([
        "status" => "success",
        "message" => "Consultation updated successfully"
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to update consultation: " . $e->getMessage()
    ]);
}
?>