<?php
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

// Check if this is an appointment action
if (isset($data['action']) && isset($data['appointment_id'])) {
    $appointment_id = intval($data['appointment_id']);
    $action = $data['action'];
    $doctor_user_id = isset($data['doctor_id']) ? intval($data['doctor_id']) : 0;

    if ($appointment_id <= 0) {
        echo json_encode(["status" => "error", "message" => "Invalid appointment ID."]);
        exit();
    }

    try {
        $pdo->beginTransaction();

        if ($action === 'accept') {
            $stmt = $pdo->prepare("UPDATE appointments SET status = 'accepted' WHERE id = ?");
            $stmt->execute([$appointment_id]);

            $stmt = $pdo->prepare("UPDATE consultations SET status = 'active' WHERE appointment_id = ?");
            $stmt->execute([$appointment_id]);

            // Get patient info for notification
            $stmt = $pdo->prepare("
                SELECT a.patient_id, a.patient_name, u.id as user_id 
                FROM appointments a
                LEFT JOIN patients p ON a.patient_id = p.id
                LEFT JOIN users u ON p.user_id = u.id
                WHERE a.id = ?
            ");
            $stmt->execute([$appointment_id]);
            $appointment = $stmt->fetch();

            if ($appointment && $appointment['user_id']) {
                $stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, is_read, created_at) 
                    VALUES (?, ?, ?, 0, NOW())
                ");
                $stmt->execute([
                    $appointment['user_id'],
                    'Consultation Accepted',
                    "Dr. has accepted your consultation. Please proceed to chat or video."
                ]);
            }

            $pdo->commit();

            echo json_encode([
                "status" => "success",
                "message" => "Appointment accepted successfully",
                "data" => ["appointment_id" => $appointment_id, "status" => "accepted"]
            ]);

        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("UPDATE appointments SET status = 'rejected' WHERE id = ?");
            $stmt->execute([$appointment_id]);

            $stmt = $pdo->prepare("UPDATE consultations SET status = 'cancelled' WHERE appointment_id = ?");
            $stmt->execute([$appointment_id]);

            $pdo->commit();

            echo json_encode([
                "status" => "success",
                "message" => "Appointment rejected successfully"
            ]);

        } else {
            echo json_encode(["status" => "error", "message" => "Invalid action. Use 'accept' or 'reject'."]);
        }

    } catch (\PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
    }
    exit();
}

// ============================================
// HANDLE DUTY STATUS (online/offline)
// ============================================
$user_id = isset($data['user_id']) ? intval($data['user_id']) : 0;
$status = isset($data['status']) && $data['status'] === 'online' ? 'online' : 'offline';

if ($user_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid user session reference ID."]);
    exit();
}

try {
    // Get doctor_details.id for this user
    $detailStmt = $pdo->prepare("SELECT id FROM doctor_details WHERE user_id = ?");
    $detailStmt->execute([$user_id]);
    $doctorDetailId = $detailStmt->fetchColumn();

    if (!$doctorDetailId) {
        echo json_encode(["status" => "error", "message" => "Doctor profile not found"]);
        exit();
    }

    // Use doctor_details.id for the doctor_availability table
    $stmt = $pdo->prepare("
        INSERT INTO doctor_availability (doctor_id, available_date, start_time, end_time, status) 
        VALUES (?, CURDATE(), '08:00:00', '17:00:00', ?) 
        ON DUPLICATE KEY UPDATE status = ?
    ");
    
    if ($stmt->execute([$doctorDetailId, $status, $status])) {
        echo json_encode(["status" => "success", "message" => "Duty visibility status synchronized"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Database update execution failure."]);
    }
} catch (\PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Database SQL error: " . $e->getMessage()]);
}
?>