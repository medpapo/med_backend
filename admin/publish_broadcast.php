<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    if (empty($data['title']) || empty($data['message']) || empty($data['target_role'])) {
        echo json_encode(["status" => "error", "message" => "Incomplete notification block schema parameters."]);
        exit();
    }

    $title = $data['title'];
    $message = $data['message'];
    $targetRole = $data['target_role']; // 'All', 'Patient', 'Doctor'
    $adminId = isset($data['admin_id']) ? $data['admin_id'] : 1;

    try {
        $pdo->beginTransaction();

        // 1. Build dynamic target recipient SQL routing injection block
        if ($targetRole === 'All') {
            $userQuery = "SELECT id FROM users WHERE role IN ('Patient', 'Doctor')";
            $stmt = $pdo->prepare($userQuery);
            $stmt->execute();
        } else {
            $userQuery = "SELECT id FROM users WHERE role = ?";
            $stmt = $pdo->prepare($userQuery);
            $stmt->execute([$targetRole]);
        }
        
        $recipients = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // 2. Multi-insert dispatch statement into system core notification registry
        if (!empty($recipients)) {
            $insertQuery = "INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)";
            $insertStmt = $pdo->prepare($insertQuery);
            
            foreach ($recipients as $userId) {
                $insertStmt->execute([$userId, $title, $message]);
            }
        }

        // 3. Document track entry into System Admin Logs table
        $logDescription = "Dispatched system broadcast bulletin titled '$title' targeting audience: $targetRole.";
        $logStmt = $pdo->prepare("INSERT INTO admin_logs (action_type, description, target_user_id) VALUES (?, ?, ?)");
        $logStmt->execute(['BROADCAST_DISPATCH', $logDescription, $adminId]);

        $pdo->commit();
        echo json_encode(["status" => "success", "message" => "Broadcast dispatched to " . count($recipients) . " active users successfully."]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}
?>