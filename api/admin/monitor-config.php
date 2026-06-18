<?php
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

try {
    $config = [
        'success' => true,
        'smtp_host' => SMTP_HOST,
        'smtp_port' => SMTP_PORT,
        'smtp_user' => SMTP_USER,
        'smtp_secure' => SMTP_SECURE,
        'from_email' => FROM_EMAIL,
        'from_name' => FROM_NAME
    ];
    
    // Try to get from database if available
    try {
        $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'smtp%' OR setting_key LIKE 'from%'");
        $stmt->execute();
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // Override with database values if present
        foreach ($settings as $key => $value) {
            if (!empty($value)) {
                $config[$key] = $value;
            }
        }
    } catch (Exception $e) {
        // Database settings not available, use constants
    }
    
    echo json_encode($config);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
