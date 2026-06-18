<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

try {
    if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $stmt = $pdo->query("
        SELECT 
            ms.*,
            ua.name as user_a_name,
            ub.name as user_b_name,
            tra.desired_region as user_a_region,
            trb.desired_region as user_b_region,
            ms.total_score as match_score
        FROM match_scores ms
        JOIN users ua ON ms.user_a_id = ua.id
        JOIN users ub ON ms.user_b_id = ub.id
        LEFT JOIN transfer_requests tra ON ua.id = tra.user_id AND tra.status = 'active'
        LEFT JOIN transfer_requests trb ON ub.id = trb.user_id AND trb.status = 'active'
        WHERE ms.total_score >= 70
        AND (ms.match_status IS NULL OR ms.match_status = 'potential')
        AND (ms.notified_at IS NULL)
        ORDER BY ms.total_score DESC
        LIMIT 20
    ");
    $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $suggestions]);

} catch (Exception $e) {
    error_log("Match suggestions error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
