<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config.php';

$input = json_decode(file_get_contents('php://input'), true);

$patient_id = isset($input['patient_id']) ? intval($input['patient_id']) : null;
$doctor_id = isset($input['doctor_id']) ? intval($input['doctor_id']) : null;
$appointment_date = isset($input['appointment_date']) ? $input['appointment_date'] : null;
$scheduled_time = isset($input['scheduled_time']) ? $input['scheduled_time'] : null;
$consultation_type = isset($input['consultation_type']) ? $input['consultation_type'] : null;
$clinical_issue = isset($input['clinical_issue']) ? $input['clinical_issue'] : null;
$amount = isset($input['amount']) ? floatval($input['amount']) : 0;
$patient_name = isset($input['patient_name']) ? $input['patient_name'] : null;
$action = isset($input['action']) ? $input['action'] : 'create';

if (!$patient_id || !$doctor_id || !$appointment_date || !$scheduled_time || !$consultation_type) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required fields'
    ]);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Get patient name if not provided
    if (!$patient_name) {
        $getPatient = "SELECT u.full_name, u.id as user_id FROM patients p 
                       JOIN users u ON p.user_id = u.id 
                       WHERE p.id = :patient_id";
        $stmt = $pdo->prepare($getPatient);
        $stmt->execute([':patient_id' => $patient_id]);
        $patient = $stmt->fetch();
        $patient_name = $patient ? $patient['full_name'] : 'Patient';
        $patient_user_id = $patient ? $patient['user_id'] : null;
    }
    
    // Insert appointment
    $insertAppointment = "INSERT INTO appointments 
                         (patient_id, patient_name, doctor_id, appointment_date, scheduled_time, 
                          consultation_type, clinical_issue, payment_status, status) 
                         VALUES 
                         (:patient_id, :patient_name, :doctor_id, :appointment_date, :scheduled_time,
                          :consultation_type, :clinical_issue, 'Pending', 'pending')";
    
    $stmt = $pdo->prepare($insertAppointment);
    $stmt->execute([
        ':patient_id' => $patient_id,
        ':patient_name' => $patient_name,
        ':doctor_id' => $doctor_id,
        ':appointment_date' => $appointment_date,
        ':scheduled_time' => $scheduled_time,
        ':consultation_type' => $consultation_type,
        ':clinical_issue' => $clinical_issue
    ]);
    
    $appointment_id = $pdo->lastInsertId();
    
    // ✅ FIXED: Get doctor user_id from doctor_details (NOT doctors table)
    $getDoctorUser = "SELECT user_id FROM doctor_details WHERE id = :doctor_id";
    $stmt = $pdo->prepare($getDoctorUser);
    $stmt->execute([':doctor_id' => $doctor_id]);
    $doctor = $stmt->fetch();
    
    if ($doctor) {
        $insertNotification = "INSERT INTO notifications 
                              (user_id, title, message, is_read, created_at) 
                              VALUES 
                              (:user_id, 'New Appointment', :message, 0, NOW())";
        $stmt = $pdo->prepare($insertNotification);
        $message = "$patient_name has booked a $consultation_type consultation with you. Payment pending.";
        $stmt->execute([
            ':user_id' => $doctor['user_id'],
            ':message' => $message
        ]);
    }
    
    $pdo->commit();
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Appointment created. Please complete payment.',
        'data' => [
            'appointment_id' => $appointment_id,
            'patient_name' => $patient_name,
            'amount' => $amount,
            'payment_status' => 'Pending',
            'status' => 'pending'
        ]
    ]);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Book consultation error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>