<?php
// ============================================================================
// API: Get User Notes
// Purpose: Fetch all admin notes for a specific user with filtering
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
    
    // Get parameters
    $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    $noteType = isset($_GET['type']) ? $_GET['type'] : 'all';
    $status = isset($_GET['status']) ? $_GET['status'] : 'all';
    
    if (!$userId) {
        throw new Exception('User ID is required');
    }
    
    // Build query with filters
    $sql = "
        SELECT 
            n.id,
            n.user_id,
            n.admin_id,
            n.note_type,
            n.title,
            n.content,
            n.priority,
            n.status,
            n.follow_up_date,
            n.completed_at,
            n.completed_by,
            n.created_at,
            n.updated_at,
            u.name as admin_name,
            cu.name as completed_by_name
        FROM admin_user_notes n
        LEFT JOIN users u ON n.admin_id = u.id
        LEFT JOIN users cu ON n.completed_by = cu.id
        WHERE n.user_id = ?
    ";
    
    $params = [$userId];
    
    // Add type filter
    if ($noteType !== 'all') {
        $sql .= " AND n.note_type = ?";
        $params[] = $noteType;
    }
    
    // Add status filter
    if ($status !== 'all') {
        $sql .= " AND n.status = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY n.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get counts by type and status
    $countStmt = $pdo->prepare("
        SELECT 
            note_type,
            status,
            COUNT(*) as count
        FROM admin_user_notes
        WHERE user_id = ?
        GROUP BY note_type, status
    ");
    $countStmt->execute([$userId]);
    $counts = $countStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'notes' => $notes,
            'counts' => $counts,
            'total' => count($notes)
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch notes: ' . $e->getMessage()
    ]);
}
