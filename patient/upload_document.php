<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config.php';

if (empty($_POST['appointment_id']) || empty($_FILES['document'])) {
    echo json_encode(["status" => "error", "message" => "No file or appointment attachment specified."]);
    exit();
}

$appointmentId = $_POST['appointment_id'];
$targetDir = "../uploads/lab_reports/";

if (!file_exists($targetDir)) {
    mkdir($targetDir, 0777, true);
}

$fileName = time() . "_" . basename($_FILES["document"]["name"]);
$targetFilePath = $targetDir . $fileName;

if (move_uploaded_file($_FILES["document"]["tmp_name"], $targetFilePath)) {
    try {
        $stmt = $pdo->prepare("UPDATE appointments SET lab_document_url = ? WHERE id = ?");
        $stmt->execute([$targetFilePath, $appointmentId]);
        echo json_encode(["status" => "success", "message" => "Medical lab analysis sheet successfully linked to appointment profile."]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "File processing failed on filesystem writing tier."]);
}
?>