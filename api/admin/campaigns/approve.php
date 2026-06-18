<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

// Auth Check
requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$advertId = $data['id'] ?? null;

if (!$advertId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing advert ID']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmtAd = $pdo->prepare("
        UPDATE adverts 
        SET status = 'active',
            moderation_status = 'approved',
            moderated_by = ?,
            moderated_at = NOW()
        WHERE id = ?
    ");
    $stmtAd->execute([$currentUser['id'], $advertId]);

    // 2. Update Invoice Status
    try {
        $stmtInv = $pdo->prepare("UPDATE invoices SET status = 'paid', paid_at = NOW() WHERE advert_id = ?");
        $stmtInv->execute([$advertId]);
    } catch (PDOException $e) {
        if ($e->getCode() == '42S22') {
            $pdo->exec("ALTER TABLE invoices ADD COLUMN paid_at DATETIME DEFAULT NULL");
            $stmtInv = $pdo->prepare("UPDATE invoices SET status = 'paid', paid_at = NOW() WHERE advert_id = ?");
            $stmtInv->execute([$advertId]);
        } else {
            throw $e;
        }
    }

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Campaign approved and activated']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
