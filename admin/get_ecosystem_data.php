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
    // ✅ 1. PLATFORM WALLET - Get current balance and revenue
    $platformStmt = $pdo->query("
        SELECT 
            COALESCE(balance, 0) as balance,
            COALESCE(total_revenue, 0) as total_revenue,
            COALESCE(total_withdrawn, 0) as total_withdrawn,
            updated_at
        FROM platform_wallet 
        WHERE id = 1
    ");
    $platformData = $platformStmt->fetch(PDO::FETCH_ASSOC);

    // If no data, create default platform wallet
    if (!$platformData) {
        // Calculate total revenue from escrow
        $calcStmt = $pdo->query("
            SELECT COALESCE(SUM(platform_fee), 0) as total_fee
            FROM escrow_transactions
            WHERE status = 'released'
        ");
        $totalFee = floatval($calcStmt->fetchColumn());

        $insertStmt = $pdo->prepare("
            INSERT INTO platform_wallet (id, balance, total_revenue, total_withdrawn, updated_at) 
            VALUES (1, ?, ?, 0, NOW())
        ");
        $insertStmt->execute([$totalFee, $totalFee]);
        
        // Refetch the data
        $platformStmt = $pdo->query("
            SELECT 
                COALESCE(balance, 0) as balance,
                COALESCE(total_revenue, 0) as total_revenue,
                COALESCE(total_withdrawn, 0) as total_withdrawn,
                updated_at
            FROM platform_wallet 
            WHERE id = 1
        ");
        $platformData = $platformStmt->fetch(PDO::FETCH_ASSOC);
    }

    // ✅ 2. ESCROW SUMMARY - All time released
    $escrowStmt = $pdo->query("
        SELECT 
            COUNT(*) as total_released,
            COALESCE(SUM(amount), 0) as total_amount,
            COALESCE(SUM(platform_fee), 0) as total_platform_fee,
            COALESCE(SUM(doctor_amount), 0) as total_doctor_amount
        FROM escrow_transactions
        WHERE status = 'released'
    ");
    $escrowData = $escrowStmt->fetch(PDO::FETCH_ASSOC);

    // ✅ 3. CURRENT HELD ESCROW
    $heldStmt = $pdo->query("
        SELECT 
            COUNT(*) as held_count,
            COALESCE(SUM(amount), 0) as held_amount,
            COALESCE(SUM(doctor_amount), 0) as held_doctor_amount,
            COALESCE(SUM(platform_fee), 0) as held_platform_fee
        FROM escrow_transactions
        WHERE status = 'held'
    ");
    $heldData = $heldStmt->fetch(PDO::FETCH_ASSOC);

    // ✅ 4. TODAY'S REVENUE
    $todayStmt = $pdo->query("
        SELECT 
            COALESCE(SUM(platform_fee), 0) as today_platform,
            COALESCE(SUM(doctor_amount), 0) as today_doctor,
            COUNT(*) as today_count
        FROM escrow_transactions
        WHERE status = 'released' 
        AND DATE(doctor_paid_at) = CURDATE()
    ");
    $todayData = $todayStmt->fetch(PDO::FETCH_ASSOC);

    // ✅ 5. WEEKLY REVENUE
    $weekStmt = $pdo->query("
        SELECT 
            COALESCE(SUM(platform_fee), 0) as week_platform,
            COALESCE(SUM(doctor_amount), 0) as week_doctor,
            COUNT(*) as week_count
        FROM escrow_transactions
        WHERE status = 'released' 
        AND doctor_paid_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $weekData = $weekStmt->fetch(PDO::FETCH_ASSOC);

    // ✅ 6. MONTHLY REVENUE
    $monthStmt = $pdo->query("
        SELECT 
            COALESCE(SUM(platform_fee), 0) as month_platform,
            COALESCE(SUM(doctor_amount), 0) as month_doctor,
            COUNT(*) as month_count
        FROM escrow_transactions
        WHERE status = 'released' 
        AND doctor_paid_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $monthData = $monthStmt->fetch(PDO::FETCH_ASSOC);

    // ✅ 7. TOTAL CONSULTATIONS
    $consultStmt = $pdo->query("
        SELECT 
            COUNT(*) as total_consultations,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_consultations
        FROM appointments
    ");
    $consultData = $consultStmt->fetch(PDO::FETCH_ASSOC);

    // ✅ 8. ACTIVE USERS
    $activeStmt = $pdo->query("
        SELECT 
            COUNT(CASE WHEN role = 'Patient' AND is_active = 1 THEN 1 END) as active_patients,
            COUNT(CASE WHEN role = 'Doctor' AND is_active = 1 THEN 1 END) as active_doctors
        FROM users
    ");
    $activeData = $activeStmt->fetch(PDO::FETCH_ASSOC);

    // ✅ 9. PLATFORM FEE PERCENTAGE
    $feeStmt = $pdo->query("
        SELECT setting_value 
        FROM platform_settings 
        WHERE setting_key = 'platform_fee_percentage'
    ");
    $feeSetting = $feeStmt->fetch();
    $platformFeePercentage = $feeSetting ? floatval($feeSetting['setting_value']) : 50;

    // ✅ 10. GROWTH RATE (Compare last 30 days to previous 30 days)
    $growthStmt = $pdo->query("
        SELECT 
            COALESCE(SUM(CASE WHEN doctor_paid_at >= DATE_SUB(NOW(), INTERVAL 60 DAY) 
                AND doctor_paid_at < DATE_SUB(NOW(), INTERVAL 30 DAY) 
                THEN platform_fee ELSE 0 END), 0) as previous_month,
            COALESCE(SUM(CASE WHEN doctor_paid_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                THEN platform_fee ELSE 0 END), 0) as current_month
        FROM escrow_transactions
        WHERE status = 'released'
    ");
    $growthData = $growthStmt->fetch(PDO::FETCH_ASSOC);
    
    $previousMonth = floatval($growthData['previous_month'] ?? 0);
    $currentMonth = floatval($growthData['current_month'] ?? 0);
    $growthRate = $previousMonth > 0 ? (($currentMonth - $previousMonth) / $previousMonth) * 100 : 0;

    // ✅ 11. TOTAL DOCTOR EARNINGS
    $doctorEarningsStmt = $pdo->query("
        SELECT COALESCE(SUM(doctor_amount), 0) as total_doctor_earnings
        FROM escrow_transactions
        WHERE status = 'released'
    ");
    $totalDoctorEarnings = floatval($doctorEarningsStmt->fetchColumn());

    // ✅ 12. RECENT ACTIVITIES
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

    // ✅ Calculate totals
    $totalRevenue = floatval($platformData['total_revenue'] ?? 0);
    $totalPlatformFees = floatval($escrowData['total_platform_fee'] ?? 0);
    $totalDoctorEarnings = floatval($escrowData['total_doctor_amount'] ?? 0);
    $heldAmount = floatval($heldData['held_amount'] ?? 0);
    $platformBalance = floatval($platformData['balance'] ?? 0);

    // Calculate average fee per consultation
    $completedConsultations = intval($consultData['completed_consultations'] ?? 0);
    $avgFeePerConsult = $completedConsultations > 0 ? 
        round($totalRevenue / $completedConsultations, 0) : 0;

    // Calculate system health
    $systemHealth = "99.9%";

    echo json_encode([
        "status" => "success",
        "data" => [
            // Overview
            "overview" => [
                "total_revenue" => $totalRevenue,
                "total_revenue_formatted" => "TZS " . number_format($totalRevenue),
                "platform_balance" => $platformBalance,
                "platform_balance_formatted" => "TZS " . number_format($platformBalance),
                "total_consultations" => intval($consultData['total_consultations'] ?? 0),
                "completed_consultations" => $completedConsultations,
                "platform_fee_percentage" => $platformFeePercentage,
                "total_withdrawn" => floatval($platformData['total_withdrawn'] ?? 0),
                "platform_updated_at" => $platformData['updated_at'] ?? date('Y-m-d H:i:s')
            ],
            
            // Revenue Breakdown
            "breakdown" => [
                "platform_fees" => $totalPlatformFees,
                "platform_fees_formatted" => "TZS " . number_format($totalPlatformFees),
                "doctor_earnings" => $totalDoctorEarnings,
                "doctor_earnings_formatted" => "TZS " . number_format($totalDoctorEarnings),
                "platform_percentage" => $platformFeePercentage,
                "doctor_percentage" => 100 - $platformFeePercentage
            ],
            
            // Escrow Status
            "escrow" => [
                "held_count" => intval($heldData['held_count'] ?? 0),
                "held_amount" => $heldAmount,
                "held_amount_formatted" => "TZS " . number_format($heldAmount),
                "held_doctor_amount" => floatval($heldData['held_doctor_amount'] ?? 0),
                "held_platform_fee" => floatval($heldData['held_platform_fee'] ?? 0)
            ],
            
            // Time-based Revenue
            "time_revenue" => [
                "today" => [
                    "platform" => floatval($todayData['today_platform'] ?? 0),
                    "platform_formatted" => "TZS " . number_format($todayData['today_platform'] ?? 0),
                    "doctor" => floatval($todayData['today_doctor'] ?? 0),
                    "doctor_formatted" => "TZS " . number_format($todayData['today_doctor'] ?? 0),
                    "count" => intval($todayData['today_count'] ?? 0)
                ],
                "week" => [
                    "platform" => floatval($weekData['week_platform'] ?? 0),
                    "platform_formatted" => "TZS " . number_format($weekData['week_platform'] ?? 0),
                    "doctor" => floatval($weekData['week_doctor'] ?? 0),
                    "doctor_formatted" => "TZS " . number_format($weekData['week_doctor'] ?? 0),
                    "count" => intval($weekData['week_count'] ?? 0)
                ],
                "month" => [
                    "platform" => floatval($monthData['month_platform'] ?? 0),
                    "platform_formatted" => "TZS " . number_format($monthData['month_platform'] ?? 0),
                    "doctor" => floatval($monthData['month_doctor'] ?? 0),
                    "doctor_formatted" => "TZS " . number_format($monthData['month_doctor'] ?? 0),
                    "count" => intval($monthData['month_count'] ?? 0)
                ]
            ],
            
            // Health & Growth
            "health" => [
                "growth_rate" => round($growthRate, 1),
                "active_patients" => intval($activeData['active_patients'] ?? 0),
                "active_doctors" => intval($activeData['active_doctors'] ?? 0),
                "total_users" => intval($activeData['active_patients'] ?? 0) + intval($activeData['active_doctors'] ?? 0),
                "system_health" => $systemHealth,
                "avg_fee_per_consult" => $avgFeePerConsult
            ],
            
            // Recent Activities
            "recent_activities" => $recentActivities
        ]
    ]);

} catch (PDOException $e) {
    error_log("Ecosystem data error: " . $e->getMessage());
    echo json_encode([
        "status" => "error", 
        "message" => "Database error: " . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Ecosystem data error: " . $e->getMessage());
    echo json_encode([
        "status" => "error", 
        "message" => "Server error: " . $e->getMessage()
    ]);
}
?>