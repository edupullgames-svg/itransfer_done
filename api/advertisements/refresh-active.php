<?php
/**
 * Refresh Active Advertisements - Force Cache Bust
 * This endpoint clears any cached ads and returns fresh data
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/ErrorHandler.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

ErrorHandler::wrapAPI(function($pdo) {
    $placement = $_GET['placement'] ?? 'feed';
    
    $query = "
        SELECT 
            id, 
            company_name,
            title, 
            image_url, 
            target_url, 
            placement, 
            start_date, 
            end_date,
            DATEDIFF(end_date, CURDATE()) as days_remaining,
            impressions, 
            clicks,
            images
        FROM adverts 
        WHERE status = 'active' 
            AND moderation_status = 'approved'
            AND start_date <= CURDATE() 
            AND end_date >= CURDATE()
    ";
    
    if ($placement !== 'all') {
        $query .= " AND (placement = :placement OR placement = 'all')";
    }
    
    $query .= " ORDER BY RAND() LIMIT 10";
    
    $stmt = $pdo->prepare($query);
    if ($placement !== 'all') {
        $stmt->bindParam(':placement', $placement);
    }
    $stmt->execute();
    
    $ads = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($ads as &$ad) {
        $imageUrl = $ad['image_url'] ?? '';
        
        // Try to extract from images JSON if main image_url is empty
        if (empty($imageUrl) && !empty($ad['images'])) {
            $images = json_decode($ad['images'], true);
            if (is_array($images)) {
                $imageUrl = $images['desktop'] ?? $images['mobile'] ?? '';
            }
        }
        
        // Fix relative URLs
        if (!empty($imageUrl) && strpos($imageUrl, 'http') !== 0) {
            if (strpos($imageUrl, '/') !== 0) {
                $imageUrl = '/' . $imageUrl;
            }
            $ad['image_url'] = (defined('APP_URL') ? APP_URL : '') . $imageUrl;
        } else {
            $ad['image_url'] = $imageUrl;
        }
        
        unset($ad['images']);
    }
    
    ErrorHandler::jsonResponse(true, count($ads) . ' active advertisements found', [
        'ads' => $ads,
        'count' => count($ads),
        'placement' => $placement,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
});
