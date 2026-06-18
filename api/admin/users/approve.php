<?php
/**
 * Approve User & Send Immediate Email
 * REALTIME EMAIL TRIGGER
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EmailService.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';
require_once __DIR__ . '/../../../middleware/csrf.php';
require_once __DIR__ . '/../../../middleware/rate-limit.php';

header('Content-Type: application/json');

// CSRF and rate limiting protection
if (!CSRF::validate() || !RateLimit::check()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden', 'error_code' => 'SECURITY_001']);
    exit;
}

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden', 'error_code' => 'AUTH_001']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$userId = $input['user_id'] ?? 0;

if (empty($userId)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("
        SELECT id, name, email, role, selected_package, current_school
        FROM users 
        WHERE id = ?
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    $stmt = $pdo->prepare("
        UPDATE users 
        SET approval_status = 'approved', status = 'active', updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$userId]);
    
    $notificationService = new NotificationService($pdo);
    $notificationService->createUserNotification(
        $userId,
        'Account Approved!',
        'Congratulations! Your registration has been approved. You can now access all features.',
        'approval',
        null
    );
    
    $emailService = new EmailService($pdo);
    $emailSent = false;
    
    try {
        error_log("[v0] Sending approval email to {$user['email']}...");
        $emailSent = $emailService->send(
            $user['email'], 
            'Registration Approved - Welcome to iTransfer Namibia!', 
            'registration_approved', 
            [
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'package' => $user['selected_package'] ?? 'free',
                'school' => $user['current_school'] ?? ''
            ]
        );
        
        if ($emailSent) {
            error_log("[SUCCESS] Approval email sent to {$user['email']}");
        } else {
            error_log("[WARNING] Approval email failed for {$user['email']} - queued for later");
        }
    } catch (Exception $e) {
        error_log("[ERROR] Email sending failed: " . $e->getMessage());
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'User approved successfully' . ($emailSent ? ' and email sent' : ' (email queued)'),
        'email_sent' => $emailSent
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("[v0] Approval error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'error_code' => 'APPR_001']);
}
?>
