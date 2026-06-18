<?php
/**
 * WhatsApp Templates API
 * Get all available WhatsApp message templates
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
    
    $category = $_GET['category'] ?? null;
    
    $templates = $whatsappService->getTemplates($category);
    jsonResponse(true, 'Templates fetched successfully', ['templates' => $templates]);
    
} catch (Exception $e) {
    error_log("WhatsApp Templates API Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), [], 500);
}
