<?php
/**
 * User Account Deletion API
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EmailService.php';

header('Content-Type: application/json');

requireLogin();
$user = getCurrentUser();
$userId = $user['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $password = $data['password'] ?? '';
    $reason = $data['reason'] ?? 'User requested deletion';
    
    // Verify password
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $userRecord = $stmt->fetch();
    
    if (!$userRecord || !password_verify($password, $userRecord['password'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid password']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Check for active escrow
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM escrow_offers 
        WHERE (payer_id = ? OR payee_id = ?) 
        AND status IN ('pending', 'accepted', 'awaiting_payment', 'payment_uploaded', 'payment_verified')
    ");
    $stmt->execute([$userId, $userId]);
    if ($stmt->fetchColumn() > 0) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Cannot delete account with active escrow transactions']);
        exit;
    }
    
    // Anonymize user data instead of hard delete
    $anonymizedEmail = 'deleted_' . $userId . '_' . time() . '@deleted.local';
    $stmt = $pdo->prepare("
        UPDATE users SET 
            email = ?,
            name = 'Deleted User',
            phone = NULL,
            persal_number = NULL,
            profile_picture_url = NULL,
            avatar_url = NULL,
            status = 'deleted',
            deleted_at = NOW(),
            deletion_reason = ?
        WHERE id = ?
    ");
    $stmt->execute([$anonymizedEmail, $reason, $userId]);
    
    // Log the deletion
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, description, ip_address, created_at)
        VALUES (?, 'account_deleted', ?, ?, NOW())
    ");
    $stmt->execute([$userId, 'User deleted their account: ' . $reason, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
    
    $pdo->commit();
    
    // Destroy session
    session_destroy();
    
    // Send confirmation email
    try {
        $emailService = new EmailService($pdo);
        $emailService->send($user['email'], 'Account Deleted', 'account_deleted', [
            'name' => $user['name']
        ]);
    } catch (Exception $e) {
        // Email failure shouldn't stop the process
        error_log("Account deletion email error: " . $e->getMessage());
    }
    
    echo json_encode(['success' => true, 'message' => 'Account deleted successfully']);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Account deletion error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error deleting account']);
}
