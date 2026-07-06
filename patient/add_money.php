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

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

$patient_id = isset($input['patient_id']) ? intval($input['patient_id']) : null;
$amount = isset($input['amount']) ? floatval($input['amount']) : null;
$payment_method = isset($input['payment_method']) ? $input['payment_method'] : 'M-Pesa';
$phone_number = isset($input['phone_number']) ? $input['phone_number'] : null;

// Validate input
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
        'message' => 'Invalid amount. Amount must be greater than 0'
    ]);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Generate unique reference
    $reference = 'DEP-' . strtoupper(uniqid());
    $description = "Wallet deposit via " . $payment_method . ($phone_number ? " (Phone: $phone_number)" : "");
    
    // ✅ Insert transaction record with ? placeholders
    $insert = "INSERT INTO patient_transactions 
               (patient_id, transaction_type, amount, status, description, reference, payment_method) 
               VALUES (?, 'deposit', ?, 'pending', ?, ?, ?)";
    
    $stmt = $pdo->prepare($insert);
    $stmt->execute([$patient_id, $amount, $description, $reference, $payment_method]);
    
    $transaction_id = $pdo->lastInsertId();
    
    // ✅ Check if wallet exists
    $checkWallet = "SELECT id FROM patient_wallets WHERE patient_id = ?";
    $stmt = $pdo->prepare($checkWallet);
    $stmt->execute([$patient_id]);
    $walletExists = $stmt->fetch();
    
    if ($walletExists) {
        // ✅ Update existing wallet
        $update = "UPDATE patient_wallets 
                   SET balance = balance + ?,
                       total_deposited = total_deposited + ?
                   WHERE patient_id = ?";
        $stmt = $pdo->prepare($update);
        $stmt->execute([$amount, $amount, $patient_id]);
    } else {
        // ✅ Insert new wallet
        $insertWallet = "INSERT INTO patient_wallets (patient_id, balance, total_deposited) 
                         VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($insertWallet);
        $stmt->execute([$patient_id, $amount, $amount]);
    }
    
    // ✅ Update transaction status to completed
    $update_tx = "UPDATE patient_transactions SET status = 'completed' WHERE id = ?";
    $stmt = $pdo->prepare($update_tx);
    $stmt->execute([$transaction_id]);
    
    // ✅ Get new balance
    $query = "SELECT balance FROM patient_wallets WHERE patient_id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$patient_id]);
    $new_balance = $stmt->fetchColumn();
    
    $pdo->commit();
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Deposit successful',
        'new_balance' => floatval($new_balance),
        'transaction_id' => $transaction_id,
        'reference' => $reference,
        'amount' => $amount,
        'payment_method' => $payment_method
    ]);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Add money error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>