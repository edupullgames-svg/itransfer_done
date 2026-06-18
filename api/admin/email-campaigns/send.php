<?php
/**
 * Send/Resend Email Campaign
 * Queues emails for a draft campaign
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$campaignId = $data['campaign_id'] ?? null;

if (!$campaignId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Campaign ID is required']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Get campaign
    $stmt = $pdo->prepare("SELECT * FROM email_campaigns WHERE id = ?");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch();
    
    if (!$campaign) {
        throw new Exception('Campaign not found');
    }
    
    if ($campaign['status'] === 'sent') {
        throw new Exception('Campaign has already been sent');
    }
    
    // Update campaign status to sending
    $stmt = $pdo->prepare("UPDATE email_campaigns SET status = 'sending' WHERE id = ?");
    $stmt->execute([$campaignId]);
    
    // Get recipients
    $stmt = $pdo->prepare("
        SELECT * FROM email_recipients 
        WHERE campaign_id = ? AND status = 'pending'
    ");
    $stmt->execute([$campaignId]);
    $recipients = $stmt->fetchAll();
    
    $emailService = new EmailService($pdo);
    $sentCount = 0;
    
    foreach ($recipients as $recipient) {
        // Replace placeholders in content
        $personalizedContent = str_replace(
            ['{{name}}', '{{email}}'],
            [$recipient['email'], $recipient['email']], // Use email as name fallback
            $campaign['content']
        );
        
        // Try to send
        $sent = $emailService->sendRaw($recipient['email'], $campaign['subject'], $personalizedContent);
        
        if ($sent) {
            $stmt = $pdo->prepare("UPDATE email_recipients SET status = 'sent', sent_at = NOW() WHERE id = ?");
            $stmt->execute([$recipient['id']]);
            $sentCount++;
        } else {
            $stmt = $pdo->prepare("UPDATE email_recipients SET status = 'failed' WHERE id = ?");
            $stmt->execute([$recipient['id']]);
        }
    }
    
    // Update campaign status
    $stmt = $pdo->prepare("UPDATE email_campaigns SET status = 'sent', sent_at = NOW() WHERE id = ?");
    $stmt->execute([$campaignId]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "Campaign sent to {$sentCount} recipients",
        'sent_count' => $sentCount,
        'total_recipients' => count($recipients)
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Campaign send error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
