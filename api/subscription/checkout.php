<?php
/**
 * Subscription Checkout API
 * FIXED: Column names match actual database schema
 * Database has: mobile_number (not sender_mobile), transaction_reference, proof_filename, etc.
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

$emailService = null;

try {
    if (file_exists(__DIR__ . '/../../includes/EmailService.php')) {
        require_once __DIR__ . '/../../includes/EmailService.php';
        $emailService = new EmailService($pdo);
    }
} catch (Throwable $e) {
    error_log("EmailService load error (non-fatal): " . $e->getMessage());
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $user = getCurrentUser();
    if (!$user) {
        $user = Auth::user();
    }
    $userId = $user['id'];

    // Validate required fields
    $plan = $_POST['plan'] ?? '';
    $paymentMethod = $_POST['payment_method'] ?? '';
    $reference = $_POST['payment_reference'] ?? '';
    $amount = (float)($_POST['amount'] ?? 0);
    $notes = $_POST['notes'] ?? '';
    
    // Mobile-specific fields
    $provider = $_POST['provider'] ?? null;
    $mobileNumber = $_POST['mobile_number'] ?? $_POST['sender_mobile'] ?? null;
    
    $senderName = $_POST['sender_name'] ?? null;
    $senderBank = $_POST['sender_bank'] ?? null;
    $senderAccountNumber = $_POST['sender_account_number'] ?? null;
    $whatsappNumber = $_POST['whatsapp_number'] ?? null;

    if (!in_array($plan, ['standard', 'premium'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid plan selected']);
        exit;
    }

    if (empty($paymentMethod)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Payment method is required']);
        exit;
    }

    if (empty($reference)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Payment reference is required']);
        exit;
    }

    // Handle file upload
    if (!isset($_FILES['proof_of_payment']) || $_FILES['proof_of_payment']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Proof of payment is required']);
        exit;
    }

    $file = $_FILES['proof_of_payment'];
    
    // Validate file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
    if (!in_array($mimeType, $allowedTypes)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, or PDF allowed.']);
        exit;
    }

    // Validate file size (10MB)
    if ($file['size'] > 10 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'File size must be less than 10MB']);
        exit;
    }

    // Generate secure filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $secureFilename = 'pop_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    
    $uploadDirs = [
        __DIR__ . '/../../uploads/payments/',
        __DIR__ . '/../../public/uploads/payment_proofs/',
        __DIR__ . '/../../assets/uploads/receipts/'
    ];
    
    $uploadDir = null;
    $uploadPath = null;
    $popUrl = null;
    
    foreach ($uploadDirs as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (is_dir($dir) && is_writable($dir)) {
            $uploadDir = $dir;
            $uploadPath = $dir . $secureFilename;
            if (strpos($dir, '/uploads/payments/') !== false) {
                $popUrl = '/uploads/payments/' . $secureFilename;
            } elseif (strpos($dir, '/public/uploads/payment_proofs/') !== false) {
                $popUrl = '/public/uploads/payment_proofs/' . $secureFilename;
            } else {
                $popUrl = '/assets/uploads/receipts/' . $secureFilename;
            }
            break;
        }
    }
    
    if (!$uploadDir) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Upload directory not available. Please contact support.']);
        exit;
    }
    
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to upload file. Please try again.']);
        exit;
    }

    $pdo->beginTransaction();
    
    try {
        $paymentMethodDb = 'Bank Transfer';
        if ($paymentMethod === 'mobile' || stripos($paymentMethod, 'ewallet') !== false) {
            $paymentMethodDb = 'FNB eWallet';
        } elseif (stripos($paymentMethod, 'bank windhoek') !== false) {
            $paymentMethodDb = 'Bank Windhoek EasyWallet';
        } elseif (stripos($paymentMethod, 'standard bank') !== false || stripos($paymentMethod, 'bluevoucher') !== false) {
            $paymentMethodDb = 'Standard Bank BlueVoucher';
        } elseif (stripos($paymentMethod, 'nedbank') !== false) {
            $paymentMethodDb = 'Nedbank Money';
        }
        
        // Insert with CORRECT column names from database schema
        // Database has: mobile_number (NOT sender_mobile)
        $stmt = $pdo->prepare("
            INSERT INTO payments (
                user_id, 
                payment_type, 
                amount, 
                currency,
                plan_type,
                proof_url, 
                payment_method, 
                provider,
                mobile_number,
                sender_name, 
                sender_bank,
                sender_account_number,
                proof_filename,
                proof_filepath,
                transaction_reference,
                whatsapp_number,
                notes,
                status, 
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        
        $stmt->execute([
            $userId,
            'subscription',
            $amount,
            'NAD',
            $plan,
            $popUrl,
            $paymentMethodDb,
            $provider,
            $mobileNumber,
            $senderName ?: ($user['name'] ?? null),
            $senderBank,
            $senderAccountNumber,
            $secureFilename,
            $uploadPath,
            $reference,
            $whatsappNumber ?: $mobileNumber,
            $notes
        ]);
        
        $paymentId = $pdo->lastInsertId();

        $pdo->commit();

        // Send notification (non-blocking)
        try {
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, created_at) 
                VALUES (?, ?, ?, 'payment', NOW())
            ");
            $stmt->execute([
                $userId,
                'Payment Proof Submitted',
                'Your payment proof for ' . ucfirst($plan) . ' plan (N$' . number_format($amount) . ') has been submitted. Admin will verify within 24 hours.'
            ]);
        } catch (PDOException $e) {
            error_log('Notification error (non-fatal): ' . $e->getMessage());
        }

        echo json_encode([
            'success' => true,
            'message' => 'Payment submitted successfully! Admin will verify within 24 hours.',
            'payment_id' => $paymentId
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        if (file_exists($uploadPath)) {
            @unlink($uploadPath);
        }
        throw $e;
    }

} catch (PDOException $e) {
    error_log('Checkout DB error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log('Checkout error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
