<?php
/**
 * Update Notification Preferences API
 */

ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/NotificationService.php';

@ob_end_clean();
ob_start();

header('Content-Type: application/json; charset=utf-8');

try {
    if (!isLoggedIn()) {
        throw new Exception('Unauthorized');
    }
    
    $userId = Auth::id();
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data)) {
        throw new Exception('No preferences provided');
    }
    
    $service = new NotificationService($GLOBALS['pdo']);
    
    if ($service->updateUserPreferences($userId, $data)) {
        echo json_encode([
            'success' => true,
            'message' => 'Preferences updated successfully'
        ]);
    } else {
        throw new Exception('Failed to update preferences - Check if notification_preferences table exists');
    }
    
} catch (PDOException $e) {
    @ob_end_clean();
    
    error_log("[v0] Update preferences PDO error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'hint' => 'notification_preferences table may be missing. Run migration 002.',
        'error_code' => $e->getCode()
    ]);
} catch (Exception $e) {
    @ob_end_clean();
    
    error_log("[v0] Update preferences error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

ob_end_flush();
