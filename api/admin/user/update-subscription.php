<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$userId = $data['user_id'] ?? null;
$newPlan = $data['plan'] ?? null;

if (!$userId || !in_array($newPlan, ['free', 'premium'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Get current plan
    $stmt = $pdo->prepare("SELECT plan FROM subscriptions WHERE user_id = ? AND status = 'active'");
    $stmt->execute([$userId]);
    $currentPlan = $stmt->fetchColumn() ?: 'free';

    if ($currentPlan === $newPlan) {
        echo json_encode(['success' => true, 'message' => 'User is already on this plan']);
        exit;
    }

    // Update or Insert Subscription
    $stmt = $pdo->prepare("
        INSERT INTO subscriptions (user_id, plan, start_date, status) 
        VALUES (?, ?, CURDATE(), 'active')
        ON DUPLICATE KEY UPDATE plan = ?, status = 'active'
    ");
    $stmt->execute([$userId, $newPlan, $newPlan]);

    // Log the change
    $stmt = $pdo->prepare("
        INSERT INTO subscription_logs (user_id, admin_id, old_plan, new_plan, reason)
        VALUES (?, ?, ?, ?, 'Admin manual update')
    ");
    $stmt->execute([$userId, Auth::id(), $currentPlan, $newPlan]);

    // Add Audit Log
    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->execute([Auth::id(), 'update_subscription', "Updated user #$userId to $newPlan", $_SERVER['REMOTE_ADDR']]);

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => "Subscription updated to " . ucfirst($newPlan)]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
