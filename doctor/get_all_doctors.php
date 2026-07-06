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
    $stmt = $pdo->prepare("
        SELECT 
            u.id as user_id,
            u.full_name as name,
            u.email,
            u.phone,
            u.profile_photo_url as image,
            dd.id as doctor_id,
            dd.specialty,
            dd.consultation_fee,
            dd.biography_summary,
            dd.hospital_affiliation,
            dd.is_verified,
            dd.experience_years,
            dd.gender,
            dd.categories_treated,
            dd.session_duration,
            (SELECT COALESCE(AVG(rating), 0) FROM reviews r WHERE r.doctor_id = dd.id) as avg_rating,
            (SELECT COUNT(*) FROM reviews r WHERE r.doctor_id = dd.id) as review_count
        FROM users u
        INNER JOIN doctor_details dd ON u.id = dd.user_id
        WHERE u.role = 'Doctor' 
        AND u.is_active = 1 
        AND dd.is_verified = 1
        ORDER BY dd.consultation_fee ASC
    ");
    $stmt->execute();
    $doctors = $stmt->fetchAll();
    
    $formattedDoctors = array_map(function($doc) {
        $image = $doc['image'];
        if ($image && strpos($image, 'uploads/') === 0) {
            $image = $image;
        } elseif ($image && strpos($image, '/') === false) {
            $image = 'uploads/profiles/' . $image;
        }
        
        $fee = floatval($doc['consultation_fee'] ?? 20000);
        $feeDisplay = 'TZS ' . number_format($fee, 0);
        
        $rating = floatval($doc['avg_rating'] ?? 0);
        $reviewCount = intval($doc['review_count'] ?? 0);
        $ratingDisplay = $rating > 0 ? number_format($rating, 1) : 'New';
        $reviewDisplay = $reviewCount > 0 ? $reviewCount . ' reviews' : 'No reviews';
        
        return [
            'id' => (string)$doc['doctor_id'],
            'user_id' => (string)$doc['user_id'],
            'name' => $doc['name'],
            'specialty' => $doc['specialty'] ?: 'General Practitioner',
            'consultation_fee' => $fee,
            'consultation_fee_display' => $feeDisplay,
            'fee' => $feeDisplay,
            'rating' => $rating,
            'rating_display' => $ratingDisplay,
            'review_count' => $reviewCount,
            'review_display' => $reviewDisplay,
            'reviews' => $reviewCount,
            'image' => $image,
            'hospital' => $doc['hospital_affiliation'] ?? 'Private Practice',
            'experience' => $doc['experience_years'] ?? 0,
            'experience_display' => ($doc['experience_years'] ?? 0) . ' years',
            'biography_summary' => $doc['biography_summary'],
            'is_verified' => intval($doc['is_verified'] ?? 0),
            'email' => $doc['email'],
            'phone' => $doc['phone'],
            'gender' => $doc['gender'],
            'categories_treated' => $doc['categories_treated'],
            'session_duration' => $doc['session_duration']
        ];
    }, $doctors);
    
    echo json_encode([
        "status" => "success",
        "data" => $formattedDoctors,
        "count" => count($formattedDoctors)
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>