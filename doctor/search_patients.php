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

$query = isset($_GET['query']) ? trim($_GET['query']) : '';
$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;

// If query is too short, return empty
if (strlen($query) < 2) {
    echo json_encode([
        'status' => 'success',
        'data' => [],
        'message' => 'Please enter at least 2 characters'
    ]);
    exit();
}

try {
    // Search for patients by name, email, or phone
    $searchQuery = "%{$query}%";
    
    $sql = "
        SELECT 
            p.id,
            p.user_id,
            p.gender,
            p.date_of_birth,
            p.address,
            p.blood_group,
            p.emergency_contact_name,
            p.emergency_contact_phone,
            u.full_name,
            u.email,
            u.phone,
            u.profile_photo_url,
            u.created_at
        FROM patients p
        INNER JOIN users u ON p.user_id = u.id
        WHERE u.role = 'Patient' 
        AND u.is_active = 1
        AND (
            u.full_name LIKE :search 
            OR u.email LIKE :search 
            OR u.phone LIKE :search
            OR p.id LIKE :search
        )
        ORDER BY u.full_name ASC
        LIMIT 20
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':search', $searchQuery, PDO::PARAM_STR);
    $stmt->execute();
    
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no patients found, try a more lenient search
    if (empty($patients)) {
        // Try without the wildcard for exact matches
        $exactQuery = $query . '%';
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':search', $exactQuery, PDO::PARAM_STR);
        $stmt->execute();
        $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Format the response
    $formatted = array_map(function($p) {
        return [
            'id' => intval($p['id']),
            'user_id' => intval($p['user_id']),
            'full_name' => $p['full_name'],
            'email' => $p['email'],
            'phone' => $p['phone'],
            'gender' => $p['gender'],
            'date_of_birth' => $p['date_of_birth'],
            'address' => $p['address'],
            'blood_group' => $p['blood_group'],
            'emergency_contact' => $p['emergency_contact_name'],
            'emergency_phone' => $p['emergency_contact_phone'],
            'profile_photo_url' => $p['profile_photo_url'],
            'created_at' => $p['created_at']
        ];
    }, $patients);
    
    echo json_encode([
        'status' => 'success',
        'data' => $formatted,
        'count' => count($formatted),
        'query' => $query
    ]);
    
} catch (PDOException $e) {
    error_log("Search patients error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>