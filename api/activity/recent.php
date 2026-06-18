<?php
/**
 * Recent Activity API
 * Returns recent activities for live feed updates
 */

set_time_limit(10);
define('NO_SESSION', true);

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../components/LiveActivityFeed.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

try {
    $activityFeed = new LiveActivityFeed($pdo);
    
    $activities = $activityFeed->getRecentActivities(10);
    $onlineCount = $activityFeed->getOnlineCount();
    
    echo json_encode([
        'success' => true,
        'activities' => $activities,
        'online_count' => $onlineCount,
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    error_log("Recent activity API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch activities'
    ]);
}
