<?php
/**
 * CRM Campaign Cron Job
 * Run daily: 0 9 * * * php /path/to/cron/crm_campaigns.php
 * 
 * Sends engagement emails, upgrade prompts, and re-engagement campaigns
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/CRMService.php';
require_once __DIR__ . '/../includes/EmailService.php';

// Initialize services
$crmService = new CRMService($pdo);
$emailService = new EmailService();

echo "Starting CRM Campaign Job - " . date('Y-m-d H:i:s') . "\n";

// 1. Send "We Miss You" emails to inactive users
echo "Processing inactive users...\n";
$inactiveUsers = $crmService->getInactiveUsers(3); // Inactive for 3+ days
$missYouCount = 0;

foreach ($inactiveUsers as $user) {
    // Check if we already sent this email recently
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM email_logs 
        WHERE user_id = ? AND template = 'we_miss_you' 
        AND sent_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->execute([$user['id']]);
    if ($stmt->fetchColumn() > 0) continue;
    
    // Generate personalized message
    $messages = [
        "We noticed you haven't checked your matches lately. Your perfect transfer partner might be waiting!",
        "Don't give up! Many teachers find their match after consistent searching. Log in and see what's new.",
        "Your dream school is just a match away. We've been working on finding better matches for you.",
        "Missing your colleagues already? Stay connected and find your next teaching opportunity."
    ];
    
    $emailService->send($user['email'], 'We Miss You at iTransfer!', 'we_miss_you', [
        'name' => $user['name'],
        'message' => $messages[array_rand($messages)],
        'days_inactive' => $user['days_inactive'],
        'login_url' => BASE_URL . '/login'
    ]);
    
    // Log the email
    $stmt = $pdo->prepare("INSERT INTO email_logs (user_id, template, sent_at) VALUES (?, 'we_miss_you', NOW())");
    $stmt->execute([$user['id']]);
    
    $missYouCount++;
}
echo "Sent $missYouCount 'We Miss You' emails\n";

// 2. Send upgrade prompts to free users who have been active
echo "Processing upgrade prompts for free users...\n";
$freeActiveUsers = $crmService->getActiveFreePlanUsers(7); // Active in last 7 days
$upgradeCount = 0;

foreach ($freeActiveUsers as $user) {
    // Check if we already sent upgrade email recently
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM email_logs 
        WHERE user_id = ? AND template = 'upgrade_standard' 
        AND sent_at > DATE_SUB(NOW(), INTERVAL 14 DAY)
    ");
    $stmt->execute([$user['id']]);
    if ($stmt->fetchColumn() > 0) continue;
    
    $emailService->send($user['email'], 'Unlock More Features - Upgrade to Standard', 'upgrade_standard', [
        'name' => $user['name'],
        'match_count' => $user['match_count'] ?? 0,
        'upgrade_url' => BASE_URL . '/dashboard/subscription?plan=standard'
    ]);
    
    $stmt = $pdo->prepare("INSERT INTO email_logs (user_id, template, sent_at) VALUES (?, 'upgrade_standard', NOW())");
    $stmt->execute([$user['id']]);
    
    $upgradeCount++;
}
echo "Sent $upgradeCount upgrade prompts to free users\n";

// 3. Send premium upgrade prompts to standard users
echo "Processing premium upgrade prompts...\n";
$standardUsers = $crmService->getActiveStandardUsers(14); // Active standard users
$premiumCount = 0;

foreach ($standardUsers as $user) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM email_logs 
        WHERE user_id = ? AND template = 'upgrade_premium' 
        AND sent_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $stmt->execute([$user['id']]);
    if ($stmt->fetchColumn() > 0) continue;
    
    $emailService->send($user['email'], 'Go Premium - Unlock Escrow & More', 'upgrade_premium', [
        'name' => $user['name'],
        'upgrade_url' => BASE_URL . '/dashboard/subscription?plan=premium'
    ]);
    
    $stmt = $pdo->prepare("INSERT INTO email_logs (user_id, template, sent_at) VALUES (?, 'upgrade_premium', NOW())");
    $stmt->execute([$user['id']]);
    
    $premiumCount++;
}
echo "Sent $premiumCount premium upgrade prompts\n";

// 4. Send weekly digest to active users
if (date('w') == 1) { // Monday
    echo "Processing weekly digest (Monday)...\n";
    $activeUsers = $crmService->getAllActiveUsers(30);
    $digestCount = 0;
    
    foreach ($activeUsers as $user) {
        // Get user's weekly stats
        $stats = $crmService->getUserWeeklyStats($user['id']);
        
        $emailService->send($user['email'], 'Your Weekly Transfer Update', 'weekly_digest', [
            'name' => $user['name'],
            'new_matches' => $stats['new_matches'],
            'profile_views' => $stats['profile_views'],
            'messages' => $stats['messages'],
            'login_url' => BASE_URL . '/login'
        ]);
        
        $digestCount++;
    }
    echo "Sent $digestCount weekly digests\n";
}

// 5. Create in-app notifications for engagement
echo "Creating in-app notifications...\n";
$crmService->createEngagementNotifications();

echo "CRM Campaign Job Complete - " . date('Y-m-d H:i:s') . "\n";
