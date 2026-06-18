<?php
/**
 * Admin Approve/Reject Payment API
 * PHASE 2: Added CSRF protection and audit logging
 */

ob_start(); // Start output buffering FIRST
ob_clean(); // Clear any previous output

// Set headers immediately
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

function jsonResponse($success, $message, $data = [], $httpCode = 200) {
    ob_end_clean(); // Clear any buffered output
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => $success, 'message' => $message] + $data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    require_once __DIR__ . '/../../includes/CSRF.php';
    require_once __DIR__ . '/../../includes/ActivityLogger.php';
} catch (Throwable $e) {
    error_log("approve_payment config error: " . $e->getMessage());
    jsonResponse(false, 'Server configuration error', [], 500);
}

try {
    if (!Auth::check()) {
        jsonResponse(false, 'Session expired. Please login again.', [], 401);
    }

    $currentUser = Auth::user();
    if (!$currentUser) {
        jsonResponse(false, 'Session expired. Please login again.', [], 401);
    }

    $userRole = $currentUser['role'] ?? '';
    if (!in_array($userRole, ['admin', 'sales_admin', 'super_admin'])) {
        jsonResponse(false, 'Unauthorized access', [], 403);
    }
} catch (Throwable $e) {
    error_log("approve_payment auth error: " . $e->getMessage());
    jsonResponse(false, 'Authentication error', [], 401);
}

try {
    $rawInput = file_get_contents('php://input');
    
    if (empty($rawInput)) {
        jsonResponse(false, 'No data received', [], 400);
    }

    $data = json_decode($rawInput, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("approve_payment JSON error: " . json_last_error_msg());
        jsonResponse(false, 'Invalid request format', [], 400);
    }

    $csrfToken = $data['csrf_token'] ?? '';
    if (!CSRF::validate($csrfToken)) {
        jsonResponse(false, 'Invalid security token. Please refresh and try again.', [], 403);
    }

    $paymentId = isset($data['payment_id']) ? (int)$data['payment_id'] : 0;
    $action = $data['action'] ?? '';
    $adminNotes = $data['admin_notes'] ?? '';

    if ($paymentId <= 0) {
        jsonResponse(false, 'Invalid payment ID', [], 400);
    }

    if (!in_array($action, ['approve', 'reject'])) {
        jsonResponse(false, 'Invalid action - must be approve or reject', [], 400);
    }
} catch (Throwable $e) {
    error_log("approve_payment input error: " . $e->getMessage());
    jsonResponse(false, 'Invalid request', [], 400);
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        $pdo->rollBack();
        jsonResponse(false, 'Payment not found', [], 404);
    }

    $oldValue = json_encode(['status' => $payment['status'], 'admin_notes' => $payment['admin_notes']]);

    if ($payment['status'] !== 'pending') {
        $pdo->rollBack();
        jsonResponse(false, 'Payment has already been ' . $payment['status'], [], 400);
    }

    $userId = $payment['user_id'];
    $planType = $payment['plan_type'] ?? 'standard';
    $adminId = $currentUser['id'];
    $amount = $payment['amount'] ?? 0;
    $newStatus = ($action === 'approve') ? 'approved' : 'rejected';

    $stmt = $pdo->prepare("
        UPDATE payments 
        SET status = ?, admin_notes = ?, approved_by = ?, approved_at = NOW(), updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$newStatus, $adminNotes, $adminId, $paymentId]);

    if ($action === 'approve') {
        $startDate = date('Y-m-d');
        $endDate = date('Y-m-d', strtotime('+30 days'));
        
        if (in_array($planType, ['ultimate', 'annual'])) {
            $endDate = date('Y-m-d', strtotime('+1 year'));
        }

        $stmt = $pdo->prepare("UPDATE subscriptions SET status = 'expired' WHERE user_id = ? AND status = 'active'");
        $stmt->execute([$userId]);

        $stmt = $pdo->prepare("
            INSERT INTO subscriptions (user_id, plan, status, start_date, end_date, amount_paid, payment_method, payment_id, created_at)
            VALUES (?, ?, 'active', ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $planType, $startDate, $endDate, $amount, $payment['payment_method'] ?? 'Bank Transfer', $paymentId]);

        $stmt = $pdo->prepare("UPDATE users SET selected_package = ?, subscription_plan = ? WHERE id = ?");
        $stmt->execute([$planType, $planType, $userId]);

        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, created_at) VALUES (?, ?, ?, 'success', NOW())");
        $stmt->execute([$userId, 'Subscription Activated!', "Your {$planType} subscription is now active until {$endDate}!"]);
        
    } else {
        $reasonText = $adminNotes ? " Reason: {$adminNotes}" : "";
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, created_at) VALUES (?, ?, ?, 'error', NOW())");
        $stmt->execute([$userId, 'Payment Not Verified', "Your payment could not be verified.{$reasonText} Please re-upload."]);
    }

    $newValue = json_encode(['status' => $newStatus, 'admin_notes' => $adminNotes]);
    ActivityLogger::log($pdo, $adminId, 'payment_' . $action, 'payment', $paymentId, $oldValue, $newValue);

    $pdo->commit();

    $newCsrfToken = CSRF::generate();

    jsonResponse(true, 'Payment ' . ($action === 'approve' ? 'approved' : 'rejected') . ' successfully', [
        'payment_id' => $paymentId,
        'new_status' => $newStatus,
        'csrf_token' => $newCsrfToken
    ]);

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("approve_payment DB error: " . $e->getMessage());
    jsonResponse(false, 'Database error. Please try again.', [], 500);
    
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("approve_payment error: " . $e->getMessage());
    jsonResponse(false, 'An error occurred. Please try again.', [], 500);
}
