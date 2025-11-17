<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();

header('Content-Type: application/json');

$id = (int)($_GET['id'] ?? 0);

if (empty($id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Appointment ID required']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

$stmt = $db->prepare("SELECT a.*, s.title as service_title FROM appointments a LEFT JOIN services s ON a.service_id = s.id WHERE a.id = ?");
$stmt->execute([$id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    http_response_code(404);
    echo json_encode(['error' => 'Appointment not found']);
    exit;
}

echo json_encode($appointment);
?>
