<?php
/**
 * Detailed Analytics API for Adverts
 * Provides comprehensive performance metrics and trends
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $advertId = $_GET['advert_id'] ?? null;
    $dateFrom = $_GET['date_from'] ?? date('Y-m-01'); // Default: start of month
    $dateTo = $_GET['date_to'] ?? date('Y-m-d'); // Default: today
    
    if ($advertId) {
        // Single advert analytics
        $stmt = $pdo->prepare("
            SELECT 
                a.*,
                (a.clicks / NULLIF(a.impressions, 0) * 100) as ctr,
                DATEDIFF(a.end_date, CURDATE()) as days_remaining,
                DATEDIFF(CURDATE(), a.start_date) as days_running,
                DATEDIFF(a.end_date, a.start_date) as total_days
            FROM adverts a
            WHERE a.id = ?
        ");
        $stmt->execute([$advertId]);
        $advert = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$advert) {
            throw new Exception('Advert not found');
        }
        
        // Get daily stats if available
        $stmt = $pdo->prepare("
            SELECT * FROM advert_daily_stats 
            WHERE advert_id = ? 
            AND stat_date BETWEEN ? AND ?
            ORDER BY stat_date ASC
        ");
        $stmt->execute([$advertId, $dateFrom, $dateTo]);
        $dailyStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
       // Get status history
$stmt = $pdo->prepare("
    SELECT 
        ash.*,
        u.name as changed_by_name
    FROM advert_status_history ash
    LEFT JOIN users u ON ash.changed_by = u.id
    WHERE ash.advert_id = ?
    ORDER BY ash.id DESC
");

        $stmt->execute([$advertId]);
        $statusHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate performance metrics
        $performance = [
            'impressions' => (int)$advert['impressions'],
            'clicks' => (int)$advert['clicks'],
            'ctr' => round($advert['ctr'] ?? 0, 2),
            'days_running' => (int)$advert['days_running'],
            'days_remaining' => (int)$advert['days_remaining'],
            'avg_daily_impressions' => $advert['days_running'] > 0 ? 
                round($advert['impressions'] / $advert['days_running'], 2) : 0,
            'avg_daily_clicks' => $advert['days_running'] > 0 ? 
                round($advert['clicks'] / $advert['days_running'], 2) : 0,
            'projected_total_impressions' => $advert['days_running'] > 0 ? 
                round(($advert['impressions'] / $advert['days_running']) * $advert['total_days'], 0) : 0,
            'projected_total_clicks' => $advert['days_running'] > 0 ? 
                round(($advert['clicks'] / $advert['days_running']) * $advert['total_days'], 0) : 0
        ];
        
        echo json_encode([
            'success' => true,
            'advert' => $advert,
            'performance' => $performance,
            'daily_stats' => $dailyStats,
            'status_history' => $statusHistory
        ]);
        
    } else {
        // Overall analytics
        $stmt = $pdo->query("
            SELECT 
                COUNT(*) as total_adverts,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_adverts,
                SUM(CASE WHEN status = 'pending_payment' THEN 1 ELSE 0 END) as pending_payment,
                SUM(CASE WHEN status = 'pending_moderation' THEN 1 ELSE 0 END) as pending_moderation,
                SUM(CASE WHEN status = 'paused' THEN 1 ELSE 0 END) as paused_adverts,
                SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired_adverts,
                SUM(CASE WHEN is_sponsored = 1 THEN 1 ELSE 0 END) as sponsored_count,
                SUM(CASE WHEN is_sponsored = 0 THEN 1 ELSE 0 END) as paid_count,
                SUM(impressions) as total_impressions,
                SUM(clicks) as total_clicks,
                AVG(clicks / NULLIF(impressions, 0) * 100) as avg_ctr
            FROM adverts
            WHERE status != 'deleted'
        ");
        $overall = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Revenue stats
        $stmt = $pdo->query("
            SELECT 
                SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_revenue,
                SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending_revenue,
                COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_invoices,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_invoices
            FROM invoices
        ");
        $revenue = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Top performing adverts
        $stmt = $pdo->prepare("
            SELECT 
                id, company_name, title, placement,
                impressions, clicks,
                (clicks / NULLIF(impressions, 0) * 100) as ctr,
                DATEDIFF(end_date, CURDATE()) as days_remaining
            FROM adverts
            WHERE status = 'active'
            ORDER BY clicks DESC
            LIMIT 10
        ");
        $stmt->execute();
        $topPerformers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Placement performance
        $stmt = $pdo->query("
            SELECT 
                placement,
                COUNT(*) as advert_count,
                SUM(impressions) as total_impressions,
                SUM(clicks) as total_clicks,
                AVG(clicks / NULLIF(impressions, 0) * 100) as avg_ctr
            FROM adverts
            WHERE status = 'active'
            GROUP BY placement
            ORDER BY total_clicks DESC
        ");
        $placementStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'overall' => $overall,
            'revenue' => $revenue,
            'top_performers' => $topPerformers,
            'placement_stats' => $placementStats
        ]);
    }
    
} catch (Exception $e) {
    error_log("Analytics error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
