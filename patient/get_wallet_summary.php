<?php
// Explicit operational response headers for mobile frontend application connectivity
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
    // Get wallet summary
    $query = "SELECT 
                balance,
                total_deposited,
                total_spent,
                updated_at
              FROM patient_wallets 
              WHERE patient_id = :patient_id";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([':patient_id' => $patient_id]);
    $wallet = $stmt->fetch();
    
    if (!$wallet) {
        // Create wallet
        $insert = "INSERT INTO patient_wallets (patient_id, balance, total_deposited, total_spent) 
                   VALUES (:patient_id, 0, 0, 0)";
        $stmt = $pdo->prepare($insert);
        $stmt->execute([':patient_id' => $patient_id]);
        $balance = 0;
        $total_deposited = 0;
        $total_spent = 0;
    } else {
        $balance = floatval($wallet['balance']);
        $total_deposited = floatval($wallet['total_deposited']);
        $total_spent = floatval($wallet['total_spent']);
    }
    
    // Get transaction counts
    $query = "SELECT 
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
                COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_count
              FROM patient_transactions 
              WHERE patient_id = :patient_id";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([':patient_id' => $patient_id]);
    $counts = $stmt->fetch();
    
    echo json_encode([
        'status' => 'success',
        'wallet' => [
            'balance' => $balance,
            'total_deposited' => $total_deposited,
            'total_spent' => $total_spent,
            'updated_at' => $wallet['updated_at'] ?? null
        ],
        'transactions_summary' => [
            'completed' => intval($counts['completed_count'] ?? 0),
            'pending' => intval($counts['pending_count'] ?? 0),
            'failed' => intval($counts['failed_count'] ?? 0)
        ]
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>