<?php
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $user_id = $_SESSION['user_id'];
    
    // Count unread notifications
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $notifCount = $stmt->fetchColumn();
    
    // Count unread messages (if chat table exists)
    $msgCount = 0;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        $msgCount = $stmt->fetchColumn();
    } catch (Exception $e) {
        // Chat table might not exist yet
    }
    
    echo json_encode([
        'success' => true, 
        'count' => $notifCount + $msgCount,
        'notifications' => $notifCount,
        'messages' => $msgCount
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
