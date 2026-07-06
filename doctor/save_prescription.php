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

// Log the incoming request
error_log("Save prescription request: " . json_encode($input));

// Validate required fields
$required = ['patient_id', 'doctor_id', 'medication', 'dosage', 'duration_days'];
$missing = [];

foreach ($required as $field) {
    if (!isset($input[$field]) || empty($input[$field])) {
        $missing[] = $field;
    }
}

if (!empty($missing)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required fields: ' . implode(', ', $missing)
    ]);
    exit();
}

$patient_id = intval($input['patient_id']);
$doctor_id = intval($input['doctor_id']);
$consultation_id = isset($input['consultation_id']) ? intval($input['consultation_id']) : null;
$patient_name = isset($input['patient_name']) ? $input['patient_name'] : null;
$doctor_name = isset($input['doctor_name']) ? $input['doctor_name'] : null;
$diagnosis = isset($input['diagnosis']) ? $input['diagnosis'] : null;
$medication = trim($input['medication']);
$dosage = trim($input['dosage']);
$strength = isset($input['strength']) ? trim($input['strength']) : null;
$frequency = isset($input['frequency']) ? trim($input['frequency']) : 'Once Daily';
$quantity = isset($input['quantity']) ? trim($input['quantity']) : null;
$duration_days = intval($input['duration_days']);
$timing = isset($input['timing']) ? trim($input['timing']) : 'After Food';
$instructions = isset($input['instructions']) ? trim($input['instructions']) : null;
$notes = isset($input['notes']) ? trim($input['notes']) : null;

try {
    $pdo->beginTransaction();
    
    // ✅ Verify patient exists and get patient name
    $stmt = $pdo->prepare("
        SELECT p.id, u.full_name 
        FROM patients p
        INNER JOIN users u ON p.user_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch();
    
    if (!$patient) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Patient not found'
        ]);
        exit();
    }
    
    // ✅ Verify doctor exists and get doctor's FULL NAME
    $stmt = $pdo->prepare("
        SELECT d.id, u.full_name, u.id as user_id
        FROM doctor_details d
        INNER JOIN users u ON d.user_id = u.id
        WHERE d.id = ?
    ");
    $stmt->execute([$doctor_id]);
    $doctor = $stmt->fetch();
    
    if (!$doctor) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Doctor not found'
        ]);
        exit();
    }
    
    // ✅ Get the correct doctor name from the database
    $doctorFullName = $doctor['full_name'] ?: 'Dr. Unknown';
    $patientFullName = $patient['full_name'] ?: 'Patient';
    
    error_log("Doctor found: ID={$doctor['id']}, Name={$doctorFullName}");
    error_log("Patient found: ID={$patient['id']}, Name={$patientFullName}");
    
    // ✅ If consultation_id is provided, verify it exists
    if ($consultation_id) {
        $stmt = $pdo->prepare("
            SELECT id FROM appointments 
            WHERE id = ? AND patient_id = ? AND doctor_id = ?
        ");
        $stmt->execute([$consultation_id, $patient_id, $doctor_id]);
        $consultation = $stmt->fetch();
        
        if (!$consultation) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Consultation not found or does not belong to this patient/doctor'
            ]);
            exit();
        }
    }
    
    // ✅ Check if prescriptions table exists, if not create it
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'prescriptions'");
    if ($tableCheck->rowCount() == 0) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS prescriptions (
                id INT(11) NOT NULL AUTO_INCREMENT,
                consultation_id INT(11) DEFAULT NULL,
                patient_id INT(11) NOT NULL,
                patient_name VARCHAR(255) NOT NULL,
                doctor_id INT(11) NOT NULL,
                doctor_name VARCHAR(255) NOT NULL,
                diagnosis TEXT DEFAULT NULL,
                medication VARCHAR(255) NOT NULL,
                dosage VARCHAR(100) NOT NULL,
                strength VARCHAR(50) DEFAULT NULL,
                frequency VARCHAR(50) DEFAULT 'Once Daily',
                quantity VARCHAR(50) DEFAULT NULL,
                duration_days INT(11) NOT NULL,
                timing VARCHAR(50) DEFAULT 'After Food',
                instructions TEXT DEFAULT NULL,
                notes TEXT DEFAULT NULL,
                status ENUM('active','completed','cancelled') DEFAULT 'active',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP(),
                PRIMARY KEY (id),
                KEY idx_patient (patient_id),
                KEY idx_doctor (doctor_id),
                KEY idx_consultation (consultation_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
    
    // ✅ Insert prescription with CORRECT doctor name
    $sql = "
        INSERT INTO prescriptions (
            consultation_id,
            patient_id,
            patient_name,
            doctor_id,
            doctor_name,
            diagnosis,
            medication,
            dosage,
            strength,
            frequency,
            quantity,
            duration_days,
            timing,
            instructions,
            notes,
            status
        ) VALUES (
            :consultation_id,
            :patient_id,
            :patient_name,
            :doctor_id,
            :doctor_name,
            :diagnosis,
            :medication,
            :dosage,
            :strength,
            :frequency,
            :quantity,
            :duration_days,
            :timing,
            :instructions,
            :notes,
            'active'
        )
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':consultation_id' => $consultation_id,
        ':patient_id' => $patient_id,
        ':patient_name' => $patientFullName,
        ':doctor_id' => $doctor_id,
        ':doctor_name' => $doctorFullName,  // ✅ Now saves the actual doctor name
        ':diagnosis' => $diagnosis,
        ':medication' => $medication,
        ':dosage' => $dosage,
        ':strength' => $strength,
        ':frequency' => $frequency,
        ':quantity' => $quantity,
        ':duration_days' => $duration_days,
        ':timing' => $timing,
        ':instructions' => $instructions,
        ':notes' => $notes
    ]);
    
    $prescription_id = $pdo->lastInsertId();
    
    // ✅ Create notification for patient
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, is_read, created_at) 
        VALUES (?, 'New Prescription', ?, 0, NOW())
    ");
    
    $notifMessage = "Dr. " . $doctorFullName . 
                    " has issued a prescription for " . $medication . 
                    ". Duration: " . $duration_days . " days.";
    
    // Get patient's user_id
    $stmtUser = $pdo->prepare("SELECT user_id FROM patients WHERE id = ?");
    $stmtUser->execute([$patient_id]);
    $patientUser = $stmtUser->fetch();
    
    if ($patientUser) {
        $stmt->execute([$patientUser['user_id'], $notifMessage]);
    }
    
    // ✅ Create notification for doctor (confirmation)
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, is_read, created_at) 
        VALUES (?, 'Prescription Sent', ?, 0, NOW())
    ");
    
    $doctorNotif = "Prescription for " . $patientFullName . 
                   " has been sent successfully.";
    
    // Get doctor's user_id
    $stmtUser = $pdo->prepare("SELECT user_id FROM doctor_details WHERE id = ?");
    $stmtUser->execute([$doctor_id]);
    $doctorUser = $stmtUser->fetch();
    
    if ($doctorUser) {
        $stmt->execute([$doctorUser['user_id'], $doctorNotif]);
    }
    
    $pdo->commit();
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Prescription saved successfully',
        'data' => [
            'prescription_id' => $prescription_id,
            'patient_id' => $patient_id,
            'doctor_id' => $doctor_id,
            'doctor_name' => $doctorFullName,
            'patient_name' => $patientFullName,
            'medication' => $medication,
            'duration_days' => $duration_days
        ]
    ]);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Save prescription error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Save prescription error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>