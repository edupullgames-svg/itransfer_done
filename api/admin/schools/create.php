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

$name = $_POST['name'] ?? '';
$circuit_id = $_POST['circuit_id'] ?? '';
$type = $_POST['type'] ?? 'Primary';

if (empty($name) || empty($circuit_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Name and Circuit are required']);
    exit;
}

try {
    $schoolService = new SchoolService($pdo);
    $schoolService->createSchool($circuit_id, $name, $type);
    
    // Log activity
    $activityLogger = new ActivityLogger($pdo);
    $activityLogger->log(getCurrentUser()['id'], 'create_school', "Created school: $name");
    
    echo json_encode(['success' => true, 'message' => 'School created successfully']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
