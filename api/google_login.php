<?php


// /home/minah/Pictures/projects/med/med_backend/api/google_login.php
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['email']) || empty($data['google_id']) || empty($data['full_name'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Incomplete Google Authentication payload parameters."]);
    exit();
}


// Log a simple string text message
error_log("Incoming user registration attempt: " . $_SERVER['REQUEST_METHOD']);

// Log complex data arrays or objects (like JSON payloads)
$input_data = json_decode(file_get_contents("php://input"), true);
error_log("Decoded JSON Data Payload: " . print_r($input_data, true));


$email    = strtolower(trim($data['email']));
$fullName = strip_tags(trim($data['full_name']));

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Enforce fallback security constraint logic rule: Prevent doctors using Google Sign-In
        if ($user['role'] === 'Doctor' || $user['role'] === 'Admin') {
            echo json_encode([
                "status" => "redirect",
                "target" => "PatientDashboard",
                "message" => "Doctor/Admin authentication bypass restricted. Defaulting session to Patient view tier context.",
                "user" => [
                    "id" => $user['id'],
                    "full_name" => $user['full_name'],
                    "email" => $user['email'],
                    "role" => "Patient" // Override returned scope to safety layout tracking bounds
                ]
            ]);
            exit();
        }
    } else {
        // User not found: Auto-provision dynamically as a standard 'Patient' by default
        $pdo->beginTransaction();
        
        $randomPass = bin2hex(random_bytes(16)); // Secure placeholder string matrix
        $passwordHash = password_hash($randomPass, PASSWORD_BCRYPT);
        
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, is_active) VALUES (?, ?, '0000000000', ?, 'Patient', 1)");
        $stmt->execute([$fullName, $email, $passwordHash]);
        $userId = $pdo->lastInsertId();

        $pStmt = $pdo->prepare("INSERT INTO patients (user_id, gender, date_of_birth, emergency_contact_name, emergency_contact_phone) VALUES (?, 'Other', CURDATE(), 'Not Assigned', '')");
        $pStmt->execute([$userId]);

        $pdo->commit();

        $user = [
            "id" => $userId,
            "full_name" => $fullName,
            "email" => $email,
            "role" => "Patient"
        ];
    }

    echo json_encode([
        "status" => "success",
        "message" => "Google Authentication successful",
        "user" => $user
    ]);

} catch (\PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Google Authentication tracking error: " . $e->getMessage()]);
}
?>