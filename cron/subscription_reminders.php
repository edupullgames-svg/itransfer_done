<?php
/**
 * Subscription Reminder Cron Job
 * Run daily: 0 8 * * * php /path/to/cron/subscription_reminders.php
 * 
 * Sends reminders for expiring subscriptions and handles automatic expiration
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/EmailService.php';
require_once __DIR__ . '/../includes/NotificationService.php';

echo "Starting Subscription Reminder Job - " . date('Y-m-d H:i:s') . "\n";

$emailService = new EmailService();
$notificationService = new NotificationService($pdo);

// 1. Send reminder for subscriptions expiring in 7 days
echo "Processing 7-day expiry reminders...\n";
try {
    $stmt = $pdo->query("
        SELECT u.id, u.name, u.email, s.plan, s.expires_at
        FROM users u
        JOIN subscriptions s ON u.id = s.user_id
        WHERE s.status = 'active'
        AND s.expires_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)
        AND NOT EXISTS (
            SELECT 1 FROM email_logs el 
            WHERE el.user_id = u.id 
            AND el.template = 'subscription_expiring_soon' 
            AND el.sent_at > DATE_SUB(NOW(), INTERVAL 3 DAY)
        )
    ");
    $expiringUsers = $stmt->fetchAll();
    
    foreach ($expiringUsers as $user) {
        $daysLeft = ceil((strtotime($user['expires_at']) - time()) / 86400);
        
        $emailService->send($user['email'], 'Your Subscription Expires Soon!', 'subscription_expiring_soon', [
            'name' => $user['name'],
            'plan' => ucfirst($user['plan']),
            'days_left' => $daysLeft,
            'expiry_date' => date('F j, Y', strtotime($user['expires_at'])),
            'renew_url' => BASE_URL . '/dashboard/subscription'
        ]);
        
        $notificationService->createUserNotification(
            $user['id'],
            "Subscription Expiring in {$daysLeft} Days",
            "Your {$user['plan']} subscription will expire on " . date('M j', strtotime($user['expires_at'])) . ". Renew now to avoid interruption.",
            'warning',
            '/dashboard/subscription'
        );
        
        // Log email
        $stmt = $pdo->prepare("INSERT INTO email_logs (user_id, template, sent_at) VALUES (?, 'subscription_expiring_soon', NOW())");
        $stmt->execute([$user['id']]);
        
        echo "  - Sent reminder to {$user['email']} ({$daysLeft} days left)\n";
    }
    echo "Sent " . count($expiringUsers) . " expiry reminders\n";
} catch (Exception $e) {
    echo "Error processing expiry reminders: " . $e->getMessage() . "\n";
}

// 2. Process expired subscriptions
echo "Processing expired subscriptions...\n";
try {
    $stmt = $pdo->query("
        SELECT u.id, u.name, u.email, s.id as sub_id, s.plan
        FROM users u
        JOIN subscriptions s ON u.id = s.user_id
        WHERE s.status = 'active'
        AND s.expires_at < NOW()
    ");
    $expiredUsers = $stmt->fetchAll();
    
    foreach ($expiredUsers as $user) {
        // Update subscription status
        $pdo->prepare("UPDATE subscriptions SET status = 'expired' WHERE id = ?")->execute([$user['sub_id']]);
        
        // Downgrade user to free plan
        $pdo->prepare("UPDATE users SET selected_package = 'free', subscription_plan = 'free' WHERE id = ?")->execute([$user['id']]);
        
        // Send notification
        $emailService->send($user['email'], 'Your Subscription Has Expired', 'subscription_expired', [
            'name' => $user['name'],
            'plan' => ucfirst($user['plan']),
            'renew_url' => BASE_URL . '/dashboard/subscription'
        ]);
        
        $notificationService->createUserNotification(
            $user['id'],
            "Subscription Expired",
            "Your {$user['plan']} subscription has expired. Renew now to restore your premium features.",
            'error',
            '/dashboard/subscription'
        );
        
        echo "  - Expired subscription for {$user['email']}\n";
    }
    echo "Processed " . count($expiredUsers) . " expired subscriptions\n";
} catch (Exception $e) {
    echo "Error processing expired subscriptions: " . $e->getMessage() . "\n";
}

// 3. Send 30-day re-engagement for expired premium users
echo "Processing 30-day re-engagement...\n";
try {
    $stmt = $pdo->query("
        SELECT u.id, u.name, u.email, s.plan, s.expires_at
        FROM users u
        JOIN subscriptions s ON u.id = s.user_id
        WHERE s.status = 'expired'
        AND s.expires_at BETWEEN DATE_SUB(NOW(), INTERVAL 35 DAY) AND DATE_SUB(NOW(), INTERVAL 25 DAY)
        AND NOT EXISTS (
            SELECT 1 FROM email_logs el 
            WHERE el.user_id = u.id 
            AND el.template = 'we_miss_you_premium' 
            AND el.sent_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
        )
    ");
    $lapsedUsers = $stmt->fetchAll();
    
    foreach ($lapsedUsers as $user) {
        $emailService->send($user['email'], 'We Miss You! Special Offer Inside', 'we_miss_you', [
            'name' => $user['name'],
            'message' => "It's been 30 days since your {$user['plan']} subscription expired. We've added new features and improved matching. Come back and get 10% off your next subscription!",
            'days_inactive' => 30,
            'login_url' => BASE_URL . '/dashboard/subscription?offer=comeback10'
        ]);
        
        $stmt = $pdo->prepare("INSERT INTO email_logs (user_id, template, sent_at) VALUES (?, 'we_miss_you_premium', NOW())");
        $stmt->execute([$user['id']]);
        
        echo "  - Sent re-engagement to {$user['email']}\n";
    }
    echo "Sent " . count($lapsedUsers) . " re-engagement emails\n";
} catch (Exception $e) {
    echo "Error processing re-engagement: " . $e->getMessage() . "\n";
}

echo "Subscription Reminder Job Complete - " . date('Y-m-d H:i:s') . "\n";
