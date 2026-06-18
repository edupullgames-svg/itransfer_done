<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/SchoolService.php';

if (!Auth::check()) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$user = Auth::user();
$userId = $user['id'];

$postPermission = PlanHelper::canCreateRequest($pdo, $userId);
$paymentStatus = PlanHelper::checkPaymentStatus($pdo, $userId);

$userPlan = $postPermission['plan'] ?? 'free';
$isPremium = $userPlan === 'premium';
$isApproved = ($user['approval_status'] ?? 'approved') === 'approved';
$approvalStatus = $user['approval_status'] ?? 'approved';

$regions = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM regions ORDER BY name");
    $regions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error loading regions: " . $e->getMessage());
}

// Fetch complete user profile data including current posting from onboarding
$userProfile = null;
try {
    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            u.name,
            u.role,
            u.current_school_id,
            u.current_circuit_id,
            u.current_region_id,
            p.subjects_taught,
            p.grades_taught,
            s.id as school_id,
            s.name as school_name,
            s.circuit_id,
            c.id as circuit_id,
            c.name as circuit_name,
            c.region_id,
            r.id as region_id,
            r.name as region_name
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s ON COALESCE(u.current_school_id, p.current_school_id) = s.id
        LEFT JOIN circuits c ON COALESCE(s.circuit_id, u.current_circuit_id, p.current_circuit_id) = c.id
        LEFT JOIN regions r ON COALESCE(c.region_id, u.current_region_id, p.current_region_id) = r.id
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $userProfile = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error loading user profile for auto-fill: " . $e->getMessage());
}

// Parse subjects and grades from profile (stored as JSON or comma-separated)
$profileSubjects = [];
$profileGrades = [];
if ($userProfile) {
    // Parse subjects
    if (!empty($userProfile['subjects_taught'])) {
        $subjectsData = $userProfile['subjects_taught'];
        if (is_string($subjectsData)) {
            $decoded = json_decode($subjectsData, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $profileSubjects = $decoded;
            } else {
                $profileSubjects = array_map('trim', explode(',', $subjectsData));
            }
        }
    }
    // Parse grades
    if (!empty($userProfile['grades_taught'])) {
        $gradesData = $userProfile['grades_taught'];
        if (is_string($gradesData)) {
            $decoded = json_decode($gradesData, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $profileGrades = $decoded;
            } else {
                $profileGrades = array_map('trim', explode(',', $gradesData));
            }
        }
    }
}

// Check if profile is complete for auto-fill
$hasCompleteProfile = $userProfile && 
    !empty($userProfile['school_id']) && 
    !empty($userProfile['circuit_id']) && 
    !empty($userProfile['region_id']);

// These classes are used dynamically below but must be declared statically for Tailwind to include them
$colorClasses = [
    'blue' => [
        'gradient_bar' => 'bg-gradient-to-r from-blue-500 to-blue-600',
        'icon_bg' => 'bg-gradient-to-br from-blue-100 to-blue-200',
        'icon_text' => 'text-blue-600',
        'status_bg' => 'bg-blue-50',
        'status_border' => 'border-blue-200',
        'status_text' => 'text-blue-700',
        'status_dot' => 'bg-blue-500',
        'btn_gradient' => 'bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-400 hover:to-blue-500',
        'link' => 'text-blue-600',
    ],
    'amber' => [
        'gradient_bar' => 'bg-gradient-to-r from-amber-500 to-amber-600',
        'icon_bg' => 'bg-gradient-to-br from-amber-100 to-amber-200',
        'icon_text' => 'text-amber-600',
        'status_bg' => 'bg-amber-50',
        'status_border' => 'border-amber-200',
        'status_text' => 'text-amber-700',
        'status_dot' => 'bg-amber-500',
        'btn_gradient' => 'bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500',
        'link' => 'text-amber-600',
    ],
    'orange' => [
        'gradient_bar' => 'bg-gradient-to-r from-orange-500 to-orange-600',
        'icon_bg' => 'bg-gradient-to-br from-orange-100 to-orange-200',
        'icon_text' => 'text-orange-600',
        'status_bg' => 'bg-orange-50',
        'status_border' => 'border-orange-200',
        'status_text' => 'text-orange-700',
        'status_dot' => 'bg-orange-500',
        'btn_gradient' => 'bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-400 hover:to-orange-500',
        'link' => 'text-orange-600',
    ],
    'purple' => [
        'gradient_bar' => 'bg-gradient-to-r from-purple-500 to-purple-600',
        'icon_bg' => 'bg-gradient-to-br from-purple-100 to-purple-200',
        'icon_text' => 'text-purple-600',
        'status_bg' => 'bg-purple-50',
        'status_border' => 'border-purple-200',
        'status_text' => 'text-purple-700',
        'status_dot' => 'bg-purple-500',
        'btn_gradient' => 'bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-400 hover:to-purple-500',
        'link' => 'text-purple-600',
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Transfer Request - iTransfer</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .approval-overlay { background: rgba(0,0,0,0.85); backdrop-filter: blur(8px); }
        /* Auto-filled field styling */
        .auto-filled {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(34, 197, 94, 0.05) 100%);
            border-color: rgb(34, 197, 94) !important;
        }
        .auto-filled-premium {
            background: linear-gradient(135deg, rgba(251, 191, 36, 0.15) 0%, rgba(251, 191, 36, 0.05) 100%);
            border-color: rgb(251, 191, 36) !important;
        }
        .loading-spinner {
            border: 2px solid #f3f4f6; /* Light grey */
            border-top: 2px solid #9ca3af; /* Darker grey */
            border-radius: 50%;
            width: 16px;
            height: 16px;
            animation: spin 1s linear infinite;
            display: inline-block;
            margin-right: 8px;
            vertical-align: middle;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        /* Hide input[type=number] spinners */
        input[type=number]::-webkit-inner-spin-button, 
        input[type=number]::-webkit-outer-spin-button { 
            -webkit-appearance: none; 
            margin: 0; 
        }
        input[type=number] { -moz-appearance: textfield; } /* Firefox */
    </style>
</head>
<body>

<?php include __DIR__ . '/../components/navbar.php'; ?>

<div class="min-h-screen <?= $isPremium ? 'bg-gray-950' : 'bg-gray-50' ?> pb-24 lg:pb-8">
    
    <?php 
    $showBlockingPopup = false;
    $popupTitle = '';
    $popupMessage = '';
    $popupAction = '';
    $popupActionUrl = '';
    $popupIcon = 'clock';
    $popupColor = 'blue';
    $popupFooterEmail = 'info@itransfernamibia.com';

    // Determine if we need to show a blocking popup
    if (!$postPermission['can_post']) {
        $showBlockingPopup = true;
        
        if ($postPermission['action'] === 'wait') {
            // Payment pending admin approval
            $popupTitle = 'Payment Verification Pending';
            $popupMessage = 'Your proof of payment has been submitted and is being reviewed by our admin team. You will be able to create transfer requests once your payment is verified. This usually takes 24-48 hours.';
            $popupAction = 'View Payment Status';
            $popupActionUrl = BASE_PATH . '/dashboard/subscription';
            $popupIcon = 'clock';
            $popupColor = 'amber';
        } elseif ($postPermission['action'] === 'pay') {
            $popupTitle = 'Complete Your Payment';
            $popupMessage = 'You have selected a paid plan but haven\'t submitted proof of payment yet. Please complete your payment to unlock the ability to create transfer requests.';
            $popupAction = 'Upload Proof of Payment';
            $popupActionUrl = BASE_PATH . '/dashboard/subscription/checkout?plan=' . ($paymentStatus['selected_plan'] ?? 'standard');
            $popupIcon = 'credit-card';
            $popupColor = 'orange';
        } elseif ($postPermission['action'] === 'upgrade') {
            $popupTitle = 'Upgrade Required';
            $popupMessage = $postPermission['reason'] ?? 'Free users can only create one transfer request. Upgrade to Standard (N$100) or Premium (N$200) to create more requests and unlock premium features.';
            $popupAction = 'Upgrade Now';
            $popupActionUrl = BASE_PATH . '/dashboard/subscription/checkout?plan=standard';
            $popupIcon = 'crown';
            $popupColor = 'purple';
        }
    } elseif (!$isApproved && $approvalStatus === 'pending') {
        // User account not approved by admin yet
        $showBlockingPopup = true;
        $popupTitle = 'Account Approval Pending';
        $popupMessage = 'Your account registration is being reviewed by our admin team. You will be able to create transfer requests once your account is approved. This usually takes 24-48 hours.';
        $popupAction = 'Back to Dashboard';
        $popupActionUrl = BASE_PATH . '/dashboard';
        $popupIcon = 'user-check';
        $popupColor = 'blue';
    }
    
    $colors = $colorClasses[$popupColor] ?? $colorClasses['blue'];
    
    if ($showBlockingPopup): 
    ?>
    <!-- Full-screen Blocking Popup (as per requirement C) - Using explicit color classes -->
    <div class="fixed inset-0 z-50 approval-overlay flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full p-8 text-center relative overflow-hidden">
            <!-- Decorative background - using explicit class -->
            <div class="absolute top-0 left-0 right-0 h-2 <?= $colors['gradient_bar'] ?>"></div>
            
            <!-- Icon - using explicit classes -->
            <div class="w-20 h-20 mx-auto mb-6 rounded-2xl <?= $colors['icon_bg'] ?> flex items-center justify-center <?= $postPermission['action'] === 'wait' ? 'animate-pulse' : '' ?>">
                <i data-lucide="<?= $popupIcon ?>" class="w-10 h-10 <?= $colors['icon_text'] ?>"></i>
            </div>
            
            <!-- Title -->
            <h2 class="text-2xl font-black text-gray-900 mb-4"><?= htmlspecialchars($popupTitle) ?></h2>
            
            <!-- Message -->
            <p class="text-gray-600 mb-6 leading-relaxed"><?= htmlspecialchars($popupMessage) ?></p>
            
            <!-- Status indicator for pending states - using explicit classes -->
            <?php if ($postPermission['action'] === 'wait'): ?>
            <div class="<?= $colors['status_bg'] ?> border <?= $colors['status_border'] ?> rounded-xl p-4 mb-6">
                <div class="flex items-center justify-center gap-3 <?= $colors['status_text'] ?>">
                    <div class="w-3 h-3 <?= $colors['status_dot'] ?> rounded-full animate-pulse"></div>
                    <span class="font-semibold">Status: Pending approval</span>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Actions - using explicit classes -->
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="<?= BASE_PATH ?>/dashboard" 
                   class="px-6 py-3 bg-gray-100 text-gray-700 font-bold rounded-xl hover:bg-gray-200 transition-colors">
                    <i data-lucide="arrow-left" class="w-4 h-4 inline mr-2"></i>
                    Back to Dashboard
                </a>
                <a href="<?= htmlspecialchars($popupActionUrl) ?>" 
                   class="px-6 py-3 <?= $colors['btn_gradient'] ?> text-white font-bold rounded-xl transition-all shadow-lg">
                    <?= htmlspecialchars($popupAction) ?>
                    <i data-lucide="arrow-right" class="w-4 h-4 inline ml-2"></i>
                </a>
            </div>
            
            <!-- Footer with help email (as per requirement C) - using explicit class -->
            <p class="text-xs text-gray-400 mt-6">
                Need help? Contact us at <a href="mailto:<?= $popupFooterEmail ?>" class="<?= $colors['link'] ?> hover:underline"><?= $popupFooterEmail ?></a>
            </p>
        </div>
    </div>
    <?php endif; ?>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6 <?= $showBlockingPopup ? 'opacity-30 pointer-events-none' : '' ?>">
        
        <!-- Header with Plan Badge -->
        <div class="mb-6">
            <div class="flex items-center gap-3 mb-2">
                <a href="<?= BASE_PATH ?>/dashboard" class="<?= $isPremium ? 'text-gray-400 hover:text-white' : 'text-gray-500 hover:text-gray-700' ?> transition-colors">
                    <i data-lucide="arrow-left" class="w-5 h-5"></i>
                </a>
                <h1 class="text-2xl font-black <?= $isPremium ? 'text-white' : 'text-gray-900' ?>">Create Transfer Request</h1>
                <?php if ($userPlan === 'premium'): ?>
                <span class="px-3 py-1 bg-gradient-to-r from-amber-500 to-orange-500 text-black text-xs font-black rounded-full uppercase tracking-wide">Premium</span>
                <?php elseif ($userPlan === 'standard'): ?>
                <span class="px-3 py-1 bg-gradient-to-r from-blue-500 to-indigo-500 text-white text-xs font-black rounded-full uppercase">Standard</span>
                <?php else: ?>
                <span class="px-3 py-1 bg-gray-200 text-gray-600 text-xs font-bold rounded-full">Free</span>
                <?php endif; ?>
            </div>
            <p class="<?= $isPremium ? 'text-gray-400' : 'text-gray-500' ?> ml-8">Post your transfer request to find matching educators</p>
        </div>

        <?php if ($userPlan === 'free' && $postPermission['can_post']): ?>
        <!-- Free Plan Warning -->
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 mb-6">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600"></i>
                </div>
                <div>
                    <h3 class="font-bold text-amber-800 mb-1">One-Time Free Post</h3>
                    <p class="text-sm text-amber-700">As a free user, you can only create <strong>one transfer request</strong>. After this post, you'll need to upgrade to create more requests.</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($postPermission['can_post'] && $isApproved): ?>
        <!-- Can Post - Show Form -->
        <form id="create-request-form" class="space-y-6">
            
            <!-- Current Location Section - Auto-filled from Profile -->
            <div class="form-section <?= $isPremium ? 'bg-gray-900 border-gray-800' : 'bg-white border-gray-200' ?> border rounded-2xl p-6 relative overflow-hidden">
                
                <?php if ($hasCompleteProfile): ?>
                <!-- Auto-fill indicator badge -->
                <div class="absolute top-4 right-4">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold <?= $isPremium ? 'bg-amber-500/20 text-amber-400' : 'bg-green-100 text-green-700' ?>">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                        Auto-filled from Profile
                    </span>
                </div>
                <?php endif; ?>
                
                <h2 class="text-lg font-bold <?= $isPremium ? 'text-white' : 'text-gray-900' ?> mb-4 flex items-center gap-2">
                    <i data-lucide="map-pin" class="w-5 h-5 <?= $isPremium ? 'text-amber-500' : 'text-blue-600' ?>"></i>
                    Current Location
                </h2>
                
                <?php if ($hasCompleteProfile): ?>
                <!-- Auto-filled display (read-only) -->
                <div class="<?= $isPremium ? 'auto-filled-premium' : 'auto-filled' ?> border rounded-xl p-4 mb-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium <?= $isPremium ? 'text-gray-500' : 'text-gray-500' ?> mb-1 uppercase tracking-wide">Region</label>
                            <p class="font-semibold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>"><?= htmlspecialchars($userProfile['region_name'] ?? 'Not set') ?></p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium <?= $isPremium ? 'text-gray-500' : 'text-gray-500' ?> mb-1 uppercase tracking-wide">Circuit</label>
                            <p class="font-semibold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>"><?= htmlspecialchars($userProfile['circuit_name'] ?? 'Not set') ?></p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium <?= $isPremium ? 'text-gray-500' : 'text-gray-500' ?> mb-1 uppercase tracking-wide">School</label>
                            <p class="font-semibold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>"><?= htmlspecialchars($userProfile['school_name'] ?? 'Not set') ?></p>
                        </div>
                    </div>
                    
                    <!-- Hidden inputs for form submission -->
                    <input type="hidden" name="current_region_id" value="<?= htmlspecialchars($userProfile['region_id'] ?? '') ?>">
                    <input type="hidden" name="current_circuit_id" value="<?= htmlspecialchars($userProfile['circuit_id'] ?? '') ?>">
                    <input type="hidden" name="current_school_id" value="<?= htmlspecialchars($userProfile['school_id'] ?? '') ?>">
                </div>
                
                <p class="text-xs <?= $isPremium ? 'text-gray-500' : 'text-gray-500' ?> flex items-center gap-2">
                    <i data-lucide="info" class="w-3.5 h-3.5"></i>
                    This information is from your profile. 
                    <a href="<?= BASE_PATH ?>/dashboard/profile" class="<?= $isPremium ? 'text-amber-400 hover:text-amber-300' : 'text-blue-600 hover:text-blue-700' ?> font-medium underline">
                        Edit Profile
                    </a> to update your current posting.
                </p>
                
                <?php else: ?>
                <!-- Profile incomplete - show manual selection with warning -->
                <div class="<?= $isPremium ? 'bg-amber-500/10 border-amber-500/30' : 'bg-amber-50 border-amber-200' ?> border rounded-xl p-4 mb-4">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg <?= $isPremium ? 'bg-amber-500/20' : 'bg-amber-100' ?> flex items-center justify-center flex-shrink-0">
                            <i data-lucide="alert-circle" class="w-4 h-4 <?= $isPremium ? 'text-amber-400' : 'text-amber-600' ?>"></i>
                        </div>
                        <div>
                            <h4 class="font-bold <?= $isPremium ? 'text-amber-400' : 'text-amber-800' ?> text-sm mb-1">Profile Incomplete</h4>
                            <p class="text-xs <?= $isPremium ? 'text-amber-400/80' : 'text-amber-700' ?>">
                                Your current posting information is missing. Please select below or 
                                <a href="<?= BASE_PATH ?>/dashboard/profile" class="underline font-medium">update your profile</a> 
                                for future auto-fill.
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Manual selection fallback -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Region *</label>
                        <select id="current_region" name="current_region_id" required
                                class="input-field w-full px-4 py-3 rounded-xl border <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white' : 'bg-white border-gray-300 text-gray-900' ?> focus:outline-none">
                            <option value="">-- Select Region --</option>
                            <?php foreach ($regions as $region): ?>
                            <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Circuit</label>
                        <div class="relative">
                            <select id="current_circuit" name="current_circuit_id"
                                    class="input-field w-full px-4 py-3 rounded-xl border <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white' : 'bg-white border-gray-300 text-gray-900' ?> focus:outline-none">
                                <option value="">-- Select Region First --</option>
                            </select>
                            <div id="current_circuit_loading" class="hidden absolute right-3 top-1/2 -translate-y-1/2">
                                <div class="loading-spinner <?= $isPremium ? 'text-amber-500' : 'text-blue-500' ?>"></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4">
                    <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Current School *</label>
                    <div class="relative">
                        <select id="current_school_select" name="current_school_id" required
                                class="input-field w-full px-4 py-3 rounded-xl border <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white' : 'bg-white border-gray-300 text-gray-900' ?> focus:outline-none">
                            <option value="">-- Select Circuit First --</option>
                        </select>
                        <div id="current_school_loading" class="hidden absolute right-3 top-1/2 -translate-y-1/2">
                            <div class="loading-spinner <?= $isPremium ? 'text-amber-500' : 'text-blue-500' ?>"></div>
                        </div>
                    </div>
                    <p id="current_school_fallback" class="hidden text-xs <?= $isPremium ? 'text-gray-500' : 'text-gray-400' ?> mt-1">No schools found in this circuit</p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Desired Location Section -->
            <div class="form-section <?= $isPremium ? 'bg-gray-900 border-gray-800' : 'bg-white border-gray-200' ?> border rounded-2xl p-6">
                <h2 class="text-lg font-bold <?= $isPremium ? 'text-white' : 'text-gray-900' ?> mb-4 flex items-center gap-2">
                    <i data-lucide="navigation" class="w-5 h-5 <?= $isPremium ? 'text-amber-500' : 'text-blue-600' ?>"></i>
                    Desired Location
                </h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Desired Region *</label>
                        <select id="desired_region" name="desired_region_id" required
                                class="input-field w-full px-4 py-3 rounded-xl border <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white' : 'bg-white border-gray-300 text-gray-900' ?> focus:outline-none">
                            <option value="">-- Select Region --</option>
                            <?php foreach ($regions as $region): ?>
                            <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Desired Circuit</label>
                        <div class="relative">
                            <select id="desired_circuit" name="desired_circuit_id"
                                    class="input-field w-full px-4 py-3 rounded-xl border <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white' : 'bg-white border-gray-300 text-gray-900' ?> focus:outline-none"
                                    disabled>
                                <option value="">-- Select Region First --</option>
                            </select>
                            <div id="desired_circuit_loading" class="hidden absolute right-3 top-1/2 -translate-y-1/2">
                                <div class="loading-spinner <?= $isPremium ? 'text-amber-500' : 'text-blue-500' ?>"></div>
                            </div>
                        </div>
                        <p id="desired_circuit_fallback" class="hidden text-xs <?= $isPremium ? 'text-gray-500' : 'text-gray-400' ?> mt-1">No circuits found in this region</p>
                    </div>
                </div>
                
                <div class="mt-4" id="school-field-container">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?>">Desired School</label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="any_school" name="any_school" value="1" 
                                   class="rounded <?= $isPremium ? 'bg-gray-700 border-gray-600 text-amber-500' : 'border-gray-300 text-blue-600' ?> focus:ring-offset-0">
                            <span class="text-sm <?= $isPremium ? 'text-gray-400' : 'text-gray-600' ?>">Any school in this region/circuit</span>
                        </label>
                    </div>
                    <div id="school-select-wrapper" class="relative">
                        <select id="desired_school_select" name="desired_school_id"
                                class="input-field w-full px-4 py-3 rounded-xl border <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white' : 'bg-white border-gray-300 text-gray-900' ?> focus:outline-none"
                                disabled>
                            <option value="">-- Select Circuit First --</option>
                        </select>
                        <div id="desired_school_loading" class="hidden absolute right-3 top-1/2 -translate-y-1/2">
                            <div class="loading-spinner <?= $isPremium ? 'text-amber-500' : 'text-blue-500' ?>"></div>
                        </div>
                    </div>
                    <p id="desired_school_fallback" class="hidden text-xs <?= $isPremium ? 'text-gray-500' : 'text-gray-400' ?> mt-1">No schools found in this circuit</p>
                    <!-- Hidden field to store "Any school" preference -->
                    <input type="hidden" id="preferred_school_text" name="preferred_school_text" value="">
                </div>
            </div>
            
            <!-- Teaching Details Section - Auto-filled from Profile for Teachers/HODs -->
            <?php 
            $showTeachingDetails = in_array(strtolower($userProfile['role'] ?? $user['role'] ?? ''), ['teacher', 'hod']);
            if ($showTeachingDetails): 
            ?>
            <div class="form-section <?= $isPremium ? 'bg-gray-900 border-gray-800' : 'bg-white border-gray-200' ?> border rounded-2xl p-6 relative overflow-hidden">
                
                <?php if (!empty($profileSubjects) || !empty($profileGrades)): ?>
                <div class="absolute top-4 right-4">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold <?= $isPremium ? 'bg-amber-500/20 text-amber-400' : 'bg-green-100 text-green-700' ?>">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                        Auto-filled
                    </span>
                </div>
                <?php endif; ?>
                
                <h2 class="text-lg font-bold <?= $isPremium ? 'text-white' : 'text-gray-900' ?> mb-4 flex items-center gap-2">
                    <i data-lucide="book-open" class="w-5 h-5 <?= $isPremium ? 'text-amber-500' : 'text-blue-600' ?>"></i>
                    Teaching Details
                </h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Subjects Taught</label>
                        <?php if (!empty($profileSubjects)): ?>
                        <div class="<?= $isPremium ? 'auto-filled-premium' : 'auto-filled' ?> border rounded-xl p-3">
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($profileSubjects as $subject): ?>
                                <span class="px-3 py-1 rounded-full text-xs font-medium <?= $isPremium ? 'bg-amber-500/20 text-amber-400' : 'bg-blue-100 text-blue-700' ?>">
                                    <?= htmlspecialchars($subject) ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                            <input type="hidden" name="subjects" value="<?= htmlspecialchars(implode(',', $profileSubjects)) ?>">
                        </div>
                        <?php else: ?>
                        <input type="text" name="subjects" placeholder="e.g., Mathematics, English, Science"
                               class="input-field w-full px-4 py-3 rounded-xl border <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white placeholder-gray-500' : 'bg-white border-gray-300 text-gray-900' ?> focus:outline-none">
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Grades Taught</label>
                        <?php if (!empty($profileGrades)): ?>
                        <div class="<?= $isPremium ? 'auto-filled-premium' : 'auto-filled' ?> border rounded-xl p-3">
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($profileGrades as $grade): ?>
                                <span class="px-3 py-1 rounded-full text-xs font-medium <?= $isPremium ? 'bg-amber-500/20 text-amber-400' : 'bg-green-100 text-green-700' ?>">
                                    Grade <?= htmlspecialchars($grade) ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                            <input type="hidden" name="grades" value="<?= htmlspecialchars(implode(',', $profileGrades)) ?>">
                        </div>
                        <?php else: ?>
                        <input type="text" name="grades" placeholder="e.g., 8, 9, 10, 11, 12"
                               class="input-field w-full px-4 py-3 rounded-xl border <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white placeholder-gray-500' : 'bg-white border-gray-300 text-gray-900' ?> focus:outline-none">
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (!empty($profileSubjects) || !empty($profileGrades)): ?>
                <p class="text-xs <?= $isPremium ? 'text-gray-500' : 'text-gray-500' ?> mt-3 flex items-center gap-2">
                    <i data-lucide="info" class="w-3.5 h-3.5"></i>
                    From your profile. 
                    <a href="<?= BASE_PATH ?>/dashboard/profile" class="<?= $isPremium ? 'text-amber-400 hover:text-amber-300' : 'text-blue-600 hover:text-blue-700' ?> font-medium underline">
                        Edit Profile
                    </a> to update.
                </p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Additional Details -->
            <div class="form-section <?= $isPremium ? 'bg-gray-900 border-gray-800' : 'bg-white border-gray-200' ?> border rounded-2xl p-6">
                <h2 class="text-lg font-bold <?= $isPremium ? 'text-white' : 'text-gray-900' ?> mb-4 flex items-center gap-2">
                    <i data-lucide="file-text" class="w-5 h-5 <?= $isPremium ? 'text-amber-500' : 'text-blue-600' ?>"></i>
                    Additional Details
                </h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Urgency Level</label>
                        <select name="urgency" class="input-field w-full px-4 py-3 rounded-xl border <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white' : 'bg-white border-gray-300 text-gray-900' ?> focus:outline-none">
                            <option value="normal">Normal</option>
                            <option value="urgent">Urgent</option>
                            <option value="flexible">Flexible</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Transfer Type</label>
                        <select name="transfer_type" class="input-field w-full px-4 py-3 rounded-xl border <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white' : 'bg-white border-gray-300 text-gray-900' ?> focus:outline-none">
                            <option value="either" selected>Either</option>
                            <option value="mutual">Mutual Exchange</option>
                            <option value="one_way">One Way</option>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Reason for Transfer</label>
                    <textarea name="reason" rows="3" placeholder="Briefly explain why you're seeking a transfer..."
                              class="input-field w-full px-4 py-3 rounded-xl border <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white placeholder-gray-500' : 'bg-white border-gray-300 text-gray-900' ?> focus:outline-none resize-none"></textarea>
                </div>
            </div>
            
            <!-- Error Display Area -->
            <div id="form-errors" class="hidden bg-red-50 border border-red-200 rounded-xl p-4 text-red-700"></div>
            
            <!-- Submit Button -->
            <div class="flex gap-4">
                <a href="<?= BASE_PATH ?>/dashboard" class="px-6 py-3 <?= $isPremium ? 'bg-gray-800 text-gray-300 hover:bg-gray-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?> rounded-xl font-bold transition-all">
                    Cancel
                </a>
                <button type="submit" id="submit-btn" class="flex-1 px-6 py-3 <?= $isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-black' : 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white' ?> rounded-xl font-bold hover:shadow-lg transition-all flex items-center justify-center gap-2">
                    <i data-lucide="send" class="w-5 h-5"></i>
                    <span>Create Request</span>
                </button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<!-- Mobile Navigation -->
<?php include __DIR__ . '/../partials/mobile-nav.php'; ?>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const isPremium = <?= $isPremium ? 'true' : 'false' ?>;
const hasCompleteProfile = <?= $hasCompleteProfile ? 'true' : 'false' ?>;
// Use preselected values only if profile is incomplete (manual selection mode)
const preselectedCircuitId = hasCompleteProfile ? '' : '';
const preselectedSchoolId = hasCompleteProfile ? '' : '';

document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    
    // Element references for desired location (always active)
    const desiredRegionSelect = document.getElementById('desired_region');
    const desiredCircuitSelect = document.getElementById('desired_circuit');
    const desiredSchoolSelect = document.getElementById('desired_school_select');
    const anySchoolCheckbox = document.getElementById('any_school');
    const schoolSelectWrapper = document.getElementById('school-select-wrapper');
    const preferredSchoolText = document.getElementById('preferred_school_text');
    const form = document.getElementById('create-request-form');

    // Attach events to current location fields only if profile is incomplete
    if (!hasCompleteProfile) {
        const currentRegionSelect = document.getElementById('current_region');
        const currentCircuitSelect = document.getElementById('current_circuit');
        const currentSchoolSelect = document.getElementById('current_school_select');
        
        if (currentRegionSelect) {
            currentRegionSelect.addEventListener('change', async function() {
                const regionId = this.value;
                currentSchoolSelect.innerHTML = '<option value="">-- Select Circuit First --</option>';
                currentSchoolSelect.disabled = true;
                document.getElementById('current_school_fallback')?.classList.add('hidden');
                await loadCircuits(regionId, currentCircuitSelect, 'current_circuit_loading', 'current_school_fallback');
            });
        }
        
        if (currentCircuitSelect) {
            currentCircuitSelect.addEventListener('change', async function() {
                const circuitId = this.value;
                await loadSchools(circuitId, currentSchoolSelect, 'current_school_loading', 'current_school_fallback');
            });
        }
    }
    
    // Desired Region change -> load circuits
    if (desiredRegionSelect) {
        desiredRegionSelect.addEventListener('change', async function() {
            const regionId = this.value;
            desiredSchoolSelect.innerHTML = '<option value="">-- Select Circuit First --</option>';
            desiredSchoolSelect.disabled = true;
            document.getElementById('desired_school_fallback')?.classList.add('hidden');
            
            await loadCircuits(regionId, desiredCircuitSelect, 'desired_circuit_loading', 'desired_school_fallback');
            desiredCircuitSelect.disabled = !regionId;
        });
    }
    
    // Desired Circuit change -> load schools
    if (desiredCircuitSelect) {
        desiredCircuitSelect.addEventListener('change', async function() {
            const circuitId = this.value;
            if (!anySchoolCheckbox?.checked) {
                await loadSchools(circuitId, desiredSchoolSelect, 'desired_school_loading', 'desired_school_fallback');
            }
        });
    }
    
    if (anySchoolCheckbox) {
        anySchoolCheckbox.addEventListener('change', function() {
            if (this.checked) {
                schoolSelectWrapper?.classList.add('opacity-50');
                desiredSchoolSelect.disabled = true;
                desiredSchoolSelect.value = '';
                if (preferredSchoolText) preferredSchoolText.value = 'Any school';
            } else {
                schoolSelectWrapper?.classList.remove('opacity-50');
                if (desiredCircuitSelect?.value) {
                    desiredSchoolSelect.disabled = false;
                }
                if (preferredSchoolText) preferredSchoolText.value = '';
            }
        });
    }
    
    async function loadCircuits(regionId, selectElement, loadingId, fallbackId, preselectedId = null) {
        if (!regionId || !selectElement) {
            if (selectElement) {
                selectElement.innerHTML = '<option value="">-- Select Region First --</option>';
                selectElement.disabled = true;
            }
            return;
        }
        
        const loadingEl = document.getElementById(loadingId);
        const fallbackEl = fallbackId ? document.getElementById(fallbackId) : null;
        
        selectElement.innerHTML = '<option value="">Loading circuits...</option>';
        if (loadingEl) loadingEl.classList.remove('hidden');
        if (fallbackEl) fallbackEl.classList.add('hidden');
        
        try {
            const response = await fetch(`${BASE_PATH}/api/locations/circuits.php?region_id=${regionId}`);
            const data = await response.json();
            
            if (loadingEl) loadingEl.classList.add('hidden');
            
            if (data.success && (data.data?.length > 0 || data.circuits?.length > 0)) {
                const circuits = data.data || data.circuits;
                selectElement.innerHTML = '<option value="">-- Select Circuit --</option>';
                circuits.forEach(circuit => {
                    const option = document.createElement('option');
                    option.value = circuit.id;
                    option.textContent = circuit.circuit_name || circuit.name;
                    if (preselectedId && circuit.id == preselectedId) {
                        option.selected = true;
                    }
                    selectElement.appendChild(option);
                });
                selectElement.disabled = false;
            } else {
                selectElement.innerHTML = '<option value="">-- No circuits available --</option>';
                selectElement.disabled = true;
                if (fallbackEl) {
                    fallbackEl.textContent = 'No circuits found for this region';
                    fallbackEl.classList.remove('hidden');
                }
            }
        } catch (e) {
            console.error('Error loading circuits:', e);
            if (loadingEl) loadingEl.classList.add('hidden');
            selectElement.innerHTML = '<option value="">-- Error loading circuits --</option>';
            selectElement.disabled = true;
        }
    }
    
    async function loadSchools(circuitId, selectElement, loadingId, fallbackId, preselectedId = null) {
        if (!circuitId || !selectElement) {
            if (selectElement) {
                selectElement.innerHTML = '<option value="">-- Select Circuit First --</option>';
                selectElement.disabled = true;
            }
            return;
        }
        
        const loadingEl = document.getElementById(loadingId);
        const fallbackEl = fallbackId ? document.getElementById(fallbackId) : null;
        
        selectElement.innerHTML = '<option value="">Loading schools...</option>';
        if (loadingEl) loadingEl.classList.remove('hidden');
        if (fallbackEl) fallbackEl.classList.add('hidden');
        
        try {
            const response = await fetch(`${BASE_PATH}/api/locations/schools.php?circuit_id=${circuitId}`);
            const data = await response.json();
            
            if (loadingEl) loadingEl.classList.add('hidden');
            
            if (data.success && (data.data?.length > 0 || data.schools?.length > 0)) {
                const schools = data.data || data.schools;
                selectElement.innerHTML = '<option value="">-- Select School --</option>';
                schools.forEach(school => {
                    const option = document.createElement('option');
                    option.value = school.id;
                    option.textContent = school.name + (school.type ? ` (${school.type})` : '');
                    if (preselectedId && school.id == preselectedId) {
                        option.selected = true;
                    }
                    selectElement.appendChild(option);
                });
                selectElement.disabled = false;
            } else {
                selectElement.innerHTML = '<option value="">-- No schools available --</option>';
                selectElement.disabled = true;
                if (fallbackEl) {
                    fallbackEl.textContent = 'No schools found in this circuit';
                    fallbackEl.classList.remove('hidden');
                }
            }
        } catch (e) {
            console.error('Error loading schools:', e);
            if (loadingEl) loadingEl.classList.add('hidden');
            selectElement.innerHTML = '<option value="">-- Error loading schools --</option>';
            selectElement.disabled = true;
        }
    }
    
    // Form submission
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const errorsDiv = document.getElementById('form-errors');
            errorsDiv.classList.add('hidden');
            errorsDiv.innerHTML = '';
            
            const submitBtn = document.getElementById('submit-btn');
            const originalHTML = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<div class="loading-spinner"></div><span>Creating...</span>';
            
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());
            
            const errors = [];
            if (!data.current_region_id) errors.push('Please select your current region');
            if (!data.current_school_id) errors.push('Please select your current school');
            if (!data.desired_region_id) errors.push('Please select your desired region');
            
            if (errors.length > 0) {
                errorsDiv.innerHTML = '<ul class="list-disc list-inside"><li>' + errors.join('</li><li>') + '</li></ul>';
                errorsDiv.classList.remove('hidden');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHTML;
                if (typeof lucide !== 'undefined') lucide.createIcons();
                return;
            }
            
            if (data.any_school === '1') {
                data.desired_school_id = null;
                data.preferred_school_text = 'Any school';
            }
            
            try {
                const response = await fetch(`${BASE_PATH}/api/transfer/create.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Otherwise redirect to requests page
                    if (result.redirect_to_subscription) {
                        alert(result.message || 'Transfer request created! Redirecting to upgrade options...');
                        window.location.href = `${BASE_PATH}/dashboard/subscription`;
                    } else {
                        alert(result.message || 'Transfer request created successfully!');
                        window.location.href = `${BASE_PATH}/dashboard/requests`;
                    }
                } else {
                    errorsDiv.innerHTML = '<p>' + (result.message || 'An error occurred. Please try again.') + '</p>';
                    errorsDiv.classList.remove('hidden');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalHTML;
                    if (typeof lucide !== 'undefined') lucide.createIcons();
                }
            } catch (e) {
                console.error('Error:', e);
                errorsDiv.innerHTML = '<p>Connection error. Please check your internet and try again.</p>';
                errorsDiv.classList.remove('hidden');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHTML;
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
        });
    }
});
</script>

</body>
</html>
