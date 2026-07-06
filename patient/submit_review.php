<?php
// /opt/lampp/htdocs/med/med_backend/patient/submit_review.php
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['patient_id']) || empty($data['doctor_id']) || empty($data['consultation_id']) || empty($data['rating'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing core metrics properties."]);
    exit();
}

try {
    $pdo->beginTransaction();

    // 1. Log Feedback entry
    $stmt = $pdo->prepare("INSERT INTO reviews (patient_id, doctor_id, consultation_id, rating, feedback) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$data['patient_id'], $data['doctor_id'], $data['consultation_id'], $data['rating'], $data['feedback'] ?? '']);

    // 2. Recalculate average rating for the target doctor
    $stmt = $pdo->prepare("SELECT AVG(rating) FROM reviews WHERE doctor_id = ?");
    $stmt->execute([$data['doctor_id']]);
    $avgRating = $stmt->fetchColumn() ?: 5.00;

    // Update Doctors Profile
    $stmt = $pdo->prepare("UPDATE doctor_details SET average_rating = ? WHERE id = ?");
    $stmt->execute([$avgRating, $data['doctor_id']]);

    $pdo->commit();
    echo json_encode(["status" => "success", "message" => "Review captured. Average metric updated to " . round($avgRating, 2)]);
} catch (\PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>