<?php
require_once __DIR__ . '/../../../../config.php';
require_once __DIR__ . '/../../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$adminUser = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $pricing_id = (int)($input['pricing_id'] ?? 0);
    $is_active = (int)($input['is_active'] ?? 0);

    if ($pricing_id <= 0) {
        throw new Exception('Invalid pricing ID');
    }

    // Get pricing details
    $stmt = $pdo->prepare("
        SELECT advert_type, duration_days, is_active 
        FROM advert_pricing 
        WHERE id = ?
    ");
    $stmt->execute([$pricing_id]);
    $pricing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$pricing) {
        throw new Exception('Pricing tier not found');
    }

    // If activating, check for conflicts
    if ($is_active == 1) {
        $stmt = $pdo->prepare("
            SELECT id FROM advert_pricing 
            WHERE advert_type = ? AND duration_days = ? AND is_active = 1 AND id != ?
        ");
        $stmt->execute([$pricing['advert_type'], $pricing['duration_days'], $pricing_id]);
        
        if ($stmt->fetch()) {
            throw new Exception('Cannot activate: Another pricing tier with this duration is already active');
        }
    }

    // Update status
    $stmt = $pdo->prepare("
        UPDATE advert_pricing 
        SET is_active = ?, updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    
    $stmt->execute([$is_active, $pricing_id]);

    echo json_encode([
        'success' => true,
        'message' => $is_active ? 'Pricing tier activated' : 'Pricing tier deactivated'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
