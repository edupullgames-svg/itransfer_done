<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/CacheManager.php';

header('Content-Type: application/json');

requireLogin();
$adminUser = requireAdminAccess();

$cache = new CacheManager();
$cacheKey = 'admin_activity_feed';
$cacheTTL = 120; // 2 minutes

$cachedActivity = $cache->get($cacheKey);
if ($cachedActivity !== null) {
    echo json_encode([
        'success' => true,
        'activities' => $cachedActivity,
        'timestamp' => time(),
        'cached' => true
    ]);
    exit;
}

try {
    $stmt = $pdo->query("
        (SELECT 'user' as type, u.id, u.name, u.created_at, u.approval_status as status, u.email as details 
         FROM users u USE INDEX (idx_created_at)
         WHERE role NOT IN ('admin', 'super_admin') 
         ORDER BY created_at DESC LIMIT 4)
        UNION ALL
        (SELECT 'transfer' as type, tr.id, CONCAT('Transfer Request #', tr.id) as name, tr.created_at, tr.status, u.name as details 
         FROM transfer_requests tr 
         USE INDEX (idx_created_at)
         JOIN users u ON tr.user_id = u.id 
         ORDER BY tr.created_at DESC LIMIT 4)
        UNION ALL
        (SELECT 'payment' as type, p.id, CONCAT('Payment #', p.id) as name, p.created_at, p.status, CONCAT('N$ ', FORMAT(p.amount, 2)) as details 
         FROM payments p 
         USE INDEX (idx_created_at)
         ORDER BY p.created_at DESC LIMIT 4)
        ORDER BY created_at DESC LIMIT 10
    ");
    
    $activity = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $cache->set($cacheKey, $activity, $cacheTTL);
    
    echo json_encode([
        'success' => true,
        'activities' => $activity,
        'timestamp' => time(),
        'cached' => false
    ]);
} catch (Exception $e) {
    error_log("Activity API error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch activity data'
    ]);
}
