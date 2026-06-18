<?php
/**
 * Upgrade User Plan & Send Immediate Email
 * REALTIME EMAIL TRIGGER
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EmailService.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';

header('Content-Type: application/json');

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$userId = $input['user_id'] ?? 0;
$newPlan = $input['plan'] ?? '';

if (empty($userId) || empty($newPlan)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID and plan are required']);
    exit;
}

if (!in_array($newPlan, ['free', 'standard', 'premium', 'ultimate'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid plan type']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("SELECT id, name, email, selected_package FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    $oldPlan = $user['selected_package'] ?? 'free';
    
    $stmt = $pdo->prepare("
        UPDATE users 
        SET selected_package = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$newPlan, $userId]);
    
    $stmt = $pdo->prepare("
        INSERT INTO subscriptions (user_id, plan_type, status, start_date, created_at)
        VALUES (?, ?, 'active', NOW(), NOW())
        ON DUPLICATE KEY UPDATE 
            plan_type = VALUES(plan_type),
            status = 'active',
            start_date = NOW()
    ");
    $stmt->execute([$userId, $newPlan]);
    
    $notificationService = new NotificationService($pdo);
    $notificationService->createUserNotification(
        $userId,
        'Plan Upgraded!',
        "Your account has been upgraded to {$newPlan} plan. Enjoy your new features!",
        'upgrade',
        null
    );
    
    $emailService = new EmailService($pdo);
    $emailSent = false;
    
    try {
        error_log("[v0] Sending upgrade email to {$user['email']}...");
        $emailSent = $emailService->send(
            $user['email'], 
            "Welcome to {$newPlan} Plan!", 
            'subscription_upgraded', 
            [
                'name' => $user['name'],
                'old_plan' => $oldPlan,
                'new_plan' => $newPlan
            ]
        );
        
        if ($emailSent) {
            error_log("[SUCCESS] Upgrade email sent to {$user['email']}");
        } else {
            error_log("[WARNING] Upgrade email failed for {$user['email']} - queued for later");
        }
    } catch (Exception $e) {
        error_log("[ERROR] Email sending failed: " . $e->getMessage());
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => "User upgraded to {$newPlan} plan" . ($emailSent ? ' and email sent' : ' (email queued)'),
        'email_sent' => $emailSent
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("[v0] Upgrade error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
