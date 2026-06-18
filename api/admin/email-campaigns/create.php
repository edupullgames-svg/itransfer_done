<?php
/**
 * Create Email Campaign API
 * Create and send bulk email campaigns
 */
header('Content-Type: application/json');

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        if (http_response_code() === 200) {
            http_response_code(500);
        }
        echo json_encode([
            'success' => false,
            'message' => 'Server error: ' . $error['message'],
            'file' => basename($error['file']),
            'line' => $error['line'],
            'debug' => 'Check server logs for full details'
        ]);
        exit;
    }
});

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
$name = $data['name'] ?? null;
$subject = $data['subject'] ?? null;
$content = $data['content'] ?? null;
$targetAudience = $data['target_audience'] ?? 'all';

if (!$name || !$subject || !$content) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Name, subject, and content are required']);
    exit;
}

$adminId = Auth::id();

try {
    $pdo->beginTransaction();
    
    // Create campaign
    $stmt = $pdo->prepare("
        INSERT INTO email_campaigns (name, subject, content, target_audience, status, created_by, created_at)
        VALUES (?, ?, ?, ?, 'sending', ?, NOW())
    ");
    $stmt->execute([$name, $subject, $content, $targetAudience, $adminId]);
    $campaignId = $pdo->lastInsertId();
    
    // Get target users
    $whereClause = "WHERE 1=1";
    $params = [];
    
    switch ($targetAudience) {
        case 'premium':
            $whereClause .= " AND subscription_plan = ?";
            $params[] = 'premium';
            break;
        case 'standard':
            $whereClause .= " AND subscription_plan = ?";
            $params[] = 'standard';
            break;
        case 'free':
            $whereClause .= " AND (subscription_plan = 'free' OR subscription_plan IS NULL)";
            break;
        case 'active_transfers':
            $whereClause .= " AND id IN (SELECT DISTINCT user_id FROM transfer_requests WHERE status = 'active')";
            break;
    }
    
    $stmt = $pdo->prepare("SELECT id, name, email FROM users $whereClause AND approval_status = 'approved'");
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
    $emailService = new EmailService($pdo);
    $sentCount = 0;
    
    // Send emails and create recipients
    foreach ($users as $user) {
        // Replace placeholders
        $personalizedContent = str_replace(
            ['{{name}}', '{{email}}'],
            [$user['name'], $user['email']],
            $content
        );
        
        // Create recipient record
        $stmt = $pdo->prepare("
            INSERT INTO email_recipients (campaign_id, user_id, email, status, created_at)
            VALUES (?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$campaignId, $user['id'], $user['email']]);
        $recipientId = $pdo->lastInsertId();
        
        // Send email
        try {
            $sent = $emailService->sendRaw($user['email'], $subject, $personalizedContent);
            
            if ($sent) {
                $stmt = $pdo->prepare("UPDATE email_recipients SET status = 'sent', sent_at = NOW() WHERE id = ?");
                $stmt->execute([$recipientId]);
                $sentCount++;
            }
        } catch (Exception $e) {
            error_log("Email send error for {$user['email']}: " . $e->getMessage());
        }
    }
    
    // Update campaign status
    $stmt = $pdo->prepare("UPDATE email_campaigns SET status = 'sent', sent_at = NOW() WHERE id = ?");
    $stmt->execute([$campaignId]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "Campaign created and sent to {$sentCount} users",
        'campaign_id' => $campaignId,
        'sent_count' => $sentCount,
        'total_recipients' => count($users)
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Email campaign error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
