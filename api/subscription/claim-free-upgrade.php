<?php
/**
 * Claim Free Premium Upgrade API
 * Standard users who complete milestones can claim 1 month free Premium
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user = getCurrentUser();
$userId = $user['id'];

// Check if user is Standard plan
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$isPremium = PlanHelper::isPremium($userPlan);
$isStandard = PlanHelper::isStandardOrHigher($userPlan) && !$isPremium;

if (!$isStandard) {
    echo json_encode(['success' => false, 'message' => 'This offer is only available for Standard plan users']);
    exit;
}

try {
    // Check milestones
    // 1. Ad clicks >= 10
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM ad_clicks WHERE user_id = ?");
    $stmt->execute([$userId]);
    $adClicks = (int)$stmt->fetchColumn();
    
    // 2. Request views >= 20
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(view_count), 0) FROM transfer_requests WHERE user_id = ?");
    $stmt->execute([$userId]);
    $requestViews = (int)$stmt->fetchColumn();
    
    // 3. Profile completion >= 100%
    $stmt = $pdo->prepare("
        SELECT u.*, p.bio, p.id_number, p.current_school
        FROM users u LEFT JOIN profiles p ON u.id = p.user_id WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $fullUser = $stmt->fetch();
    
    $profileFields = [
        !empty($fullUser['name']),
        !empty($fullUser['email']),
        !empty($fullUser['phone']),
        !empty($fullUser['gender']),
        !empty($fullUser['bio']),
        !empty($fullUser['id_number']),
        !empty($fullUser['profile_picture_url']),
        !empty($fullUser['current_school']),
    ];
    $profileStrength = round((count(array_filter($profileFields)) / count($profileFields)) * 100);
    
    // Verify eligibility
    if ($adClicks < 10 || $requestViews < 20 || $profileStrength < 100) {
        echo json_encode([
            'success' => false, 
            'message' => 'You have not completed all milestones yet',
            'progress' => [
                'ad_clicks' => ['current' => $adClicks, 'required' => 10],
                'request_views' => ['current' => $requestViews, 'required' => 20],
                'profile' => ['current' => $profileStrength, 'required' => 100],
            ]
        ]);
        exit;
    }
    
    // Check if already claimed
    $stmt = $pdo->prepare("SELECT id FROM free_upgrade_claims WHERE user_id = ? AND claimed_at > DATE_SUB(NOW(), INTERVAL 6 MONTH)");
    $stmt->execute([$userId]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You have already claimed this offer recently']);
        exit;
    }
    
    // Create free upgrade claim record
    $stmt = $pdo->prepare("
        INSERT INTO free_upgrade_claims (user_id, upgrade_type, claimed_at) 
        VALUES (?, 'premium_1_month', NOW())
        ON DUPLICATE KEY UPDATE claimed_at = NOW()
    ");
    $stmt->execute([$userId]);
    
    // Update or create subscription to premium for 1 month
    $startDate = date('Y-m-d');
    $endDate = date('Y-m-d', strtotime('+1 month'));
    
    // Check for existing subscription
    $stmt = $pdo->prepare("SELECT id FROM subscriptions WHERE user_id = ? AND status = 'active'");
    $stmt->execute([$userId]);
    $existingSub = $stmt->fetch();
    
    if ($existingSub) {
        // Update existing subscription
        $stmt = $pdo->prepare("
            UPDATE subscriptions 
            SET plan_type = 'premium', 
                end_date = ?,
                notes = CONCAT(COALESCE(notes, ''), '\nFree upgrade claimed on ', NOW())
            WHERE id = ?
        ");
        $stmt->execute([$endDate, $existingSub['id']]);
    } else {
        // Create new subscription
        $stmt = $pdo->prepare("
            INSERT INTO subscriptions (user_id, plan_type, status, start_date, end_date, notes) 
            VALUES (?, 'premium', 'active', ?, ?, 'Free upgrade reward')
        ");
        $stmt->execute([$userId, $startDate, $endDate]);
    }
    
    // Update user's selected_package
    $stmt = $pdo->prepare("UPDATE users SET selected_package = 'premium' WHERE id = ?");
    $stmt->execute([$userId]);
    
    // Log the upgrade
    error_log("Free premium upgrade claimed by user $userId");
    
    echo json_encode([
        'success' => true, 
        'message' => 'Congratulations! Your free Premium month has been activated!',
        'expires' => $endDate
    ]);
    
} catch (Exception $e) {
    error_log("Free upgrade claim error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
