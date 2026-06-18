<?php
/**
 * Download a document (forces download instead of inline view)
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

$documentId = $_GET['id'] ?? null;

if (!$documentId) {
    http_response_code(400);
    echo 'Document ID required';
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
    $stmt->execute([$documentId]);
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$document) {
        http_response_code(404);
        echo 'Document not found';
        exit;
    }
    
    // Check access permissions
    $viewerId = Auth::check() ? Auth::id() : null;
    $isOwner = $viewerId && $viewerId == $document['user_id'];
    
    if (!$document['is_public'] && !$isOwner) {
        http_response_code(403);
        echo 'Access denied - document is private';
        exit;
    }
    
    $filePath = $document['file_path'];
    
    if (!file_exists($filePath)) {
        http_response_code(404);
        echo 'File not found on server';
        exit;
    }
    
    // Force download headers
    $mimeType = $document['mime_type'] ?: mime_content_type($filePath);
    $filename = $document['original_filename'] ?: basename($filePath);
    
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Content-Transfer-Encoding: binary');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    
    // Clean output buffer and read file
    ob_clean();
    flush();
    readfile($filePath);
    
} catch (PDOException $e) {
    error_log("Document download error: " . $e->getMessage());
    http_response_code(500);
    echo 'Server error';
}
