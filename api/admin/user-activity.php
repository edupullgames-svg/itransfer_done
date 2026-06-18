<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/ActivityLogger.php';

header('Content-Type: application/json');

requireLogin();
requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$userId = $_GET['user_id'] ?? null;
$limit = $_GET['limit'] ?? 50;

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'User ID required']);
    exit;
}

try {
    $activityLogger = new ActivityLogger($pdo);
    $activities = $activityLogger->getUserActivities($userId, $limit);
    
    echo json_encode([
        'success' => true,
        'data' => $activities
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch user activity',
        'error' => $e->getMessage()
    ]);
}
