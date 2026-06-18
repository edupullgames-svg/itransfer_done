<?php
/**
 * Track Advertisement Click - ENTERPRISE EDITION
 * Enhanced with daily stats and CTR calculations
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/ErrorHandler.php';

header('Content-Type: application/json');

ErrorHandler::wrapAPI(function($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    $adId = (int)($data['ad_id'] ?? 0);
    
    if ($adId <= 0) {
        ErrorHandler::jsonResponse(false, 'Invalid advertisement ID', [], 400);
    }
    
    $pdo->beginTransaction();
    
    try {
        // Update main click counter
        $stmt = $pdo->prepare("UPDATE adverts SET clicks = COALESCE(clicks, 0) + 1 WHERE id = ?");
        $stmt->execute([$adId]);
        
        $dailyStmt = $pdo->prepare("
            INSERT INTO advert_daily_stats (advert_id, stat_date, clicks, impressions)
            VALUES (?, CURDATE(), 1, 0)
            ON DUPLICATE KEY UPDATE 
                clicks = clicks + 1,
                ctr = CASE 
                    WHEN impressions > 0 THEN ROUND((clicks / impressions) * 100, 2)
                    ELSE 0 
                END
        ");
        $dailyStmt->execute([$adId]);
        
        $statsStmt = $pdo->prepare("
            SELECT 
                impressions,
                clicks,
                CASE 
                    WHEN impressions > 0 THEN ROUND((clicks / impressions) * 100, 2)
                    ELSE 0 
                END as ctr
            FROM adverts 
            WHERE id = ?
        ");
        $statsStmt->execute([$adId]);
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
        
        $pdo->commit();
        
        ErrorHandler::jsonResponse(true, 'Click tracked successfully', [
            'ad_id' => $adId,
            'total_clicks' => (int)$stats['clicks'],
            'total_impressions' => (int)$stats['impressions'],
            'ctr' => (float)$stats['ctr']
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
});
