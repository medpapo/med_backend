<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: OPTIONS, GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config.php';

$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : null;

if (!$patient_id) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Patient ID is required'
    ]);
    exit;
}

try {
    // ✅ Check if patient exists
    $checkPatient = "SELECT id FROM patients WHERE id = :patient_id";
    $stmt = $pdo->prepare($checkPatient);
    $stmt->execute([':patient_id' => $patient_id]);
    $patientExists = $stmt->fetch();
    
    if (!$patientExists) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Patient not found with ID: ' . $patient_id
        ]);
        exit;
    }
    
    // ✅ Get wallet balance
    $query = "SELECT balance, total_deposited, total_spent, updated_at 
              FROM patient_wallets 
              WHERE patient_id = :patient_id";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([':patient_id' => $patient_id]);
    $wallet = $stmt->fetch();
    
    if (!$wallet) {
        // Create wallet if it doesn't exist
        $insert = "INSERT INTO patient_wallets (patient_id, balance, total_deposited, total_spent) 
                   VALUES (:patient_id, 0, 0, 0)";
        $stmt = $pdo->prepare($insert);
        $stmt->execute([':patient_id' => $patient_id]);
        $balance = 0;
        $total_deposited = 0;
        $total_spent = 0;
        $updated_at = date('Y-m-d H:i:s');
    } else {
        $balance = floatval($wallet['balance']);
        $total_deposited = floatval($wallet['total_deposited']);
        $total_spent = floatval($wallet['total_spent']);
        $updated_at = $wallet['updated_at'];
    }
    
    echo json_encode([
        'status' => 'success',
        'balance' => $balance,
        'patient_id' => $patient_id,
        'wallet_data' => [
            'balance' => $balance,
            'total_deposited' => $total_deposited,
            'total_spent' => $total_spent,
            'updated_at' => $updated_at
        ]
    ]);
    
} catch (PDOException $e) {
    error_log('Database error in get_balance.php: ' . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>