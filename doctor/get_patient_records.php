<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config.php';

$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$export = isset($_GET['export']) ? trim($_GET['export']) : '';

if ($doctor_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid doctor ID reference point."]);
    exit();
}

try {
    // ✅ Save original user_id for notifications query
    $user_id_for_alerts = $doctor_id;

    // ✅ Convert user_id to doctor_details.id for appointment queries
    $detailStmt = $pdo->prepare("SELECT id FROM doctor_details WHERE user_id = ?");
    $detailStmt->execute([$doctor_id]);
    $doctorDetailId = $detailStmt->fetchColumn();

    if ($doctorDetailId) {
        $doctor_id = $doctorDetailId;
    }

    // EXPORT
    if ($export === 'true') {
        $exportQuery = "
            SELECT a.appointment_date, a.scheduled_time, u.full_name, a.consultation_type, a.status 
            FROM appointments a 
            LEFT JOIN patients p ON a.patient_id = p.id
            LEFT JOIN users u ON p.user_id = u.id
            WHERE a.doctor_id = ? 
            ORDER BY a.appointment_date DESC
        ";
        $stmt = $pdo->prepare($exportQuery);
        $stmt->execute([$doctor_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "status" => "success",
            "message" => "Data file compiled from live database records.",
            "filename" => "Patient_Report_" . date('Y_m_d') . ".json",
            "payload_count" => count($rows),
            "data" => $rows
        ]);
        exit();
    }

    // 1. METRICS
    $totalPatientsQuery = "SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = ?";
    $stmt = $pdo->prepare($totalPatientsQuery);
    $stmt->execute([$doctor_id]);
    $totalPatients = (int)$stmt->fetchColumn();

    $visitsTodayQuery = "SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = CURDATE()";
    $stmt = $pdo->prepare($visitsTodayQuery);
    $stmt->execute([$doctor_id]);
    $visitsToday = (int)$stmt->fetchColumn();

    $activeCasesQuery = "SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status IN ('pending', 'active', 'accepted')";
    $stmt = $pdo->prepare($activeCasesQuery);
    $stmt->execute([$doctor_id]);
    $activeCases = (int)$stmt->fetchColumn();

    $completedCasesQuery = "SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'completed'";
    $stmt = $pdo->prepare($completedCasesQuery);
    $stmt->execute([$doctor_id]);
    $completedCases = (int)$stmt->fetchColumn();

    // 2. ALERTS - uses users.id
    $alertsQuery = "SELECT title, message FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 1";
    $stmtAlerts = $pdo->prepare($alertsQuery);
    $stmtAlerts->execute([$user_id_for_alerts]);
    $latestAlertRow = $stmtAlerts->fetch(PDO::FETCH_ASSOC);

    $alertData = [
        "title" => "No New System Alerts",
        "message" => "All laboratory results and confirmation logs are fully up to date."
    ];
    if ($latestAlertRow) {
        $alertData = [
            "title" => $latestAlertRow['title'],
            "message" => $latestAlertRow['message']
        ];
    }

    // 3. PATIENT RECORDS - Fixed JOIN
    $recordsQuery = "
        SELECT a.id, a.patient_id, a.status, a.consultation_type, a.appointment_date, u.full_name 
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN users u ON p.user_id = u.id
        WHERE a.doctor_id = ?
    ";
    $params = [$doctor_id];

    if (!empty($search)) {
        $recordsQuery .= " AND (u.full_name LIKE ? OR CAST(a.patient_id AS CHAR) LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    $recordsQuery .= " ORDER BY a.appointment_date DESC LIMIT 50";
    
    $stmt = $pdo->prepare($recordsQuery);
    $stmt->execute($params);
    $rawRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $patientRecords = [];
    foreach ($rawRecords as $row) {
        $statusStr = 'Active';
        $statusColor = '#10B981';
        $statusBg = 'rgba(16, 185, 129, 0.1)';

        if (strtolower($row['status']) === 'completed') {
            $statusStr = 'Completed';
            $statusColor = '#6B7280';
            $statusBg = 'rgba(107, 114, 128, 0.1)';
        } else if (strtolower($row['status']) === 'active' || strtolower($row['status']) === 'pending') {
            $statusStr = 'High Priority';
            $statusColor = '#EF4444';
            $statusBg = 'rgba(239, 68, 68, 0.1)';
        }

        $patientRecords[] = [
            "id" => "r" . $row['id'],
            "initials" => strtoupper(substr($row['full_name'] ?? 'PT', 0, 2)),
            "name" => $row['full_name'] ?? 'Unknown',
            "patientId" => "AFD-2026-" . $row['patient_id'],
            "status" => $statusStr,
            "statusColor" => $statusColor,
            "statusBg" => $statusBg,
            "tag" => $row['consultation_type'] ?: "General",
            "lastVisit" => date("M d, Y", strtotime($row['appointment_date'])),
            "diagnosis" => "Evaluated clinical presentation data entry",
            "primaryBtn" => ($statusStr === 'High Priority' || $statusStr === 'Active')
        ];
    }

    echo json_encode([
        "status" => "success",
        "metrics" => [
            "total_patients" => number_format($totalPatients),
            "visits_today" => (string)$visitsToday,
            "active_cases" => (string)$activeCases,
            "completed" => (string)$completedCases
        ],
        "alert" => $alertData,
        "records" => $patientRecords
    ]);

} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>