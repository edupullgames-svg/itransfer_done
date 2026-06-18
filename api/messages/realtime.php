<?php
/**
 * Real-time Messages API
 * New file for real-time message polling
 */
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
ob_start();

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

ob_clean();

if (!Auth::check()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();
$conversationId = $_GET['conversation_id'] ?? null;
$lastMessageId = $_GET['last_id'] ?? 0;

if (!$conversationId) {
    echo json_encode(['success' => false, 'message' => 'Conversation ID required']);
    exit;
}

try {
    // Get new messages since last ID
    $stmt = $pdo->prepare("
        SELECT m.*, u.name as sender_name, u.profile_picture_url as sender_avatar, u.gender as sender_gender
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.conversation_id = ? AND m.id > ?
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$conversationId, $lastMessageId]);
    $newMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Mark messages as read
    if (!empty($newMessages)) {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND receiver_id = ? AND is_read = 0");
        $stmt->execute([$conversationId, $userId]);
    }
    
    // Get unread count for other conversations
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0 AND conversation_id != ?");
    $stmt->execute([$userId, $conversationId]);
    $otherUnread = $stmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'messages' => $newMessages,
        'other_unread' => (int)$otherUnread
    ]);
    
} catch (Exception $e) {
    error_log("Realtime messages error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
