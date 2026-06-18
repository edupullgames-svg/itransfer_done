<?php
/**
 * Send a message to another user with DAILY LIMIT ENFORCEMENT
 * Creates or uses existing conversation
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/MessageService.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$receiverId = $data['receiver_id'] ?? null;
$content = trim($data['content'] ?? '');

if (!$receiverId || empty($content)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Receiver ID and message content required']);
    exit;
}

try {
    $userId = Auth::id();
    
    // Can't message yourself
    if ($receiverId == $userId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Cannot send message to yourself']);
        exit;
    }
    
    $messagePermission = PlanHelper::canSendMessage($pdo, $userId);
    
    if (!$messagePermission['can_send']) {
        echo json_encode([
            'success' => false,
            'message' => $messagePermission['reason'],
            'limit_reached' => true,
            'upgrade_required' => $messagePermission['upgrade_required'],
            'upgrade_url' => $messagePermission['upgrade_url'],
            'messages_sent_today' => $messagePermission['messages_sent_today'],
            'messages_limit' => $messagePermission['messages_limit'],
            'messages_remaining' => $messagePermission['messages_remaining']
        ]);
        exit;
    }
    
    $messageService = new MessageService($pdo);
    
    // Verify receiver exists
    if (!$messageService->userExists($receiverId)) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Recipient not found']);
        exit;
    }
    
    $result = $messageService->sendMessage($userId, $receiverId, $content);
    
    if ($result['success']) {
        PlanHelper::trackMessageSent($pdo, $userId);
        
        // Create notification for receiver
        try {
            $senderName = Auth::user()['name'] ?? 'Someone';
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, link, created_at)
                VALUES (?, 'New Message', ?, 'message', ?, NOW())
            ");
            $notificationMessage = $senderName . ' sent you a message';
            $chatLink = BASE_PATH . '/dashboard/chat?user_id=' . $userId;
            $stmt->execute([$receiverId, $notificationMessage, $chatLink]);
        } catch (Exception $e) {
            error_log("Notification insert error: " . $e->getMessage());
        }
        
        $usageStats = PlanHelper::getUserUsageStats($pdo, $userId);
        
        echo json_encode([
            'success' => true,
            'message' => 'Message sent successfully',
            'message_id' => $result['message_id'],
            'conversation_id' => $result['conversation_id'],
            'usage_stats' => $usageStats,
            'messages_remaining' => $messagePermission['messages_remaining'] - 1
        ]);
    } else {
        throw new Exception($result['error'] ?? 'Failed to send message');
    }
    
} catch (Exception $e) {
    error_log("Send Message API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error sending message']);
}
