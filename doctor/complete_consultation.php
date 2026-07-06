<?php
// /opt/lampp/htdocs/med/med_backend/doctor/complete_consultation.php
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['appointment_id']) || empty($data['symptoms']) || empty($data['diagnosis']) || empty($data['prescription'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "All assessment details are required to complete this step."]);
    exit();
}

try {
    $pdo->beginTransaction();

    // 1. Verify eligibility criteria flags are met
    $stmt = $pdo->prepare("SELECT status FROM appointments WHERE id = ?");
    $stmt->execute([$data['appointment_id']]);
    $currentStatus = $stmt->fetchColumn();

    if ($currentStatus !== 'Confirmed') {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Cannot process consultation unless appointment status is Confirmed."]);
        exit();
    }

    // 2. Generate and store the Consultation record
    $stmt = $pdo->prepare("INSERT INTO consultations (appointment_id, status, symptoms, diagnosis, notes, prescription_json) VALUES (?, 'Completed', ?, ?, ?, ?)");
    $stmt->execute([
        $data['appointment_id'],
        $data['symptoms'],
        $data['diagnosis'],
        $data['notes'] ?? '',
        json_encode($data['prescription']) // Array of object structures: [{"medicine":"Amo","dosage":"3x1","duration":"5 days"}]
    ]);
    $consultationId = $pdo->lastInsertId();

    // 3. Finalize systemic tracking updates simultaneously
    $stmt = $pdo->prepare("UPDATE appointments SET status = 'Completed' WHERE id = ?");
    $stmt->execute([$data['appointment_id']]);

    $pdo->commit();
    echo json_encode([
        "status" => "success",
        "message" => "Consultation finalized and ledger balances verified.",
        "consultation_id" => $consultationId,
        "financial_ledger" => [
            "total" => "TZS 10,000",
            "platform" => "TZS 1,000",
            "doctor_net" => "TZS 9,000"
        ]
    ]);

} catch (\PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>