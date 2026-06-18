<?php
/**
 * Admin Subscriptions List API
 * Returns all subscriptions with user data
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = requireAdminAccess();

try {
    $plan = $_GET['plan'] ?? '';
    $status = $_GET['status'] ?? '';
    $search = $_GET['search'] ?? '';
    
    $sql = "
        SELECT s.*, u.name, u.email, u.phone
        FROM subscriptions s
        LEFT JOIN users u ON s.user_id = u.id
    ";
    
    $where = [];
    $params = [];
    
    if (!empty($search)) {
        $where[] = "(u.name LIKE ? OR u.email LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }
    
    if (!empty($plan)) {
        $where[] = "s.plan = ?";
        $params[] = $plan;
    }
    
    if (!empty($status)) {
        $where[] = "s.status = ?";
        $params[] = $status;
    }
    
    if (!empty($where)) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }
    
    $sql .= " ORDER BY s.created_at DESC LIMIT 500";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get stats
    $statsStmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN plan = 'free' THEN 1 END) as free,
            COUNT(CASE WHEN plan = 'standard' THEN 1 END) as standard,
            COUNT(CASE WHEN plan = 'premium' THEN 1 END) as premium,
            COALESCE(SUM(CASE WHEN status = 'active' THEN amount_paid ELSE 0 END), 0) as revenue
        FROM subscriptions
    ");
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $subscriptions,
        'stats' => $stats
    ]);
    
} catch (Exception $e) {
    error_log("Subscriptions list error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to load subscriptions']);
}
