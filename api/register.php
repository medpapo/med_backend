<?php
// /home/minah/Pictures/projects/med/med_backend/api/register.php
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (
    empty($data['full_name']) || 
    empty($data['email']) || 
    empty($data['phone']) || 
    empty($data['password']) || 
    empty($data['role'])
) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "All fields are required."]);
    exit();
}

$fullName = strip_tags(trim($data['full_name']));
$email    = strtolower(trim($data['email']));
$phone    = trim($data['phone']);
$password = $data['password'];
$role     = ucfirst(trim($data['role'])); // Patient, Doctor, Admin

// Validate Role Constraints
if ($role === 'Doctor' && strpos($email, 'doctor') === false) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Doctor registration requires a professional email containing 'doctor'."]);
    exit();
}

if ($role === 'Admin' && strpos($email, 'ifm') === false) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Admin registration requires a corporate institutional email containing 'ifm'."]);
    exit();
}

try {
    // Check if user already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR phone = ?");
    $stmt->execute([$email, $phone]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(["status" => "error", "message" => "An account with this email or phone number already exists."]);
        exit();
    }

    $pdo->beginTransaction();

    // Insert Base User Item Vector
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->execute([$fullName, $email, $phone, $passwordHash, $role]);
    $userId = $pdo->lastInsertId();

    // Auto-Provision Associated Role Sub-Profiles
    if ($role === 'Patient') {
        $stmt = $pdo->prepare("INSERT INTO patients (user_id, gender, date_of_birth, emergency_contact_name, emergency_contact_phone) VALUES (?, 'Other', CURDATE(), 'Not Assigned', '')");
        $stmt->execute([$userId]);
    } elseif ($role === 'Doctor') {
        $stmt = $pdo->prepare("INSERT INTO doctors (user_id, specialization, license_number, years_of_experience, consultation_fee, verification_status) VALUES (?, 'General Medicine', ?, 0, 0.00, 'Pending')");
        // Create an initial random placeholder string pattern for matching licenses
        $placeholderLicense = "MAT-" . date("Ymd") . "-" . $userId;
        $stmt->execute([$userId, $placeholderLicense]);
    }

    $pdo->commit();
    http_response_code(201);
    echo json_encode([
        "status" => "success",
        "message" => "Account successfully created.",
        "user_id" => $userId,
        "role" => $role
    ]);

} catch (\PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server transaction runtime fault: " . $e->getMessage()]);
}
?>