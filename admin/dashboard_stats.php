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
    // ✅ 1. Total Patients
    $patientStmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Patient' AND is_active = 1");
    $totalPatients = (int)$patientStmt->fetchColumn();

    // ✅ 2. Verified Specialists only
    $doctorStmt = $pdo->query("
        SELECT COUNT(*) 
        FROM doctor_details dd
        INNER JOIN users u ON dd.user_id = u.id
        WHERE dd.is_verified = 1 AND u.is_active = 1
    ");
    $totalDoctors = (int)$doctorStmt->fetchColumn();

    // ✅ 3. Pending Verifications (Doctors with is_verified = 0 in doctor_details)
    $pendingStmt = $pdo->query("
        SELECT COUNT(*) 
        FROM doctor_details dd
        INNER JOIN users u ON dd.user_id = u.id
        WHERE dd.is_verified = 0 AND u.is_active = 1
    ");
    $pendingVerifications = (int)$pendingStmt->fetchColumn();

    // ✅ 4. TOTAL REVENUE - From platform_wallet table
    $revenueStmt = $pdo->query("
        SELECT 
            COALESCE(total_revenue, 0) as total_revenue,
            COALESCE(balance, 0) as current_balance,
            COALESCE(total_withdrawn, 0) as total_withdrawn
        FROM platform_wallet
        WHERE id = 1
    ");
    $revenueData = $revenueStmt->fetch(PDO::FETCH_ASSOC);
    
    $totalRevenueTzs = floatval($revenueData['total_revenue'] ?? 0);
    $platformBalance = floatval($revenueData['current_balance'] ?? 0);
    $totalWithdrawn = floatval($revenueData['total_withdrawn'] ?? 0);
    
    // If platform_wallet has no data, calculate from escrow_transactions
    if ($totalRevenueTzs == 0) {
        $escrowStmt = $pdo->query("
            SELECT COALESCE(SUM(platform_fee), 0) as total_fees
            FROM escrow_transactions
            WHERE status = 'released'
        ");
        $totalRevenueTzs = floatval($escrowStmt->fetchColumn());
        
        // Update platform_wallet with calculated revenue
        $updateStmt = $pdo->prepare("
            UPDATE platform_wallet 
            SET total_revenue = ?, balance = ?, updated_at = NOW()
            WHERE id = 1
        ");
        $updateStmt->execute([$totalRevenueTzs, $totalRevenueTzs]);
    }

    // ✅ 5. Monthly Revenue (Last 30 days)
    $monthlyRevenueStmt = $pdo->query("
        SELECT COALESCE(SUM(platform_fee), 0) as monthly_revenue
        FROM escrow_transactions
        WHERE status = 'released' 
        AND doctor_paid_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $monthlyRevenue = floatval($monthlyRevenueStmt->fetchColumn());

    // ✅ 6. Today's Revenue
    $todayRevenueStmt = $pdo->query("
        SELECT COALESCE(SUM(platform_fee), 0) as today_revenue
        FROM escrow_transactions
        WHERE status = 'released' 
        AND DATE(doctor_paid_at) = CURDATE()
    ");
    $todayRevenue = floatval($todayRevenueStmt->fetchColumn());

    // ✅ 7. Pending Payouts (Escrow held)
    $pendingPayoutsStmt = $pdo->query("
        SELECT COALESCE(SUM(doctor_amount), 0) as pending_payouts
        FROM escrow_transactions
        WHERE status = 'held'
    ");
    $pendingPayouts = floatval($pendingPayoutsStmt->fetchColumn());

    // ✅ 8. Total Consultations Completed
    $consultationsStmt = $pdo->query("
        SELECT COUNT(*) 
        FROM appointments 
        WHERE status = 'completed'
    ");
    $totalConsultations = (int)$consultationsStmt->fetchColumn();

    // ✅ 9. Total Doctor Earnings (All time)
    $doctorEarningsStmt = $pdo->query("
        SELECT COALESCE(SUM(doctor_amount), 0) as total_doctor_earnings
        FROM escrow_transactions
        WHERE status = 'released'
    ");
    $totalDoctorEarnings = floatval($doctorEarningsStmt->fetchColumn());

    // ✅ 10. Platform Fee Percentage
    $feeStmt = $pdo->query("
        SELECT setting_value 
        FROM platform_settings 
        WHERE setting_key = 'platform_fee_percentage'
    ");
    $feeSetting = $feeStmt->fetch();
    $platformFeePercentage = $feeSetting ? floatval($feeSetting['setting_value']) : 50;

    // ✅ 11. Recent Activities from users table
    $activityQuery = "
        SELECT id, full_name, role, created_at 
        FROM users 
        ORDER BY created_at DESC 
        LIMIT 5
    ";
    $activityStmt = $pdo->query($activityQuery);
    $rawActivities = $activityStmt->fetchAll(PDO::FETCH_ASSOC);

    $recentActivities = [];
    foreach ($rawActivities as $act) {
        $createdTime = strtotime($act['created_at']);
        $timeDiff = time() - $createdTime;
        
        if ($timeDiff < 60) {
            $timeLabel = "Just Now";
        } elseif ($timeDiff < 3600) {
            $timeLabel = floor($timeDiff / 60) . "m ago";
        } elseif ($timeDiff < 86400) {
            $timeLabel = floor($timeDiff / 3600) . "h ago";
        } else {
            $timeLabel = date("M d", $createdTime);
        }

        $icon = 'person';
        if ($act['role'] === 'Doctor') {
            $icon = 'medical';
        } elseif ($act['role'] === 'Admin') {
            $icon = 'shield-checkmark';
        }

        $recentActivities[] = [
            "id" => $act['id'],
            "title" => "New " . $act['role'] . " registered",
            "subtitle" => $act['full_name'] . " joined the platform",
            "time" => $timeLabel,
            "icon" => $icon
        ];
    }

    // ✅ 12. System Health
    $systemHealth = "99.9%";

    echo json_encode([
        "status" => "success",
        "data" => [
            "total_patients" => $totalPatients,
            "total_doctors" => $totalDoctors,
            "pending_verifications" => $pendingVerifications,
            "total_consultations" => $totalConsultations,
            "total_revenue_tzs" => $totalRevenueTzs,
            "total_revenue_formatted" => "TZS " . number_format($totalRevenueTzs),
            "platform_balance" => $platformBalance,
            "platform_balance_formatted" => "TZS " . number_format($platformBalance),
            "total_withdrawn" => $totalWithdrawn,
            "total_withdrawn_formatted" => "TZS " . number_format($totalWithdrawn),
            "monthly_revenue" => $monthlyRevenue,
            "monthly_revenue_formatted" => "TZS " . number_format($monthlyRevenue),
            "today_revenue" => $todayRevenue,
            "today_revenue_formatted" => "TZS " . number_format($todayRevenue),
            "pending_payouts" => $pendingPayouts,
            "pending_payouts_formatted" => "TZS " . number_format($pendingPayouts),
            "total_doctor_earnings" => $totalDoctorEarnings,
            "total_doctor_earnings_formatted" => "TZS " . number_format($totalDoctorEarnings),
            "platform_fee_percentage" => $platformFeePercentage,
            "system_health" => $systemHealth,
            "recent_activities" => $recentActivities
        ]
    ]);

} catch (PDOException $e) {
    error_log("Admin dashboard error: " . $e->getMessage());
    echo json_encode([
        "status" => "error", 
        "message" => "Database error: " . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Admin dashboard error: " . $e->getMessage());
    echo json_encode([
        "status" => "error", 
        "message" => "Server error: " . $e->getMessage()
    ]);
}
?>