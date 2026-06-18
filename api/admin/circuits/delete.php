<?php
require_once __DIR__ . '/../../config.php';
requireLogin();
requireRole('admin');

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? '';

if (empty($id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID is required']);
    exit;
}

try {
    $schoolService = new SchoolService($pdo);
    $schoolService->deleteCircuit($id);
    
    // Log activity
    $activityLogger = new ActivityLogger($pdo);
    $activityLogger->log(getCurrentUser()['id'], 'delete_circuit', "Deleted circuit ID: $id");
    
    echo json_encode(['success' => true, 'message' => 'Circuit deleted successfully']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
