<?php
/**
 * User Flag API
 * Flag or unflag user for review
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
    $isFlagged = $data['is_flagged'] ?? false;
    $reason = $data['reason'] ?? '';
    
    if (!$userId) {
        jsonResponse(false, 'User ID required', [], 400);
    }
    
    $result = $userService->toggleUserFlag($userId, $isFlagged, $reason, $admin['id']);
    jsonResponse(true, $result['message']);
    
} catch (Exception $e) {
    error_log("User Flag API Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), [], 500);
}
