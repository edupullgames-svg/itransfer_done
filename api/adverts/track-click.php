<?php
/**
 * Track Advert Click API
 * Endpoint called when users click on advertisements
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/ErrorHandler.php';

ErrorHandler::wrapAPI(function($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    $advertId = (int)($data['advert_id'] ?? $data['id'] ?? $_GET['id'] ?? 0);

    if (!$advertId) {
        ErrorHandler::jsonResponse(false, 'Advert ID required', [], 400);
    }

    $stmt = $pdo->prepare("UPDATE adverts SET clicks = COALESCE(clicks, 0) + 1 WHERE id = ?");
    $stmt->execute([$advertId]);
    
    ErrorHandler::jsonResponse(true, 'Click tracked successfully');
});
