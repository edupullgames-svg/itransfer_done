<?php
/**
 * Transfer Approval API
 * Approve/reject transfer requests with workflow
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$transferId = $data['transfer_id'] ?? null;
$action = $data['action'] ?? null; // 'approve' or 'reject'
$notes = $data['notes'] ?? '';

if (!$transferId || !$action) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Transfer ID and action are required']);
    exit;
}

$adminId = Auth::id();
$adminUser = Auth::user();

try {
    $pdo->beginTransaction();
    
    // Get transfer details
    $stmt = $pdo->prepare("
        SELECT tr.*, u.name as user_name, u.email as user_email,
            s1.name as current_school, s2.name as desired_school
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN schools s1 ON tr.current_school_id = s1.id
        LEFT JOIN schools s2 ON tr.desired_school_id = s2.id
        WHERE tr.id = ?
    ");
    $stmt->execute([$transferId]);
    $transfer = $stmt->fetch();
    
    if (!$transfer) {
        throw new Exception('Transfer request not found');
    }
    
    $newStatus = $action === 'approve' ? 'approved' : 'rejected';
    
    // Update transfer status
    $stmt = $pdo->prepare("
        UPDATE transfer_requests 
        SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$newStatus, $notes, $adminId, $transferId]);
    
    // Create notification
    $notificationService = new NotificationService($pdo);
    $notificationTitle = $action === 'approve' ? 'Transfer Request Approved' : 'Transfer Request Rejected';
    $notificationMessage = $action === 'approve' 
        ? "Your transfer request to {$transfer['desired_school']} has been approved." 
        : "Your transfer request has been rejected. " . ($notes ? "Reason: {$notes}" : '');
    
    $notificationService->createUserNotification(
        $transfer['user_id'],
        $notificationTitle,
        $notificationMessage,
        'transfer',
        $transferId
    );
    
    // Send email
    $emailService = new EmailService($pdo);
    $emailService->send(
        $transfer['user_email'],
        $notificationTitle,
        'transfer_' . $newStatus,
        [
            'name' => $transfer['user_name'],
            'current_school' => $transfer['current_school'],
            'desired_school' => $transfer['desired_school'],
            'notes' => $notes,
            'admin_name' => $adminUser['name']
        ]
    );
    
    // Log action
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, created_at)
        VALUES (?, ?, 'transfer_request', ?, ?, NOW())
    ");
    $stmt->execute([
        $adminId,
        'transfer_' . $newStatus,
        $transferId,
        json_encode(['user_id' => $transfer['user_id'], 'notes' => $notes])
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Transfer request ' . $newStatus . ' successfully'
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Transfer approval error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
