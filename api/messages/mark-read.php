<?php
/**
 * Mark messages as read in a conversation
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

if (!$conversationId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Conversation ID required']);
    exit;
}

try {
    $userId = Auth::id();
    
    // Mark all messages in this conversation as read for current user
    $stmt = $pdo->prepare("
        UPDATE messages 
        SET is_read = 1, read_at = NOW()
        WHERE conversation_id = ? 
        AND receiver_id = ? 
        AND is_read = 0
    ");
    
    $stmt->execute([$conversationId, $userId]);
    $updatedCount = $stmt->rowCount();
    
    echo json_encode([
        'success' => true,
        'message' => 'Messages marked as read',
        'updated_count' => $updatedCount
    ]);
    
} catch (Exception $e) {
    error_log("Mark Read API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error marking messages as read']);
}
