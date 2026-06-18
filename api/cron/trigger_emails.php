<?php
/**
 * API endpoint to manually trigger email automation
 * Can be called via web hook or admin panel
 * 
 * Usage: POST /api/cron/trigger_emails.php
 * Headers: X-Cron-Key: your-secret-key
 */

header('Content-Type: application/json');

// Verify cron key for security
$cronKey = $_SERVER['HTTP_X_CRON_KEY'] ?? '';
$expectedKey = getenv('CRON_SECRET_KEY') ?: 'itransfer-cron-2024';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if ($cronKey !== $expectedKey) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

define('CRON_RUNNING', true);

try {
    require_once __DIR__ . '/../../cron/email_automation.php';
    echo json_encode(['success' => true, 'message' => 'Email automation completed']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
