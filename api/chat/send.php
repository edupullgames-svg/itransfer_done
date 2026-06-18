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
    // Get POST data
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['receiver_id']) || !isset($data['content'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    $receiver_id = (int)$data['receiver_id'];
    $content = trim($data['content']);
    
    if (empty($content)) {
        echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
        exit;
    }
    
    // Generate conversation_id (consistent for both users)
    $conversation_id = $user_id < $receiver_id ? "{$user_id}-{$receiver_id}" : "{$receiver_id}-{$user_id}";
    
    // Insert message
    $stmt = $pdo->prepare("
        INSERT INTO messages (sender_id, receiver_id, conversation_id, content, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([$user_id, $receiver_id, $conversation_id, $content]);
    $message_id = $pdo->lastInsertId();
    
    // Create notification for receiver
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, type, created_at)
        VALUES (?, 'New Message', ?, 'info', NOW())
    ");
    
    $sender_name = Auth::user()['name'];
    $notification_msg = "You have a new message from {$sender_name}";
    $stmt->execute([$receiver_id, $notification_msg]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Message sent successfully',
        'data' => [
            'id' => $message_id,
            'conversation_id' => $conversation_id,
            'created_at' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Chat send error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
