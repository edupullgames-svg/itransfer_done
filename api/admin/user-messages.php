<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/MessageService.php';

header('Content-Type: application/json');

requireLogin();
requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$userId = $_GET['user_id'] ?? null;

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'User ID required']);
    exit;
}

try {
    $messageService = new MessageService($pdo);
    $conversations = $messageService->getConversations($userId);
    
    $totalMessages = 0;
    foreach ($conversations as $conv) {
        $messages = $messageService->getMessages($conv['conversation_id'], $userId);
        $totalMessages += count($messages);
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'total' => $totalMessages,
            'conversations' => count($conversations),
            'details' => $conversations
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch message stats',
        'error' => $e->getMessage()
    ]);
}
