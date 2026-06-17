<?php
// /opt/lampp/htdocs/med/med_backend/admin/handle_complaint.php
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['complaint_id']) || empty($data['resolution_status'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing complaint transaction processing attributes."]);
    exit();
}

try {
    // Resolve complaint or adjust matching state variable
    $stmt = $pdo->prepare("UPDATE complaints SET status = ?, resolution_notes = ? WHERE id = ?");
    $stmt->execute([
        $data['resolution_status'], // e.g., 'Resolved', 'Investigating'
        $data['notes'] ?? 'Resolved by admin.',
        $data['complaint_id']
    ]);

    echo json_encode(["status" => "success", "message" => "Complaint case ledger state modified."]);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>