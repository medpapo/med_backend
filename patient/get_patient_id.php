<?php
// patient/get_patient_id.php
require_once '../config.php';

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if (!$user_id) {
    echo json_encode([
        "status" => "error",
        "message" => "User ID required"
    ]);
    exit();
}

try {
    // ✅ Include the user's full_name in the query
    $stmt = $pdo->prepare("
        SELECT p.id as patient_id, u.full_name
        FROM patients p
        JOIN users u ON p.user_id = u.id
        WHERE p.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $patient = $stmt->fetch();
    
    if ($patient) {
        echo json_encode([
            "status" => "success",
            "data" => [
                "patient_id" => (string)$patient['patient_id'],
                "user_id" => (string)$user_id,
                "full_name" => $patient['full_name'] // ✅ Now returns the full name
            ]
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Patient not found for this user"
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>