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

$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : 0;

if ($patient_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Patient ID is required"
    ]);
    exit();
}

try {
    // ✅ Get all prescriptions for the patient
    $query = "
        SELECT 
            p.id,
            p.consultation_id,
            p.patient_id,
            p.patient_name,
            p.doctor_id,
            p.doctor_name,
            p.diagnosis,
            p.medication,
            p.dosage,
            p.strength,
            p.frequency,
            p.quantity,
            p.duration_days,
            p.timing,
            p.instructions,
            p.notes,
            p.status as prescription_status,
            p.created_at,
            p.updated_at
        FROM prescriptions p
        WHERE p.patient_id = ?
        ORDER BY p.created_at DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$patient_id]);
    $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ✅ Format the response - ensure all fields have values
    $formatted = array_map(function($p) {
        return [
            'id' => intval($p['id']),
            'consultation_id' => $p['consultation_id'] ? intval($p['consultation_id']) : null,
            'patient_id' => intval($p['patient_id']),
            'patient_name' => $p['patient_name'] ?? '',
            'doctor_id' => intval($p['doctor_id']),
            'doctor_name' => $p['doctor_name'] ?: 'Dr. Unknown',
            'diagnosis' => $p['diagnosis'] ?? '',
            'medication' => $p['medication'] ?? '',
            'dosage' => $p['dosage'] ?? '',
            'strength' => $p['strength'] ?? '',
            'frequency' => $p['frequency'] ?? '',
            'quantity' => $p['quantity'] ?? '',
            'duration_days' => intval($p['duration_days'] ?? 0),
            'timing' => $p['timing'] ?? '',
            'instructions' => $p['instructions'] ?? '',
            'notes' => $p['notes'] ?? '',
            'status' => $p['prescription_status'] ?? 'active',
            'created_at' => $p['created_at'] ?? '',
            'updated_at' => $p['updated_at'] ?? ''
        ];
    }, $prescriptions);
    
    echo json_encode([
        "status" => "success",
        "data" => $formatted,
        "count" => count($formatted)
    ]);
    
} catch (PDOException $e) {
    error_log("Get prescriptions error: " . $e->getMessage());
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>