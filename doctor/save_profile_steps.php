<?php
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

$user_id = isset($data['user_id']) ? intval($data['user_id']) : 0;
$full_name = isset($data['full_name']) ? $data['full_name'] : '';
$specialty = isset($data['specialty']) ? $data['specialty'] : 'General Practitioner';
$license_number = isset($data['license_number']) ? $data['license_number'] : '';
$experience_years = isset($data['experience_years']) ? intval($data['experience_years']) : 0;
$hospital_affiliation = isset($data['hospital_affiliation']) ? $data['hospital_affiliation'] : '';
$gender = isset($data['gender']) ? $data['gender'] : 'Male';
$biography = isset($data['biography']) ? $data['biography'] : '';
$categories_treated = isset($data['categories_treated']) ? $data['categories_treated'] : '';
$session_duration = isset($data['session_duration']) ? intval($data['session_duration']) : 30;
$consultation_fee = isset($data['consultation_fee']) ? floatval($data['consultation_fee']) : 20000.00;

if ($user_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid user payload context"]);
    exit();
}

try {
    // 1. Update users table - mark profile as completed
    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, profile_completed = 1 WHERE id = ?");
    $stmt->execute([$full_name, $user_id]);

    // 2. Insert or Update doctor_details with ALL fields
    //    On update, preserve the existing is_verified status
    $stmt = $pdo->prepare("
        INSERT INTO doctor_details (
            user_id, specialty, license_number, experience_years, hospital_affiliation,
            gender, consultation_fee, biography_summary, categories_treated, session_duration, is_verified
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)
        ON DUPLICATE KEY UPDATE 
            specialty = VALUES(specialty), 
            license_number = VALUES(license_number), 
            experience_years = VALUES(experience_years), 
            hospital_affiliation = VALUES(hospital_affiliation),
            gender = VALUES(gender),
            consultation_fee = VALUES(consultation_fee),
            biography_summary = VALUES(biography_summary),
            categories_treated = VALUES(categories_treated),
            session_duration = VALUES(session_duration),
            is_verified = VALUES(is_verified)
    ");
    
    if ($stmt->execute([
        $user_id, $specialty, $license_number, $experience_years, $hospital_affiliation,
        $gender, $consultation_fee, $biography, $categories_treated, $session_duration
    ])) {
        echo json_encode(["status" => "success", "message" => "Profile onboarding successfully synchronized"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to write data safely to the database."]);
    }
} catch (\PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Database mapping failure: " . $e->getMessage()]);
}
?>