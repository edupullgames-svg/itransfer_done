<?php
/**
 * Admin Revenue Statistics API
 * Enhanced with approved count for dashboard
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    // Get total revenue (all approved payments)
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'approved'");
    $totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get monthly revenue (current month approved payments)
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(amount), 0) as monthly 
        FROM payments 
        WHERE status = 'approved' 
        AND MONTH(COALESCE(approved_at, created_at)) = MONTH(CURRENT_DATE())
        AND YEAR(COALESCE(approved_at, created_at)) = YEAR(CURRENT_DATE())
    ");
    $monthlyRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['monthly'];
    
    // Get pending payments count and amount
    $stmt = $pdo->query("
        SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as amount 
        FROM payments 
        WHERE status = 'pending'
    ");
    $pending = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM payments WHERE status = 'approved'");
    $approvedCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $activeSubscriptions = 0;
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM subscriptions WHERE status = 'active' AND (end_date IS NULL OR end_date > NOW())");
        $activeSubscriptions = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    } catch (PDOException $e) {
        // Fallback to users table
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE subscription_plan IN ('premium', 'standard', 'ultimate') AND subscription_plan != 'free'");
        $activeSubscriptions = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    $monthlyTrend = [];
    for ($i = 5; $i >= 0; $i--) {
        $monthDate = date('Y-m', strtotime("-$i months"));
        $monthLabel = date('M', strtotime("-$i months"));
        
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(amount), 0) as revenue
            FROM payments 
            WHERE status = 'approved' 
            AND DATE_FORMAT(COALESCE(approved_at, created_at), '%Y-%m') = ?
        ");
        $stmt->execute([$monthDate]);
        $revenue = $stmt->fetch(PDO::FETCH_ASSOC)['revenue'];
        
        $monthlyTrend[] = [
            'month' => $monthLabel,
            'revenue' => (float)$revenue
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'total_revenue' => (float)$totalRevenue,
            'monthly_revenue' => (float)$monthlyRevenue,
            'pending_count' => (int)$pending['count'],
            'pending_amount' => (float)$pending['amount'],
            'approved_count' => (int)$approvedCount,
            'active_subscriptions' => (int)$activeSubscriptions,
            'monthly_trend' => $monthlyTrend
        ]
    ]);

} catch (PDOException $e) {
    error_log("Revenue API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch revenue data'
    ]);
}
