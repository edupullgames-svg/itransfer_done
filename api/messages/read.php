<?php
/**
 * Mark conversation messages as read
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

$data = json_decode(file_get_contents('php://input'), true);
$conversationId = $data['conversation_id'] ?? $_GET['conversation_id'] ?? null;

if (!$conversationId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Conversation ID required']);
    exit;
}

try {
    $userId = Auth::id();
    $messageService = new MessageService($pdo);
    $messageService->markAsRead($conversationId, $userId);
    
    echo json_encode([
        'success' => true,
        'message' => 'Messages marked as read'
    ]);
    
} catch (Exception $e) {
    error_log("Mark Read API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error marking messages as read']);
}
