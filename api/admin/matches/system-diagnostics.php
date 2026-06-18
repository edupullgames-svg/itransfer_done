<?php
/**
 * System Diagnostics API
 * Returns system health checks for matches page
 */

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    global $pdo;
    
    // Check database connection
    $databaseOk = $pdo->query("SELECT 1")->fetchColumn() === 1;
    
    // Count matches
    $matchCount = (int)$pdo->query("SELECT COUNT(*) FROM match_scores")->fetchColumn();
    
    // Count active users
    $activeUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE approval_status = 'approved'")->fetchColumn();
    
    // Count active transfer requests
    $activeRequests = (int)$pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status = 'active'")->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'diagnostics' => [
            'database' => $databaseOk,
            'api' => true,
            'match_count' => $matchCount,
            'active_users' => $activeUsers,
            'active_requests' => $activeRequests
        ]
    ]);
    
} catch (Exception $e) {
    error_log("System diagnostics error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
