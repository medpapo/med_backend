<?php
require_once '../config.php';

$data = json_decode(file_get_contents('php://input'), true);

error_log("Ending consultation with data: " . json_encode($data));

$appointment_id = isset($data['appointment_id']) ? intval($data['appointment_id']) : 0;
$user_id = isset($data['user_id']) ? intval($data['user_id']) : 0;
$role = isset($data['role']) ? $data['role'] : '';
$diagnosis = isset($data['diagnosis']) ? $data['diagnosis'] : null;
$notes = isset($data['notes']) ? $data['notes'] : null;
$recommendations = isset($data['recommendations']) ? $data['recommendations'] : null;
$rating = isset($data['rating']) ? intval($data['rating']) : null;
$review = isset($data['review']) ? $data['review'] : null;

if ($appointment_id <= 0 || $user_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request parameters"
    ]);
    exit();
}

try {
    $pdo->beginTransaction();

    // ✅ Join through doctor_details to get doctor_user_id (users.id)
    $stmt = $pdo->prepare("
        SELECT 
            a.*, 
            du.id as doctor_user_id,
            du.full_name as doctor_name,
            p.user_id as patient_user_id
        FROM appointments a
        LEFT JOIN doctor_details dd ON a.doctor_id = dd.id
        LEFT JOIN users du ON dd.user_id = du.id
        LEFT JOIN patients p ON a.patient_id = p.id
        WHERE a.id = ?
    ");
    $stmt->execute([$appointment_id]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        echo json_encode(["status" => "error", "message" => "Appointment not found"]);
        exit();
    }

    $doctor_user_id = $appointment['doctor_user_id'];
    $patient_user_id = $appointment['patient_user_id'];
    $doctor_id = $appointment['doctor_id'];
    $patient_id = $appointment['patient_id'];

    // Update appointment status
    $stmt = $pdo->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?");
    $stmt->execute([$appointment_id]);

    // Get or create consultation
    $stmt = $pdo->prepare("SELECT id FROM consultations WHERE appointment_id = ?");
    $stmt->execute([$appointment_id]);
    $consultation = $stmt->fetch();

    if ($consultation) {
        $consultation_id = $consultation['id'];
        $stmt = $pdo->prepare("
            UPDATE consultations 
            SET 
                status = 'completed',
                notes = ?,
                diagnosis = ?,
                recommendations = ?,
                follow_up_info = CONCAT('Ended by ', ?, ' on ', NOW())
            WHERE id = ?
        ");
        $stmt->execute([$notes, $diagnosis, $recommendations, $role, $consultation_id]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO consultations (
                appointment_id, doctor_id, patient_id, 
                status, notes, diagnosis, recommendations, created_at
            ) VALUES (?, ?, ?, 'completed', ?, ?, ?, NOW())
        ");
        $stmt->execute([$appointment_id, $doctor_id, $patient_id, $notes, $diagnosis, $recommendations]);
        $consultation_id = $pdo->lastInsertId();
    }

    // Save rating and review (if patient)
    if ($role === 'patient' && $rating !== null) {
        $stmt = $pdo->prepare("
            SELECT id FROM reviews 
            WHERE appointment_id = ? AND patient_id = ? AND doctor_id = ?
        ");
        $stmt->execute([$appointment_id, $patient_id, $doctor_id]);
        $existingReview = $stmt->fetch();

        if ($existingReview) {
            $stmt = $pdo->prepare("
                UPDATE reviews SET rating = ?, review_text = ?, created_at = NOW() WHERE id = ?
            ");
            $stmt->execute([$rating, $review, $existingReview['id']]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO reviews (appointment_id, patient_id, doctor_id, rating, review_text, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$appointment_id, $patient_id, $doctor_id, $rating, $review]);
        }
    }

    // ✅ RELEASE ESCROW - 50/50 SPLIT
    $stmt = $pdo->prepare("
        SELECT * FROM escrow_transactions 
        WHERE appointment_id = ? AND status = 'held'
    ");
    $stmt->execute([$appointment_id]);
    $escrow = $stmt->fetch();

    if ($escrow) {
        $stmt = $pdo->prepare("
            UPDATE escrow_transactions 
            SET status = 'released', doctor_paid_at = NOW(), platform_fee_collected_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$escrow['id']]);

        // ✅ Doctor gets 50% - doctor_wallets.doctor_id = users.id
        $stmt = $pdo->prepare("
            UPDATE doctor_wallets 
            SET 
                balance = balance + ?,
                pending_balance = GREATEST(pending_balance - ?, 0),
                total_earned = total_earned + ?,
                updated_at = NOW()
            WHERE doctor_id = ?
        ");
        $stmt->execute([
            $escrow['doctor_amount'],
            $escrow['doctor_amount'],
            $escrow['doctor_amount'],
            $doctor_user_id
        ]);

        // Platform gets 50%
        $checkPlatform = $pdo->query("SELECT id FROM platform_wallet WHERE id = 1");
        if ($checkPlatform->rowCount() == 0) {
            $pdo->prepare("INSERT INTO platform_wallet (id, balance, total_revenue, total_withdrawn, updated_at) VALUES (1, 0, 0, 0, NOW())")->execute();
        }
        
        $platformFee = floatval($escrow['platform_fee']);
        $stmt = $pdo->prepare("
            UPDATE platform_wallet 
            SET balance = balance + ?, total_revenue = total_revenue + ?, updated_at = NOW()
            WHERE id = 1
        ");
        $stmt->execute([$platformFee, $platformFee]);

        // Notify doctor
        if ($doctor_user_id) {
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, is_read, created_at) 
                VALUES (?, 'Payment Released from Escrow', ?, 0, NOW())
            ");
            $stmt->execute([
                $doctor_user_id,
                "TZS " . number_format($escrow['doctor_amount'], 0) . " (50% of consultation fee) has been released to your wallet."
            ]);
        }

        // Notify patient
        if ($patient_user_id) {
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, is_read, created_at) 
                VALUES (?, 'Payment Released to Doctor', ?, 0, NOW())
            ");
            $stmt->execute([
                $patient_user_id,
                "Your payment of TZS " . number_format($escrow['amount'], 0) . " has been processed."
            ]);
        }
    }

    // End consultation notifications
    if ($role === 'doctor' && $patient_user_id) {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, is_read, created_at) 
            VALUES (?, 'Consultation Completed', ?, 0, NOW())
        ");
        $stmt->execute([
            $patient_user_id,
            "Your consultation has been completed. Diagnosis: " . ($diagnosis ?: 'Not provided')
        ]);
    }

    if ($role === 'patient' && $doctor_user_id) {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, is_read, created_at) 
            VALUES (?, 'Consultation Completed', ?, 0, NOW())
        ");
        $stmt->execute([
            $doctor_user_id,
            "The patient has ended the consultation."
        ]);

        if ($rating !== null) {
            $stmt->execute([
                $doctor_user_id,
                'New Review',
                "Patient rated you " . $rating . " stars: " . ($review ?: 'No comment')
            ]);
        }
    }

    $pdo->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Consultation ended successfully. 50/50 split completed.",
        "data" => [
            "appointment_id" => $appointment_id,
            "consultation_id" => $consultation_id,
            "ended_by" => $role,
            "ended_at" => date('Y-m-d H:i:s'),
            "payment_released" => $escrow ? true : false,
            "doctor_amount" => $escrow ? $escrow['doctor_amount'] : 0,
            "platform_fee" => $escrow ? $escrow['platform_fee'] : 0
        ]
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("End consultation error: " . $e->getMessage());
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("End consultation error: " . $e->getMessage());
    echo json_encode([
        "status" => "error",
        "message" => "Server error: " . $e->getMessage()
    ]);
}
?>