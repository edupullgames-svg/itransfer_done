<?php
/**
 * Subscription Upgrade API
 * Handles plan upgrades with proof of payment
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user = Auth::user();
$userId = $user['id'];

// Get form data
$plan = $_POST['plan'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);
$paymentMethodId = $_POST['payment_method'] ?? '';
$senderName = $_POST['sender_name'] ?? '';
$senderBank = $_POST['sender_bank'] ?? '';
$senderAccountNumber = $_POST['sender_account_number'] ?? '';
$transactionReference = $_POST['transaction_reference'] ?? '';

if (!$plan || !$amount || !$paymentMethodId) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$validPlans = ['standard', 'premium', 'ultimate'];
if (!in_array($plan, $validPlans)) {
    echo json_encode(['success' => false, 'message' => 'Invalid plan selected']);
    exit;
}

try {
    // Get payment method details
    $stmt = $pdo->prepare("SELECT * FROM payment_methods WHERE id = ?");
    $stmt->execute([$paymentMethodId]);
    $paymentMethod = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$paymentMethod) {
        echo json_encode(['success' => false, 'message' => 'Invalid payment method']);
        exit;
    }
    
    // Handle file upload
    $proofFilePath = null;
    if (isset($_FILES['proof_of_payment']) && $_FILES['proof_of_payment']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../assets/uploads/payments/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileExt = strtolower(pathinfo($_FILES['proof_of_payment']['name'], PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
        
        if (!in_array($fileExt, $allowedExts)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: JPG, PNG, GIF, PDF']);
            exit;
        }
        
        if ($_FILES['proof_of_payment']['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'File too large. Maximum 5MB allowed']);
            exit;
        }
        
        $fileName = 'pop_' . $userId . '_' . time() . '.' . $fileExt;
        $filePath = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['proof_of_payment']['tmp_name'], $filePath)) {
            $proofFilePath = 'assets/uploads/payments/' . $fileName;
        }
    }
    
    // Create payment record
    $stmt = $pdo->prepare("
        INSERT INTO payments (
            user_id, amount, payment_type, plan_type, payment_method, payment_method_id,
            sender_name, sender_bank, sender_account_number, transaction_reference,
            proof_filepath, status, created_at
        ) VALUES (?, ?, 'subscription', ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    $stmt->execute([
        $userId,
        $amount,
        $plan,
        $paymentMethod['name'],
        $paymentMethodId,
        $senderName,
        $senderBank,
        $senderAccountNumber,
        $transactionReference,
        $proofFilePath
    ]);
    
    $paymentId = $pdo->lastInsertId();
    
    // Create notification for admins
    try {
        $stmt = $pdo->prepare("
            INSERT INTO admin_notifications (title, message, type, related_id, action_url, created_at)
            VALUES (?, ?, 'payment', ?, ?, NOW())
        ");
        $stmt->execute([
            'New Payment Submitted',
            $user['name'] . ' submitted a payment of N$' . number_format($amount, 2) . ' for ' . ucfirst($plan) . ' plan',
            $paymentId,
            BASE_PATH . '/admin/payments'
        ]);
    } catch (PDOException $e) {
        error_log("Admin notification error: " . $e->getMessage());
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment submitted successfully. Awaiting approval.',
        'payment_id' => $paymentId
    ]);
    
} catch (PDOException $e) {
    error_log("Subscription upgrade error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
