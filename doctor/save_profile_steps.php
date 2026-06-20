<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config.php';

// Handle preflight OPTIONS requests cleanly
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$data = json_decode(file_get_contents("php://input"), true);
$userId = isset($data['user_id']) ? intval($data['user_id']) : 0;

if ($userId === 0) {
    echo json_encode(["status" => "error", "message" => "Missing or invalid user_id initialization payload."]);
    exit;
}

try {
    $conn->beginTransaction();

    // Extract exact request parameters
    $specialty = !empty($data['specialty']) ? trim($data['specialty']) : 'General Practitioner';
    $licenseNumber = !empty($data['license_number']) ? trim($data['license_number']) : 'LIC-UNKNOWN';
    $experienceYears = isset($data['experience_years']) ? intval($data['experience_years']) : 0;
    $hospitalAffiliation = !empty($data['hospital_affiliation']) ? trim($data['hospital_affiliation']) : 'General Hospital';

    // Verify existing record in doctor_details
    $checkStmt = $conn->prepare("SELECT id FROM doctor_details WHERE user_id = ?");
    $checkStmt->execute([$userId]);
    $exists = $checkStmt->fetch();

    if ($exists) {
        // Update keeping verification pending (0) for admin review
        $sql = "UPDATE doctor_details SET 
                    specialty = ?, 
                    license_number = ?, 
                    experience_years = ?, 
                    hospital_affiliation = ?, 
                    is_verified = 0 
                WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$specialty, $licenseNumber, $experienceYears, $hospitalAffiliation, $userId]);
    } else {
        // Insert a brand new record matching strict data variables
        $sql = "INSERT INTO doctor_details 
                    (user_id, specialty, license_number, experience_years, hospital_affiliation, is_verified) 
                VALUES (?, ?, ?, ?, ?, 0)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$userId, $specialty, $licenseNumber, $experienceYears, $hospitalAffiliation]);
    }

    // Mark profile tracking stage as complete (1) on master user row structure
    $userUpdate = $conn->prepare("UPDATE users SET profile_completed = 1 WHERE id = ?");
    $userUpdate->execute([$userId]);

    $conn->commit();
    echo json_encode(["status" => "success", "message" => "Profile recorded successfully. Status set to Pending Review."]);

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(["status" => "error", "message" => "Database Transaction Error: " . $e->getMessage()]);
}
?>