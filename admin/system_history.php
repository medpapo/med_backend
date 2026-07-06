<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config.php';

try {
    $filter = isset($_GET['type']) ? trim($_GET['type']) : 'ALL';
    
    // Querying the columns you actually have inside the users table
    $query = "SELECT id, full_name, email, role, is_active, profile_completed, created_at, updated_at 
              FROM users 
              ORDER BY updated_at DESC LIMIT 50";
              
    $stmt = $pdo->query($query);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $logs = [];
    foreach ($rows as $row) {
        // 1. Determine if this row represents a recent modification log or initialization registration log
        $isModified = ($row['updated_at'] !== $row['created_at']);
        
        $regType = 'AUTHENTICATION';
        $modType = 'SECURITY';
        
        // Handle contextual text generation mapping your specific database column configurations
        if (!$isModified) {
            $logItem = [
                "id" => $row['id'] . "_c",
                "action_type" => "AUTHENTICATION",
                "title" => "New " . $row['role'] . " Initialization",
                "description" => "Account baseline record generated for platform operator " . $row['full_name'] . " (" . $row['email'] . ").",
                "operator" => "SYSTEM_DAEMON",
                "created_at" => $row['created_at']
            ];
            
            if ($filter === 'ALL' || $filter === 'AUTHENTICATION') {
                $logs[] = $logItem;
            }
        } else {
            // If profile_completed configuration changed or account toggled active
            $statusText = ($row['is_active'] == 1) ? "Active Access Matrix" : "Suspended Node";
            $logItem = [
                "id" => $row['id'] . "_u",
                "action_type" => $row['profile_completed'] == 1 ? "VERIFICATION" : "SECURITY",
                "title" => $row['role'] . " Profile Alteration",
                "description" => "Security registry modified for " . $row['full_name'] . ". Profile status: " . ($row['profile_completed'] == 1 ? 'Completed' : 'Pending Parameters') . " | " . $statusText,
                "operator" => "Admin Control",
                "created_at" => $row['updated_at']
            ];
            
            if ($filter === 'ALL' || $filter === $logItem['action_type']) {
                $logs[] = $logItem;
            }
        }
    }

    echo json_encode(["status" => "success", "data" => $logs]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>