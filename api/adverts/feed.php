<?php
/**
 * Feed Adverts API - Enhanced for real-time display
 * Fixed to use correct moderation_status column
 */
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/ErrorHandler.php';

ErrorHandler::wrapAPI(function($pdo) {
    $limit = min((int)($_GET['limit'] ?? 5), 20);
    $placement = $_GET['placement'] ?? 'feed';
    
    $basePath = defined('BASE_PATH') ? BASE_PATH : '';
    $baseUrl = defined('APP_URL') ? APP_URL : '';
    
    $stmt = $pdo->prepare("
        SELECT 
            id, title, company_name, image_url, images, target_url, 
            placement, impressions, clicks
        FROM adverts 
        WHERE status = 'active' 
        AND (moderation_status = 'approved' OR moderation_status IS NULL)
        AND start_date <= CURDATE() 
        AND end_date >= CURDATE()
        AND (placement = ? OR placement = 'feed' OR placement = 'sidebar' OR placement = 'dashboard_top')
        ORDER BY RAND()
        LIMIT ?
    ");
    $stmt->execute([$placement, $limit]);
    $adverts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $formattedAds = array_map(function($ad) use ($baseUrl, $pdo) {
        // Fix image URL - check images JSON array as fallback
        $imageUrl = $ad['image_url'] ?? '';
        
        if (empty($imageUrl) && !empty($ad['images'])) {
            $images = json_decode($ad['images'], true);
            if (is_array($images) && count($images) > 0) {
                $imageUrl = $images[0];
            }
        }
        
        if (!empty($imageUrl) && strpos($imageUrl, 'http') !== 0) {
            if (strpos($imageUrl, '/') !== 0) {
                $imageUrl = '/' . $imageUrl;
            }
            $imageUrl = $baseUrl . $imageUrl;
        }
        
        // Track impression
        try {
            $stmt = $pdo->prepare("UPDATE adverts SET impressions = COALESCE(impressions, 0) + 1 WHERE id = ?");
            $stmt->execute([$ad['id']]);
        } catch (Exception $e) {
            // Silent fail
        }
        
        return [
            'id' => $ad['id'],
            'title' => $ad['title'] ?? 'Special Offer',
            'company' => $ad['company_name'] ?? '',
            'image_url' => $imageUrl,
            'link_url' => $ad['target_url'] ?: '#',
            'impressions' => (int)($ad['impressions'] ?? 0),
            'clicks' => (int)($ad['clicks'] ?? 0),
            'is_ad' => true,
            'position' => $ad['placement'] ?? 'feed'
        ];
    }, $adverts);
    
    ErrorHandler::jsonResponse(true, 'Advertisements loaded', [
        'data' => $formattedAds,
        'ads' => $formattedAds, // Added 'ads' key for compatibility with frontend
        'count' => count($formattedAds)
    ]);
});
