<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
require_once '../config.php';

try {
    // Total Users broken down by explicit system access flags
    $patients = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'patient'")->fetchColumn();
    $doctors = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'doctor'")->fetchColumn();
    
    // Check pending count matching TINYINT 0 definition
    $pending = $conn->query("SELECT COUNT(*) FROM doctor_details WHERE is_verified = 0")->fetchColumn();

    echo json_encode([
        "status" => "success",
        "data" => [
            "total_patients" => intval($patients),
            "total_doctors" => intval($doctors),
            "pending_verifications" => intval($pending),
            "total_revenue_tzs" => 1450000 // Placeholder metric example
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}