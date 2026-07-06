<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['profile_photo']) || !isset($_POST['admin_id'])) {
        echo json_encode(["status" => "error", "message" => "Missing media layout tracking payload identifiers."]);
        exit();
    }

    $adminId = intval($_POST['admin_id']);
    $file = $_FILES['profile_photo'];
    
    $uploadDir = '../uploads/profiles/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newFileName = "admin_" . $adminId . "_" . time() . "." . $fileExtension;
    $targetFilePath = $uploadDir . $newFileName;

    if (move_uploaded_file($file['tmp_name'], $targetFilePath)) {
        $dbPath = "uploads/profiles/" . $newFileName;
        
        $query = "UPDATE users SET profile_photo_url = ? WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$dbPath, $adminId]);

        echo json_encode([
            "status" => "success", 
            "message" => "Profile photo path updated inside ledger matrix.",
            "image_url" => $dbPath
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to write raw data block down to disk storage filesystem array."]);
    }
}
?>