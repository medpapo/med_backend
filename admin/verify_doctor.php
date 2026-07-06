<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];

// ==========================================
// FETCH PENDING DOCTOR QUEUE (GET METHOD)
// ==========================================
if ($method === 'GET') {
    try {
        // KPI Counts
        $countPending = $pdo->query("SELECT COUNT(*) FROM doctor_details WHERE is_verified = 0")->fetchColumn();
        $countReviewed = $pdo->query("SELECT COUNT(*) FROM admin_logs WHERE action_type = 'VERIFICATION_ACTION' AND DATE(created_at) = CURDATE()")->fetchColumn();

        // Fetch ALL fields from both tables
        $query = "
            SELECT 
                u.id,
                u.full_name,
                u.email,
                u.phone,
                d.specialty,
                d.license_number,
                d.experience_years,
                d.hospital_affiliation,
                d.gender,
                d.consultation_fee,
                d.biography_summary,
                d.categories_treated,
                d.session_duration,
                d.is_verified,
                u.created_at
            FROM users u 
            JOIN doctor_details d ON u.id = d.user_id 
            WHERE u.role = 'Doctor' AND d.is_verified = 0
            ORDER BY d.id DESC
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "status" => "success", 
            "queue" => $doctors,
            "pending_count" => (int)$countPending,
            "reviewed_count" => (int)$countReviewed
        ]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit();
}

// ==========================================
// APPROVE OR REJECT ACTION (POST METHOD)
// ==========================================
if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (empty($data['doctor_id']) || empty($data['action'])) {
        echo json_encode(["status" => "error", "message" => "Incomplete request parameters. Missing doctor_id or action."]);
        exit();
    }

    $doctorId = $data['doctor_id'];
    $adminId = isset($data['admin_id']) ? intval($data['admin_id']) : 1; 
    $actionInput = $data['action'];
    $reason = isset($data['rejection_reason']) ? $data['rejection_reason'] : 'Not qualified'; 
    
    $isVerified = ($actionInput === 'verify') ? 1 : 2; 

    try {
        $pdo->beginTransaction();

        // Update verification status (NO updated_at - column doesn't exist)
        $stmt = $pdo->prepare("UPDATE doctor_details SET is_verified = ? WHERE user_id = ?");
        $stmt->execute([$isVerified, $doctorId]);

        // Update users.profile_completed if verified
        if ($actionInput === 'verify') {
            $updateUser = $pdo->prepare("UPDATE users SET profile_completed = 1 WHERE id = ?");
            $updateUser->execute([$doctorId]);
        }

        // Get doctor name
        $docStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $docStmt->execute([$doctorId]);
        $doctorName = $docStmt->fetchColumn() ?: "Doctor";

        if ($actionInput === 'verify') {
            $docTitle = "Account Approved!";
            $docMessage = "Congratulations Dr. $doctorName, your medical credentials have been successfully verified by our board.";
            $adminMessage = "You have successfully verified and activated the profile credentials for Dr. $doctorName.";
        } else {
            $docTitle = "Application Update: Not Approved";
            $docMessage = "Hello, your profile application could not be approved at this time due to: $reason.";
            $adminMessage = "You rejected the onboarding credentials for Dr. $doctorName due to: $reason.";
        }

        $pdo->commit();

        // Send notifications (isolated from transaction)
        try {
            $notifDoc = $pdo->prepare("INSERT INTO notifications (user_id, title, message, created_at) VALUES (?, ?, ?, NOW())");
            $notifDoc->execute([$doctorId, $docTitle, $docMessage]);

            $notifAdmin = $pdo->prepare("INSERT INTO notifications (user_id, title, message, created_at) VALUES (?, ?, ?, NOW())");
            $notifAdmin->execute([$adminId, "Verification Confirmed", $adminMessage]);

            $logStmt = $pdo->prepare("INSERT INTO admin_logs (action_type, description, target_user_id, created_at) VALUES (?, ?, ?, NOW())");
            $logStmt->execute(['VERIFICATION_ACTION', $adminMessage, $doctorId]);

        } catch (PDOException $notifError) {
            echo json_encode([
                "status" => "success", 
                "message" => "Doctor verification updated. Background notifications skipped: " . $notifError->getMessage()
            ]);
            exit();
        }

        echo json_encode(["status" => "success", "message" => "Verification finalized. Alerts dispatched."]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(["status" => "error", "message" => "Core Transaction aborted: " . $e->getMessage()]);
    }
    exit();
}

// Invalid method
echo json_encode(["status" => "error", "message" => "Invalid request method"]);
?>