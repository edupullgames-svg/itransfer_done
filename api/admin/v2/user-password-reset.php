<?php
/**
 * User Password Reset API
 * Generate temporary password for user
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
    
    if (!$userId) {
        jsonResponse(false, 'User ID required', [], 400);
    }
    
    $result = $userService->resetUserPassword($userId, $admin['id']);
    jsonResponse(true, $result['message'], [
        'temporary_password' => $result['temporary_password']
    ]);
    
} catch (Exception $e) {
    error_log("Password Reset API Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), [], 500);
}
