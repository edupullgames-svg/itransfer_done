<?php
/**
 * User Status Management API
 * Update user status (active, banned, pending)
 * Method: POST
 */

require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $admin = requireAdminAccess();
    $userService = new UserManagementService($pdo);
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed', [], 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $userId = $data['user_id'] ?? null;
    $newStatus = $data['status'] ?? null;
    $reason = $data['reason'] ?? '';
    
    if (!$userId || !$newStatus) {
        jsonResponse(false, 'User ID and status required', [], 400);
    }
    
    if (!in_array($newStatus, ['active', 'banned', 'pending'])) {
        jsonResponse(false, 'Invalid status', [], 400);
    }
    
    $result = $userService->changeUserStatus($userId, $newStatus, $reason, $admin['id']);
    jsonResponse(true, $result['message']);
    
} catch (Exception $e) {
    error_log("User Status API Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), [], 500);
}
