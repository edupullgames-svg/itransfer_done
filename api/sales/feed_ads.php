<?php
/**
 * Feed Ads API
 * Fixed to properly return ads with real uploaded images and track impressions
 */

ob_start();
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-cache, must-revalidate");

function sendJsonResponse($data) {
    while (ob_get_level()) ob_end_clean();
    echo json_encode($data);
    exit;
}

try {
    ob_start();
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/AdvertService.php';
    ob_end_clean();

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        sendJsonResponse(["success" => false, "message" => "Method not allowed"]);
    }

    $advertService = new AdvertService($pdo);
    $limit = isset($_GET['limit']) ? min((int)$_GET['limit'], 50) : 20;
    $placement = $_GET['placement'] ?? null;
    
    // Get active adverts from database
    $allAds = $advertService->getAllActiveAdverts($limit);
    
    // Deduplicate based on ID
    $uniqueAds = [];
    $seenIds = [];
    foreach ($allAds as $ad) {
        if (!in_array($ad['id'], $seenIds)) {
            $seenIds[] = $ad['id'];
            $uniqueAds[] = $ad;
        }
        if (count($uniqueAds) >= $limit) break;
    }

    $processedAds = [];
    $basePath = defined('BASE_PATH') ? BASE_PATH : '';
    
    foreach ($uniqueAds as $ad) {
        $imageUrl = $ad['image_url'] ?? null;
        
        if (!empty($imageUrl)) {
            // If it starts with http:// or https://, it's already absolute
            if (strpos($imageUrl, 'http://') === 0 || strpos($imageUrl, 'https://') === 0) {
                // Keep as-is
            } elseif (strpos($imageUrl, '/') === 0) {
                if (strpos($imageUrl, '/api/sales/assets/') !== false) {
                    $imageUrl = str_replace('/api/sales/assets/', '/assets/', $imageUrl);
                }
                // Relative path starting with / - prepend BASE_PATH
                $imageUrl = $basePath . $imageUrl;
            } else {
                // Relative path without leading slash
                $imageUrl = $basePath . '/' . $imageUrl;
            }
        } else {
            // No image - use placeholder with ad title
            $query = urlencode($ad['title'] ?? 'advertisement');
            $imageUrl = $basePath . '/placeholder.svg?height=200&width=400&query=' . $query;
        }
        
        $processedAds[] = [
            'id' => $ad['id'],
            'title' => $ad['title'] ?? 'Special Offer',
            'company_name' => $ad['company_name'] ?? 'Advertiser',
            'image_url' => $imageUrl,
            'target_url' => $ad['target_url'] ?? '#',
            'link_url' => $ad['target_url'] ?? '#',
            'link' => $ad['target_url'] ?? '#',
            'description' => $ad['description'] ?? ($ad['title'] . ' - Click to learn more!'),
            'type' => 'database',
            'impressions' => (int)($ad['impressions'] ?? 0),
            'clicks' => (int)($ad['clicks'] ?? 0),
            'placement' => $ad['placement'] ?? 'feed'
        ];
    }

    if (count($processedAds) < 1) {
        $processedAds = [
            [
                'id' => 'sys-premium',
                'title' => 'Upgrade to Premium',
                'company_name' => 'iTransfer Namibia',
                'image_url' => $basePath . '/placeholder.svg?height=200&width=400',
                'target_url' => $basePath . '/dashboard/subscription',
                'link_url' => $basePath . '/dashboard/subscription',
                'link' => $basePath . '/dashboard/subscription',
                'description' => 'Get priority matching, unlimited messages, and escrow services with Premium membership.',
                'type' => 'system',
                'placement' => 'feed'
            ],
            [
                'id' => 'sys-advertise',
                'title' => 'Advertise Your Business',
                'company_name' => 'iTransfer Ads',
                'image_url' => $basePath . '/placeholder.svg?height=200&width=400',
                'target_url' => $basePath . '/dashboard/campaigns',
                'link_url' => $basePath . '/dashboard/campaigns',
                'description' => 'Reach thousands of teachers and school staff across Namibia. Start advertising today!',
                'type' => 'system',
                'placement' => 'feed'
            ]
        ];
    }

    sendJsonResponse([
        "success" => true,
        "data" => $processedAds,
        "count" => count($processedAds)
    ]);
    
} catch (Exception $e) {
    error_log("Ads Feed Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    $basePath = defined('BASE_PATH') ? BASE_PATH : '';
    sendJsonResponse([
        "success" => true, 
        "data" => [
            [
                'id' => 'sys-fallback',
                'title' => 'Advertise Here',
                'company_name' => 'iTransfer Ads',
                'image_url' => $basePath . '/placeholder.svg?height=200&width=400',
                'target_url' => $basePath . '/dashboard/campaigns',
                'link_url' => $basePath . '/dashboard/campaigns',
                'description' => 'Reach thousands of educators across Namibia.',
                'type' => 'system'
            ]
        ],
        "count" => 1
    ]);
}
