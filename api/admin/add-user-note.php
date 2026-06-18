<?php
// ============================================================================
// API: Add User Note
// Purpose: Create a new admin note for a user
// ============================================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// Check authentication
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

// Check admin authorization
if (!in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Admin access required']);
    exit;
}

try {
    global $pdo;
    
    // Get JSON input
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception('Invalid JSON data');
    }
    
    // Validate required fields
    $userId = isset($data['user_id']) ? (int)$data['user_id'] : 0;
    $noteType = isset($data['note_type']) ? $data['note_type'] : 'note';
    $content = isset($data['content']) ? trim($data['content']) : '';
    
    if (!$userId) {
        throw new Exception('User ID is required');
    }
    
    if (!$content) {
        throw new Exception('Note content is required');
    }
    
    // Validate note type
    $validTypes = ['note', 'reminder', 'todo', 'follow_up'];
    if (!in_array($noteType, $validTypes)) {
        throw new Exception('Invalid note type');
    }
    
    // Validate priority
    $priority = isset($data['priority']) ? $data['priority'] : 'normal';
    $validPriorities = ['low', 'normal', 'high', 'urgent'];
    if (!in_array($priority, $validPriorities)) {
        $priority = 'normal';
    }
    
    // Optional fields
    $title = isset($data['title']) ? trim($data['title']) : null;
    $followUpDate = isset($data['follow_up_date']) ? $data['follow_up_date'] : null;
    
    // Insert note
    $stmt = $pdo->prepare("
        INSERT INTO admin_user_notes (
            user_id, admin_id, note_type, title, content, 
            priority, status, follow_up_date
        ) VALUES (?, ?, ?, ?, ?, ?, 'active', ?)
    ");
    
    $stmt->execute([
        $userId,
        Auth::user()['id'],
        $noteType,
        $title,
        $content,
        $priority,
        $followUpDate
    ]);
    
    $noteId = $pdo->lastInsertId();
    
    // Fetch the created note with admin info
    $stmt = $pdo->prepare("
        SELECT 
            n.*,
            u.name as admin_name
        FROM admin_user_notes n
        LEFT JOIN users u ON n.admin_id = u.id
        WHERE n.id = ?
    ");
    $stmt->execute([$noteId]);
    $note = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => 'Note added successfully',
        'data' => $note
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to add note: ' . $e->getMessage()
    ]);
}
