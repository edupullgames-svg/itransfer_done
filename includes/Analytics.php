<?php

class Analytics {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Track event
     */
    public function trackEvent($eventType, $eventData = [], $userId = null) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO analytics_events (user_id, event_type, event_data, ip_address, user_agent, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $userId,
                $eventType,
                json_encode($eventData),
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
            
            return true;
        } catch (PDOException $e) {
            error_log("Analytics tracking failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Track search
     */
    public function trackSearch($query, $filters, $resultsCount, $userId = null) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO search_history (user_id, search_query, filters, results_count, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $userId,
                $query,
                json_encode($filters),
                $resultsCount
            ]);
            
            return true;
        } catch (PDOException $e) {
            error_log("Search tracking failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get dashboard stats
     */
    public function getDashboardStats($startDate = null, $endDate = null) {
        if (!$startDate) $startDate = date('Y-m-d', strtotime('-30 days'));
        if (!$endDate) $endDate = date('Y-m-d');
        
        $stats = [];
        
        // Page views by type
        $stmt = $this->pdo->prepare("
            SELECT event_type, COUNT(*) as count
            FROM analytics_events
            WHERE created_at BETWEEN ? AND ?
            AND event_type LIKE 'page_view%'
            GROUP BY event_type
            ORDER BY count DESC
        ");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        $stats['page_views'] = $stmt->fetchAll();
        
        // User activity
        $stmt = $this->pdo->prepare("
            SELECT 
                DATE(created_at) as date,
                COUNT(DISTINCT user_id) as active_users,
                COUNT(*) as total_events
            FROM analytics_events
            WHERE created_at BETWEEN ? AND ?
            GROUP BY DATE(created_at)
            ORDER BY date
        ");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        $stats['user_activity'] = $stmt->fetchAll();
        
        // Top searches
        $stmt = $this->pdo->prepare("
            SELECT search_query, COUNT(*) as count
            FROM search_history
            WHERE created_at BETWEEN ? AND ?
            AND search_query IS NOT NULL
            AND search_query != ''
            GROUP BY search_query
            ORDER BY count DESC
            LIMIT 10
        ");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        $stats['top_searches'] = $stmt->fetchAll();
        
        // Conversion funnel
        $stmt = $this->pdo->prepare("
            SELECT 
                SUM(CASE WHEN event_type = 'page_view_register' THEN 1 ELSE 0 END) as visits,
                SUM(CASE WHEN event_type = 'registration_started' THEN 1 ELSE 0 END) as started,
                SUM(CASE WHEN event_type = 'registration_completed' THEN 1 ELSE 0 END) as completed
            FROM analytics_events
            WHERE created_at BETWEEN ? AND ?
        ");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        $stats['conversion_funnel'] = $stmt->fetch();
        
        return $stats;
    }
}
