<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

ini_set('display_errors', 0);
error_reporting(E_ALL);

ob_start();

require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    echo json_encode(["status" => "error", "message" => "Invalid Request Method Context"]);
    exit;
}

$userId = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
if ($userId === 0) {
    ob_clean();
    echo json_encode(["status" => "error", "message" => "Missing associated doctor identifier context."]);
    exit;
}

// Get doctor_details.id for this user
$detailStmt = $pdo->prepare("SELECT id FROM doctor_details WHERE user_id = ?");
$detailStmt->execute([$userId]);
$doctorDetailId = $detailStmt->fetchColumn();

// If no doctor_details row exists, use user_id as the doctor_id
if (!$doctorDetailId) {
    $doctorDetailId = $userId;
}

// Upload directory
$uploadDir = "../uploads/medical_docs/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$uploadedFilesUrls = [];

if (!empty($_FILES['doc_attachments'])) {
    $files = $_FILES['doc_attachments'];
    
    $fileCount = is_array($files['name']) ? count($files['name']) : 1;
    
    for ($i = 0; $i < $fileCount; $i++) {
        $tmpName  = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
        $origName = is_array($files['name']) ? $files['name'][$i] : $files['name'];
        $error    = is_array($files['error']) ? $files['error'][$i] : $files['error'];
        
        if ($error === UPLOAD_ERR_OK && $tmpName) {
            $fileExt = pathinfo($origName, PATHINFO_EXTENSION);
            $cleanName = "doc_" . $userId . "_" . uniqid() . "." . $fileExt;
            $targetPath = $uploadDir . $cleanName;
            
            if (move_uploaded_file($tmpName, $targetPath)) {
                $savedPath = "uploads/medical_docs/" . $cleanName;
                $dbId = null;
                
                // SAVE TO DATABASE
                try {
                    $insertDoc = $pdo->prepare("
                        INSERT INTO doctor_documents (doctor_id, document_name, document_url, uploaded_at) 
                        VALUES (?, ?, ?, NOW())
                    ");
                    $insertDoc->execute([$doctorDetailId, $origName, $savedPath]);
                    $dbId = $pdo->lastInsertId();
                } catch (PDOException $e) {
                    error_log("DB INSERT FAILED: " . $e->getMessage());
                }
                
                $uploadedFilesUrls[] = [
                    "original_name" => $origName,
                    "saved_path" => $savedPath,
                    "db_id" => $dbId
                ];
            }
        }
    }
}

ob_clean();

if (count($uploadedFilesUrls) > 0) {
    echo json_encode([
        "status" => "success", 
        "message" => "Clinical documentation staged and saved successfully.",
        "files" => $uploadedFilesUrls,
        "saved_count" => count($uploadedFilesUrls)
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "No files parseable or saved to backend stream."]);
}
exit;
?>