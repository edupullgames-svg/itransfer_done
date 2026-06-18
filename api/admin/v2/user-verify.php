<?php
/**
 * User Verification API
 * Verify user email/identity
 * Method: POST
 */

require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $admin = requireAdminAccess();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed', [], 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = $data['user_id'] ?? null;
    
    if (!$userId) {
        jsonResponse(false, 'User ID required', [], 400);
    }
    
    // Update user verification status
    $stmt = $pdo->prepare("
        UPDATE users 
        SET is_verified = 1, 
            email_verified_at = NOW(),
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$userId]);
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity_log (admin_id, action, details, created_at)
        VALUES (?, 'user_verified', ?, NOW())
    ");
    $stmt->execute([
        $admin['id'],
        json_encode(['user_id' => $userId, 'verified_by' => $admin['username']])
    ]);
    
    jsonResponse(true, 'User verified successfully');
    
} catch (Exception $e) {
    error_log("User Verify API Error: " . $e->getMessage());
    jsonResponse(false, 'Failed to verify user: ' . $e->getMessage(), [], 500);
}
