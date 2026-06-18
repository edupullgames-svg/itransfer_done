<?php
/**
 * Document Verification API
 * Verify or reject a document
 * Method: POST
 */

require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $admin = requireAdminAccess();
    $docService = new DocumentVerificationService($pdo);
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed', [], 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $documentId = $data['document_id'] ?? null;
    $action = $data['action'] ?? 'verify'; // 'verify' or 'reject'
    $reason = $data['reason'] ?? null;
    
    if (!$documentId) {
        jsonResponse(false, 'Document ID required', [], 400);
    }
    
    if ($action === 'verify') {
        $result = $docService->verifyDocument($documentId, $admin['id']);
    } elseif ($action === 'reject') {
        if (!$reason) {
            jsonResponse(false, 'Rejection reason required', [], 400);
        }
        $result = $docService->rejectDocument($documentId, $reason, $admin['id']);
    } else {
        jsonResponse(false, 'Invalid action', [], 400);
    }
    
    jsonResponse(true, $result['message']);
    
} catch (Exception $e) {
    error_log("Document Verification API Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), [], 500);
}
