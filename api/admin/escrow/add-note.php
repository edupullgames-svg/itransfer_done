<?php
/**
 * Add Admin Note API
 * Adds an admin note to an escrow
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user = getCurrentUser();
if (!in_array($user['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$escrowId = (int)($data['escrow_id'] ?? 0);
$note = trim($data['note'] ?? '');

if (!$escrowId || empty($note)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

try {
    $formattedNote = "\n[" . date('Y-m-d H:i:s') . " - " . $user['name'] . "] " . $note;
    
    $stmt = $pdo->prepare("
        UPDATE escrow_offers 
        SET admin_notes = CONCAT(IFNULL(admin_notes, ''), ?)
        WHERE id = ?
    ");
    $stmt->execute([$formattedNote, $escrowId]);
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO escrow_logs (escrow_offer_id, user_id, action, description, created_at)
        VALUES (?, ?, 'admin_note_added', ?, NOW())
    ");
    $stmt->execute([$escrowId, $user['id'], 'Admin note added: ' . substr($note, 0, 100)]);
    
    echo json_encode(['success' => true, 'message' => 'Note added successfully']);
    
} catch (Exception $e) {
    error_log("Add note error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
