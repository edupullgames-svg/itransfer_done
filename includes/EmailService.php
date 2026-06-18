<?php
/**
 * EmailService - Complete Email System for iTransfer Namibia
 * Handles all transactional, automated, and marketing emails
 *
 * OVERHAULED: Real-time sending with priority queue, immediate retry, better error handling
 */
class EmailService {
    private $pdo;
    private $fromEmail;
    private $fromName;
    private $logoUrl = 'https://itransfernamibia.com/assets/images/logo.png';
    private $address = 'Erf 1298, Ekuku, Omuve Street, Oshakati, Namibia';
    private $adminEmail = 'info@itransfernamibia.com';

    private $useSmtp = false;

    private $smtpHost = 'lim108.truehost.cloud';
    private $smtpPort = 465;
    private $smtpUser = 'greetings@itransfernamibia.com';
    private $smtpPass = 'Freedom@2025';
    private $smtpSecure = 'ssl';

    private $maxRetries = 3;
    private $retryDelay = 1; // seconds between retries
    private $immediateRetry = true; // Try multiple transports before queuing

    private $bankDetails = [
        'holder' => 'POPYA ASSISTANCE FOUNDATION',
        'bank' => 'Bank Windhoek',
        'account' => 'CHK-8045950486',
        'branch' => '483-373',
        'swift' => 'BWLINANX',
        'type' => 'Business Cheque Account'
    ];

    public function __construct($pdo = null) {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif (isset($GLOBALS['pdo'])) {
            $this->pdo = $GLOBALS['pdo'];
        }

        $this->fromEmail = 'greetings@itransfernamibia.com';
        $this->fromName = 'iTransfer Namibia';

        $this->loadSmtpConfig();
    }

    public function setPdo($pdo) {
        $this->pdo = $pdo;
    }

    private function loadSmtpConfig() {
        $envSmtpHost = $_ENV['SMTP_HOST'] ?? getenv('SMTP_HOST');
        $envSmtpPort = $_ENV['SMTP_PORT'] ?? getenv('SMTP_PORT');
        $envSmtpUser = $_ENV['SMTP_USER'] ?? getenv('SMTP_USER');
        $envSmtpPass = $_ENV['SMTP_PASS'] ?? getenv('SMTP_PASS');
        $envSmtpSecure = $_ENV['SMTP_SECURE'] ?? getenv('SMTP_SECURE');

        // Override defaults if environment variables are set
        if (!empty($envSmtpHost)) {
            $this->smtpHost = $envSmtpHost;
            $this->smtpPort = (int)($envSmtpPort ?: 465);
            $this->smtpUser = $envSmtpUser ?: '';
            $this->smtpPass = $envSmtpPass ?: '';
            $this->smtpSecure = $envSmtpSecure ?: 'ssl';
        }

        // Try to load from database (overrides env if present)
        if ($this->pdo) {
            try {
                $stmt = $this->pdo->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'smtp%' OR setting_key LIKE 'from%' OR setting_key = 'email_enabled'");
                $stmt->execute();
                $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

                if (!empty($settings['smtp_host'])) {
                    $this->smtpHost = $settings['smtp_host'];
                    $this->smtpPort = (int)($settings['smtp_port'] ?? 465);
                    $this->smtpUser = $settings['smtp_user'] ?? $settings['smtp_username'] ?? '';
                    $this->smtpPass = $settings['smtp_pass'] ?? $settings['smtp_password'] ?? '';
                    $this->smtpSecure = $settings['smtp_secure'] ?? $settings['smtp_encryption'] ?? 'ssl';
                }

                if (!empty($settings['from_email'])) {
                    $this->fromEmail = $settings['from_email'];
                }
                if (!empty($settings['from_name'])) {
                    $this->fromName = $settings['from_name'];
                }
                if (!empty($settings['admin_email'])) {
                    $this->adminEmail = $settings['admin_email'];
                }

                if (isset($settings['email_enabled']) && $settings['email_enabled'] === '0') {
                    error_log("EmailService: Emails are globally disabled in system settings");
                }
            } catch (Exception $e) {
                error_log("Could not load SMTP settings from database: " . $e->getMessage());
            }
        }

        $this->useSmtp = !empty($this->smtpHost) && !empty($this->smtpUser) && !empty($this->smtpPass);

        if ($this->useSmtp) {
            error_log("EmailService: SMTP configured - Host: {$this->smtpHost}, Port: {$this->smtpPort}, User: {$this->smtpUser}, Secure: {$this->smtpSecure}");
        } else {
            error_log("EmailService: SMTP not fully configured - Host: {$this->smtpHost}, User: {$this->smtpUser}, Pass: " . (empty($this->smtpPass) ? 'NOT SET' : 'SET'));
        }
    }

    private function isMailAvailable() {
        return function_exists('mail') && !in_array('mail', array_map('trim', explode(',', ini_get('disable_functions'))));
    }

    private function wrapEmailLines($body, $maxLength = 998) {
        $lines = explode("\n", $body);
        $wrapped = [];
        
        foreach ($lines as $line) {
            $line = rtrim($line, "\r");
            
            if (strlen($line) <= $maxLength) {
                $wrapped[] = $line;
                continue;
            }
            
            // Wrap long lines at safe breakpoints
            $currentLine = '';
            $words = explode(' ', $line);
            
            foreach ($words as $word) {
                if (strlen($currentLine . $word) > $maxLength - 10) {
                    if (!empty($currentLine)) {
                        $wrapped[] = trim($currentLine);
                        $currentLine = '';
                    }
                    
                    // If single word is too long, hard break it
                    if (strlen($word) > $maxLength - 10) {
                        $wrapped[] = substr($word, 0, $maxLength - 10);
                        $word = substr($word, $maxLength - 10);
                    }
                }
                $currentLine .= $word . ' ';
            }
            
            if (!empty($currentLine)) {
                $wrapped[] = trim($currentLine);
            }
        }
        
        return implode("\r\n", $wrapped);
    }

    private function sendWithNativeSmtp($to, $subject, $body, $attempt = 1) {
        $socket = null;
        try {
            $body = $this->wrapEmailLines($body, 990);
            
            if ($this->smtpPort == 465) {
                $context = stream_context_create([
                    'ssl' => [
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    ]
                ]);
                $socket = @stream_socket_client(
                    "ssl://{$this->smtpHost}:{$this->smtpPort}",
                    $errno,
                    $errstr,
                    30,
                    STREAM_CLIENT_CONNECT,
                    $context
                );
            } else {
                $socket = @fsockopen($this->smtpHost, $this->smtpPort, $errno, $errstr, 30);
            }

            if (!$socket) {
                throw new Exception("Could not connect to SMTP server {$this->smtpHost}:{$this->smtpPort}: $errstr ($errno)");
            }

            stream_set_timeout($socket, 30);

            $response = $this->smtpGetResponse($socket);
            if (substr($response, 0, 3) != '220') {
                throw new Exception("SMTP greeting failed: $response");
            }

            $this->smtpCommand($socket, "EHLO " . gethostname());

            if ($this->smtpPort == 587 && $this->smtpSecure === 'tls') {
                $this->smtpCommand($socket, "STARTTLS");
                $crypto = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT);
                if (!$crypto) {
                    throw new Exception("Failed to enable TLS encryption");
                }
                $this->smtpCommand($socket, "EHLO " . gethostname());
            }

            $authResponse = $this->smtpCommand($socket, "AUTH LOGIN");
            $this->smtpCommand($socket, base64_encode($this->smtpUser));
            $this->smtpCommand($socket, base64_encode($this->smtpPass));

            $this->smtpCommand($socket, "MAIL FROM:<{$this->fromEmail}>");
            $this->smtpCommand($socket, "RCPT TO:<{$to}>");
            $this->smtpCommand($socket, "DATA");

            $boundary = md5(uniqid(time()));
            $headers = "From: {$this->fromName} <{$this->fromEmail}>\r\n";
            $headers .= "To: {$to}\r\n";
            $headers .= "Subject: {$subject}\r\n";
            $headers .= "Date: " . date('r') . "\r\n";
            $headers .= "Message-ID: <" . md5(uniqid()) . "@itransfernamibia.com>\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "Content-Transfer-Encoding: 8bit\r\n";

            $body = str_replace("\r\n.", "\r\n..", $body);

            $message = $headers . "\r\n" . $body . "\r\n.";
            fwrite($socket, $message . "\r\n");
            $response = $this->smtpGetResponse($socket);

            if (substr($response, 0, 3) != '250') {
                throw new Exception("Failed to send message: $response");
            }

            $this->smtpCommand($socket, "QUIT", false);
            fclose($socket);

            return ['success' => true, 'transport' => 'smtp', 'response' => $response];

        } catch (Exception $e) {
            if ($socket) {
                @fclose($socket);
            }

            if ($attempt < $this->maxRetries && $this->shouldRetry($e->getMessage())) {
                sleep($this->retryDelay);
                return $this->sendWithNativeSmtp($to, $subject, $body, $attempt + 1);
            }

            return ['success' => false, 'transport' => 'smtp', 'error' => $e->getMessage()];
        }
    }

    private function shouldRetry($errorMessage) {
        $transientErrors = [
            'Connection timed out',
            'Connection refused',
            'Temporary',
            '421',
            '450',
            '451',
            '452',
            'try again'
        ];

        foreach ($transientErrors as $error) {
            if (stripos($errorMessage, $error) !== false) {
                return true;
            }
        }
        return false;
    }

    private function smtpCommand($socket, $command, $expectResponse = true) {
        fwrite($socket, $command . "\r\n");
        if ($expectResponse) {
            $response = $this->smtpGetResponse($socket);
            $code = substr($response, 0, 3);
            if ($code[0] == '4' || $code[0] == '5') {
                throw new Exception("SMTP error for command: $response");
            }
            return $response;
        }
        return true;
    }

    private function smtpGetResponse($socket) {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (isset($line[3]) && $line[3] == ' ') {
                break;
            }
        }
        return trim($response);
    }

    // ==========================================
    // CORE EMAIL SENDING - FIXED FOR PROPER DELIVERY DETECTION
    // ==========================================

    /**
     * Send email with immediate retry and fallback transports
     * Priority: SMTP -> mail() -> Queue
     *
     * @return array An array with status: ['success' => bool, 'delivered' => bool, 'method' => string, 'message' => string, 'smtp_error' => string|null, 'timestamp' => string]
     */
    public function send($to, $subject, $template, $data = [], $priority = 'normal') {
        $startTime = microtime(true);

        try {
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                error_log("EmailService: Invalid email address: {$to}");
                return [
                    'success' => false,
                    'delivered' => false,
                    'method' => 'none',
                    'message' => 'Invalid email address',
                    'timestamp' => date('Y-m-d H:i:s')
                ];
            }

            if ($this->pdo) {
                try {
                    $stmt = $this->pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'email_enabled'");
                    $stmt->execute();
                    $emailEnabled = $stmt->fetchColumn();
                    if ($emailEnabled === '0') {
                        error_log("EmailService: Email sending is globally disabled");
                        $queued = $this->queueEmailWithPriority($to, $subject, $template, $data, $priority);
                        return [
                            'success' => false,
                            'delivered' => false,
                            'method' => 'queued',
                            'message' => 'Email queued (sending disabled)',
                            'timestamp' => date('Y-m-d H:i:s')
                        ];
                    }
                } catch (Exception $e) {
                    // Continue if table doesn't exist
                }
            }

            $templatePath = __DIR__ . '/../views/emails/' . $template . '.php';

            if (!file_exists($templatePath)) {
                $body = $this->getInlineTemplate($template, $data);
            } else {
                ob_start();
                extract($data);
                include $templatePath;
                $body = ob_get_clean();
            }

            $body = $this->wrapInTemplate($body, $subject);

            $result = null;
            $transport = 'none';
            $smtpError = null;

            if ($this->useSmtp) {
                $result = $this->sendWithNativeSmtp($to, $subject, $body);
                if ($result['success']) {
                    $this->logEmailDelivery($to, $subject, $template, 'smtp', 'sent', $result['response'] ?? null);
                    $this->recordDeliveryMetrics($startTime, 'smtp', true);
                    error_log("EmailService: Email DELIVERED successfully via SMTP to {$to}");
                    return [
                        'success' => true,
                        'delivered' => true,
                        'method' => 'smtp',
                        'message' => 'Email sent via SMTP',
                        'timestamp' => date('Y-m-d H:i:s')
                    ];
                }
                $transport = 'smtp_failed';
                $smtpError = $result['error'] ?? 'Unknown SMTP error';
                error_log("EmailService: SMTP FAILED for {$to}: " . $smtpError);
            }

            if ($this->isMailAvailable()) {
                $mailResult = $this->sendWithMail($to, $subject, $body);
                if ($mailResult) {
                    $this->logEmailDelivery($to, $subject, $template, 'mail', 'sent');
                    $this->recordDeliveryMetrics($startTime, 'mail', true);
                    error_log("EmailService: Email DELIVERED successfully via mail() to {$to}");
                    return [
                        'success' => true,
                        'delivered' => true,
                        'method' => 'mail',
                        'message' => 'Email sent via PHP mail()',
                        'timestamp' => date('Y-m-d H:i:s')
                    ];
                }
                $transport = 'mail_failed';
                error_log("EmailService: mail() FAILED for {$to}");
            }

            if ($this->queueEmailWithPriority($to, $subject, $template, $data, $priority)) {
                $this->logEmailDelivery($to, $subject, $template, 'queue', 'queued');
                $this->recordDeliveryMetrics($startTime, 'queue', true);
                error_log("EmailService: Email QUEUED (not delivered) for {$to} - SMTP and mail() both failed");
                return [
                    'success' => false,
                    'delivered' => false,
                    'method' => 'queued',
                    'message' => 'Email queued - SMTP and mail() failed',
                    'smtp_error' => $smtpError,
                    'timestamp' => date('Y-m-d H:i:s')
                ];
            }

            $this->logEmailDelivery($to, $subject, $template, $transport, 'failed', 'All transports failed');
            $this->recordDeliveryMetrics($startTime, 'none', false);
            error_log("EmailService: ALL email transports FAILED for {$to}");
            return [
                'success' => false,
                'delivered' => false,
                'method' => 'none',
                'message' => 'All email methods failed',
                'smtp_error' => $smtpError,
                'timestamp' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            error_log("EmailService::send error: " . $e->getMessage());
            $this->logEmailDelivery($to, $subject, $template, 'error', 'failed', $e->getMessage());
            return [
                'success' => false,
                'delivered' => false,
                'method' => 'error',
                'message' => $e->getMessage(),
                'timestamp' => date('Y-m-d H:i:s')
            ];
        }
    }

    /**
     * Send high-priority email (critical transactional emails)
     * Uses more aggressive retry and skips queue
     */
    public function sendCritical($to, $subject, $template, $data = []) {
        $originalRetries = $this->maxRetries;
        $this->maxRetries = 5; // More retries for critical emails

        $result = $this->send($to, $subject, $template, $data, 'critical');

        $this->maxRetries = $originalRetries;
        return $result;
    }

    public function sendRaw($to, $subject, $htmlContent) {
        $startTime = microtime(true);

        try {
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                error_log("EmailService: Invalid email address: {$to}");
                return false;
            }

            if ($this->useSmtp) {
                $result = $this->sendWithNativeSmtp($to, $subject, $htmlContent);
                if ($result['success']) {
                    $this->logEmailDelivery($to, $subject, 'raw_html', 'smtp', 'sent');
                    $this->recordDeliveryMetrics($startTime, 'smtp', true);
                    return true;
                }
            }

            if ($this->isMailAvailable()) {
                if ($this->sendWithMail($to, $subject, $htmlContent)) {
                    $this->logEmailDelivery($to, $subject, 'raw_html', 'mail', 'sent');
                    $this->recordDeliveryMetrics($startTime, 'mail', true);
                    return true;
                }
            }

            error_log("EmailService: Failed to send raw email to {$to}");
            return false;

        } catch (Exception $e) {
            error_log("EmailService::sendRaw error: " . $e->getMessage());
            return false;
        }
    }

    private function wrapInTemplate($content, $subject) {
        $year = date('Y');
        $logoUrl = $this->logoUrl;
        $address = $this->address;

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{$subject}</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style>
        /* Reset */
        body, table, td, p, a, li, blockquote { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }

        body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #1f2937;
            background-color: #f3f4f6;
        }

        .email-wrapper {
            width: 100%;
            background-color: #f3f4f6;
            padding: 40px 20px;
        }

        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07), 0 10px 40px rgba(0, 0, 0, 0.05);
        }

        .email-header {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            padding: 30px 40px;
            text-align: center;
        }

        .logo {
            max-width: 180px;
            height: auto;
            margin-bottom: 8px;
        }

        .header-tagline {
            color: #ffffff;
            font-size: 14px;
            margin: 0;
            opacity: 0.9;
            letter-spacing: 0.5px;
        }

        .email-content {
            padding: 40px;
        }

        .email-footer {
            text-align: center;
            padding: 25px 40px;
            background: #f8fafc;
            border-top: 1px solid #e5e7eb;
        }

        .footer-logo {
            max-width: 120px;
            height: auto;
            margin-bottom: 15px;
            opacity: 0.7;
        }

        .footer-text {
            color: #6b7280;
            font-size: 12px;
            margin: 0 0 8px 0;
            line-height: 1.5;
        }

        .footer-links {
            margin-top: 15px;
        }

        .footer-links a {
            color: #3b82f6;
            text-decoration: none;
            margin: 0 10px;
            font-size: 12px;
        }

        .social-links {
            margin-top: 15px;
        }

        .social-links a {
            display: inline-block;
            margin: 0 5px;
        }

        h1, h2, h3 { color: #1e3a8a; margin-top: 0; }

        .button {
            display: inline-block;
            padding: 14px 32px;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            box-shadow: 0 4px 14px rgba(59, 130, 246, 0.3);
        }

        .button-gold {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            box-shadow: 0 4px 14px rgba(245, 158, 11, 0.3);
        }

        .info-box {
            background: #f0f9ff;
            border-left: 4px solid #3b82f6;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
        }

        .success-box {
            background: #f0fdf4;
            border-left-color: #22c55e;
        }

        .warning-box {
            background: #fef3c7;
            border-left-color: #f59e0b;
        }

        .error-box {
            background: #fef2f2;
            border-left-color: #ef4444;
        }

        @media only screen and (max-width: 600px) {
            .email-wrapper { padding: 20px 10px !important; }
            .email-header, .email-content, .email-footer { padding: 25px 20px !important; }
            .button { padding: 12px 24px !important; font-size: 14px !important; }
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="email-container">
            <div class="email-header">
                <img src="{$logoUrl}" alt="iTransfer Namibia" class="logo" onerror="this.style.display='none'">
                <p class="header-tagline">Connecting Teachers Across Namibia</p>
            </div>
            <div class="email-content">
                {$content}
            </div>
            <div class="email-footer">
                <p class="footer-text"><strong>iTransfer Namibia</strong></p>
                <p class="footer-text">{$address}</p>
                <p class="footer-text">Phone: +264 81 457 4899</p>
                <div class="footer-links">
                    <a href="https://itransfernamibia.com">Website</a>
                    <a href="https://itransfernamibia.com/dashboard">Dashboard</a>
                    <a href="mailto:info@itransfernamibia.com">Contact Us</a>
                </div>
                <p class="footer-text" style="margin-top: 20px; color: #9ca3af;">
                    &copy; {$year} iTransfer Namibia. All rights reserved.
                </p>
                <p class="footer-text" style="font-size: 11px; color: #9ca3af;">
                    You received this email because you have an account with iTransfer Namibia.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
HTML;
    }

    private function sendWithMail($to, $subject, $body) {
        $body = $this->wrapEmailLines($body, 990);
        
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $this->fromName . ' <' . $this->fromEmail . '>',
            'Reply-To: info@itransfernamibia.com',
            'X-Mailer: PHP/' . phpversion()
        ];

        $result = @mail($to, $subject, $body, implode("\r\n", $headers));
        return $result;
    }

    private function queueEmailWithPriority($to, $subject, $template, $data, $priority = 'normal') {
        try {
            if (!$this->pdo) return false;

            // Try priority queue table first
            try {
                $stmt = $this->pdo->prepare("
                    INSERT INTO email_priority_queue
                    (to_email, subject, template, variables, priority, status, created_at)
                    VALUES (?, ?, ?, ?, ?, 'pending', NOW())
                ");
                $stmt->execute([$to, $subject, $template, json_encode($data), $priority]);
                return true;
            } catch (PDOException $e) {
                // Fall back to regular queue if priority table doesn't exist
            }

            // Regular queue fallback
            $stmt = $this->pdo->prepare("
                INSERT INTO email_queue (to_email, subject, template, data, status, created_at)
                VALUES (?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$to, $subject, $template, json_encode($data)]);
            return true;

        } catch (Exception $e) {
            error_log("EmailService: Failed to queue email: " . $e->getMessage());
            return false;
        }
    }

    private function queueEmail($to, $subject, $template, $data) {
        return $this->queueEmailWithPriority($to, $subject, $template, $data, 'normal');
    }

    private function logEmailDelivery($to, $subject, $template, $transport, $status, $response = null) {
        try {
            if (!$this->pdo) return;

            // Try new delivery log table
            try {
                $stmt = $this->pdo->prepare("
                    INSERT INTO email_delivery_log
                    (to_email, subject, template, transport, status, smtp_response, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$to, $subject, $template, $transport, $status, $response]);
                return;
            } catch (PDOException $e) {
                // Fall back to old log table
            }

            // Old log table fallback
            $stmt = $this->pdo->prepare("
                INSERT INTO email_logs (to_email, subject, method, status, sent_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$to, $subject, $transport, $status]);

        } catch (Exception $e) {
            error_log("Email log error: " . $e->getMessage());
        }
    }

    private function recordDeliveryMetrics($startTime, $transport, $success) {
        $duration = round((microtime(true) - $startTime) * 1000); // ms

        // Store in memory for this request (could be extended to database)
        if (!isset($GLOBALS['email_metrics'])) {
            $GLOBALS['email_metrics'] = [];
        }

        $GLOBALS['email_metrics'][] = [
            'transport' => $transport,
            'success' => $success,
            'duration_ms' => $duration,
            'timestamp' => time()
        ];
    }

    private function getInlineTemplate($template, $data) {
        $name = htmlspecialchars($data['name'] ?? 'User');

        switch ($template) {
            case 'broadcast':
                $title = htmlspecialchars($data['title'] ?? 'Notification');
                $message = $data['message'] ?? '';
                $timestamp = $data['timestamp'] ?? date('F j, Y g:i A');

                return "
                <div style='margin-bottom: 20px;'>
                    <p style='font-size: 16px; color: #374151;'>Hi <strong>{$name}</strong>,</p>
                </div>
                <div style='background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; padding: 25px; border-radius: 12px; margin: 20px 0;'>
                    <h2 style='margin: 0 0 10px 0; font-size: 22px;'>{$title}</h2>
                    <p style='margin: 0; font-size: 12px; opacity: 0.9;'>{$timestamp}</p>
                </div>
                <div style='background: #f9fafb; border-radius: 12px; padding: 25px; margin: 20px 0; border: 1px solid #e5e7eb;'>
                    <div style='font-size: 15px; color: #374151; line-height: 1.7;'>" . nl2br(htmlspecialchars($message)) . "</div>
                </div>
                ";

            case 'test':
                return "
                <h2 style='color: #10b981;'>Email Test Successful!</h2>
                <p>This is a test email from iTransfer Namibia.</p>
                <p>If you received this email, your email configuration is working correctly.</p>
                <p><strong>Sent at:</strong> " . date('Y-m-d H:i:s') . "</p>
                ";

            case 'escrow_delivery_confirmed':
                $reference = htmlspecialchars($data['reference'] ?? 'N/A');
                $amount = number_format($data['amount'] ?? 0, 2);
                $payeeName = htmlspecialchars($data['payee_name'] ?? 'The other party');
                $confirmedAt = $data['confirmed_at'] ?? date('F j, Y g:i A');

                return "
                <h2 style='color: #10b981;'>Transfer Confirmed Complete!</h2>
                <p>Dear <strong>{$name}</strong>,</p>
                <p>Great news! {$payeeName} has confirmed that the transfer for escrow <strong>{$reference}</strong> is complete.</p>
                <div class='info-box success-box'>
                    <p><strong>Reference:</strong> {$reference}</p>
                    <p><strong>Amount:</strong> N\${$amount}</p>
                    <p><strong>Confirmed at:</strong> {$confirmedAt}</p>
                </div>
                <p>The payout to the recipient will be processed within 1-2 business days.</p>
                ";

            case 'escrow_payout_processing':
                $reference = htmlspecialchars($data['reference'] ?? 'N/A');
                $netAmount = number_format($data['net_amount'] ?? 0, 2);
                $message = $data['message'] ?? 'Your payout is being processed.';

                return "
                <h2 style='color: #3b82f6;'>Payout Processing</h2>
                <p>Dear <strong>{$name}</strong>,</p>
                <p>{$message}</p>
                <div class='info-box'>
                    <p><strong>Reference:</strong> {$reference}</p>
                    <p><strong>Amount to receive:</strong> <span style='color: #10b981; font-weight: bold;'>N\${$netAmount}</span></p>
                </div>
                <p>You will receive a confirmation email once the payout has been completed.</p>
                ";

            default:
                return "<p>Hello {$name},</p><p>" . ($data['message'] ?? 'You have a new notification.') . "</p>";
        }
    }

    // ==========================================
    // QUEUE PROCESSING - OVERHAULED
    // ==========================================

    /**
     * Process queued emails with priority support
     */
    public function processQueue($limit = 50) {
        try {
            if (!$this->pdo) {
                error_log("EmailService: PDO not available for queue processing.");
                return 0;
            }

            $processed = 0;

            try {
                $stmt = $this->pdo->prepare("
                    SELECT * FROM email_priority_queue
                    WHERE status = 'pending'
                    AND (scheduled_at IS NULL OR scheduled_at <= NOW())
                    AND attempts < max_attempts
                    ORDER BY
                        CASE priority
                            WHEN 'critical' THEN 1
                            WHEN 'high' THEN 2
                            WHEN 'normal' THEN 3
                            WHEN 'low' THEN 4
                        END,
                        created_at ASC
                    LIMIT ?
                ");
                $stmt->execute([$limit]);
                $priorityEmails = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($priorityEmails as $email) {
                    $processed += $this->processQueuedEmail($email, 'priority');
                }
            } catch (PDOException $e) {
                // Priority queue table may not exist
            }

            $remainingLimit = $limit - $processed;
            if ($remainingLimit > 0) {
                $stmt = $this->pdo->prepare("
                    SELECT * FROM email_queue
                    WHERE (status = 'pending' OR (status = 'failed' AND (attempts < 3 OR attempts IS NULL)))
                    ORDER BY 
                        CASE WHEN status = 'pending' THEN 1 ELSE 2 END,
                        created_at ASC
                    LIMIT ?
                ");
                $stmt->execute([$remainingLimit]);
                $emails = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($emails as $email) {
                    $processed += $this->processQueuedEmail($email, 'regular');
                }
            }

            return $processed;
        } catch (Exception $e) {
            error_log("Queue processing error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Process a single queued email
     */
    private function processQueuedEmail($email, $queueType) {
        $table = ($queueType === 'priority') ? 'email_priority_queue' : 'email_queue';
        $dataColumn = ($queueType === 'priority') ? 'variables' : 'data';
        $recipientColumn = ($queueType === 'priority') ? 'to_email' : 'to_email';

        // Handle both column naming conventions
        $recipient = $email[$recipientColumn] ?? $email['recipient'] ?? null;
        if (!$recipient) {
            error_log("EmailService: No recipient found in queued email ID: " . $email['id']);
            return 0;
        }

        $data = json_decode($email[$dataColumn] ?? $email['data'] ?? '{}', true) ?: [];

        try {
            if ($queueType === 'priority') {
                $updateStmt = $this->pdo->prepare("
                    UPDATE {$table}
                    SET status = 'processing', attempts = attempts + 1, last_attempt_at = NOW()
                    WHERE id = ?
                ");
            } else {
                $updateStmt = $this->pdo->prepare("
                    UPDATE {$table} SET status = 'processing', attempts = COALESCE(attempts, 0) + 1 WHERE id = ?
                ");
            }
            $updateStmt->execute([$email['id']]);
        } catch (PDOException $e) {
            // Continue anyway
        }

        // Attempt to send
        $result = $this->sendDirect($recipient, $email['subject'], $email['template'], $data);

        $newStatus = $result ? 'sent' : 'failed';
        
        $errorMessage = null;
        if (!$result) {
            $errorMessage = "Failed after " . (($email['attempts'] ?? 0) + 1) . " attempts";
        }

        // Update status
        try {
            if ($queueType === 'priority') {
                $updateStmt = $this->pdo->prepare("
                    UPDATE {$table}
                    SET status = ?, sent_at = CASE WHEN ? = 'sent' THEN NOW() ELSE NULL END, error_message = ?
                    WHERE id = ?
                ");
                $updateStmt->execute([$newStatus, $newStatus, $errorMessage, $email['id']]);
            } else {
                $updateStmt = $this->pdo->prepare("
                    UPDATE {$table} SET status = ?, processed_at = NOW(), error_message = ? WHERE id = ?
                ");
                $updateStmt->execute([$newStatus, $errorMessage, $email['id']]);
            }
        } catch (PDOException $e) {
            error_log("Failed to update queue status: " . $e->getMessage());
        }

        if (!$result) {
            error_log("Failed to send queued email (ID: {$email['id']}) to {$recipient} - Attempt: " . (($email['attempts'] ?? 0) + 1));
        }

        return $result ? 1 : 0;
    }

    /**
     * Direct send without queue fallback (used by queue processor)
     */
    private function sendDirect($to, $subject, $template, $data) {
        try {
            $templatePath = __DIR__ . '/../views/emails/' . $template . '.php';

            if (!file_exists($templatePath)) {
                $body = $this->getInlineTemplate($template, $data);
            } else {
                ob_start();
                extract($data);
                include $templatePath;
                $body = ob_get_clean();
            }

            $body = $this->wrapInTemplate($body, $subject);

            if ($this->useSmtp) {
                $result = $this->sendWithNativeSmtp($to, $subject, $body);
                if ($result['success']) {
                    $this->logEmailDelivery($to, $subject, $template, 'smtp', 'sent');
                    return true;
                }
            }

            if ($this->isMailAvailable()) {
                if ($this->sendWithMail($to, $subject, $body)) {
                    $this->logEmailDelivery($to, $subject, $template, 'mail', 'sent');
                    return true;
                }
            }

            return false;
        } catch (Exception $e) {
            error_log("sendDirect error: " . $e->getMessage());
            return false;
        }
    }

    // ==========================================
    // REGISTRATION & AUTHENTICATION EMAILS
    // ==========================================

    public function sendWelcomeEmail($userOrEmail, $name = null, $email = null, $role = null, $package = null) {
        if (is_array($userOrEmail)) {
            $toEmail = $userOrEmail['email'];
            $userName = $userOrEmail['first_name'] ?? $userOrEmail['name'] ?? 'User';
            $userEmail = $userOrEmail['email'];
        } else {
            $toEmail = $userOrEmail;
            $userName = $name ?? 'User';
            $userEmail = $email ?? $userOrEmail;
        }

        return $this->sendCritical($toEmail, 'Welcome to iTransfer Namibia!', 'welcome', [
            'name' => $userName,
            'email' => $userEmail,
            'role' => $role ?? 'teacher',
            'package' => $package ?? 'free'
        ]);
    }

    public function sendApprovalEmail($userOrEmail, $name = null) {
        if (is_array($userOrEmail)) {
            $toEmail = $userOrEmail['email'];
            $userName = $userOrEmail['first_name'] ?? $userOrEmail['name'] ?? 'User';
        } else {
            $toEmail = $userOrEmail;
            $userName = $name ?? 'User';
        }

        return $this->send($toEmail, 'Your Account Has Been Approved!', 'registration_approved', [
            'name' => $userName
        ]);
    }

    public function sendRejectionEmail($userOrEmail, $nameOrReason = '', $reason = '') {
        if (is_array($userOrEmail)) {
            $toEmail = $userOrEmail['email'];
            $userName = $userOrEmail['first_name'] ?? $userOrEmail['name'] ?? 'User';
            $rejectReason = $nameOrReason;
        } else {
            $toEmail = $userOrEmail;
            $userName = $nameOrReason ?: 'User';
            $rejectReason = $reason;
        }

        return $this->send($toEmail, 'Account Application Update', 'registration_rejected', [
            'name' => $userName,
            'reason' => $rejectReason
        ]);
    }

    public function sendPasswordResetEmail($userOrEmail, $nameOrResetLink = null, $resetLink = null) {
        if (is_array($userOrEmail)) {
            $toEmail = $userOrEmail['email'];
            $userName = $userOrEmail['first_name'] ?? $userOrEmail['name'] ?? 'User';
            $link = $nameOrResetLink;
        } else {
            $toEmail = $userOrEmail;
            $userName = $nameOrResetLink ?? 'User';
            $link = $resetLink;
        }

        return $this->sendCritical($toEmail, 'Password Reset Request', 'reset_password', [
            'name' => $userName,
            'reset_link' => $link
        ]);
    }

    public function sendConfirmationEmail($userOrEmail, $name = null, $email = null, $confirmationCode = null) {
        if (is_array($userOrEmail)) {
            $toEmail = $userOrEmail['email'];
            $userName = $userOrEmail['first_name'] ?? $userOrEmail['name'] ?? 'User';
            $userEmail = $userOrEmail['email'];
        } else {
            $toEmail = $userOrEmail;
            $userName = $name ?? 'User';
            $userEmail = $email ?? $userOrEmail;
        }

        return $this->sendCritical($toEmail, 'Email Confirmation Required', 'confirmation', [
            'name' => $userName,
            'email' => $userEmail,
            'confirmation_code' => $confirmationCode
        ]);
    }

    public function sendLoginAlertEmail($userOrEmail, $name = null, $email = null) {
        if (is_array($userOrEmail)) {
            $toEmail = $userOrEmail['email'];
            $userName = $userOrEmail['first_name'] ?? $userOrEmail['name'] ?? 'User';
            $userEmail = $userOrEmail['email'];
        } else {
            $toEmail = $userOrEmail;
            $userName = $name ?? 'User';
            $userEmail = $email ?? $userOrEmail;
        }

        return $this->send($toEmail, 'Login Alert from iTransfer Namibia', 'login_alert', [
            'name' => $userName,
            'email' => $userEmail
        ]);
    }

    // ==========================================
    // PAYMENT & SUBSCRIPTION EMAILS
    // ==========================================

    public function sendPaymentApproved($to, $name, $plan, $expiryDate) {
        $amount = $this->getPlanAmount($plan);
        return $this->sendCritical($to, "Payment Approved - Your {$plan} Subscription is Active!", 'payment_approved', [
            'name' => $name,
            'package' => $plan,
            'amount' => $amount,
            'valid_until' => date('F j, Y', strtotime($expiryDate))
        ]);
    }

    public function sendPaymentRejected($to, $name, $reason) {
        return $this->send($to, "Payment Verification Failed - Action Required", 'payment_rejected', [
            'name' => $name,
            'reason' => $reason,
            'upload_url' => (defined('BASE_URL') ? BASE_URL : '') . '/dashboard/subscription'
        ]);
    }

    public function sendPaymentReceived($to, $name, $plan, $amount, $reference) {
        return $this->send($to, "Payment Received - Awaiting Verification", 'payment_received', [
            'name' => $name,
            'package' => $plan,
            'amount' => $amount,
            'reference' => $reference,
            'submission_date' => date('F j, Y g:i A')
        ]);
    }

    public function sendSubscriptionCancelled($to, $name, $plan, $reason = '', $cancelledBy = 'Administrator') {
        return $this->send($to, "Your Subscription Has Been Cancelled", 'subscription_cancelled', [
            'name' => $name,
            'plan' => $plan,
            'reason' => $reason ?: 'No specific reason provided',
            'cancelled_by' => $cancelledBy,
            'cancelled_at' => date('F j, Y g:i A'),
            'renew_url' => (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . '/dashboard/subscription'
        ]);
    }

    public function sendSubscriptionReactivated($to, $name, $plan, $expiryDate, $reactivatedBy = 'Administrator') {
        return $this->send($to, "Your Subscription Has Been Reactivated!", 'subscription_reactivated', [
            'name' => $name,
            'plan' => $plan,
            'valid_until' => date('F j, Y', strtotime($expiryDate)),
            'reactivated_by' => $reactivatedBy,
            'reactivated_at' => date('F j, Y g:i A'),
            'dashboard_url' => (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . '/dashboard'
        ]);
    }

    public function sendDowngradeEmail($to, $name, $targetPlan, $reason = '') {
        return $this->send($to, "Your Plan Has Been Downgraded", 'subscription_downgrade', [
            'name' => $name,
            'new_plan' => ucfirst($targetPlan),
            'reason' => $reason ?: 'Subscription expired or was cancelled',
            'downgraded_at' => date('F j, Y g:i A'),
            'upgrade_url' => (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . '/dashboard/subscription'
        ]);
    }

    public function sendAdminNotification($subject, $message, $actionUrl = null) {
        $adminEmail = 'admin@itransfernamibia.com';
        try {
            if ($this->pdo) {
                $stmt = $this->pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'admin_email'");
                $stmt->execute();
                $result = $stmt->fetchColumn();
                if ($result) $adminEmail = $result;
            }
        } catch (Exception $e) {
            // Use default
        }

        return $this->sendCritical($adminEmail, "[Admin Alert] " . $subject, 'admin_alert', [
            'subject' => $subject,
            'message' => $message,
            'action_url' => $actionUrl,
            'timestamp' => date('F j, Y g:i A')
        ]);
    }

    public function sendSubscriptionExpiringSoon($to, $name, $plan, $expiryDate) {
        $daysLeft = max(0, floor((strtotime($expiryDate) - time()) / 86400));
        return $this->send($to, "Your Subscription Expires in {$daysLeft} Days", 'subscription_expiring_soon', [
            'name' => $name,
            'package' => $plan,
            'expiry_date' => date('F j, Y', strtotime($expiryDate)),
            'days_left' => $daysLeft
        ]);
    }

    public function sendSubscriptionExpired($to, $name, $plan) {
        return $this->send($to, "Your Subscription Has Expired", 'subscription_expired', [
            'name' => $name,
            'package' => $plan,
            'renew_url' => (defined('BASE_URL') ? BASE_URL : '') . '/dashboard/subscription'
        ]);
    }

    // ==========================================
    // TRANSFER & MATCH EMAILS
    // ==========================================

    public function sendTransferRequestNotification($to, $name, $requestDetails) {
        return $this->send($to, "Transfer Request Submitted Successfully", 'transfer_request', [
            'name' => $name,
            'request_id' => $requestDetails['id'] ?? 'N/A',
            'from_school' => $requestDetails['from_school'] ?? 'N/A',
            'to_region' => $requestDetails['to_region'] ?? 'N/A',
            'submission_date' => date('F j, Y g:i A')
        ]);
    }

    public function sendMatchFoundNotification($to, $name, $matchData) {
        return $this->send($to, "New Match Found on iTransfer!", 'match_found', [
            'name' => $name,
            'match_user_id' => $matchData['match_user_id'] ?? '',
            'match_name' => $matchData['match_name'] ?? 'A teacher',
            'match_school' => $matchData['match_school'] ?? 'Not specified',
            'match_region' => $matchData['match_region'] ?? 'Not specified',
            'match_circuit' => $matchData['match_circuit'] ?? '',
            'match_subjects' => $matchData['match_subjects'] ?? '',
            'match_grades' => $matchData['match_grades'] ?? '',
            'match_profile_picture' => $matchData['match_profile_picture'] ?? '',
            'total_score' => $matchData['total_score'] ?? 0,
            'region_score' => $matchData['region_score'] ?? 0,
            'circuit_score' => $matchData['circuit_score'] ?? 0,
            'subject_score' => $matchData['subject_score'] ?? 0,
            'grade_score' => $matchData['grade_score'] ?? 0,
            'is_perfect_match' => $matchData['is_perfect_match'] ?? false,
            'request_id' => $matchData['request_id'] ?? '',
            'match_request_id' => $matchData['match_request_id'] ?? ''
        ]);
    }

    public function sendMatchNotification($to, $name, $interestedUserName, $message) {
        return $this->send($to, "New Interest in Your Transfer Request", 'match_notification', [
            'name' => $name,
            'interested_user' => $interestedUserName,
            'message' => $message
        ]);
    }

    public function sendMutualMatch($to, $name, $matchName, $matchDetails) {
        return $this->sendCritical($to, "Mutual Match Found!", 'mutual_match', [
            'name' => $name,
            'match_name' => $matchName,
            'match_school' => $matchDetails['school'] ?? 'N/A',
            'match_region' => $matchDetails['region'] ?? 'N/A',
            'view_url' => (defined('BASE_URL') ? BASE_URL : '') . '/dashboard/matches'
        ]);
    }

    public function sendTransferSuccessful($to, $name, $transferDetails) {
        return $this->sendCritical($to, "Congratulations! Transfer Completed", 'transfer_successful', [
            'name' => $name,
            'from_school' => $transferDetails['from_school'] ?? 'N/A',
            'to_school' => $transferDetails['to_school'] ?? 'N/A',
            'completion_date' => date('F j, Y')
        ]);
    }

    // ==========================================
    // ESCROW EMAILS
    // ==========================================

    public function sendEscrowOfferReceived($to, $name, $offerDetails) {
        return $this->sendCritical($to, "New Escrow Offer Received", 'escrow_offer_received', array_merge([
            'name' => $name
        ], $offerDetails));
    }

    public function sendEscrowOfferAccepted($to, $name, $offerDetails) {
        return $this->sendCritical($to, "Your Escrow Offer Was Accepted", 'escrow_offer_accepted', array_merge([
            'name' => $name
        ], $offerDetails));
    }

    public function sendEscrowPaymentVerified($to, $name, $amount) {
        return $this->sendCritical($to, "Escrow Payment Verified", 'escrow_payment_verified', [
            'name' => $name,
            'amount' => $amount
        ]);
    }

    public function sendEscrowPayoutInitiated($to, $name, $amount) {
        return $this->sendCritical($to, "Escrow Payout Initiated", 'escrow_payout_initiated', [
            'name' => $name,
            'amount' => $amount
        ]);
    }

    public function sendEscrowTransferComplete($to, $name, $details) {
        return $this->sendCritical($to, "Escrow Transfer Complete", 'escrow_transfer_complete', array_merge([
            'name' => $name
        ], $details));
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    public function getBankDetails() {
        return $this->bankDetails;
    }

    private function getPlanAmount($plan) {
        $amounts = [
            'standard' => 100,
            'premium' => 200,
            'ultimate' => 500
        ];
        return $amounts[strtolower($plan)] ?? 100;
    }

    public function sendPaymentInstructions($to, $name, $plan, $amount) {
        return $this->send($to, "Payment Instructions - {$plan} Subscription", 'subscription_payment', [
            'name' => $name,
            'plan' => $plan,
            'amount' => $amount,
            'bank' => $this->bankDetails,
            'upload_url' => (defined('BASE_URL') ? BASE_URL : '') . '/dashboard/subscription'
        ]);
    }

    // ==========================================
    // ENGAGEMENT & MARKETING EMAILS
    // ==========================================

    public function sendWeMissYou($to, $name, $newTeachersCount) {
        return $this->send($to, "We Miss You! New Matches Await", 'we_miss_you', [
            'name' => $name,
            'new_teachers_count' => $newTeachersCount
        ], 'low');
    }

    public function sendWeeklyDigest($to, $name, $digestData) {
        return $this->send($to, "Your Weekly Transfer Update", 'weekly_digest', [
            'name' => $name,
            'new_matches_count' => $digestData['new_matches'] ?? 0,
            'views_count' => $digestData['profile_views'] ?? 0,
            'new_teachers_count' => $digestData['new_teachers'] ?? 0
        ], 'low');
    }

    public function sendProfilePictureReminder($to, $name) {
        return $this->send($to, "Complete Your Profile - Add a Photo!", 'update_profile_picture', [
            'name' => $name,
            'profile_url' => (defined('BASE_URL') ? BASE_URL : '') . '/dashboard/profile'
        ], 'low');
    }

    public function sendBirthdayWishes($to, $name) {
        return $this->send($to, "Happy Birthday, {$name}! - From iTransfer Namibia", 'birthday_wishes', [
            'name' => $name,
            'year' => date('Y')
        ], 'low');
    }

    public function sendFestiveGreeting($to, $name, $occasion) {
        $subjects = [
            'christmas' => "Merry Christmas from iTransfer Namibia!",
            'new_year' => "Happy New Year from iTransfer Namibia!",
            'easter' => "Happy Easter from iTransfer Namibia!",
            'independence' => "Happy Independence Day, Namibia!",
            'heroes' => "Heroes Day Greetings from iTransfer Namibia",
            'africa' => "Happy Africa Day from iTransfer Namibia!"
        ];

        $subject = $subjects[$occasion] ?? "Season's Greetings from iTransfer Namibia!";

        return $this->send($to, $subject, 'festive_greeting', [
            'name' => $name,
            'occasion' => $occasion,
            'year' => date('Y')
        ], 'low');
    }

    // ==========================================
    // ADVERT NOTIFICATION METHODS
    // ==========================================
    
    /**
     * Send expiry warning notification
     */
    public function sendExpiryWarning($to, $companyName, $data) {
        $subject = "Your Advertisement Expires Soon - " . $data['advert_title'];
        
        $html = <<<HTML
<div style="padding: 30px; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border-radius: 12px; border: 2px solid #f59e0b; margin-bottom: 20px;">
    <h2 style="color: #92400e; margin: 0 0 15px 0; font-size: 24px;">⚠️ Advertisement Expiring Soon</h2>
    <p style="color: #78350f; font-size: 16px; margin: 0;">Your advertisement is about to expire.</p>
</div>

<div style="padding: 25px; background: white; border-radius: 8px; margin-bottom: 20px;">
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">Dear {$companyName},</p>
    
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">
        Your advertisement <strong>"{$data['advert_title']}"</strong> will expire in <strong style="color: #dc2626;">{$data['days_remaining']} days</strong> on <strong>{$data['end_date']}</strong>.
    </p>
    
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">
        To continue reaching your audience without interruption, renew your advertisement now.
    </p>
    
    <div style="text-align: center; margin: 30px 0;">
        <a href="{$data['renewal_link']}" style="display: inline-block; padding: 14px 32px; background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 16px; box-shadow: 0 4px 6px rgba(220, 38, 38, 0.3);">
            Renew Advertisement
        </a>
    </div>
    
    <p style="color: #6b7280; font-size: 14px; line-height: 1.6;">
        Need assistance? Contact our support team at <a href="mailto:{$this->adminEmail}" style="color: #dc2626;">{$this->adminEmail}</a>
    </p>
</div>
HTML;
        
        return $this->send($to, $subject, 'inline', ['html' => $html]);
    }
    
    /**
     * Send expired notification
     */
    public function sendExpiryNotification($to, $companyName, $data) {
        $subject = "Your Advertisement Has Expired - " . $data['advert_title'];
        
        $html = <<<HTML
<div style="padding: 30px; background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); border-radius: 12px; border: 2px solid #dc2626; margin-bottom: 20px;">
    <h2 style="color: #991b1b; margin: 0 0 15px 0; font-size: 24px;">📅 Advertisement Expired</h2>
    <p style="color: #7f1d1d; font-size: 16px; margin: 0;">Your advertising campaign has ended.</p>
</div>

<div style="padding: 25px; background: white; border-radius: 8px; margin-bottom: 20px;">
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">Dear {$companyName},</p>
    
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">
        Your advertisement <strong>"{$data['advert_title']}"</strong> expired on <strong>{$data['end_date']}</strong> and is no longer being displayed.
    </p>
    
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">
        Want to continue advertising? Renew now to get your message back in front of your audience.
    </p>
    
    <div style="text-align: center; margin: 30px 0;">
        <a href="{$data['renewal_link']}" style="display: inline-block; padding: 14px 32px; background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 16px; box-shadow: 0 4px 6px rgba(220, 38, 38, 0.3);">
            Renew Now
        </a>
    </div>
    
    <p style="color: #6b7280; font-size: 14px; line-height: 1.6;">
        Questions? Contact us at <a href="mailto:{$this->adminEmail}" style="color: #dc2626;">{$this->adminEmail}</a>
    </p>
</div>
HTML;
        
        return $this->send($to, $subject, 'inline', ['html' => $html]);
    }
    
    /**
     * Send approval notification
     */
    public function sendApprovalNotification($to, $companyName, $data) {
        $subject = "Advertisement Approved - " . $data['advert_title'];
        
        $html = <<<HTML
<div style="padding: 30px; background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border-radius: 12px; border: 2px solid #10b981; margin-bottom: 20px;">
    <h2 style="color: #065f46; margin: 0 0 15px 0; font-size: 24px;">✅ Advertisement Approved!</h2>
    <p style="color: #064e3b; font-size: 16px; margin: 0;">Your advertisement is now live.</p>
</div>

<div style="padding: 25px; background: white; border-radius: 8px; margin-bottom: 20px;">
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">Dear {$companyName},</p>
    
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">
        Great news! Your advertisement <strong>"{$data['advert_title']}"</strong> has been approved and is now actively displayed to our audience.
    </p>
    
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">
        You can track performance metrics and view detailed analytics from your dashboard.
    </p>
    
    <div style="background: #f9fafb; padding: 20px; border-radius: 8px; border-left: 4px solid #10b981; margin: 20px 0;">
        <p style="color: #374151; font-size: 14px; margin: 0 0 10px 0;"><strong>What's Next?</strong></p>
        <ul style="color: #6b7280; font-size: 14px; margin: 0; padding-left: 20px;">
            <li>Monitor your impressions and clicks</li>
            <li>Track click-through rates (CTR)</li>
            <li>View performance trends</li>
        </ul>
    </div>
    
    <p style="color: #6b7280; font-size: 14px; line-height: 1.6;">
        Need help? Reach us at <a href="mailto:{$this->adminEmail}" style="color: #dc2626;">{$this->adminEmail}</a>
    </p>
</div>
HTML;
        
        return $this->send($to, $subject, 'inline', ['html' => $html]);
    }
    
    /**
     * Send rejection notification
     */
    public function sendRejectionNotification($to, $companyName, $data) {
        $subject = "Advertisement Rejected - " . $data['advert_title'];
        
        $html = <<<HTML
<div style="padding: 30px; background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); border-radius: 12px; border: 2px solid #dc2626; margin-bottom: 20px;">
    <h2 style="color: #991b1b; margin: 0 0 15px 0; font-size: 24px;">❌ Advertisement Rejected</h2>
    <p style="color: #7f1d1d; font-size: 16px; margin: 0;">Your submission did not meet our guidelines.</p>
</div>

<div style="padding: 25px; background: white; border-radius: 8px; margin-bottom: 20px;">
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">Dear {$companyName},</p>
    
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">
        Unfortunately, your advertisement <strong>"{$data['advert_title']}"</strong> has been rejected.
    </p>
    
    <div style="background: #fef2f2; padding: 20px; border-radius: 8px; border-left: 4px solid #dc2626; margin: 20px 0;">
        <p style="color: #991b1b; font-size: 14px; margin: 0 0 10px 0;"><strong>Reason for Rejection:</strong></p>
        <p style="color: #7f1d1d; font-size: 14px; margin: 0;">{$data['reason']}</p>
    </div>
    
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">
        You're welcome to resubmit your advertisement after addressing the issues mentioned above.
    </p>
    
    <p style="color: #6b7280; font-size: 14px; line-height: 1.6;">
        Questions? Contact us at <a href="mailto:{$this->adminEmail}" style="color: #dc2626;">{$this->adminEmail}</a>
    </p>
</div>
HTML;
        
        return $this->send($to, $subject, 'inline', ['html' => $html]);
    }
    
    /**
     * Send payment confirmation
     */
    public function sendPaymentConfirmation($to, $companyName, $data) {
        $subject = "Payment Received - " . $data['advert_title'];
        
        $html = <<<HTML
<div style="padding: 30px; background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border-radius: 12px; border: 2px solid #3b82f6; margin-bottom: 20px;">
    <h2 style="color: #1e40af; margin: 0 0 15px 0; font-size: 24px;">💳 Payment Confirmed</h2>
    <p style="color: #1e3a8a; font-size: 16px; margin: 0;">Your payment has been processed successfully.</p>
</div>

<div style="padding: 25px; background: white; border-radius: 8px; margin-bottom: 20px;">
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">Dear {$companyName},</p>
    
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">
        We've received your payment of <strong>{$data['amount']}</strong> for <strong>"{$data['advert_title']}"</strong>.
    </p>
    
    <div style="background: #eff6ff; padding: 20px; border-radius: 8px; border-left: 4px solid #3b82f6; margin: 20px 0;">
        <p style="color: #1e40af; font-size: 14px; margin: 0 0 10px 0;"><strong>✓ Payment Processed</strong></p>
        <p style="color: #1e3a8a; font-size: 14px; margin: 10px 0 0 0;">Your advertisement is now in the moderation queue and will be reviewed shortly.</p>
    </div>
    
    <p style="color: #374151; font-size: 15px; line-height: 1.6;">
        You'll receive a notification once your advertisement is approved and goes live.
    </p>
    
    <p style="color: #6b7280; font-size: 14px; line-height: 1.6;">
        Need assistance? Contact us at <a href="mailto:{$this->adminEmail}" style="color: #dc2626;">{$this->adminEmail}</a>
    </p>
</div>
HTML;
        
        return $this->send($to, $subject, 'inline', ['html' => $html]);
    }

    // ==========================================
    // DIAGNOSTIC METHODS
    // ==========================================

    /**
     * Test SMTP connection
     */
    public function testSmtpConnection() {
        try {
            $socket = null;

            if ($this->smtpPort == 465) {
                $context = stream_context_create([
                    'ssl' => [
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    ]
                ]);
                $socket = @stream_socket_client(
                    "ssl://{$this->smtpHost}:{$this->smtpPort}",
                    $errno,
                    $errstr,
                    10,
                    STREAM_CLIENT_CONNECT,
                    $context
                );
            } else {
                $socket = @fsockopen($this->smtpHost, $this->smtpPort, $errno, $errstr, 10);
            }

            if (!$socket) {
                return [
                    'success' => false,
                    'error' => "Could not connect: $errstr ($errno)"
                ];
            }

            stream_set_timeout($socket, 10);
            $response = $this->smtpGetResponse($socket);

            // Basic EHLO command to check server responsiveness
            $this->smtpCommand($socket, "EHLO " . gethostname());

            // If using TLS on port 587, attempt STARTTLS
            if ($this->smtpPort == 587 && $this->smtpSecure === 'tls') {
                $this->smtpCommand($socket, "STARTTLS");
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT)) {
                    throw new Exception("Failed to enable TLS encryption");
                }
                $this->smtpCommand($socket, "EHLO " . gethostname()); // Re-issue EHLO after STARTTLS
            }

            // AUTH LOGIN test
            $this->smtpCommand($socket, "AUTH LOGIN");
            $this->smtpCommand($socket, base64_encode($this->smtpUser));
            $this->smtpCommand($socket, base64_encode($this->smtpPass));

            $this->smtpCommand($socket, "QUIT", false);
            fclose($socket);

            return [
                'success' => true,
                'message' => 'SMTP connection and authentication successful!',
                'response' => $response // Return the greeting response
            ];

        } catch (Exception $e) {
            if ($socket) {
                @fclose($socket);
            }
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    public function sendTestEmail($to) {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        return $this->send($to, 'Test Email from iTransfer Namibia', 'test', [
            'name' => 'Admin'
        ]);
    }

    public function getSmtpConfig() {
        return [
            'host' => $this->smtpHost ?: '(not configured)',
            'port' => $this->smtpPort,
            'username' => $this->smtpUser ?: '(not configured)',
            'password' => $this->smtpPass ? '********' : '(not configured)',
            'encryption' => $this->smtpSecure,
            'from_email' => $this->fromEmail,
            'from_name' => $this->fromName,
            'mail_available' => $this->isMailAvailable(),
            'smtp_configured' => $this->useSmtp
        ];
    }

    public function isOperational() {
        return $this->useSmtp || $this->isMailAvailable();
    }

    /**
     * Get email statistics
     */
    public function getEmailStats() {
        if (!$this->pdo) {
            error_log("EmailService: PDO not available for getEmailStats.");
            return null;
        }

        try {
            $stats = [];

            // Delivery stats (last 24 hours)
            try {
                $stmt = $this->pdo->query("
                    SELECT
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
                    FROM email_delivery_log
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                ");
                $stats['last_24h'] = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'sent' => 0, 'failed' => 0];
            } catch (PDOException $e) {
                // Table may not exist, initialize to zeros
                $stats['last_24h'] = ['total' => 0, 'sent' => 0, 'failed' => 0];
                error_log("EmailService: email_delivery_log table not found or inaccessible for stats.");
            }

            // Queue stats
            try {
                $stmt = $this->pdo->query("
                    SELECT
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
                    FROM email_priority_queue
                ");
                $stats['queue'] = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'pending' => 0, 'sent' => 0, 'failed' => 0];
            } catch (PDOException $e) {
                // Table may not exist, initialize to zeros
                $stats['queue'] = ['total' => 0, 'pending' => 0, 'sent' => 0, 'failed' => 0];
                error_log("EmailService: email_priority_queue table not found or inaccessible for stats.");
            }

            return $stats;
        } catch (Exception $e) {
            error_log("EmailService: Error retrieving email stats: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get email delivery statistics over a period
     */
    public function getDeliveryStats($days = 7) {
        if (!$this->pdo) return [];

        try {
            $stats = [];

            // From delivery log
            try {
                $stmt = $this->pdo->prepare("
                    SELECT
                        status,
                        COUNT(*) as count,
                        DATE(created_at) as date
                    FROM email_delivery_log
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                    GROUP BY status, DATE(created_at)
                    ORDER BY date DESC
                ");
                $stmt->execute([$days]);
                $stats['delivery_log'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                // Table may not exist
                $stats['delivery_log'] = [];
                error_log("EmailService: email_delivery_log table not found for getDeliveryStats.");
            }

            // Queue stats
            try {
                $stmt = $this->pdo->query("
                    SELECT status, COUNT(*) as count
                    FROM email_priority_queue
                    GROUP BY status
                ");
                $stats['priority_queue'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                // Table may not exist
                $stats['priority_queue'] = [];
                error_log("EmailService: email_priority_queue table not found for getDeliveryStats.");
            }

            return $stats;
        } catch (Exception $e) {
            error_log("EmailService: Error in getDeliveryStats: " . $e->getMessage());
            return [];
        }
    }

    // ==========================================
    // BROADCAST METHODS
    // ==========================================

    public function sendBroadcast($title, $message, $targetRole = 'all', $dryRun = false) {
        $results = [
            'total' => 0,
            'sent' => 0,
            'failed' => 0,
            'skipped' => 0,
            'recipients' => []
        ];

        if (!$this->pdo) {
            return ['error' => 'Database connection not available'];
        }

        try {
            $sql = "SELECT id, first_name, last_name, email FROM users WHERE approval_status = 'approved'";
            $params = [];

            if ($targetRole !== 'all') {
                $sql .= " AND role = ?";
                $params[] = $targetRole;
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $results['total'] = count($users);

            foreach ($users as $user) {
                if ($dryRun) {
                    $results['recipients'][] = [
                        'email' => $user['email'],
                        'name' => $user['first_name'] . ' ' . $user['last_name'],
                        'status' => 'dry_run'
                    ];
                    $results['skipped']++;
                    continue;
                }

                $sent = $this->send($user['email'], $title, 'broadcast', [
                    'name' => $user['first_name'],
                    'title' => $title,
                    'message' => $message,
                    'timestamp' => date('F j, Y g:i A')
                ], 'low');

                if ($sent['success']) {
                    $results['sent']++;
                    $results['recipients'][] = [
                        'email' => $user['email'],
                        'name' => $user['first_name'] . ' ' . $user['last_name'],
                        'status' => 'sent'
                    ];
                } else {
                    $results['failed']++;
                    $results['recipients'][] = [
                        'email' => $user['email'],
                        'name' => $user['first_name'] . ' ' . $user['last_name'],
                        'status' => 'failed',
                        'details' => $sent['message']
                    ];
                }

                usleep(100000); // 0.1 second delay
            }

            return $results;

        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
}
