<?php
/**
 * Real-time Adverts API with proper column references
 * Fixed column references to match actual database schema
 */
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

require_once __DIR__ . '/../../config.php';

$placement = $_GET['position'] ?? $_GET['placement'] ?? null;
$limit = min((int)($_GET['limit'] ?? 10), 50);
$realtime = isset($_GET['realtime']);

try {
    $whereClause = "WHERE status = 'active' AND start_date <= CURDATE() AND end_date >= CURDATE()";
    $params = [];
    
    if ($placement) {
        $whereClause .= " AND placement = ?";
        $params[] = $placement;
    }
    
    $query = "
        SELECT 
            id, 
            title, 
            company_name,
            contact_email,
            image_url, 
            images,
            target_url, 
            placement, 
            start_date, 
            end_date,
            duration_days,
            impressions, 
            clicks,
            created_at
        FROM adverts 
        {$whereClause}
        ORDER BY RAND()
        LIMIT ?
    ";
    $params[] = $limit;
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $adverts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $basePath = defined('BASE_PATH') ? BASE_PATH : '';
    
    // Format URLs and add computed fields
    foreach ($adverts as &$advert) {
        // Main image URL
        if (!empty($advert['image_url']) && strpos($advert['image_url'], 'http') !== 0) {
            if (strpos($advert['image_url'], '/') !== 0) {
                $advert['image_url'] = '/' . $advert['image_url'];
            }
            $advert['image_url'] = $basePath . $advert['image_url'];
        }
        
        $images = !empty($advert['images']) ? json_decode($advert['images'], true) : [];
        $advert['mobile_image_url'] = isset($images['mobile']) ? $basePath . $images['mobile'] : $advert['image_url'];
        $advert['tablet_image_url'] = isset($images['tablet']) ? $basePath . $images['tablet'] : $advert['image_url'];
        
        $advert['link_url'] = $advert['target_url'] ?: '#';
        $advert['position'] = $advert['placement']; // Alias for compatibility
        $advert['description'] = ''; // Not in database, provide empty
        $advert['company'] = $advert['company_name'];
        
        // Track impression if not realtime polling
        if (!$realtime) {
            $updateStmt = $pdo->prepare("UPDATE adverts SET impressions = COALESCE(impressions, 0) + 1 WHERE id = ?");
            $updateStmt->execute([$advert['id']]);
        }
    }
    
    echo json_encode([
        'success' => true,
        'data' => $adverts,
        'count' => count($adverts),
        'timestamp' => time()
    ]);
    
} catch (PDOException $e) {
    error_log("Adverts list error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error loading adverts', 
        'data' => [],
        'debug' => $e->getMessage()
    ]);
}
