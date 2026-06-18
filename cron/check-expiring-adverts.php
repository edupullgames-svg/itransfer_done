<?php
/**
 * Check for Expiring Adverts and Queue Notifications
 * Run this script via CRON daily: 0 2 * * *
 * 
 * Usage: php cron/check-expiring-adverts.php
 */

require_once __DIR__ . '/../config.php';

$logFile = __DIR__ . '/../logs/expiring-adverts.log';

function logMessage($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, "[{$timestamp}] {$message}\n", FILE_APPEND);
    echo "[{$timestamp}] {$message}\n";
}

try {
    logMessage("Checking for expiring adverts...");
    
    $queuedCount = 0;
    
    // Find adverts expiring in 7 days (warning)
    $stmt = $pdo->query("
        SELECT a.id, a.contact_email, a.company_name, a.title, a.end_date
        FROM adverts a
        WHERE a.status = 'active'
        AND DATE(a.end_date) = DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        AND NOT EXISTS (
            SELECT 1 FROM advert_notifications 
            WHERE advert_id = a.id 
            AND notification_type = 'expiring_soon'
            AND status IN ('pending', 'sent')
        )
    ");
    
    $expiringIn7Days = $stmt->fetchAll(PDO::FETCH_ASSOC);
    logMessage("Found " . count($expiringIn7Days) . " adverts expiring in 7 days");
    
    foreach ($expiringIn7Days as $advert) {
        $insertStmt = $pdo->prepare("
            INSERT INTO advert_notifications (advert_id, notification_type, recipient_email, scheduled_for, status, created_at)
            VALUES (?, 'expiring_soon', ?, NOW(), 'pending', NOW())
        ");
        $insertStmt->execute([$advert['id'], $advert['contact_email']]);
        logMessage("Queued 7-day expiry warning for advert #{$advert['id']} ({$advert['title']})");
        $queuedCount++;
    }
    
    // Find adverts expiring in 3 days (urgent warning)
    $stmt = $pdo->query("
        SELECT a.id, a.contact_email, a.company_name, a.title, a.end_date
        FROM adverts a
        WHERE a.status = 'active'
        AND DATE(a.end_date) = DATE_ADD(CURDATE(), INTERVAL 3 DAY)
        AND NOT EXISTS (
            SELECT 1 FROM advert_notifications 
            WHERE advert_id = a.id 
            AND notification_type = 'expiring_soon'
            AND scheduled_for >= DATE_SUB(NOW(), INTERVAL 1 DAY)
        )
    ");
    
    $expiringIn3Days = $stmt->fetchAll(PDO::FETCH_ASSOC);
    logMessage("Found " . count($expiringIn3Days) . " adverts expiring in 3 days");
    
    foreach ($expiringIn3Days as $advert) {
        $insertStmt = $pdo->prepare("
            INSERT INTO advert_notifications (advert_id, notification_type, recipient_email, scheduled_for, status, created_at)
            VALUES (?, 'expiring_soon', ?, NOW(), 'pending', NOW())
        ");
        $insertStmt->execute([$advert['id'], $advert['contact_email']]);
        logMessage("Queued 3-day urgent expiry warning for advert #{$advert['id']} ({$advert['title']})");
        $queuedCount++;
    }
    
    // Find adverts that expired today
    $stmt = $pdo->query("
        SELECT a.id, a.contact_email, a.company_name, a.title, a.end_date
        FROM adverts a
        WHERE a.status = 'active'
        AND DATE(a.end_date) = CURDATE()
    ");
    
    $expiredToday = $stmt->fetchAll(PDO::FETCH_ASSOC);
    logMessage("Found " . count($expiredToday) . " adverts expiring today");
    
    foreach ($expiredToday as $advert) {
        // Mark as expired
        $updateStmt = $pdo->prepare("UPDATE adverts SET status = 'expired' WHERE id = ?");
        $updateStmt->execute([$advert['id']]);
        
        // Queue notification
        $insertStmt = $pdo->prepare("
            INSERT INTO advert_notifications (advert_id, notification_type, recipient_email, scheduled_for, status, created_at)
            VALUES (?, 'expired', ?, NOW(), 'pending', NOW())
        ");
        $insertStmt->execute([$advert['id'], $advert['contact_email']]);
        
        logMessage("Marked advert #{$advert['id']} as expired and queued notification");
        $queuedCount++;
    }
    
    logMessage("Expiry check complete. Queued {$queuedCount} notifications");
    
} catch (Exception $e) {
    logMessage("FATAL ERROR: " . $e->getMessage());
    exit(1);
}
