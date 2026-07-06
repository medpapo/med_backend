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

try {
    // ✅ 1. Calculate total aggregate volume from multiple sources
    // Total from payments table
    $volumeQuery = "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Completed'";
    $totalPayments = floatval($pdo->query($volumeQuery)->fetchColumn());
    
    // Total from escrow transactions (platform fees)
    $escrowQuery = "SELECT COALESCE(SUM(platform_fee), 0) FROM escrow_transactions WHERE status = 'released'";
    $totalEscrowFees = floatval($pdo->query($escrowQuery)->fetchColumn());
    
    // Total from escrow transactions (doctor amounts)
    $doctorQuery = "SELECT COALESCE(SUM(doctor_amount), 0) FROM escrow_transactions WHERE status = 'released'";
    $totalDoctorAmounts = floatval($pdo->query($doctorQuery)->fetchColumn());
    
    // Combined total volume
    $totalVolume = $totalPayments + $totalEscrowFees;

    // ✅ 2. Query transactions with appointment details
    $query = "
        SELECT 
            p.id,
            p.appointment_id,
            p.amount,
            p.payment_method,
            p.transaction_reference,
            p.status,
            p.paid_at,
            a.consultation_type,
            a.appointment_date,
            a.scheduled_time,
            a.patient_name,
            a.patient_id,
            a.doctor_id,
            u.full_name as doctor_name,
            u2.full_name as patient_full_name,
            e.status as escrow_status,
            e.platform_fee,
            e.doctor_amount
        FROM payments p
        LEFT JOIN appointments a ON p.appointment_id = a.id
        LEFT JOIN doctor_details d ON a.doctor_id = d.id
        LEFT JOIN users u ON d.user_id = u.id
        LEFT JOIN patients pt ON a.patient_id = pt.id
        LEFT JOIN users u2 ON pt.user_id = u2.id
        LEFT JOIN escrow_transactions e ON p.appointment_id = e.appointment_id AND e.status = 'released'
        ORDER BY p.id DESC 
        LIMIT 50
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ✅ 3. Map database rows to frontend expected format
    $normalizedTransactions = [];
    foreach ($transactions as $row) {
        // Determine service type
        $serviceType = $row['consultation_type'] ?? 'Consultation';
        if ($row['consultation_type']) {
            $serviceType = $row['consultation_type'] . ' Consultation';
        }
        
        // Get doctor name
        $doctorName = $row['doctor_name'] ?? 'Unknown Doctor';
        
        // Get patient name
        $patientName = $row['patient_full_name'] ?? $row['patient_name'] ?? 'Unknown Patient';
        
        // Format amount
        $amount = floatval($row['amount'] ?? 0);
        
        // Determine status color
        $statusColor = '#10B981'; // green for completed
        if ($row['status'] === 'Pending') {
            $statusColor = '#F59E0B'; // yellow for pending
        } elseif ($row['status'] === 'Failed') {
            $statusColor = '#EF4444'; // red for failed
        } elseif ($row['status'] === 'Refunded') {
            $statusColor = '#6B7280'; // gray for refunded
        }

        $normalizedTransactions[] = [
            "id" => $row['id'],
            "transaction_reference" => !empty($row['transaction_reference']) ? $row['transaction_reference'] : "REF-" . $row['id'],
            "payment_method" => $row['payment_method'] ?? 'wallet',
            "service_type" => $serviceType,
            "amount" => $amount,
            "amount_formatted" => "TZS " . number_format($amount),
            "payment_status" => $row['status'] ?? 'Pending',
            "status_color" => $statusColor,
            "created_at" => $row['paid_at'] ?? $row['created_at'] ?? date('Y-m-d H:i:s'),
            "appointment_id" => $row['appointment_id'],
            "doctor_name" => $doctorName,
            "patient_name" => $patientName,
            "consultation_type" => $row['consultation_type'],
            "appointment_date" => $row['appointment_date'],
            "scheduled_time" => $row['scheduled_time'],
            "escrow_status" => $row['escrow_status'] ?? 'N/A',
            "platform_fee" => floatval($row['platform_fee'] ?? 0),
            "doctor_amount" => floatval($row['doctor_amount'] ?? 0)
        ];
    }

    // ✅ 4. Additional statistics
    $statsQuery = "
        SELECT 
            COUNT(*) as total_transactions,
            COUNT(CASE WHEN status = 'Completed' THEN 1 END) as completed,
            COUNT(CASE WHEN status = 'Pending' THEN 1 END) as pending,
            COUNT(CASE WHEN status = 'Failed' THEN 1 END) as failed,
            COUNT(CASE WHEN status = 'Refunded' THEN 1 END) as refunded
        FROM payments
    ";
    $stats = $pdo->query($statsQuery)->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "total_volume" => $totalVolume,
        "total_volume_formatted" => "TZS " . number_format($totalVolume),
        "total_payments" => $totalPayments,
        "total_escrow_fees" => $totalEscrowFees,
        "total_doctor_amounts" => $totalDoctorAmounts,
        "stats" => [
            "total" => intval($stats['total_transactions'] ?? 0),
            "completed" => intval($stats['completed'] ?? 0),
            "pending" => intval($stats['pending'] ?? 0),
            "failed" => intval($stats['failed'] ?? 0),
            "refunded" => intval($stats['refunded'] ?? 0)
        ],
        "transactions" => $normalizedTransactions,
        "count" => count($normalizedTransactions)
    ]);

} catch (PDOException $e) {
    error_log("Transactions error: " . $e->getMessage());
    echo json_encode([
        "status" => "error", 
        "message" => "Database error: " . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Transactions error: " . $e->getMessage());
    echo json_encode([
        "status" => "error", 
        "message" => "Server error: " . $e->getMessage()
    ]);
}
?>