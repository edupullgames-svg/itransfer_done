<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';

requireLogin();
$admin = requireAdminAccess();

$data = json_decode(file_get_contents('php://input'), true);
$escrowId = (int)($data['escrow_id'] ?? 0);

if ($escrowId === 0) {
    jsonResponse(false, 'Invalid escrow ID');
}

try {
    $stmt = $pdo->prepare("SELECT id, offer_reference FROM escrow_offers WHERE id = ?");
    $stmt->execute([$escrowId]);
    $escrow = $stmt->fetch();

    if (!$escrow) {
        jsonResponse(false, 'Escrow not found');
    }

    $stmt = $pdo->prepare("
        UPDATE escrow_offers 
        SET status = 'payment_confirmed', approved_at = NOW(), approved_by = ? 
        WHERE id = ?
    ");
    $stmt->execute([$admin['id'], $escrowId]);

    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'APPROVE_ESCROW', "Approved escrow {$escrow['offer_reference']}");

    jsonResponse(true, 'Escrow approved successfully');

} catch (Exception $e) {
    error_log("Approve escrow error: " . $e->getMessage());
    jsonResponse(false, 'Error approving escrow');
}
?>
