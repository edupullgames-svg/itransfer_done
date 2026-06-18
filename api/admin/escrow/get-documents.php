<?php
/**
 * Get Escrow Documents API
 * Returns all documents associated with an escrow transaction
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || !Auth::isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$escrowId = (int)($_GET['escrow_id'] ?? 0);

if (!$escrowId) {
    echo json_encode(['success' => false, 'message' => 'Escrow ID required']);
    exit;
}

try {
    // Get documents from escrow_documents table
    $stmt = $pdo->prepare("
        SELECT ed.*, u.name as uploaded_by_name
        FROM escrow_documents ed
        LEFT JOIN users u ON ed.uploaded_by = u.id
        WHERE ed.escrow_id = ?
        ORDER BY ed.created_at DESC
    ");
    $stmt->execute([$escrowId]);
    $documents = $stmt->fetchAll();
    
    // Also check transfer_documents if applicable
    $stmt = $pdo->prepare("
        SELECT td.*, u.name as uploaded_by_name
        FROM transfer_documents td
        LEFT JOIN users u ON td.user_id = u.id
        WHERE td.escrow_id = ?
        ORDER BY td.created_at DESC
    ");
    $stmt->execute([$escrowId]);
    $transferDocs = $stmt->fetchAll();
    
    // Merge documents
    $allDocuments = array_merge($documents, $transferDocs);
    
    echo json_encode(['success' => true, 'documents' => $allDocuments]);
} catch (PDOException $e) {
    error_log("Get escrow documents error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load documents']);
}
