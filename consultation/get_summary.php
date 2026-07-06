<?php
require_once '../config.php';

$appointment_id = isset($_GET['appointment_id']) ? intval($_GET['appointment_id']) : 0;
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$role = isset($_GET['role']) ? $_GET['role'] : '';

if ($appointment_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid appointment ID"]);
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            a.id as appointment_id,
            a.patient_id,
            a.patient_name,
            a.doctor_id,
            a.appointment_date,
            a.scheduled_time,
            a.consultation_type,
            a.clinical_issue as symptoms,
            a.payment_status,
            a.status as appointment_status,
            a.created_at,
            c.id as consultation_id,
            c.notes as clinical_notes,
            c.diagnosis,
            c.recommendations,
            c.follow_up_info,
            c.status as consultation_status,
            u.full_name as doctor_name,
            u.profile_photo_url as doctor_photo,
            p.gender as patient_gender,
            p.date_of_birth as patient_dob,
            p.medical_history_summary,
            r.rating,
            r.review_text,
            r.created_at as review_date,
            vs.session_link,
            vs.duration_minutes,
            vs.status as video_status
        FROM appointments a
        LEFT JOIN consultations c ON a.id = c.appointment_id
        LEFT JOIN users u ON a.doctor_id = u.id
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN reviews r ON a.id = r.appointment_id
        LEFT JOIN video_sessions vs ON a.id = vs.appointment_id
        WHERE a.id = ?
    ");
    $stmt->execute([$appointment_id]);
    $summary = $stmt->fetch();

    if (!$summary) {
        echo json_encode(["status" => "error", "message" => "Consultation not found"]);
        exit();
    }

    // Calculate duration
    $duration = null;
    if ($summary['created_at'] && $summary['appointment_status'] === 'completed') {
        $start = new DateTime($summary['created_at']);
        $end = new DateTime($summary['appointment_date'] . ' ' . $summary['scheduled_time']);
        $diff = $start->diff($end);
        $duration = $diff->format('%h hours %i minutes');
    }

    // Calculate patient age
    $age = 'N/A';
    if ($summary['patient_dob']) {
        $dob = new DateTime($summary['patient_dob']);
        $now = new DateTime();
        $age = $now->diff($dob)->y;
    }

    $response = [
        "appointment_id" => (string)$summary['appointment_id'],
        "consultation_id" => (string)$summary['consultation_id'],
        "patient" => [
            "id" => (string)$summary['patient_id'],
            "name" => $summary['patient_name'],
            "age" => (string)$age,
            "gender" => $summary['patient_gender'] ?? 'N/A',
            "medical_history" => $summary['medical_history_summary']
        ],
        "doctor" => [
            "id" => (string)$summary['doctor_id'],
            "name" => $summary['doctor_name'],
            "photo" => $summary['doctor_photo']
        ],
        "consultation" => [
            "date" => $summary['appointment_date'],
            "time" => date('h:i A', strtotime($summary['scheduled_time'])),
            "type" => $summary['consultation_type'],
            "symptoms" => $summary['symptoms'],
            "status" => $summary['appointment_status'],
            "payment_status" => $summary['payment_status'],
            "duration" => $duration
        ],
        "clinical" => [
            "diagnosis" => $summary['diagnosis'],
            "notes" => $summary['clinical_notes'],
            "recommendations" => $summary['recommendations'],
            "follow_up" => $summary['follow_up_info']
        ],
        "review" => [
            "rating" => $summary['rating'] ? (int)$summary['rating'] : null,
            "comment" => $summary['review_text'],
            "date" => $summary['review_date']
        ],
        "video" => [
            "link" => $summary['session_link'],
            "duration" => $summary['duration_minutes'],
            "status" => $summary['video_status']
        ]
    ];

    echo json_encode([
        "status" => "success",
        "data" => $response
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Server error: " . $e->getMessage()
    ]);
}
?>