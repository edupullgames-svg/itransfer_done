<?php
/**
 * Get messages for a specific conversation
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/MessageService.php';

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$conversationId = $_GET['conversation_id'] ?? null;

if (!$conversationId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Conversation ID required']);
    exit;
}

try {
    $userId = Auth::id();
    $messageService = new MessageService($pdo);
    $messages = $messageService->getMessages($conversationId, $userId);
    
    // Mark messages as read
    $messageService->markAsRead($conversationId, $userId);
    
    // Add sender avatar to each message
    foreach ($messages as &$msg) {
        $stmt = $pdo->prepare("
            SELECT 
                p.profile_picture_url,
                u.gender
            FROM users u
            LEFT JOIN profiles p ON u.id = p.user_id
            WHERE u.id = ?
        ");
        $stmt->execute([$msg['sender_id']]);
        $profile = $stmt->fetch();
        
        if ($profile && !empty($profile['profile_picture_url'])) {
            $msg['sender_avatar'] = $profile['profile_picture_url'];
        } else {
            $gender = strtolower($profile['gender'] ?? 'male');
            $msg['sender_avatar'] = BASE_PATH . '/assets/images/avatars/' . $gender . '.webp';
        }
        
        $msg['is_mine'] = ($msg['sender_id'] == $userId);
    }
    
    echo json_encode([
        'success' => true,
        'messages' => $messages
    ]);
    
} catch (Exception $e) {
    error_log("Messages List API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error loading messages']);
}
