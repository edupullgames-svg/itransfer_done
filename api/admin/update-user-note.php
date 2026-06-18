<?php
// ============================================================================
// API: Update User Note
// Purpose: Update an existing admin note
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
    
    $noteId = isset($data['note_id']) ? (int)$data['note_id'] : 0;
    
    if (!$noteId) {
        throw new Exception('Note ID is required');
    }
    
    // Build update query dynamically
    $updateFields = [];
    $params = [];
    
    if (isset($data['title'])) {
        $updateFields[] = "title = ?";
        $params[] = trim($data['title']);
    }
    
    if (isset($data['content'])) {
        $updateFields[] = "content = ?";
        $params[] = trim($data['content']);
    }
    
    if (isset($data['priority'])) {
        $validPriorities = ['low', 'normal', 'high', 'urgent'];
        if (in_array($data['priority'], $validPriorities)) {
            $updateFields[] = "priority = ?";
            $params[] = $data['priority'];
        }
    }
    
    if (isset($data['follow_up_date'])) {
        $updateFields[] = "follow_up_date = ?";
        $params[] = $data['follow_up_date'];
    }
    
    if (isset($data['status'])) {
        $validStatuses = ['active', 'completed', 'cancelled'];
        if (in_array($data['status'], $validStatuses)) {
            $updateFields[] = "status = ?";
            $params[] = $data['status'];
            
            // If marking as completed, set completion info
            if ($data['status'] === 'completed') {
                $updateFields[] = "completed_at = NOW()";
                $updateFields[] = "completed_by = ?";
                $params[] = Auth::user()['id'];
            }
        }
    }
    
    if (empty($updateFields)) {
        throw new Exception('No fields to update');
    }
    
    $params[] = $noteId;
    
    $sql = "UPDATE admin_user_notes SET " . implode(", ", $updateFields) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    // Fetch updated note
    $stmt = $pdo->prepare("
        SELECT 
            n.*,
            u.name as admin_name,
            cu.name as completed_by_name
        FROM admin_user_notes n
        LEFT JOIN users u ON n.admin_id = u.id
        LEFT JOIN users cu ON n.completed_by = cu.id
        WHERE n.id = ?
    ");
    $stmt->execute([$noteId]);
    $note = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => 'Note updated successfully',
        'data' => $note
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update note: ' . $e->getMessage()
    ]);
}
