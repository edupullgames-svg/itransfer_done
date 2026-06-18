<?php
/**
 * User Notes API
 * Add or update admin notes for a user
 * Method: PATCH (changed from POST)
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/UserManagementService.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $admin = requireAdminAccess();
    $userService = new UserManagementService($pdo);
    
    if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PATCH'])) {
        jsonResponse(false, 'Method not allowed', [], 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $userId = $data['user_id'] ?? null;
    $notes = $data['admin_notes'] ?? $data['notes'] ?? '';
    
    if (!$userId) {
        jsonResponse(false, 'User ID required', [], 400);
    }
    
    $result = $userService->addAdminNotes($userId, $notes, $admin['id']);
    jsonResponse(true, $result['message']);
    
} catch (Exception $e) {
    error_log("User Notes API Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), [], 500);
}
