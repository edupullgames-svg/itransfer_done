<?php
require_once __DIR__ . '/../../../../config.php';
require_once __DIR__ . '/../../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$adminUser = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $advert_type = $_GET['type'] ?? '';
    $active_only = isset($_GET['active_only']) && $_GET['active_only'] === '1';

    $query = "SELECT * FROM advert_pricing WHERE 1=1";
    $params = [];

    if ($advert_type && in_array($advert_type, ['paid', 'sponsored'])) {
        $query .= " AND advert_type = ?";
        $params[] = $advert_type;
    }

    if ($active_only) {
        $query .= " AND is_active = 1";
    }

    $query .= " ORDER BY advert_type, display_order ASC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $pricing = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'pricing' => $pricing
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
