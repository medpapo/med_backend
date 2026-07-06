<?php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);

// Security token verification
$ADMIN_REGISTRATION_TOKEN = "AfyaDirect_Secure_Admin_2024";

if (!isset($data['admin_token']) || $data['admin_token'] !== $ADMIN_REGISTRATION_TOKEN) {
    echo json_encode(["status" => "error", "message" => "Unauthorized: Invalid admin registration token"]);
    exit();
}

// Validate fields
if (empty($data['username']) || empty($data['password'])) {
    echo json_encode(["status" => "error", "message" => "Username and password are required"]);
    exit();
}

if (strlen($data['password']) < 8) {
    echo json_encode(["status" => "error", "message" => "Password must be at least 8 characters"]);
    exit();
}

$username = trim($data['username']);
$password = $data['password'];
$email = isset($data['email']) && !empty(trim($data['email'])) 
    ? trim($data['email']) 
    : "no-email-" . bin2hex(random_bytes(8)) . "@afyadirect.com";

// Check if username or email exists
$checkStmt = $pdo->prepare("SELECT id FROM users WHERE full_name = ? OR email = ?");
$checkStmt->execute([$username, $email]);

if ($checkStmt->rowCount() > 0) {
    echo json_encode(["status" => "error", "message" => "Username or email already exists"]);
    exit();
}

// Hash password and insert
$passwordHash = password_hash($password, PASSWORD_BCRYPT);

try {
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, 'Admin', 1)");
    $stmt->execute([$username, $email, $passwordHash]);

    echo json_encode([
        "status" => "success",
        "message" => "Admin account created successfully",
        "user_id" => $pdo->lastInsertId()
    ]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>