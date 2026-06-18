<?php
/**
 * Retry Email API
 * Resets email status to retry sending
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user = getCurrentUser();
if (!in_array($user['role'], ['admin', 'super_admin'])) {
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$emailId = $input['email_id'] ?? 0;

if (!$emailId) {
    echo json_encode(['success' => false, 'error' => 'Email ID required']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE email_queue SET status = 'pending' WHERE id = ?");
    $stmt->execute([$emailId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Email status reset to pending'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
