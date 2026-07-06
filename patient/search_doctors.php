<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once '../config.php';

$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    // Advanced mapping for flexible keywords used by patients
    $keywordMap = [
        'malaria' => 'General Physician',
        'blood' => 'Cardiologist',
        'children' => 'Pediatrician',
        'skin' => 'Dermatologist',
        'maternal' => 'Gynecologist'
    ];

    $searchLower = strtolower($search);
    if (array_key_exists($searchLower, $keywordMap)) {
        $category = $keywordMap[$searchLower];
    }

    $query = "SELECT u.id, u.name, d.specialty, d.experience_years, d.consultation_fee, d.image_url 
              FROM users u 
              JOIN doctor_details d ON u.id = d.user_id 
              WHERE d.is_verified = 1";

    $params = [];

    if (!empty($category)) {
        $query .= " AND (d.specialty LIKE ? OR ? LIKE CONCAT('%', d.specialty, '%'))";
        $params[] = "%$category%";
        $params[] = "%$category%";
    } elseif (!empty($search)) {
        $query .= " AND (u.name LIKE ? OR d.specialty LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "success", "data" => $doctors]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>