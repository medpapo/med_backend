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

$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : null;
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;

try {
    // If user_id provided, get patient_id
    if ($user_id && !$patient_id) {
        $stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $patient = $stmt->fetch();
        $patient_id = $patient ? $patient['id'] : null;
    }

    if (!$patient_id) {
        echo json_encode([
            "status" => "error",
            "message" => "Patient ID or User ID required"
        ]);
        exit();
    }

    // ✅ FIXED: Fetch verified doctors from doctor_details with JOIN to users
    $stmtDoctors = $pdo->prepare("
        SELECT dd.id, u.full_name as name, dd.specialty, dd.consultation_fee as fee,
               dd.hospital_affiliation as hospital, dd.experience_years as experience,
               u.profile_photo_url as image,
               (SELECT COALESCE(AVG(rating), 0) FROM reviews r WHERE r.doctor_id = dd.id) as rating,
               (SELECT COUNT(*) FROM reviews r WHERE r.doctor_id = dd.id) as review_count
        FROM doctor_details dd
        JOIN users u ON dd.user_id = u.id
        WHERE dd.is_verified = 1 AND u.is_active = 1
        ORDER BY dd.consultation_fee ASC
        LIMIT 10
    ");
    $stmtDoctors->execute();
    $doctors = $stmtDoctors->fetchAll(PDO::FETCH_ASSOC);

    // Fetch consultations for this patient
    $stmtConsults = $pdo->prepare("
        SELECT c.id, a.patient_name as doctor_name, c.status, c.created_at,
               a.consultation_type, a.appointment_date, a.scheduled_time
        FROM consultations c
        JOIN appointments a ON c.appointment_id = a.id
        WHERE c.patient_id = ?
        ORDER BY c.created_at DESC
        LIMIT 10
    ");
    $stmtConsults->execute([$patient_id]);
    $consultations = $stmtConsults->fetchAll(PDO::FETCH_ASSOC);

    // Get patient wallet balance
    $stmt = $pdo->prepare("SELECT balance FROM patient_wallets WHERE patient_id = ?");
    $stmt->execute([$patient_id]);
    $wallet = $stmt->fetch();
    $balance = $wallet ? floatval($wallet['balance']) : 0;

    echo json_encode([
        "status" => "success",
        "doctors" => $doctors,
        "consultations" => $consultations,
        "wallet_balance" => $balance,
        "patient_id" => $patient_id
    ]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>