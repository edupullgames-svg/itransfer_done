<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EmailService.php';

$user = Auth::user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $paymentMethod = $_POST['payment_method'] ?? 'Bank Transfer';
    $planType = $_POST['plan'] ?? $_POST['plan_type'] ?? 'premium';
    $transactionRef = $_POST['transaction_reference'] ?? null;
    $senderName = $_POST['sender_name'] ?? null;
    $senderBank = $_POST['sender_bank'] ?? null;
    $senderAccount = $_POST['sender_account_number'] ?? null;
    $whatsappNumber = $_POST['whatsapp_number'] ?? null;
    
    $amount = 0;
    if ($planType === 'premium') {
        $amount = 200.00; // Premium is N$200/month (was incorrectly N$100)
    } elseif ($planType === 'standard') {
        $amount = 100.00; // Standard is N$100/month (was incorrectly N$50)
    } elseif ($planType === 'ultimate') {
        $amount = 300.00; // Ultimate is N$300/month (was incorrectly N$200)
    } elseif ($planType === 'featured') {
        $amount = 50.00; // Featured is N$50/week
    }

    $proofUrl = null;
    $proofFilename = null;
    $proofFilepath = null;

    // Handle file upload if provided
    if (isset($_FILES['proof']) && $_FILES['proof']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['proof'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedTypes)) {
            throw new Exception('Invalid file type. Only JPG, PNG, and PDF files are allowed');
        }

        if ($file['size'] > $maxSize) {
            throw new Exception('File too large. Maximum size is 5MB');
        }

        $uploadDir = __DIR__ . '/../../public/uploads/payment_proofs/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $proofFilename = 'proof_' . $user['id'] . '_' . time() . '.' . $extension;
        $filepath = $uploadDir . $proofFilename;
        $proofUrl = BASE_PATH . '/public/uploads/payment_proofs/' . $proofFilename;
        $proofFilepath = 'public/uploads/payment_proofs/' . $proofFilename;

        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new Exception('Failed to save file');
        }
    } elseif ($paymentMethod === 'WhatsApp') {
        // WhatsApp payment - no file required immediately
        $proofUrl = 'whatsapp_pending';
        $proofFilename = 'WhatsApp: ' . $whatsappNumber;
        $proofFilepath = 'whatsapp_pending';
    } else {
        throw new Exception('Please upload proof of payment or select WhatsApp payment method');
    }

    $stmt = $pdo->prepare("
        INSERT INTO payments (
            user_id, payment_type, plan_type, amount, payment_method, 
            sender_name, sender_bank, sender_account_number,
            proof_filename, proof_filepath, proof_url, transaction_reference, whatsapp_number, 
            status, created_at
        ) VALUES (?, 'subscription', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    $stmt->execute([
        $user['id'], 
        $planType,
        $amount, 
        $paymentMethod,
        $senderName, $senderBank, $senderAccount,
        $proofFilename,
        $proofFilepath,
        $proofUrl,
        $transactionRef,
        $whatsappNumber
    ]);
    
    $paymentId = $pdo->lastInsertId();

    // Create notification for user
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, type) 
        VALUES (?, ?, ?, 'payment')
    ");
    $stmt->execute([
        $user['id'],
        'Payment Proof Submitted',
        'Your payment proof has been submitted successfully. Admin will review and approve within 24 hours.',
    ]);

    // Notify all admins
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'admin' OR role = 'super_admin'");
    $stmt->execute();
    $admins = $stmt->fetchAll();

    $emailService = new EmailService();
    
    $detailsMsg = "User: {$user['name']} ({$user['email']})\n";
    $detailsMsg .= "Plan: " . ucfirst($planType) . " (N\${$amount})\n";
    $detailsMsg .= "Method: {$paymentMethod}\n";
    if ($senderName) $detailsMsg .= "Sender: {$senderName}\n";
    if ($senderBank) $detailsMsg .= "Bank: {$senderBank}\n";
    if ($senderAccount) $detailsMsg .= "Account: {$senderAccount}\n";
    if ($transactionRef) $detailsMsg .= "Ref: {$transactionRef}\n";

    $emailService->sendAdminAlert(
        'popyamobile@gmail.com',
        'New Payment Submitted',
        $detailsMsg,
        'payment',
        BASE_PATH . '/admin/payments'
    );

    foreach ($admins as $admin) {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type) 
            VALUES (?, ?, ?, 'payment')
        ");
        $stmt->execute([
            $admin['id'],
            'New Payment Proof Uploaded',
            "User {$user['name']} uploaded payment proof for {$planType} plan (N\${$amount}). Please review in Payments section.",
        ]);
    }

    // Send email to user
    $emailService->send($user['email'], 'Payment Proof Received', 'payment_submitted', [
        'name' => $user['name'],
        'plan' => ucfirst($planType),
        'amount' => $amount,
        'payment_method' => $paymentMethod,
        'submission_date' => date('F j, Y g:i A')
    ]);

    echo json_encode([
        'success' => true,
        'message' => $paymentMethod === 'WhatsApp' 
            ? 'Payment recorded! Please send your proof to WhatsApp: +264 81 457 4899' 
            : 'Payment proof uploaded successfully! Admin will review within 24 hours.',
        'payment_id' => $paymentId,
        'whatsapp_number' => '+264 81 457 4899'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
