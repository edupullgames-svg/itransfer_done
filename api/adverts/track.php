<?php
/**
 * Track Advert Impressions and Clicks
 * Supports both GET and POST methods
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../config.php';

$advertId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$action = $_GET['action'] ?? $_POST['action'] ?? 'click';

if (!$advertId) {
    echo json_encode(['success' => false, 'message' => 'Advert ID required']);
    exit;
}

try {
    if ($action === 'click') {
        $stmt = $pdo->prepare("UPDATE adverts SET clicks = COALESCE(clicks, 0) + 1 WHERE id = ?");
        $stmt->execute([$advertId]);
    } elseif ($action === 'impression') {
        $stmt = $pdo->prepare("UPDATE adverts SET impressions = COALESCE(impressions, 0) + 1 WHERE id = ?");
        $stmt->execute([$advertId]);
    }
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log("Track advert error: " . $e->getMessage());
    echo json_encode(['success' => false]);
}
