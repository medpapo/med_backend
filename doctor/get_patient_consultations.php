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
$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;

if ($patient_id <= 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Patient ID is required'
    ]);
    exit();
}

try {
    // Get all consultations for this patient with this doctor
    $sql = "
        SELECT 
            a.id,
            a.patient_id,
            a.patient_name,
            a.doctor_id,
            a.appointment_date,
            a.scheduled_time,
            a.consultation_type,
            a.clinical_issue,
            a.payment_status,
            a.status,
            a.created_at,
            c.id as consultation_id,
            c.diagnosis,
            c.recommendations,
            c.notes as consultation_notes,
            c.follow_up_info,
            c.status as consultation_status,
            u.full_name as doctor_name,
            d.specialization as doctor_specialty
        FROM appointments a
        LEFT JOIN consultations c ON a.id = c.appointment_id
        LEFT JOIN doctor_details d ON a.doctor_id = d.id
        LEFT JOIN users u ON d.user_id = u.id
        WHERE a.patient_id = :patient_id
        AND a.doctor_id = :doctor_id
        ORDER BY a.appointment_date DESC, a.scheduled_time DESC
        LIMIT 20
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':patient_id', $patient_id, PDO::PARAM_INT);
    $stmt->bindParam(':doctor_id', $doctor_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $consultations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the response
    $formatted = array_map(function($c) {
        return [
            'id' => intval($c['id']),
            'consultation_id' => $c['consultation_id'] ? intval($c['consultation_id']) : null,
            'patient_id' => intval($c['patient_id']),
            'patient_name' => $c['patient_name'],
            'doctor_id' => intval($c['doctor_id']),
            'doctor_name' => $c['doctor_name'] ?? 'Unknown Doctor',
            'doctor_specialty' => $c['doctor_specialty'] ?? 'General Practitioner',
            'appointment_date' => $c['appointment_date'],
            'scheduled_time' => $c['scheduled_time'],
            'consultation_type' => $c['consultation_type'],
            'clinical_issue' => $c['clinical_issue'],
            'payment_status' => $c['payment_status'] ?? 'Pending',
            'status' => $c['status'] ?? 'pending',
            'created_at' => $c['created_at'],
            'diagnosis' => $c['diagnosis'],
            'recommendations' => $c['recommendations'],
            'consultation_notes' => $c['consultation_notes'],
            'follow_up_info' => $c['follow_up_info'],
            'consultation_status' => $c['consultation_status'] ?? 'pending'
        ];
    }, $consultations);
    
    echo json_encode([
        'status' => 'success',
        'data' => $formatted,
        'count' => count($formatted)
    ]);
    
} catch (PDOException $e) {
    error_log("Get patient consultations error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>