<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['appointment_id']) || empty($data['payment_method'])) {
    echo json_encode(["status" => "error", "message" => "Missing core payment checkout indices."]);
    exit();
}

$appointmentId = $data['appointment_id'];
$paymentMethod = $data['payment_method'];

try {
    $pdo->beginTransaction();

    // 1. Generate unique room hash string dynamically for Jitsi Secure Bridge integration
    $roomSalt = md5("AfyaDirect_Room_" . $appointmentId . "_" . time());
    $jitsiMeetingUrl = "https://meet.jit.si/" . $roomSalt;

    // 2. Finalize validation records state mapping
    $stmt = $pdo->prepare("UPDATE appointments SET status = 'Confirmed', payment_status = 'Paid', payment_method = ?, meeting_url = ? WHERE id = ?");
    $stmt->execute([$paymentMethod, $jitsiMeetingUrl, $appointmentId]);

    // 3. Dispatch final execution notice notification containing action link strings
    $getPatient = $pdo->prepare("SELECT patient_id, appointment_date, appointment_time FROM appointments WHERE id = ?");
    $getPatient->execute([$appointmentId]);
    $appointment = $getPatient->fetch(PDO::FETCH_ASSOC);

    $finalMessage = "Your payment via " . $paymentMethod . " was processed. Your live session is ready. When it is " . $appointment['appointment_time'] . ", look for the notification on your profile or email and click the link to start your live consultation.";

    $notif = $pdo->prepare("INSERT INTO notifications (user_id, title, message, action_url) VALUES (?, 'Booking Confirmed! 🎉', ?, ?)");
    $notif->execute([$appointment['patient_id'], $finalMessage, $jitsiMeetingUrl]);

    $pdo->commit();
    echo json_encode([
        "status" => "success", 
        "message" => "Payment processed. Telehealth room link generated successfully.",
        "meeting_url" => $jitsiMeetingUrl
    ]);
} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>