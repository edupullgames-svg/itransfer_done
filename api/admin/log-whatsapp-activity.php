<?php
/**
 * Log WhatsApp Activity API
 * Tracks when admins send WhatsApp messages to users
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $userId = $data['user_id'] ?? null;
    $messageType = $data['message_type'] ?? 'general';
    $messageContent = $data['message_content'] ?? '';
    
    if (!$userId) {
        echo json_encode(['success' => false, 'message' => 'User ID required']);
        exit;
    }
    
    $adminUser = Auth::user();
    $adminId = $adminUser['id'];
    $adminName = $adminUser['name'];
    
    // Create admin note for WhatsApp activity
    $stmt = $pdo->prepare("
        INSERT INTO admin_notes 
        (user_id, admin_id, note_type, title, content, priority, status, created_at) 
        VALUES (?, ?, 'note', ?, ?, 'normal', 'active', NOW())
    ");
    
    $title = "WhatsApp Message Sent - " . ucfirst($messageType);
    $content = "Admin {$adminName} sent WhatsApp message:\n\n{$messageContent}";
    
    $stmt->execute([
        $userId,
        $adminId,
        $title,
        $content
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'WhatsApp activity logged'
    ]);
    
} catch (PDOException $e) {
    error_log("[v0] WhatsApp activity log error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
