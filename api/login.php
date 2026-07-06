<?php
// /opt/lampp/htdocs/med/med_backend/api/login.php
if (isset($_SERVER['HTTP_ORIGIN'])) {
    header("Access-Control-Allow-Origin: " . $_SERVER['HTTP_ORIGIN']);
} else {
    header("Access-Control-Allow-Origin: *");
}
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['identity']) || empty($data['password'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Identity credentials and password parameters required."]);
    exit();
}

$identity = trim($data['identity']);
$password = $data['password'];

try {
    // MATCHED SCHEMA: Check 'full_name' or 'email' or 'phone', and grab 'password_hash'
    $stmt = $pdo->prepare("SELECT id, full_name, email, password_hash, role FROM users WHERE full_name = ? OR email = ? OR phone = ?");
    $stmt->execute([$identity, $identity, $identity]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verify hashed value check using database schema column
    if (!$user || !password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Invalid email/username or password configuration entered."]);
        exit();
    }

    echo json_encode([
        "status" => "success",
        "message" => "Authenticated successfully.",
        "user" => [
            "id" => $user['id'],
            "name" => $user['full_name'],
            "email" => $user['email'],
            "role" => $user['role']
        ]
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database Execution Failure: " . $e->getMessage()]);
}
?>