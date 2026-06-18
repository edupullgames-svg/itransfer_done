<?php
/**
 * Track Advertisement Impression
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/ErrorHandler.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

ErrorHandler::wrapAPI(function($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $adId = $input['ad_id'] ?? null;
    
    if (!$adId) {
        ErrorHandler::jsonResponse(false, 'Ad ID required', [], 400);
    }
    
    $userId = Auth::check() ? Auth::id() : null;
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    $pageUrl = $_SERVER['HTTP_REFERER'] ?? $_SERVER['REQUEST_URI'] ?? null;
    
    $stmt = $pdo->prepare("
        INSERT INTO ad_impressions (advert_id, user_id, ip_address, page_url, recorded_at)
        VALUES (:ad_id, :user_id, :ip, :page, NOW())
    ");
    
    $stmt->execute([
        'ad_id' => $adId,
        'user_id' => $userId,
        'ip' => $ipAddress,
        'page' => $pageUrl
    ]);
    
    $stmt = $pdo->prepare("UPDATE adverts SET impressions = impressions + 1 WHERE id = :id");
    $stmt->execute(['id' => $adId]);
    
    ErrorHandler::jsonResponse(true, 'Impression tracked');
});
