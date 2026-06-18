<?php
/**
 * Activity Log API
 * Get admin activity log for a user
 * Method: GET
 */

require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $admin = requireAdminAccess();
    $activityLogger = new AdminActivityLogger($pdo);
    
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse(false, 'Method not allowed', [], 405);
    }
    
    $userId = $_GET['user_id'] ?? null;
    $limit = $_GET['limit'] ?? 50;
    
    if (!$userId) {
        jsonResponse(false, 'User ID required', [], 400);
    }
    
    $log = $activityLogger->getUserActivityLog($userId, $limit);
    jsonResponse(true, 'Activity log fetched successfully', ['activity' => $log]);
    
} catch (Exception $e) {
    error_log("Activity Log API Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), [], 500);
}
