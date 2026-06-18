<?php
/**
 * WhatsApp History API
 * Get WhatsApp message history for a user
 * Method: GET
 */

require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $admin = requireAdminAccess();
    $whatsappService = new WhatsAppMessageService($pdo);
    
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse(false, 'Method not allowed', [], 405);
    }
    
    $userId = $_GET['user_id'] ?? null;
    $limit = $_GET['limit'] ?? 10;
    
    if (!$userId) {
        jsonResponse(false, 'User ID required', [], 400);
    }
    
    $history = $whatsappService->getMessageHistory($userId, $limit);
    jsonResponse(true, 'History fetched successfully', ['messages' => $history]);
    
} catch (Exception $e) {
    error_log("WhatsApp History API Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), [], 500);
}
