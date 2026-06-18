<?php
/**
 * Post Expiration Cron Job
 * Run this file every hour via cPanel Cron Jobs:
 * 0 * * * * /usr/bin/php /home/username/public_html/itransfer/cron/expire_posts.php
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/EmailService.php';

try {
    $emailService = new EmailService();
    
    // Find posts expiring in 24 hours (send warning)
    $stmt = $pdo->prepare("
        SELECT tr.id, tr.user_id, tr.expires_at, u.name, u.email
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        WHERE tr.status = 'active'
        AND tr.expires_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)
        AND tr.expires_at > NOW()
    ");
    $stmt->execute();
    $expiringPosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($expiringPosts as $post) {
        // Send warning email
        $emailService->send($post['email'], 'Your Transfer Request is Expiring Soon', 'post_expiration', [
            'name' => $post['name'],
            'request_id' => $post['id'],
            'expires_at' => date('F j, Y g:i A', strtotime($post['expires_at'])),
            'status' => 'Active'
        ]);

        // Create notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type)
            VALUES (?, ?, ?, 'warning')
        ");
        $stmt->execute([
            $post['user_id'],
            'Transfer Request Expiring Soon',
            'Your transfer request #' . $post['id'] . ' will expire in 24 hours.'
        ]);
    }

    // Expire posts that have passed their expiration date
    $stmt = $pdo->prepare("
        SELECT tr.id, tr.user_id, u.name, u.email
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        WHERE tr.status = 'active'
        AND tr.expires_at IS NOT NULL
        AND tr.expires_at <= NOW()
    ");
    $stmt->execute();
    $expiredPosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($expiredPosts as $post) {
        // Update post status to expired
        $stmt = $pdo->prepare("UPDATE transfer_requests SET status = 'expired' WHERE id = ?");
        $stmt->execute([$post['id']]);

        // Create notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type)
            VALUES (?, ?, ?, 'error')
        ");
        $stmt->execute([
            $post['user_id'],
            'Transfer Request Expired',
            'Your transfer request #' . $post['id'] . ' has expired. You can create a new request from your dashboard.'
        ]);
    }

    echo "Processed " . count($expiringPosts) . " expiring posts and " . count($expiredPosts) . " expired posts.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
