<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once '../config.php';

$segment = isset($_GET['segment']) ? $_GET['segment'] : 'history';

try {
    switch ($segment) {
        case 'history':
            // Consultation History: Basic completion summaries
            $query = "SELECT c.id, d.name AS doctor_name, p.name AS patient_name, c.consultation_date, c.status, c.type 
                      FROM consultations c
                      JOIN users d ON c.doctor_id = d.id
                      JOIN users p ON c.patient_id = p.id
                      ORDER BY c.consultation_date DESC LIMIT 50";
            break;

        case 'logs':
            // Comprehensive Consultation Diagnostics Session Logs
            $query = "SELECT c.id, p.name AS patient, c.diagnosis, c.duration, c.total_fee AS earnings 
                      FROM consultations c
                      JOIN users p ON c.patient_id = p.id
                      WHERE c.status = 'completed'
                      ORDER BY c.id DESC";
            break;

        case 'global':
            // Pure Platform System Audit Traces Tracker Records
            $query = "SELECT id, action_type AS type, description AS volume, created_at AS time, 'Success' AS status 
                      FROM admin_logs 
                      ORDER BY created_at DESC LIMIT 100";
            break;

        default:
            echo json_encode(["status" => "error", "message" => "Invalid trace context window."]);
            exit();
    }

    $stmt = $pdo->query($query);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "segment" => $segment,
        "data" => $records
    ]);

} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>