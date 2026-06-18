<?php
/**
 * Campaign Moderation API
 * Approve or reject campaigns with notification
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$campaignId = $data['campaign_id'] ?? $data['id'] ?? $_GET['id'] ?? null;
$action = $data['action'] ?? 'approve';
$reason = $data['reason'] ?? null;

if (!$campaignId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Campaign ID required']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT a.*, u.email as user_email, u.name as user_name FROM adverts a LEFT JOIN users u ON a.user_id = u.id OR a.created_by = u.id WHERE a.id = ?");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$campaign) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Campaign not found']);
        exit;
    }

    $pdo->beginTransaction();

    if ($action === 'approve') {
        $stmt = $pdo->prepare("
            UPDATE adverts 
            SET status = 'active',
                moderation_status = 'approved',
                moderated_by = ?,
                moderated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$currentUser['id'], $campaignId]);

        $stmt = $pdo->prepare("UPDATE invoices SET status = 'paid', paid_at = NOW() WHERE advert_id = ?");
        $stmt->execute([$campaignId]);

        $message = 'Campaign approved and activated';
        
        $notifyEmail = $campaign['contact_email'] ?? $campaign['user_email'];
        if ($notifyEmail) {
            try {
                $emailService = new EmailService();
                $emailService->sendGenericNotification(
                    $notifyEmail,
                    'Your Campaign Has Been Approved!',
                    "<p>Great news! Your advertisement campaign <strong>\"" . htmlspecialchars($campaign['title']) . "\"</strong> has been approved and is now live.</p>
                    <p><strong>Campaign Details:</strong></p>
                    <ul>
                        <li>Duration: {$campaign['duration_days']} days</li>
                        <li>Start Date: " . date('M j, Y', strtotime($campaign['start_date'])) . "</li>
                        <li>End Date: " . date('M j, Y', strtotime($campaign['end_date'])) . "</li>
                    </ul>
                    <p>Your ad is now visible to users on iTransfer Namibia.</p>"
                );
            } catch (Exception $e) {
                error_log("Failed to send approval email: " . $e->getMessage());
            }
        }
    } else {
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

        $stmt = $pdo->prepare("UPDATE invoices SET status = 'cancelled' WHERE advert_id = ?");
        $stmt->execute([$campaignId]);

        $message = 'Campaign rejected';
        
        $notifyEmail = $campaign['contact_email'] ?? $campaign['user_email'];
        if ($notifyEmail) {
            try {
                $emailService = new EmailService();
                $emailService->sendGenericNotification(
                    $notifyEmail,
                    'Campaign Review Update',
                    "<p>Your advertisement campaign <strong>\"" . htmlspecialchars($campaign['title']) . "\"</strong> was not approved.</p>
                    <p><strong>Reason:</strong> " . htmlspecialchars($reason ?? 'Does not meet guidelines') . "</p>
                    <p>Please review your campaign materials and submit again, or contact support for assistance.</p>"
                );
            } catch (Exception $e) {
                error_log("Failed to send rejection email: " . $e->getMessage());
            }
        }
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => $message
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Campaign moderation error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Moderation failed: ' . $e->getMessage()]);
}
