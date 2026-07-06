<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config.php';

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($user_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid user reference tracking context ID."]);
    exit();
}

try {
    // FIRST: Get user info and check profile_completed flag
    $userStmt = $pdo->prepare("SELECT id, full_name, profile_completed FROM users WHERE id = ? AND role = 'Doctor'");
    $userStmt->execute([$user_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode([
            "status" => "not_found",
            "profile_completed" => 0,
            "is_verified" => 0,
            "full_name" => "",
            "message" => "Doctor user not found"
        ]);
        exit();
    }

    // SECOND: Check doctor_details for verification status
    $detailStmt = $pdo->prepare("SELECT is_verified FROM doctor_details WHERE user_id = ? LIMIT 1");
    $detailStmt->execute([$user_id]);
    $details = $detailStmt->fetch(PDO::FETCH_ASSOC);

    $isVerified = $details ? intval($details['is_verified']) : 0;

    // Use the ACTUAL profile_completed value from users table
    echo json_encode([
        "status" => "success",
        "profile_completed" => intval($user['profile_completed']),
        "is_verified" => $isVerified,
        "full_name" => $user['full_name']
    ]);

} catch (\PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database connection status failure: " . $e->getMessage()
    ]);
}
?>