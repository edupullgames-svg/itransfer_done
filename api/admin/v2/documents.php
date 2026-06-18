<?php
/**
 * Document Management API
 * Get user documents, verify, or reject documents
 * Methods: GET, POST
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/DocumentVerificationService.php';
require_once __DIR__ . '/../../../includes/AdminActivityLogger.php';

header('Content-Type: application/json; charset=utf-8');

// Check admin authentication
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$adminId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    $docService = new DocumentVerificationService($pdo);
    $logger = new AdminActivityLogger($pdo);
    
    if ($method === 'GET') {
        // Get all documents for user
        $userId = $_GET['user_id'] ?? null;
        
        if (!$userId) {
            throw new Exception('User ID required');
        }
        
        $documents = $docService->getUserDocuments($userId);
        
        echo json_encode([
            'success' => true,
            'data' => $documents
        ]);
        
    } elseif ($method === 'POST') {
        // Verify or reject document
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? '';
        $documentId = $input['document_id'] ?? 0;
        
        if (!$documentId) {
            throw new Exception('Document ID required');
        }
        
        // Get document to find user_id
        $stmt = $pdo->prepare("SELECT user_id, document_type FROM user_documents WHERE id = ?");
        $stmt->execute([$documentId]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$document) {
            throw new Exception('Document not found');
        }
        
        if ($action === 'verify') {
            // Verify document
            $notes = $input['notes'] ?? '';
            $docService->verifyDocument($documentId, $adminId, $notes);
            
            // Log activity
            $logger->log(
                $document['user_id'],
                $adminId,
                'update',
                'document',
                $documentId,
                "Document verified: {$document['document_type']}",
                json_encode(['notes' => $notes])
            );
            
            echo json_encode([
                'success' => true,
                'message' => 'Document verified successfully'
            ]);
            
        } elseif ($action === 'reject') {
            // Reject document
            $reason = $input['reason'] ?? '';
            
            if (empty($reason)) {
                throw new Exception('Rejection reason is required');
            }
            
            $docService->rejectDocument($documentId, $adminId, $reason);
            
            // Log activity
            $logger->log(
                $document['user_id'],
                $adminId,
                'update',
                'document',
                $documentId,
                "Document rejected: {$document['document_type']}",
                json_encode(['reason' => $reason])
            );
            
            echo json_encode([
                'success' => true,
                'message' => 'Document rejected successfully'
            ]);
            
        } else {
            throw new Exception('Invalid action. Use "verify" or "reject"');
        }
    } else {
        throw new Exception('Method not allowed');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
