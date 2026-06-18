<?php
/**
 * Adverts Expiry Check Cron Job
 * Run this daily to check for expired adverts and send renewal reminders
 * 
 * Setup in crontab:
 * 0 2 * * * /usr/bin/php /path/to/cron/adverts-expiry-check.php >> /var/log/adverts-cron.log 2>&1
 */

require_once __DIR__ . '/../config.php';

// Ensure this runs only from CLI
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from the command line.');
}

echo "[" . date('Y-m-d H:i:s') . "] Starting adverts expiry check...\n";

try {
    // 1. Mark expired adverts
    $stmt = $pdo->prepare("
        UPDATE adverts 
        SET status = 'expired',
            updated_at = CURRENT_TIMESTAMP
        WHERE status = 'active' 
        AND end_date < CURDATE()
    ");
    $stmt->execute();
    $expired_count = $stmt->rowCount();
    
    if ($expired_count > 0) {
        echo "  - Marked {$expired_count} adverts as expired\n";
        
        // Log status changes
        $stmt = $pdo->prepare("
            INSERT INTO advert_status_history (advert_id, old_status, new_status, reason, changed_at)
            SELECT id, 'active', 'expired', 'Automatic expiry - end date reached', CURRENT_TIMESTAMP
            FROM adverts
            WHERE status = 'expired' 
            AND updated_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
        ");
        $stmt->execute();
    }

    // 2. Queue expiry notifications for newly expired adverts
    $stmt = $pdo->prepare("
        INSERT INTO advert_notifications (advert_id, notification_type, recipient_email, subject, message, scheduled_for)
        SELECT 
            a.id,
            'expired',
            a.contact_email,
            CONCAT('Your Advertisement \"', a.title, '\" Has Expired'),
            CONCAT(
                'Hello,\n\n',
                'Your advertisement \"', a.title, '\" for ', a.company_name, ' has expired.\n\n',
                'Campaign Details:\n',
                '- Duration: ', a.duration_days, ' days\n',
                '- Started: ', DATE_FORMAT(a.start_date, '%M %d, %Y'), '\n',
                '- Ended: ', DATE_FORMAT(a.end_date, '%M %d, %Y'), '\n',
                '- Total Impressions: ', FORMAT(a.impressions, 0), '\n',
                '- Total Clicks: ', FORMAT(a.clicks, 0), '\n',
                '- CTR: ', ROUND((a.clicks / NULLIF(a.impressions, 0)) * 100, 2), '%\n\n',
                'To renew your advertisement, please contact our team.\n\n',
                'Best regards,\n',
                'iTransfer Namibia Team'
            ),
            NOW()
        FROM adverts a
        WHERE a.status = 'expired'
        AND a.updated_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
        AND NOT EXISTS (
            SELECT 1 FROM advert_notifications 
            WHERE advert_id = a.id 
            AND notification_type = 'expired'
        )
    ");
    $stmt->execute();
    $notification_count = $stmt->rowCount();
    
    if ($notification_count > 0) {
        echo "  - Queued {$notification_count} expiry notification emails\n";
    }

    // 3. Send renewal reminders (7 days before expiry)
    $stmt = $pdo->prepare("
        INSERT INTO advert_notifications (advert_id, notification_type, recipient_email, subject, message, scheduled_for)
        SELECT 
            a.id,
            'renewal_reminder',
            a.contact_email,
            CONCAT('Reminder: Your Advertisement \"', a.title, '\" Expires Soon'),
            CONCAT(
                'Hello,\n\n',
                'This is a friendly reminder that your advertisement \"', a.title, '\" will expire in 7 days.\n\n',
                'Expiry Date: ', DATE_FORMAT(a.end_date, '%M %d, %Y'), '\n',
                'Days Remaining: ', DATEDIFF(a.end_date, CURDATE()), '\n\n',
                'Current Performance:\n',
                '- Impressions: ', FORMAT(a.impressions, 0), '\n',
                '- Clicks: ', FORMAT(a.clicks, 0), '\n',
                '- CTR: ', ROUND((a.clicks / NULLIF(a.impressions, 0)) * 100, 2), '%\n\n',
                'To extend your campaign, please contact our team before the expiry date.\n\n',
                'Best regards,\n',
                'iTransfer Namibia Team'
            ),
            NOW()
        FROM adverts a
        WHERE a.status = 'active'
        AND a.end_date = DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        AND NOT EXISTS (
            SELECT 1 FROM advert_notifications 
            WHERE advert_id = a.id 
            AND notification_type = 'renewal_reminder'
            AND created_at >= DATE_SUB(NOW(), INTERVAL 8 DAY)
        )
    ");
    $stmt->execute();
    $reminder_count = $stmt->rowCount();
    
    if ($reminder_count > 0) {
        echo "  - Queued {$reminder_count} renewal reminder emails\n";
    }

    // 4. Process pending notifications (send emails)
    $stmt = $pdo->query("
        SELECT * FROM advert_notifications
        WHERE status = 'pending'
        AND (scheduled_for IS NULL OR scheduled_for <= NOW())
        AND attempts < 3
        ORDER BY created_at ASC
        LIMIT 50
    ");
    $pending_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sent_count = 0;
    $failed_count = 0;

    foreach ($pending_notifications as $notification) {
        try {
            // Send email using your mail system
            $to = $notification['recipient_email'];
            $subject = $notification['subject'];
            $message = $notification['message'];
            
            // Use your existing mail function
            $headers = "From: noreply@itransfer.na\r\n";
            $headers .= "Reply-To: support@itransfer.na\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion();
            
            $mail_sent = mail($to, $subject, $message, $headers);
            
            if ($mail_sent) {
                $stmt = $pdo->prepare("
                    UPDATE advert_notifications 
                    SET status = 'sent', sent_at = NOW(), attempts = attempts + 1
                    WHERE id = ?
                ");
                $stmt->execute([$notification['id']]);
                $sent_count++;
            } else {
                throw new Exception('Mail function returned false');
            }
            
        } catch (Exception $e) {
            $stmt = $pdo->prepare("
                UPDATE advert_notifications 
                SET attempts = attempts + 1, 
                    last_error = ?,
                    status = CASE WHEN attempts >= 2 THEN 'failed' ELSE 'pending' END
                WHERE id = ?
            ");
            $stmt->execute([$e->getMessage(), $notification['id']]);
            $failed_count++;
            echo "  - Email send failed for notification #{$notification['id']}: {$e->getMessage()}\n";
        }
    }

    if ($sent_count > 0) {
        echo "  - Sent {$sent_count} notification emails\n";
    }
    
    if ($failed_count > 0) {
        echo "  - Failed to send {$failed_count} notification emails (will retry)\n";
    }

    echo "[" . date('Y-m-d H:i:s') . "] Expiry check completed successfully\n";
    echo "-------------------------------------------\n";

} catch (Exception $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
    error_log("Adverts expiry check error: " . $e->getMessage());
    exit(1);
}
?>
