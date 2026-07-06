<?php
require_once '../config.php';

$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : 0;
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

try {
    // If user_id is provided, get patient_id first
    if ($user_id > 0) {
        $stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $patient = $stmt->fetch();
        if ($patient) {
            $patient_id = $patient['id'];
        } else {
            echo json_encode([
                "status" => "error",
                "message" => "Patient not found for this user"
            ]);
            exit();
        }
    }
    
    if (!$patient_id) {
        echo json_encode([
            "status" => "error",
            "message" => "Patient ID or User ID required"
        ]);
        exit();
    }
    
    // Fixed: Join through doctor_details to get the actual doctor name
    $stmt = $pdo->prepare("
        SELECT 
            a.id,
            a.patient_id,
            a.patient_name,
            a.doctor_id,
            a.appointment_date as date,
            a.scheduled_time as time,
            a.consultation_type,
            a.clinical_issue as symptoms,
            a.payment_status,
            a.status,
            a.created_at,
            u.full_name as doctor_name,
            u.profile_photo_url as doctor_image,
            c.id as consultation_id,
            c.notes,
            c.diagnosis,
            c.recommendations,
            c.status as consultation_status,
            vs.session_link,
            vs.status as video_status
        FROM appointments a
        LEFT JOIN doctor_details dd ON a.doctor_id = dd.id
        LEFT JOIN users u ON dd.user_id = u.id
        LEFT JOIN consultations c ON a.id = c.appointment_id
        LEFT JOIN video_sessions vs ON a.id = vs.appointment_id
        WHERE a.patient_id = ?
        ORDER BY a.appointment_date DESC, a.scheduled_time DESC
    ");
    $stmt->execute([$patient_id]);
    $consultations = $stmt->fetchAll();
    
    $formattedConsultations = array_map(function($item) {
        return [
            'id' => (string)$item['id'],
            'doctorId' => (string)$item['doctor_id'],
            'doctorName' => $item['doctor_name'] ?: 'Doctor',
            'doctorImage' => $item['doctor_image'],
            'date' => $item['date'],
            'time' => date('h:i A', strtotime($item['time'])),
            'symptoms' => $item['symptoms'] ?: 'No symptoms recorded',
            'status' => $item['status'] ?: 'pending',
            'consultation_type' => $item['consultation_type'],
            'consultation_id' => $item['consultation_id'] ? (string)$item['consultation_id'] : null,
            'diagnosis' => $item['diagnosis'],
            'recommendations' => $item['recommendations'],
            'payment_status' => $item['payment_status'],
            'video_link' => $item['session_link'],
            'video_status' => $item['video_status'],
            'icon' => $item['consultation_type'] === 'Video' ? '📹' : 
                     ($item['consultation_type'] === 'Chat' ? '💬' : '📞')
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