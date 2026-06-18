<?php
/**
 * User Deletion API
 * Permanently delete user and all related data
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/UserManagementService.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

try {
    $admin = requireAdminAccess();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
        jsonResponse(false, 'Method not allowed', [], 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = $data['user_id'] ?? null;
    $reason = $data['reason'] ?? 'No reason provided';
    
    if (!$userId) {
        jsonResponse(false, 'User ID is required', [], 400);
    }
    
    // Prevent self-deletion
    if ($userId == $admin['id']) {
        jsonResponse(false, 'You cannot delete your own account', [], 403);
    }
    
    $userService = new UserManagementService($pdo);
    $result = $userService->deleteUser($userId, $reason, $admin['id']);
    
    if ($result['success']) {
        jsonResponse(true, $result['message']);
    } else {
        jsonResponse(false, $result['message'] ?? 'Failed to delete user', [], 400);
    }
    
} catch (Exception $e) {
    error_log("User Delete API Error: " . $e->getMessage());
    jsonResponse(false, 'Failed to delete user: ' . $e->getMessage(), [], 500);
}
