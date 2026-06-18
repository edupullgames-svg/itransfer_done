<?php
/**
 * User Self-Downgrade API
 * Allows users to downgrade their own subscription in real-time
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';

header('Content-Type: application/json');

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $userId = $_SESSION['user_id'];
    $data = json_decode(file_get_contents('php://input'), true);
    $targetPlan = strtolower($data['target_plan'] ?? 'free');
    $reason = $data['reason'] ?? 'User requested downgrade';
    
    // Validate target plan
    $validPlans = ['free', 'standard'];
    if (!in_array($targetPlan, $validPlans)) {
        throw new Exception('Invalid target plan');
    }
    
    // Get current plan
    $currentPlan = PlanHelper::getUserPlan($pdo, $userId);
    
    // Can only downgrade to a lower plan
    $planOrder = ['free' => 0, 'standard' => 1, 'premium' => 2, 'ultimate' => 3];
    if (($planOrder[$targetPlan] ?? 0) >= ($planOrder[$currentPlan] ?? 0)) {
        throw new Exception('You can only downgrade to a lower plan');
    }
    
    // Get user info
    $stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    // Perform downgrade
    if ($targetPlan === 'free') {
        $result = PlanHelper::downgradeToFree($pdo, $userId, $reason);
    } else {
        // Downgrade to standard from premium
        $pdo->beginTransaction();
        
        $endDate = date('Y-m-d H:i:s', strtotime('+30 days'));
        
        $stmt = $pdo->prepare("
            UPDATE users SET 
                subscription_plan = 'standard',
                selected_package = 'standard',
                is_premium = 0,
                premium_expires_at = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$endDate, $userId]);
        
        $stmt = $pdo->prepare("
            UPDATE subscriptions SET 
                plan = 'standard',
                plan_type = 'standard',
                updated_at = NOW()
            WHERE user_id = ? AND status = 'active'
        ");
        $stmt->execute([$userId]);
        
        // Cancel excess requests (standard allows 5)
        $stmt = $pdo->prepare("
            SELECT id FROM transfer_requests 
            WHERE user_id = ? AND status = 'active' 
            ORDER BY created_at ASC
        ");
        $stmt->execute([$userId]);
        $activeRequests = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($activeRequests) > 5) {
            $requestsToCancel = array_slice($activeRequests, 5);
            $placeholders = implode(',', array_fill(0, count($requestsToCancel), '?'));
            $stmt = $pdo->prepare("
                UPDATE transfer_requests SET 
                    status = 'cancelled',
                    notes = CONCAT(COALESCE(notes, ''), ' [Cancelled due to plan downgrade]'),
                    updated_at = NOW()
                WHERE id IN ($placeholders)
            ");
            $stmt->execute($requestsToCancel);
        }
        
        // Log the action
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, details, ip_address, created_at)
            VALUES (?, 'self_downgrade', ?, ?, NOW())
        ");
        $stmt->execute([
            $userId,
            json_encode(['from' => $currentPlan, 'to' => 'standard', 'reason' => $reason]),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
        
        // Create notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, created_at)
            VALUES (?, 'Plan Changed', 'Your plan has been changed to Standard.', 'subscription', NOW())
        ");
        $stmt->execute([$userId]);
        
        $pdo->commit();
        
        $result = ['success' => true];
    }
    
    if (!$result['success']) {
        throw new Exception($result['message'] ?? 'Downgrade failed');
    }
    
    // Send confirmation email
    try {
        if (file_exists(__DIR__ . '/../../includes/EmailService.php')) {
            require_once __DIR__ . '/../../includes/EmailService.php';
            $emailService = new EmailService($pdo);
            $emailService->sendDowngradeEmail($user['email'], $user['name'], $targetPlan, $reason);
        }
    } catch (Exception $e) {
        error_log("Self-downgrade email error: " . $e->getMessage());
    }
    
    echo json_encode([
        'success' => true,
        'message' => "Your plan has been changed to " . ucfirst($targetPlan),
        'new_plan' => $targetPlan,
        'previous_plan' => $currentPlan
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Self-downgrade error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
