<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request protocol method type."]);
    exit();
}

$user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

if ($user_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Missing or invalid user configuration identification context."]);
    exit();
}

if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["status" => "error", "message" => "No profile binary data stream was received by the server storage bucket."]);
    exit();
}

try {
    $fileTmpPath = $_FILES['profile_photo']['tmp_name'];
    $fileName = $_FILES['profile_photo']['name'];
    $fileType = $_FILES['profile_photo']['type'];
    
    // Validate image format types
    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/jpg'];
    if (!in_array($fileType, $allowedMimeTypes)) {
        echo json_encode(["status" => "error", "message" => "Unsupported file format. Use standard JPEG or PNG files."]);
        exit();
    }

    // Define structure targets
    $uploadDir = '../uploads/profiles/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION) ?: 'jpg';
    $newFileName = 'profile_' . $user_id . '_' . time() . '.' . $fileExtension;
    $targetFileStoragePath = $uploadDir . $newFileName;
    
    // Absolute web path folder mapping location index path for mobile network downloads
    $databaseSavePath = 'uploads/profiles/' . $newFileName;

    if (move_uploaded_file($fileTmpPath, $targetFileStoragePath)) {
        // Query to look up old image and remove it to save storage space
        $oldPhotoQuery = "SELECT profile_photo_url FROM users WHERE id = ? LIMIT 1";
        $stmtOld = $pdo->prepare($oldPhotoQuery);
        $stmtOld->execute([$user_id]);
        $oldPhotoPath = $stmtOld->fetchColumn();

        if ($oldPhotoPath && file_exists('../' . $oldPhotoPath)) {
            @unlink('../' . $oldPhotoPath);
        }

        // Commit updated image path directly to users table configuration
        $updateQuery = "UPDATE users SET profile_photo_url = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $pdo->prepare($updateQuery);
        $stmt->execute([$databaseSavePath, $user_id]);

        echo json_encode([
            "status" => "success",
            "message" => "Profile photo updated successfully.",
            "profile_photo_url" => $databaseSavePath
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to write file stream to server storage system location."]);
    }

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>