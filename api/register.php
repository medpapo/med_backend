<?php
// /opt/lampp/htdocs/med/med_backend/api/register.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (isset($_SERVER['HTTP_ORIGIN'])) {
    header("Access-Control-Allow-Origin: " . $_SERVER['HTTP_ORIGIN']);
} else {
    header("Access-Control-Allow-Origin: *");
}
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Max-Age: 86400");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['username']) || empty($data['password']) || empty($data['role'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Incomplete parameter values."]);
    exit();
}

$username = trim($data['username']);
$email = isset($data['email']) ? strtolower(trim($data['email'])) : "no-email-" . uniqid() . "@afyadirect.com";
$password = $data['password'];
$role = trim($data['role']); // 'Patient' | 'Doctor' | 'Admin'
$phone = isset($data['phone']) ? trim($data['phone']) : "0" . rand(100000000, 999999999); // Safe placeholder for unique key

try {
    // 1. MATCHED SCHEMA: Check 'email' or 'full_name' field columns
    $check = $pdo->prepare("SELECT id FROM users WHERE full_name = ? OR email = ?");
    $check->execute([$username, $email]);
    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode(["status" => "error", "message" => "Username or Email address is already registered."]);
        exit();
    }

    // 2. Hash credentials safely
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $pdo->beginTransaction();

    // 3. MATCHED SCHEMA: Insert into 'full_name', 'email', 'phone', 'password_hash', 'role'
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$username, $email, $phone, $passwordHash, $role]);
    $userId = $pdo->lastInsertId();

    // 4. Create secondary profile contexts safely based on role
    if ($role === 'Patient') {
        $patStmt = $pdo->prepare("INSERT INTO patients (user_id, gender, date_of_birth, emergency_contact_name, emergency_contact_phone) VALUES (?, 'Other', CURDATE(), 'Emergency Contact', '0000000000')");
        $patStmt->execute([$userId]);
    } else if ($role === 'Doctor') {
        // Matches the doctor_details structural table fallback
        $docStmt = $pdo->prepare("INSERT INTO doctor_details (user_id, specialty, license_number, experience_years, hospital_affiliation, is_verified) VALUES (?, 'General Physician', ?, 0, 'Pending Hospital Assignment', 0)");
        $docStmt->execute([$userId, "LIC-" . uniqid()]);
    }

    $pdo->commit();
    echo json_encode(["status" => "success", "message" => "Account successfully created.", "user_id" => $userId]);

} catch (\PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database Transaction Crash: " . $e->getMessage()]);
}
?>