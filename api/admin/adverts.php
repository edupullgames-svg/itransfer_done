<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../middleware/auth.php';

header('Content-Type: application/json');

AuthMiddleware::requireRole(['admin', 'super_admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get all adverts
    $stmt = $pdo->query("
        SELECT 
            a.*,
            COALESCE(SUM(ai.impressions), 0) as impressions,
            COALESCE(SUM(ai.clicks), 0) as clicks
        FROM adverts a
        LEFT JOIN advert_impressions ai ON a.id = ai.advert_id
        GROUP BY a.id
        ORDER BY a.created_at DESC
    ");
    $adverts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate stats
    $stats = [
        'total' => count($adverts),
        'active' => 0,
        'impressions' => 0,
        'clicks' => 0
    ];
    
    foreach ($adverts as $ad) {
        if ($ad['status'] === 'active') {
            $stats['active']++;
        }
        $stats['impressions'] += (int)$ad['impressions'];
        $stats['clicks'] += (int)$ad['clicks'];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $adverts,
        'stats' => $stats
    ]);
    
} catch (PDOException $e) {
    error_log("Adverts API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load advertisements'
    ]);
}
