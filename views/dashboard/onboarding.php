<?php
/**
 * Modern Celebratory Onboarding Experience
 * With animated icons, wow-factor animations, and premium UX
 * FIXED - Added Toast display support
 */

$debugLogFile = __DIR__ . '/../../logs/debug_trace.log';
@file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: File loaded\n", FILE_APPEND);

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Starting initialization\n", FILE_APPEND);
    
    if (!defined('CONFIG_LOADED')) {
        @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Loading config.php\n", FILE_APPEND);
        require_once __DIR__ . '/../../config.php';
    }
    
    if (!class_exists('Auth')) {
        @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Loading Auth.php\n", FILE_APPEND);
        require_once __DIR__ . '/../../includes/Auth.php';
    }
    
    if (!class_exists('Toast')) {
        require_once __DIR__ . '/../../includes/Toast.php';
    }
    
    if (!class_exists('RoleHelper')) {
        require_once __DIR__ . '/../../includes/RoleHelper.php';
    }

    // Ensure session is started
    if (session_status() === PHP_SESSION_NONE) {
        @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Starting session\n", FILE_APPEND);
        session_start();
    }
    
    @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Session ID = " . session_id() . "\n", FILE_APPEND);
    @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: user_id = " . ($_SESSION['user_id'] ?? 'NOT SET') . "\n", FILE_APPEND);

    $pdo = $GLOBALS['pdo'] ?? null;
    
    @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: PDO available = " . ($pdo ? 'YES' : 'NO') . "\n", FILE_APPEND);
    
    if (!$pdo) {
        throw new Exception("Database connection not available");
    }

    @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Auth::check() = " . (Auth::check() ? 'TRUE' : 'FALSE') . "\n", FILE_APPEND);

    if (!Auth::check()) {
        @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: User not logged in, redirecting to login\n", FILE_APPEND);
        header('Location: ' . BASE_PATH . '/login');
        exit;
    }

    $user = Auth::user();
    @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: User loaded = " . json_encode($user) . "\n", FILE_APPEND);

    // Check if user data is valid
    if (!$user || empty($user['id'])) {
        @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Invalid user data, destroying session\n", FILE_APPEND);
        session_destroy();
        header('Location: ' . BASE_PATH . '/login?error=session_expired');
        exit;
    }

    if (!empty($user['onboarding_completed']) && $user['onboarding_completed'] == 1) {
        @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Onboarding already completed, redirecting to dashboard\n", FILE_APPEND);
        header('Location: ' . BASE_PATH . '/dashboard');
        exit;
    }

    $regions = [];
    $circuits = [];
    $schools = [];

    try {
        @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Loading SchoolService\n", FILE_APPEND);
        
        if (!class_exists('SchoolService')) {
            require_once __DIR__ . '/../../includes/SchoolService.php';
        }
        
        @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Creating SchoolService instance\n", FILE_APPEND);
        $schoolService = new SchoolService($pdo);
        
        @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Getting regions\n", FILE_APPEND);
        $regions = $schoolService->getAllRegions() ?: [];
        
        @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Regions count = " . count($regions) . "\n", FILE_APPEND);
        
        // Only get circuits and schools if we have regions
        if (!empty($regions)) {
            $circuits = $schoolService->getAllCircuits() ?: [];
            $schools = $schoolService->getAllSchools() ?: [];
        }
        
        @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Circuits = " . count($circuits) . ", Schools = " . count($schools) . "\n", FILE_APPEND);
        
    } catch (Exception $e) {
        @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: SchoolService error: " . $e->getMessage() . "\n", FILE_APPEND);
        error_log("SchoolService error in onboarding: " . $e->getMessage());
        // Continue with empty arrays - the page will still load
    }

    $pageTitle = "Complete Your Profile";
    @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " ONBOARDING: Initialization complete, rendering page\n", FILE_APPEND);

} catch (Throwable $mainError) {
    $errorMessage = "ONBOARDING FATAL ERROR: " . $mainError->getMessage();
    $errorMessage .= " | File: " . $mainError->getFile();
    $errorMessage .= " | Line: " . $mainError->getLine();
    $errorMessage .= " | Trace: " . $mainError->getTraceAsString();
    
    @file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " " . $errorMessage . "\n", FILE_APPEND);
    error_log($errorMessage);
    
    if (defined('APP_ENV') && APP_ENV === 'development') {
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Onboarding Error - iTransfer</title>
            <script src="https://cdn.tailwindcss.com"></script>
        </head>
        <body class="bg-gray-50">
            <div class="min-h-screen flex items-center justify-center p-4">
                <div class="max-w-2xl w-full bg-white rounded-lg shadow-lg p-8">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="bg-red-100 p-3 rounded-full">
                            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <h1 class="text-2xl font-bold text-gray-900">Onboarding Error</h1>
                    </div>
                    <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                        <pre class="text-sm text-red-800 whitespace-pre-wrap font-mono"><?= htmlspecialchars($errorMessage) ?></pre>
                    </div>
                    <div class="mt-6 flex gap-3">
                        <a href="<?= BASE_PATH ?>/dashboard" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Go to Dashboard
                        </a>
                        <a href="<?= BASE_PATH ?>/login" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
    
    // Redirect to login with error instead of showing 500
    header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '') . '/login?error=onboarding_failed');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - <?= defined('APP_NAME') ? APP_NAME : 'iTransfer' ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        
        /* Animated Gradient Background */
        .onboarding-bg {
            background: linear-gradient(-45deg, #667eea, #764ba2, #6B73FF, #000DFF);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
        }
        
        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        /* Floating Particles */
        .particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            pointer-events: none;
            z-index: 0;
        }
        
        .particle {
            position: absolute;
            width: 10px;
            height: 10px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            animation: float 20s infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100vh) rotate(720deg); opacity: 0; }
        }
        
        /* Glass Card Effect */
        .glass-card {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.3);
        }
        
        /* Step Container Animation */
        .step-container {
            display: none;
            opacity: 0;
            transform: translateY(20px);
        }
        
        .step-container.active {
            display: flex;
            animation: slideIn 0.5s ease forwards;
        }
        
        @keyframes slideIn {
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Chip Selection Animation */
        .chip {
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            user-select: none;
        }
        
        .chip:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .chip.selected {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: transparent;
            transform: scale(1.05);
            box-shadow: 0 4px 20px rgba(102, 126, 234, 0.4);
        }
        
        .chip.selected::after {
            content: '✓';
            margin-left: 6px;
            font-weight: bold;
        }
        
        /* Icon Animations */
        .icon-bounce {
            animation: iconBounce 2s ease-in-out infinite;
        }
        
        @keyframes iconBounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .icon-pulse {
            animation: iconPulse 2s ease-in-out infinite;
        }
        
        @keyframes iconPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        
        .icon-rotate {
            animation: iconRotate 3s linear infinite;
        }
        
        @keyframes iconRotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        /* Success Celebration */
        .celebration-card {
            animation: celebrationPop 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }
        
        @keyframes celebrationPop {
            0% { transform: scale(0.5); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        
        /* Progress Bar Glow */
        .progress-glow {
            box-shadow: 0 0 20px rgba(255,255,255,0.5);
        }
        
        /* Custom Input Styling */
        .custom-input {
            transition: all 0.3s ease;
        }
        
        .custom-input:focus {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(102, 126, 234, 0.2);
        }
        
        /* Button Hover Effects */
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 40px rgba(102, 126, 234, 0.4);
        }
        
        /* Sparkle Effect */
        .sparkle {
            position: absolute;
            width: 10px;
            height: 10px;
            background: white;
            border-radius: 50%;
            animation: sparkle 1.5s ease-in-out infinite;
        }
        
        @keyframes sparkle {
            0%, 100% { opacity: 0; transform: scale(0); }
            50% { opacity: 1; transform: scale(1); }
        }
        
        /* Toast animation styles */
        @keyframes slideInRight {
            from { transform: translateX(450px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(450px); opacity: 0; }
        }
        .toast-enter { animation: slideInRight 0.5s ease-out; }
        .toast-exit { animation: slideOutRight 0.5s ease-in; }

        /* Phase card styling */
        .phase-card.selected {
            border-color: #6366F1 !important; /* Indigo-500 */
            background-color: #eef2ff !important; /* Indigo-50 */
        }
        
        /* Phase checkbox card styling */
        .phase-checkbox-card.selected {
            border-color: #6366F1 !important; /* Indigo-500 */
            background-color: #eef2ff !important; /* Indigo-50 */
        }

        /* Animation for dynamically added sections */
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-slideIn {
            animation: slideIn 0.5s ease-out forwards;
        }
    </style>
</head>
<body class="onboarding-bg">
    <!-- Include Toast partial for registration success message -->
    <?php require_once __DIR__ . '/../partials/toast.php'; ?>
    
    <!-- Floating Particles -->
    <div class="particles" id="particles"></div>
    
    <div class="container mx-auto px-4 relative z-10">
        <!-- Progress Bar -->
        <div class="pt-8 pb-4">
            <div class="max-w-2xl mx-auto">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 bg-white/20 rounded-full flex items-center justify-center">
                            <i data-lucide="sparkles" class="w-4 h-4 text-white icon-pulse"></i>
                        </div>
                        <!-- Make total steps dynamic based on user role -->
                        <span class="text-white/90 text-sm font-bold">Step <span id="currentStepNum">1</span> of <span id="totalSteps">4</span></span>
                    </div>
                    <span class="text-white/90 text-sm font-bold"><span id="progressPercent">25</span>% Complete</span>
                </div>
                <div class="h-3 bg-white/20 rounded-full overflow-hidden progress-glow">
                    <div id="progressBar" class="h-full bg-gradient-to-r from-yellow-400 via-pink-500 to-purple-500 rounded-full transition-all duration-700 ease-out" style="width: 25%"></div>
                </div>
            </div>
        </div>

        <!-- STEP 1: Welcome -->
        <div id="step-1" class="step-container active min-h-[80vh] flex-col items-center justify-center p-4 py-12">
            <div class="max-w-2xl w-full glass-card p-8 md:p-12 rounded-[2rem] shadow-2xl mx-auto text-center relative overflow-hidden">
                <!-- Decorative Elements -->
                <div class="absolute top-0 left-0 w-32 h-32 bg-gradient-to-br from-purple-400/20 to-transparent rounded-full -translate-x-1/2 -translate-y-1/2"></div>
                <div class="absolute bottom-0 right-0 w-40 h-40 bg-gradient-to-tl from-blue-400/20 to-transparent rounded-full translate-x-1/2 translate-y-1/2"></div>
                
                <!-- Welcome Icon with Animation -->
                <div class="relative inline-block mb-6">
                    <div class="w-24 h-24 bg-gradient-to-br from-purple-500 to-indigo-600 rounded-3xl flex items-center justify-center mx-auto shadow-xl icon-bounce">
                        <i data-lucide="party-popper" class="w-12 h-12 text-white"></i>
                    </div>
                    <!-- Sparkles -->
                    <div class="sparkle" style="top: -5px; right: -5px; animation-delay: 0s;"></div>
                    <div class="sparkle" style="top: 10px; right: -15px; animation-delay: 0.3s;"></div>
                    <div class="sparkle" style="bottom: 0; right: -10px; animation-delay: 0.6s;"></div>
                </div>
                
                <h1 class="text-3xl md:text-5xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-purple-600 to-indigo-600 mb-4">
                    Welcome, <?= htmlspecialchars($user['name'] ?? 'Teacher') ?>! 🎉
                </h1>
                <p class="text-slate-500 text-lg mb-8 max-w-md mx-auto">
                    You're just a few steps away from finding your perfect transfer match. Let's set up your profile!
                </p>
                
                <!-- Features Preview -->
                <div class="grid grid-cols-3 gap-4 mb-8 max-w-lg mx-auto">
                    <div class="text-center p-3 rounded-xl bg-purple-50">
                        <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                            <i data-lucide="zap" class="w-5 h-5 text-purple-600"></i>
                        </div>
                        <span class="text-xs font-medium text-purple-700">Smart Matching</span>
                    </div>
                    <div class="text-center p-3 rounded-xl bg-blue-50">
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                            <i data-lucide="shield-check" class="w-5 h-5 text-blue-600"></i>
                        </div>
                        <span class="text-xs font-medium text-blue-700">Verified Users</span>
                    </div>
                    <div class="text-center p-3 rounded-xl bg-green-50">
                        <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                            <i data-lucide="users" class="w-5 h-5 text-green-600"></i>
                        </div>
                        <span class="text-xs font-medium text-green-700">5000+ Teachers</span>
                    </div>
                </div>
                
                <button onclick="goToStep(2)" class="w-full md:w-auto px-10 py-4 btn-primary text-white rounded-2xl font-bold text-lg shadow-xl flex items-center justify-center gap-3 mx-auto group">
                    Let's Go!
                    <i data-lucide="arrow-right" class="w-5 h-5 group-hover:translate-x-1 transition-transform"></i>
                </button>
            </div>
        </div>

        <!-- STEP 2: Current Position -->
        <div id="step-2" class="step-container min-h-[80vh] flex-col items-center justify-center p-4 py-12">
            <div class="max-w-4xl w-full glass-card p-6 md:p-12 rounded-[2rem] shadow-2xl mx-auto">
                <div class="text-center mb-8">
                    <div class="w-20 h-20 bg-gradient-to-br from-emerald-400 to-teal-600 rounded-3xl flex items-center justify-center mx-auto mb-4 shadow-xl icon-pulse">
                        <i data-lucide="map-pin" class="w-10 h-10 text-white"></i>
                    </div>
                    <h2 class="text-2xl md:text-4xl font-extrabold text-slate-900 mb-3">Where are you currently? 📍</h2>
                    <p class="text-slate-500 text-lg">Tell us about your current school and position.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-3xl mx-auto">
                    <!-- Current Region -->
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm font-bold text-slate-700">
                            <i data-lucide="map" class="w-4 h-4 text-emerald-500"></i>
                            Current Region *
                        </label>
                        <select name="current_region_id" id="current_region_id" required class="custom-input w-full h-14 px-4 rounded-xl border-2 border-slate-200 bg-white focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all outline-none text-base">
                            <option value="">Select your region...</option>
                            <?php foreach ($regions as $region): ?>
                            <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                            <?php endforeach; ?>
                            <?php if (empty($regions)): ?>
                            <option value="" disabled>No regions available - contact admin</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <!-- Current Circuit -->
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm font-bold text-slate-700">
                            <i data-lucide="git-branch" class="w-4 h-4 text-emerald-500"></i>
                            Current Circuit *
                        </label>
                        <select name="current_circuit_id" id="current_circuit_id" required class="custom-input w-full h-14 px-4 rounded-xl border-2 border-slate-200 bg-white focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all outline-none text-base">
                            <option value="">Select region first...</option>
                        </select>
                        <div id="custom_circuit_wrapper" class="hidden mt-2">
                            <div class="flex gap-2">
                                <input type="text" id="custom_circuit_name" placeholder="Enter circuit name..." class="flex-1 h-12 px-4 rounded-xl border-2 border-emerald-300 bg-emerald-50 focus:border-emerald-500 outline-none">
                                <button type="button" onclick="addNewCircuit()" class="px-4 py-2 bg-emerald-600 text-white rounded-xl font-bold hover:bg-emerald-700 transition-colors">
                                    <i data-lucide="plus" class="w-5 h-5"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Current School -->
                    <div class="md:col-span-2 space-y-2">
                        <label class="flex items-center gap-2 text-sm font-bold text-slate-700">
                            <i data-lucide="school" class="w-4 h-4 text-emerald-500"></i>
                            Current School *
                        </label>
                        <select name="current_school_id" id="current_school_id" required class="custom-input w-full h-14 px-4 rounded-xl border-2 border-slate-200 bg-white focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all outline-none text-base">
                            <option value="">Select circuit first...</option>
                        </select>
                        <div id="custom_school_wrapper" class="hidden mt-2">
                            <div class="flex gap-2">
                                <input type="text" id="custom_school_name" placeholder="Enter school name..." class="flex-1 h-12 px-4 rounded-xl border-2 border-blue-300 bg-blue-50 focus:border-blue-500 outline-none">
                                <button type="button" onclick="addNewSchool()" class="px-4 py-2 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 transition-colors">
                                    <i data-lucide="plus" class="w-5 h-5"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Replaced Employer Code with Years of Experience -->
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm font-bold text-slate-700">
                            <i data-lucide="briefcase" class="w-4 h-4 text-emerald-500"></i>
                            Years of Experience *
                        </label>
                        <input 
                            type="number" 
                            name="years_experience" 
                            id="years_experience" 
                            min="0" 
                            max="50" 
                            placeholder="e.g., 5" 
                            required
                            class="custom-input w-full h-14 px-4 rounded-xl border-2 border-slate-200 bg-white focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all outline-none text-base"
                        >
                        <p class="text-xs text-slate-400">How many years have you been teaching?</p>
                    </div>

                    <!-- Qualification -->
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm font-bold text-slate-700">
                            <i data-lucide="graduation-cap" class="w-4 h-4 text-slate-400"></i>
                            Highest Qualification
                        </label>
                        <select name="qualification" id="qualification" class="custom-input w-full h-14 px-4 rounded-xl border-2 border-slate-200 bg-white focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all outline-none text-base">
                            <option value="">Select qualification...</option>
                            <option value="Certificate">Certificate</option>
                            <option value="Diploma">Diploma</option>
                            <option value="Advanced Diploma">Advanced Diploma</option>
                            <option value="Bachelor's Degree">Bachelor's Degree</option>
                            <option value="Honours Degree">Honours Degree</option>
                            <option value="Master's Degree">Master's Degree</option>
                            <option value="Doctorate">Doctorate (PhD)</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-between mt-10 max-w-3xl mx-auto">
                    <button onclick="goToStep(1)" class="px-6 py-3 border-2 border-slate-300 text-slate-600 rounded-xl font-bold hover:bg-slate-50 transition-all flex items-center gap-2">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i> Back
                    </button>
                    <button onclick="saveAndNext(2, 3)" class="px-8 py-3 btn-primary text-white rounded-xl font-bold shadow-lg flex items-center gap-2">
                        Continue <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- STEP 3: Teaching Phase & Subjects -->
        <div id="step-3" class="step-container min-h-[80vh] flex-col items-center justify-center p-4 py-12">
            <div class="max-w-4xl w-full glass-card p-6 md:p-12 rounded-[2rem] shadow-2xl mx-auto">
                <div class="text-center mb-8">
                    <div class="w-20 h-20 bg-gradient-to-br from-violet-500 to-purple-600 rounded-3xl flex items-center justify-center mx-auto mb-4 shadow-xl icon-bounce">
                        <i data-lucide="book-open" class="w-10 h-10 text-white"></i>
                    </div>
                    <h2 class="text-2xl md:text-4xl font-extrabold text-slate-900 mb-3">Teaching Information</h2>
                    <p class="text-slate-500 text-lg">Select your teaching phase and subjects</p>
                </div>

                <!-- Multi-phase teaching selection - replacing single radio buttons with checkboxes -->
                <div class="mb-6">
                    <label class="flex items-center gap-2 text-sm font-bold text-slate-700 mb-4">
                        <i data-lucide="graduation-cap" class="w-4 h-4 text-indigo-500"></i>
                        Teaching Phases * 
                        <span class="text-xs text-slate-400 font-normal">(select all that apply)</span>
                    </label>
                    <p class="text-sm text-slate-500 mb-4">Select all phases you can teach. The first one will be your primary phase.</p>
                    
                    <!-- Phase checkboxes -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div class="phase-checkbox-card p-4 border-2 border-slate-200 rounded-xl cursor-pointer hover:border-indigo-400 transition-all bg-white" data-value="Junior Primary">
                            <div class="flex items-start gap-3">
                                <input type="checkbox" class="phase-checkbox mt-1 w-5 h-5 text-indigo-600 rounded" data-phase="Junior Primary">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                            <i data-lucide="baby" class="w-4 h-4 text-blue-600"></i>
                                        </div>
                                        <div class="font-bold text-slate-900">Junior Primary</div>
                                    </div>
                                    <div class="text-xs text-slate-500">Grades R-3</div>
                                </div>
                            </div>
                        </div>
                        <div class="phase-checkbox-card p-4 border-2 border-slate-200 rounded-xl cursor-pointer hover:border-indigo-400 transition-all bg-white" data-value="Upper Primary">
                            <div class="flex items-start gap-3">
                                <input type="checkbox" class="phase-checkbox mt-1 w-5 h-5 text-indigo-600 rounded" data-phase="Upper Primary">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                            <i data-lucide="book-open" class="w-4 h-4 text-green-600"></i>
                                        </div>
                                        <div class="font-bold text-slate-900">Upper Primary</div>
                                    </div>
                                    <div class="text-xs text-slate-500">Grades 4-7</div>
                                </div>
                            </div>
                        </div>
                        <div class="phase-checkbox-card p-4 border-2 border-slate-200 rounded-xl cursor-pointer hover:border-indigo-400 transition-all bg-white" data-value="Junior Secondary">
                            <div class="flex items-start gap-3">
                                <input type="checkbox" class="phase-checkbox mt-1 w-5 h-5 text-indigo-600 rounded" data-phase="Junior Secondary">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                            <i data-lucide="graduation-cap" class="w-4 h-4 text-purple-600"></i>
                                        </div>
                                        <div class="font-bold text-slate-900">Junior Secondary</div>
                                    </div>
                                    <div class="text-xs text-slate-500">Grades 8-10</div>
                                </div>
                            </div>
                        </div>
                        <div class="phase-checkbox-card p-4 border-2 border-slate-200 rounded-xl cursor-pointer hover:border-indigo-400 transition-all bg-white" data-value="Senior Secondary">
                            <div class="flex items-start gap-3">
                                <input type="checkbox" class="phase-checkbox mt-1 w-5 h-5 text-indigo-600 rounded" data-phase="Senior Secondary">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                            <i data-lucide="award" class="w-4 h-4 text-orange-600"></i>
                                        </div>
                                        <div class="font-bold text-slate-900">Senior Secondary</div>
                                    </div>
                                    <div class="text-xs text-slate-500">Grades 11-12</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Dynamic phase sections container -->
                    <div id="phaseSectionsContainer" class="space-y-6">
                        <!-- Phase sections will be dynamically added here -->
                    </div>
                    
                    <input type="hidden" name="teaching_phases" id="teaching_phases_hidden">
                    <input type="hidden" name="primary_teaching_phase" id="primary_teaching_phase_hidden">
                </div>

                <div class="flex justify-between mt-10">
                    <button onclick="goToStep(2)" class="px-6 py-3 border-2 border-slate-300 text-slate-600 rounded-xl font-bold hover:bg-slate-50 transition-all flex items-center gap-2">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i> Back
                    </button>
                    <button onclick="saveAndNext(3, 4)" class="px-8 py-3 btn-primary text-white rounded-xl font-bold shadow-lg flex items-center gap-2">
                        Continue <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- STEP 4: Review & Complete -->
        <div id="step-4" class="step-container min-h-[80vh] flex-col items-center justify-center p-4 py-12">
            <div class="max-w-3xl w-full glass-card p-6 md:p-12 rounded-[2rem] shadow-2xl mx-auto">
                <div class="text-center mb-8">
                    <div class="w-20 h-20 bg-gradient-to-br from-pink-500 to-rose-500 rounded-3xl flex items-center justify-center mx-auto mb-4 shadow-xl icon-bounce">
                        <i data-lucide="camera" class="w-10 h-10 text-white"></i>
                    </div>
                    <h2 class="text-2xl md:text-4xl font-extrabold text-slate-900 mb-3">Almost there! 📸</h2>
                    <p class="text-slate-500 text-lg">Review your details and add a profile photo and bio.</p>
                </div>

                <div class="space-y-6 max-w-xl mx-auto">
                    <!-- Profile Picture Upload -->
                    <div class="text-center">
                        <div class="relative inline-block">
                            <div id="avatar-preview" class="w-32 h-32 rounded-full bg-gradient-to-br from-pink-100 to-rose-100 flex items-center justify-center mx-auto border-4 border-white shadow-xl overflow-hidden">
                                <i data-lucide="user" class="w-16 h-16 text-pink-300"></i>
                            </div>
                            <label for="profile_picture" class="absolute bottom-0 right-0 w-10 h-10 bg-pink-500 rounded-full flex items-center justify-center cursor-pointer hover:bg-pink-600 transition-colors shadow-lg">
                                <i data-lucide="camera" class="w-5 h-5 text-white"></i>
                            </label>
                            <input type="file" id="profile_picture" name="profile_picture" accept="image/*" class="hidden" onchange="previewImage(this)">
                        </div>
                        <p class="text-sm text-slate-500 mt-3">Click the camera to upload your photo</p>
                    </div>

                    <!-- Bio -->
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm font-bold text-slate-700">
                            <i data-lucide="pen-line" class="w-4 h-4 text-pink-500"></i>
                            Short Bio
                        </label>
                        <textarea name="bio" id="bio" rows="4" placeholder="Tell others a bit about yourself, your teaching philosophy, or why you're looking for a transfer..." class="custom-input w-full px-4 py-3 rounded-xl border-2 border-slate-200 bg-white focus:border-pink-500 focus:ring-4 focus:ring-pink-100 transition-all outline-none resize-none"></textarea>
                        <p class="text-xs text-slate-400">This will be visible on your public profile</p>
                    </div>
                </div>

                <div class="flex justify-between mt-10 max-w-xl mx-auto">
                    <!-- Dynamic back button that skips step 3 for secretaries -->
                    <button onclick="goToPreviousStep(4)" class="px-6 py-3 border-2 border-slate-300 text-slate-600 rounded-xl font-bold hover:bg-slate-50 transition-all flex items-center gap-2">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i> Back
                    </button>
                    <button onclick="saveAndNext(4, 5)" class="px-8 py-3 btn-primary text-white rounded-xl font-bold shadow-lg flex items-center gap-2">
                        Complete Setup <i data-lucide="check" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- STEP 5: Success / Celebration -->
        <div id="step-5" class="step-container min-h-[80vh] flex-col items-center justify-center p-4 py-12">
            <div class="max-w-2xl w-full glass-card celebration-card p-8 md:p-12 rounded-[2rem] shadow-2xl mx-auto text-center relative overflow-hidden">
                <!-- Celebration Background -->
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-gradient-to-r from-green-200/30 via-emerald-200/30 to-teal-200/30 rounded-full blur-3xl animate-pulse"></div>
                </div>
                
                <div class="relative z-10">
                    <!-- Updated success icon with animation -->
                    <div class="w-28 h-28 bg-gradient-to-br from-green-400 to-emerald-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-2xl animate-bounce">
                        <i data-lucide="check" class="w-14 h-14 text-white"></i>
                    </div>
                    
                    <!-- Updated heading to clarify profile creation -->
                    <h1 class="text-3xl md:text-5xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-green-600 to-emerald-600 mb-4">
                        Profile Created Successfully!
                    </h1>
                    <p class="text-slate-600 text-lg mb-6 max-w-md mx-auto font-medium">
                        Congratulations! Your profile setup is now complete.
                    </p>
                    
                    <!-- Added important next steps alert box -->
                    <div class="mb-8 max-w-lg mx-auto">
                        <div class="bg-gradient-to-r from-orange-50 to-amber-50 border-2 border-orange-200 rounded-2xl p-6 shadow-lg animate-pulse">
                            <div class="flex items-start gap-3 mb-4">
                                <div class="w-10 h-10 bg-orange-500 rounded-full flex items-center justify-center flex-shrink-0 animate-bounce">
                                    <i data-lucide="alert-circle" class="w-6 h-6 text-white"></i>
                                </div>
                                <div class="text-left">
                                    <h3 class="text-lg font-bold text-orange-900 mb-2">Important - Next Steps</h3>
                                    <div class="space-y-2 text-sm text-orange-800">
                                        <div class="flex items-center gap-2">
                                            <i data-lucide="check-circle" class="w-4 h-4 text-green-600 flex-shrink-0"></i>
                                            <span class="font-semibold">Your profile is complete</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <i data-lucide="x-circle" class="w-4 h-4 text-red-600 flex-shrink-0"></i>
                                            <span class="font-semibold">Transfer request NOT created yet</span>
                                        </div>
                                        <div class="flex items-start gap-2 mt-3 pt-3 border-t border-orange-200">
                                            <i data-lucide="arrow-right-circle" class="w-5 h-5 text-orange-600 flex-shrink-0 mt-0.5"></i>
                                            <span class="font-bold text-orange-900">Next: Go to dashboard to create your FIRST transfer request</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Added progress indicator showing profile complete and transfer request next -->
                    <div class="mb-6 max-w-md mx-auto">
                        <div class="flex items-center justify-center gap-4 p-4 bg-white/80 rounded-xl border border-slate-200 shadow-sm">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
                                    <i data-lucide="check" class="w-5 h-5 text-white"></i>
                                </div>
                                <span class="font-semibold text-green-700">Profile</span>
                            </div>
                            <div class="w-12 h-0.5 bg-gradient-to-r from-green-500 to-orange-500"></div>
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 bg-orange-500 rounded-full flex items-center justify-center animate-pulse">
                                    <i data-lucide="arrow-right" class="w-5 h-5 text-white"></i>
                                </div>
                                <span class="font-semibold text-orange-700">Transfer Request</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Stats Preview -->
                    <div class="grid grid-cols-3 gap-4 mb-8 max-w-md mx-auto">
                        <div class="p-4 rounded-xl bg-green-50 border border-green-100">
                            <div class="text-2xl font-bold text-green-600">100%</div>
                            <div class="text-xs text-green-600/70">Profile Complete</div>
                        </div>
                        <div class="p-4 rounded-xl bg-blue-50 border border-blue-100">
                            <div class="text-2xl font-bold text-blue-600">Active</div>
                            <div class="text-xs text-blue-600/70">Account Status</div>
                        </div>
                        <div class="p-4 rounded-xl bg-purple-50 border border-purple-100">
                            <div class="text-2xl font-bold text-purple-600">Ready</div>
                            <div class="text-xs text-purple-600/70">To Match</div>
                        </div>
                    </div>
                    
                    <!-- Enhanced button with clearer call-to-action and pulsing animation -->
                    <a href="<?= BASE_PATH ?>/dashboard/create-request?required=1" class="inline-flex items-center gap-3 px-10 py-5 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white rounded-2xl font-bold text-lg shadow-2xl group transition-all duration-300 transform hover:scale-105 animate-pulse">
                        <i data-lucide="plus-circle" class="w-6 h-6"></i>
                        Create My First Transfer Request
                        <i data-lucide="arrow-right" class="w-6 h-6 group-hover:translate-x-2 transition-transform duration-300"></i>
                    </a>
                    
                    <!-- Added subtle reminder text below button -->
                    <p class="mt-4 text-sm text-slate-500 italic">
                        Please create your first transfer request to complete your registration
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        const BASE_PATH = '<?= BASE_PATH ?>';
        const userRole = '<?= $user['role'] ?? 'teacher' ?>';
        // Non-teaching roles skip subject/phase selection (secretary, matrons, cleaner, clerk)
        const isNonTeachingRole = <?= RoleHelper::isNonTeachingRole($user['role'] ?? 'teacher') ? 'true' : 'false' ?>;
        // Backward compatibility alias
        const isSecretary = isNonTeachingRole;
        
        const allCircuits = <?= json_encode($circuits ?? []) ?>;
        const allSchools = <?= json_encode($schools ?? []) ?>;
        const allRegions = <?= json_encode($regions ?? []) ?>;
        
        // The total number of steps is now 4 (Welcome, Current Position, Teaching Info, Review/Complete), plus the final celebration page (Step 5)
        // Non-teaching roles (secretary, matrons, cleaner, clerk) skip Step 3 (Teaching Info)
        const totalStepsCount = isNonTeachingRole ? 3 : 4;
        document.getElementById('totalSteps').textContent = totalStepsCount;
        
        let currentStep = 1;
        let selectedPhases = []; // Array of phase names
        let phaseData = {}; // Object with phase as key, {subjects: [], grades: []} as value
        let primaryPhase = null;
        
        // Create floating particles
        function createParticles() {
            const container = document.getElementById('particles');
            if (!container) return; // Ensure container exists
            for (let i = 0; i < 30; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.animationDelay = Math.random() * 20 + 's';
                particle.style.animationDuration = (15 + Math.random() * 10) + 's';
                container.appendChild(particle);
            }
        }
        createParticles();
        
        // Initialize Lucide Icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        function goToStep(step) {
            // Skip step 3 (subjects/grades) for secretaries if moving forward from step 2
            if (isSecretary && step === 3 && currentStep < 3) {
                step = 4; // Skip to step 4 (Review & Complete)
            }
            // Skip step 3 if moving backward from step 4
            if (isSecretary && step === 3 && currentStep > 3) {
                 step = 2; // Go back to step 2 (Current Position)
            }
            
            document.querySelectorAll('.step-container').forEach(el => {
                el.classList.remove('active');
            });
            const nextStepElement = document.getElementById(`step-${step}`);
            if (nextStepElement) {
                nextStepElement.classList.add('active');
            }
            currentStep = step;
            
            // Adjust percentage calculation for secretaries and total steps
            const actualStepNumber = isSecretary && step >= 4 ? step - 1 : step; // Step 3 is skipped for secretaries, so step 4 becomes the 3rd actual step
            const percent = Math.round((actualStepNumber / totalStepsCount) * 100);
            
            if(document.getElementById('currentStepNum')) document.getElementById('currentStepNum').textContent = actualStepNumber;
            if(document.getElementById('totalSteps')) document.getElementById('totalSteps').textContent = totalStepsCount; // This is already set correctly
            if(document.getElementById('progressPercent')) document.getElementById('progressPercent').textContent = percent;
            if(document.getElementById('progressBar')) document.getElementById('progressBar').style.width = percent + '%';
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            
            // Celebration confetti on final step (step 5)
            if (step === 5) {
                setTimeout(() => {
                    confetti({
                        particleCount: 100,
                        spread: 70,
                        origin: { y: 0.6 }
                    });
                }, 300);
                setTimeout(() => {
                    confetti({
                        particleCount: 50,
                        angle: 60,
                        spread: 55,
                        origin: { x: 0 }
                    });
                }, 500);
                setTimeout(() => {
                    confetti({
                        particleCount: 50,
                        angle: 120,
                        spread: 55,
                        origin: { x: 1 }
                    });
                }, 700);
            }
        }
        
        function goToPreviousStep(currentStepNum) {
            // Adjust step skipping logic for secretaries
            if (isSecretary) {
                if (currentStepNum === 4) { // If moving back from step 4 (Review/Complete)
                    goToStep(2); // Go back to step 2 (Current Position)
                } else if (currentStepNum === 3) { // If moving back from step 3 (Teaching Info - only for non-secretaries)
                    goToStep(2);
                } else {
                    goToStep(currentStepNum - 1);
                }
            } else {
                goToStep(currentStepNum - 1);
            }
        }
        
        document.querySelectorAll('.phase-checkbox-card').forEach(card => {
            card.addEventListener('click', function(e) {
                // Prevent triggering if the click is on a checkbox itself or its label
                if (e.target.type === 'checkbox' || e.target.closest('label')) {
                    return;
                }
                const checkbox = this.querySelector('.phase-checkbox');
                checkbox.checked = !checkbox.checked;
                checkbox.dispatchEvent(new Event('change'));
            });
        });

        document.querySelectorAll('.phase-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const phase = this.dataset.phase;
                const card = this.closest('.phase-checkbox-card');
                
                if (this.checked) {
                    card.classList.add('selected');
                    // card.classList.add('border-indigo-500', 'bg-indigo-50'); // Use specific colors from CSS
                    // card.classList.remove('border-slate-200');
                    selectedPhases.push(phase);
                    
                    // First checked phase becomes primary
                    if (!primaryPhase) {
                        primaryPhase = phase;
                    }
                    
                    // Initialize phase data
                    if (!phaseData[phase]) {
                        phaseData[phase] = { subjects: [], grades: [] };
                    }
                    
                    // Create phase section
                    createPhaseSection(phase);
                } else {
                    card.classList.remove('selected');
                    // card.classList.remove('border-indigo-500', 'bg-indigo-50');
                    // card.classList.add('border-slate-200');
                    selectedPhases = selectedPhases.filter(p => p !== phase);
                    
                    // If unchecking primary phase, set new primary
                    if (primaryPhase === phase) {
                        primaryPhase = selectedPhases[0] || null;
                    }
                    
                    // Remove phase data and section
                    delete phaseData[phase];
                    removePhaseSection(phase);
                }
            });
        });

        async function createPhaseSection(phase) {
            const container = document.getElementById('phaseSectionsContainer');
            const sectionId = `phase-section-${phase.replace(/\s+/g, '-')}`;
            
            // Remove if already exists
            const existing = document.getElementById(sectionId);
            if (existing) existing.remove();
            
            // Determine phase color
            const phaseColors = {
                'Junior Primary': { bg: 'bg-blue-50', border: 'border-blue-200', text: 'text-blue-900', icon: 'text-blue-600' },
                'Upper Primary': { bg: 'bg-green-50', border: 'border-green-200', text: 'text-green-900', icon: 'text-green-600' },
                'Junior Secondary': { bg: 'bg-purple-50', border: 'border-purple-200', text: 'text-purple-900', icon: 'text-purple-600' },
                'Senior Secondary': { bg: 'bg-orange-50', border: 'border-orange-200', text: 'text-orange-900', icon: 'text-orange-600' }
            };
            const colors = phaseColors[phase] || phaseColors['Junior Secondary'];
            
            // Create section
            const section = document.createElement('div');
            section.id = sectionId;
            section.className = `${colors.bg} border-2 ${colors.border} rounded-2xl p-6 space-y-6 animate-slideIn`;
            
            // Load subjects for this phase
            console.log('[v0] Loading subjects for phase:', phase);
            const apiData = await fetchSubjectsByPhase(phase);
            const subjects = apiData.subjects || [];
            const grades = apiData.grades || {};
            const isJuniorPrimary = apiData.is_junior_primary || false;
            
            console.log('[v0] Loaded', subjects.length, 'subjects for', phase);
            
            if (isJuniorPrimary) {
                // Junior Primary: All subjects auto-selected, only language choice
                const languages = subjects.filter(s => s.subject_type === 'Language');
                const coreSubjects = subjects.filter(s => s.subject_type === 'Core');
                const gradesList = Object.entries(grades).map(([key, value]) => ({ key, value }));
                
                section.innerHTML = `
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 ${colors.bg} rounded-xl flex items-center justify-center border-2 ${colors.border}">
                                <i data-lucide="book" class="w-5 h-5 ${colors.icon}"></i>
                            </div>
                            <div>
                                <h3 class="font-bold ${colors.text} text-lg">${phase}</h3>
                                ${phase === primaryPhase ? '<span class="text-xs bg-indigo-600 text-white px-2 py-1 rounded-full">Primary Phase</span>' : ''}
                            </div>
                        </div>
                    </div>
                    
                    <!-- Junior Primary Special Instructions -->
                    <div class="bg-blue-100 border-2 border-blue-300 rounded-xl p-4 mb-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="info" class="w-5 h-5 text-blue-700 flex-shrink-0 mt-0.5"></i>
                            <div class="text-sm text-blue-900">
                                <strong>Junior Primary (Grades 1-3):</strong> All core subjects are automatically included.
                                <br><strong>Language:</strong> English is your default language. Please select ONE additional language you can teach.
                                <br><strong>Grades:</strong> All grades (R-3) are automatically included.
                            </div>
                        </div>
                    </div>
                    
                    <!-- Auto-selected Core Subjects (Read-only) -->
                    <div>
                        <label class="flex items-center gap-2 text-sm font-bold ${colors.text} mb-3">
                            <i data-lucide="check-circle" class="w-4 h-4"></i>
                            Core Subjects (Auto-Selected)
                        </label>
                        <div class="bg-green-50 border border-green-200 rounded-lg p-3 space-y-1">
                            ${coreSubjects.map(subject => `
                                <div class="flex items-center gap-2 text-sm text-gray-700">
                                    <i data-lucide="check" class="w-3 h-3 text-green-600"></i>
                                    <span>${subject.subject_name}</span>
                                </div>
                            `).join('')}
                            <input type="hidden" class="auto-selected-subjects" data-phase="${phase}" value="${coreSubjects.map(s => s.subject_name).join(',')}">
                        </div>
                    </div>
                    
                    <!-- Language Selection -->
                    <div>
                        <label class="flex items-center gap-2 text-sm font-bold ${colors.text} mb-3">
                            <i data-lucide="languages" class="w-4 h-4"></i>
                            Teaching Languages * (English + 1 Additional)
                        </label>
                        <div class="space-y-2">
                            <div class="bg-green-50 border-2 border-green-300 rounded-lg p-3 flex items-center gap-2">
                                <i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>
                                <span class="font-semibold text-green-900">English (Default)</span>
                            </div>
                            ${languages.filter(lang => lang.subject_name !== 'English').map(lang => `
                                <div class="language-chip chip px-4 py-3 border-2 border-slate-200 rounded-lg cursor-pointer hover:border-indigo-400 transition-all bg-white flex items-center gap-2" data-phase="${phase}" data-value="${lang.subject_name}">
                                    <span class="font-medium text-sm">${lang.subject_name}</span>
                                </div>
                            `).join('')}
                        </div>
                        <input type="hidden" class="selected-languages" data-phase="${phase}" value="English">
                    </div>
                    
                    <!-- Auto-selected Grades (Read-only) -->
                    <div>
                        <label class="flex items-center gap-2 text-sm font-bold ${colors.text} mb-3">
                            <i data-lucide="award" class="w-4 h-4"></i>
                            Grades (Auto-Selected)
                        </label>
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                            <div class="flex flex-wrap gap-2">
                                ${gradesList.map(grade => `
                                    <div class="px-3 py-1 bg-blue-200 text-blue-900 rounded-full text-sm font-medium">
                                        ${grade.value}
                                    </div>
                                `).join('')}
                            </div>
                            <input type="hidden" class="auto-selected-grades" data-phase="${phase}" value="${gradesList.map(g => g.key).join(',')}">
                        </div>
                    </div>
                `;
                
                container.appendChild(section);
                lucide.createIcons();
                
                // Initialize language chip selection (only one additional language)
                section.querySelectorAll('.language-chip').forEach(chip => {
                    chip.addEventListener('click', function() {
                        // Deselect all other language chips
                        section.querySelectorAll('.language-chip').forEach(c => c.classList.remove('selected'));
                        // Select this one
                        this.classList.add('selected');
                        
                        const selectedLang = this.dataset.value;
                        const languagesInput = section.querySelector('.selected-languages');
                        languagesInput.value = `English,${selectedLang}`;
                        
                        // Update phase data with all subjects (core + languages)
                        const coreSubjectsValue = section.querySelector('.auto-selected-subjects').value;
                        const allSubjects = `${coreSubjectsValue},English,${selectedLang}`.split(',').filter(Boolean);
                        const allGrades = section.querySelector('.auto-selected-grades').value.split(',').filter(Boolean);
                        
                        phaseData[phase] = {
                            subjects: allSubjects,
                            grades: allGrades
                        };
                        
                        console.log('[v0] Junior Primary data updated:', phaseData[phase]);
                    });
                });
                
            } else {
                const gradesList = Object.entries(grades).map(([key, value]) => ({ key, value }));
                
                section.innerHTML = `
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 ${colors.bg} rounded-xl flex items-center justify-center border-2 ${colors.border}">
                                <i data-lucide="book" class="w-5 h-5 ${colors.icon}"></i>
                            </div>
                            <div>
                                <h3 class="font-bold ${colors.text} text-lg">${phase}</h3>
                                ${phase === primaryPhase ? '<span class="text-xs bg-indigo-600 text-white px-2 py-1 rounded-full">Primary Phase</span>' : ''}
                            </div>
                        </div>
                    </div>
                    
                    <!-- Checkbox-based subject selection for easier multi-select -->
                    <div>
                        <label class="flex items-center gap-2 text-sm font-bold ${colors.text} mb-3">
                            <i data-lucide="book-open" class="w-4 h-4"></i>
                            Subjects * <span class="text-xs text-slate-400 font-normal">(select all that apply)</span>
                        </label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3" id="subjects-container-${sectionId}">
                            ${subjects.map(subject => `
                                <label class="subject-checkbox-label flex items-center gap-3 p-3 border-2 border-slate-200 rounded-lg cursor-pointer hover:border-indigo-400 transition-all bg-white">
                                    <input type="checkbox" class="subject-checkbox w-5 h-5 text-indigo-600 rounded" data-phase="${phase}" data-value="${subject.subject_name}">
                                    <span class="font-medium text-sm text-slate-900">${subject.subject_name}</span>
                                </label>
                            `).join('')}
                        </div>
                    </div>
                    
                    <!-- Improved grade selection layout with better spacing -->
                    <div>
                        <label class="flex items-center gap-2 text-sm font-bold ${colors.text} mb-3">
                            <i data-lucide="award" class="w-4 h-4"></i>
                            Grades * <span class="text-xs text-slate-400 font-normal">(select all that apply)</span>
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            ${gradesList.map(grade => `
                                <div class="grade-chip chip px-4 py-3 border-2 border-slate-200 rounded-lg text-center bg-white hover:border-indigo-400 cursor-pointer transition-all" data-phase="${phase}" data-value="${grade.key}">
                                    <span class="font-medium text-sm">${grade.value}</span>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                `;
                
                container.appendChild(section);
                lucide.createIcons();
                
                section.querySelectorAll('.subject-checkbox').forEach(checkbox => {
                    checkbox.addEventListener('change', function() {
                        const label = this.closest('.subject-checkbox-label');
                        if (this.checked) {
                            label.classList.add('border-indigo-500', 'bg-indigo-50');
                            label.classList.remove('border-slate-200');
                        } else {
                            label.classList.remove('border-indigo-500', 'bg-indigo-50');
                            label.classList.add('border-slate-200');
                        }
                        updatePhaseData(phase);
                    });
                });
                
                // Initialize grade chip handlers
                section.querySelectorAll('.grade-chip').forEach(chip => {
                    chip.addEventListener('click', function() {
                        this.classList.toggle('selected');
                        updatePhaseData(phase);
                    });
                });
            }
        }


        function updatePhaseData(phase) {
            const sectionId = `phase-section-${phase.replace(/\s+/g, '-')}`;
            const section = document.getElementById(sectionId);
            if (!section) return;
            
            // Check if it's Junior Primary to handle special structure
            const isJuniorPrimary = section.querySelector('.auto-selected-subjects') !== null;

            if (isJuniorPrimary) {
                const selectedLanguages = section.querySelector('.selected-languages').value.split(',').filter(Boolean);
                const coreSubjects = section.querySelector('.auto-selected-subjects').value.split(',').filter(Boolean);
                const allSubjects = [...coreSubjects, ...selectedLanguages];
                const allGrades = section.querySelector('.auto-selected-grades').value.split(',').filter(Boolean);
                
                phaseData[phase] = { subjects: allSubjects, grades: allGrades };
                console.log('[v0] Updated Junior Primary phaseData:', phaseData[phase]);
            } else {
                const subjectCheckboxes = section.querySelectorAll('.subject-checkbox:checked');
                const subjects = Array.from(subjectCheckboxes).map(cb => cb.dataset.value);
                
                // Get grades
                const gradeChips = section.querySelectorAll('.grade-chip.selected');
                const grades = Array.from(gradeChips).map(chip => chip.dataset.value);
                
                phaseData[phase] = { subjects, grades };
                console.log('[v0] Updated regular phaseData:', phaseData[phase]);
            }
        }

        async function fetchSubjectsByPhase(phase) {
            try {
                console.log('[v0] Fetching subjects for phase:', phase);
                const response = await fetch(`<?= BASE_PATH ?>/api/subjects/get-by-phase.php?phase=${encodeURIComponent(phase)}`);
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const data = await response.json();
                
                if (!data.success) {
                    console.error('[v0] API returned error:', data.message);
                    alert(`Failed to load subjects for ${phase}: ${data.message}`);
                    return { subjects: [], grades: {}, is_junior_primary: false };
                }
                
                console.log('[v0] Successfully loaded', data.subjects.length, 'subjects');
                return data;
            } catch (error) {
                console.error('[v0] Error fetching subjects:', error);
                alert('Failed to load subjects. Please refresh and try again.');
                return { subjects: [], grades: {}, is_junior_primary: false };
            }
        }

        function getGradesByPhase(phase) {
            const gradeMap = {
                'Junior Primary': { R: 'Reception', '1': 'Grade 1', '2': 'Grade 2', '3': 'Grade 3' },
                'Upper Primary': { '4': 'Grade 4', '5': 'Grade 5', '6': 'Grade 6', '7': 'Grade 7' },
                'Junior Secondary': { '8': 'Grade 8', '9': 'Grade 9', '10': 'Grade 10' },
                'Senior Secondary': { '11': 'Grade 11', '12': 'Grade 12' }
            };
            return gradeMap[phase] || {};
        }
        
        // Region -> Circuit -> School Cascade
        document.getElementById('current_region_id')?.addEventListener('change', function() {
            const regionId = this.value;
            const circuitSelect = document.getElementById('current_circuit_id');
            circuitSelect.innerHTML = '<option value="">Select circuit...</option>';
            
            const filtered = allCircuits.filter(c => c.region_id == regionId);
            filtered.forEach(c => {
                circuitSelect.innerHTML += `<option value="${c.id}">${c.name}</option>`;
            });
            
            // Add "Not in list" option
            circuitSelect.innerHTML += `<option value="other">⊕ My circuit is not listed</option>`;
            
            document.getElementById('current_school_id').innerHTML = '<option value="">Select circuit first...</option>';
        });
        
        document.getElementById('current_circuit_id')?.addEventListener('change', function() {
            const circuitId = this.value;
            const schoolSelect = document.getElementById('current_school_id');
            const customWrapper = document.getElementById('custom_circuit_wrapper');
            
            if (circuitId === 'other') {
                customWrapper.classList.remove('hidden');
                schoolSelect.innerHTML = '<option value="">Add circuit first...</option>';
                return;
            }
            
            customWrapper.classList.add('hidden');
            schoolSelect.innerHTML = '<option value="">Select school...</option>';
            
            const filtered = allSchools.filter(s => s.circuit_id == circuitId);
            filtered.forEach(s => {
                schoolSelect.innerHTML += `<option value="${s.id}">${s.name}</option>`;
            });
            
            // Add "Not in list" option
            schoolSelect.innerHTML += `<option value="other">⊕ My school is not listed</option>`;
        });
        
        document.getElementById('current_school_id')?.addEventListener('change', function() {
            const customWrapper = document.getElementById('custom_school_wrapper');
            if (this.value === 'other') {
                customWrapper.classList.remove('hidden');
            } else {
                customWrapper.classList.add('hidden');
            }
        });
        
        // Add New Circuit
        async function addNewCircuit() {
            const name = document.getElementById('custom_circuit_name').value.trim();
            const regionId = document.getElementById('current_region_id').value;
            
            if (!name) {
                alert('Please enter a circuit name');
                return;
            }
            if (!regionId) {
                alert('Please select your region first');
                return;
            }
            
            try {
                const response = await fetch(`${BASE_PATH}/api/circuits/create.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name, region_id: regionId })
                });
                const result = await response.json();
                
                if (result.success) {
                    // Add to select and select it
                    const select = document.getElementById('current_circuit_id');
                    const option = document.createElement('option');
                    option.value = result.circuit_id;
                    option.textContent = name;
                    select.insertBefore(option, select.querySelector('option[value="other"]'));
                    select.value = result.circuit_id;
                    
                    document.getElementById('custom_circuit_wrapper').classList.add('hidden');
                    document.getElementById('custom_circuit_name').value = '';
                    
                    // Trigger school load
                    select.dispatchEvent(new Event('change'));
                    
                    // Update local array
                    allCircuits.push({ id: result.circuit_id, name, region_id: regionId });
                } else {
                    alert(result.error || 'Failed to add circuit');
                }
            } catch (error) {
                console.error(error);
                alert('Error adding circuit');
            }
        }
        
        // Add New School
        async function addNewSchool() {
            const name = document.getElementById('custom_school_name').value.trim();
            const circuitId = document.getElementById('current_circuit_id').value;
            
            if (!name) {
                alert('Please enter a school name');
                return;
            }
            if (!circuitId || circuitId === 'other' || circuitId === '' || circuitId === undefined) {
                alert('Please select a valid circuit first');
                return;
            }
            
            try {
                const response = await fetch(`${BASE_PATH}/api/schools/create.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name, circuit_id: circuitId })
                });
                const result = await response.json();
                
                if (result.success) {
                    const select = document.getElementById('current_school_id');
                    const option = document.createElement('option');
                    option.value = result.school_id;
                    option.textContent = name;
                    select.insertBefore(option, select.querySelector('option[value="other"]'));
                    select.value = result.school_id;
                    
                    document.getElementById('custom_school_wrapper').classList.add('hidden');
                    document.getElementById('custom_school_name').value = '';
                    
                    // Update local array
                    allSchools.push({ id: result.school_id, name, circuit_id: circuitId });
                } else {
                    alert(result.error || 'Failed to add school');
                }
            } catch (error) {
                console.error(error);
                alert('Error adding school');
            }
        }
        
        // Preview Image
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('avatar-preview').innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        async function saveAndNext(currentStepNum, nextStepNum) {
            const formData = new FormData();
            
            if (currentStepNum === 2) {
                const regionId = document.getElementById('current_region_id').value;
                const circuitId = document.getElementById('current_circuit_id').value;
                const schoolId = document.getElementById('current_school_id').value;
                const yearsExperience = document.getElementById('years_experience').value;
                
                if (!regionId || !circuitId || circuitId === 'other' || !schoolId || schoolId === 'other') {
                    alert('Please fill in all required fields');
                    return;
                }

                if (!yearsExperience || yearsExperience < 0) {
                    alert('Please enter your years of teaching experience');
                    return;
                }
                
                formData.append('current_region_id', regionId);
                formData.append('current_circuit_id', circuitId);
                formData.append('current_school_id', schoolId);
                formData.append('years_experience', yearsExperience);
                formData.append('qualification', document.getElementById('qualification').value);
            }
            
            if (currentStepNum === 3) {
                // This step is skipped for secretaries, so this block will only execute for teachers
                if (!isSecretary) {
                    if (selectedPhases.length === 0) {
                        alert('Please select at least one teaching phase');
                        return;
                    }

                    // Validate each phase has subjects and grades
                    for (const phase of selectedPhases) {
                        if (!phaseData[phase] || phaseData[phase].subjects.length === 0) {
                            alert(`Please select at least one subject for ${phase}`);
                            return;
                        }
                        if (!phaseData[phase] || phaseData[phase].grades.length === 0) {
                            alert(`Please select at least one grade for ${phase}`);
                            return;
                        }
                    }

                    // Send multi-phase data
                    formData.append('primary_teaching_phase', primaryPhase);
                    formData.append('teaching_phases', JSON.stringify(phaseData));
                } else {
                    // If it's a secretary, we effectively skip this step and proceed to the next visible one.
                    // The `goToStep` logic handles the visual skip. This `saveAndNext` call might be redundant
                    // if the button logic is adjusted to call `goToStep(4)` directly for secretaries.
                    // However, for robustness, we ensure the save operation is still attempted if the API needs it.
                    // If the API for step 3 is designed to do nothing for secretaries, this is fine.
                    // For now, we'll let it proceed and the API should handle empty data gracefully or we add specific checks.
                }
            }
            
            if (currentStepNum === 4) { // Now represents the Review & Complete step
                const fileInput = document.getElementById('profile_picture');
                if (fileInput.files[0]) {
                    formData.append('profile_picture', fileInput.files[0]);
                }
                formData.append('bio', document.getElementById('bio').value);
                formData.append('complete_onboarding', '1'); // Flag to mark onboarding as complete
            }
            
            formData.append('step', currentStepNum); // Indicate which step data is being saved for
            formData.append('user_role', userRole); // Pass user role for potential step logic differences
            
            try {
                const response = await fetch(`${BASE_PATH}/api/onboarding/save.php`, {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    // Determine the next step number considering secretary skips
                    let actualNextStep = nextStepNum;
                    if (isSecretary && nextStepNum === 3) { // If trying to go to step 3 for a secretary
                        actualNextStep = 4; // Skip to step 4
                    } else if (isSecretary && nextStepNum === 4) { // If trying to go to step 4 for a secretary
                        actualNextStep = 4; // The visible step is 4
                    } else if (nextStepNum === 5) { // If it's the final step leading to success page
                        actualNextStep = 5;
                    }

                    goToStep(actualNextStep);
                } else {
                    alert(result.error || 'Failed to save. Please try again.');
                }
            } catch (error) {
                console.error('[v0] Save error:', error);
                alert('Network error. Please try again.');
            }
        }
    </script>
</body>
</html>
