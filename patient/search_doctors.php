<?php
// /opt/lampp/htdocs/med/med_backend/patient/search_doctors.php
require_once '../config.php';

$specialization = isset($_GET['specialization']) ? trim($_GET['specialization']) : '';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    $query = "SELECT d.id as doctor_id, u.full_name, d.specialization, d.consultation_fee, d.average_rating, d.years_of_experience, d.working_hours 
              FROM doctors d 
              JOIN users u ON d.user_id = u.id 
              WHERE d.verification_status = 'Approved'";
    
    $params = [];
    if (!empty($specialization)) {
        $query .= " AND d.specialization = ?";
        $params[] = $specialization;
    }
    if (!empty($searchQuery)) {
        $query .= " AND u.full_name LIKE ?";
        $params[] = '%' . $searchQuery . '%';
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "success", "data" => $doctors]);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>