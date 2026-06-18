<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/AdvertService.php';
require_once __DIR__ . '/../../includes/EmailService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Basic auth check (placeholder - ideally check Sales Admin session)
// if (!Auth::isSalesAdmin()) { ... }

$name = $_POST['name'] ?? '';
$email = $_POST['email'] ?? '';
$duration = (int)($_POST['duration'] ?? 30);
$placement = $_POST['placement'] ?? 'home_top';
$advertId = $_POST['advert_id'] ?? null;

if (empty($name) || empty($email)) {
    http_response_code(400);
    echo json_encode(['error' => 'Name and email are required']);
    exit;
}

try {
    $advertService = new AdvertService($pdo);
    
    $contextData = [];
    if ($advertId) {
        $stmt = $pdo->prepare("SELECT * FROM adverts WHERE id = ?");
        $stmt->execute([$advertId]);
        $advert = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($advert) {
            $contextData = [
                'company_name' => $advert['company_name'],
                'campaign_title' => $advert['title'],
                'advert_id' => $advert['id']
            ];
        }
    }

    $advertService->sendQuotation($email, $name, $duration, $placement, $contextData);
    
    // Return to dashboard with success message
    header('Location: ' . BASE_PATH . '/admin/sales?success=Quote sent successfully');
    exit;
} catch (Exception $e) {
    header('Location: ' . BASE_PATH . '/admin/sales?error=' . urlencode($e->getMessage()));
    exit;
}
?>
