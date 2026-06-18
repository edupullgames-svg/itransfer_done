<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EmailService.php';

header('Content-Type: application/json');

requireLogin();
try {
    requireAdminAccess();
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$email = $input['email'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}

try {
    $emailService = new EmailService($pdo);
    
    $subject = 'iTransfer Namibia - Test Email';
    $body = '
        <h2>Email System Test</h2>
        <p>This is a test email from the iTransfer Namibia email diagnostics system.</p>
        <p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>
        <p>If you received this email, your email delivery system is working correctly.</p>
    ';
    
    $result = $emailService->send($email, $subject, $body);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO email_logs (recipient, subject, status, error_message, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $email,
            $subject,
            $result['success'] ? 'sent' : 'failed',
            $result['success'] ? null : ($result['error'] ?? 'Unknown error')
        ]);
    } catch (PDOException $e) {
        error_log('Email log insert failed (table may not exist yet): ' . $e->getMessage());
    }
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => "Test email sent successfully to $email",
            'method' => $result['method'] ?? 'unknown'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to send test email',
            'error' => $result['error'] ?? 'Unknown error'
        ]);
    }
    
} catch (Exception $e) {
    error_log('Test email error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error sending test email',
        'error' => $e->getMessage()
    ]);
}
