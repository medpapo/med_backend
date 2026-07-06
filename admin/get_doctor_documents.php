<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config.php';

// Frontend passes user_id as doctor_id
$user_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;

if ($user_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid doctor ID"]);
    exit();
}

try {
    // Get doctor_details.id for this user
    $detailStmt = $pdo->prepare("SELECT id FROM doctor_details WHERE user_id = ?");
    $detailStmt->execute([$user_id]);
    $detailId = $detailStmt->fetchColumn();

    if ($detailId) {
        $stmt = $pdo->prepare("
            SELECT id, doctor_id, document_name, document_url, uploaded_at 
            FROM doctor_documents 
            WHERE doctor_id = ?
            ORDER BY uploaded_at DESC
        ");
        $stmt->execute([$detailId]);
        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $documents = [];
    }

    echo json_encode([
        "status" => "success",
        "documents" => $documents,
        "count" => count($documents)
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>