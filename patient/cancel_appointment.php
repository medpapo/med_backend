<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['appointment_id'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing appointment ID"
    ]);
    exit();
}

$appointment_id = intval($data['appointment_id']);

try {
    $pdo->beginTransaction();
    
    // ✅ FIXED: Changed doctors to doctor_details
    $stmt = $pdo->prepare("
        SELECT a.*, 
               p.user_id as patient_user_id, 
               d.user_id as doctor_user_id,
               u.full_name as patient_name,
               u2.full_name as doctor_name
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN doctor_details d ON a.doctor_id = d.id
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN users u2 ON d.user_id = u2.id
        WHERE a.id = ?
    ");
    $stmt->execute([$appointment_id]);
    $appointment = $stmt->fetch();
    
    if (!$appointment) {
        echo json_encode([
            "status" => "error",
            "message" => "Appointment not found"
        ]);
        exit();
    }
    
    $cancelableStatuses = ['pending', 'active', 'accepted'];
    $currentStatus = $appointment['status'] ?? 'pending';
    
    if (!in_array($currentStatus, $cancelableStatuses)) {
        echo json_encode([
            "status" => "error",
            "message" => "This appointment cannot be cancelled. Current status: " . $currentStatus
        ]);
        exit();
    }
    
    if ($currentStatus === 'cancelled') {
        echo json_encode([
            "status" => "error",
            "message" => "Appointment is already cancelled"
        ]);
        exit();
    }
    
    // Get payment info for refund
    $stmt = $pdo->prepare("
        SELECT id, amount, transaction_reference, payment_method 
        FROM payments 
        WHERE appointment_id = ? AND status = 'Completed'
    ");
    $stmt->execute([$appointment_id]);
    $payment = $stmt->fetch();
    
    $refundIssued = false;
    $refund_reference = null;
    $walletBefore = 0;
    $walletAfter = 0;
    $refundAmount = 0;
    $paymentMethod = null;
    
    if ($payment) {
        $refundAmount = floatval($payment['amount']);
        $paymentMethod = $payment['payment_method'] ?? 'wallet';
        
        $stmt = $pdo->prepare("SELECT balance FROM patient_wallets WHERE patient_id = ?");
        $stmt->execute([$appointment['patient_id']]);
        $walletData = $stmt->fetch();
        
        if ($walletData) {
            $walletBefore = floatval($walletData['balance']);
            $newBalance = $walletBefore + $refundAmount;
            
            $stmt = $pdo->prepare("UPDATE patient_wallets SET balance = ? WHERE patient_id = ?");
            $stmt->execute([$newBalance, $appointment['patient_id']]);
            $walletAfter = $newBalance;
            
            $refund_reference = 'REF-' . strtoupper(uniqid());
            $stmt = $pdo->prepare("
                INSERT INTO patient_transactions 
                (patient_id, transaction_type, amount, status, description, reference, appointment_id, payment_method) 
                VALUES (:patient_id, 'refund', :amount, 'completed', :description, :reference, :appointment_id, :payment_method)
            ");
            $stmt->execute([
                ':patient_id' => $appointment['patient_id'],
                ':amount' => $refundAmount,
                ':description' => 'Refund for cancelled consultation #' . $appointment_id,
                ':reference' => $refund_reference,
                ':appointment_id' => $appointment_id,
                ':payment_method' => $paymentMethod
            ]);
            
            $stmt = $pdo->prepare("UPDATE escrow_transactions SET status = 'refunded' WHERE appointment_id = ?");
            $stmt->execute([$appointment_id]);
            
            $refundIssued = true;
            
            if ($appointment['patient_user_id']) {
                $stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, is_read, created_at) 
                    VALUES (?, 'Refund Processed', ?, 0, NOW())
                ");
                $refundMessage = "Your payment of TZS " . number_format($refundAmount) . 
                                 " has been refunded to your wallet for the cancelled consultation with Dr. " . 
                                 $appointment['doctor_name'] . ". Reference: " . $refund_reference;
                $stmt->execute([$appointment['patient_user_id'], $refundMessage]);
            }
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO patient_wallets (patient_id, balance, total_deposited, total_spent) 
                VALUES (?, ?, 0, 0)
            ");
            $stmt->execute([$appointment['patient_id'], $refundAmount]);
            $walletAfter = $refundAmount;
            $refundIssued = true;
        }
    }
    
    // Delete related records
    $stmt = $pdo->prepare("DELETE FROM consultations WHERE appointment_id = ?");
    $stmt->execute([$appointment_id]);
    $consultationsDeleted = $stmt->rowCount();
    
    $stmt = $pdo->prepare("DELETE FROM payments WHERE appointment_id = ?");
    $stmt->execute([$appointment_id]);
    $paymentsDeleted = $stmt->rowCount();
    
    $stmt = $pdo->prepare("
        DELETE FROM patient_transactions 
        WHERE appointment_id = ? AND transaction_type = 'payment'
    ");
    $stmt->execute([$appointment_id]);
    $transactionsDeleted = $stmt->rowCount();
    
    $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
    $stmt->execute([$appointment_id]);
    $appointmentDeleted = $stmt->rowCount();
    
    // Notify doctor
    if ($appointment['doctor_user_id']) {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, is_read, created_at) 
            VALUES (?, 'Appointment Deleted', ?, 0, NOW())
        ");
        $message = "Patient " . $appointment['patient_name'] . " has deleted the consultation scheduled for " . 
                   date('F j, Y', strtotime($appointment['appointment_date'])) . " at " . 
                   date('g:i A', strtotime($appointment['scheduled_time']));
        if ($refundIssued) {
            $message .= " A refund of TZS " . number_format($refundAmount) . " has been processed to the patient.";
        }
        $stmt->execute([$appointment['doctor_user_id'], $message]);
    }
    
    // Notify patient
    if ($appointment['patient_user_id']) {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, is_read, created_at) 
            VALUES (?, 'Appointment Deleted', ?, 0, NOW())
        ");
        $message = "You have deleted your consultation with Dr. " . $appointment['doctor_name'] . 
                   " scheduled for " . date('F j, Y', strtotime($appointment['appointment_date'])) . 
                   " at " . date('g:i A', strtotime($appointment['scheduled_time']));
        if ($refundIssued) {
            $message .= ". A refund of TZS " . number_format($refundAmount) . " has been processed to your wallet. Reference: " . $refund_reference;
        }
        $stmt->execute([$appointment['patient_user_id'], $message]);
    }
    
    $pdo->commit();
    
    $response = [
        "status" => "success",
        "message" => "Appointment deleted successfully",
        "data" => [
            "appointment_id" => $appointment_id,
            "deleted" => [
                "appointments" => $appointmentDeleted,
                "consultations" => $consultationsDeleted,
                "payments" => $paymentsDeleted,
                "transactions" => $transactionsDeleted
            ]
        ]
    ];
    
    if ($refundIssued) {
        $response['data']['refund'] = [
            "amount" => $refundAmount,
            "reference" => $refund_reference,
            "wallet_before" => $walletBefore,
            "wallet_after" => $walletAfter,
            "status" => "Completed"
        ];
    }
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Delete appointment PDO error: " . $e->getMessage());
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Delete appointment error: " . $e->getMessage());
    echo json_encode([
        "status" => "error",
        "message" => "Server error: " . $e->getMessage()
    ]);
}
?>