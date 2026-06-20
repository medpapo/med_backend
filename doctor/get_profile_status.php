<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once '../config.php';

$userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($userId === 0) {
    echo json_encode(["status" => "error", "message" => "Missing target user_id parameter."]);
    exit;
}

try {
    // Join standard authentication records with custom table fields
    $stmt = $conn->prepare("SELECT u.profile_completed, u.full_name, dd.is_verified 
                            FROM users u 
                            LEFT JOIN doctor_details dd ON u.id = dd.user_id 
                            WHERE u.id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        echo json_encode([
            "status" => "success",
            "profile_completed" => intval($result['profile_completed']),
            // Force integer type checks to map seamlessly with tinyint definitions (0, 1, 2)
            "is_verified" => isset($result['is_verified']) ? intval($result['is_verified']) : 0,
            "full_name" => $result['full_name'] ?? 'Practitioner'
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Account profile instance not found."]);
    }
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Server Error: " . $e->getMessage()]);
}
?>