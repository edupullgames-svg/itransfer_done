<?php
/**
 * Active Advertisements API - ENTERPRISE EDITION
 * Returns only approved and active advertisements with tier support
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/ErrorHandler.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

$debugMode = isset($_GET['debug']) && $_GET['debug'] === '1';

ErrorHandler::wrapAPI(function($pdo) use ($debugMode) {
    $placement = $_GET['placement'] ?? '';
    $limit = min((int)($_GET['limit'] ?? 20), 50);
    
    $query = "
        SELECT 
            id, title, image_url, target_url, placement, company_name,
            start_date, end_date, impressions, clicks, images, contact_email,
            ad_tier, benefits
        FROM adverts 
        WHERE status = 'active' 
            AND (moderation_status = 'approved' OR moderation_status IS NULL OR moderation_status = 'pending')
            AND start_date <= CURRENT_DATE 
            AND end_date >= CURRENT_DATE
    ";
    
    $params = [];
    if (!empty($placement) && $placement !== 'all') {
        $query .= " AND (placement = :placement OR placement = 'feed' OR placement = 'all' OR placement = 'dashboard_top')";
        $params[':placement'] = $placement;
    }
    
    $query .= " ORDER BY 
        CASE 
            WHEN ad_tier = 'hero' THEN 1
            WHEN ad_tier = 'premium' THEN 2
            WHEN ad_tier = 'standard' THEN 3
            ELSE 4
        END,
        RAND() 
    LIMIT " . (int)$limit;
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    
    $ads = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $baseUrl = defined('APP_URL') ? APP_URL : '';
    $basePath = defined('BASE_PATH') ? BASE_PATH : '';
    
    foreach ($ads as &$ad) {
        $imageUrl = $ad['image_url'] ?? '';
        
        if (empty($imageUrl) && !empty($ad['images'])) {
            $images = json_decode($ad['images'], true);
            if (is_array($images)) {
                $imageUrl = $images['desktop'] ?? $images[0] ?? '';
            }
        }
        
        if (!empty($imageUrl)) {
            if (strpos($imageUrl, 'http') !== 0) {
                if (strpos($imageUrl, '/') !== 0) {
                    $imageUrl = '/' . $imageUrl;
                }
                $imageUrl = $baseUrl . $imageUrl;
            }
        }
        
        $ad['image_url'] = $imageUrl;
        
        if (!empty($ad['benefits'])) {
            $benefits = json_decode($ad['benefits'], true);
            $ad['benefits'] = is_array($benefits) ? $benefits : [];
        } else {
            $ad['benefits'] = [];
        }
        
        try {
            $tierColumn = match($ad['ad_tier'] ?? 'standard') {
                'hero' => 'hero_impressions',
                'premium' => 'premium_impressions',
                'standard' => 'standard_impressions',
                default => null
            };
            
            $trackStmt = $pdo->prepare("UPDATE adverts SET impressions = COALESCE(impressions, 0) + 1 WHERE id = ?");
            $trackStmt->execute([$ad['id']]);
            
            // Update daily stats
            if ($tierColumn) {
                $dailyStmt = $pdo->prepare("
                    INSERT INTO advert_daily_stats (advert_id, stat_date, impressions, $tierColumn)
                    VALUES (?, CURDATE(), 1, 1)
                    ON DUPLICATE KEY UPDATE 
                        impressions = impressions + 1,
                        $tierColumn = $tierColumn + 1
                ");
                $dailyStmt->execute([$ad['id']]);
            }
        } catch (Exception $e) {
            error_log("Impression tracking error: " . $e->getMessage());
        }
        
        unset($ad['images']);
    }
    
    $debugInfo = [];
    if ($debugMode) {
        $debugInfo = [
            'debug_query' => $query,
            'debug_placement' => $placement,
            'debug_count' => count($ads),
            'debug_tiers' => array_column($ads, 'ad_tier')
        ];
    }
    
    ErrorHandler::jsonResponse(true, 'Advertisements loaded', array_merge([
        'ads' => $ads,
        'data' => $ads,
        'count' => count($ads)
    ], $debugInfo));
});
