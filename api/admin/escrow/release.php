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
    $stmt = $pdo->prepare("
        SELECT eo.*, u.email as payee_email, u.name as payee_name 
        FROM escrow_offers eo 
        LEFT JOIN users u ON eo.payee_id = u.id 
        WHERE eo.id = ?
    ");
    $stmt->execute([$escrowId]);
    $escrow = $stmt->fetch();

    if (!$escrow) {
        jsonResponse(false, 'Escrow not found');
    }

    $stmt = $pdo->prepare("
        UPDATE escrow_offers 
        SET status = 'completed', released_at = NOW(), released_by = ? 
        WHERE id = ?
    ");
    $stmt->execute([$admin['id'], $escrowId]);

    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'RELEASE_ESCROW', "Released escrow {$escrow['offer_reference']} - Amount: N$ {$escrow['amount']} to {$escrow['payee_name']}");

    jsonResponse(true, 'Funds released successfully to payee');

} catch (Exception $e) {
    error_log("Release escrow error: " . $e->getMessage());
    jsonResponse(false, 'Error releasing escrow');
}
?>
