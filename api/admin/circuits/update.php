<?php
require_once __DIR__ . '/../../config.php';
requireLogin();
requireRole('admin');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$id = $_POST['id'] ?? '';
$name = $_POST['name'] ?? '';
$region_id = $_POST['region_id'] ?? '';

if (empty($id) || empty($name) || empty($region_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID, Name and Region are required']);
    exit;
}

try {
    $schoolService = new SchoolService($pdo);
    $schoolService->updateCircuit($id, $region_id, $name);
    
    // Log activity
    $activityLogger = new ActivityLogger($pdo);
    $activityLogger->log(getCurrentUser()['id'], 'update_circuit', "Updated circuit ID: $id to $name");
    
    echo json_encode(['success' => true, 'message' => 'Circuit updated successfully']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
