<?php
/**
 * Set User Password Manually API
 * Allows admin to set a new password for user directly
 * Method: POST
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/UserManagementService.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $admin = requireAdminAccess();
    $userService = new UserManagementService($pdo);
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed', [], 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $userId = $data['user_id'] ?? null;
    $newPassword = $data['new_password'] ?? null;
    
    if (!$userId || !$newPassword) {
        jsonResponse(false, 'User ID and new password required', [], 400);
    }
    
    if (strlen($newPassword) < 8) {
        jsonResponse(false, 'Password must be at least 8 characters', [], 400);
    }
    
    // Hash the new password
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    // Update user password
    $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$hashedPassword, $userId]);
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity_log (admin_id, action, details, created_at)
        VALUES (?, 'password_changed', ?, NOW())
    ");
    $stmt->execute([
        $admin['id'],
        json_encode(['user_id' => $userId, 'changed_by' => 'admin'])
    ]);
    
    jsonResponse(true, 'Password updated successfully');
    
} catch (Exception $e) {
    error_log("Set Password API Error: " . $e->getMessage());
    jsonResponse(false, 'Failed to update password: ' . $e->getMessage(), [], 500);
}
