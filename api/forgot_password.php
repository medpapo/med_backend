
<?php

// /home/minah/Pictures/projects/med/med_backend/api/forgot_password.php
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['email']) || empty($data['new_password'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Email and new password are required parameters."]);
    exit();
}

// Log a simple string text message
error_log("Incoming user registration attempt: " . $_SERVER['REQUEST_METHOD']);

// Log complex data arrays or objects (like JSON payloads)
$input_data = json_decode(file_get_contents("php://input"), true);
error_log("Decoded JSON Data Payload: " . print_r($input_data, true));



$email       = strtolower(trim($data['email']));
$newPassword = $data['new_password'];

try {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if (!$stmt->fetch()) {
        http_response_code(444);
        echo json_encode(["status" => "error", "message" => "Target profile user registry mismatch. Reset aborted."]);
        exit();
    }

    // Apply the update operation inside the system context using bcrypt algorithm parameters
    $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
    $updateStmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
    $updateStmt->execute([$newHash, $email]);

    echo json_encode([
        "status" => "success",
        "message" => "Password successfully changed in system database context register."
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Fault clearing runtime variable hashes: " . $e->getMessage()]);
}
?>