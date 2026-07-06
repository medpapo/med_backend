<?php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['appointment_id']) || !isset($data['symptoms'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing required fields: appointment_id and symptoms"
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("UPDATE appointments SET clinical_issue = ? WHERE id = ?");
    $stmt->execute([$data['symptoms'], $data['appointment_id']]);
    
    echo json_encode([
        "status" => "success",
        "message" => "Symptoms updated successfully"
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>