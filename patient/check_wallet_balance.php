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
$amount = isset($_GET['amount']) ? floatval($_GET['amount']) : null;

if (!$patient_id) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Patient ID is required'
    ]);
    exit;
}

if (!$amount || $amount <= 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Amount is required'
    ]);
    exit;
}

try {
    // Get wallet balance
    $query = "SELECT balance FROM patient_wallets WHERE patient_id = :patient_id";
    $stmt = $pdo->prepare($query);
    $stmt->execute([':patient_id' => $patient_id]);
    $wallet = $stmt->fetch();
    
    $balance = $wallet ? floatval($wallet['balance']) : 0;
    $hasSufficientBalance = $balance >= $amount;
    
    echo json_encode([
        'status' => 'success',
        'balance' => $balance,
        'amount' => $amount,
        'has_sufficient_balance' => $hasSufficientBalance,
        'message' => $hasSufficientBalance ? 'Sufficient balance' : 'Insufficient balance'
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>