<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';

requireLogin();
$admin = requireAdminAccess();

$data = json_decode(file_get_contents('php://input'), true);
$userId = (int)($data['user_id'] ?? 0);
$reason = $data['reason'] ?? 'Account did not meet requirements';

if ($userId === 0) {
    jsonResponse(false, 'Invalid user ID');
}

try {
    $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(false, 'User not found');
    }

    $stmt = $pdo->prepare("
        UPDATE users 
        SET approval_status = 'rejected', status = 'banned', approved_by = ? 
        WHERE id = ?
    ");
    $stmt->execute([$admin['id'], $userId]);

    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'REJECT_USER', "Rejected user: {$user['name']} - Reason: {$reason}");

    // Send email notification
    require_once __DIR__ . '/../../../includes/EmailService.php';
    $emailService = new EmailService($pdo);
    try {
        $emailService->send($user['email'], 'Registration Not Approved', 'registration_rejected', [
            'name' => $user['name'],
            'reason' => $reason,
            'rejection_date' => date('F j, Y'),
            'support_email' => 'support@itransfernamibia.com'
        ]);
    } catch (Exception $e) {
        error_log("Rejection email failed: " . $e->getMessage());
    }

    jsonResponse(true, 'User rejected successfully');

} catch (Exception $e) {
    error_log("Reject user error: " . $e->getMessage());
    jsonResponse(false, 'Error rejecting user: ' . $e->getMessage());
}
?>
