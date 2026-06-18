<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AuditLogger.php';
require_once __DIR__ . '/../../includes/NotificationService.php';
require_once __DIR__ . '/../../includes/EmailService.php';

header('Content-Type: application/json');

try {
    $auth = new Auth();
    if (!$auth->isAdmin() && !$auth->isAccountManager()) {
        throw new Exception('Admin or Account Manager access required');
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $transferId = $input['id'] ?? null;
    $status = $input['status'] ?? null;
    $adminNotes = $input['admin_notes'] ?? null;
    
    if (!$transferId) {
        throw new Exception('Transfer ID is required');
    }
    
    // Get current transfer data
    $stmt = $pdo->prepare("SELECT * FROM transfer_requests WHERE id = ?");
    $stmt->execute([$transferId]);
    $transfer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$transfer) {
        throw new Exception('Transfer request not found');
    }
    
    $pdo->beginTransaction();
    
    // Update transfer
    if ($status) {
        $stmt = $pdo->prepare("
            UPDATE transfer_requests 
            SET status = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$status, $transferId]);
        
        // Send notification to user
        $notif = new NotificationService($pdo);
        $email = new EmailService($pdo);
        
        $messages = [
            'approved' => 'Your transfer request has been approved by admin!',
            'rejected' => 'Your transfer request has been reviewed.',
            'completed' => 'Your transfer has been completed!'
        ];
        
        if (isset($messages[$status])) {
            $notif->createUserNotification(
                $transfer['user_id'],
                'Transfer Request Update',
                $messages[$status],
                'info',
                BASE_PATH . '/dashboard/transfers'
            );
            
            // Send email
            $user = $pdo->query("SELECT * FROM users WHERE id = {$transfer['user_id']}")->fetch();
            $email->send(
                $user['email'],
                'Transfer Request Update',
                'transfer_status',
                [
                    'name' => $user['name'],
                    'status' => $status,
                    'message' => $messages[$status]
                ]
            );
        }
        
        // Audit log
        $logger = new AuditLogger($pdo);
        $logger->log(
            Auth::id(),
            'UPDATE_TRANSFER',
            "Updated transfer #{$transferId} status to {$status}"
        );
    }
    
    // Update admin notes
    if ($adminNotes !== null) {
        $stmt = $pdo->prepare("UPDATE transfer_requests SET admin_notes = ? WHERE id = ?");
        $stmt->execute([$adminNotes, $transferId]);
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Transfer updated successfully'
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("[v0] Transfer update error: " . $e->getMessage());
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
