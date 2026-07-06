<?php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['consultation_id'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing consultation_id"
    ]);
    exit();
}

try {
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("
        UPDATE consultations 
        SET 
            notes = COALESCE(?, notes),
            diagnosis = COALESCE(?, diagnosis),
            recommendations = COALESCE(?, recommendations),
            status = 'active'
        WHERE id = ?
    ");
    $stmt->execute([
        $data['notes'] ?? null,
        $data['diagnosis'] ?? null,
        $data['recommendations'] ?? null,
        $data['consultation_id']
    ]);
    
    $stmt = $pdo->prepare("
        UPDATE appointments 
        SET status = 'active' 
        WHERE id = (SELECT appointment_id FROM consultations WHERE id = ?)
    ");
    $stmt->execute([$data['consultation_id']]);
    
    $pdo->commit();
    
    echo json_encode([
        "status" => "success",
        "message" => "Consultation notes added successfully"
    ]);
} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>