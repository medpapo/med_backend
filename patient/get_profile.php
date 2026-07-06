<?php
// patient/get_profile.php
require_once '../config.php';

// Accept either patient_id OR user_id
$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : 0;
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

try {
    // If user_id is provided, get patient_id first
    if ($user_id > 0) {
        $stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $patient = $stmt->fetch();
        if ($patient) {
            $patient_id = $patient['id'];
        } else {
            echo json_encode([
                "status" => "error",
                "message" => "Patient not found for this user"
            ]);
            exit();
        }
    }
    
    if (!$patient_id) {
        echo json_encode([
            "status" => "error",
            "message" => "Patient ID or User ID required"
        ]);
        exit();
    }
    
    // Get patient info from patients table with user details
    $stmt = $pdo->prepare("
        SELECT 
            u.id as user_id,
            u.full_name,
            u.email,
            u.phone,
            u.profile_photo_url,
            u.role,
            u.is_active,
            p.id as patient_id,
            p.gender,
            p.date_of_birth,
            p.address,
            p.blood_group,
            p.emergency_contact_name,
            p.emergency_contact_phone,
            p.medical_history_summary
        FROM patients p
        INNER JOIN users u ON p.user_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch();
    
    if ($patient) {
        echo json_encode([
            "status" => "success",
            "data" => [
                'id' => (string)$patient['patient_id'],
                'user_id' => (string)$patient['user_id'],
                'full_name' => $patient['full_name'],
                'email' => $patient['email'],
                'phone' => $patient['phone'],
                'profile_photo_url' => $patient['profile_photo_url'],
                'gender' => $patient['gender'],
                'date_of_birth' => $patient['date_of_birth'],
                'address' => $patient['address'],
                'blood_group' => $patient['blood_group'],
                'emergency_contact' => $patient['emergency_contact_name'],
                'emergency_phone' => $patient['emergency_contact_phone'],
                'medical_history' => $patient['medical_history_summary']
            ]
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
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>