<?php
/**
 * Live Dashboard Stats API - Real-time user statistics
 * New file - provides live stats for dashboard
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $user = Auth::user();
    $userId = $user['id'];
    
    // Get comprehensive stats
    $statsStmt = $pdo->prepare("SELECT 
        (SELECT COUNT(*) FROM transfer_requests WHERE user_id = ? AND status = 'active') as my_requests,
        (SELECT COUNT(DISTINCT CASE 
            WHEN user_a_id = ? THEN user_b_id 
            WHEN user_b_id = ? THEN user_a_id 
        END) 
        FROM match_scores ms
        INNER JOIN users ua ON ms.user_a_id = ua.id
        INNER JOIN users ub ON ms.user_b_id = ub.id
        WHERE (ms.user_a_id = ? OR ms.user_b_id = ?) 
        AND ms.total_score >= 40
        AND ua.approval_status = 'approved'
        AND ub.approval_status = 'approved') as matches,
        (SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0) as unread_messages,
        (SELECT COUNT(*) FROM match_scores WHERE (user_a_id = ? OR user_b_id = ?) AND viewed = 0) as new_matches,
        (SELECT COUNT(*) FROM transfer_requests WHERE status = 'active' AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)) as new_transfers_hour,
        (SELECT COUNT(*) FROM transfer_requests WHERE status = 'active' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as new_transfers_day
    ");
    $statsStmt->execute([$userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId]);
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    error_log("Live stats error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Stats unavailable']);
}
