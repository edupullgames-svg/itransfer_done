<?php
/**
 * Registration Page - iTransfer Namibia
 * HARDENED with comprehensive security:
 * - Mathematical CAPTCHA challenge
 * - Namibian phone validation (+264 format, valid area codes)
 * - Disposable email blocking
 * - IP geo-blocking for high-risk countries
 * - Honeypot bot detection
 * - Form timing analysis
 * - Registration frequency limiting
 * - Password strength enforcement
 * - CSRF protection
 */

// Force errors to display BEFORE anything else
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Start output buffering to catch any early errors
ob_start();

// Load config
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/AvatarHelper.php';
require_once __DIR__ . '/includes/CSRF.php';
require_once __DIR__ . '/includes/RegistrationSecurity.php';

// Re-enable error display after config (config turns it off in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? '';
    if ($role === 'admin' || $role === 'super_admin') {
        header('Location: ' . BASE_PATH . '/admin/dashboard');
    } else {
        header('Location: ' . BASE_PATH . '/dashboard');
    }
    exit;
}

// Initialize security
$regSecurity = new RegistrationSecurity($pdo);

// Initialize variables
$errors = [];
$success = false;
$formData = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
    'role' => 'teacher',
    'gender' => '',
    'package' => 'free'
];

// Fetch real statistics from database
$stats = [
    'total_users' => 0,
    'total_transfers' => 0,
    'total_regions' => 14,
    'total_matches' => 0
];

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'");
    $stats['total_users'] = $stmt->fetch()['count'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM transfer_requests");
    $stats['total_transfers'] = $stmt->fetch()['count'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM matches");
    $stats['total_matches'] = $stmt->fetch()['count'] ?? 0;
} catch (Exception $e) {
    // Use defaults
}

$plans = [
    [
        'name' => 'free', 
        'display_name' => 'Free', 
        'price' => 0, 
        'benefits' => ['5 profile views/month', 'Basic browsing', 'Limited messaging']
    ],
    [
        'name' => 'standard', 
        'display_name' => 'Standard', 
        'price' => 100, 
        'benefits' => ['50 profile views/month', 'More visibility', 'Normal messaging', 'Email support']
    ],
    [
        'name' => 'premium', 
        'display_name' => 'Premium', 
        'price' => 200, 
        'benefits' => ['Unlimited views', 'Priority matching', 'Featured profile', 'Full messaging', 'Early access']
    ]
];

$logoUrl = AvatarHelper::getLogoUrl();
$slideImageUrl = AvatarHelper::getSlideUrl(1);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. CSRF Validation
    if (!CSRF::validate($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid security token. Please refresh and try again.';
    } else {
        // 2. Session-based rate limiting
        require_once __DIR__ . '/middleware/auth.php';
        AuthMiddleware::rateLimit('register_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 3, 600);
        
        // Collect form data
        $formData['first_name'] = trim($_POST['first_name'] ?? '');
        $formData['last_name'] = trim($_POST['last_name'] ?? '');
        $formData['email'] = trim(strtolower($_POST['email'] ?? ''));
        $formData['phone'] = trim($_POST['phone'] ?? '');
        $formData['role'] = trim($_POST['role'] ?? 'teacher');
        $formData['gender'] = trim($_POST['gender'] ?? '');
        $formData['package'] = trim($_POST['package'] ?? 'free');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // 3. Run comprehensive RegistrationSecurity validation
        $securityData = array_merge($formData, [
            'password' => $password,
            'captcha_answer' => $_POST['captcha_answer'] ?? '',
            'website_url' => $_POST['website_url'] ?? '',
            'company_name' => $_POST['company_name'] ?? '',
            'contact_email' => $_POST['contact_email'] ?? '',
        ]);
        
        $secErrors = $regSecurity->validateRegistration($securityData);
        $errors = array_merge($errors, $secErrors);
        
        // 4. Password confirmation check
        if ($password !== $confirm_password) {
            $errors['confirm_password'] = 'Passwords do not match';
        }
        
        // 5. Check email existence in DB
        if (empty($errors['email'])) {
            try {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$formData['email']]);
                if ($stmt->fetch()) {
                    $errors['email'] = 'This email is already registered';
                }
            } catch (PDOException $e) {
                $errors['general'] = 'Database error. Please try again.';
                error_log("Registration email check error: " . $e->getMessage());
            }
        }
        
        // 6. Normalize phone number if valid
        $normalizedPhone = $formData['phone'];
        if (empty($errors['phone'])) {
            $phoneResult = RegistrationSecurity::validateNamibianPhone($formData['phone']);
            if ($phoneResult['valid']) {
                $normalizedPhone = $phoneResult['cleaned'];
            }
        }
        
        // Create user if no errors
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                
                $full_name = $formData['first_name'] . ' ' . $formData['last_name'];
                // Use bcrypt with cost 12 for stronger hashing
                $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                
                $stmt = $pdo->prepare("
                    INSERT INTO users (
                        name, email, password, phone, role, gender,
                        selected_package, subscription_plan, status, approval_status,
                        is_verified, onboarding_completed, created_at, updated_at
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?,
                        ?, ?, 'active', 'approved',
                        0, 0, NOW(), NOW()
                    )
                ");
                
                $stmt->execute([
                    $full_name,
                    $formData['email'],
                    $hashed_password,
                    $normalizedPhone,
                    $formData['role'],
                    $formData['gender'],
                    $formData['package'],
                    $formData['package']
                ]);
                
                $userId = $pdo->lastInsertId();
                
                // Try to create profile
                try {
                    $stmt = $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)");
                    $stmt->execute([$userId]);
                } catch (Exception $e) {
                    // Ignore - profile table may not exist
                }
                
                // Create initial subscription record
                try {
                    $paymentStatus = ($formData['package'] === 'free') ? 'paid' : 'pending';
                    $subscriptionStatus = ($formData['package'] === 'free') ? 'active' : 'pending';
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO subscriptions (user_id, plan, start_date, status, payment_status, created_at)
                        VALUES (?, ?, CURDATE(), ?, ?, NOW())
                    ");
                    $stmt->execute([$userId, $formData['package'], $subscriptionStatus, $paymentStatus]);
                } catch (Exception $e) {
                    // Ignore - subscription will be created on first login
                }
                
                $pdo->commit();
                
                try {
                    require_once __DIR__ . '/includes/EmailService.php';
                    $emailService = new EmailService($pdo);
                    
                    $emailSent = $emailService->sendWelcomeEmail(
                        $formData['email'],
                        $full_name,
                        $formData['email'],
                        $formData['role'],
                        $formData['package']
                    );
                    
                    if ($emailSent) {
                        error_log("Welcome email sent successfully to: " . $formData['email']);
                    } else {
                        error_log("Welcome email failed for: " . $formData['email']);
                    }
                } catch (Exception $e) {
                    error_log("Welcome email error (non-fatal): " . $e->getMessage());
                }
                
                // Log activity
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO activity_logs (user_id, action, description, ip_address, created_at)
                        VALUES (?, 'registration', ?, ?, NOW())
                    ");
                    $stmt->execute([$userId, "New user: $full_name", $_SERVER['REMOTE_ADDR'] ?? '']);
                } catch (Exception $e) {
                    // Ignore activity log errors
                }
                
                // Set session data for login page toast
                $_SESSION['registration_success'] = true;
                $_SESSION['registered_name'] = $formData['first_name'];
                $_SESSION['registered_email'] = $formData['email'];
                
                // Store that user just registered (for CAPTCHA on login)
                $_SESSION['just_registered'] = true;
                $_SESSION['just_registered_email'] = $formData['email'];
                
                // Redirect to login
                header('Location: ' . BASE_PATH . '/login?registered=1');
                exit;
                
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log("Registration DB error: " . $e->getMessage());
                
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $errors['email'] = 'This email is already registered';
                } else {
                    $errors['general'] = 'Registration failed. Please try again or contact support.';
                }
            }
        }
    }
}

// Generate security fields for the form (CAPTCHA, honeypot, timing)
$securityFields = RegistrationSecurity::getFormSecurityFields();
$captchaQuestion = $securityFields['captcha_question'];
$securityHTML = $securityFields['html'];

function formatStat($num) {
    if ($num >= 1000) {
        return number_format($num / 1000, 1) . 'K+';
    }
    return number_format($num) . '+';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - <?php echo htmlspecialchars(APP_NAME); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo BASE_PATH; ?>/public/favicon.svg">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .input-field { transition: all 0.2s ease; }
        .input-field:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        .input-error { border-color: #ef4444 !important; }
        .plan-card { transition: all 0.2s ease; cursor: pointer; }
        .plan-card:hover { border-color: #93c5fd; transform: translateY(-2px); }
        .plan-card.selected { border-color: #2563eb; background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); }
        .plan-check { display: none; }
        .hero-gradient { background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #1e3a5f 100%); }
        .captcha-box { background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); border: 2px solid #93c5fd; }
        .captcha-box:focus-within { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15); }
        .phone-hint { font-size: 11px; color: #6b7280; margin-top: 4px; }
        .security-badge { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; color: #059669; background: #ecfdf5; padding: 2px 8px; border-radius: 9999px; border: 1px solid #a7f3d0; }
        .password-strength { height: 4px; border-radius: 2px; transition: all 0.3s ease; }
        
        /* Counter animation styles */
        .counter-animate { display: inline-block; }
        @keyframes countUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .stat-card {
            animation: countUp 0.5s ease-out forwards;
            opacity: 0;
        }
        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    
    <div class="flex min-h-screen">
        
        <!-- Left Panel - Hero -->
        <div class="hidden lg:flex lg:w-5/12 relative hero-gradient">
            <div class="absolute inset-0 opacity-10">
                <img src="<?php echo $slideImageUrl; ?>" alt="" class="w-full h-full object-cover">
            </div>
            
            <div class="relative z-10 flex flex-col justify-between p-12 w-full">
                <!-- Logo -->
                <a href="<?php echo BASE_PATH; ?>/" class="inline-flex items-center gap-3">
                    <img src="<?php echo $logoUrl; ?>" alt="<?php echo APP_NAME; ?>" class="h-10 brightness-0 invert">
                </a>
                
                <!-- Hero Content -->
                <div class="text-white space-y-8">
                    <div>
                        <h1 class="text-4xl font-bold mb-4 leading-tight">Join Namibia's Largest Teacher Transfer Network</h1>
                        <p class="text-lg text-blue-200">Connect with educators across all 14 regions. Find your perfect transfer match today.</p>
                    </div>
                    
                    <!-- Stats with animated counters -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="stat-card bg-white/10 backdrop-blur-sm rounded-2xl p-5 border border-white/10">
                            <div class="flex items-center gap-3 mb-2">
                                <div class="w-10 h-10 rounded-xl bg-blue-500/30 flex items-center justify-center">
                                    <i data-lucide="users" class="w-5 h-5 text-blue-200"></i>
                                </div>
                            </div>
                            <div class="text-3xl font-bold">
                                <span class="counter-animate" data-target="<?php echo $stats['total_users']; ?>">0</span>+
                            </div>
                            <div class="text-sm text-blue-200">Registered Teachers</div>
                        </div>
                        <div class="stat-card bg-white/10 backdrop-blur-sm rounded-2xl p-5 border border-white/10">
                            <div class="flex items-center gap-3 mb-2">
                                <div class="w-10 h-10 rounded-xl bg-emerald-500/30 flex items-center justify-center">
                                    <i data-lucide="repeat" class="w-5 h-5 text-emerald-200"></i>
                                </div>
                            </div>
                            <div class="text-3xl font-bold">
                                <span class="counter-animate" data-target="<?php echo $stats['total_transfers']; ?>">0</span>+
                            </div>
                            <div class="text-sm text-blue-200">Transfer Requests</div>
                        </div>
                        <div class="stat-card bg-white/10 backdrop-blur-sm rounded-2xl p-5 border border-white/10">
                            <div class="flex items-center gap-3 mb-2">
                                <div class="w-10 h-10 rounded-xl bg-amber-500/30 flex items-center justify-center">
                                    <i data-lucide="heart-handshake" class="w-5 h-5 text-amber-200"></i>
                                </div>
                            </div>
                            <div class="text-3xl font-bold">
                                <span class="counter-animate" data-target="<?php echo $stats['total_matches']; ?>">0</span>+
                            </div>
                            <div class="text-sm text-blue-200">Successful Matches</div>
                        </div>
                        <div class="stat-card bg-white/10 backdrop-blur-sm rounded-2xl p-5 border border-white/10">
                            <div class="flex items-center gap-3 mb-2">
                                <div class="w-10 h-10 rounded-xl bg-teal-500/30 flex items-center justify-center">
                                    <i data-lucide="map-pin" class="w-5 h-5 text-teal-200"></i>
                                </div>
                            </div>
                            <div class="text-3xl font-bold">
                                <span class="counter-animate" data-target="<?php echo $stats['total_regions']; ?>">0</span>
                            </div>
                            <div class="text-sm text-blue-200">Regions Covered</div>
                        </div>
                    </div>
                    
                    <!-- Features -->
                    <div class="space-y-3">
                        <div class="flex items-center gap-3">
                            <div class="w-6 h-6 rounded-full bg-emerald-500 flex items-center justify-center">
                                <i data-lucide="check" class="w-4 h-4 text-white"></i>
                            </div>
                            <span class="text-blue-100">Free registration & basic features</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-6 h-6 rounded-full bg-emerald-500 flex items-center justify-center">
                                <i data-lucide="check" class="w-4 h-4 text-white"></i>
                            </div>
                            <span class="text-blue-100">Verified educator profiles</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-6 h-6 rounded-full bg-emerald-500 flex items-center justify-center">
                                <i data-lucide="check" class="w-4 h-4 text-white"></i>
                            </div>
                            <span class="text-blue-100">Smart matching algorithm</span>
                        </div>
                    </div>
                </div>
                
                <div class="text-blue-300 text-sm">
                    &copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.
                </div>
            </div>
        </div>
        
        <!-- Right Panel - Form -->
        <div class="w-full lg:w-7/12 flex flex-col">
            
            <!-- Mobile Header -->
            <div class="lg:hidden bg-gradient-to-r from-blue-900 to-blue-800 p-4">
                <a href="<?php echo BASE_PATH; ?>/" class="inline-flex items-center gap-2">
                    <img src="<?php echo $logoUrl; ?>" alt="<?php echo APP_NAME; ?>" class="h-8 brightness-0 invert">
                </a>
            </div>
            
            <!-- Form Container -->
            <div class="flex-1 flex items-center justify-center p-6 lg:p-12 overflow-y-auto">
                <div class="w-full max-w-lg">
                    
                    <a href="<?php echo BASE_PATH; ?>/" class="inline-flex items-center text-gray-500 hover:text-blue-600 text-sm font-medium mb-6 transition-colors">
                        <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                        Back to Home
                    </a>
                    
                    <div class="flex items-center justify-between mb-2">
                        <h1 class="text-2xl lg:text-3xl font-bold text-gray-900">Create your account</h1>
                        <span class="security-badge">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                            Secured
                        </span>
                    </div>
                    <p class="text-gray-500 mb-8">Join thousands of educators on iTransfer Namibia</p>
                    
                    <?php if (!empty($errors)): ?>
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl">
                        <div class="flex items-start gap-3 mb-2">
                            <i data-lucide="alert-circle" class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5"></i>
                            <span class="text-sm font-semibold text-red-700">Please fix the following errors:</span>
                        </div>
                        <ul class="list-disc list-inside text-sm text-red-600 ml-8 space-y-1">
                            <?php foreach ($errors as $field => $error): ?>
                            <li><strong><?php echo ucfirst(str_replace('_', ' ', $field)); ?>:</strong> <?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="space-y-5" id="registrationForm">
                        <!-- CSRF Token -->
                        <?php echo CSRF::input(); ?>
                        
                        <!-- Honeypot fields (hidden from real users, visible to bots) -->
                        <?php echo $securityHTML; ?>
                        
                        <!-- Names -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">First Name</label>
                                <input type="text" name="first_name" value="<?php echo htmlspecialchars($formData['first_name']); ?>" required
                                    placeholder="John" maxlength="50"
                                    class="input-field w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none <?php echo !empty($errors['first_name']) ? 'input-error' : ''; ?>">
                                <?php if (!empty($errors['first_name'])): ?>
                                    <p class="text-red-500 text-xs mt-1"><?php echo htmlspecialchars($errors['first_name']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Last Name</label>
                                <input type="text" name="last_name" value="<?php echo htmlspecialchars($formData['last_name']); ?>" required
                                    placeholder="Doe" maxlength="50"
                                    class="input-field w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none <?php echo !empty($errors['last_name']) ? 'input-error' : ''; ?>">
                                <?php if (!empty($errors['last_name'])): ?>
                                    <p class="text-red-500 text-xs mt-1"><?php echo htmlspecialchars($errors['last_name']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Email -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Email Address</label>
                            <div class="relative">
                                <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400"></i>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($formData['email']); ?>" required
                                    placeholder="you@example.com" maxlength="100"
                                    class="input-field w-full pl-12 pr-4 py-3 border border-gray-300 rounded-xl focus:outline-none <?php echo !empty($errors['email']) ? 'input-error' : ''; ?>">
                            </div>
                            <?php if (!empty($errors['email'])): ?>
                                <p class="text-red-500 text-xs mt-1"><?php echo htmlspecialchars($errors['email']); ?></p>
                            <?php else: ?>
                                <p class="phone-hint">Use a permanent email address (no temporary/disposable emails)</p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Phone with Namibian validation -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                Phone Number
                                <span class="text-xs font-normal text-gray-400 ml-1">(Namibian numbers only)</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-medium text-gray-500 select-none">+264</span>
                                <input type="tel" name="phone" id="phoneInput"
                                    value="<?php echo htmlspecialchars($formData['phone']); ?>" required
                                    placeholder="81 123 4567"
                                    maxlength="20"
                                    class="input-field w-full pl-16 pr-4 py-3 border border-gray-300 rounded-xl focus:outline-none <?php echo !empty($errors['phone']) ? 'input-error' : ''; ?>">
                            </div>
                            <?php if (!empty($errors['phone'])): ?>
                                <p class="text-red-500 text-xs mt-1"><?php echo htmlspecialchars($errors['phone']); ?></p>
                            <?php else: ?>
                                <p class="phone-hint">Format: +264 81 XXX XXXX. Valid codes: 81, 82, 83, 84, 85 (mobile), 61-67 (landline)</p>
                            <?php endif; ?>
                            <p id="phoneValidation" class="text-xs mt-1 hidden"></p>
                        </div>
                        
                        <!-- Gender & Role -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Gender</label>
                                <select name="gender" required
                                    class="input-field w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none bg-white <?php echo !empty($errors['gender']) ? 'input-error' : ''; ?>">
                                    <option value="">Select</option>
                                    <option value="Male" <?php echo $formData['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo $formData['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                </select>
                                <?php if (!empty($errors['gender'])): ?>
                                    <p class="text-red-500 text-xs mt-1"><?php echo htmlspecialchars($errors['gender']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Role</label>
                                <select name="role" required class="input-field w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none bg-white">
                                    <optgroup label="Teaching Staff">
                                        <option value="teacher" <?php echo $formData['role'] === 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                                        <option value="hod" <?php echo $formData['role'] === 'hod' ? 'selected' : ''; ?>>Head of Department</option>
                                        <option value="deputy_principal" <?php echo $formData['role'] === 'deputy_principal' ? 'selected' : ''; ?>>Deputy Principal</option>
                                        <option value="principal" <?php echo $formData['role'] === 'principal' ? 'selected' : ''; ?>>Principal</option>
                                    </optgroup>
                                    <optgroup label="Support Staff">
                                        <option value="secretary" <?php echo $formData['role'] === 'secretary' ? 'selected' : ''; ?>>Secretary</option>
                                        <option value="catering_matron" <?php echo $formData['role'] === 'catering_matron' ? 'selected' : ''; ?>>Catering Matron</option>
                                        <option value="chief_matron" <?php echo $formData['role'] === 'chief_matron' ? 'selected' : ''; ?>>Chief Matron</option>
                                        <option value="household_matron" <?php echo $formData['role'] === 'household_matron' ? 'selected' : ''; ?>>Household Matron</option>
                                        <option value="childcare_matron" <?php echo $formData['role'] === 'childcare_matron' ? 'selected' : ''; ?>>Childcare Matron</option>
                                        <option value="cleaner" <?php echo $formData['role'] === 'cleaner' ? 'selected' : ''; ?>>Cleaner</option>
                                        <option value="clerk" <?php echo $formData['role'] === 'clerk' ? 'selected' : ''; ?>>Clerk</option>
                                    </optgroup>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Passwords with strength indicator -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Password</label>
                                <div class="relative">
                                    <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400"></i>
                                    <input type="password" name="password" id="passwordInput" required placeholder="Min 8 characters"
                                        class="input-field w-full pl-12 pr-4 py-3 border border-gray-300 rounded-xl focus:outline-none <?php echo !empty($errors['password']) ? 'input-error' : ''; ?>">
                                </div>
                                <!-- Password strength bar -->
                                <div class="mt-1.5 flex gap-1">
                                    <div id="str1" class="password-strength flex-1 bg-gray-200"></div>
                                    <div id="str2" class="password-strength flex-1 bg-gray-200"></div>
                                    <div id="str3" class="password-strength flex-1 bg-gray-200"></div>
                                    <div id="str4" class="password-strength flex-1 bg-gray-200"></div>
                                </div>
                                <p id="passwordHint" class="text-xs mt-1 text-gray-400">Min 8 chars, 1 uppercase, 1 lowercase, 1 number</p>
                                <?php if (!empty($errors['password'])): ?>
                                    <p class="text-red-500 text-xs mt-1"><?php echo htmlspecialchars($errors['password']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Confirm</label>
                                <div class="relative">
                                    <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400"></i>
                                    <input type="password" name="confirm_password" id="confirmPasswordInput" required placeholder="Repeat"
                                        class="input-field w-full pl-12 pr-4 py-3 border border-gray-300 rounded-xl focus:outline-none <?php echo !empty($errors['confirm_password']) ? 'input-error' : ''; ?>">
                                </div>
                                <?php if (!empty($errors['confirm_password'])): ?>
                                    <p class="text-red-500 text-xs mt-1"><?php echo htmlspecialchars($errors['confirm_password']); ?></p>
                                <?php endif; ?>
                                <p id="confirmHint" class="text-xs mt-1 hidden"></p>
                            </div>
                        </div>
                        
                        <!-- Enhanced Plan Selection with benefits -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-3">Select Your Plan</label>
                            <div class="space-y-3">
                                <?php foreach ($plans as $plan): 
                                    $isSelected = $formData['package'] === $plan['name'];
                                    $isPremium = $plan['name'] === 'premium';
                                    $isStandard = $plan['name'] === 'standard';
                                ?>
                                <label class="plan-card border-2 rounded-xl p-4 relative block <?php echo $isSelected ? 'selected' : 'border-gray-200'; ?> <?php echo $isPremium ? 'bg-gradient-to-br from-amber-50 to-orange-50 border-amber-300' : ''; ?>">
                                    <input type="radio" name="package" value="<?php echo $plan['name']; ?>" class="sr-only" <?php echo $isSelected ? 'checked' : ''; ?>>
                                    
                                    <?php if ($isPremium): ?>
                                    <div class="absolute -top-2.5 left-4">
                                        <span class="bg-gradient-to-r from-amber-500 to-orange-500 text-white text-[10px] font-bold px-2.5 py-1 rounded-full shadow-lg">MOST POPULAR</span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="plan-check absolute top-4 right-4 w-6 h-6 bg-blue-600 rounded-full items-center justify-center shadow-lg">
                                        <i data-lucide="check" class="w-4 h-4 text-white"></i>
                                    </div>
                                    
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 mb-1">
                                                <span class="font-bold text-gray-900"><?php echo $plan['display_name']; ?></span>
                                                <span class="text-xl font-bold <?php echo $isPremium ? 'text-amber-600' : ($isStandard ? 'text-blue-600' : 'text-gray-600'); ?>">
                                                    N$<?php echo number_format($plan['price']); ?>
                                                </span>
                                                <span class="text-xs text-gray-500"><?php echo $plan['price'] > 0 ? '/month' : 'forever'; ?></span>
                                            </div>
                                            <div class="flex flex-wrap gap-x-3 gap-y-1 mt-2">
                                                <?php foreach ($plan['benefits'] as $benefit): ?>
                                                <div class="flex items-center gap-1.5 text-xs text-gray-600">
                                                    <i data-lucide="check-circle" class="w-3.5 h-3.5 <?php echo $isPremium ? 'text-amber-500' : ($isStandard ? 'text-blue-500' : 'text-gray-400'); ?>"></i>
                                                    <?php echo $benefit; ?>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- MATHEMATICAL CAPTCHA CHALLENGE -->
                        <div class="captcha-box rounded-xl p-4">
                            <div class="flex items-center gap-2 mb-3">
                                <i data-lucide="shield" class="w-5 h-5 text-blue-600"></i>
                                <label class="text-sm font-semibold text-blue-900">Security Verification</label>
                            </div>
                            <p class="text-sm text-blue-800 font-medium mb-2"><?php echo htmlspecialchars($captchaQuestion); ?></p>
                            <div class="flex items-center gap-3">
                                <input type="number" name="captcha_answer" id="captchaInput" required
                                    placeholder="Your answer"
                                    autocomplete="off"
                                    class="input-field flex-1 px-4 py-2.5 border border-blue-200 rounded-lg focus:outline-none bg-white text-center text-lg font-bold <?php echo !empty($errors['captcha']) ? 'input-error' : ''; ?>">
                                <button type="button" onclick="window.location.reload()" title="Get a new question"
                                    class="p-2.5 rounded-lg border border-blue-200 bg-white hover:bg-blue-50 transition-colors">
                                    <i data-lucide="refresh-cw" class="w-5 h-5 text-blue-600"></i>
                                </button>
                            </div>
                            <?php if (!empty($errors['captcha'])): ?>
                                <p class="text-red-500 text-xs mt-2"><?php echo htmlspecialchars($errors['captcha']); ?></p>
                            <?php else: ?>
                                <p class="text-xs text-blue-500 mt-2">Please solve this math problem to verify you are human.</p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Terms -->
                        <div class="flex items-start gap-3">
                            <input type="checkbox" id="terms" name="terms" required class="mt-1 w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            <label for="terms" class="text-sm text-gray-600">
                                I agree to the <a href="<?php echo BASE_PATH; ?>/terms" class="text-blue-600 hover:underline font-medium">Terms of Service</a> 
                                and <a href="<?php echo BASE_PATH; ?>/privacy" class="text-blue-600 hover:underline font-medium">Privacy Policy</a>
                            </label>
                        </div>
                        
                        <!-- Submit -->
                        <button type="submit" id="submitBtn"
                            class="w-full bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-semibold py-3.5 px-4 rounded-xl transition-all shadow-lg shadow-blue-500/25 flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                            <span id="submitText">Create Account</span>
                            <i data-lucide="arrow-right" class="w-5 h-5" id="submitIcon"></i>
                        </button>
                        
                    </form>
                    
                    <p class="mt-8 text-center text-gray-600">
                        Already have an account? 
                        <a href="<?php echo BASE_PATH; ?>/login" class="text-blue-600 hover:underline font-semibold">Sign in</a>
                    </p>
                    
                    <!-- Security notice -->
                    <div class="mt-4 text-center">
                        <p class="text-xs text-gray-400 flex items-center justify-center gap-1">
                            <i data-lucide="lock" class="w-3 h-3"></i>
                            Your data is encrypted and securely stored. We never share your information.
                        </p>
                    </div>
                    
                    <!-- Mobile Stats with animated counters -->
                    <div class="lg:hidden mt-8 pt-6 border-t grid grid-cols-4 gap-2 text-center">
                        <div>
                            <div class="font-bold text-gray-900"><span class="counter-animate" data-target="<?php echo $stats['total_users']; ?>">0</span>+</div>
                            <div class="text-xs text-gray-500">Teachers</div>
                        </div>
                        <div>
                            <div class="font-bold text-gray-900"><span class="counter-animate" data-target="<?php echo $stats['total_transfers']; ?>">0</span>+</div>
                            <div class="text-xs text-gray-500">Transfers</div>
                        </div>
                        <div>
                            <div class="font-bold text-gray-900"><span class="counter-animate" data-target="<?php echo $stats['total_matches']; ?>">0</span>+</div>
                            <div class="text-xs text-gray-500">Matches</div>
                        </div>
                        <div>
                            <div class="font-bold text-gray-900"><span class="counter-animate" data-target="<?php echo $stats['total_regions']; ?>">0</span></div>
                            <div class="text-xs text-gray-500">Regions</div>
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
        
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            lucide.createIcons();
            
            // =====================================================
            // PHONE NUMBER VALIDATION (Client-side, Namibian format)
            // =====================================================
            const phoneInput = document.getElementById('phoneInput');
            const phoneValidation = document.getElementById('phoneValidation');
            
            const validPrefixes = ['81', '82', '83', '84', '85', '61', '62', '63', '64', '65', '66', '67'];
            const blockedPrefixes = ['085', '044', '000', '111', '123'];
            
            function formatPhoneDisplay(value) {
                // Strip non-digits and leading +264
                let digits = value.replace(/[^\d]/g, '');
                
                // If starts with 264, strip it (user typed full number)
                if (digits.startsWith('264') && digits.length > 3) {
                    digits = digits.substring(3);
                }
                // If starts with 0, strip it
                if (digits.startsWith('0') && digits.length > 1) {
                    digits = digits.substring(1);
                }
                
                // Format: XX XXX XXXX
                if (digits.length <= 2) return digits;
                if (digits.length <= 5) return digits.substring(0, 2) + ' ' + digits.substring(2);
                return digits.substring(0, 2) + ' ' + digits.substring(2, 5) + ' ' + digits.substring(5, 9);
            }
            
            function validatePhoneClient(value) {
                let raw = value.replace(/[\s\-\(\)\.]/g, '');
                
                // Check blocked prefixes
                for (let blocked of blockedPrefixes) {
                    if (raw.startsWith(blocked)) {
                        return { valid: false, message: 'Numbers starting with ' + blocked + ' are not valid Namibian numbers.' };
                    }
                }
                
                // Normalize
                if (raw.startsWith('+264')) raw = raw.substring(4);
                else if (raw.startsWith('264') && raw.length > 3) raw = raw.substring(3);
                else if (raw.startsWith('0')) raw = raw.substring(1);
                
                if (raw.length < 2) return { valid: null, message: '' };
                
                let prefix = raw.substring(0, 2);
                if (!validPrefixes.includes(prefix)) {
                    return { valid: false, message: 'Code "' + prefix + '" is not a valid Namibian code. Use 81, 82, 83, 84, 85, or 61-67.' };
                }
                
                if (raw.length < 8) {
                    return { valid: null, message: 'Keep typing... (' + raw.length + '/8+ digits)' };
                }
                
                if (raw.length > 10) {
                    return { valid: false, message: 'Number is too long.' };
                }
                
                // Check for repeated digits
                let subscriber = raw.substring(2);
                if (/^(\d)\1{5,}$/.test(subscriber)) {
                    return { valid: false, message: 'This number appears invalid (repeated digits).' };
                }
                
                return { valid: true, message: 'Valid Namibian number (+264 ' + prefix + '...)' };
            }
            
            if (phoneInput) {
                phoneInput.addEventListener('input', function() {
                    let val = this.value;
                    
                    // Auto-prepend +264 if user types raw number
                    let result = validatePhoneClient(val);
                    
                    if (phoneValidation) {
                        phoneValidation.classList.remove('hidden');
                        if (result.valid === true) {
                            phoneValidation.className = 'text-xs mt-1 text-emerald-600';
                            phoneValidation.textContent = result.message;
                        } else if (result.valid === false) {
                            phoneValidation.className = 'text-xs mt-1 text-red-500';
                            phoneValidation.textContent = result.message;
                        } else {
                            phoneValidation.className = 'text-xs mt-1 text-gray-400';
                            phoneValidation.textContent = result.message;
                        }
                    }
                });
                
                // Auto-prefix +264 on blur if not present
                phoneInput.addEventListener('blur', function() {
                    let val = this.value.trim();
                    if (val && !val.startsWith('+264') && !val.startsWith('264')) {
                        if (val.startsWith('0')) {
                            this.value = '+264' + val.substring(1);
                        } else if (/^\d/.test(val)) {
                            this.value = '+264' + val;
                        }
                    }
                });
            }
            
            // =====================================================
            // PASSWORD STRENGTH INDICATOR
            // =====================================================
            const passwordInput = document.getElementById('passwordInput');
            const confirmInput = document.getElementById('confirmPasswordInput');
            const confirmHint = document.getElementById('confirmHint');
            const passwordHint = document.getElementById('passwordHint');
            const bars = [document.getElementById('str1'), document.getElementById('str2'), document.getElementById('str3'), document.getElementById('str4')];
            
            function checkPasswordStrength(pass) {
                let score = 0;
                if (pass.length >= 8) score++;
                if (/[A-Z]/.test(pass)) score++;
                if (/[a-z]/.test(pass)) score++;
                if (/[0-9]/.test(pass)) score++;
                if (/[^A-Za-z0-9]/.test(pass)) score++;
                return Math.min(score, 4);
            }
            
            function updateStrengthBars(score) {
                const colors = ['bg-red-500', 'bg-orange-400', 'bg-yellow-400', 'bg-emerald-500'];
                const labels = ['Weak', 'Fair', 'Good', 'Strong'];
                
                bars.forEach((bar, i) => {
                    bar.className = 'password-strength flex-1 ' + (i < score ? colors[Math.min(score - 1, 3)] : 'bg-gray-200');
                });
                
                if (score > 0 && passwordHint) {
                    passwordHint.textContent = labels[Math.min(score - 1, 3)] + ' password';
                    passwordHint.className = 'text-xs mt-1 ' + (score >= 3 ? 'text-emerald-600' : score >= 2 ? 'text-yellow-600' : 'text-red-500');
                }
            }
            
            if (passwordInput) {
                passwordInput.addEventListener('input', function() {
                    updateStrengthBars(checkPasswordStrength(this.value));
                    validateConfirmPassword();
                });
            }
            
            function validateConfirmPassword() {
                if (!confirmInput || !confirmInput.value) return;
                if (passwordInput.value !== confirmInput.value) {
                    confirmHint.textContent = 'Passwords do not match';
                    confirmHint.className = 'text-xs mt-1 text-red-500';
                    confirmHint.classList.remove('hidden');
                } else {
                    confirmHint.textContent = 'Passwords match';
                    confirmHint.className = 'text-xs mt-1 text-emerald-600';
                    confirmHint.classList.remove('hidden');
                }
            }
            
            if (confirmInput) {
                confirmInput.addEventListener('input', validateConfirmPassword);
            }
            
            // =====================================================
            // PLAN CARD SELECTION
            // =====================================================
            document.querySelectorAll('.plan-card').forEach(card => {
                card.addEventListener('click', function() {
                    document.querySelectorAll('.plan-card').forEach(c => c.classList.remove('selected'));
                    this.classList.add('selected');
                    this.querySelector('input[type="radio"]').checked = true;
                });
            });
            
            // =====================================================
            // FORM SUBMISSION PROTECTION
            // =====================================================
            const form = document.getElementById('registrationForm');
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            const submitIcon = document.getElementById('submitIcon');
            let isSubmitting = false;
            
            if (form) {
                form.addEventListener('submit', function(e) {
                    if (isSubmitting) {
                        e.preventDefault();
                        return false;
                    }
                    
                    // Client-side validation before submit
                    const captchaInput = document.getElementById('captchaInput');
                    if (captchaInput && !captchaInput.value.trim()) {
                        e.preventDefault();
                        captchaInput.focus();
                        captchaInput.classList.add('input-error');
                        return false;
                    }
                    
                    isSubmitting = true;
                    submitBtn.disabled = true;
                    submitText.textContent = 'Creating Account...';
                    submitIcon.style.display = 'none';
                });
            }
            
            // =====================================================
            // COUNTER ANIMATIONS
            // =====================================================
            function animateCounter(element) {
                const target = parseInt(element.getAttribute('data-target')) || 0;
                const duration = 2000;
                const step = target / (duration / 16);
                let current = 0;
                
                const timer = setInterval(() => {
                    current += step;
                    if (current >= target) {
                        clearInterval(timer);
                        current = target;
                    }
                    
                    if (current >= 1000) {
                        element.textContent = (current / 1000).toFixed(1) + 'K';
                    } else {
                        element.textContent = Math.floor(current);
                    }
                }, 16);
            }
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateCounter(entry.target);
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.5 });
            
            document.querySelectorAll('.counter-animate').forEach(counter => {
                observer.observe(counter);
            });
        });
    </script>
    
</body>
</html>
<?php ob_end_flush(); ?>
