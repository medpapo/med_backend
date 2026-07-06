<?php
// doctor/get_wallet_balance.php
require_once '../config.php';

$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;

if ($doctor_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Doctor ID required"
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            balance,
            pending_balance,
            total_earned,
            total_withdrawn
        FROM doctor_wallets
        WHERE doctor_id = ?
    ");
    $stmt->execute([$doctor_id]);
    $wallet = $stmt->fetch();

    if (!$wallet) {
        // Create wallet if it doesn't exist
        $stmt = $pdo->prepare("
            INSERT INTO doctor_wallets (doctor_id, balance, pending_balance, total_earned, total_withdrawn) 
            VALUES (?, 0, 0, 0, 0)
        ");
        $stmt->execute([$doctor_id]);
        $wallet = [
            'balance' => 0,
            'pending_balance' => 0,
            'total_earned' => 0,
            'total_withdrawn' => 0
        ];
    }

    echo json_encode([
        "status" => "success",
        "data" => $wallet
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>