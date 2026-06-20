<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
require_once '../config.php';

try {
    // Select all doctor details rows marked as pending (0)
    $stmt = $conn->query("SELECT dd.*, u.full_name, u.email 
                          FROM doctor_details dd 
                          JOIN users u ON dd.user_id = u.id 
                          WHERE dd.is_verified = 0");
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "success", "doctors" => $doctors]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}