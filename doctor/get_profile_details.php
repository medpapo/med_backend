<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(["status" => "error", "message" => "Invalid request method definition."]);
    exit();
}

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($user_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid user reference endpoint identifier."]);
    exit();
}

try {
    $userQuery = "SELECT id, full_name as name, email, phone, role, profile_photo_url FROM users WHERE id = ? LIMIT 1";
    $stmt = $pdo->prepare($userQuery);
    $stmt->execute([$user_id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        echo json_encode(["status" => "error", "message" => "Account profile record not found."]);
        exit();
    }

    $totalReviews = "4.9";
    $totalConsultations = 0;
    $specialty = "General Practitioner";

    if ($profile['role'] === 'Doctor') {
        $statsQuery = "SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'completed'";
        $stmtStats = $pdo->prepare($statsQuery);
        $stmtStats->execute([$user_id]);
        $totalConsultations = (int)$stmtStats->fetchColumn();

        $docDetailsQuery = "SELECT specialty FROM doctor_details WHERE user_id = ? LIMIT 1";
        $stmtDetails = $pdo->prepare($docDetailsQuery);
        $stmtDetails->execute([$user_id]);
        $fetchedSpecialty = $stmtDetails->fetchColumn();
        if ($fetchedSpecialty) {
            $specialty = $fetchedSpecialty;
        }
    }

    echo json_encode([
        "status" => "success",
        "profile" => [
            "id" => $profile['id'],
            "name" => $profile['name'],
            "email" => $profile['email'],
            "phone" => $profile['phone'] ?: 'Not specified',
            "role" => $profile['role'],
            "profile_photo" => $profile['profile_photo_url'],
            "specialty" => $specialty,
            "reviews" => $totalReviews,
            "consultations" => (string)$totalConsultations
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>