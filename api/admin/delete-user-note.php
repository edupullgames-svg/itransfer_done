<?php
// ============================================================================
// API: Delete User Note
// Purpose: Delete an admin note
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
    
    $noteId = isset($_GET['note_id']) ? (int)$_GET['note_id'] : 0;
    
    if (!$noteId) {
        throw new Exception('Note ID is required');
    }
    
    $stmt = $pdo->prepare("DELETE FROM admin_user_notes WHERE id = ?");
    $stmt->execute([$noteId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Note deleted successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete note: ' . $e->getMessage()
    ]);
}
