<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: OPTIONS, GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config.php';

$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : null;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;

if (!$patient_id) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Patient ID is required'
    ]);
    exit;
}

try {
    // ✅ FIXED: Use proper named placeholders
    $query = "SELECT 
                pt.id,
                pt.transaction_type,
                pt.amount,
                pt.status,
                pt.description,
                pt.reference,
                pt.payment_method,
                pt.created_at,
                a.consultation_type,
                a.appointment_date,
                a.id as appointment_id,
                u.full_name as doctor_name
              FROM patient_transactions pt
              LEFT JOIN appointments a ON pt.appointment_id = a.id
              LEFT JOIN doctor_details d ON a.doctor_id = d.id
              LEFT JOIN users u ON d.user_id = u.id
              WHERE pt.patient_id = :patient_id
              ORDER BY pt.created_at DESC
              LIMIT :limit";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':patient_id', $patient_id, PDO::PARAM_INT);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    $transactions = $stmt->fetchAll();
    
    // Format transactions for frontend
    $formatted = array_map(function($tx) {
        // Determine service type
        $service_type = $tx['description'] ?? 'Transaction';
        if ($tx['consultation_type']) {
            $service_type = $tx['consultation_type'] . ' Consultation';
        }
        
        return [
            'id' => $tx['id'],
            'service_type' => $service_type,
            'amount' => floatval($tx['amount']),
            'status' => $tx['status'],
            'transaction_type' => $tx['transaction_type'],
            'created_at' => $tx['created_at'],
            'reference' => $tx['reference'],
            'payment_method' => $tx['payment_method'],
            'doctor_name' => $tx['doctor_name'] ?? null,
            'appointment_date' => $tx['appointment_date'],
            'appointment_id' => $tx['appointment_id']
        ];
    }, $transactions);
    
    echo json_encode([
        'status' => 'success',
        'transactions' => $formatted,
        'count' => count($formatted)
    ]);
    
} catch (PDOException $e) {
    error_log("Get transactions error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>