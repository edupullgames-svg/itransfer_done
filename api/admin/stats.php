<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/ErrorHandler.php';
require_once __DIR__ . '/../../includes/CacheManager.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

ErrorHandler::wrapAPI(function($pdo) {
    if (!Auth::check()) {
        ErrorHandler::jsonResponse(false, 'Unauthorized', [], 401);
    }

    $user = Auth::user();
    if (!in_array($user['role'], ['admin', 'super_admin', 'sales_admin'])) {
        ErrorHandler::jsonResponse(false, 'Forbidden - Admin access required', [], 403);
    }

    $type = $_GET['type'] ?? 'all';
    $forceRefresh = isset($_GET['force_refresh']) && $_GET['force_refresh'] === 'true';

    $cache = new CacheManager();
    $cacheKey = "admin_stats_{$type}_" . $user['id'];
    $cacheTTL = 300; // 5 minutes

    if (!$forceRefresh) {
        $cachedData = $cache->get($cacheKey);
        if ($cachedData !== null) {
            ErrorHandler::jsonResponse(true, 'Stats loaded from cache', $cachedData);
            return;
        }
    }

    $pdo->setAttribute(PDO::ATTR_TIMEOUT, 5);

    if ($type === 'payments') {
        $paymentStats = [
            'total_revenue' => 0,
            'pending_count' => 0,
            'pending_amount' => 0,
            'monthly_amount' => 0,
            'approved_count' => 0,
            'rejected_count' => 0
        ];
        
        try {
            $stmt = $pdo->query("
                SELECT 
                    COALESCE(SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END), 0) as total_revenue,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
                    COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) as pending_amount,
                    COALESCE(SUM(CASE WHEN status = 'approved' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) THEN amount ELSE 0 END), 0) as monthly_amount,
                    COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
                    COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_count
                FROM payments
            ");
            $paymentStats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $paymentStats['total_revenue'] = (float)$paymentStats['total_revenue'];
            $paymentStats['pending_count'] = (int)$paymentStats['pending_count'];
            $paymentStats['pending_amount'] = (float)$paymentStats['pending_amount'];
            $paymentStats['monthly_amount'] = (float)$paymentStats['monthly_amount'];
            $paymentStats['approved_count'] = (int)$paymentStats['approved_count'];
            $paymentStats['rejected_count'] = (int)$paymentStats['rejected_count'];
            
        } catch (Exception $e) {
            error_log("Payment stats error: " . $e->getMessage());
        }
        
        $responseData = ['data' => $paymentStats];
        $cache->set($cacheKey, $responseData, $cacheTTL);
        
        ErrorHandler::jsonResponse(true, 'Payment stats loaded', $responseData);
        return;
    }

    if ($type === 'subscriptions') {
        $subStats = [
            'total' => 0,
            'active' => 0,
            'expired' => 0,
            'cancelled' => 0,
            'free' => 0,
            'standard' => 0,
            'premium' => 0,
            'revenue' => 0
        ];
        
        try {
            $stmt = $pdo->query("
                SELECT 
                    COUNT(*) as total,
                    COUNT(CASE WHEN status = 'active' THEN 1 END) as active,
                    COUNT(CASE WHEN status = 'expired' THEN 1 END) as expired,
                    COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled,
                    COUNT(CASE WHEN plan = 'free' THEN 1 END) as free,
                    COUNT(CASE WHEN plan = 'standard' THEN 1 END) as standard,
                    COUNT(CASE WHEN plan = 'premium' THEN 1 END) as premium,
                    COALESCE(SUM(CASE WHEN status = 'active' THEN amount_paid ELSE 0 END), 0) as revenue
                FROM subscriptions
            ");
            $subStats = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Subscription stats error: " . $e->getMessage());
        }
        
        $responseData = ['data' => $subStats];
        $cache->set($cacheKey, $responseData, $cacheTTL);
        
        ErrorHandler::jsonResponse(true, 'Subscription stats loaded', $responseData);
        return;
    }

    $stats = [];
    
    try {
        $stmt = $pdo->query("
            SELECT 
                COUNT(CASE WHEN role NOT IN ('admin', 'super_admin') THEN 1 END) as total_users,
                SUM(CASE WHEN approval_status = 'pending' AND role NOT IN ('admin', 'super_admin') THEN 1 ELSE 0 END) as pending_approvals,
                SUM(CASE WHEN subscription_plan = 'premium' AND status = 'active' THEN 1 ELSE 0 END) as premium_subs,
                SUM(CASE WHEN subscription_plan = 'standard' AND status = 'active' THEN 1 ELSE 0 END) as standard_subs,
                SUM(CASE WHEN (subscription_plan = 'free' OR subscription_plan IS NULL) AND role NOT IN ('admin', 'super_admin') THEN 1 ELSE 0 END) as free_users
            FROM users
        ");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['total_users'] = (int)$result['total_users'];
        $stats['pending_approvals'] = (int)$result['pending_approvals'];
        $stats['premium_subs'] = (int)$result['premium_subs'];
        $stats['standard_subs'] = (int)$result['standard_subs'];
        $stats['free_users'] = (int)$result['free_users'];
    } catch (Exception $e) {
        $stats['total_users'] = 0;
        $stats['pending_approvals'] = 0;
        $stats['premium_subs'] = 0;
        $stats['standard_subs'] = 0;
        $stats['free_users'] = 0;
        error_log('[v0] Stats error - users: ' . $e->getMessage());
    }

    try {
        $stmt = $pdo->query("
            SELECT 
                (SELECT COUNT(*) FROM transfer_requests WHERE status IN ('active', 'open')) as active_transfers,
                (SELECT COUNT(*) FROM transfer_requests WHERE status = 'completed') as completed_transfers,
                (SELECT COUNT(*) FROM payments WHERE status = 'pending') as pending_payments
        ");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['active_transfers'] = (int)$result['active_transfers'];
        $stats['completed_transfers'] = (int)$result['completed_transfers'];
        $stats['pending_payments'] = (int)$result['pending_payments'];
    } catch (Exception $e) {
        $stats['active_transfers'] = 0;
        $stats['completed_transfers'] = 0;
        $stats['pending_payments'] = 0;
    }

    $escrowStats = ['pending_offers' => 0, 'funds_on_hold' => 0, 'pending_pops' => 0, 'successful_transfers' => 0];
    
    try {
        $stmt = $pdo->query("
            SELECT 
                SUM(CASE WHEN status IN ('sent', 'accepted', 'awaiting_payment') THEN 1 ELSE 0 END) as pending_offers,
                COALESCE(SUM(CASE WHEN status IN ('payment_confirmed', 'payment_verified', 'documents_pending') THEN amount ELSE 0 END), 0) as funds_on_hold,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as successful_transfers
            FROM escrow_offers
        ");
        $escrowStats = array_merge($escrowStats, $stmt->fetch(PDO::FETCH_ASSOC));
    } catch (Exception $e) {
        error_log('[v0] Escrow stats error: ' . $e->getMessage());
    }
    
    $matchStats = ['total_matches' => 0, 'mutual_matches' => 0, 'pending_matches' => 0];
    
    try {
        $stmt = $pdo->query("
            SELECT 
                COUNT(*) as total_matches,
                SUM(CASE WHEN is_mutual = 1 THEN 1 ELSE 0 END) as mutual_matches,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_matches
            FROM matches
        ");
        $matchStats = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log('[v0] Match stats error: ' . $e->getMessage());
    }

    $stats['revenue'] = ($stats['premium_subs'] * 200) + ($stats['standard_subs'] * 100);

    $responseData = [
        'stats' => $stats,
        'escrow' => $escrowStats,
        'matches' => $matchStats
    ];
    
    $cache->set($cacheKey, $responseData, $cacheTTL);

    ErrorHandler::jsonResponse(true, 'Stats loaded successfully', $responseData);
});
