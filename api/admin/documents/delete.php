<?php
/**
 * Delete User Document API
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';

header('Content-Type: application/json');

requireLogin();
$admin = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$documentId = (int)($data['document_id'] ?? 0);

if ($documentId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid document ID']);
    exit;
}

try {
    // Get document info
    $stmt = $pdo->prepare("SELECT * FROM user_documents WHERE id = ?");
    $stmt->execute([$documentId]);
    $document = $stmt->fetch();
    
    if (!$document) {
        echo json_encode(['success' => false, 'message' => 'Document not found']);
        exit;
    }
    
    // Delete physical file
    $filePath = __DIR__ . '/../../../' . ltrim($document['document_url'], '/');
    if (file_exists($filePath)) {
        unlink($filePath);
    }
    
    // Delete database record
    $stmt = $pdo->prepare("DELETE FROM user_documents WHERE id = ?");
    $stmt->execute([$documentId]);
    
    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'DELETE_DOCUMENT', "Deleted document #{$documentId} for user #{$document['user_id']}");
    
    echo json_encode(['success' => true, 'message' => 'Document deleted successfully']);
    
} catch (Exception $e) {
    error_log("Delete document error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error deleting document']);
}
