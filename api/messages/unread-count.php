<?php
/**
 * Get unread message count for current user
 * Used for notification badges
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/MessageService.php';

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized', 'count' => 0]);
    exit;
}

try {
    $userId = Auth::id();
    $messageService = new MessageService($pdo);
    $count = $messageService->getUnreadCount($userId);
    
    echo json_encode([
        'success' => true,
        'count' => (int)$count
    ]);
    
} catch (Exception $e) {
    error_log("Unread Count API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error', 'count' => 0]);
}
