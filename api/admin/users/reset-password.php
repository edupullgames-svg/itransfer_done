<?php
/**
 * Reset Password API - Admin
 * Sends a password reset email to the user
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

if ($userId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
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
    
    // Generate reset token
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    // Store token
    $stmt = $pdo->prepare("
        INSERT INTO password_resets (email, token, expires_at, created_at)
        VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE token = VALUES(token), expires_at = VALUES(expires_at), created_at = NOW()
    ");
    $stmt->execute([$user['email'], $token, $expires]);
    
    // Send email
    $resetUrl = BASE_URL . "/reset-password.php?token=" . $token;
    
    $emailService = new EmailService($pdo);
    $sent = $emailService->send($user['email'], 'Password Reset Request', 'password_reset', [
        'name' => $user['name'],
        'reset_url' => $resetUrl,
        'expires' => '1 hour'
    ]);
    
    if (!$sent) {
        throw new Exception('Failed to send email');
    }
    
    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'RESET_PASSWORD', "Sent password reset to user #{$userId} ({$user['email']})");
    
    echo json_encode(['success' => true, 'message' => 'Password reset email sent successfully']);
    
} catch (Exception $e) {
    error_log("Reset password error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error sending reset email: ' . $e->getMessage()]);
}
