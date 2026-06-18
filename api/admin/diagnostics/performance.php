<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/PerformanceMonitor.php';

if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized', [], 401);
}

$admin = requireAdminAccess();

try {
    // Get recent performance logs
    $stmt = $pdo->prepare("
        SELECT 
            request_uri,
            request_method,
            total_time,
            query_time,
            query_count,
            slow_query_count,
            memory_peak,
            created_at
        FROM performance_logs
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
        ORDER BY created_at DESC
        LIMIT 50
    ");
    $stmt->execute();
    $recentRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate metrics
    $slowQueries = array_sum(array_column($recentRequests, 'slow_query_count'));
    $activeRequests = count($recentRequests);
    
    // Format for display
    $formattedRequests = array_map(function($req) {
        return [
            'time' => date('H:i:s', strtotime($req['created_at'])),
            'method' => $req['request_method'],
            'endpoint' => substr($req['request_uri'], 0, 50),
            'duration' => round($req['total_time'] * 1000), // ms
            'status' => 200, // You'd need to store this
            'memory' => round($req['memory_peak'] / 1024 / 1024, 2) . 'MB'
        ];
    }, $recentRequests);
    
    // Prepare chart data
    $chartData = [
        'labels' => array_map(function($req) {
            return date('H:i', strtotime($req['created_at']));
        }, array_reverse(array_slice($recentRequests, 0, 20))),
        'response_times' => array_map(function($req) {
            return round($req['total_time'] * 1000);
        }, array_reverse(array_slice($recentRequests, 0, 20))),
        'query_times' => array_map(function($req) {
            return round($req['query_time'] * 1000);
        }, array_reverse(array_slice($recentRequests, 0, 20)))
    ];
    
    // Calculate error rate (you'd need error logging)
    $errorRate = 0;
    
    jsonResponse(true, 'Performance data retrieved', [
        'active_requests' => $activeRequests,
        'slow_queries' => $slowQueries,
        'error_rate' => $errorRate,
        'recent_requests' => $formattedRequests,
        'chart_data' => $chartData
    ]);
    
} catch (Exception $e) {
    error_log("Performance API error: " . $e->getMessage());
    jsonResponse(false, 'Failed to retrieve performance data: ' . $e->getMessage(), [], 500);
}
