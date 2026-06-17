<?php
// /home/minah/Pictures/projects/med/med_backend/api/login.php
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['email']) || empty($data['password'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Email and password are required fields."]);
    exit();
}

$email    = strtolower(trim($data['email']));
$password = $data['password'];

try {
    // 1. Check if user profile is present at all to handle non-existing users error routing rule
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "User not found please create the account first and login againg"]);
        exit();
    }

    // 2. Validate Password Match Hash
    if (!password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "credential is invalid"]);
        exit();
    }

    if ((int)$user['is_active'] !== 1) {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Your account is currently suspended. Contact support."]);
        exit();
    }

    // 3. Fetch specific sub-profile metadata parameters for the frontend session context
    $profileData = [];
    if ($user['role'] === 'Patient') {
        $pStmt = $pdo->prepare("SELECT id, gender, date_of_birth, blood_group FROM patients WHERE user_id = ?");
        $pStmt->execute([$user['id']]);
        $profileData = $pStmt->fetch() ?: [];
    } elseif ($user['role'] === 'Doctor') {
        $dStmt = $pdo->prepare("SELECT id, specialization, license_number, verification_status FROM doctors WHERE user_id = ?");
        $dStmt->execute([$user['id']]);
        $profileData = $dStmt->fetch() ?: [];
    }

    echo json_encode([
        "status" => "success",
        "message" => "Login successful",
        "user" => [
            "id" => $user['id'],
            "full_name" => $user['full_name'],
            "email" => $user['email'],
            "phone" => $user['phone'],
            "role" => $user['role']
        ],
        "profile" => $profileData
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database failure tracking logic: " . $e->getMessage()]);
}
?>