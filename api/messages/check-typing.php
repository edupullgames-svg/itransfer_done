<?php
/**
 * Check if other user is typing in conversation
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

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
    
    // Get other user's typing status from session
    $isTyping = false;
    
    if (isset($_SESSION['typing_status'])) {
        $currentTime = time();
        
        // Clean up expired entries
        foreach ($_SESSION['typing_status'] as $key => $expiry) {
            if ($expiry < $currentTime) {
                unset($_SESSION['typing_status'][$key]);
            }
        }
        
        // Check if other user is typing (not current user)
        foreach ($_SESSION['typing_status'] as $key => $expiry) {
            list($convId, $typingUserId) = explode('_', $key);
            
            if ($convId == $conversationId && $typingUserId != $userId && $expiry >= $currentTime) {
                $isTyping = true;
                break;
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'is_typing' => $isTyping
    ]);
    
} catch (Exception $e) {
    error_log("Check Typing API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'is_typing' => false]);
}
