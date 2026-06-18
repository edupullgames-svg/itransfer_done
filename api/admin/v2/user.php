<?php
/**
 * User Management API v2
 * RESTful endpoint for user CRUD operations
 * Methods: GET, PATCH
 */

require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

try {
    $admin = requireAdminAccess();
    $userService = new UserManagementService($pdo);
    
    $method = $_SERVER['REQUEST_METHOD'];
    $userId = $_GET['id'] ?? $_GET['user_id'] ?? null;
    
    if (!$userId) {
        jsonResponse(false, 'User ID required', [], 400);
    }
    
    switch ($method) {
        case 'GET':
            // Get complete user details
            $user = $userService->getUserDetails($userId);
            
            if (!$user) {
                jsonResponse(false, 'User not found', [], 404);
            }
            
            jsonResponse(true, 'User fetched successfully', ['data' => $user]);
            break;
            
        case 'PATCH':
            // Update user profile
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data) {
                jsonResponse(false, 'Invalid request data', [], 400);
            }
            
            $result = $userService->updateUserProfile($userId, $data, $admin['id']);
            jsonResponse(true, $result['message'], ['user_id' => $userId]);
            break;
            
        default:
            jsonResponse(false, 'Method not allowed', [], 405);
    }
    
} catch (Exception $e) {
    error_log("User API Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    jsonResponse(false, 'Failed to process request: ' . $e->getMessage(), [], 500);
}
