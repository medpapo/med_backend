<?php
// /opt/lampp/htdocs/med/med_backend/doctor/update_appointment.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['appointment_id']) || empty($data['action']) || empty($data['doctor_id'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing handling variables."]);
    exit();
}

try {
    // 1. Enforce Verification status block protection guard using doctor_details table
    // 1 = Verified/Approved, 0 = Pending, 2 = Rejected by Admin
    $stmt = $pdo->prepare("SELECT is_verified FROM doctor_details WHERE user_id = ?");
    $stmt->execute([$data['doctor_id']]);
    $verificationStatus = $stmt->fetchColumn();

    if ($verificationStatus === false || (int)$verificationStatus !== 1) {
        $statusText = $verificationStatus == 2 ? 'Rejected' : 'Pending Approval';
        http_response_code(403);
        echo json_encode([
            "status" => "error", 
            "message" => "Action restricted. Your professional status is currently: " . $statusText
        ]);
        exit();
    }

    $action = strtolower($data['action']);
    
    // Fallback message if no explicit reason was supplied during rejection
    $rejectionReason = !empty($data['reason']) ? trim($data['reason']) : "the selected date or time is not correct.";

    // Business Logic State Mapping
    if ($action === 'accept') {
        $newStatus = 'Accepted - Awaiting Payment';
        $title = "Appointment Accepted! Please Pay 🎉";
    } else {
        $newStatus = 'Rejected';
        $title = "Appointment Declined";
    }

    $pdo->beginTransaction();

    // 2. Mutate appointment state flags
    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ? AND doctor_id = ?");
    $stmt->execute([$newStatus, $data['appointment_id'], $data['doctor_id']]);

    // 3. Fetch patient user data and metadata for localized alerts directly out of the main users table
    $stmt = $pdo->prepare("
        SELECT a.appointment_date, a.appointment_time, u.id AS p_user_id, u.name AS full_name, u.email 
        FROM appointments a 
        JOIN users u ON a.patient_id = u.id 
        WHERE a.id = ?
    ");
    $stmt->execute([$data['appointment_id']]);
    $patientMeta = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($patientMeta) {
        // Compose descriptive alert strings matching the payment flow rules
        if ($action === 'accept') {
            $pMsg = "Great news! Your consultation request for " . $patientMeta['appointment_date'] . " at " . $patientMeta['appointment_time'] . " has been accepted by the doctor. Please continue with the payment to lock in your live consultation session.";
        } else {
            $pMsg = "Your appointment on " . $patientMeta['appointment_date'] . " could not be scheduled because " . $rejectionReason . " Please go back and select a correct date or time slot.";
        }
        
        // 4. Inject notification records straight into the user feed
        $nStmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, is_read) VALUES (?, ?, ?, 0)");
        $nStmt->execute([$patientMeta['p_user_id'], $title, $pMsg]);
    }

    $pdo->commit();
    
    echo json_encode([
        "status" => "success", 
        "message" => "Appointment status successfully updated to: " . $newStatus,
        "patient_details" => [
            "name" => $patientMeta['full_name'] ?? 'N/A',
            "email" => $patientMeta['email'] ?? 'N/A'
        ]
    ]);

} catch (\PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>