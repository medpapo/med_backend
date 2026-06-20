<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

require_once '../config.php';

// Ensure standard files payload exists
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid Request Method Context"]);
    exit;
}

$userId = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
if ($userId === 0) {
    echo json_encode(["status" => "error", "message" => "Missing associated doctor identifier context."]);
    exit;
}

// Formulate dynamic upload repository path
$uploadDir = "../uploads/medical_docs/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$uploadedFilesUrls = [];

if (!empty($_FILES['doc_attachments'])) {
    $files = $_FILES['doc_attachments'];
    
    // Normalize data shape for single vs multiple documents collection loop structures
    $fileCount = is_array($files['name']) ? count($files['name']) : 1;
    
    for ($i = 0; $i < $fileCount; $i++) {
        $tmpName  = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
        $origName = is_array($files['name']) ? $files['name'][$i] : $files['name'];
        $error    = is_array($files['error']) ? $files['error'][$i] : $files['error'];
        
        if ($error === UPLOAD_ERR_OK) {
            $fileExt = pathinfo($origName, PATHINFO_EXTENSION);
            // Create a clean system name string matching to user tracking record blocks
            $cleanName = "doc_" . $userId . "_" . uniqid() . "." . $fileExt;
            $targetPath = $uploadDir . $cleanName;
            
            if (move_uploaded_uploaded_file($tmpName, $targetPath)) {
                $uploadedFilesUrls[] = [
                    "original_name" => $origName,
                    "saved_path" => "uploads/medical_docs/" . $cleanName
                ];
            }
        }
    }
}

if (count($uploadedFilesUrls) > 0) {
    echo json_encode([
        "status" => "success", 
        "message" => "Clinical documentation staged successfully.",
        "files" => $uploadedFilesUrls
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "No files parseable or saved to backend stream."]);
}
?>