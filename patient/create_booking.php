<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['patient_id']) || empty($data['doctor_id']) || empty($data['date']) || empty($data['time'])) {
    echo json_encode(["status" => "error", "message" => "Missing booking parameters."]);
    exit();
}

try {
    $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status, payment_status) VALUES (?, ?, ?, ?, 'Pending Approval', 'Unpaid')");
    $stmt->execute([$data['patient_id'], $data['doctor_id'], $data['date'], $data['time']]);
    $appointmentId = $pdo->lastInsertId();

    echo json_encode([
        "status" => "success", 
        "message" => "Booking request submitted. Waiting for doctor confirmation.",
        "appointment_id" => $appointmentId
    ]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>