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

$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;

if ($doctor_id <= 0) {
    echo json_encode([
        "status" => "error", 
        "message" => "Invalid doctor ID"
    ]);
    exit();
}

try {
    // Save original user_id for wallet queries (doctor_wallets.doctor_id = users.id)
    $user_id_for_wallet = $doctor_id;

    // Convert user_id to doctor_details.id for appointment/escrow queries
    $detailStmt = $pdo->prepare("SELECT id FROM doctor_details WHERE user_id = ?");
    $detailStmt->execute([$doctor_id]);
    $doctorDetailId = $detailStmt->fetchColumn();

    if ($doctorDetailId) {
        $doctor_id = $doctorDetailId;
    }

    // ✅ Wallet query uses users.id
    $balanceQuery = "SELECT balance, total_earned, total_withdrawn, pending_balance 
                     FROM doctor_wallets 
                     WHERE doctor_id = ?";
    $stmt = $pdo->prepare($balanceQuery);
    $stmt->execute([$user_id_for_wallet]);
    $wallet = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $totalBalance = $wallet ? floatval($wallet['balance']) : 0;
    $totalEarned = $wallet ? floatval($wallet['total_earned']) : 0;
    $pendingBalance = $wallet ? floatval($wallet['pending_balance']) : 0;

    // Weekly earnings - uses doctor_details.id
    $weeklyQuery = "SELECT IFNULL(SUM(doctor_amount), 0) 
                    FROM escrow_transactions 
                    WHERE doctor_id = ? 
                    AND status = 'released' 
                    AND doctor_paid_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $stmt = $pdo->prepare($weeklyQuery);
    $stmt->execute([$doctor_id]);
    $weeklyEarnings = floatval($stmt->fetchColumn());

    // Total consultations - uses doctor_details.id
    $consultationsQuery = "SELECT COUNT(*) 
                           FROM appointments 
                           WHERE doctor_id = ? 
                           AND status = 'completed'";
    $stmt = $pdo->prepare($consultationsQuery);
    $stmt->execute([$doctor_id]);
    $totalConsultations = intval($stmt->fetchColumn());

    // Monthly consultations - uses doctor_details.id
    $monthlyConsultationsQuery = "SELECT COUNT(*) 
                                  FROM appointments 
                                  WHERE doctor_id = ? 
                                  AND status = 'completed' 
                                  AND appointment_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $stmt = $pdo->prepare($monthlyConsultationsQuery);
    $stmt->execute([$doctor_id]);
    $monthlyConsultations = intval($stmt->fetchColumn());

    // Pending consultations - uses doctor_details.id
    $pendingQuery = "SELECT COUNT(*) 
                     FROM appointments 
                     WHERE doctor_id = ? 
                     AND status = 'pending'";
    $stmt = $pdo->prepare($pendingQuery);
    $stmt->execute([$doctor_id]);
    $pendingConsultations = intval($stmt->fetchColumn());

    // Recent transactions - uses doctor_details.id
    $transactionsQuery = "SELECT 
                            et.id,
                            et.amount,
                            et.doctor_amount,
                            et.status,
                            et.payment_method,
                            et.transaction_reference,
                            et.patient_paid_at,
                            et.doctor_paid_at,
                            et.created_at,
                            u.full_name as patient_name,
                            a.consultation_type,
                            a.appointment_date
                          FROM escrow_transactions et
                          LEFT JOIN appointments a ON et.appointment_id = a.id
                          LEFT JOIN patients p ON et.patient_id = p.id
                          LEFT JOIN users u ON p.user_id = u.id
                          WHERE et.doctor_id = ?
                          ORDER BY et.created_at DESC 
                          LIMIT 20";
    $stmt = $pdo->prepare($transactionsQuery);
    $stmt->execute([$doctor_id]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $transactionLogs = [];
    foreach ($transactions as $row) {
        $status = $row['status'] ?? 'pending';
        $badgeBg = '#EEF2F6';
        $badgeText = '#6B7280';
        $statusLabel = ucfirst($status);

        if ($status === 'released') {
            $badgeBg = '#D1FAE5';
            $badgeText = '#065F46';
        } elseif ($status === 'held') {
            $badgeBg = '#FEF3C7';
            $badgeText = '#92400E';
        } elseif ($status === 'refunded') {
            $badgeBg = '#FEE2E2';
            $badgeText = '#991B1B';
        }

        $patientName = $row['patient_name'] ?? 'Unknown Patient';
        $consultationType = $row['consultation_type'] ?? 'Consultation';
        
        $transactionLogs[] = [
            "id" => "txn_" . $row['id'],
            "initials" => strtoupper(substr($patientName, 0, 2)),
            "name" => $patientName,
            "type" => $consultationType,
            "date" => $row['created_at'] ? date("M d, h:i A", strtotime($row['created_at'])) : 'N/A',
            "amount" => floatval($row['doctor_amount'] ?? $row['amount'] ?? 0),
            "status" => $status,
            "status_label" => $statusLabel,
            "badgeBg" => $badgeBg,
            "badgeText" => $badgeText,
            "reference" => $row['transaction_reference'] ?? 'N/A'
        ];
    }

    // Reviews - uses doctor_details.id
    $ratingQuery = "SELECT 
                        IFNULL(AVG(rating), 0) as avg_rating,
                        COUNT(*) as total_reviews
                    FROM reviews 
                    WHERE doctor_id = ?";
    $stmt = $pdo->prepare($ratingQuery);
    $stmt->execute([$doctor_id]);
    $ratingData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $avgRating = floatval($ratingData['avg_rating'] ?? 0);
    $totalReviews = intval($ratingData['total_reviews'] ?? 0);

    echo json_encode([
        "status" => "success",
        "financials" => [
            "total_balance" => "TZS " . number_format($totalBalance),
            "total_earned" => "TZS " . number_format($totalEarned),
            "pending_balance" => "TZS " . number_format($pendingBalance),
            "weekly_earnings" => "TZS " . number_format($weeklyEarnings),
            "total_consultations" => (string)$totalConsultations,
            "monthly_consultations" => (string)$monthlyConsultations,
            "pending_consultations" => (string)$pendingConsultations,
            "avg_rating" => number_format($avgRating, 1),
            "total_reviews" => (string)$totalReviews
        ],
        "transactions" => $transactionLogs
    ]);

} catch (PDOException $e) {
    error_log("Get doctor dashboard error: " . $e->getMessage());
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Get doctor dashboard error: " . $e->getMessage());
    echo json_encode([
        "status" => "error",
        "message" => "Server error: " . $e->getMessage()
    ]);
}
?>