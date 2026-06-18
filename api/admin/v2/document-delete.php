<?php
/**
 * Document Delete API
 * Delete a document
 * Method: DELETE
 */

require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $admin = requireAdminAccess();
    $docService = new DocumentVerificationService($pdo);
    
    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed', [], 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $documentId = $data['document_id'] ?? $_GET['document_id'] ?? null;
    
    if (!$documentId) {
        jsonResponse(false, 'Document ID required', [], 400);
    }
    
    $result = $docService->deleteDocument($documentId, $admin['id']);
    jsonResponse(true, $result['message']);
    
} catch (Exception $e) {
    error_log("Document Delete API Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), [], 500);
}
