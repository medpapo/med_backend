<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];

// ---- HANDLE GET: Fetch Users dynamically with Search and Role Filtering ----
if ($method === 'GET') {
    try {
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $role = isset($_GET['role']) ? trim($_GET['role']) : 'All';

        $query = "SELECT id, full_name, email, phone, role, is_active, profile_completed, created_at 
                  FROM users WHERE 1=1";
        $params = [];

        if ($role !== 'All') {
            $query .= " AND role = ?";
            $params[] = $role;
        }

        if (!empty($search)) {
            $query .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
            $wildcard = "%$search%";
            $params[] = $wildcard;
            $params[] = $wildcard;
            $params[] = $wildcard;
        }

        $query .= " ORDER BY created_at DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(["status" => "success", "data" => $users]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}

// ---- HANDLE POST: Toggle User Activation Status (is_active) ----
if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!isset($data['user_id']) || !isset($data['is_active'])) {
        echo json_encode(["status" => "error", "message" => "Missing user transaction parameters."]);
        exit();
    }

    try {
        $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        $stmt->execute([(int)$data['is_active'], (int)$data['user_id']]);

        echo json_encode(["status" => "success", "message" => "User status modernized in core ledger."]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}

// ---- HANDLE DELETE: Remove Profile from System ----
if ($method === 'DELETE') {
    if (!isset($_GET['user_id'])) {
        echo json_encode(["status" => "error", "message" => "Missing identity parameter for termination."]);
        exit();
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([(int)$_GET['user_id']]);

        echo json_encode(["status" => "success", "message" => "Profile purged completely from system records."]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}
?>