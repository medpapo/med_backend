<?php
// patient/update_profile.php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

$patient_id = isset($data['patient_id']) ? intval($data['patient_id']) : 0;
$full_name = isset($data['full_name']) ? trim($data['full_name']) : '';
$phone = isset($data['phone']) ? trim($data['phone']) : '';
$address = isset($data['address']) ? trim($data['address']) : '';
$emergency_contact = isset($data['emergency_contact']) ? trim($data['emergency_contact']) : '';
$emergency_phone = isset($data['emergency_phone']) ? trim($data['emergency_phone']) : '';

if ($patient_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid patient ID"
    ]);
    exit();
}

try {
    $pdo->beginTransaction();

    // Get user_id from patient
    $stmt = $pdo->prepare("SELECT user_id FROM patients WHERE id = ?");
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch();

    if (!$patient) {
        echo json_encode([
            "status" => "error",
            "message" => "Patient not found"
        ]);
        exit();
    }

    $user_id = $patient['user_id'];

    // Update users table
    $stmt = $pdo->prepare("
        UPDATE users 
        SET full_name = ?, phone = ? 
        WHERE id = ?
    ");
    $stmt->execute([$full_name, $phone, $user_id]);

    // Update patients table
    $stmt = $pdo->prepare("
        UPDATE patients 
        SET 
            address = ?,
            emergency_contact_name = ?,
            emergency_contact_phone = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $address,
        $emergency_contact,
        $emergency_phone,
        $patient_id
    ]);

    $pdo->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Profile updated successfully"
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>