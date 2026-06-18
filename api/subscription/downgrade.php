<?php
/**
 * Downgrade subscription API
 * Handles downgrading from Premium to Standard or Free
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EmailService.php';
require_once __DIR__ . '/../../includes/NotificationService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user = Auth::user();
$userId = $user['id'];

// Get JSON body
$input = json_decode(file_get_contents('php://input'), true);
$targetPlan = $input['plan'] ?? '';

// Validate target plan - can downgrade to standard or free
$validDowngradePlans = ['standard', 'free'];
if (!in_array($targetPlan, $validDowngradePlans)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid downgrade plan selected']);
    exit;
}

// Get current plan
$stmt = $pdo->prepare("
    SELECT subscription_plan, selected_package 
    FROM users WHERE id = ?
");
$stmt->execute([$userId]);
$userData = $stmt->fetch();
$currentPlan = strtolower($userData['subscription_plan'] ?? $userData['selected_package'] ?? 'free');

// Define plan hierarchy
$planHierarchy = ['free' => 0, 'standard' => 1, 'premium' => 2, 'ultimate' => 3];

// Validate that this is actually a downgrade
if (!isset($planHierarchy[$currentPlan]) || !isset($planHierarchy[$targetPlan])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid plan configuration']);
    exit;
}

if ($planHierarchy[$targetPlan] >= $planHierarchy[$currentPlan]) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'This is not a valid downgrade. Target plan must be lower than current plan.']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Expire current subscription
    $stmt = $pdo->prepare("
        UPDATE subscriptions 
        SET status = 'cancelled', end_date = NOW() 
        WHERE user_id = ? AND status = 'active'
    ");
    $stmt->execute([$userId]);
    
    $isPremium = ($targetPlan === 'premium' || $targetPlan === 'ultimate') ? 1 : 0;
    $stmt = $pdo->prepare("
        UPDATE users 
        SET selected_package = ?, 
            subscription_plan = ?,
            is_premium = ?
        WHERE id = ?
    ");
    $stmt->execute([$targetPlan, $targetPlan, $isPremium, $userId]);
    
    // If downgrading to standard (not free), create a new subscription record
    if ($targetPlan === 'standard') {
        $stmt = $pdo->prepare("
            INSERT INTO subscriptions (user_id, plan, status, start_date, end_date, created_at)
            VALUES (?, 'standard', 'active', NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), NOW())
        ");
        $stmt->execute([$userId]);
    }
    
    // Log to audit
    $stmt = $pdo->prepare("
        INSERT INTO audit_logs (actor_id, action, ip_address, payload, created_at)
        VALUES (?, 'subscription_downgraded', ?, ?, NOW())
    ");
    $stmt->execute([
        $userId,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        json_encode([
            'from_plan' => $currentPlan,
            'to_plan' => $targetPlan
        ])
    ]);
    
    $pdo->commit();
    
    try {
        $emailService = new EmailService();
        $emailService->send(
            $user['email'],
            "Subscription Updated — You Are Now on " . ucfirst($targetPlan),
            'subscription_downgrade',
            [
                'name' => $user['name'],
                'old_plan' => ucfirst($currentPlan),
                'new_plan' => ucfirst($targetPlan),
                'effective_date' => date('F j, Y')
            ]
        );
    } catch (Exception $e) {
        error_log('Email error on downgrade: ' . $e->getMessage());
    }
    
    // Create user notification
    try {
        $notifService = new NotificationService($pdo);
        $notifService->notify(
            $userId,
            'Subscription Updated',
            "Your plan has been changed from " . ucfirst($currentPlan) . " to " . ucfirst($targetPlan) . ".",
            'subscription',
            null,
            BASE_PATH . '/dashboard/subscription'
        );
    } catch (Exception $e) {
        error_log('Notification error on downgrade: ' . $e->getMessage());
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Your plan has been downgraded to ' . ucfirst($targetPlan) . ' successfully.'
    ]);
    
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Downgrade error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to downgrade plan. Please try again.']);
}
