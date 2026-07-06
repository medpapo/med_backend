<?php
require_once '../config.php';

$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;

if (!$doctor_id) {
    echo json_encode([
        "status" => "error",
        "message" => "Doctor ID required"
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            a.id as appointment_id,
            a.patient_id,
            a.patient_name,
            a.appointment_date as date,
            a.scheduled_time as time,
            a.consultation_type,
            a.clinical_issue as symptoms,
            a.payment_status,
            a.status as appointment_status,
            c.id as consultation_id,
            c.notes,
            c.diagnosis,
            c.recommendations,
            c.status as consultation_status,
            u.full_name as patient_full_name,
            u.email as patient_email,
            u.phone as patient_phone
        FROM appointments a
        INNER JOIN consultations c ON a.id = c.appointment_id
        LEFT JOIN users u ON a.patient_id = u.id
        WHERE a.doctor_id = ?
        ORDER BY a.appointment_date DESC, a.scheduled_time DESC
    ");
    $stmt->execute([$doctor_id]);
    $consultations = $stmt->fetchAll();
    
    $formattedConsultations = array_map(function($item) {
        return [
            'appointment_id' => (string)$item['appointment_id'],
            'consultation_id' => (string)$item['consultation_id'],
            'patient_id' => (string)$item['patient_id'],
            'patient_name' => $item['patient_name'],
            'patient_full_name' => $item['patient_full_name'],
            'patient_email' => $item['patient_email'],
            'patient_phone' => $item['patient_phone'],
            'date' => $item['date'],
            'time' => date('h:i A', strtotime($item['time'])),
            'consultation_type' => $item['consultation_type'],
            'symptoms' => $item['symptoms'],
            'payment_status' => $item['payment_status'],
            'appointment_status' => $item['appointment_status'],
            'consultation_status' => $item['consultation_status'],
            'notes' => $item['notes'],
            'diagnosis' => $item['diagnosis'],
            'recommendations' => $item['recommendations']
        ];
    }, $consultations);
    
    echo json_encode([
        "status" => "success",
        "data" => $formattedConsultations
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>