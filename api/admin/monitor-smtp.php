<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/EmailService.php';

header('Content-Type: application/json');

try {
    $host = SMTP_HOST;
    $port = SMTP_PORT;
    $secure = SMTP_SECURE;
    
    $errno = 0;
    $errstr = '';
    
    if ($secure === 'ssl' && $port == 465) {
        $socket = @fsockopen('ssl://' . $host, $port, $errno, $errstr, 5);
    } else {
        $socket = @fsockopen($host, $port, $errno, $errstr, 5);
    }
    
    if ($socket) {
        fclose($socket);
        echo json_encode([
            'success' => true,
            'smtp_working' => true,
            'smtp_host' => $host,
            'smtp_port' => $port,
            'smtp_user' => SMTP_USER,
            'smtp_secure' => $secure
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'smtp_working' => false,
            'smtp_host' => $host,
            'smtp_port' => $port,
            'smtp_user' => SMTP_USER,
            'error' => "Connection failed: $errstr ($errno)"
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'smtp_working' => false,
        'error' => $e->getMessage()
    ]);
}
