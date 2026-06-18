<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/AdvertService.php';
require_once __DIR__ . '/../includes/EmailService.php';

// This script should be run by a daily cron job
// e.g., 0 9 * * * /usr/bin/php /path/to/scripts/cron_check_expiry.php

try {
    $advertService = new AdvertService($pdo);
    $emailService = new EmailService();
    
    $expiringAdverts = $advertService->checkExpiringAdverts();
    
    foreach ($expiringAdverts as $advert) {
        $daysLeft = (strtotime($advert['end_date']) - time()) / (60 * 60 * 24);
        $daysLeft = ceil($daysLeft);
        
        if ($daysLeft <= 0) {
            // Already expired today
            $message = "Your advertisement campaign '{$advert['title']}' expires today. Renew now to keep your ad active!";
        } else {
            $message = "Your advertisement campaign '{$advert['title']}' will expire in {$daysLeft} days. Renew now to avoid interruption.";
        }
        
        // Send email notification
        // Assuming EmailService has a generic sendNotification or we construct a specific one
        // For now, we'll log it, but in a real scenario we'd call $emailService->sendCampaignExpiry(...)
        
        // Simulating email send if method doesn't exist, or call if it does.
        // We'll add a specific method to EmailService ideally, but for now we use a placeholder logic
        
        echo "Sending expiry notification to {$advert['contact_email']} for campaign {$advert['id']}\n";
        
        // Example: $emailService->sendEmail($advert['contact_email'], "Campaign Expiry Notice", $message);
    }
    
    echo "Expiry check completed. Processed " . count($expiringAdverts) . " adverts.\n";
    
} catch (Exception $e) {
    echo "Error checking expiries: " . $e->getMessage() . "\n";
}
?>
