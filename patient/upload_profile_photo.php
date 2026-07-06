<?php
// patient/upload_profile_photo.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit();
}

$user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

if ($user_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid user ID"]);
    exit();
}

if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["status" => "error", "message" => "No file uploaded or upload error"]);
    exit();
}

$upload_dir = '../uploads/profiles/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$file = $_FILES['profile_photo'];
$file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'profile_' . $user_id . '_' . time() . '.' . $file_ext;
$filepath = $upload_dir . $filename;

if (move_uploaded_file($file['tmp_name'], $filepath)) {
    $db_filepath = 'uploads/profiles/' . $filename;
    
    $stmt = $pdo->prepare("UPDATE users SET profile_photo_url = ? WHERE id = ?");
    $stmt->execute([$db_filepath, $user_id]);
    
    echo json_encode([
        "status" => "success",
        "message" => "Profile photo uploaded successfully",
        "profile_photo_url" => $db_filepath
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to upload file"
    ]);
}
?>