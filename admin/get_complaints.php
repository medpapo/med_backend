<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");

require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];

// ---- FETCH FLAGGED COMPLAINTS ----
if ($method === 'GET') {
    try {
        // Flagged entries represent pending profile assessments or account safety overrides
        $stmt = $pdo->query("SELECT id, full_name, email, role, is_active, updated_at 
                             FROM users 
                             WHERE profile_completed = 0 
                             ORDER BY updated_at DESC");
        $flaggedUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $complaints = [];
        foreach ($flaggedUsers as $user) {
            $complaints[] = [
                "id" => $user['id'],
                "user_name" => $user['full_name'],
                "role" => $user['role'],
                "email" => $user['email'],
                "category" => $user['role'] === 'Doctor' ? 'Credential Dispute' : 'Account Verification Hold',
                "summary" => "System access interface flagged. Requires administrative manual audit review.",
                "status" => $user['is_active'] === 1 ? 'PENDING' : 'RESOLVED',
                "date" => date("d M Y", strtotime($user['updated_at']))
            ];
        }

        echo json_encode(["status" => "success", "data" => $complaints]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}

// ---- RESOLVE COMPLAINT (Mark profile_completed = 1) ----
if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!isset($data['user_id'])) {
        echo json_encode(["status" => "error", "message" => "Missing identification transaction token."]);
        exit();
    }

    try {
        // Clearing the flag marks the dispute resolve sequence complete
        $stmt = $pdo->prepare("UPDATE users SET profile_completed = 1, is_active = 1 WHERE id = ?");
        $stmt->execute([(int)$data['user_id']]);

        echo json_encode(["status" => "success", "message" => "Complaint cleared successfully."]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}
?>