<?php
/**
 * Set User Password API - Admin
 * Allows admin to directly set a user's password
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

header('Content-Type: application/json');

requireLogin();
$admin = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$userId = (int)($data['user_id'] ?? 0);
$password = $data['password'] ?? '';
$notifyUser = $data['notify_user'] ?? true;

if ($userId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit;
}

if (strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
    exit;
}

try {
    // Get user info
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    // Check if admin can modify this user
    $isSuperAdmin = $admin['role'] === 'super_admin';
    if (in_array($user['role'], ['admin', 'super_admin']) && !$isSuperAdmin) {
        echo json_encode(['success' => false, 'message' => 'Only super admin can modify admin passwords']);
        exit;
    }
    
    // Hash and update password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$hashedPassword, $userId]);
    
    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'SET_PASSWORD', "Admin set password for user #{$userId} ({$user['email']})");
    
    // Send email notification if requested
    if ($notifyUser) {
        try {
            $emailService = new EmailService($pdo);
            $emailService->send($user['email'], 'Your Password Has Been Updated', 'admin_alert', [
                'name' => $user['name'],
                'title' => 'Password Changed',
                'message' => 'Your password has been updated by an administrator. Your new password is: ' . $password . "\n\nPlease login and change your password immediately for security.",
                'type' => 'warning',
                'action_url' => (defined('BASE_URL') ? BASE_URL : '') . '/login'
            ]);
        } catch (Exception $e) {
            error_log("Failed to send password notification: " . $e->getMessage());
        }
    }
    
    echo json_encode(['success' => true, 'message' => 'Password updated successfully' . ($notifyUser ? '. User has been notified.' : '')]);
    
} catch (Exception $e) {
    error_log("Set password error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error updating password']);
}
