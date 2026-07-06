<?php
require_once '../config.php';

$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;

if ($doctor_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid doctor ID"]);
    exit();
}

// ✅ FIX: Convert user_id to doctor_details.id if needed
$detailStmt = $pdo->prepare("SELECT id FROM doctor_details WHERE user_id = ?");
$detailStmt->execute([$doctor_id]);
$doctorDetailId = $detailStmt->fetchColumn();

if ($doctorDetailId) {
    $doctor_id = $doctorDetailId;
}

try {
    // ✅ FIX: Use shift base date (6AM) instead of calendar date
    $now = new DateTime();
    if ($now->format('H') < 6) {
        $now->modify('-1 day');
    }
    $today = $now->format('Y-m-d');
    $currentTime = date('H:i:s');

    // ✅ 1. Get ACTIVE QUEUE (pending, accepted, active) - Show all from today onwards
    $stmt = $pdo->prepare("
        SELECT 
            a.id,
            a.patient_id,
            a.patient_name as name,
            a.appointment_date,
            a.scheduled_time as timeSlot,
            a.consultation_type,
            a.clinical_issue as symptoms,
            a.status,
            a.created_at,
            p.gender,
            p.date_of_birth,
            p.medical_history_summary,
            u.profile_photo_url as profile_photo,
            u.email,
            u.phone
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN users u ON p.user_id = u.id
        WHERE a.doctor_id = ? 
        AND a.appointment_date >= ?
        AND a.status IN ('pending', 'accepted', 'active')
        ORDER BY 
            CASE 
                WHEN a.status = 'pending' THEN 1
                WHEN a.status = 'accepted' THEN 2
                WHEN a.status = 'active' THEN 3
                ELSE 4
            END,
            a.scheduled_time ASC
    ");
    $stmt->execute([$doctor_id, $today]);
    $queue = $stmt->fetchAll();

    // ✅ 2. Get COMPLETED CONSULTATIONS - Show all from today onwards
    $stmt = $pdo->prepare("
        SELECT 
            a.id,
            a.patient_id,
            a.patient_name as name,
            a.appointment_date,
            a.scheduled_time as time,
            a.consultation_type,
            a.status,
            a.clinical_issue,
            c.diagnosis,
            c.recommendations,
            c.notes as consultation_notes,
            u.profile_photo_url as profile_photo,
            p.gender,
            p.date_of_birth
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN consultations c ON a.id = c.appointment_id
        WHERE a.doctor_id = ? 
        AND a.appointment_date >= ?
        AND a.status = 'completed'
        ORDER BY a.scheduled_time DESC
    ");
    $stmt->execute([$doctor_id, $today]);
    $completed = $stmt->fetchAll();

    // ✅ 3. Get LATER TODAY (future appointments) - Show all from today onwards
    $stmt = $pdo->prepare("
        SELECT 
            a.id,
            a.patient_id,
            a.patient_name as name,
            a.appointment_date,
            a.scheduled_time as time,
            a.consultation_type,
            a.status,
            a.clinical_issue,
            u.profile_photo_url as profile_photo,
            p.gender,
            p.date_of_birth
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN users u ON p.user_id = u.id
        WHERE a.doctor_id = ? 
        AND a.appointment_date >= ?
        AND a.status IN ('pending', 'accepted')
        AND a.scheduled_time > ?
        ORDER BY a.scheduled_time ASC
    ");
    $stmt->execute([$doctor_id, $today, $currentTime]);
    $laterToday = $stmt->fetchAll();

    // Format queue data
    $formattedQueue = array();
    foreach ($queue as $item) {
        $age = 'N/A';
        if ($item['date_of_birth']) {
            $dob = new DateTime($item['date_of_birth']);
            $now = new DateTime();
            $age = $now->diff($dob)->y;
        }

        $nameParts = explode(' ', $item['name']);
        $initials = '';
        foreach ($nameParts as $part) {
            if (!empty($part)) {
                $initials .= strtoupper($part[0]);
            }
        }
        if (strlen($initials) > 2) {
            $initials = substr($initials, 0, 2);
        }

        $priority = 'NORMAL';
        $colorTheme = '#046A38';
        if (strpos(strtolower($item['symptoms'] ?? ''), 'urgent') !== false || 
            strpos(strtolower($item['symptoms'] ?? ''), 'emergency') !== false) {
            $priority = 'URGENT';
            $colorTheme = '#EF4444';
        }

        $profilePhoto = null;
        if (!empty($item['profile_photo'])) {
            if (filter_var($item['profile_photo'], FILTER_VALIDATE_URL)) {
                $profilePhoto = $item['profile_photo'];
            } else {
                $baseUrl = rtrim(str_replace('/doctor', '', dirname($_SERVER['SCRIPT_NAME'])), '/');
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'];
                $profilePhoto = $protocol . '://' . $host . $baseUrl . '/' . ltrim($item['profile_photo'], '/');
            }
        }

        $consultationType = $item['consultation_type'] ?? 'Chat';
        if (!in_array($consultationType, ['Video', 'Chat', 'Voice'])) {
            $consultationType = 'Chat';
        }

        $waitingTime = null;
        if ($item['created_at']) {
            $created = new DateTime($item['created_at']);
            $now = new DateTime();
            $diff = $now->diff($created);
            if ($diff->h > 0) {
                $waitingTime = $diff->h . 'h ' . $diff->i . 'm ago';
            } elseif ($diff->i > 0) {
                $waitingTime = $diff->i . 'm ago';
            } else {
                $waitingTime = 'Just now';
            }
        }

        $formattedQueue[] = [
            'id' => (string)$item['id'],
            'patient_id' => (string)$item['patient_id'],
            'name' => $item['name'],
            'initials' => $initials ?: 'PT',
            'age' => (string)$age,
            'gender' => $item['gender'] ?? 'N/A',
            'timeSlot' => date('h:i A', strtotime($item['timeSlot'])),
            'consultation_type' => $consultationType,
            'issue' => $item['symptoms'] ?? 'No symptoms recorded',
            'status' => strtoupper($item['status']),
            'priority' => $priority,
            'colorTheme' => $colorTheme,
            'profile_photo' => $profilePhoto,
            'waiting_time' => $waitingTime
        ];
    }

    // Format COMPLETED consultations
    $formattedCompleted = array();
    foreach ($completed as $item) {
        $nameParts = explode(' ', $item['name']);
        $initials = '';
        foreach ($nameParts as $part) {
            if (!empty($part)) {
                $initials .= strtoupper($part[0]);
            }
        }
        if (strlen($initials) > 2) {
            $initials = substr($initials, 0, 2);
        }

        $profilePhoto = null;
        if (!empty($item['profile_photo'])) {
            if (filter_var($item['profile_photo'], FILTER_VALIDATE_URL)) {
                $profilePhoto = $item['profile_photo'];
            } else {
                $baseUrl = rtrim(str_replace('/doctor', '', dirname($_SERVER['SCRIPT_NAME'])), '/');
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'];
                $profilePhoto = $protocol . '://' . $host . $baseUrl . '/' . ltrim($item['profile_photo'], '/');
            }
        }

        $consultationType = $item['consultation_type'] ?? 'Chat';
        if (!in_array($consultationType, ['Video', 'Chat', 'Voice'])) {
            $consultationType = 'Chat';
        }

        $formattedCompleted[] = [
            'id' => (string)$item['id'],
            'patient_id' => (string)$item['patient_id'],
            'name' => $item['name'],
            'initials' => $initials ?: 'PT',
            'time' => date('h:i A', strtotime($item['time'])),
            'consultation_type' => $consultationType,
            'status' => 'Completed',
            'service' => $consultationType . ' Consultation',
            'profile_photo' => $profilePhoto,
            'gender' => $item['gender'] ?? 'N/A',
            'diagnosis' => $item['diagnosis'] ?? null,
            'recommendations' => $item['recommendations'] ?? null
        ];
    }

    // Format LATER TODAY
    $formattedLater = array();
    foreach ($laterToday as $item) {
        $nameParts = explode(' ', $item['name']);
        $initials = '';
        foreach ($nameParts as $part) {
            if (!empty($part)) {
                $initials .= strtoupper($part[0]);
            }
        }
        if (strlen($initials) > 2) {
            $initials = substr($initials, 0, 2);
        }

        $profilePhoto = null;
        if (!empty($item['profile_photo'])) {
            if (filter_var($item['profile_photo'], FILTER_VALIDATE_URL)) {
                $profilePhoto = $item['profile_photo'];
            } else {
                $baseUrl = rtrim(str_replace('/doctor', '', dirname($_SERVER['SCRIPT_NAME'])), '/');
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'];
                $profilePhoto = $protocol . '://' . $host . $baseUrl . '/' . ltrim($item['profile_photo'], '/');
            }
        }

        $consultationType = $item['consultation_type'] ?? 'Chat';
        if (!in_array($consultationType, ['Video', 'Chat', 'Voice'])) {
            $consultationType = 'Chat';
        }

        $formattedLater[] = [
            'id' => (string)$item['id'],
            'patient_id' => (string)$item['patient_id'],
            'name' => $item['name'],
            'initials' => $initials ?: 'PT',
            'time' => date('h:i A', strtotime($item['time'])),
            'consultation_type' => $consultationType,
            'status' => 'Scheduled',
            'service' => $consultationType . ' Consultation',
            'profile_photo' => $profilePhoto,
            'gender' => $item['gender'] ?? 'N/A'
        ];
    }

    echo json_encode([
        "status" => "success",
        "queue" => $formattedQueue,
        "completed" => $formattedCompleted,
        "laterToday" => $formattedLater
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Server error: " . $e->getMessage()
    ]);
}
?>