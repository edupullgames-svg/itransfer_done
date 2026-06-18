<?php
/**
 * Track typing status for real-time typing indicators
 * Uses session-based temporary storage
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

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
$conversationId = $data['conversation_id'] ?? null;
$isTyping = $data['is_typing'] ?? false;

if (!$conversationId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Conversation ID required']);
    exit;
}

try {
    $userId = Auth::id();
    
    // Store typing status in session with 3-second expiry
    if (!isset($_SESSION['typing_status'])) {
        $_SESSION['typing_status'] = [];
    }
    
    $key = $conversationId . '_' . $userId;
    
    if ($isTyping) {
        $_SESSION['typing_status'][$key] = time() + 3; // Expires in 3 seconds
    } else {
        unset($_SESSION['typing_status'][$key]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Typing status updated'
    ]);
    
} catch (Exception $e) {
    error_log("Typing Status API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error updating typing status']);
}
