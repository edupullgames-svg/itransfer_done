<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EmailService.php';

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

$userId = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

$requestId = $data['request_id'] ?? null;
$paymentMethod = $data['payment_method'] ?? null;
$paymentReference = $data['payment_reference'] ?? null;
$proofUrl = $data['proof_url'] ?? null;
$sendViaWhatsApp = $data['send_via_whatsapp'] ?? false;

if (!$requestId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Transfer request ID is required']);
    exit;
}

try {
    // Verify the transfer request belongs to the user
    $stmt = $pdo->prepare("SELECT id, user_id FROM transfer_requests WHERE id = ? AND user_id = ?");
    $stmt->execute([$requestId, $userId]);
    $transferRequest = $stmt->fetch();
    
    if (!$transferRequest) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Transfer request not found']);
        exit;
    }
    
    // Check if already has an active featured listing
    $stmt = $pdo->prepare("SELECT id FROM featured_listings WHERE request_id = ? AND status IN ('pending', 'active')");
    $stmt->execute([$requestId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'This request already has a pending or active featured listing']);
        exit;
    }
    
    // Get featured listing price from settings
    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'featured_listing_price'");
    $price = $stmt ? $stmt->fetchColumn() : 50;
    
    // Calculate dates (7 days from today)
    $startDate = date('Y-m-d');
    $endDate = date('Y-m-d', strtotime('+7 days'));
    
    // Create featured listing request
    $stmt = $pdo->prepare("
        INSERT INTO featured_listings 
        (user_id, request_id, start_date, end_date, amount_paid, payment_method, payment_reference, payment_proof_url, status, notes) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
    ");
    
    $notes = $sendViaWhatsApp ? 'Payment sent via WhatsApp to +264 81 457 4899' : 'Payment proof uploaded';
    
    $stmt->execute([
        $userId,
        $requestId,
        $startDate,
        $endDate,
        $price,
        $paymentMethod,
        $paymentReference,
        $proofUrl,
        $notes
    ]);
    
    $featuredId = $pdo->lastInsertId();
    
    // Get user info
    $stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    // Send confirmation email
    $emailService = new EmailService($pdo);
    $emailService->sendEmail(
        $user['email'],
        'Featured Listing Request Received',
        'featured_listing_submitted',
        [
            'user_name' => $user['name'],
            'request_id' => $requestId,
            'amount' => 'N$ ' . number_format($price, 2),
            'duration' => '7 days',
            'start_date' => date('F d, Y', strtotime($startDate)),
            'end_date' => date('F d, Y', strtotime($endDate)),
            'payment_method' => $paymentMethod,
            'whatsapp_number' => $sendViaWhatsApp ? '+264 81 457 4899' : null
        ]
    );
    
    // Create notification for user
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, type, is_read) 
        VALUES (?, ?, ?, 'info', 0)
    ");
    $stmt->execute([
        $userId,
        'Featured Listing Submitted',
        'Your featured listing request has been submitted. Admin will review your payment within 24-48 hours.'
    ]);
    
    // Notify admin
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'admin'");
    $stmt->execute();
    $admins = $stmt->fetchAll();
    
    foreach ($admins as $admin) {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, is_read) 
            VALUES (?, ?, ?, 'info', 0)
        ");
        $stmt->execute([
            $admin['id'],
            'New Featured Listing Request',
            $user['name'] . ' has requested a featured listing for N$ ' . $price . '. Please review the payment.'
        ]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Featured listing request submitted successfully',
        'featured_id' => $featuredId,
        'notification' => $sendViaWhatsApp 
            ? 'Please send proof of payment via WhatsApp to +264 81 457 4899. Admin will approve within 24-48 hours.' 
            : 'Your payment proof has been received. Admin will approve within 24-48 hours.'
    ]);

} catch (PDOException $e) {
    error_log("[v0] Featured listing request error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to process request. Please try again.']);
}
?>
