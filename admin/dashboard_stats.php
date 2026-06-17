<?php
// /opt/lampp/htdocs/med/med_backend/admin/dashboard_stats.php
require_once '../config.php';

try {
    // 1. Total Patients Count
    $totalPatients = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();

    // 2. Total Doctors Count
    $totalDoctors = $pdo->query("SELECT COUNT(*) FROM doctors")->fetchColumn();

    // 3. Pending Verifications Count
    $pendingDoctors = $pdo->query("SELECT COUNT(*) FROM doctors WHERE verification_status = 'Pending'")->fetchColumn();

    // 4. Today's Appointments Count
    $todayAppointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE()")->fetchColumn();

    // 5. Open Complaints Count
    $openComplaints = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Open' OR status = 'Pending'")->fetchColumn();

    // 6. Revenue Calculation (Checking for 'status' vs 'payment_status' dynamically)
    $checkPayCols = $pdo->query("SHOW COLUMNS FROM payments LIKE 'payment_status'")->fetch();
    $statusColumn = $checkPayCols ? 'payment_status' : 'status';

    $totalRevenue = $pdo->query("SELECT SUM(platform_fee) FROM payments WHERE {$statusColumn} = 'Completed'")->fetchColumn() ?: 0;

    echo json_encode([
        "status" => "success",
        "data" => [
            "total_patients" => (int)$totalPatients,
            "total_doctors" => (int)$totalDoctors,
            "pending_verifications" => (int)$pendingDoctors,
            "today_appointments" => (int)$todayAppointments,
            "total_revenue_tzs" => (float)$totalRevenue,
            "open_complaints" => (int)$openComplaints
        ]
    ]);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>