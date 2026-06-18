<?php
/**
 * Login Page - iTransfer Namibia
 * Enhanced with Registration Success Toast and Animated Counters
 */

// Force error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/AvatarHelper.php';
require_once __DIR__ . '/includes/CSRF.php';
require_once __DIR__ . '/includes/RegistrationSecurity.php';

// Initialize variables
$error = null;
$loginSuccess = false;
$loginRedirectUrl = '';
$loginUserName = '';

// Determine if CAPTCHA is required (after fresh registration or suspicious activity)
$showCaptcha = false;
$captchaQuestion = '';

if (isset($_SESSION['just_registered']) && $_SESSION['just_registered'] === true) {
    $showCaptcha = true;
}

// Also show CAPTCHA after multiple failed login attempts from this IP
$failedAttemptKey = 'login_fails_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$failedAttempts = $_SESSION[$failedAttemptKey] ?? 0;
if ($failedAttempts >= 3) {
    $showCaptcha = true;
}

if ($showCaptcha) {
    // Only generate new captcha if we don't have one in session or on GET request
    if ($_SERVER['REQUEST_METHOD'] === 'GET' || !isset($_SESSION['captcha_answer'])) {
        $captchaData = RegistrationSecurity::generateMathCaptcha();
        $captchaQuestion = $captchaData['question'];
    } else {
        // Re-display the same question on POST failure
        $captchaQuestion = $_SESSION['login_captcha_question'] ?? '';
        if (empty($captchaQuestion)) {
            $captchaData = RegistrationSecurity::generateMathCaptcha();
            $captchaQuestion = $captchaData['question'];
        }
    }
    // Store the question text for re-display
    $_SESSION['login_captcha_question'] = $captchaQuestion;
}

// Check for registration success
$showRegisteredMessage = false;
$registeredName = '';
$registeredEmail = '';

if (isset($_GET['registered']) && $_GET['registered'] == '1') {
    $showRegisteredMessage = true;
    if (isset($_SESSION['registration_success'])) {
        $registeredName = $_SESSION['registered_name'] ?? '';
        $registeredEmail = $_SESSION['registered_email'] ?? '';
        // Clear the session data
        unset($_SESSION['registration_success']);
        unset($_SESSION['registered_name']);
        unset($_SESSION['registered_email']);
    }
}

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? '';
    if ($role === 'admin' || $role === 'super_admin') {
        header('Location: ' . BASE_PATH . '/admin/dashboard');
    } elseif ($role === 'sales_admin') {
        header('Location: ' . BASE_PATH . '/sales/dashboard');
    } else {
        header('Location: ' . BASE_PATH . '/dashboard');
    }
    exit;
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::validate($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        require_once __DIR__ . '/middleware/auth.php';
        AuthMiddleware::rateLimit('login_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 5, 300);
        
        // Validate CAPTCHA if required
        if ($showCaptcha) {
            $captchaAnswer = $_POST['captcha_answer'] ?? '';
            if (empty($captchaAnswer)) {
                $error = 'Please solve the security challenge to continue.';
            } else {
                $captchaResult = RegistrationSecurity::validateCaptcha($captchaAnswer);
                if (!$captchaResult['valid']) {
                    $error = $captchaResult['message'];
                    // Generate a new CAPTCHA for retry
                    $captchaData = RegistrationSecurity::generateMathCaptcha();
                    $captchaQuestion = $captchaData['question'];
                    $_SESSION['login_captcha_question'] = $captchaQuestion;
                }
            }
        }
        
        $email = trim(strtolower($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        
        if (!empty($error)) {
            // CAPTCHA error already set above, skip further processing
        } elseif (empty($email) || empty($password)) {
            $error = 'Please enter both email and password';
        } else {
            try {
                // Find user
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if (!$user) {
                    $error = 'Invalid email or password';
                    $_SESSION[$failedAttemptKey] = ($failedAttempts + 1);
                } elseif (!password_verify($password, $user['password'])) {
                    $error = 'Invalid email or password';
                    $_SESSION[$failedAttemptKey] = ($failedAttempts + 1);
                } elseif ($user['status'] === 'banned') {
                    $error = 'Your account has been suspended. Please contact support.';
                } elseif ($user['approval_status'] === 'pending') {
                    $error = 'Your account is pending approval. Please wait for admin confirmation.';
                } elseif ($user['approval_status'] === 'rejected') {
                    $error = 'Your registration was not approved. Please contact support.';
                } else {
                    // Successful login - clear security flags
                    unset($_SESSION['just_registered'], $_SESSION['just_registered_email']);
                    unset($_SESSION[$failedAttemptKey]);
                    unset($_SESSION['login_captcha_question']);
                    unset($_SESSION['captcha_answer'], $_SESSION['captcha_timestamp'], $_SESSION['captcha_attempts']);
                    
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['user_package'] = $user['selected_package'] ?? 'free';
                    $_SESSION['subscription_plan'] = $user['subscription_plan'] ?? $user['selected_package'] ?? 'free';
                    $_SESSION['onboarding_completed'] = $user['onboarding_completed'] ?? 0;
                    
                    // Update last login
                    try {
                        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                        $stmt->execute([$user['id']]);
                    } catch (Exception $e) {
                        error_log("Last login update error: " . $e->getMessage());
                    }
                    
                    // Log activity
                    try {
                        $stmt = $pdo->prepare("
                            INSERT INTO activity_logs (user_id, action, description, ip_address, created_at)
                            VALUES (?, 'login', ?, ?, NOW())
                        ");
                        $stmt->execute([$user['id'], "User {$user['name']} logged in", $_SERVER['REMOTE_ADDR'] ?? '']);
                    } catch (Exception $e) {
                        error_log("Activity log error: " . $e->getMessage());
                    }
                    
                    $loginSuccess = true;
                    $loginUserName = explode(' ', $user['name'])[0];
                    
                    // Determine redirect URL
                    $onboardingCompleted = $user['onboarding_completed'] ?? 0;
                    $role = $user['role'];
                    
                    $userPlan = $user['subscription_plan'] ?? $user['selected_package'] ?? 'free';
                    $requiresPaymentRedirect = false;
                    
                    if (in_array($userPlan, ['standard', 'premium']) && $onboardingCompleted) {
                        // Check if paid plan user has approved payment
                        try {
                            $stmt = $pdo->prepare("
                                SELECT id FROM payments 
                                WHERE user_id = ? AND status = 'approved' 
                                AND plan_type IN ('standard', 'premium', 'subscription')
                                LIMIT 1
                            ");
                            $stmt->execute([$user['id']]);
                            $hasApprovedPayment = (bool)$stmt->fetch();
                            
                            if (!$hasApprovedPayment) {
                                $requiresPaymentRedirect = true;
                            }
                        } catch (Exception $e) {
                            error_log("Payment check error: " . $e->getMessage());
                        }
                    }
                    
                    if (!$onboardingCompleted && !in_array($role, ['admin', 'super_admin', 'sales_admin'])) {
                        $loginRedirectUrl = BASE_PATH . '/onboarding';
                    } elseif ($role === 'admin' || $role === 'super_admin') {
                        $loginRedirectUrl = BASE_PATH . '/admin/dashboard';
                    } elseif ($role === 'sales_admin') {
                        $loginRedirectUrl = BASE_PATH . '/sales/dashboard';
                    } elseif ($requiresPaymentRedirect) {
                        $loginRedirectUrl = BASE_PATH . '/subscription/checkout?plan=' . $userPlan;
                    } else {
                        $loginRedirectUrl = BASE_PATH . '/dashboard';
                    }
                }
            } catch (PDOException $e) {
                error_log("Login DB Error: " . $e->getMessage());
                $error = 'Login failed. Please try again later.';
            }
        }
    }
}

$logoUrl = AvatarHelper::getLogoUrl();
$faviconUrl = AvatarHelper::getFaviconUrl();
$slideImageUrl = AvatarHelper::getSlideUrl(1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - <?php echo htmlspecialchars(defined('APP_NAME') ? APP_NAME : 'iTransfer Namibia'); ?></title>
    <!-- Use favicon from AvatarHelper -->
    <link rel="icon" type="image/svg+xml" href="<?= $faviconUrl ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        
        .input-field {
            transition: all 0.2s ease;
        }
        .input-field:focus {
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        }
        
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        .toast-enter { animation: slideInRight 0.4s ease-out; }
        .toast-exit { animation: slideOutRight 0.4s ease-in forwards; }
        .animate-pulse-slow { animation: pulse 2s ease-in-out infinite; }
        
        .spinner {
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: #fff;
            width: 20px;
            height: 20px;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        
        /* Added animated counter styles for login page */
        @keyframes countUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        @keyframes glow {
            0%, 100% { box-shadow: 0 0 20px rgba(59, 130, 246, 0.3); }
            50% { box-shadow: 0 0 40px rgba(59, 130, 246, 0.6); }
        }
        .stat-counter {
            animation: countUp 0.8s ease-out forwards;
            opacity: 0;
        }
        .stat-counter:nth-child(1) { animation-delay: 0.2s; }
        .stat-counter:nth-child(2) { animation-delay: 0.4s; }
        .stat-counter:nth-child(3) { animation-delay: 0.6s; }
        .stat-counter:nth-child(4) { animation-delay: 0.8s; }
        .stat-counter:nth-child(5) { animation-delay: 1.0s; }
        .hero-text-animate {
            animation: fadeInUp 1s ease-out forwards;
            animation-delay: 0.3s;
            opacity: 0;
        }
        .counter-value {
            background: linear-gradient(90deg, #fff 0%, #93c5fd 50%, #fff 100%);
            background-size: 200% 100%;
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: shimmer 3s linear infinite;
        }
        .stat-icon-float {
            animation: float 3s ease-in-out infinite;
        }
        .stat-card-glow:hover {
            animation: glow 2s ease-in-out infinite;
        }
        .captcha-box { background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); border: 2px solid #93c5fd; border-radius: 12px; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen">
    
    <!-- Login Success Toast -->
    <?php if ($loginSuccess): ?>
    <div id="login-success-toast" class="fixed top-6 right-6 z-[9999] toast-enter" style="max-width: 400px;">
        <div class="bg-white rounded-2xl shadow-2xl border-2 border-emerald-500 p-5">
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="h-12 w-12 rounded-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center shadow-lg animate-pulse-slow">
                        <i data-lucide="check-circle" class="w-6 h-6 text-white"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h4 class="font-bold text-slate-900 text-lg">Welcome back, <?php echo htmlspecialchars($loginUserName); ?>!</h4>
                    <p class="text-sm text-slate-600 mt-1">Login successful. Redirecting to your dashboard...</p>
                    <div class="mt-3 flex items-center gap-2 text-sm text-emerald-600 font-medium">
                        <span class="spinner border-emerald-600 border-t-emerald-200" style="width:14px;height:14px;border-width:2px;"></span>
                        Redirecting in <span id="login-countdown">2</span>s
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') lucide.createIcons();
            
            var countdown = 2;
            var countdownEl = document.getElementById('login-countdown');
            var interval = setInterval(function() {
                countdown--;
                if (countdownEl) countdownEl.textContent = countdown;
                if (countdown <= 0) {
                    clearInterval(interval);
                    window.location.href = '<?php echo $loginRedirectUrl; ?>';
                }
            }, 1000);
        });
    </script>
    <?php endif; ?>
    
    <!-- Registration Success Toast -->
    <?php if ($showRegisteredMessage && !$loginSuccess): ?>
    <div id="register-success-toast" class="fixed top-6 right-6 z-[9999] toast-enter" style="max-width: 420px;">
        <div class="bg-white rounded-2xl shadow-2xl border-2 border-emerald-500 p-5">
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="h-12 w-12 rounded-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center shadow-lg">
                        <i data-lucide="party-popper" class="w-6 h-6 text-white"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h4 class="font-bold text-slate-900 text-lg">
                        <?php if (!empty($registeredName)): ?>
                            Welcome, <?php echo htmlspecialchars($registeredName); ?>!
                        <?php else: ?>
                            Registration Successful!
                        <?php endif; ?>
                    </h4>
                    <p class="text-sm text-slate-600 mt-1">
                        Your account has been created successfully.
                        <?php if (!empty($registeredEmail)): ?>
                            <br>A welcome email has been sent to <strong><?php echo htmlspecialchars($registeredEmail); ?></strong>
                        <?php endif; ?>
                    </p>
                    <p class="text-sm text-emerald-600 font-medium mt-2">Please sign in to continue.</p>
                </div>
                <button onclick="closeRegisterToast()" class="flex-shrink-0 text-slate-400 hover:text-slate-600 p-1 -mt-1 -mr-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
        </div>
    </div>
    <script>
        function closeRegisterToast() {
            var toast = document.getElementById('register-success-toast');
            if (toast) {
                toast.classList.remove('toast-enter');
                toast.classList.add('toast-exit');
                setTimeout(function() { toast.remove(); }, 400);
            }
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') lucide.createIcons();
            
            // Auto-dismiss after 10 seconds
            setTimeout(function() {
                closeRegisterToast();
            }, 10000);
        });
    </script>
    <?php endif; ?>
    
    <div class="flex min-h-screen">
        
        <!-- Completely redesigned Left Panel with powerful statement and animated counters -->
        <div class="hidden lg:flex lg:w-1/2 relative bg-gradient-to-br from-blue-950 via-blue-900 to-indigo-900 overflow-hidden">
            <!-- Animated Background Pattern -->
            <div class="absolute inset-0 opacity-5">
                <svg class="w-full h-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                    <defs>
                        <pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse">
                            <path d="M 10 0 L 0 0 0 10" fill="none" stroke="white" stroke-width="0.5"/>
                        </pattern>
                    </defs>
                    <rect width="100" height="100" fill="url(#grid)"/>
                </svg>
            </div>
            
            <!-- Floating decorative elements -->
            <div class="absolute top-20 left-10 w-64 h-64 bg-blue-500/10 rounded-full blur-3xl"></div>
            <div class="absolute bottom-20 right-10 w-80 h-80 bg-indigo-500/10 rounded-full blur-3xl"></div>
            
            <!-- Image Overlay with better opacity -->
            <div class="absolute inset-0">
                <!-- Using AvatarHelper slide URL instead of hardcoded path -->
                <img src="<?= $slideImageUrl ?>" 
                     alt="Namibian Teachers" 
                     class="w-full h-full object-cover opacity-20"
                     onerror="this.style.display='none'">
                <div class="absolute inset-0 bg-gradient-to-t from-blue-950/90 via-blue-900/50 to-transparent"></div>
            </div>
            
            <!-- Content -->
            <div class="relative z-10 flex flex-col justify-between p-10 xl:p-12 w-full">
                <!-- Use logo from AvatarHelper -->
                <div>
                    <a href="<?= BASE_PATH ?>/" class="inline-block">
                        <img src="<?= $logoUrl ?>" 
                             alt="<?= APP_NAME ?>" 
                             class="h-12 w-auto"
                             onerror="this.src='<?= BASE_PATH ?>/public/icon.svg'">
                    </a>
                </div>
                
                <!-- Hero Content with Powerful Statement -->
                <div class="text-white max-w-lg hero-text-animate">
                    <!-- Powerful Provocative Statement -->
                    <div class="mb-8">
                        <h1 class="text-3xl xl:text-4xl font-extrabold leading-tight mb-4 tracking-tight">
                            Teach Where Your Heart<br>
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-300 via-cyan-300 to-emerald-300">Feels at Ease.</span>
                        </h1>
                        <p class="text-lg xl:text-xl text-blue-100/90 leading-relaxed font-medium">
                            Thousands of Namibian teachers are already searching for their perfect match.
                        </p>
                    </div>
                    
                    <!-- Animated Statistics Counters -->
                    <div class="grid grid-cols-3 gap-3 mb-8">
                        <!-- Regions Counter -->
                        <div class="stat-counter stat-card-glow bg-white/10 backdrop-blur-md rounded-2xl p-4 border border-white/20 transition-all hover:bg-white/15 hover:scale-105 cursor-default">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="stat-icon-float w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center shadow-lg">
                                    <i data-lucide="map" class="w-4 h-4 text-white"></i>
                                </div>
                            </div>
                            <div class="counter-value text-2xl xl:text-3xl font-black">
                                <span class="counter-animate" data-target="14">0</span>
                            </div>
                            <div class="text-xs xl:text-sm text-blue-200 font-medium mt-1">Regions</div>
                        </div>
                        
                        <!-- Circuits Counter -->
                        <div class="stat-counter stat-card-glow bg-white/10 backdrop-blur-md rounded-2xl p-4 border border-white/20 transition-all hover:bg-white/15 hover:scale-105 cursor-default">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="stat-icon-float w-8 h-8 rounded-lg bg-gradient-to-br from-cyan-400 to-cyan-600 flex items-center justify-center shadow-lg" style="animation-delay: 0.5s;">
                                    <i data-lucide="git-branch" class="w-4 h-4 text-white"></i>
                                </div>
                            </div>
                            <div class="counter-value text-2xl xl:text-3xl font-black">
                                <span class="counter-animate" data-target="121">0</span>
                            </div>
                            <div class="text-xs xl:text-sm text-blue-200 font-medium mt-1">Circuits</div>
                        </div>
                        
                        <!-- Schools Counter -->
                        <div class="stat-counter stat-card-glow bg-white/10 backdrop-blur-md rounded-2xl p-4 border border-white/20 transition-all hover:bg-white/15 hover:scale-105 cursor-default">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="stat-icon-float w-8 h-8 rounded-lg bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center shadow-lg" style="animation-delay: 1s;">
                                    <i data-lucide="school" class="w-4 h-4 text-white"></i>
                                </div>
                            </div>
                            <div class="counter-value text-2xl xl:text-3xl font-black">
                                <span class="counter-animate" data-target="1875">0</span>
                            </div>
                            <div class="text-xs xl:text-sm text-blue-200 font-medium mt-1">Schools</div>
                        </div>
                    </div>
                    
                    <!-- Trust indicators -->
                    <div class="flex items-center gap-4 text-sm text-blue-200/80">
                        <div class="flex items-center gap-2">
                            <i data-lucide="shield-check" class="w-4 h-4 text-emerald-400"></i>
                            <span>Secure Platform</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="users" class="w-4 h-4 text-blue-400"></i>
                            <span>Verified Educators</span>
                        </div>
                    </div>
                </div>
                
                <!-- Footer -->
                <div class="text-blue-300/60 text-sm">
                    &copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.
                </div>
            </div>
        </div>
        
        <!-- Right Panel - Login Form -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-6 sm:p-8">
            <div class="w-full max-w-md">
                <!-- Mobile Logo -->
                <div class="lg:hidden text-center mb-8">
                    <!-- Use logo from AvatarHelper on mobile -->
                    <a href="<?= BASE_PATH ?>/" class="inline-block">
                        <img src="<?= $logoUrl ?>" alt="<?= APP_NAME ?>" class="h-12 mx-auto"
                             onerror="this.src='<?= BASE_PATH ?>/public/icon.svg'">
                    </a>
                </div>
                
                <div class="text-center mb-8">
                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">Welcome back</h2>
                    <p class="text-slate-500 mt-2">Sign in to continue to your dashboard</p>
                </div>
                
                <?php if (!empty($error)): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                    <span class="text-sm"><?= htmlspecialchars($error) ?></span>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="space-y-6">
                    <!-- CSRF token -->
                    <?php echo CSRF::input(); ?>
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Email Address</label>
                        <div class="relative">
                            <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400"></i>
                            <input type="email" name="email" required
                                   class="input-field w-full pl-12 pr-4 py-3.5 border border-slate-200 rounded-xl focus:border-blue-500 focus:ring-0 outline-none transition-all text-slate-900"
                                   placeholder="you@example.com"
                                   value="<?= htmlspecialchars($_POST['email'] ?? $registeredEmail ?? '') ?>">
                        </div>
                    </div>
                    
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-sm font-semibold text-slate-700">Password</label>
                            <a href="<?= BASE_PATH ?>/forgot-password" class="text-sm text-blue-600 hover:text-blue-700 font-medium">Forgot?</a>
                        </div>
                        <div class="relative">
                            <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400"></i>
                            <input type="password" name="password" id="password" required
                                   class="input-field w-full pl-12 pr-12 py-3.5 border border-slate-200 rounded-xl focus:border-blue-500 focus:ring-0 outline-none transition-all text-slate-900"
                                   placeholder="Enter your password">
                            <button type="button" onclick="togglePassword()" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                <i data-lucide="eye" id="eye-icon" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" id="remember" name="remember" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <label for="remember" class="ml-2 text-sm text-slate-600">Remember me for 30 days</label>
                    </div>
                    
                    <?php if ($showCaptcha && !$loginSuccess): ?>
                    <!-- Mathematical CAPTCHA Challenge (shown after registration or failed attempts) -->
                    <div class="rounded-xl p-4 border-2 border-blue-200 bg-gradient-to-br from-blue-50 to-sky-50">
                        <div class="flex items-center gap-2 mb-3">
                            <i data-lucide="shield" class="w-5 h-5 text-blue-600"></i>
                            <label class="text-sm font-semibold text-blue-900">Security Verification</label>
                            <?php if (isset($_SESSION['just_registered'])): ?>
                            <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full ml-auto">Post-Registration Check</span>
                            <?php else: ?>
                            <span class="text-xs bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full ml-auto">Additional Security</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-sm text-blue-800 font-medium mb-2"><?php echo htmlspecialchars($captchaQuestion); ?></p>
                        <div class="flex items-center gap-3">
                            <input type="number" name="captcha_answer" required
                                placeholder="Your answer" autocomplete="off"
                                class="flex-1 px-4 py-2.5 border border-blue-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-0 bg-white text-center text-lg font-bold">
                            <button type="button" onclick="window.location.href=window.location.pathname + window.location.search" title="Get a new question"
                                class="p-2.5 rounded-lg border border-blue-200 bg-white hover:bg-blue-50 transition-colors">
                                <i data-lucide="refresh-cw" class="w-5 h-5 text-blue-600"></i>
                            </button>
                        </div>
                        <p class="text-xs text-blue-500 mt-2">Solve this problem to verify you are human.</p>
                    </div>
                    <?php endif; ?>
                    
                    <button type="submit" class="w-full py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl transition-all shadow-lg shadow-blue-500/25 hover:shadow-blue-500/40 flex items-center justify-center gap-2">
                        <span>Sign In</span>
                        <i data-lucide="arrow-right" class="w-5 h-5"></i>
                    </button>
                </form>
                
                <div class="mt-8 text-center">
                    <p class="text-slate-600">
                        Don't have an account?
                        <a href="<?= BASE_PATH ?>/register" class="text-blue-600 hover:text-blue-700 font-semibold ml-1">Create one</a>
                    </p>
                </div>
                
                <!-- Mobile trust indicators -->
                <div class="lg:hidden mt-8 pt-6 border-t border-slate-200">
                    <div class="flex items-center justify-center gap-6 text-xs text-slate-500">
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="shield-check" class="w-4 h-4 text-emerald-500"></i>
                            <span>Secure</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="lock" class="w-4 h-4 text-blue-500"></i>
                            <span>Encrypted</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-500"></i>
                            <span>Verified</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') lucide.createIcons();
            
            // Animated counter
            document.querySelectorAll('.counter-animate').forEach(counter => {
                const target = parseInt(counter.getAttribute('data-target'));
                const duration = 2000;
                const step = target / (duration / 16);
                let current = 0;
                
                const timer = setInterval(() => {
                    current += step;
                    if (current >= target) {
                        // Format number with K for thousands
                        if (target >= 1000) {
                            counter.textContent = (target / 1000).toFixed(1).replace('.0', '') + 'K';
                        } else {
                            counter.textContent = target.toLocaleString();
                        }
                        clearInterval(timer);
                    } else {
                        // Format number with K for thousands
                        if (Math.floor(current) >= 1000) {
                            counter.textContent = (Math.floor(current) / 1000).toFixed(1).replace('.0', '') + 'K';
                        } else {
                            counter.textContent = Math.floor(current).toLocaleString();
                        }
                    }
                }, 16);
            });
        });
        
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('eye-icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.setAttribute('data-lucide', 'eye-off');
            } else {
                input.type = 'password';
                icon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }
    </script>
</body>
</html>
