<?php
require_once '../config.php';

$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

if (!$doctor_id) {
    echo json_encode([
        "status" => "error",
        "message" => "Doctor ID required"
    ]);
    exit();
}

try {
    // Get doctor's available slots
    $stmt = $pdo->prepare("
        SELECT 
            available_date,
            start_time,
            end_time,
            status
        FROM doctor_availability
        WHERE doctor_id = ? 
        AND available_date = ?
        AND status = 'Available'
    ");
    $stmt->execute([$doctor_id, $date]);
    $slots = $stmt->fetchAll();
    
    // Get booked appointments for that day
    $stmt = $pdo->prepare("
        SELECT scheduled_time 
        FROM appointments 
        WHERE doctor_id = ? 
        AND appointment_date = ?
        AND status NOT IN ('cancelled', 'completed')
    ");
    $stmt->execute([$doctor_id, $date]);
    $booked = $stmt->fetchAll();
    $bookedTimes = array_column($booked, 'scheduled_time');
    
    // Format available slots (assuming 30-minute slots)
    $availableSlots = [];
    foreach ($slots as $slot) {
        $start = new DateTime($slot['start_time']);
        $end = new DateTime($slot['end_time']);
        $interval = new DateInterval('PT30M');
        
        $period = new DatePeriod($start, $interval, $end);
        foreach ($period as $time) {
            $timeStr = $time->format('H:i:s');
            if (!in_array($timeStr, $bookedTimes)) {
                $availableSlots[] = $time->format('h:i A');
            }
        }
    }
    
    echo json_encode([
        "status" => "success",
        "data" => [
            "date" => $date,
            "slots" => $availableSlots
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to fetch availability: " . $e->getMessage()
    ]);
}
?>