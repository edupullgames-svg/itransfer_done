<?php
/**
 * Admin Send Campaign API
 * Queues emails for a campaign
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $campaignId = $data['campaign_id'] ?? null;
    
    if (!$campaignId) {
        throw new Exception('Campaign ID is required');
    }
    
    // Get campaign details
    $stmt = $pdo->prepare("SELECT * FROM email_campaigns WHERE id = ?");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$campaign) {
        throw new Exception('Campaign not found');
    }
    
    // Get target users based on segment
    $userSql = "SELECT id, email, name FROM users WHERE status = 'active'";
    
    switch ($campaign['target_segment']) {
        case 'all':
            // All active users
            break;
        case 'teachers':
            $userSql .= " AND role = 'teacher'";
            break;
        case 'premium':
            $userSql .= " AND selected_package = 'premium'";
            break;
        case 'free':
            $userSql .= " AND selected_package = 'free'";
            break;
        default:
            break;
    }
    
    $stmt = $pdo->query($userSql);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Queue emails
    $queued = 0;
    $stmt = $pdo->prepare("
        INSERT INTO email_queue (campaign_id, user_id, recipient_email, recipient_name, subject, body, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    foreach ($users as $user) {
        // Personalize content
        $body = str_replace(
            ['{{name}}', '{{email}}'],
            [$user['name'], $user['email']],
            $campaign['body_html']
        );
        
        $stmt->execute([
            $campaignId,
            $user['id'],
            $user['email'],
            $user['name'],
            $campaign['subject'],
            $body
        ]);
        $queued++;
    }
    
    // Update campaign sent count
    $stmt = $pdo->prepare("UPDATE email_campaigns SET sent_count = sent_count + ?, last_sent_at = NOW() WHERE id = ?");
    $stmt->execute([$queued, $campaignId]);
    
    echo json_encode([
        'success' => true,
        'message' => "$queued emails queued for sending",
        'queued' => $queued
    ]);
    
} catch (Exception $e) {
    error_log("Send campaign error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
