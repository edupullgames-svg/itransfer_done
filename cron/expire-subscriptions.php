<?php
/**
 * Subscription Expiry Cron Job
 * Run daily: 0 1 * * * php /path/to/cron/expire-subscriptions.php
 * 
 * This job:
 * 1. Finds expired subscriptions
 * 2. Downgrades users to free plan
 * 3. Cancels excess transfer requests
 * 4. Sends real-time email + in-app notifications
 */

// Prevent web access
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('CLI only');
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/PlanHelper.php';
require_once __DIR__ . '/../includes/EmailService.php';

$hasNotificationService = false;
if (file_exists(__DIR__ . '/../includes/NotificationService.php')) {
    require_once __DIR__ . '/../includes/NotificationService.php';
    $hasNotificationService = true;
}

echo "[" . date('Y-m-d H:i:s') . "] Starting subscription expiry check...\n";

try {
    $emailService = new EmailService($pdo);
    $notificationService = $hasNotificationService ? new NotificationService($pdo) : null;
    
    // Find expired subscriptions
    $stmt = $pdo->prepare("
        SELECT DISTINCT s.user_id, s.id as subscription_id, s.plan, s.end_date, u.name, u.email
        FROM subscriptions s
        JOIN users u ON s.user_id = u.id
        WHERE s.status = 'active'
        AND s.end_date IS NOT NULL
        AND s.end_date < NOW()
        AND u.subscription_plan != 'free'
    ");
    $stmt->execute();
    $expiredSubscriptions = $stmt->fetchAll();
    
    echo "Found " . count($expiredSubscriptions) . " expired subscription(s)\n";
    
    $downgraded = 0;
    $emailsSent = 0;
    $errors = 0;
    
    foreach ($expiredSubscriptions as $sub) {
        echo "Processing user {$sub['user_id']} ({$sub['name']})...\n";
        
        try {
            // Perform downgrade
            $result = PlanHelper::downgradeToFree($pdo, $sub['user_id'], 'Subscription expired');
            
            if ($result['success']) {
                $downgraded++;
                echo "  - Downgraded to free plan\n";
                
                if (isset($result['requests_cancelled']) && $result['requests_cancelled'] > 0) {
                    echo "  - Cancelled {$result['requests_cancelled']} transfer request(s)\n";
                }
                
                if ($notificationService) {
                    try {
                        $notificationService->createUserNotification(
                            $sub['user_id'],
                            'Subscription Expired',
                            "Your " . ucfirst($sub['plan']) . " subscription has expired. You've been downgraded to the free plan. Renew now to continue enjoying all features.",
                            'subscription',
                            '/dashboard/subscription'
                        );
                        echo "  - In-app notification sent\n";
                    } catch (Exception $e) {
                        echo "  - In-app notification error: " . $e->getMessage() . "\n";
                    }
                }
                
                try {
                    $sent = $emailService->send(
                        $sub['email'],
                        'Your Subscription Has Expired - Action Required',
                        'subscription_expired',
                        [
                            'name' => $sub['name'],
                            'package' => ucfirst($sub['plan']),
                            'expired_at' => date('F j, Y'),
                            'renew_url' => (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . '/dashboard/subscription'
                        ]
                    );
                    if ($sent) {
                        $emailsSent++;
                        echo "  - Email notification sent\n";
                    } else {
                        echo "  - Email sending failed\n";
                    }
                } catch (Exception $e) {
                    echo "  - Email error: " . $e->getMessage() . "\n";
                }
            } else {
                $errors++;
                echo "  - Downgrade failed: {$result['message']}\n";
            }
        } catch (Exception $e) {
            $errors++;
            echo "  - Error: " . $e->getMessage() . "\n";
            error_log("Subscription expiry error for user {$sub['user_id']}: " . $e->getMessage());
        }
    }
    
    echo "\nChecking for subscriptions expiring soon...\n";
    
    $stmt = $pdo->prepare("
        SELECT DISTINCT s.user_id, s.id as subscription_id, s.plan, s.end_date, u.name, u.email
        FROM subscriptions s
        JOIN users u ON s.user_id = u.id
        WHERE s.status = 'active'
        AND s.end_date IS NOT NULL
        AND s.end_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 3 DAY)
        AND u.subscription_plan != 'free'
        AND NOT EXISTS (
            SELECT 1 FROM email_logs 
            WHERE to_email = u.email 
            AND subject LIKE '%Expires in%' 
            AND sent_at > DATE_SUB(NOW(), INTERVAL 3 DAY)
        )
    ");
    $stmt->execute();
    $expiringSubscriptions = $stmt->fetchAll();
    
    $warningsSent = 0;
    foreach ($expiringSubscriptions as $sub) {
        try {
            $daysLeft = max(0, floor((strtotime($sub['end_date']) - time()) / 86400));
            $sent = $emailService->sendSubscriptionExpiringSoon(
                $sub['email'],
                $sub['name'],
                ucfirst($sub['plan']),
                $sub['end_date']
            );
            if ($sent) {
                $warningsSent++;
                echo "  - Expiry warning sent to {$sub['email']} ({$daysLeft} days left)\n";
            }
            
            // Also send in-app notification
            if ($notificationService) {
                $notificationService->createUserNotification(
                    $sub['user_id'],
                    'Subscription Expiring Soon',
                    "Your " . ucfirst($sub['plan']) . " subscription expires in {$daysLeft} days. Renew now to avoid losing access.",
                    'subscription',
                    '/dashboard/subscription'
                );
            }
        } catch (Exception $e) {
            echo "  - Warning email error: " . $e->getMessage() . "\n";
        }
    }
    
    // Also expire free plan transfer requests that have exceeded 14 days
    echo "\nChecking for expired transfer requests...\n";
    
    $stmt = $pdo->prepare("
        UPDATE transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        SET tr.status = 'expired',
            tr.notes = CONCAT(COALESCE(tr.notes, ''), ' [Auto-expired by system]'),
            tr.updated_at = NOW()
        WHERE tr.status = 'active'
        AND tr.expires_at IS NOT NULL
        AND tr.expires_at < NOW()
    ");
    $stmt->execute();
    $expiredRequests = $stmt->rowCount();
    
    echo "Expired {$expiredRequests} transfer request(s)\n";
    
    // Summary
    echo "\n=== Summary ===\n";
    echo "Subscriptions checked: " . count($expiredSubscriptions) . "\n";
    echo "Users downgraded: {$downgraded}\n";
    echo "Expiry emails sent: {$emailsSent}\n";
    echo "Warning emails sent: {$warningsSent}\n";
    echo "Errors: {$errors}\n";
    echo "Transfer requests expired: {$expiredRequests}\n";
    echo "[" . date('Y-m-d H:i:s') . "] Subscription expiry check completed.\n";
    
} catch (Exception $e) {
    echo "FATAL ERROR: " . $e->getMessage() . "\n";
    error_log("Subscription expiry cron fatal error: " . $e->getMessage());
    exit(1);
}
