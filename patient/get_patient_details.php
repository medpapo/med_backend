<?php
require_once '../config.php';

$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : 12;

try {
    $stmt = $pdo->prepare("
        SELECT 
            u.id as user_id,
            u.full_name,
            u.email,
            u.phone,
            u.profile_photo_url,
            p.gender,
            p.date_of_birth,
            p.address,
            p.blood_group,
            p.emergency_contact_name,
            p.emergency_contact_phone,
            p.medical_history_summary
        FROM users u
        INNER JOIN patients p ON u.id = p.user_id
        WHERE p.id = ?
    ");
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch();
    
    if ($patient) {
        echo json_encode([
            "status" => "success",
            "data" => $patient
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Patient not found"
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to fetch patient: " . $e->getMessage()
    ]);
}
?>