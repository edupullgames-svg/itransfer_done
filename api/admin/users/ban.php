<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

header('Content-Type: application/json');

requireLogin();
$admin = requireAdminAccess();

$data = json_decode(file_get_contents('php://input'), true);
$userId = (int)($data['user_id'] ?? 0);
$reason = $data['reason'] ?? 'Violation of platform terms';

if ($userId === 0) {
    jsonResponse(false, 'Invalid user ID');
}

try {
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(false, 'User not found');
    }
    
    if ($user['status'] === 'banned') {
        jsonResponse(false, 'User is already banned');
    }
    
    if (in_array($user['role'], ['admin', 'super_admin']) && $admin['role'] !== 'super_admin') {
        jsonResponse(false, 'Only super admin can ban admin users');
    }

    $stmt = $pdo->prepare("UPDATE users SET status = 'banned', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$userId]);

    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'BAN_USER', "Banned user: {$user['name']} ({$user['email']}) - Reason: {$reason}");
    
    try {
        $emailService = new EmailService($pdo);
        $emailService->send($user['email'], 'Account Suspended', 'account_banned', [
            'name' => $user['name'],
            'reason' => $reason,
            'support_email' => 'support@itransfernamibia.com'
        ]);
    } catch (Exception $e) {
        error_log("Ban email failed: " . $e->getMessage());
    }

    jsonResponse(true, 'User banned successfully');

} catch (Exception $e) {
    error_log("Ban user error: " . $e->getMessage());
    jsonResponse(false, 'Error banning user');
}
?>
