<?php
// This script should be run daily via cron job
// Example: 0 0 * * * /usr/bin/php /path/to/scripts/cron_daily.php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/EmailService.php';

$emailService = new EmailService();

echo "Starting daily cleanup and notifications...\n";

// 1. Expire Transfer Requests
$stmt = $pdo->prepare("UPDATE transfer_requests SET status = 'expired' WHERE status = 'active' AND expires_at < NOW()");
$stmt->execute();
$expiredCount = $stmt->rowCount();
echo "Expired $expiredCount transfer requests.\n";

// 2. Expire Subscriptions
$stmt = $pdo->prepare("UPDATE subscriptions SET status = 'expired' WHERE status = 'active' AND expires_at < NOW()");
$stmt->execute();
$expiredSubs = $stmt->rowCount();
echo "Expired $expiredSubs subscriptions.\n";

// 3. Send 'Expiring Soon' Emails (3 days before expiration)
$stmt = $pdo->prepare("
    SELECT s.*, u.email, u.name 
    FROM subscriptions s 
    JOIN users u ON s.user_id = u.id 
    WHERE s.status = 'active' 
    AND s.expires_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 3 DAY)
    AND s.reminder_sent = 0
");
$stmt->execute();
$expiringSoon = $stmt->fetchAll();

foreach ($expiringSoon as $sub) {
    $emailService->send($sub['email'], 'Subscription Expiring Soon', 'subscription_expiring_soon', [
        'name' => $sub['name'],
        'plan' => $sub['plan']
    ]);
    
    // Mark reminder as sent
    $updateStmt = $pdo->prepare("UPDATE subscriptions SET reminder_sent = 1 WHERE id = ?");
    $updateStmt->execute([$sub['id']]);
    echo "Sent reminder to {$sub['email']}\n";
}

// 4. Send 'We Miss You' Emails (Users inactive for 30 days)
// Assuming we had a 'last_login_at' column in users table. 
// For now, we'll skip this implementation until that column exists.

echo "Daily cron completed successfully.\n";
?>
