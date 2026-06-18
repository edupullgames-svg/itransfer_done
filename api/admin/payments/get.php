<?php
/**
 * Admin Get Payment(s) API
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
requireAdminAccess();

$paymentId = $_GET['id'] ?? null;
$status = $_GET['status'] ?? null;

try {
    // If specific payment ID requested
    if ($paymentId) {
        $stmt = $pdo->prepare("
            SELECT 
                p.*,
                u.email as user_email,
                u.name as user_name,
                pl.name as plan_name
            FROM payments p
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN plans pl ON p.plan_id = pl.id
            WHERE p.id = ?
        ");
        $stmt->execute([$paymentId]);
        $payment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($payment) {
            echo json_encode(['success' => true, 'payment' => $payment]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Payment not found']);
        }
    } 
    // If status filter requested
    else if ($status) {
        $stmt = $pdo->prepare("
            SELECT 
                p.id,
                p.user_id,
                p.amount,
                p.status,
                p.plan_id,
                p.transaction_reference,
                p.proof_url,
                p.created_at,
                u.email as user_email,
                u.name as user_name,
                pl.name as plan_name
            FROM payments p
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN plans pl ON p.plan_id = pl.id
            WHERE p.status = ?
            ORDER BY p.created_at DESC
            LIMIT 50
        ");
        $stmt->execute([$status]);
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true, 
            'payments' => $payments,
            'count' => count($payments)
        ]);
    }
    // Default: return all recent payments
    else {
        $stmt = $pdo->prepare("
            SELECT 
                p.*,
                u.email as user_email,
                u.name as user_name,
                pl.name as plan_name
            FROM payments p
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN plans pl ON p.plan_id = pl.id
            ORDER BY p.created_at DESC
            LIMIT 50
        ");
        $stmt->execute();
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true, 
            'payments' => $payments,
            'count' => count($payments)
        ]);
    }
    
} catch (Exception $e) {
    error_log("[v0] Get payment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
