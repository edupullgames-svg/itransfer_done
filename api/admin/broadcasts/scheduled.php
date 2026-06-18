<?php
/**
 * Get Scheduled Broadcasts API
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

try {
    $stmt = $pdo->query("
        SELECT 
            sb.*,
            u.name as admin_name
        FROM scheduled_broadcasts sb
        LEFT JOIN users u ON sb.created_by = u.id
        WHERE sb.status = 'pending'
        AND sb.scheduled_at > NOW()
        ORDER BY sb.scheduled_at ASC
    ");
    $broadcasts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'broadcasts' => $broadcasts
    ]);
    
} catch (Exception $e) {
    error_log("Scheduled broadcasts error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load scheduled broadcasts']);
}
