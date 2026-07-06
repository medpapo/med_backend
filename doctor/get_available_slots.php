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

$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : null;
$date = isset($_GET['date']) ? $_GET['date'] : null; // Expected format: YYYY-MM-DD

if (!$doctor_id || !$date) {
    echo json_encode([
        "status" => "error",
        "message" => "Doctor ID and date are required"
    ]);
    exit();
}

try {
    // Calculate the next calendar date for the post-midnight slots
    $nextDate = date('Y-m-d', strtotime($date . ' +1 day'));

    // ✅ FIX: Fetch appointments matching the precise date/time boundaries of this operational day
    $stmt = $pdo->prepare("
        SELECT appointment_date, scheduled_time 
        FROM appointments 
        WHERE doctor_id = ? 
        AND status NOT IN ('cancelled', 'rejected')
        AND (
            (appointment_date = ? AND scheduled_time >= '06:00:00') OR
            (appointment_date = ? AND scheduled_time < '06:00:00')
        )
    ");
    $stmt->execute([$doctor_id, $date, $nextDate]);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Build a lookup array of booked slots: "YYYY-MM-DD HH:MM:SS"
    $bookedMap = [];
    foreach ($appointments as $app) {
        $bookedMap[$app['appointment_date'] . ' ' . $app['scheduled_time']] = true;
    }

    $allSlots = [];
    $intervalMinutes = 30;
    
    // Loop through 48 half-hour slots to cover a full 24 hours starting at 6:00 AM
    for ($slotIdx = 0; $slotIdx < 48; $slotIdx++) {
        $totalMinutes = 360 + ($slotIdx * $intervalMinutes); // 360 minutes = 6:00 AM
        $currentDayOffset = floor($totalMinutes / 1440); // 1440 minutes = 24 hours
        $remainingMinutes = $totalMinutes % 1440;
        
        $hour = floor($remainingMinutes / 60);
        $minute = $remainingMinutes % 60;
        
        // Resolve the actual calendar date and raw time string
        $targetDate = ($currentDayOffset > 0) ? $nextDate : $date;
        $timeStr = sprintf("%02d:%02d:00", $hour, $minute);
        $lookupKey = $targetDate . ' ' . $timeStr;
        
        // Format display text (e.g., "02:00 AM")
        $displayTime = date("h:i A", strtotime($timeStr));
        
        $isBooked = isset($bookedMap[$lookupKey]);
        
        $allSlots[] = [
            "time" => $displayTime,
            "time_raw" => $timeStr,
            "target_date" => $targetDate, // Pass this to the frontend for booking payloads
            "available" => !$isBooked,
            "booked" => $isBooked,
            "hour" => $hour,
            "minute" => $minute,
            "chronological_order" => $slotIdx // Used to preserve chronological sorting
        ];
    }

    // ✅ FIX: Sort chronologically starting from 6:00 AM, NOT alphabetically by time_raw
    usort($allSlots, function($a, $b) {
        return $a['chronological_order'] - $b['chronological_order'];
    });

    echo json_encode([
        "status" => "success",
        "data" => [
            "doctor_id" => $doctor_id,
            "date" => $date,
            "start_time" => "6:00 AM",
            "end_time" => "5:30 AM (next day)",
            "total_slots" => count($allSlots),
            "available_slots" => count(array_filter($allSlots, function($s) { return $s['available']; })),
            "slots" => $allSlots
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>
