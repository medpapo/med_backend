<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
require_once '../config.php';

$input = json_decode(file_get_contents("php://input"), true);
$uid = intval($input['user_id']);

try {
    $pdo->beginTransaction();
    // Update basic user info
    $stmt = $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?");
    $stmt->execute([$input['phone'], $uid]);

    // Update doctor details (NOTE: license_number is EXCLUDED here to lock it)
    $stmt2 = $pdo->prepare("UPDATE doctor_details SET specialty = ?, experience_years = ?, hospital_affiliation = ?, payout_number = ?, payout_provider = ? WHERE user_id = ?");
    $stmt2->execute([$input['specialty'], $input['experience_years'], $input['hospital_affiliation'], $input['payout_number'], $input['payout_provider'], $uid]);

    $pdo->commit();
    echo json_encode(["status" => "success", "message" => "Profile updated"]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>

