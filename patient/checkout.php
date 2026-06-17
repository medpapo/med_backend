<?php
// /opt/lampp/htdocs/med/med_backend/patient/checkout.php
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['patient_id']) || empty($data['doctor_id']) || empty($data['date']) || empty($data['time']) || empty($data['payment_method'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Incomplete checkout parameters."]);
    exit();
}

try {
    $pdo->beginTransaction();

    // 1. Create Appointment Record (Default Pending status)
    $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, consultation_type, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
    $stmt->execute([
        $data['patient_id'],
        $data['doctor_id'],
        $data['date'],
        $data['time'],
        $data['consultation_type'] ?? 'Video'
    ]);
    $appointmentId = $pdo->lastInsertId();

    // 2. Mock payment gateway clearing route transaction processing logic
    $txRef = "TXN-" . strtoupper(bin2hex(random_bytes(6)));
    $stmt = $pdo->prepare("INSERT INTO payments (appointment_id, payment_method, transaction_reference, total_amount, platform_fee, doctor_earnings, payment_status) VALUES (?, ?, ?, 10000.00, 1000.00, 9000.00, 'Completed')");
    $stmt->execute([$appointmentId, $data['payment_method'], $txRef]);

    // 3. Queue Notification Context items
    $stmt = $pdo->prepare("SELECT user_id FROM doctors WHERE id = ?");
    $stmt->execute([$data['doctor_id']]);
    $docUserId = $stmt->fetchColumn();

    if ($docUserId) {
        $msg = "New patient booking pending review for date: " . $data['date'] . " at " . $data['time'];
        $nStmt = $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $nStmt->execute([$docUserId, $msg]);
    }

    $pdo->commit();
    echo json_encode([
        "status" => "success",
        "message" => "Appointment transaction cleared successfully.",
        "appointment_id" => "AP" . $appointmentId,
        "transaction_reference" => $txRef
    ]);

} catch (\PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>