<?php
require_once '../config.php';

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($user_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid user ID"]);
    exit();
}

try {
    // Get doctor_details.id for this user
    $detailStmt = $pdo->prepare("SELECT id FROM doctor_details WHERE user_id = ?");
    $detailStmt->execute([$user_id]);
    $doctorDetailId = $detailStmt->fetchColumn();
    
    if (!$doctorDetailId) {
        echo json_encode([
            "status" => "success",
            "queue_count" => 0,
            "active_patients" => 0,
            "monthly_earnings" => "0",
            "appointments" => [],
            "activity_logs" => [],
            "availability_status" => "offline"
        ]);
        exit();
    }

    // ✅ Use shift base date (6AM)
    $now = new DateTime();
    if ($now->format('H') < 6) {
        $now->modify('-1 day');
    }
    $today = $now->format('Y-m-d');

    // 1. QUEUE STATUS
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as queue_count,
            COUNT(CASE WHEN status IN ('accepted', 'active') THEN 1 END) as active_patients
        FROM appointments 
        WHERE doctor_id = ? 
        AND appointment_date >= ?
    ");
    $stmt->execute([$doctorDetailId, $today]);
    $counts = $stmt->fetch();

    // 2. MONTHLY EARNINGS - from escrow_transactions
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(doctor_amount), 0) as monthly_earnings
        FROM escrow_transactions 
        WHERE doctor_id = ? 
        AND status = 'released'
        AND MONTH(doctor_paid_at) = MONTH(CURDATE())
        AND YEAR(doctor_paid_at) = YEAR(CURDATE())
    ");
    $stmt->execute([$doctorDetailId]);
    $earnings = $stmt->fetch();

    // 3. UPCOMING APPOINTMENTS
    $stmt = $pdo->prepare("
        SELECT 
            a.id,
            a.patient_id,
            a.patient_name as name,
            a.appointment_date,
            a.scheduled_time as time,
            a.consultation_type,
            a.clinical_issue as issue,
            a.status,
            a.payment_status,
            u.profile_photo_url as profile_photo,
            p.gender,
            p.date_of_birth
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN users u ON p.user_id = u.id
        WHERE a.doctor_id = ? 
        AND a.appointment_date >= ?
        AND a.status IN ('pending', 'accepted', 'active')
        ORDER BY a.appointment_date ASC, a.scheduled_time ASC
        LIMIT 20
    ");
    $stmt->execute([$doctorDetailId, $today]);
    $appointments = $stmt->fetchAll();

    $formattedAppointments = array_map(function($item) {
        $age = 'N/A';
        if ($item['date_of_birth']) {
            $dob = new DateTime($item['date_of_birth']);
            $now = new DateTime();
            $age = $now->diff($dob)->y;
        }
        
        return [
            'id' => (string)$item['id'],
            'patient_id' => (string)$item['patient_id'],
            'name' => $item['name'] ?? 'Unknown Patient',
            'date' => $item['appointment_date'],
            'time' => date('h:i A', strtotime($item['time'])),
            'issue' => $item['issue'] ?? 'No symptoms recorded',
            'consultation_type' => $item['consultation_type'],
            'status' => $item['status'],
            'payment_status' => $item['payment_status'] ?? 'Pending',
            'profile_photo' => $item['profile_photo'],
            'age' => (string)$age,
            'gender' => $item['gender'] ?? 'N/A'
        ];
    }, $appointments);

    // 4. ACTIVITY LOGS
    $stmt = $pdo->prepare("
        SELECT 
            CONCAT('New appointment from ', patient_name) as description,
            created_at as created_time
        FROM appointments 
        WHERE doctor_id = ? 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$doctorDetailId]);
    $appointmentLogs = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT 
            CONCAT('Consultation completed for patient ', a.patient_name) as description,
            c.created_at as created_time
        FROM consultations c
        INNER JOIN appointments a ON c.appointment_id = a.id
        WHERE c.doctor_id = ? 
        AND c.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY c.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$doctorDetailId]);
    $consultationLogs = $stmt->fetchAll();

    $allLogs = array_merge($appointmentLogs, $consultationLogs);
    usort($allLogs, function($a, $b) {
        return strtotime($b['created_time']) - strtotime($a['created_time']);
    });
    $allLogs = array_slice($allLogs, 0, 10);

    $formattedLogs = array_map(function($item) {
        return [
            'description' => $item['description'],
            'created_time' => date('M d, Y h:i A', strtotime($item['created_time']))
        ];
    }, $allLogs);

    // 5. DOCTOR AVAILABILITY
    $stmt = $pdo->prepare("
        SELECT status 
        FROM doctor_availability 
        WHERE doctor_id = ? 
        AND available_date = CURDATE()
        ORDER BY id DESC 
        LIMIT 1
    ");
    $stmt->execute([$doctorDetailId]);
    $availability = $stmt->fetch();

    $isOnline = ($availability && $availability['status'] === 'online');

    echo json_encode([
        "status" => "success",
        "queue_count" => (int)($counts['queue_count'] ?? 0),
        "active_patients" => (int)($counts['active_patients'] ?? 0),
        "monthly_earnings" => number_format($earnings['monthly_earnings'] ?? 0, 0),
        "appointments" => $formattedAppointments,
        "activity_logs" => $formattedLogs,
        "availability_status" => $isOnline ? 'online' : 'offline'
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>