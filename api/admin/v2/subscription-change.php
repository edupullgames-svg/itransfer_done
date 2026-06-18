<?php
session_start();
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/AdminActivityLogger.php';

header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$adminId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method !== 'POST') {
        throw new Exception('Method not allowed');
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $userId = $input['user_id'] ?? 0;
    $newPlan = $input['new_plan'] ?? '';
    $reason = $input['reason'] ?? '';
    
    if (!$userId || !$newPlan) {
        throw new Exception('User ID and new plan are required');
    }
    
    if (!in_array($newPlan, ['free', 'standard', 'premium', 'ultimate'])) {
        throw new Exception('Invalid plan type');
    }
    
    // Get current subscription
    $stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE user_id = ? AND status = 'active'");
    $stmt->execute([$userId]);
    $currentSub = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$currentSub) {
        throw new Exception('No active subscription found');
    }
    
    $oldPlan = $currentSub['plan'];
    
    // Start transaction
    $pdo->beginTransaction();
    
    // Update subscription
    $stmt = $pdo->prepare("
        UPDATE subscriptions 
        SET plan = ?, 
            changed_by = ?, 
            change_reason = ?
        WHERE id = ?
    ");
    $stmt->execute([$newPlan, $adminId, $reason, $currentSub['id']]);
    
    // Record in history
    $stmt = $pdo->prepare("
        INSERT INTO subscription_history 
        (subscription_id, user_id, old_plan, new_plan, changed_by, change_reason)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $currentSub['id'],
        $userId,
        $oldPlan,
        $newPlan,
        $adminId,
        $reason
    ]);
    
    // Log activity
    $logger = new AdminActivityLogger($pdo);
    $logger->log($userId, $adminId, 'update', 'subscription', $currentSub['id'],
        "Subscription changed from {$oldPlan} to {$newPlan}",
        json_encode(['old_plan' => $oldPlan, 'new_plan' => $newPlan, 'reason' => $reason])
    );
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "Subscription changed from {$oldPlan} to {$newPlan}"
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
