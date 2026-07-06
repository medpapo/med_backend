<?php
// /opt/lampp/htdocs/med/med_backend/api/reset_password.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config.php';

// Handle preflight OPTIONS requests immediately before executing code
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['email']) || empty($data['new_password'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Incomplete parameter values."]);
    exit();
}

$email = strtolower(trim($data['email']));
$newPassword = $data['new_password'];

try {
    // 1. Verify that the email actually exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "No account found matching this email address."]);
        exit();
    }

    // 2. Hash the new password securely
    $passwordHash = password_hash($newPassword, PASSWORD_BCRYPT);

    // 3. Update the database record
    $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
    $updateStmt->execute([$passwordHash, $email]);

    echo json_encode(["status" => "success", "message" => "Password updated successfully inside the database."]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>