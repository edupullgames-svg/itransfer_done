<?php
/**
 * User Data Export API - GDPR Compliance
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
$user = getCurrentUser();
$userId = $user['id'];

try {
    // Collect all user data
    $exportData = [];
    
    // User profile
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $exportData['profile'] = $stmt->fetch(PDO::FETCH_ASSOC);
    unset($exportData['profile']['password']); // Remove password hash
    
    // Transfer requests
    $stmt = $pdo->prepare("SELECT * FROM transfer_requests WHERE user_id = ?");
    $stmt->execute([$userId]);
    $exportData['transfer_requests'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Matches
    $stmt = $pdo->prepare("SELECT * FROM matches WHERE user_a_id = ? OR user_b_id = ?");
    $stmt->execute([$userId, $userId]);
    $exportData['matches'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Messages
    $stmt = $pdo->prepare("SELECT * FROM messages WHERE sender_id = ? OR receiver_id = ?");
    $stmt->execute([$userId, $userId]);
    $exportData['messages'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Payments
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE user_id = ?");
    $stmt->execute([$userId]);
    $exportData['payments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Subscriptions
    $stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE user_id = ?");
    $stmt->execute([$userId]);
    $exportData['subscriptions'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Escrow offers
    $stmt = $pdo->prepare("SELECT * FROM escrow_offers WHERE payer_id = ? OR payee_id = ?");
    $stmt->execute([$userId, $userId]);
    $exportData['escrow_offers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Notifications
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ?");
    $stmt->execute([$userId]);
    $exportData['notifications'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Activity logs
    $stmt = $pdo->prepare("SELECT * FROM activity_logs WHERE user_id = ?");
    $stmt->execute([$userId]);
    $exportData['activity_logs'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Set download headers
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="itransfer_data_export_' . date('Y-m-d') . '.json"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    
    echo json_encode($exportData, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    error_log("Data export error: " . $e->getMessage());
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error exporting data']);
}
