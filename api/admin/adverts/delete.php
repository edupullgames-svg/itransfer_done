<?php
ob_start();
header('Content-Type: application/json; charset=utf-8');


require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

// HARD STOP IF NOT LOGGED IN
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required'
    ]);
    exit;
}

$user = Auth::user();
if (!in_array($user['role'], ['admin', 'super_admin', 'sales_admin'])) {
    ob_clean();
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Read JSON body
$rawBody = file_get_contents('php://input');
$input = json_decode($rawBody, true);
if (!is_array($input)) $input = [];

$advertId = $input['advert_id'] ?? ($_POST['advert_id'] ?? null);



if (!$advertId) {
    ob_clean();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Advert ID is required']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Load advert
    $stmt = $pdo->prepare("SELECT * FROM adverts WHERE id = ?");
    $stmt->execute([$advertId]);
    $advert = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$advert) {
        throw new Exception('Advertisement not found');
    }

    // Delete image if exists
    if (!empty($advert['image_url'])) {
        $imagePath = __DIR__ . '/../../../' . ltrim($advert['image_url'], '/');
        if (file_exists($imagePath)) {
            @unlink($imagePath);
        }
    }

    // Hard delete advert
$stmt = $pdo->prepare("
    DELETE FROM adverts
    WHERE id = ?
");
$stmt->execute([$advertId]);


    // Cancel invoices
    $stmt = $pdo->prepare("
        UPDATE invoices 
        SET status = 'cancelled' 
        WHERE advert_id = ?
    ");
    $stmt->execute([$advertId]);

    $pdo->commit();

    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Advertisement deleted successfully'
    ]);
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    ob_clean();
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit;
}
ob_end_flush();
