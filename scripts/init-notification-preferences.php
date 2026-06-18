<?php
/**
 * Initialize Notification Preferences for Existing Users
 * Run this script once to create default preferences for all users
 */
require_once __DIR__ . '/../config.php';

try {
    // Get all users without notification preferences
    $stmt = $pdo->query("
        SELECT u.id 
        FROM users u
        LEFT JOIN notification_preferences np ON np.user_id = u.id
        WHERE np.user_id IS NULL
    ");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($users) . " users without notification preferences\n";
    
    // Create default preferences for each user
    $insertStmt = $pdo->prepare("
        INSERT INTO notification_preferences (
            user_id, email_matches, email_messages, email_promotions,
            email_weekly_digest, push_matches, push_messages,
            email_enabled, push_enabled, sms_enabled,
            notification_frequency, sound_enabled
        ) VALUES (
            ?, 1, 1, 1, 1, 1, 1, 1, 1, 0, 'instant', 1
        )
    ");
    
    $count = 0;
    foreach ($users as $user) {
        if ($insertStmt->execute([$user['id']])) {
            $count++;
        }
    }
    
    echo "Successfully created default preferences for $count users\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
