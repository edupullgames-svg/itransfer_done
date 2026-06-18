<?php
require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json');

// This endpoint can be called publicly to track impressions/clicks
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $advert_id = (int)($input['advert_id'] ?? 0);
    $event_type = $input['event_type'] ?? ''; // 'impression' or 'click'

    if ($advert_id <= 0) {
        throw new Exception('Invalid advert ID');
    }

    if (!in_array($event_type, ['impression', 'click'])) {
        throw new Exception('Invalid event type');
    }

    // Update main advert table
    if ($event_type === 'impression') {
        $stmt = $pdo->prepare("
            UPDATE adverts 
            SET impressions = impressions + 1 
            WHERE id = ? AND status = 'active'
        ");
    } else {
        $stmt = $pdo->prepare("
            UPDATE adverts 
            SET clicks = clicks + 1 
            WHERE id = ? AND status = 'active'
        ");
    }
    $stmt->execute([$advert_id]);

    if ($stmt->rowCount() === 0) {
        throw new Exception('Advert not found or not active');
    }

    // Update daily stats
    $column = $event_type === 'impression' ? 'impressions' : 'clicks';
    $stmt = $pdo->prepare("
        INSERT INTO advert_daily_stats (advert_id, stat_date, {$column})
        VALUES (?, CURDATE(), 1)
        ON DUPLICATE KEY UPDATE 
            {$column} = {$column} + 1,
            ctr = CASE 
                WHEN impressions > 0 THEN ROUND((clicks / impressions) * 100, 2)
                ELSE 0 
            END
    ");
    $stmt->execute([$advert_id]);

    echo json_encode([
        'success' => true,
        'message' => ucfirst($event_type) . ' tracked'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
