<?php
/**
 * RegistrationSecurity - Comprehensive registration protection for iTransfer Namibia
 * 
 * Features:
 * - Mathematical CAPTCHA challenge (server-side validated)
 * - Namibian phone number validation (+264 format, valid area codes)
 * - Disposable email blocking
 * - IP-based geo-blocking for high-risk countries
 * - Honeypot field detection
 * - Form timing analysis (bot speed detection)
 * - Registration fingerprinting and duplicate detection
 * - Strict name validation (no URLs, no gibberish)
 * - Password strength enforcement
 */

class RegistrationSecurity {
    private $pdo;
    
    // Namibian mobile area codes (valid prefixes after +264)
    private static $validNamibianPrefixes = [
        '81',  // MTC
        '85',  // MTC
        '82',  // Telecom Namibia Mobile (TN Mobile)
        '83',  // Leo (Paratus Telecom)
        '84',  // Telecom Namibia Mobile
        '61',  // Windhoek landline
        '62',  // Okahandja
        '63',  // Rehoboth/Mariental
        '64',  // Walvis Bay/Swakopmund
        '65',  // Otjiwarongo/Outjo
        '66',  // Tsumeb/Grootfontein
        '67',  // Gobabis/Otjinene
    ];
    
    // Blocked prefix patterns (common fake number patterns)
    private static $blockedPrefixes = [
        '085',  // Not a valid Namibian format
        '044',  // Not a valid Namibian format
        '000',  // Obviously fake
        '111',  // Likely fake
        '123',  // Likely fake
    ];
    
    // Disposable/temporary email providers to block
    private static $disposableEmailDomains = [
        'mailinator.com', 'guerrillamail.com', 'sharklasers.com', 'grr.la',
        'guerrillamailblock.com', 'pokemail.net', 'spam4.me', 'dispostable.com',
        'yopmail.com', 'tempmail.com', 'throwaway.email', 'temp-mail.org',
        'fakeinbox.com', 'mailnesia.com', 'maildrop.cc', 'discard.email',
        'trashmail.com', 'trashmail.me', 'trashmail.net', 'trashemail.de',
        'getairmail.com', 'mailsac.com', 'nada.email', 'anonbox.net',
        '10minutemail.com', 'tempail.com', 'burnermail.io', 'emailondeck.com',
        'mintemail.com', 'mohmal.com', 'tempmailo.com', 'tempr.email',
        'tmail.ws', 'tmpmail.net', 'tmpmail.org', 'tempmailaddress.com',
        'getnada.com', 'emailfake.com', 'crazymailing.com', 'mailcatch.com',
        'inboxbear.com', 'mailexpire.com', 'spambox.us', 'harakirimail.com',
    ];
    
    // High-risk country IP ranges (simplified country-level blocking)
    // These are countries known for high volumes of bot/spam registrations
    private static $highRiskCountries = [
        'RU', // Russia
        'CN', // China
        'NG', // Nigeria (not Namibian platform target)
        'IN', // India (not Namibian platform target)
        'PK', // Pakistan
        'BD', // Bangladesh
        'VN', // Vietnam
        'UA', // Ukraine
        'RO', // Romania
        'BG', // Bulgaria
    ];
    
    // Allowed countries (Namibia and close regional)
    private static $allowedCountries = [
        'NA', // Namibia
        'ZA', // South Africa
        'BW', // Botswana
        'ZM', // Zambia
        'AO', // Angola
        'ZW', // Zimbabwe
        'MZ', // Mozambique
        'LS', // Lesotho
        'SZ', // Eswatini
    ];
    
    public function __construct($pdo = null) {
        $this->pdo = $pdo;
    }
    
    // =========================================================================
    // MATHEMATICAL CAPTCHA SYSTEM
    // =========================================================================
    
    /**
     * Generate a mathematical CAPTCHA challenge
     * Returns array with 'question' (display string) and stores answer in session
     */
    public static function generateMathCaptcha() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Generate different types of math problems
        $type = rand(1, 4);
        
        switch ($type) {
            case 1: // Addition
                $a = rand(3, 25);
                $b = rand(2, 20);
                $question = "What is {$a} + {$b}?";
                $answer = $a + $b;
                break;
                
            case 2: // Subtraction (ensure positive result)
                $a = rand(15, 40);
                $b = rand(2, 14);
                $question = "What is {$a} - {$b}?";
                $answer = $a - $b;
                break;
                
            case 3: // Multiplication (small numbers)
                $a = rand(2, 9);
                $b = rand(2, 9);
                $question = "What is {$a} x {$b}?";
                $answer = $a * $b;
                break;
                
            case 4: // Word problem
                $items = ['books', 'pens', 'apples', 'chairs', 'students'];
                $item = $items[array_rand($items)];
                $a = rand(5, 20);
                $b = rand(2, 10);
                $question = "If you have {$a} {$item} and get {$b} more, how many do you have?";
                $answer = $a + $b;
                break;
        }
        
        // Store answer in session with timestamp
        $_SESSION['captcha_answer'] = $answer;
        $_SESSION['captcha_timestamp'] = time();
        $_SESSION['captcha_attempts'] = $_SESSION['captcha_attempts'] ?? 0;
        
        return [
            'question' => $question,
            'answer_hash' => hash('sha256', $answer . session_id()) // For client-side reference only
        ];
    }
    
    /**
     * Validate the CAPTCHA answer
     */
    public static function validateCaptcha($userAnswer) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check if CAPTCHA was generated
        if (!isset($_SESSION['captcha_answer']) || !isset($_SESSION['captcha_timestamp'])) {
            return ['valid' => false, 'message' => 'Security challenge expired. Please refresh the page.'];
        }
        
        // Check CAPTCHA expiry (5 minutes max)
        if (time() - $_SESSION['captcha_timestamp'] > 300) {
            unset($_SESSION['captcha_answer'], $_SESSION['captcha_timestamp']);
            return ['valid' => false, 'message' => 'Security challenge expired. Please try again.'];
        }
        
        // Track attempts
        $_SESSION['captcha_attempts'] = ($_SESSION['captcha_attempts'] ?? 0) + 1;
        
        // Block after too many failed attempts
        if ($_SESSION['captcha_attempts'] > 5) {
            unset($_SESSION['captcha_answer'], $_SESSION['captcha_timestamp']);
            return ['valid' => false, 'message' => 'Too many incorrect attempts. Please wait and try again.'];
        }
        
        // Validate answer
        $correctAnswer = $_SESSION['captcha_answer'];
        $userAnswer = intval(trim($userAnswer));
        
        if ($userAnswer === $correctAnswer) {
            // Clear CAPTCHA data on success
            unset($_SESSION['captcha_answer'], $_SESSION['captcha_timestamp'], $_SESSION['captcha_attempts']);
            return ['valid' => true, 'message' => 'Verified'];
        }
        
        return ['valid' => false, 'message' => 'Incorrect answer. Please try again.'];
    }
    
    // =========================================================================
    // NAMIBIAN PHONE NUMBER VALIDATION
    // =========================================================================
    
    /**
     * Validate and normalize a Namibian phone number
     * Rules:
     * - Must start with +264 (Namibian country code)
     * - Must be followed by a valid area/mobile code (81, 85, 82, 83, 84, 61-67)
     * - Reject numbers starting with 085, 044
     * - Total length: +264 XX XXXXXXX (12-13 digits total including country code)
     */
    public static function validateNamibianPhone($phone) {
        // Strip all whitespace, dashes, parentheses
        $cleaned = preg_replace('/[\s\-\(\)\.]+/', '', $phone);
        
        // Check for blocked prefixes FIRST (before any normalization)
        foreach (self::$blockedPrefixes as $blocked) {
            if (strpos($cleaned, $blocked) === 0) {
                return [
                    'valid' => false,
                    'message' => "Phone numbers starting with {$blocked} are not valid Namibian numbers. Please use the format +264 81 XXX XXXX.",
                    'cleaned' => $cleaned
                ];
            }
        }
        
        // Handle various input formats and normalize to +264...
        if (strpos($cleaned, '+264') === 0) {
            // Already has country code: +264XXXXXXXXX
            $numberPart = substr($cleaned, 4);
        } elseif (strpos($cleaned, '264') === 0 && strlen($cleaned) >= 11) {
            // Has 264 without +: 264XXXXXXXXX
            $numberPart = substr($cleaned, 3);
            $cleaned = '+264' . $numberPart;
        } elseif (strpos($cleaned, '0') === 0 && strlen($cleaned) >= 10) {
            // Local format: 081XXXXXXX -> strip leading 0
            $numberPart = substr($cleaned, 1);
            $cleaned = '+264' . $numberPart;
        } else {
            return [
                'valid' => false,
                'message' => 'Phone number must start with +264 (Namibian country code). Example: +264 81 123 4567',
                'cleaned' => $cleaned
            ];
        }
        
        // Ensure number part is digits only
        if (!ctype_digit($numberPart)) {
            return [
                'valid' => false,
                'message' => 'Phone number contains invalid characters. Only digits are allowed after +264.',
                'cleaned' => $cleaned
            ];
        }
        
        // Check length: number part should be 8-9 digits (area code + subscriber)
        if (strlen($numberPart) < 8 || strlen($numberPart) > 10) {
            return [
                'valid' => false,
                'message' => 'Phone number length is invalid. Expected format: +264 81 XXX XXXX (8-10 digits after +264).',
                'cleaned' => $cleaned
            ];
        }
        
        // Extract area/mobile code (first 2 digits of number part)
        $areaCode = substr($numberPart, 0, 2);
        
        // Validate against known Namibian prefixes
        if (!in_array($areaCode, self::$validNamibianPrefixes)) {
            return [
                'valid' => false,
                'message' => "The area code '{$areaCode}' is not a recognized Namibian mobile/landline code. Valid codes include: 81, 82, 83, 84, 85 (mobile) and 61-67 (landline).",
                'cleaned' => $cleaned
            ];
        }
        
        // Check for repeated digit patterns (obvious fakes like +264 81 111 1111)
        $subscriberDigits = substr($numberPart, 2);
        if (strlen($subscriberDigits) >= 6 && preg_match('/^(\d)\1{5,}$/', $subscriberDigits)) {
            return [
                'valid' => false,
                'message' => 'This phone number appears to be invalid (repeated digits). Please enter your real phone number.',
                'cleaned' => $cleaned
            ];
        }
        
        // Check for sequential patterns (1234567, 7654321)
        if (self::isSequentialNumber($subscriberDigits)) {
            return [
                'valid' => false,
                'message' => 'This phone number appears to be invalid (sequential pattern). Please enter your real phone number.',
                'cleaned' => $cleaned
            ];
        }
        
        // Format nicely: +264 XX XXX XXXX
        $formatted = '+264 ' . $areaCode . ' ' . substr($subscriberDigits, 0, 3) . ' ' . substr($subscriberDigits, 3);
        
        return [
            'valid' => true,
            'message' => 'Valid Namibian phone number',
            'cleaned' => $cleaned,
            'formatted' => trim($formatted),
            'area_code' => $areaCode
        ];
    }
    
    /**
     * Check if a string of digits is sequential (ascending or descending)
     */
    private static function isSequentialNumber($digits) {
        if (strlen($digits) < 6) return false;
        
        $ascending = true;
        $descending = true;
        
        for ($i = 1; $i < strlen($digits); $i++) {
            if ($digits[$i] != ($digits[$i-1] + 1) % 10) $ascending = false;
            if ($digits[$i] != ($digits[$i-1] - 1 + 10) % 10) $descending = false;
        }
        
        return $ascending || $descending;
    }
    
    // =========================================================================
    // EMAIL VALIDATION & DISPOSABLE EMAIL BLOCKING
    // =========================================================================
    
    /**
     * Validate email with extended checks
     */
    public static function validateEmail($email) {
        $email = strtolower(trim($email));
        
        // Basic format validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'message' => 'Invalid email format.'];
        }
        
        // Extract domain
        $domain = substr(strrchr($email, '@'), 1);
        
        // Block disposable email providers
        if (in_array($domain, self::$disposableEmailDomains)) {
            return [
                'valid' => false, 
                'message' => 'Temporary or disposable email addresses are not allowed. Please use a permanent email address.'
            ];
        }
        
        // Block emails with excessive numbers (often bot-generated)
        $localPart = substr($email, 0, strpos($email, '@'));
        if (preg_match('/\d{6,}/', $localPart)) {
            return [
                'valid' => false,
                'message' => 'This email address appears to be auto-generated. Please use your real email.'
            ];
        }
        
        // Check for common spam patterns
        if (preg_match('/(test|fake|spam|noreply|no-reply|asdf|qwerty|temp|tmp)\d*@/i', $email)) {
            return [
                'valid' => false,
                'message' => 'This email address is not accepted. Please use a valid personal or work email.'
            ];
        }
        
        // Verify domain has MX records (real mail server)
        if (function_exists('checkdnsrr') && !checkdnsrr($domain, 'MX')) {
            // Fallback: check for A record
            if (!checkdnsrr($domain, 'A')) {
                return [
                    'valid' => false,
                    'message' => 'The email domain does not appear to exist. Please check your email address.'
                ];
            }
        }
        
        return ['valid' => true, 'message' => 'Valid email', 'email' => $email, 'domain' => $domain];
    }
    
    // =========================================================================
    // NAME VALIDATION
    // =========================================================================
    
    /**
     * Validate name fields for suspicious patterns
     */
    public static function validateName($name, $fieldLabel = 'Name') {
        $name = trim($name);
        
        if (strlen($name) < 2) {
            return ['valid' => false, 'message' => "{$fieldLabel} must be at least 2 characters."];
        }
        
        if (strlen($name) > 50) {
            return ['valid' => false, 'message' => "{$fieldLabel} must not exceed 50 characters."];
        }
        
        // Must contain at least one letter
        if (!preg_match('/[a-zA-Z]/', $name)) {
            return ['valid' => false, 'message' => "{$fieldLabel} must contain letters."];
        }
        
        // Block URLs in name
        if (preg_match('/(https?:\/\/|www\.|\.com|\.net|\.org|\.co)/i', $name)) {
            return ['valid' => false, 'message' => "{$fieldLabel} cannot contain URLs or website addresses."];
        }
        
        // Block excessive numbers
        if (preg_match('/\d{4,}/', $name)) {
            return ['valid' => false, 'message' => "{$fieldLabel} contains too many numbers."];
        }
        
        // Block special characters (allow hyphens, apostrophes, spaces for real names)
        if (preg_match('/[^a-zA-Z\s\'\-\.]/', $name)) {
            return ['valid' => false, 'message' => "{$fieldLabel} contains invalid characters. Only letters, spaces, hyphens, and apostrophes are allowed."];
        }
        
        // Block repeated characters (aaaaaaa)
        if (preg_match('/(.)\1{4,}/', $name)) {
            return ['valid' => false, 'message' => "{$fieldLabel} appears invalid (repeated characters)."];
        }
        
        // Block keyboard mashing patterns
        $lowerName = strtolower($name);
        $gibberishPatterns = ['asdf', 'qwer', 'zxcv', 'test', 'fake', 'spam', 'null', 'none', 'xxxx', 'yyyy'];
        foreach ($gibberishPatterns as $pattern) {
            if (strpos($lowerName, $pattern) !== false) {
                return ['valid' => false, 'message' => "{$fieldLabel} appears invalid. Please enter your real name."];
            }
        }
        
        return ['valid' => true, 'message' => 'Valid name', 'name' => $name];
    }
    
    // =========================================================================
    // PASSWORD STRENGTH ENFORCEMENT
    // =========================================================================
    
    /**
     * Enforce strong password requirements
     */
    public static function validatePassword($password) {
        if (strlen($password) < 8) {
            return ['valid' => false, 'message' => 'Password must be at least 8 characters long.'];
        }
        
        if (strlen($password) > 128) {
            return ['valid' => false, 'message' => 'Password is too long (maximum 128 characters).'];
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            return ['valid' => false, 'message' => 'Password must contain at least one uppercase letter.'];
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            return ['valid' => false, 'message' => 'Password must contain at least one lowercase letter.'];
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            return ['valid' => false, 'message' => 'Password must contain at least one number.'];
        }
        
        // Check for common weak passwords
        $weakPasswords = [
            'password', 'password1', '12345678', 'qwerty123', 'letmein',
            'abc12345', 'admin123', 'welcome1', 'iloveyou', 'sunshine',
            'princess', 'football', 'charlie1', 'master12', 'dragon12',
            'namibia1', 'namibia123', 'teacher1', 'teacher123', 'itransfer',
            'Password1', 'Qwerty123', 'Welcome1'
        ];
        
        if (in_array(strtolower($password), array_map('strtolower', $weakPasswords))) {
            return ['valid' => false, 'message' => 'This password is too common. Please choose a stronger password.'];
        }
        
        return ['valid' => true, 'message' => 'Strong password'];
    }
    
    // =========================================================================
    // IP GEO-BLOCKING
    // =========================================================================
    
    /**
     * Check if the client IP is from a high-risk country
     * Uses a lightweight IP geolocation approach
     */
    public function checkIPReputation($ip = null) {
        $ip = $ip ?? self::getClientIP();
        
        // Skip for local/development IPs
        if (in_array($ip, ['127.0.0.1', '::1', '0.0.0.0']) || strpos($ip, '192.168.') === 0 || strpos($ip, '10.') === 0) {
            return ['allowed' => true, 'message' => 'Local IP', 'country' => 'LOCAL'];
        }
        
        // Check if IP is already blocked in database
        if ($this->pdo) {
            try {
                $stmt = $this->pdo->prepare("
                    SELECT reason FROM blocked_ips 
                    WHERE ip_address = ? AND (expires_at IS NULL OR expires_at > NOW())
                ");
                $stmt->execute([$ip]);
                $blocked = $stmt->fetch();
                
                if ($blocked) {
                    return [
                        'allowed' => false, 
                        'message' => 'Your IP address has been blocked. Contact support if you believe this is an error.',
                        'country' => 'BLOCKED',
                        'reason' => $blocked['reason']
                    ];
                }
            } catch (\Exception $e) {
                error_log("IP block check error: " . $e->getMessage());
            }
        }
        
        // Try to determine country using free API (with caching)
        $country = $this->getIPCountry($ip);
        
        if ($country && in_array($country, self::$highRiskCountries)) {
            // Log the attempt
            $this->logSuspiciousRegistration($ip, "High-risk country: {$country}");
            
            return [
                'allowed' => false,
                'message' => 'Registration is currently restricted from your region. If you are a Namibian educator, please contact support at support@itransfernamibia.com for manual verification.',
                'country' => $country
            ];
        }
        
        return ['allowed' => true, 'message' => 'IP allowed', 'country' => $country ?? 'UNKNOWN'];
    }
    
    /**
     * Get country code from IP address using free geolocation
     */
    private function getIPCountry($ip) {
        // Check cache first (in session to avoid repeated API calls)
        $cacheKey = 'ip_country_' . md5($ip);
        if (isset($_SESSION[$cacheKey]) && (time() - ($_SESSION[$cacheKey . '_time'] ?? 0)) < 3600) {
            return $_SESSION[$cacheKey];
        }
        
        // Try ip-api.com (free, no key required, 45 req/min)
        try {
            $ctx = stream_context_create([
                'http' => ['timeout' => 3, 'ignore_errors' => true]
            ]);
            $response = @file_get_contents("http://ip-api.com/json/{$ip}?fields=countryCode,status", false, $ctx);
            
            if ($response) {
                $data = json_decode($response, true);
                if (isset($data['countryCode']) && $data['status'] === 'success') {
                    $country = $data['countryCode'];
                    $_SESSION[$cacheKey] = $country;
                    $_SESSION[$cacheKey . '_time'] = time();
                    return $country;
                }
            }
        } catch (\Exception $e) {
            error_log("IP geolocation error: " . $e->getMessage());
        }
        
        return null; // Unknown - allow through
    }
    
    // =========================================================================
    // ANTI-BOT / FINGERPRINTING
    // =========================================================================
    
    /**
     * Generate honeypot fields for the registration form
     */
    public static function getHoneypotFields() {
        return '
            <div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true">
                <input type="text" name="website_url" value="" tabindex="-1" autocomplete="off">
                <input type="text" name="company_name" value="" tabindex="-1" autocomplete="off">
                <input type="email" name="contact_email" value="" tabindex="-1" autocomplete="off">
            </div>
        ';
    }
    
    /**
     * Check if honeypot fields were filled (indicates bot)
     */
    public static function checkHoneypots($postData) {
        $honeypotFields = ['website_url', 'company_name', 'contact_email'];
        
        foreach ($honeypotFields as $field) {
            if (!empty($postData[$field] ?? '')) {
                return ['clean' => false, 'message' => 'Bot detected via honeypot field: ' . $field];
            }
        }
        
        return ['clean' => true, 'message' => 'No bot indicators'];
    }
    
    /**
     * Generate form timing token
     */
    public static function getFormTimingField() {
        $timestamp = time();
        $token = hash_hmac('sha256', (string)$timestamp, session_id());
        $_SESSION['reg_form_time'] = $timestamp;
        
        return '<input type="hidden" name="form_timing_token" value="' . htmlspecialchars($token) . '">';
    }
    
    /**
     * Validate form was not submitted too quickly (bot) or too slowly (expired)
     */
    public static function validateFormTiming($minSeconds = 5, $maxSeconds = 1800) {
        if (!isset($_SESSION['reg_form_time'])) {
            return ['valid' => true, 'message' => 'No timing data']; // Skip if not set
        }
        
        $elapsed = time() - $_SESSION['reg_form_time'];
        
        if ($elapsed < $minSeconds) {
            return [
                'valid' => false, 
                'message' => 'Form submitted too quickly. Please take your time filling out the form.',
                'elapsed' => $elapsed
            ];
        }
        
        if ($elapsed > $maxSeconds) {
            return [
                'valid' => false,
                'message' => 'Form session has expired. Please refresh the page and try again.',
                'elapsed' => $elapsed
            ];
        }
        
        unset($_SESSION['reg_form_time']);
        return ['valid' => true, 'message' => 'Timing valid', 'elapsed' => $elapsed];
    }
    
    // =========================================================================
    // REGISTRATION RATE LIMITING & DUPLICATE DETECTION
    // =========================================================================
    
    /**
     * Check for duplicate registration attempts (same IP, short timeframe)
     */
    public function checkRegistrationFrequency($ip = null) {
        if (!$this->pdo) return ['allowed' => true, 'message' => 'No DB connection'];
        
        $ip = $ip ?? self::getClientIP();
        
        try {
            // Check how many registrations from this IP in the last hour
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count FROM activity_logs 
                WHERE ip_address = ? AND action = 'registration' 
                AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ");
            $stmt->execute([$ip]);
            $result = $stmt->fetch();
            
            if ($result && $result['count'] >= 3) {
                // Block and log
                $this->logSuspiciousRegistration($ip, "High registration frequency: {$result['count']} in 1 hour");
                
                return [
                    'allowed' => false,
                    'message' => 'Too many registration attempts from your network. Please try again later or contact support.',
                    'count' => $result['count']
                ];
            }
            
            // Check for 24-hour period
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count FROM activity_logs 
                WHERE ip_address = ? AND action = 'registration' 
                AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            $stmt->execute([$ip]);
            $result = $stmt->fetch();
            
            if ($result && $result['count'] >= 5) {
                // Auto-block IP for repeated attempts
                $this->blockIPAddress($ip, 'Excessive registration attempts: ' . $result['count'] . ' in 24 hours', 12);
                
                return [
                    'allowed' => false,
                    'message' => 'Your IP has been temporarily restricted due to excessive registration attempts. Please try again later.',
                    'count' => $result['count']
                ];
            }
            
        } catch (\Exception $e) {
            error_log("Registration frequency check error: " . $e->getMessage());
        }
        
        return ['allowed' => true, 'message' => 'OK'];
    }
    
    /**
     * Check if the same phone number was recently used in a registration attempt
     */
    public function checkPhoneDuplicate($phone) {
        if (!$this->pdo) return ['allowed' => true, 'message' => 'No DB connection'];
        
        // Normalize phone for comparison
        $cleanedPhone = preg_replace('/[\s\-\(\)\.]+/', '', $phone);
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, name, email, status FROM users 
                WHERE REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') = REPLACE(?, '+', '')
            ");
            $stmt->execute([$cleanedPhone]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                return [
                    'allowed' => false,
                    'message' => 'This phone number is already registered. If you have an existing account, please log in instead.'
                ];
            }
        } catch (\Exception $e) {
            error_log("Phone duplicate check error: " . $e->getMessage());
        }
        
        return ['allowed' => true, 'message' => 'Phone available'];
    }
    
    // =========================================================================
    // COMPREHENSIVE REGISTRATION VALIDATION
    // =========================================================================
    
    /**
     * Run all security checks on registration data
     * Returns array of errors (empty if all checks pass)
     */
    public function validateRegistration($data) {
        $errors = [];
        $ip = self::getClientIP();
        
        // 1. CAPTCHA Validation
        if (isset($data['captcha_answer'])) {
            $captchaResult = self::validateCaptcha($data['captcha_answer']);
            if (!$captchaResult['valid']) {
                $errors['captcha'] = $captchaResult['message'];
            }
        } else {
            $errors['captcha'] = 'Please complete the security challenge.';
        }
        
        // 2. Honeypot Check
        $honeypotResult = self::checkHoneypots($data);
        if (!$honeypotResult['clean']) {
            // Don't reveal this is a bot check - just silently reject
            $this->logSuspiciousRegistration($ip, $honeypotResult['message']);
            $errors['general'] = 'Registration could not be completed. Please try again.';
            return $errors; // Immediately reject bots
        }
        
        // 3. Form Timing Check
        $timingResult = self::validateFormTiming();
        if (!$timingResult['valid']) {
            $errors['general'] = $timingResult['message'];
        }
        
        // 4. IP Reputation Check
        $ipResult = $this->checkIPReputation($ip);
        if (!$ipResult['allowed']) {
            $errors['general'] = $ipResult['message'];
            return $errors; // Block immediately
        }
        
        // 5. Registration Frequency Check
        $freqResult = $this->checkRegistrationFrequency($ip);
        if (!$freqResult['allowed']) {
            $errors['general'] = $freqResult['message'];
            return $errors;
        }
        
        // 6. Name Validation
        if (isset($data['first_name'])) {
            $firstNameResult = self::validateName($data['first_name'], 'First name');
            if (!$firstNameResult['valid']) {
                $errors['first_name'] = $firstNameResult['message'];
            }
        }
        
        if (isset($data['last_name'])) {
            $lastNameResult = self::validateName($data['last_name'], 'Last name');
            if (!$lastNameResult['valid']) {
                $errors['last_name'] = $lastNameResult['message'];
            }
        }
        
        // 7. Email Validation
        if (isset($data['email'])) {
            $emailResult = self::validateEmail($data['email']);
            if (!$emailResult['valid']) {
                $errors['email'] = $emailResult['message'];
            }
        }
        
        // 8. Phone Validation (Namibian)
        if (isset($data['phone'])) {
            $phoneResult = self::validateNamibianPhone($data['phone']);
            if (!$phoneResult['valid']) {
                $errors['phone'] = $phoneResult['message'];
            } else {
                // Also check for duplicate phone
                $dupResult = $this->checkPhoneDuplicate($data['phone']);
                if (!$dupResult['allowed']) {
                    $errors['phone'] = $dupResult['message'];
                }
            }
        }
        
        // 9. Password Strength
        if (isset($data['password'])) {
            $passResult = self::validatePassword($data['password']);
            if (!$passResult['valid']) {
                $errors['password'] = $passResult['message'];
            }
        }
        
        // 10. Gender Validation
        if (isset($data['gender']) && !in_array($data['gender'], ['Male', 'Female'])) {
            $errors['gender'] = 'Please select a valid gender.';
        }
        
        // 11. Role Validation - MUST match all roles in registration form
        $allowedRoles = [
            // Teaching Staff
            'teacher', 'hod', 'deputy_principal', 'principal',
            // Support Staff
            'secretary', 'catering_matron', 'chief_matron', 'household_matron', 
            'childcare_matron', 'cleaner', 'clerk'
        ];
        if (isset($data['role']) && !in_array($data['role'], $allowedRoles)) {
            $errors['role'] = 'Please select a valid role.';
        }
        
        return $errors;
    }
    
    // =========================================================================
    // HELPER METHODS
    // =========================================================================
    
    /**
     * Get client IP address
     */
    public static function getClientIP() {
        $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = $_SERVER[$header];
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    /**
     * Log suspicious registration attempt
     */
    private function logSuspiciousRegistration($ip, $reason) {
        error_log("[SECURITY] Suspicious registration from IP: {$ip} - Reason: {$reason}");
        
        if ($this->pdo) {
            try {
                $stmt = $this->pdo->prepare("
                    INSERT INTO security_events 
                    (event_type, details, ip_address, user_agent, request_uri, created_at) 
                    VALUES ('suspicious_registration', ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $reason,
                    $ip,
                    $_SERVER['HTTP_USER_AGENT'] ?? '',
                    $_SERVER['REQUEST_URI'] ?? ''
                ]);
            } catch (\Exception $e) {
                error_log("Failed to log suspicious registration: " . $e->getMessage());
            }
        }
    }
    
    /**
     * Block an IP address
     */
    private function blockIPAddress($ip, $reason, $hours = 6) {
        if (!$this->pdo) return;
        
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO blocked_ips (ip_address, reason, expires_at, created_at) 
                VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR), NOW())
                ON DUPLICATE KEY UPDATE 
                    reason = VALUES(reason),
                    expires_at = VALUES(expires_at)
            ");
            $stmt->execute([$ip, $reason, $hours]);
        } catch (\Exception $e) {
            error_log("Failed to block IP {$ip}: " . $e->getMessage());
        }
    }
    
    /**
     * Get CSRF + CAPTCHA + honeypot + timing fields for registration form
     */
    public static function getFormSecurityFields() {
        $captcha = self::generateMathCaptcha();
        
        $html = '';
        $html .= self::getHoneypotFields();
        $html .= self::getFormTimingField();
        
        return [
            'html' => $html,
            'captcha_question' => $captcha['question']
        ];
    }
}
