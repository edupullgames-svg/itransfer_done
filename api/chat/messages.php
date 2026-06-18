<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// Ensure user is authenticated
if (!Auth::check()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = Auth::user()['id'];

try {
    $other_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
    
    if (!$other_user_id) {
        echo json_encode(['success' => false, 'message' => 'Missing user_id parameter']);
        exit;
    }
    
    // Generate conversation_id
    $conversation_id = $user_id < $other_user_id ? "{$user_id}-{$other_user_id}" : "{$other_user_id}-{$user_id}";
    
    $stmt = $pdo->prepare("
        SELECT 
            m.id,
            m.sender_id,
            m.receiver_id,
            m.content,
            m.is_read,
            m.created_at,
            u.name as sender_name,
            COALESCE(u.profile_picture_url, u.avatar_url) as sender_picture
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.conversation_id = ?
        ORDER BY m.created_at ASC
    ");
    
    $stmt->execute([$conversation_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Mark messages as read
    $pdo->prepare("
        UPDATE messages 
        SET is_read = 1 
        WHERE conversation_id = ? AND receiver_id = ? AND is_read = 0
    ")->execute([$conversation_id, $user_id]);
    
    echo json_encode([
        'success' => true,
        'data' => $messages
    ]);
    
} catch (PDOException $e) {
    error_log("Chat messages error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
