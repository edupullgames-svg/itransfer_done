<?php
/**
 * API: User Registration
 * HARDENED with comprehensive security validation:
 * - IP geo-blocking for high-risk countries
 * - Namibian phone number validation (+264 format)
 * - Disposable email blocking
 * - Password strength enforcement
 * - Registration frequency limiting
 * - Name validation (anti-gibberish, anti-URL)
 * - Rate limiting
 */
header('Content-Type: application/json');
ini_set('display_errors', 0); 
error_reporting(E_ALL);

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/RegistrationSecurity.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Initialize security
$regSecurity = new RegistrationSecurity($pdo);

// 1. IP Reputation Check (block high-risk countries early)
$ipCheck = $regSecurity->checkIPReputation();
if (!$ipCheck['allowed']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => $ipCheck['message'], 'error_code' => 'GEO_BLOCKED']);
    exit;
}

// 2. Registration Frequency Check (prevent mass registration from same IP)
$freqCheck = $regSecurity->checkRegistrationFrequency();
if (!$freqCheck['allowed']) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => $freqCheck['message'], 'error_code' => 'RATE_LIMITED']);
    exit;
}

// Parse input
$rawInput = file_get_contents('php://input');
error_log("Register API Input: " . substr($rawInput, 0, 500)); // Limit log size

$data = json_decode($rawInput, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit;
}

// Required fields check
$requiredFields = ['name', 'email', 'phone', 'password', 'role', 'gender'];
$missingFields = [];

foreach ($requiredFields as $field) {
    if (!isset($data[$field]) || trim($data[$field]) === '') {
        $missingFields[] = $field;
    }
}

if (!empty($missingFields)) {
    http_response_code(422);
    echo json_encode([
        'success' => false, 
        'message' => 'Missing required fields: ' . implode(', ', $missingFields)
    ]);
    exit;
}

// Trim all string inputs
$data['name'] = trim($data['name']);
$data['email'] = trim(strtolower($data['email']));
$data['phone'] = trim($data['phone']);
$data['role'] = trim($data['role']);
$data['gender'] = trim($data['gender']);

// 3. Validate password confirmation if provided
if (isset($data['password_confirm']) && $data['password'] !== $data['password_confirm']) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
    exit;
}

// 4. Password strength validation
$passResult = RegistrationSecurity::validatePassword($data['password']);
if (!$passResult['valid']) {
    echo json_encode(['success' => false, 'message' => $passResult['message'], 'field' => 'password']);
    exit;
}

// 5. Email validation (format, disposable check, MX check)
$emailResult = RegistrationSecurity::validateEmail($data['email']);
if (!$emailResult['valid']) {
    echo json_encode(['success' => false, 'message' => $emailResult['message'], 'field' => 'email']);
    exit;
}

// 6. Name validation (anti-gibberish, anti-URL, length)
// Split name into first/last for validation
$nameParts = explode(' ', $data['name'], 2);
$firstName = $nameParts[0] ?? '';
$lastName = $nameParts[1] ?? '';

if (strlen($firstName) < 2) {
    echo json_encode(['success' => false, 'message' => 'First name must be at least 2 characters', 'field' => 'name']);
    exit;
}

$firstNameResult = RegistrationSecurity::validateName($firstName, 'First name');
if (!$firstNameResult['valid']) {
    echo json_encode(['success' => false, 'message' => $firstNameResult['message'], 'field' => 'name']);
    exit;
}

if (strlen($lastName) >= 2) {
    $lastNameResult = RegistrationSecurity::validateName($lastName, 'Last name');
    if (!$lastNameResult['valid']) {
        echo json_encode(['success' => false, 'message' => $lastNameResult['message'], 'field' => 'name']);
        exit;
    }
}

// 7. Namibian phone number validation
$phoneResult = RegistrationSecurity::validateNamibianPhone($data['phone']);
if (!$phoneResult['valid']) {
    echo json_encode(['success' => false, 'message' => $phoneResult['message'], 'field' => 'phone']);
    exit;
}
// Use the cleaned/normalized phone number
$data['phone'] = $phoneResult['cleaned'];

// 8. Phone duplicate check
$phoneDupResult = $regSecurity->checkPhoneDuplicate($data['phone']);
if (!$phoneDupResult['allowed']) {
    echo json_encode(['success' => false, 'message' => $phoneDupResult['message'], 'field' => 'phone']);
    exit;
}

// 9. Gender validation
if (!in_array($data['gender'], ['Male', 'Female'])) {
    echo json_encode(['success' => false, 'message' => 'Please select a valid gender', 'field' => 'gender']);
    exit;
}

// 10. Role validation (only allow public-facing roles - MUST match registration form)
$allowedPublicRoles = [
    // Teaching Staff
    'teacher', 'hod', 'deputy_principal', 'principal',
    // Support Staff  
    'secretary', 'catering_matron', 'chief_matron', 'household_matron',
    'childcare_matron', 'cleaner', 'clerk'
];
if (!in_array($data['role'], $allowedPublicRoles)) {
    echo json_encode(['success' => false, 'message' => 'Invalid role selected', 'field' => 'role']);
    exit;
}

try {
    $auth = new Auth($pdo);
    
    // Validate package
    $package = $data['plan'] ?? $data['package'] ?? 'free';
    if (!in_array($package, ['free', 'standard', 'premium'])) {
        $package = 'free';
    }

    $result = $auth->register(
        $data['name'], 
        $data['email'], 
        $data['phone'], 
        $data['password'], 
        $data['role'],
        $package,
        null,
        null,
        null,
        $data['gender']
    );

    if ($result['success']) {
        // Log successful registration
        try {
            $stmt = $pdo->prepare("
                INSERT INTO activity_logs (user_id, action, description, ip_address, created_at)
                VALUES (?, 'registration', ?, ?, NOW())
            ");
            $stmt->execute([
                $result['user_id'] ?? null, 
                "API Registration: " . $data['name'], 
                $_SERVER['REMOTE_ADDR'] ?? ''
            ]);
        } catch (Exception $e) {
            // Non-fatal
        }
        
        $result['message'] = 'Registration successful! A welcome email has been sent to ' . $data['email'] . '. Please login to continue.';
        $result['redirect'] = 'login';
    }

    echo json_encode($result);

} catch (Exception $e) {
    error_log("Register API Exception: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again or contact support.']);
}
?>
