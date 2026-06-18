<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$paymentId = $_GET['payment_id'] ?? null;

if ($paymentId) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.status, p.plan_type, p.admin_notes, p.approved_at,
                   u.subscription_plan, u.selected_package
            FROM payments p
            JOIN users u ON p.user_id = u.id
            WHERE p.id = ? AND p.user_id = ?
        ");
        $stmt->execute([$paymentId, $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'Payment not found']);
            exit;
        }

        echo json_encode([
            'success' => true,
            'status' => $result['status'],
            'plan' => $result['plan_type'],
            'approved_at' => $result['approved_at'],
            'current_plan' => $result['subscription_plan'] ?? $result['selected_package'],
            'admin_notes' => $result['admin_notes']
        ]);
        exit;
    } catch (Exception $e) {
        error_log('Payment status check error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server error']);
        exit;
    }
}

require_once __DIR__ . '/../../includes/SubscriptionService.php';
$service = new SubscriptionService($pdo);
$status = $service->getStatus($userId);

$stmt = $pdo->prepare("SELECT is_premium, subscription_plan, selected_package FROM users WHERE id = ?");
$stmt->execute([$userId]);
$userData = $stmt->fetch(PDO::FETCH_ASSOC);

$status['is_premium'] = (bool)($userData['is_premium'] ?? false);
$status['current_plan'] = $userData['subscription_plan'] ?? $userData['selected_package'] ?? 'free';
$status['can_post_unlimited'] = in_array(strtolower($status['current_plan']), ['standard', 'premium', 'ultimate']);

echo json_encode(['success' => true, 'data' => $status]);
?>
