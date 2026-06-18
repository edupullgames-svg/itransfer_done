<?php
/**
 * Admin Update Subscription API
 * Changes a user's subscription plan
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $subscriptionId = $data['subscription_id'] ?? null;
    $newPlan = $data['plan'] ?? null;
    
    if (!$subscriptionId || !$newPlan) {
        throw new Exception('Subscription ID and plan are required');
    }
    
    $validPlans = ['free', 'standard', 'premium'];
    if (!in_array($newPlan, $validPlans)) {
        throw new Exception('Invalid plan');
    }
    
    // Get current subscription
    $stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE id = ?");
    $stmt->execute([$subscriptionId]);
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$subscription) {
        throw new Exception('Subscription not found');
    }
    
    // Update subscription
    $stmt = $pdo->prepare("
        UPDATE subscriptions 
        SET plan = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$newPlan, $subscriptionId]);
    
    // Also update user's selected_package
    $stmt = $pdo->prepare("UPDATE users SET selected_package = ? WHERE id = ?");
    $stmt->execute([$newPlan, $subscription['user_id']]);
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity_log (admin_id, action, details, created_at)
        VALUES (?, 'update_subscription', ?, NOW())
    ");
    $stmt->execute([
        $currentUser['id'],
        json_encode(['subscription_id' => $subscriptionId, 'old_plan' => $subscription['plan'], 'new_plan' => $newPlan])
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Subscription updated successfully']);
    
} catch (Exception $e) {
    error_log("Update subscription error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
