<?php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

error_log("Book appointment request: " . json_encode($data));

$patient_id = isset($data['patient_id']) ? intval($data['patient_id']) : null;
$doctor_id = isset($data['doctor_id']) ? intval($data['doctor_id']) : null;
$appointment_date = isset($data['appointment_date']) ? $data['appointment_date'] : null;
$scheduled_time = isset($data['scheduled_time']) ? $data['scheduled_time'] : null;
$consultation_type = isset($data['consultation_type']) ? $data['consultation_type'] : null;
$clinical_issue = isset($data['clinical_issue']) ? $data['clinical_issue'] : null;
$patient_name = isset($data['patient_name']) ? $data['patient_name'] : null;
$payment_reference = isset($data['payment_reference']) ? $data['payment_reference'] : null;
$amount = isset($data['amount']) ? floatval($data['amount']) : 0;

$missingFields = [];
if (!$patient_id) $missingFields[] = 'patient_id';
if (!$doctor_id) $missingFields[] = 'doctor_id';
if (!$appointment_date) $missingFields[] = 'appointment_date';
if (!$scheduled_time) $missingFields[] = 'scheduled_time';
if (!$consultation_type) $missingFields[] = 'consultation_type';

if (!empty($missingFields)) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing required fields: " . implode(', ', $missingFields)
    ]);
    exit();
}

$allowedTypes = ['Chat', 'Voice', 'Video'];
if (!in_array($consultation_type, $allowedTypes)) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid consultation type. Allowed: Chat, Voice, Video"
    ]);
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Get patient info
    $stmt = $pdo->prepare("
        SELECT p.id as patient_id, p.user_id, u.full_name
        FROM patients p
        INNER JOIN users u ON p.user_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch();
    
    if (!$patient) {
        echo json_encode([
            "status" => "error",
            "message" => "Patient not found for ID: " . $patient_id
        ]);
        exit();
    }
    
    $patient_full_name = $patient_name ?: $patient['full_name'];
    
    // ✅ FIXED: Check if doctor exists in doctor_details (NOT doctors table)
    $stmt = $pdo->prepare("SELECT id, user_id FROM doctor_details WHERE id = ?");
    $stmt->execute([$doctor_id]);
    $doctor = $stmt->fetch();
    
    if (!$doctor) {
        echo json_encode([
            "status" => "error",
            "message" => "Doctor not found"
        ]);
        exit();
    }
    
    // Check if slot is already booked
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM appointments 
        WHERE doctor_id = ? AND appointment_date = ? AND scheduled_time = ? 
        AND status NOT IN ('cancelled', 'completed', 'rejected')
    ");
    $stmt->execute([$doctor_id, $appointment_date, $scheduled_time]);
    $conflict = $stmt->fetch();
    
    if ($conflict['count'] > 0) {
        echo json_encode([
            "status" => "error",
            "message" => "This time slot is already booked. Please choose another time."
        ]);
        exit();
    }
    
    // Insert appointment
    $payment_status = $payment_reference ? 'Paid' : 'Pending';
    
    $stmt = $pdo->prepare("
        INSERT INTO appointments (
            patient_id, 
            patient_name, 
            doctor_id, 
            appointment_date, 
            scheduled_time, 
            consultation_type,
            clinical_issue,
            payment_status,
            status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    
    $stmt->execute([
        $patient_id,
        $patient_full_name,
        $doctor_id,
        $appointment_date,
        $scheduled_time,
        $consultation_type,
        $clinical_issue,
        $payment_status
    ]);
    
    $appointment_id = $pdo->lastInsertId();
    
    // If payment was made
    if ($payment_reference) {
        $stmt = $pdo->prepare("UPDATE payments SET appointment_id = ? WHERE transaction_reference = ?");
        $stmt->execute([$appointment_id, $payment_reference]);
        
        // Create consultation
        $stmt = $pdo->prepare("
            INSERT INTO consultations (appointment_id, doctor_id, patient_id, status) 
            VALUES (?, ?, ?, 'pending')
        ");
        $stmt->execute([$appointment_id, $doctor_id, $patient_id]);
        
        // Notify doctor
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, is_read, created_at) 
            VALUES (?, ?, ?, 0, NOW())
        ");
        $stmt->execute([
            $doctor['user_id'],
            'New Appointment',
            $patient_full_name . " has booked a " . $consultation_type . " consultation. Payment confirmed."
        ]);
        
        // Notify patient
        $stmt->execute([
            $patient['user_id'],
            'Booking Confirmed',
            "Your consultation has been booked successfully. Payment confirmed."
        ]);
    } else {
        // Notify doctor (payment pending)
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, is_read, created_at) 
            VALUES (?, ?, ?, 0, NOW())
        ");
        $stmt->execute([
            $doctor['user_id'],
            'New Appointment Pending Payment',
            $patient_full_name . " has requested a " . $consultation_type . " consultation. Payment pending."
        ]);
        
        // Notify patient
        $stmt->execute([
            $patient['user_id'],
            'Appointment Created',
            "Your consultation has been created. Please complete payment to confirm."
        ]);
    }
    
    $pdo->commit();
    
    echo json_encode([
        "status" => "success",
        "message" => $payment_reference ? "Appointment booked successfully" : "Appointment created. Please complete payment.",
        "data" => [
            "appointment_id" => (string)$appointment_id,
            "patient_id" => (string)$patient_id,
            "patient_name" => $patient_full_name,
            "consultation_type" => $consultation_type,
            "payment_status" => $payment_status,
            "payment_reference" => $payment_reference
        ]
    ]);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Book appointment error: " . $e->getMessage());
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>