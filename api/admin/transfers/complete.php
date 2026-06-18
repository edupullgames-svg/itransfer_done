<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';

requireLogin();
$admin = requireAdminAccess();

$data = json_decode(file_get_contents('php://input'), true);
$transferId = (int)($data['transfer_id'] ?? 0);

if ($transferId === 0) {
    jsonResponse(false, 'Invalid transfer ID');
}

try {
    $stmt = $pdo->prepare("SELECT id, reference FROM transfer_requests WHERE id = ?");
    $stmt->execute([$transferId]);
    $transfer = $stmt->fetch();

    if (!$transfer) {
        jsonResponse(false, 'Transfer not found');
    }

    $stmt = $pdo->prepare("
        UPDATE transfer_requests 
        SET status = 'completed', completed_at = NOW(), completed_by = ? 
        WHERE id = ?
    ");
    $stmt->execute([$admin['id'], $transferId]);

    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'COMPLETE_TRANSFER', "Completed transfer {$transfer['reference']}");

    jsonResponse(true, 'Transfer completed successfully');

} catch (Exception $e) {
    error_log("Complete transfer error: " . $e->getMessage());
    jsonResponse(false, 'Error completing transfer');
}
?>
