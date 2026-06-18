<?php
/**
 * User Activity Log API
 * Fetch comprehensive user activity history
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

$userId = $_GET['user_id'] ?? null;

if (!$userId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit;
}

try {
    // Get user activity logs
    $stmt = $pdo->prepare("
        SELECT 
            al.*,
            u.name as user_name
        FROM activity_logs al
        LEFT JOIN users u ON al.user_id = u.id
        WHERE al.user_id = ?
        ORDER BY al.created_at DESC
        LIMIT 100
    ");
    $stmt->execute([$userId]);
    $activities = $stmt->fetchAll();
    
    // Get transfer history
    $stmt = $pdo->prepare("
        SELECT 
            tr.*,
            s1.name as current_school,
            s2.name as desired_school,
            r1.name as current_region,
            r2.name as desired_region
        FROM transfer_requests tr
        LEFT JOIN schools s1 ON tr.current_school_id = s1.id
        LEFT JOIN schools s2 ON tr.desired_school_id = s2.id
        LEFT JOIN regions r1 ON tr.current_region_id = r1.id
        LEFT JOIN regions r2 ON tr.desired_region_id = r2.id
        WHERE tr.user_id = ?
        ORDER BY tr.created_at DESC
    ");
    $stmt->execute([$userId]);
    $transfers = $stmt->fetchAll();
    
    // Get payments
    $stmt = $pdo->prepare("
        SELECT * FROM payments 
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$userId]);
    $payments = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'activities' => $activities,
            'transfers' => $transfers,
            'payments' => $payments
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Activity log error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
