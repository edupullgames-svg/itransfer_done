<?php
/**
 * Admin Users Stats API
 * Returns statistics for the user management dashboard
 */

ob_start();
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

try {
    // Get total users
    $totalStmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'super_admin' AND email != 'admin@itransfernamibia.com'");
    $total = (int)$totalStmt->fetchColumn();
    
    // Get pending approval
    $pendingStmt = $pdo->query("SELECT COUNT(*) FROM users WHERE approval_status = 'pending' AND role != 'super_admin'");
    $pending = (int)$pendingStmt->fetchColumn();
    
    // Get active users
    $activeStmt = $pdo->query("SELECT COUNT(*) FROM users WHERE approval_status = 'approved' AND role != 'super_admin'");
    $active = (int)$activeStmt->fetchColumn();
    
    // Get banned users
    $bannedStmt = $pdo->query("SELECT COUNT(*) FROM users WHERE approval_status = 'banned' AND role != 'super_admin'");
    $banned = (int)$bannedStmt->fetchColumn();
    
    // Get users with active transfer requests
    $transferStmt = $pdo->query("
        SELECT COUNT(DISTINCT user_id) 
        FROM transfer_requests 
        WHERE status = 'active'
    ");
    $activeTransfers = (int)$transferStmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'total' => $total,
            'pending' => $pending,
            'active' => $active,
            'banned' => $banned,
            'active_transfers' => $activeTransfers
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Stats API error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
