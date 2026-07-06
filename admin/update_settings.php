<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

$setting_key = isset($data['setting_key']) ? $data['setting_key'] : '';
$setting_value = isset($data['setting_value']) ? $data['setting_value'] : '';
$admin_id = isset($data['admin_id']) ? intval($data['admin_id']) : 0;

if (empty($setting_key) || $setting_value === '' || $admin_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Missing required parameters"]);
    exit();
}

try {
    // Check if setting exists
    $checkStmt = $pdo->prepare("SELECT id FROM platform_settings WHERE setting_key = ?");
    $checkStmt->execute([$setting_key]);
    $exists = $checkStmt->fetch();

    if ($exists) {
        $stmt = $pdo->prepare("UPDATE platform_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
        $stmt->execute([$setting_value, $setting_key]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO platform_settings (setting_key, setting_value, description, updated_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$setting_key, $setting_value, 'Platform fee percentage']);
    }

    // Log the action
    $logStmt = $pdo->prepare("INSERT INTO admin_logs (action_type, description, target_user_id, created_at) VALUES ('SETTINGS_UPDATE', ?, ?, NOW())");
    $logStmt->execute(["Updated setting: $setting_key to $setting_value", $admin_id]);

    echo json_encode([
        "status" => "success",
        "message" => "Setting updated successfully",
        "data" => [
            "setting_key" => $setting_key,
            "setting_value" => $setting_value
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>