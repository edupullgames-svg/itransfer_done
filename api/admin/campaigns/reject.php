<?php
// POST /api/admin/campaigns/reject - Reject campaign with reason
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$campaignId = $data['id'] ?? null;
$reason = $data['reason'] ?? 'Campaign does not meet our guidelines';

if (!$campaignId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Campaign ID required']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Update campaign status
    $stmt = $pdo->prepare("
        UPDATE adverts 
        SET status = 'rejected',
            moderation_status = 'rejected',
            moderated_by = ?,
            moderated_at = NOW(),
            moderation_reason = ?
        WHERE id = ?
    ");
    $stmt->execute([$currentUser['id'], $reason, $campaignId]);

    // Update invoice status
    $stmt = $pdo->prepare("UPDATE invoices SET status = 'cancelled' WHERE advert_id = ?");
    $stmt->execute([$campaignId]);

    $pdo->commit();

    // Send rejection notification email (optional)
    try {
        $stmt = $pdo->prepare("SELECT a.*, u.email, u.name FROM adverts a JOIN users u ON a.created_by = u.id WHERE a.id = ?");
        $stmt->execute([$campaignId]);
        $campaign = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($campaign) {
            require_once __DIR__ . '/../../../includes/EmailService.php';
            $emailService = new EmailService($pdo);
            // You can add rejection email template here
        }
    } catch (Exception $e) {
        error_log("Failed to send rejection email: " . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'message' => 'Campaign rejected successfully'
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Campaign rejection error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to reject campaign']);
}
?>
