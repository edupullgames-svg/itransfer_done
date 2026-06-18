<?php
/**
 * POP Upload API
 * FIXED - Proper error handling for all scenarios
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to continue']);
    exit;
}

$user = Auth::user();
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Please login to continue']);
    exit;
}

try {
    $paymentMethod = trim($_POST['payment_method'] ?? 'Bank Transfer');
    $planType = trim($_POST['plan'] ?? $_POST['plan_type'] ?? 'premium');
    $transactionRef = trim($_POST['transaction_reference'] ?? '');
    $senderName = trim($_POST['sender_name'] ?? '');
    $senderBank = trim($_POST['sender_bank'] ?? '');
    $senderAccount = trim($_POST['sender_account_number'] ?? '');
    $whatsappNumber = trim($_POST['whatsapp_number'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    $reference = 'ITRANS-' . $user['id'] . '-' . time();
    $amounts = ['premium' => 200, 'standard' => 100, 'ultimate' => 300, 'featured' => 50];
    $amount = $amounts[$planType] ?? 0;

    $proofUrl = null;
    $proofFilename = null;

    // Handle file upload
    if (isset($_FILES['proof']) && $_FILES['proof']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['proof'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp', 'application/pdf'];
        $maxSize = 10 * 1024 * 1024;

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedTypes)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Please upload JPG, PNG, WEBP or PDF.']);
            exit;
        }

        if ($file['size'] > $maxSize) {
            echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 10MB.']);
            exit;
        }

        $uploadDir = __DIR__ . '/../../uploads/payments/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) ?: 'jpg';
        $proofFilename = 'pop_' . $user['id'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $filepath = $uploadDir . $proofFilename;
        $proofUrl = '/uploads/payments/' . $proofFilename;

        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            echo json_encode(['success' => false, 'message' => 'Failed to save file. Please try again.']);
            exit;
        }
        
    } elseif ($paymentMethod === 'WhatsApp') {
        if (empty($whatsappNumber)) {
            echo json_encode(['success' => false, 'message' => 'WhatsApp number is required']);
            exit;
        }
        $proofUrl = 'whatsapp_pending';
        $proofFilename = 'WhatsApp: ' . $whatsappNumber;
        
    } elseif (isset($_FILES['proof'])) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'File is too large.',
            UPLOAD_ERR_FORM_SIZE => 'File is too large.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
        ];
        $msg = $errorMessages[$_FILES['proof']['error']] ?? 'Upload error.';
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Please upload your proof of payment.']);
        exit;
    }

    // Check for duplicate pending payment
    $stmt = $pdo->prepare("SELECT id FROM payments WHERE user_id = ? AND plan_type = ? AND status = 'pending' AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    $stmt->execute([$user['id'], $planType]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You already have a pending payment for this plan.']);
        exit;
    }

    // Insert payment record
    $stmt = $pdo->prepare("
        INSERT INTO payments (user_id, payment_type, plan_type, amount, payment_method, proof_url, status, created_at) 
        VALUES (?, 'subscription', ?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->execute([$user['id'], $planType, $amount, $paymentMethod, $proofUrl]);
    $paymentId = $pdo->lastInsertId();

    // Notify admins
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin', 'super_admin')");
    $stmt->execute();
    $admins = $stmt->fetchAll();
    
    foreach ($admins as $admin) {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, created_at) VALUES (?, ?, ?, 'payment', NOW())");
        $stmt->execute([$admin['id'], 'New Payment Submitted', "{$user['name']} submitted a {$planType} plan payment (N\$ {$amount})"]);
    }

    echo json_encode([
        'success' => true, 
        'message' => 'Payment proof uploaded successfully! Your subscription will be activated within 24 hours.',
        'payment_id' => $paymentId,
        'reference' => $transactionRef ?: $reference
    ]);

} catch (PDOException $e) {
    error_log("Upload proof DB error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
} catch (Exception $e) {
    error_log("Upload proof error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
