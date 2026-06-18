<?php
/**
 * List user's documents
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();
$viewUserId = $_GET['user_id'] ?? $userId;

try {
    // If viewing own documents, show all
    // If viewing another user's, show only public documents
    if ($viewUserId == $userId) {
        $stmt = $pdo->prepare("
            SELECT id, document_type, original_filename, file_url, mime_type, 
                   file_size, is_public, is_verified, created_at
            FROM documents 
            WHERE user_id = ?
            ORDER BY created_at DESC
        ");
    } else {
        $stmt = $pdo->prepare("
            SELECT id, document_type, original_filename, file_url, mime_type, 
                   file_size, is_public, is_verified, created_at
            FROM documents 
            WHERE user_id = ? AND is_public = 1
            ORDER BY created_at DESC
        ");
    }
    
    $stmt->execute([$viewUserId]);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format documents for response
    $formattedDocs = array_map(function($doc) {
        return [
            'id' => $doc['id'],
            'type' => $doc['document_type'],
            'type_label' => ucwords(str_replace('_', ' ', $doc['document_type'])),
            'filename' => $doc['original_filename'],
            'url' => $doc['file_url'],
            'mime_type' => $doc['mime_type'],
            'size' => $doc['file_size'],
            'size_formatted' => formatFileSize($doc['file_size']),
            'is_public' => (bool)$doc['is_public'],
            'is_verified' => (bool)$doc['is_verified'],
            'date' => date('M d, Y', strtotime($doc['created_at'])),
            'view_url' => BASE_PATH . '/api/documents/view.php?id=' . $doc['id'],
            'download_url' => BASE_PATH . '/api/documents/download.php?id=' . $doc['id']
        ];
    }, $documents);
    
    echo json_encode([
        'success' => true,
        'documents' => $formattedDocs,
        'count' => count($formattedDocs)
    ]);
    
} catch (PDOException $e) {
    error_log("Documents list error: " . $e->getMessage());
    echo json_encode(['success' => true, 'documents' => [], 'count' => 0]);
}

function formatFileSize($bytes) {
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return round($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' bytes';
}
