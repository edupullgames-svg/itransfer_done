<?php
/**
 * iTransfer Namibia - Listing Statistics API
 * Returns JSON data for the listing page
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
requireAdminAccess();

$response = [
    'success' => true,
    'data' => [
        'stats' => [],
        'regional' => [],
        'phases' => [],
        'flows' => []
    ]
];

try {
    // Main statistics
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM transfer_requests WHERE status IN ('active', 'open')");
    $response['data']['stats']['total_opportunities'] = (int)($stmt->fetch()['cnt'] ?? 0);
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role NOT IN ('admin', 'super_admin') AND approval_status = 'approved'");
    $response['data']['stats']['total_teachers'] = (int)($stmt->fetch()['cnt'] ?? 0);
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT r.id) as cnt FROM regions r INNER JOIN transfer_requests tr ON tr.current_region_id = r.id");
    $response['data']['stats']['regions_covered'] = (int)($stmt->fetch()['cnt'] ?? 0);
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT c.id) as cnt FROM circuits c INNER JOIN transfer_requests tr ON tr.current_circuit_id = c.id");
    $response['data']['stats']['circuits_active'] = (int)($stmt->fetch()['cnt'] ?? 0);
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM match_scores WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $response['data']['stats']['matches_this_month'] = (int)($stmt->fetch()['cnt'] ?? 0);
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM match_scores WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $response['data']['stats']['matches_this_week'] = (int)($stmt->fetch()['cnt'] ?? 0);
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND role NOT IN ('admin', 'super_admin')");
    $response['data']['stats']['signups_this_week'] = (int)($stmt->fetch()['cnt'] ?? 0);
    
    // Success rate
    $stmt = $pdo->query("SELECT 
        COUNT(CASE WHEN status = 'matched' OR status = 'completed' THEN 1 END) as successful,
        COUNT(*) as total
        FROM transfer_requests WHERE status != 'deleted'");
    $successData = $stmt->fetch();
    $response['data']['stats']['success_rate'] = $successData['total'] > 0 ? round(($successData['successful'] / $successData['total']) * 100, 1) : 0;
    
    // Regional stats
    $stmt = $pdo->query("
        SELECT r.id, r.name as region_name, COUNT(DISTINCT tr.id) as transfer_count, COUNT(DISTINCT u.id) as teacher_count
        FROM regions r
        LEFT JOIN transfer_requests tr ON tr.current_region_id = r.id AND tr.status IN ('active', 'open')
        LEFT JOIN users u ON u.id = tr.user_id AND u.approval_status = 'approved'
        GROUP BY r.id, r.name ORDER BY transfer_count DESC
    ");
    $response['data']['regional'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Phase stats
    $stmt = $pdo->query("
        SELECT up.phase, COUNT(DISTINCT up.user_id) as teacher_count, COUNT(DISTINCT tr.id) as transfer_count
        FROM user_phases up
        LEFT JOIN transfer_requests tr ON tr.user_id = up.user_id AND tr.status IN ('active', 'open')
        GROUP BY up.phase ORDER BY teacher_count DESC
    ");
    $response['data']['phases'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Transfer flows
    $stmt = $pdo->query("
        SELECT r_from.name as from_region, r_to.name as to_region, COUNT(*) as flow_count
        FROM transfer_requests tr
        INNER JOIN regions r_from ON tr.current_region_id = r_from.id
        INNER JOIN transfer_destinations td ON td.transfer_request_id = tr.id
        INNER JOIN regions r_to ON td.region_id = r_to.id
        WHERE tr.status IN ('active', 'open')
        GROUP BY r_from.id, r_to.id ORDER BY flow_count DESC LIMIT 10
    ");
    $response['data']['flows'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response['data']['generated_at'] = date('Y-m-d H:i:s');
    
} catch (Exception $e) {
    error_log("Listing Stats API Error: " . $e->getMessage());
    $response['success'] = false;
    $response['error'] = 'Failed to load statistics';
}

echo json_encode($response);
?>
