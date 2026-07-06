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

error_log("========== PAYMENT REQUEST ==========");
error_log("Payment request: " . json_encode($input));

$patient_id = isset($input['patient_id']) ? intval($input['patient_id']) : null;
$appointment_id = isset($input['appointment_id']) ? intval($input['appointment_id']) : null;
$amount = isset($input['amount']) ? floatval($input['amount']) : null;
$payment_method = isset($input['payment_method']) ? $input['payment_method'] : 'wallet';
$phone_number = isset($input['phone_number']) ? $input['phone_number'] : null;

if (!$patient_id) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Patient ID is required'
    ]);
    exit;
}

if (!$appointment_id) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Appointment ID is required for payment'
    ]);
    exit;
}

if (!$amount || $amount <= 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid amount'
    ]);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // ✅ Get appointment details
    $stmt = $pdo->prepare("
        SELECT a.*, d.user_id as doctor_user_id 
        FROM appointments a
        LEFT JOIN doctor_details d ON a.doctor_id = d.id
        WHERE a.id = ?
    ");
    $stmt->execute([$appointment_id]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$appointment) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Appointment not found'
        ]);
        exit;
    }
    
    if ($appointment['patient_id'] != $patient_id) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Appointment does not belong to this patient'
        ]);
        exit;
    }
    
    if ($appointment['payment_status'] === 'Paid') {
        echo json_encode([
            'status' => 'error',
            'message' => 'This appointment has already been paid'
        ]);
        exit;
    }
    
    $doctor_id = $appointment['doctor_id'];
    
    if (!$doctor_id) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Doctor not assigned to this appointment'
        ]);
        exit;
    }
    
    // ✅ Check wallet balance
    $stmt = $pdo->prepare("SELECT balance FROM patient_wallets WHERE patient_id = ?");
    $stmt->execute([$patient_id]);
    $wallet = $stmt->fetch();
    
    if (!$wallet) {
        $stmt = $pdo->prepare("INSERT INTO patient_wallets (patient_id, balance, total_deposited, total_spent) VALUES (?, 0, 0, 0)");
        $stmt->execute([$patient_id]);
        $balance = 0;
    } else {
        $balance = floatval($wallet['balance']);
    }
    
    if ($payment_method === 'wallet' && $balance < $amount) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Insufficient balance',
            'balance' => $balance,
            'required' => $amount
        ]);
        exit;
    }
    
    $reference = 'PAY-' . strtoupper(uniqid());
    
    // ✅ Deduct from wallet
    if ($payment_method === 'wallet') {
        $stmt = $pdo->prepare("UPDATE patient_wallets SET balance = balance - ?, total_spent = total_spent + ? WHERE patient_id = ?");
        $stmt->execute([$amount, $amount, $patient_id]);
        error_log("✅ Wallet deducted: $amount");
    }
    
    // ✅ Insert payment record
    $stmt = $pdo->prepare("
        INSERT INTO payments (appointment_id, amount, payment_method, transaction_reference, status, paid_at) 
        VALUES (?, ?, ?, ?, 'Completed', NOW())
    ");
    $stmt->execute([$appointment_id, $amount, $payment_method, $reference]);
    $payment_id = $pdo->lastInsertId();
    error_log("✅ Payment recorded: $payment_id");
    
    // ✅ Record patient transaction
    $stmt = $pdo->prepare("
        INSERT INTO patient_transactions (patient_id, transaction_type, amount, status, description, reference, appointment_id, payment_method) 
        VALUES (?, 'payment', ?, 'completed', ?, ?, ?, ?)
    ");
    $stmt->execute([$patient_id, $amount, "Consultation payment for appointment #$appointment_id", $reference, $appointment_id, $payment_method]);
    error_log("✅ Transaction recorded: $reference");
    
    // ✅ ============================================
    // ✅ ESCROW CREATION - 50/50 SPLIT
    // ✅ ============================================
    
    // ✅ 50% to doctor, 50% to platform
    $doctorAmount = $amount / 2;
    $platformFee = $amount / 2;
    
    error_log("✅ 50/50 Split: Total=$amount, Doctor=$doctorAmount, Platform=$platformFee");
    
    // ✅ Insert into escrow_transactions
    $stmt = $pdo->prepare("
        INSERT INTO escrow_transactions (
            appointment_id, patient_id, doctor_id, amount, platform_fee, doctor_amount,
            status, payment_method, transaction_reference, patient_paid_at, created_at
        ) VALUES (
            :appointment_id, :patient_id, :doctor_id, :amount, :platform_fee, :doctor_amount,
            'held', :payment_method, :reference, NOW(), NOW()
        )
    ");
    
    $stmt->execute([
        ':appointment_id' => $appointment_id,
        ':patient_id' => $patient_id,
        ':doctor_id' => $doctor_id,
        ':amount' => $amount,
        ':platform_fee' => $platformFee,
        ':doctor_amount' => $doctorAmount,
        ':payment_method' => $payment_method,
        ':reference' => $reference
    ]);
    
    $escrow_id = $pdo->lastInsertId();
    error_log("✅✅✅ ESCROW CREATED: ID $escrow_id (50/50 split)");
    
    // ✅ Update appointment payment status ONLY - keep status as 'pending'
    $stmt = $pdo->prepare("UPDATE appointments SET payment_status = 'Paid' WHERE id = ?");
    $stmt->execute([$appointment_id]);
    error_log("✅ Appointment payment_status updated to Paid (status remains pending)");
    
    // ✅ Update doctor's pending balance (50% of amount)
    $stmt = $pdo->prepare("UPDATE doctor_wallets SET pending_balance = pending_balance + ? WHERE doctor_id = ?");
    $stmt->execute([$doctorAmount, $doctor_id]);
    error_log("✅ Doctor pending balance updated: +$doctorAmount");
    
    // ✅ Notifications
    $getPatientUser = "SELECT user_id FROM patients WHERE id = ?";
    $stmt = $pdo->prepare($getPatientUser);
    $stmt->execute([$patient_id]);
    $patientUser = $stmt->fetch();
    
    if ($patientUser) {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, is_read, created_at) 
            VALUES (?, 'Payment Confirmed', ?, 0, NOW())
        ");
        $message = "Your payment of TZS " . number_format($amount) . " has been confirmed. 50% is held in escrow for the doctor.";
        $stmt->execute([$patientUser['user_id'], $message]);
    }
    
    $getDoctorUser = "SELECT user_id FROM doctor_details WHERE id = ?";
    $stmt = $pdo->prepare($getDoctorUser);
    $stmt->execute([$doctor_id]);
    $doctorUser = $stmt->fetch();
    
    if ($doctorUser) {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, is_read, created_at) 
            VALUES (?, 'Payment Received - Awaiting Acceptance', ?, 0, NOW())
        ");
        $message = "Payment of TZS " . number_format($amount) . " has been received. Your share (50%) is held in escrow. Please accept the appointment to start the consultation.";
        $stmt->execute([$doctorUser['user_id'], $message]);
    }
    
    // ✅ Get updated balance
    $stmt = $pdo->prepare("SELECT balance FROM patient_wallets WHERE patient_id = ?");
    $stmt->execute([$patient_id]);
    $new_balance = $stmt->fetchColumn();
    
    $pdo->commit();
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Payment successful. Funds split 50/50 between doctor and platform.',
        'reference' => $reference,
        'payment_id' => $payment_id,
        'amount' => $amount,
        'doctor_amount' => $doctorAmount,
        'platform_fee' => $platformFee,
        'new_balance' => floatval($new_balance),
        'appointment_id' => $appointment_id,
        'appointment_status' => 'pending',
        'payment_status' => 'Paid',
        'escrow' => [
            'escrow_id' => $escrow_id,
            'doctor_amount' => $doctorAmount,
            'platform_fee' => $platformFee,
            'status' => 'held'
        ]
    ]);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("❌ Payment error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Payment failed: ' . $e->getMessage()
    ]);
}
?>