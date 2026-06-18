<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';

header('Content-Type: application/json');

requireLogin();
$admin = requireAdminAccess();

$data = json_decode(file_get_contents('php://input'), true);
$transferId = (int)($data['transfer_id'] ?? 0);
$reason = $data['reason'] ?? 'No reason provided';

if ($transferId === 0) {
    jsonResponse(false, 'Invalid transfer ID');
}

try {
    $stmt = $pdo->prepare("SELECT tr.id, tr.user_id, tr.status, u.name, u.email FROM transfer_requests tr LEFT JOIN users u ON tr.user_id = u.id WHERE tr.id = ?");
    $stmt->execute([$transferId]);
    $transfer = $stmt->fetch();

    if (!$transfer) {
        jsonResponse(false, 'Transfer not found');
    }
    
    if ($transfer['status'] === 'cancelled') {
        jsonResponse(false, 'Transfer is already cancelled');
    }

    $stmt = $pdo->prepare("
        UPDATE transfer_requests 
        SET status = 'cancelled', notes = CONCAT(IFNULL(notes, ''), '\n[Admin cancelled: ', ?, ']'), updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$reason, $transferId]);
    
    if ($transfer['user_id']) {
        $notificationService = new NotificationService($pdo);
        $notificationService->createUserNotification(
            $transfer['user_id'],
            'Transfer Request Cancelled',
            "Your transfer request #$transferId has been cancelled by an administrator. Reason: $reason",
            'transfer',
            null
        );
    }

    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'CANCEL_TRANSFER', "Cancelled transfer #{$transferId} - Reason: {$reason}");

    jsonResponse(true, 'Transfer cancelled successfully');

} catch (Exception $e) {
    error_log("Cancel transfer error: " . $e->getMessage());
    jsonResponse(false, 'Error cancelling transfer');
}
?>
