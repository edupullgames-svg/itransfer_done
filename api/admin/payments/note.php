<?php
/**
 * Add Admin Note to Payment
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
$paymentId = (int)($data['payment_id'] ?? 0);
$note = trim($data['note'] ?? '');

if ($paymentId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment ID']);
    exit;
}

if (empty($note)) {
    echo json_encode(['success' => false, 'message' => 'Note cannot be empty']);
    exit;
}

try {
    // Get existing notes
    $stmt = $pdo->prepare("SELECT admin_notes FROM payments WHERE id = ?");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        echo json_encode(['success' => false, 'message' => 'Payment not found']);
        exit;
    }
    
    // Append new note with timestamp
    $timestamp = date('Y-m-d H:i');
    $adminName = $admin['name'] ?? 'Admin';
    $newNote = "[{$timestamp}] {$adminName}: {$note}";
    
    $existingNotes = $payment['admin_notes'] ?? '';
    $updatedNotes = $existingNotes ? $existingNotes . "\n" . $newNote : $newNote;
    
    // Update payment
    $stmt = $pdo->prepare("UPDATE payments SET admin_notes = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$updatedNotes, $paymentId]);
    
    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'ADD_PAYMENT_NOTE', "Added note to payment #{$paymentId}");
    
    echo json_encode(['success' => true, 'message' => 'Note added successfully']);
    
} catch (Exception $e) {
    error_log("Add payment note error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error adding note']);
}
