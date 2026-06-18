<?php
/**
 * Contact Form API Endpoint
 * Sends contact form submissions to info@itransfernamibia.com
 */

// Allow CORS for same-origin requests
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../config.php';

// Get input data
$input = json_decode(file_get_contents('php://input'), true);

// If JSON parsing failed, try form data
if (!$input) {
    $input = $_POST;
}

// Validate required fields
$name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');
$subject = trim($input['subject'] ?? '');
$message = trim($input['message'] ?? '');

$captchaAnswer = intval($input['captcha_answer'] ?? 0);
$captchaExpected = intval($input['captcha_expected'] ?? -1);

$errors = [];

if (empty($name)) {
    $errors[] = 'Name is required';
}

if (empty($email)) {
    $errors[] = 'Email is required';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address';
}

if (empty($subject)) {
    $errors[] = 'Subject is required';
}

if (empty($message)) {
    $errors[] = 'Message is required';
}

if ($captchaAnswer !== $captchaExpected || $captchaExpected <= 0) {
    $errors[] = 'Please solve the security question correctly';
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
    exit;
}

try {
    // Store in database
    global $pdo;
    
    if ($pdo) {
        $stmt = $pdo->prepare("
            INSERT INTO contact_messages (name, email, subject, message, status, created_at)
            VALUES (?, ?, ?, ?, 'new', NOW())
        ");
        $stmt->execute([$name, $email, $subject, $message]);
    }
    
    $to = 'info@itransfernamibia.com';
    $email_subject = "[iTransfer Contact] " . $subject;
    
    $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // Build HTML email body
    $email_body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #1e3a8a; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f9fafb; padding: 30px; border: 1px solid #e5e7eb; }
            .field { margin-bottom: 15px; }
            .label { font-weight: bold; color: #1e3a8a; }
            .value { margin-top: 5px; padding: 10px; background: white; border-radius: 4px; border: 1px solid #e5e7eb; }
            .footer { background: #f3f4f6; padding: 15px; text-align: center; font-size: 12px; color: #6b7280; border-radius: 0 0 8px 8px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>New Contact Form Submission</h2>
            </div>
            <div class='content'>
                <div class='field'>
                    <div class='label'>Name:</div>
                    <div class='value'>" . htmlspecialchars($name) . "</div>
                </div>
                <div class='field'>
                    <div class='label'>Email:</div>
                    <div class='value'><a href='mailto:" . htmlspecialchars($email) . "'>" . htmlspecialchars($email) . "</a></div>
                </div>
                <div class='field'>
                    <div class='label'>Subject:</div>
                    <div class='value'>" . htmlspecialchars($subject) . "</div>
                </div>
                <div class='field'>
                    <div class='label'>Message:</div>
                    <div class='value'>" . nl2br(htmlspecialchars($message)) . "</div>
                </div>
                <div class='field'>
                    <div class='label'>Submitted:</div>
                    <div class='value'>" . date('F j, Y \a\t g:i A') . "</div>
                </div>
                <div class='field'>
                    <div class='label'>IP Address:</div>
                    <div class='value'>" . htmlspecialchars($ip_address) . "</div>
                </div>
            </div>
            <div class='footer'>
                This message was sent from the iTransfer Namibia website contact form.
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: iTransfer Namibia <info@itransfernamibia.com>',
        'Reply-To: ' . $email,
        'X-Mailer: PHP/' . phpversion()
    ];
    
    // Send the email
    $mail_sent = @mail($to, $email_subject, $email_body, implode("\r\n", $headers));
    
    // Also send auto-reply to the sender
    $auto_reply_subject = "Thank you for contacting iTransfer Namibia";
    $auto_reply_body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #1e3a8a; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f9fafb; padding: 30px; border: 1px solid #e5e7eb; }
            .footer { background: #f3f4f6; padding: 15px; text-align: center; font-size: 12px; color: #6b7280; border-radius: 0 0 8px 8px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Thank You for Contacting Us</h2>
            </div>
            <div class='content'>
                <p>Dear " . htmlspecialchars($name) . ",</p>
                <p>Thank you for reaching out to iTransfer Namibia. We have received your message and will respond within 24-48 business hours.</p>
                <p><strong>Your message details:</strong></p>
                <p><em>Subject: " . htmlspecialchars($subject) . "</em></p>
                <p>If your matter is urgent, please call us at <strong>+264 81 457 4899</strong>.</p>
                <p>Best regards,<br>The iTransfer Namibia Team</p>
            </div>
            <div class='footer'>
                Erf 1298, Ekuku, Omuve Street, Oshakati, Namibia<br>
                Email: info@itransfernamibia.com | Phone: +264 81 457 4899
            </div>
        </div>
    </body>
    </html>
    ";
    
    $auto_headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: iTransfer Namibia <info@itransfernamibia.com>',
        'X-Mailer: PHP/' . phpversion()
    ];
    
    @mail($email, $auto_reply_subject, $auto_reply_body, implode("\r\n", $auto_headers));
    
    // Return success response
    echo json_encode([
        'success' => true, 
        'message' => 'Thank you for your message! We will get back to you within 24-48 hours.',
        'mail_sent' => $mail_sent
    ]);
    
} catch (Exception $e) {
    error_log("Contact form error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'An error occurred while sending your message. Please try again later.'
    ]);
}
