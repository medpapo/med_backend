<?php
// /opt/lampp/htdocs/med/med_backend/doctor/update_appointment.php
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['appointment_id']) || empty($data['action']) || empty($data['doctor_id'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing handling variables."]);
    exit();
}

try {
    // 1. Enforce Verification status block protection guard
    $stmt = $pdo->prepare("SELECT verification_status FROM doctors WHERE id = ?");
    $stmt->execute([$data['doctor_id']]);
    $status = $stmt->fetchColumn();

    if ($status !== 'Approved') {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Action restricted. Your professional status is currently: " . $status]);
        exit();
    }

    $newStatus = ($data['action'] === 'accept') ? 'Confirmed' : 'Rejected';

    $pdo->beginTransaction();

    // 2. Mutate state variable flags
    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ? AND doctor_id = ?");
    $stmt->execute([$newStatus, $data['appointment_id'], $data['doctor_id']]);

    // Fetch related metadata items for systemic alerts
    $stmt = $pdo->prepare("SELECT a.patient_id, u.id as p_user_id, u.full_name, u.email FROM appointments a JOIN patients p ON a.patient_id = p.id JOIN users u ON p.user_id = u.id WHERE a.id = ?");
    $stmt->execute([$data['appointment_id']]);
    $patientMeta = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($patientMeta) {
        $pMsg = ($newStatus === 'Confirmed') 
            ? "Your appointment has been accepted by the doctor." 
            : "Your appointment has been rejected. Please review doctor availability timeline nodes to select a new slot.";
        
        $nStmt = $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $nStmt->execute([$patientMeta['p_user_id'], $pMsg]);
    }

    $pdo->commit();
    echo json_encode([
        "status" => "success", 
        "message" => "Appointment status updated to " . $newStatus,
        "patient_details" => [
            "name" => $patientMeta['full_name'] ?? 'N/A',
            "email" => $patientMeta['email'] ?? 'N/A'
        ]
    ]);

} catch (\PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>