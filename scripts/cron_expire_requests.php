<?php
/**
 * Cron Job: Expire Transfer Requests
 * 
 * This script should be run hourly via a cron job to:
 * 1. Expire transfer requests that have passed their expiration date
 * 2. Send notifications to users whose requests are expiring soon
 * 3. Expire featured listings that have ended
 * 
 * Setup Instructions:
 * 1. In cPanel or your hosting control panel, go to Cron Jobs
 * 2. Add a new cron job with the following command:
 *    /usr/bin/php /path/to/your/site/itransfer/scripts/cron_expire_requests.php
 * 3. Set it to run every hour: 0 * * * *
 * 
 * Or via command line:
 * 0 * * * * /usr/bin/php /path/to/your/site/itransfer/scripts/cron_expire_requests.php
 */

// Prevent direct browser access (only allow CLI or cron)
if (php_sapi_name() !== 'cli' && !isset($_GET['cron_key'])) {
    die('Access denied. This script can only be run via cron job or with valid cron_key.');
}

// Optional: Add a secret key for manual browser execution
// Example: https://popya.org/itransfer/scripts/cron_expire_requests.php?cron_key=your_secret_key
$CRON_SECRET_KEY = 'itransfer_cron_2025'; // Change this to a secure random string
if (isset($_GET['cron_key']) && $_GET['cron_key'] !== $CRON_SECRET_KEY) {
    die('Invalid cron key.');
}

// Load configuration
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Database.php';

// Initialize database connection
$db = Database::getInstance()->getConnection();

// Log start time
$start_time = microtime(true);
$log_messages = [];

try {
    // --------------------------------------------------------
    // 1. Expire transfer requests that have passed their expiration date
    // --------------------------------------------------------
    $stmt = $db->prepare("
        UPDATE transfer_requests 
        SET status = 'expired' 
        WHERE status = 'active' 
          AND expires_at IS NOT NULL 
          AND expires_at < NOW()
    ");
    $stmt->execute();
    $expired_count = $stmt->rowCount();
    $log_messages[] = "Expired {$expired_count} transfer request(s)";

    // --------------------------------------------------------
    // 2. Send notifications to users whose requests are expiring in 3 days
    // --------------------------------------------------------
    $stmt = $db->prepare("
        SELECT 
            tr.id,
            tr.user_id,
            DATEDIFF(tr.expires_at, NOW()) as days_remaining
        FROM transfer_requests tr
        WHERE tr.status = 'active'
          AND tr.expires_at IS NOT NULL
          AND DATEDIFF(tr.expires_at, NOW()) = 3
          AND NOT EXISTS (
            SELECT 1 FROM notifications n 
            WHERE n.user_id = tr.user_id 
              AND n.title = 'Transfer Request Expiring Soon'
              AND DATE(n.created_at) = CURDATE()
          )
    ");
    $stmt->execute();
    $expiring_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $notification_count = 0;
    foreach ($expiring_requests as $request) {
        $insert_stmt = $db->prepare("
            INSERT INTO notifications (user_id, title, message, type)
            VALUES (?, 'Transfer Request Expiring Soon', ?, 'warning')
        ");
        $message = "Your transfer request will expire in {$request['days_remaining']} days. Consider upgrading to Premium or Ultimate to extend visibility.";
        $insert_stmt->execute([$request['user_id'], $message]);
        $notification_count++;
    }
    $log_messages[] = "Sent {$notification_count} expiration warning notification(s)";

    // --------------------------------------------------------
    // 3. Expire featured listings that have passed their end date
    // --------------------------------------------------------
    $stmt = $db->prepare("
        UPDATE featured_listings
        SET status = 'expired'
        WHERE status = 'active'
          AND end_date < CURDATE()
    ");
    $stmt->execute();
    $expired_featured_count = $stmt->rowCount();
    $log_messages[] = "Expired {$expired_featured_count} featured listing(s)";

    // --------------------------------------------------------
    // 4. Update is_featured flag on transfer_requests when featured listing expires
    // --------------------------------------------------------
    $stmt = $db->prepare("
        UPDATE transfer_requests tr
        LEFT JOIN featured_listings fl ON tr.id = fl.request_id AND fl.status = 'active'
        SET tr.is_featured = 0
        WHERE fl.id IS NULL AND tr.is_featured = 1
    ");
    $stmt->execute();
    $unfeatured_count = $stmt->rowCount();
    $log_messages[] = "Unfeatured {$unfeatured_count} transfer request(s)";

    // --------------------------------------------------------
    // 5. Expire subscriptions that have passed their end date
    // --------------------------------------------------------
    $stmt = $db->prepare("
        UPDATE subscriptions
        SET status = 'expired'
        WHERE status = 'active'
          AND end_date IS NOT NULL
          AND end_date < CURDATE()
    ");
    $stmt->execute();
    $expired_subs_count = $stmt->rowCount();
    $log_messages[] = "Expired {$expired_subs_count} subscription(s)";

    // Calculate execution time
    $execution_time = round(microtime(true) - $start_time, 2);
    $log_messages[] = "Execution time: {$execution_time} seconds";

    // Output log
    $log_output = date('Y-m-d H:i:s') . " - Cron job completed successfully:\n";
    foreach ($log_messages as $message) {
        $log_output .= "  - {$message}\n";
    }
    
    // Write to log file
    $log_file = __DIR__ . '/../logs/cron_expire_requests.log';
    $log_dir = dirname($log_file);
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    file_put_contents($log_file, $log_output, FILE_APPEND);

    // Output to console/browser
    echo $log_output;

} catch (Exception $e) {
    $error_message = date('Y-m-d H:i:s') . " - ERROR: " . $e->getMessage() . "\n";
    
    // Write error to log file
    $log_file = __DIR__ . '/../logs/cron_expire_requests.log';
    $log_dir = dirname($log_file);
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    file_put_contents($log_file, $error_message, FILE_APPEND);
    
    // Output error
    echo $error_message;
    exit(1);
}
