<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];

// FETCH PENDING DOCTOR QUEUE
if ($method === 'GET') {
    try {
        $query = "SELECT u.id, u.name, u.email, d.specialty, d.license_number, d.experience_years, d.hospital_affiliation 
                  FROM users u 
                  JOIN doctor_details d ON u.id = d.user_id 
                  WHERE u.role = 'doctor' AND d.is_verified = 0";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(["status" => "success", "data" => $doctors]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}

// APPROVE OR REJECT WITH SPECIFIC REASONS/NOTIFICATIONS
if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (empty($data['doctor_id']) || empty($data['action']) || empty($data['admin_id'])) {
        echo json_encode(["status" => "error", "message" => "Incomplete request parameters."]);
        exit();
    }

    $doctorId = $data['doctor_id'];
    $adminId = $data['admin_id'];
    $action = $data['action']; // 'verify' or 'reject'
    $reason = isset($data['rejection_reason']) ? $data['rejection_reason'] : 'Not qualified'; 
    
    $isVerified = ($action === 'verify') ? 1 : 2; 

    try {
        $pdo->beginTransaction();

        // 1. Update verification state status
        $stmt = $pdo->prepare("UPDATE doctor_details SET is_verified = ? WHERE user_id = ?");
        $stmt->execute([$isVerified, $doctorId]);

        // Fetch doctor name for logs and messages
        $docStmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $docStmt->execute([$doctorId]);
        $doctorName = $docStmt->fetchColumn() ?: "Doctor";

        if ($action === 'verify') {
            // Notifications / Logs for Successful Approvals
            $docTitle = "Account Approved! 🎉";
            $docMessage = "Congratulations Dr. $doctorName, your medical credentials have been successfully verified by our board. You can now log into your console and accept patient consultations.";
            
            $adminTitle = "Verification Confirmed";
            $adminMessage = "You have successfully verified and activated the profile credentials for Dr. $doctorName.";
        } else {
            // Notifications / Logs for Rejections
            $docTitle = "Application Update: Not Approved";
            $docMessage = "Hello, your profile application was reviewed and could not be approved at this time due to the following condition: $reason. Please contact system support for re-evaluation options.";
            
            $adminTitle = "Application Rejected";
            $adminMessage = "You rejected the onboarding credentials for Dr. $doctorName due to: $reason.";
        }

        // 2. Dispatch Notification Alert straight to the Doctor
        $notifDoc = $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
        $notifDoc->execute([$doctorId, $docTitle, $docMessage]);

        // 3. Dispatch Notification Alert to the Admin Panel for logging
        $notifAdmin = $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
        $notifAdmin->execute([$adminId, $adminTitle, $adminMessage]);

        // 4. Save into System Core Audit logs
        $logStmt = $pdo->prepare("INSERT INTO admin_logs (action_type, description, target_user_id) VALUES (?, ?, ?)");
        $logStmt->execute(['VERIFICATION_ACTION', $adminMessage, $doctorId]);

        $pdo->commit();
        echo json_encode(["status" => "success", "message" => "Verification finalized. Alerts dispatched."]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}
?>