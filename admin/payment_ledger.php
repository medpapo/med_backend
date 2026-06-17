<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once '../config.php';

try {
    // 1. Compute aggregate corporate revenue earnings volume sum total
    $sumStmt = $pdo->query("SELECT SUM(total_fee) AS platform_volume FROM consultations WHERE status = 'completed'");
    $volume = $sumStmt->fetch(PDO::FETCH_ASSOC)['platform_volume'] ?? 0;

    // 2. Fetch specific continuous streaming platform payout transactions
    $txStmt = $pdo->query("SELECT txn_id AS id, payment_method AS method, payment_purpose AS service, amount, status 
                           FROM transactions 
                           ORDER BY created_at DESC LIMIT 30");
    $transactions = $txStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "data" => [
            "total_platform_volume" => (float)$volume,
            "transactions" => $transactions
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>