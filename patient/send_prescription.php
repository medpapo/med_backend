<?php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['consultation_id']) || !isset($data['medication_name']) || !isset($data['dosage'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing required fields"
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO prescriptions (
            consultation_id,
            medication_name,
            dosage,
            duration,
            instructions,
            patient_name,
            diagnosis,
            timing,
            notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $data['consultation_id'],
        $data['medication_name'],
        $data['dosage'],
        $data['duration'] ?? '7 days',
        $data['instructions'] ?? null,
        $data['patient_name'] ?? null,
        $data['diagnosis'] ?? null,
        $data['timing'] ?? 'As needed',
        $data['notes'] ?? null
    ]);
    
    echo json_encode([
        "status" => "success",
        "message" => "Prescription created successfully",
        "data" => ["prescription_id" => $pdo->lastInsertId()]
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to create prescription: " . $e->getMessage()
    ]);
}
?>