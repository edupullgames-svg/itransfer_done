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
    $advert_type = $_POST['advert_type'] ?? '';
    $duration_days = (int)($_POST['duration_days'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $label = trim($_POST['label'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $display_order = (int)($_POST['display_order'] ?? 0);

    // Validation
    if (!in_array($advert_type, ['paid', 'sponsored'])) {
        throw new Exception('Invalid advert type');
    }

    if ($duration_days < 1 || $duration_days > 9999) {
        throw new Exception('Duration must be between 1 and 9999 days');
    }

    if ($price < 0) {
        throw new Exception('Price cannot be negative');
    }

    if (empty($label)) {
        throw new Exception('Label is required');
    }

    // Check for duplicate active pricing with same duration and type
    $stmt = $pdo->prepare("
        SELECT id FROM advert_pricing 
        WHERE advert_type = ? AND duration_days = ? AND is_active = 1
    ");
    $stmt->execute([$advert_type, $duration_days]);
    
    if ($stmt->fetch()) {
        throw new Exception('An active pricing tier with this duration already exists for this advert type');
    }

    // Insert new pricing
    $stmt = $pdo->prepare("
        INSERT INTO advert_pricing 
        (advert_type, duration_days, price, label, description, display_order, is_active) 
        VALUES (?, ?, ?, ?, ?, ?, 1)
    ");
    
    $stmt->execute([
        $advert_type,
        $duration_days,
        $price,
        $label,
        $description,
        $display_order
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Pricing tier created successfully',
        'pricing_id' => $pdo->lastInsertId()
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
