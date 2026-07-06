<?php
// consultation/release_payment.php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

$appointment_id = isset($data['appointment_id']) ? intval($data['appointment_id']) : 0;
$doctor_id = isset($data['doctor_id']) ? intval($data['doctor_id']) : 0;

if ($appointment_id <= 0 || $doctor_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request parameters"
    ]);
    exit();
}

try {
    $pdo->beginTransaction();

    // Get escrow transaction
    $stmt = $pdo->prepare("
        SELECT * FROM escrow_transactions 
        WHERE appointment_id = ? AND doctor_id = ? AND status = 'held'
    ");
    $stmt->execute([$appointment_id, $doctor_id]);
    $escrow = $stmt->fetch();

    if (!$escrow) {
        echo json_encode([
            "status" => "error",
            "message" => "No escrow transaction found or already released"
        ]);
        exit();
    }

    // Update escrow status to released
    $stmt = $pdo->prepare("
        UPDATE escrow_transactions 
        SET 
            status = 'released',
            doctor_paid_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$escrow['id']]);

    // Update doctor wallet
    $stmt = $pdo->prepare("
        UPDATE doctor_wallets 
        SET 
            balance = balance + ?,
            pending_balance = pending_balance - ?,
            total_earned = total_earned + ?,
            updated_at = NOW()
        WHERE doctor_id = ?
    ");
    $stmt->execute([
        $escrow['doctor_amount'],
        $escrow['doctor_amount'],
        $escrow['doctor_amount'],
        $doctor_id
    ]);

    // Collect platform fee
    $stmt = $pdo->prepare("
        UPDATE platform_wallet 
        SET 
            balance = balance - ?,
            updated_at = NOW()
        WHERE id = 1
    ");
    $stmt->execute([$escrow['amount']]);

    // Record platform fee collection
    $stmt = $pdo->prepare("
        UPDATE escrow_transactions 
        SET platform_fee_collected_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$escrow['id']]);

    // Create notification for doctor
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, is_read, created_at) 
        VALUES (?, ?, ?, 0, NOW())
    ");
    $stmt->execute([
        $doctor_id,
        'Payment Released',
        "TZS " . number_format($escrow['doctor_amount'], 0) . " has been released to your wallet for the completed consultation."
    ]);

    $pdo->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Payment released to doctor",
        "data" => [
            "doctor_amount" => $escrow['doctor_amount'],
            "platform_fee" => $escrow['platform_fee'],
            "released_at" => date('Y-m-d H:i:s')
        ]
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>