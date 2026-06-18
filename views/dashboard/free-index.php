<?php
/**
 * Free Dashboard - Modern Design with Upgrade Prompts
 * Extracted from index.php for plan-based routing
 */

// Check if already included via router, otherwise require dependencies
if (!isset($user) || !isset($userId)) {
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    require_once __DIR__ . '/../../includes/PlanHelper.php';
    
    requireLogin();
    
    $user = getCurrentUser();
    $userId = $user['id'];
}

// Get user plan
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$planDisplayName = PlanHelper::getDisplayName($userPlan);
$isPremium = PlanHelper::isPremium($userPlan);
$isStandard = PlanHelper::isStandardOrHigher($userPlan) && !$isPremium;
$isFree = !PlanHelper::isStandardOrHigher($userPlan);
$isEscrowEnabled = PlanHelper::hasFeatureAccess($userPlan, 'escrow');
$userRole = ucfirst(strtolower($user['role'] ?? 'teacher'));

// Role colors - Premium palette with glows (including new staff roles)
$roleColors = [
    'teacher'          => ['gradient' => 'from-blue-500 to-indigo-600', 'bg' => 'bg-blue-500', 'text' => 'text-blue-600', 'light' => 'bg-blue-50', 'border' => 'border-blue-200', 'ring' => 'ring-blue-500/20', 'accent' => 'blue', 'glow' => 'shadow-blue-500/25', 'hex' => '#3b82f6'],
    'hod'              => ['gradient' => 'from-violet-500 to-purple-600', 'bg' => 'bg-violet-500', 'text' => 'text-violet-600', 'light' => 'bg-violet-50', 'border' => 'border-violet-200', 'ring' => 'ring-violet-500/20', 'accent' => 'violet', 'glow' => 'shadow-violet-500/25', 'hex' => '#8b5cf6'],
    'principal'        => ['gradient' => 'from-emerald-500 to-teal-600', 'bg' => 'bg-emerald-500', 'text' => 'text-emerald-600', 'light' => 'bg-emerald-50', 'border' => 'border-emerald-200', 'ring' => 'ring-emerald-500/20', 'accent' => 'emerald', 'glow' => 'shadow-emerald-500/25', 'hex' => '#10b981'],
    'deputy_principal' => ['gradient' => 'from-cyan-500 to-blue-600', 'bg' => 'bg-cyan-500', 'text' => 'text-cyan-600', 'light' => 'bg-cyan-50', 'border' => 'border-cyan-200', 'ring' => 'ring-cyan-500/20', 'accent' => 'cyan', 'glow' => 'shadow-cyan-500/25', 'hex' => '#06b6d4'],
    'secretary'        => ['gradient' => 'from-rose-500 to-pink-600', 'bg' => 'bg-rose-500', 'text' => 'text-rose-600', 'light' => 'bg-rose-50', 'border' => 'border-rose-200', 'ring' => 'ring-rose-500/20', 'accent' => 'rose', 'glow' => 'shadow-rose-500/25', 'hex' => '#f43f5e'],
    'catering_matron'  => ['gradient' => 'from-amber-500 to-orange-600', 'bg' => 'bg-amber-500', 'text' => 'text-amber-600', 'light' => 'bg-amber-50', 'border' => 'border-amber-200', 'ring' => 'ring-amber-500/20', 'accent' => 'amber', 'glow' => 'shadow-amber-500/25', 'hex' => '#f59e0b'],
    'chief_matron'     => ['gradient' => 'from-purple-500 to-violet-600', 'bg' => 'bg-purple-500', 'text' => 'text-purple-600', 'light' => 'bg-purple-50', 'border' => 'border-purple-200', 'ring' => 'ring-purple-500/20', 'accent' => 'purple', 'glow' => 'shadow-purple-500/25', 'hex' => '#a855f7'],
    'household_matron' => ['gradient' => 'from-teal-500 to-cyan-600', 'bg' => 'bg-teal-500', 'text' => 'text-teal-600', 'light' => 'bg-teal-50', 'border' => 'border-teal-200', 'ring' => 'ring-teal-500/20', 'accent' => 'teal', 'glow' => 'shadow-teal-500/25', 'hex' => '#14b8a6'],
    'childcare_matron' => ['gradient' => 'from-pink-500 to-rose-600', 'bg' => 'bg-pink-500', 'text' => 'text-pink-600', 'light' => 'bg-pink-50', 'border' => 'border-pink-200', 'ring' => 'ring-pink-500/20', 'accent' => 'pink', 'glow' => 'shadow-pink-500/25', 'hex' => '#ec4899'],
    'cleaner'          => ['gradient' => 'from-green-500 to-emerald-600', 'bg' => 'bg-green-500', 'text' => 'text-green-600', 'light' => 'bg-green-50', 'border' => 'border-green-200', 'ring' => 'ring-green-500/20', 'accent' => 'green', 'glow' => 'shadow-green-500/25', 'hex' => '#22c55e'],
    'clerk'            => ['gradient' => 'from-slate-500 to-gray-600', 'bg' => 'bg-slate-500', 'text' => 'text-slate-600', 'light' => 'bg-slate-50', 'border' => 'border-slate-200', 'ring' => 'ring-slate-500/20', 'accent' => 'slate', 'glow' => 'shadow-slate-500/25', 'hex' => '#64748b'],
];
$roleColor = $roleColors[strtolower($userRole)] ?? $roleColors['teacher'];

// Plan colors
$planColors = [
    'free' => ['gradient' => 'from-slate-400 to-slate-500', 'badge' => 'bg-slate-100 text-slate-600', 'glow' => ''],
    'standard' => ['gradient' => 'from-blue-500 to-indigo-600', 'badge' => 'bg-blue-100 text-blue-700', 'glow' => 'shadow-blue-500/20'],
    'premium' => ['gradient' => 'from-amber-400 to-orange-500', 'badge' => 'bg-gradient-to-r from-amber-100 to-yellow-100 text-amber-800', 'glow' => 'shadow-amber-500/30'],
];
$planColor = $planColors[strtolower($userPlan)] ?? $planColors['free'];

// User stats with XP system
try {
    $stmt = $pdo->prepare("SELECT u.*, p.bio FROM users u LEFT JOIN profiles p ON u.id = p.user_id WHERE u.id = ?");
    $stmt->execute([$userId]);
    $fullUser = $stmt->fetch() ?: $user;
    
    // Profile strength calculation
    $fields = [
        'name' => !empty($fullUser['name']),
        'email' => !empty($fullUser['email']),
        'phone' => !empty($fullUser['phone']),
        'gender' => !empty($fullUser['gender']),
        'bio' => !empty($fullUser['bio'] ?? ''),
        'avatar' => !empty($fullUser['profile_picture_url'] ?? '')
    ];
    $profileStrength = round((count(array_filter($fields)) / count($fields)) * 100);
    
    // Stats
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM transfer_requests WHERE user_id = ?");
    $stmt->execute([$userId]);
    $myRequestsCount = (int)$stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    $unreadMessages = (int)$stmt->fetchColumn();
    
    // XP Calculation
    $xp = ($profileStrength >= 80 ? 100 : 0) + ($myRequestsCount * 50) + ($unreadMessages * 10);
    $userLevel = min(50, 1 + floor($xp / 200));
    $xpToNextLevel = 200 - ($xp % 200);
    $xpProgress = (($xp % 200) / 200) * 100;
    
    // Get view count
    $viewCount = 0;
    try {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(view_count), 0) FROM transfer_requests WHERE user_id = ?");
        $stmt->execute([$userId]);
        $viewCount = (int)$stmt->fetchColumn();
    } catch (Exception $e) {}
    
    // Daily streak
    $dailyStreak = min(30, max(1, floor($myRequestsCount / 2) + 1));
    
    // Escrow stats for premium
    $escrowStats = ['active' => 0, 'held' => 0, 'completed' => 0];
    if ($isPremium) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM escrow_offers WHERE (payer_id = ? OR payee_id = ?) AND status NOT IN ('completed','cancelled','expired')");
            $stmt->execute([$userId, $userId]);
            $escrowStats['active'] = (int)$stmt->fetchColumn();
            
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM escrow_offers WHERE (payer_id = ? OR payee_id = ?) AND status IN ('pop_verified','documents_pending')");
            $stmt->execute([$userId, $userId]);
            $escrowStats['held'] = (float)$stmt->fetchColumn();
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM escrow_offers WHERE (payer_id = ? OR payee_id = ?) AND status = 'completed'");
            $stmt->execute([$userId, $userId]);
            $escrowStats['completed'] = (int)$stmt->fetchColumn();
        } catch (Exception $e) {}
    }
} catch (Exception $e) {
    $fullUser = $user;
    $profileStrength = 50;
    $myRequestsCount = 0;
    $unreadMessages = 0;
    $userLevel = 1;
    $xp = 0;
    $xpProgress = 0;
    $viewCount = 0;
    $dailyStreak = 1;
    $escrowStats = ['active' => 0, 'held' => 0, 'completed' => 0];
}

// Level titles
$levelTitles = [
    1 => 'Newcomer', 5 => 'Explorer', 10 => 'Connector', 
    20 => 'Expert', 30 => 'Master', 40 => 'Legend', 50 => 'Champion'
];
$levelTitle = 'Newcomer';
foreach ($levelTitles as $lvl => $title) {
    if ($userLevel >= $lvl) $levelTitle = $title;
}

// Avatar
$gender = strtolower($fullUser['gender'] ?? 'male');
$avatarUrl = !empty($fullUser['profile_picture_url']) 
    ? $fullUser['profile_picture_url'] 
    : BASE_PATH . '/assets/images/avatars/' . ($gender === 'female' ? 'female' : 'male') . '.webp';

// Get active adverts
$adverts = [];
try {
    $stmt = $pdo->query("SELECT * FROM adverts WHERE status = 'active' AND (expires_at IS NULL OR expires_at > NOW()) ORDER BY RAND() LIMIT 10");
    $adverts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Current path for navigation
$currentPath = $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Dashboard - iTransfer Namibia</title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_PATH ?>/public/favicon.svg">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Added unified dashboard CSS -->
    <link rel="stylesheet" href="<?= BASE_PATH ?>/public/css/dashboard.css">
    <style>
        * { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        
        /* Glass Effects */
        .glass { background: rgba(255,255,255,0.85); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); }
        .glass-dark { background: rgba(15,23,42,0.85); backdrop-filter: blur(20px); }
        
        /* Scrollbar */
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 3px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
        
        /* Safe area */
        .pb-safe { padding-bottom: max(5.5rem, env(safe-area-inset-bottom)); }
        .safe-area-pb { padding-bottom: max(5.5rem, env(safe-area-inset-bottom)); }
        
        /* Animations */
        @keyframes fadeInUp { 
            from { opacity: 0; transform: translateY(20px); } 
            to { opacity: 1; transform: translateY(0); } 
        }
        @keyframes slideInRight { 
            from { opacity: 0; transform: translateX(-20px); } 
            to { opacity: 1; transform: translateX(0); } 
        }
        @keyframes scaleIn { 
            from { opacity: 0; transform: scale(0.95); } 
            to { opacity: 1; transform: scale(1); } 
        }
        @keyframes pulse-glow {
            0%, 100% { box-shadow: 0 0 20px rgba(59, 130, 246, 0.3); }
            50% { box-shadow: 0 0 40px rgba(59, 130, 246, 0.5); }
        }
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
        }
        @keyframes countUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        @keyframes planUpgrade {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); box-shadow: 0 0 30px rgba(251, 191, 36, 0.5); }
            100% { transform: scale(1); }
        }
        
        .animate-fade-in-up { animation: fadeInUp 0.5s ease-out forwards; opacity: 0; }
        .animate-slide-in { animation: slideInRight 0.4s ease-out forwards; opacity: 0; }
        .animate-scale-in { animation: scaleIn 0.3s ease-out forwards; opacity: 0; }
        .animate-pulse-glow { animation: pulse-glow 2s ease-in-out infinite; }
        .animate-float { animation: float 3s ease-in-out infinite; }
        .animate-count { animation: countUp 0.6s ease-out forwards; }
        .animate-gradient { background-size: 200% 200%; animation: gradientShift 3s ease infinite; }
        .animate-plan-upgrade { animation: planUpgrade 0.6s ease-out; }
        
        /* Skeleton loader */
        .skeleton {
            background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
        }
        
        /* Card Effects */
        .card-hover { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .card-hover:hover { transform: translateY(-4px); box-shadow: 0 20px 40px -12px rgba(0,0,0,0.15); }
        
        /* Premium glow */
        .premium-glow {
            background: linear-gradient(135deg, #fbbf24, #f59e0b, #d97706);
            box-shadow: 0 0 30px rgba(251, 191, 36, 0.4);
        }
        
        /* Button press effect */
        .btn-press:active { transform: scale(0.97); }
        
        /* Progress ring */
        .progress-ring { transform: rotate(-90deg); }
        
        /* Command palette */
        .command-palette { animation: scaleIn 0.15s ease-out; }
        
        /* Online indicator pulse */
        .online-pulse { animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
        
        /* Transfer card special effects */
        .transfer-card {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .transfer-card:hover {
            transform: translateY(-6px) scale(1.01);
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.2);
        }
        .transfer-card:hover .card-avatar {
            transform: scale(1.1);
        }
        .card-avatar {
            transition: transform 0.3s ease;
        }
        
        /* Match percentage ring */
        .match-ring {
            background: conic-gradient(var(--ring-color) calc(var(--percent) * 3.6deg), #e2e8f0 0deg);
        }
        
        /* Plan badge styles */
        .plan-badge-free { background: linear-gradient(135deg, #94a3b8, #64748b); }
        .plan-badge-standard { background: linear-gradient(135deg, #3b82f6, #6366f1); }
        .plan-badge-premium { background: linear-gradient(135deg, #f59e0b, #eab308); }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-screen selection:bg-blue-100 selection:text-blue-900">

    <!-- Added plan update notification toast -->
    <div id="plan-update-toast" class="fixed top-4 right-4 z-[200] hidden">
        <div class="bg-gradient-to-r from-amber-500 to-yellow-500 text-slate-900 px-6 py-4 rounded-2xl shadow-2xl flex items-center gap-3 animate-plan-upgrade">
            <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center">
                <i data-lucide="crown" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="font-bold">Plan Upgraded!</p>
                <p class="text-sm opacity-90" id="plan-update-message">Your plan has been updated.</p>
            </div>
            <button onclick="hidePlanUpdateToast()" class="ml-2 p-1 hover:bg-white/20 rounded-lg">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    </div>

    <!-- Command Palette (Cmd+K) -->
    <div id="command-palette" class="fixed inset-0 z-[100] hidden">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="closeCommandPalette()"></div>
        <div class="absolute top-[20%] left-1/2 -translate-x-1/2 w-full max-w-xl px-4">
            <div class="command-palette bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
                <div class="flex items-center gap-3 px-4 py-4 border-b border-slate-100">
                    <i data-lucide="search" class="w-5 h-5 text-slate-400"></i>
                    <input type="text" id="command-input" placeholder="Type a command or search..." class="flex-1 bg-transparent text-lg outline-none placeholder:text-slate-400">
                    <kbd class="hidden sm:inline-flex items-center gap-1 px-2 py-1 bg-slate-100 text-slate-500 text-xs font-medium rounded">ESC</kbd>
                </div>
                <div id="command-results" class="max-h-80 overflow-y-auto p-2">
                    <p class="px-3 py-2 text-xs font-semibold text-slate-400 uppercase">Quick Actions</p>
                    <a href="<?= BASE_PATH ?>/dashboard/create-request" class="flex items-center gap-3 px-3 py-3 rounded-xl hover:bg-slate-50 transition group">
                        <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                            <i data-lucide="plus" class="w-5 h-5 text-green-600"></i>
                        </div>
                        <div class="flex-1">
                            <p class="font-semibold text-slate-900">Create New Request</p>
                            <p class="text-sm text-slate-500">Post a new transfer request</p>
                        </div>
                        <kbd class="px-2 py-1 bg-slate-100 text-slate-500 text-xs rounded">N</kbd>
                    </a>
                    <a href="<?= BASE_PATH ?>/dashboard/browse" class="flex items-center gap-3 px-3 py-3 rounded-xl hover:bg-slate-50 transition group">
                        <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                            <i data-lucide="search" class="w-5 h-5 text-blue-600"></i>
                        </div>
                        <div class="flex-1">
                            <p class="font-semibold text-slate-900">Browse Transfers</p>
                            <p class="text-sm text-slate-500">Find transfer opportunities</p>
                        </div>
                        <kbd class="px-2 py-1 bg-slate-100 text-slate-500 text-xs rounded">B</kbd>
                    </a>
                    <a href="<?= BASE_PATH ?>/dashboard/chat" class="flex items-center gap-3 px-3 py-3 rounded-xl hover:bg-slate-50 transition group">
                        <div class="w-10 h-10 bg-violet-100 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                            <i data-lucide="message-circle" class="w-5 h-5 text-violet-600"></i>
                        </div>
                        <div class="flex-1">
                            <p class="font-semibold text-slate-900">Messages</p>
                            <p class="text-sm text-slate-500">View your conversations</p>
                        </div>
                        <kbd class="px-2 py-1 bg-slate-100 text-slate-500 text-xs rounded">M</kbd>
                    </a>
                    <a href="<?= BASE_PATH ?>/dashboard/profile" class="flex items-center gap-3 px-3 py-3 rounded-xl hover:bg-slate-50 transition group">
                        <div class="w-10 h-10 bg-rose-100 rounded-xl flex items-center justify-center group-hover:scale-110 transition">
                            <i data-lucide="user" class="w-5 h-5 text-rose-600"></i>
                        </div>
                        <div class="flex-1">
                            <p class="font-semibold text-slate-900">Profile Settings</p>
                            <p class="text-sm text-slate-500">Update your profile</p>
                        </div>
                        <kbd class="px-2 py-1 bg-slate-100 text-slate-500 text-xs rounded">P</kbd>
                    </a>
                </div>
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <div class="flex items-center gap-4">
                        <span class="flex items-center gap-1"><i data-lucide="arrow-up" class="w-3 h-3"></i><i data-lucide="arrow-down" class="w-3 h-3"></i> Navigate</span>
                        <span class="flex items-center gap-1"><i data-lucide="corner-down-left" class="w-3 h-3"></i> Select</span>
                    </div>
                    <span>Press <kbd class="px-1.5 py-0.5 bg-white border border-slate-200 rounded text-[10px]">ESC</kbd> to close</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Header -->
    <header class="lg:hidden fixed top-0 inset-x-0 z-50 glass border-b border-slate-200/60">
        <div class="flex items-center justify-between px-4 py-3">
            <button id="mobile-menu-btn" class="p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition btn-press">
                <i data-lucide="menu" class="w-6 h-6"></i>
            </button>
            <a href="<?= BASE_PATH ?>/dashboard" class="flex items-center gap-2">
                <div class="w-9 h-9 bg-gradient-to-br <?= $roleColor['gradient'] ?> rounded-xl flex items-center justify-center shadow-lg">
                    <img src="<?= BASE_PATH ?>/assets/logo.svg" alt="iTransfer" class="h-5 w-5 brightness-0 invert" onerror="this.style.display='none'">
                </div>
                <span class="font-black text-lg bg-gradient-to-r <?= $roleColor['gradient'] ?> bg-clip-text text-transparent">iTransfer</span>
            </a>
            <div class="flex items-center gap-2">
                <!-- Added real-time plan badge in header -->
                <span id="mobile-plan-badge" class="px-2 py-1 <?= $planColor['badge'] ?> text-[10px] font-bold rounded-full"><?= $planDisplayName ?></span>
                <button onclick="openCommandPalette()" class="p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition btn-press">
                    <i data-lucide="search" class="w-5 h-5"></i>
                </button>
                <a href="<?= BASE_PATH ?>/dashboard/notifications" class="relative p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition btn-press">
                    <i data-lucide="bell" class="w-5 h-5"></i>
                    <?php if ($unreadMessages > 0): ?>
                    <span class="absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-red-500 rounded-full ring-2 ring-white online-pulse"></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </header>

    <div class="flex min-h-screen pt-14 lg:pt-0">
        
        <!-- Sidebar -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-72 bg-white border-r border-slate-100 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-out flex flex-col shadow-2xl lg:shadow-none">
            
            <!-- Logo -->
            <div class="p-5 border-b border-slate-100">
                <a href="<?= BASE_PATH ?>/dashboard" class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br <?= $roleColor['gradient'] ?> rounded-xl flex items-center justify-center shadow-lg">
                        <img src="<?= BASE_PATH ?>/assets/logo.svg" alt="Logo" class="h-7 w-7 brightness-0 invert" onerror="this.innerHTML='<span class=\'text-white font-black text-lg\'>iT</span>'">
                    </div>
                    <div>
                        <h1 class="font-black text-xl text-slate-900">iTransfer</h1>
                        <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-widest">Namibia</p>
                    </div>
                </a>
                <button id="close-sidebar" class="lg:hidden absolute top-5 right-4 p-2 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            
            <!-- Gamification Profile Card -->
            <div class="p-4 border-b border-slate-100">
                <div class="relative bg-gradient-to-br from-slate-50 to-white rounded-2xl border border-slate-100 p-4 overflow-hidden">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br <?= $roleColor['gradient'] ?> opacity-5 rounded-full blur-2xl"></div>
                    
                    <div class="relative flex items-center gap-3 mb-4">
                        <div class="relative">
                            <div class="w-16 h-16 rounded-2xl bg-gradient-to-br <?= $roleColor['gradient'] ?> p-0.5 shadow-lg">
                                <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Avatar" class="w-full h-full rounded-xl object-cover bg-white">
                            </div>
                            <div class="absolute -bottom-1 -right-1 w-7 h-7 bg-gradient-to-br from-slate-800 to-slate-900 rounded-lg flex items-center justify-center text-white text-xs font-black shadow-lg border-2 border-white">
                                <?= $userLevel ?>
                            </div>
                            <?php if ($isPremium): ?>
                            <div class="absolute -top-1 -right-1 w-6 h-6 premium-glow rounded-full flex items-center justify-center">
                                <i data-lucide="crown" class="w-3.5 h-3.5 text-white"></i>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="flex-1 min-w-0">
                            <h3 class="font-bold text-slate-900 truncate"><?= htmlspecialchars($fullUser['name']) ?></h3>
                            <p class="text-xs text-slate-500 font-medium"><?= $levelTitle ?></p>
                            <div class="flex items-center gap-1.5 mt-1.5">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 <?= $roleColor['light'] ?> <?= $roleColor['text'] ?> text-[10px] font-bold rounded-md">
                                    <?= $userRole ?>
                                </span>
                                <!-- Plan badge with data attribute for real-time updates -->
                                <span id="sidebar-plan-badge" data-plan="<?= strtolower($userPlan) ?>" class="px-2 py-0.5 <?= $planColor['badge'] ?> text-[10px] font-bold rounded-md"><?= $planDisplayName ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- XP Progress Bar -->
                    <div class="mb-4">
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="text-slate-500 font-medium flex items-center gap-1">
                                <i data-lucide="zap" class="w-3 h-3 text-amber-500"></i>
                                <?= number_format($xp) ?> XP
                            </span>
                            <span class="text-slate-400"><?= $xpToNextLevel ?> to Lv<?= $userLevel + 1 ?></span>
                        </div>
                        <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r <?= $roleColor['gradient'] ?> rounded-full transition-all duration-1000 ease-out" style="width: <?= $xpProgress ?>%"></div>
                        </div>
                    </div>
                    
                    <!-- Quick Stats Grid -->
                    <div class="grid grid-cols-3 gap-2">
                        <div class="bg-white rounded-xl p-2.5 text-center border border-slate-100 shadow-sm">
                            <p class="text-lg font-black text-slate-900"><?= $myRequestsCount ?></p>
                            <p class="text-[9px] text-slate-500 font-semibold uppercase">Requests</p>
                        </div>
                        <div class="bg-white rounded-xl p-2.5 text-center border border-slate-100 shadow-sm">
                            <p class="text-lg font-black <?= $unreadMessages > 0 ? 'text-red-500' : 'text-slate-900' ?>"><?= $unreadMessages ?></p>
                            <p class="text-[9px] text-slate-500 font-semibold uppercase">Unread</p>
                        </div>
                        <div class="bg-white rounded-xl p-2.5 text-center border border-slate-100 shadow-sm">
                            <div class="flex items-center justify-center gap-0.5">
                                <i data-lucide="flame" class="w-4 h-4 text-orange-500"></i>
                                <p class="text-lg font-black text-orange-500"><?= $dailyStreak ?></p>
                            </div>
                            <p class="text-[9px] text-slate-500 font-semibold uppercase">Streak</p>
                        </div>
                    </div>
                    
                    <!-- Profile Strength -->
                    <div class="mt-3 pt-3 border-t border-slate-100">
                        <div class="flex items-center justify-between text-[10px] mb-1">
                            <span class="text-slate-500 font-medium">Profile Strength</span>
                            <span class="font-bold <?= $profileStrength >= 80 ? 'text-green-600' : ($profileStrength >= 50 ? 'text-amber-600' : 'text-red-500') ?>"><?= $profileStrength ?>%</span>
                        </div>
                        <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-700 <?= $profileStrength >= 80 ? 'bg-green-500' : ($profileStrength >= 50 ? 'bg-amber-500' : 'bg-red-500') ?>" style="width: <?= $profileStrength ?>%"></div>
                        </div>
                        <?php if ($profileStrength < 100): ?>
                        <a href="<?= BASE_PATH ?>/dashboard/profile" class="mt-2 text-[10px] <?= $roleColor['text'] ?> hover:underline font-semibold flex items-center gap-1">
                            Complete your profile <i data-lucide="arrow-right" class="w-3 h-3"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto p-3 space-y-1 custom-scrollbar">
                <?php
                $menuItems = [
                    ['url' => '/dashboard', 'icon' => 'layout-dashboard', 'label' => 'Dashboard', 'exact' => true],
                    ['url' => '/dashboard/browse', 'icon' => 'compass', 'label' => 'Browse Transfers'],
                    ['url' => '/dashboard/matches', 'icon' => 'zap', 'label' => 'My Matches'],
                    ['url' => '/dashboard/requests', 'icon' => 'file-text', 'label' => 'My Requests'],
                    ['url' => '/dashboard/chat', 'icon' => 'message-circle', 'label' => 'Messages', 'badge' => $unreadMessages],
                    ['url' => '/dashboard/map', 'icon' => 'map-pin', 'label' => 'Transfer Map'],
                ];
                
                foreach ($menuItems as $item):
                    $isActive = isset($item['exact']) ? ($currentPath === BASE_PATH . $item['url'] || $currentPath === BASE_PATH . $item['url'] . '/') : strpos($currentPath, BASE_PATH . $item['url']) === 0;
                ?>
                <a href="<?= BASE_PATH . $item['url'] ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all btn-press <?= $isActive ? 'bg-gradient-to-r ' . $roleColor['gradient'] . ' text-white shadow-lg' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' ?>">
                    <i data-lucide="<?= $item['icon'] ?>" class="w-5 h-5 <?= $isActive ? 'text-white' : 'text-slate-400' ?>"></i>
                    <span class="flex-1"><?= $item['label'] ?></span>
                    <?php if (isset($item['badge']) && $item['badge'] > 0): ?>
                    <span class="<?= $isActive ? 'bg-white/20 text-white' : 'bg-red-500 text-white' ?> text-[10px] font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center"><?= $item['badge'] ?></span>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
                
                <?php if ($isEscrowEnabled): ?>
                <a href="<?= BASE_PATH ?>/dashboard/escrow" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold bg-gradient-to-r from-amber-50 to-yellow-50 text-amber-700 border border-amber-200 hover:from-amber-100 hover:to-yellow-100 transition mt-3 btn-press">
                    <i data-lucide="shield-check" class="w-5 h-5 text-amber-500"></i>
                    <span class="flex-1">Escrow</span>
                    <i data-lucide="sparkles" class="w-4 h-4 text-amber-400"></i>
                </a>
                <?php endif; ?>
                
                <div class="pt-3 mt-3 border-t border-slate-100">
                    <a href="<?= BASE_PATH ?>/dashboard/profile" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-50 transition btn-press">
                        <i data-lucide="user" class="w-5 h-5 text-slate-400"></i> Profile
                    </a>
                    <a href="<?= BASE_PATH ?>/dashboard/subscription" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-50 transition btn-press">
                        <i data-lucide="credit-card" class="w-5 h-5 text-slate-400"></i> Subscription
                    </a>
                    <a href="<?= BASE_PATH ?>/logout" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-red-600 hover:bg-red-50 transition btn-press">
                        <i data-lucide="log-out" class="w-5 h-5 text-red-400"></i> Logout
                    </a>
                </div>
            </nav>
            
            <!-- Upgrade CTA for Free Users -->
            <?php if ($isFree): ?>
            <div class="p-4 border-t border-slate-100">
                <a href="<?= BASE_PATH ?>/dashboard/subscription" class="flex items-center gap-3 px-4 py-3.5 rounded-2xl font-bold text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 shadow-lg shadow-violet-500/25 group transition-all btn-press">
                    <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="rocket" class="w-5 h-5"></i>
                    </div>
                    <div class="flex-1">
                        <span class="block text-sm">Upgrade to Pro</span>
                        <span class="block text-[10px] text-violet-200">Unlock all features</span>
                    </div>
                    <i data-lucide="arrow-right" class="w-5 h-5 group-hover:translate-x-1 transition-transform"></i>
                </a>
            </div>
            <?php endif; ?>
        </aside>

        <div id="sidebar-overlay" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-30 hidden lg:hidden" onclick="closeSidebar()"></div>

        <!-- Main Content -->
        <main class="flex-1 lg:ml-72 pb-safe">
            
            <!-- Desktop Header -->
            <header class="hidden lg:flex sticky top-0 z-20 glass border-b border-slate-200/60 px-6 py-4 items-center justify-between">
                <div>
                    <h2 class="text-2xl font-black text-slate-900">Welcome back, <?= htmlspecialchars(explode(' ', $fullUser['name'])[0]) ?></h2>
                    <p class="text-sm text-slate-500 font-medium">Here's what's happening with your transfers</p>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Desktop plan badge -->
                    <span id="desktop-plan-badge" class="px-3 py-1.5 <?= $planColor['badge'] ?> text-xs font-bold rounded-full"><?= $planDisplayName ?> Plan</span>
                    <button onclick="openCommandPalette()" class="flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 rounded-xl text-slate-600 font-medium transition btn-press">
                        <i data-lucide="search" class="w-4 h-4"></i>
                        <span class="hidden xl:inline">Search</span>
                        <kbd class="hidden xl:inline-flex items-center gap-0.5 px-1.5 py-0.5 bg-white text-slate-400 text-xs rounded border border-slate-200">
                            <span class="text-xs">Ctrl</span>K
                        </kbd>
                    </button>
                    <a href="<?= BASE_PATH ?>/dashboard/create-request" class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r <?= $roleColor['gradient'] ?> text-white rounded-xl font-bold shadow-lg hover:shadow-xl transition-all btn-press">
                        <i data-lucide="plus" class="w-5 h-5"></i> New Request
                    </a>
                </div>
            </header>

            <div class="p-4 lg:p-6 space-y-6">
                
                <!-- Upgrade Banner for Free Users -->
                <?php if ($isFree): ?>
                <div class="relative bg-gradient-to-r from-violet-600 via-purple-600 to-indigo-600 rounded-2xl p-6 overflow-hidden shadow-xl animate-fade-in-up animate-gradient">
                    <div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48ZyBmaWxsPSJub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxwYXRoIGQ9Ik0wIDBoNjB2NjBIMHoiLz48cGF0aCBkPSJNMzYgMzRoLTJ2LTRoMnY0em0wLThoLTJ2LTRoMnY0eiIgZmlsbD0iI2ZmZiIgZmlsbC1vcGFjaXR5PSIuMDUiLz48L2c+PC9zdmc+')] opacity-30"></div>
                    <div class="relative flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 bg-white/20 rounded-2xl flex items-center justify-center animate-float">
                                <i data-lucide="crown" class="w-7 h-7 text-amber-300"></i>
                            </div>
                            <div>
                                <h3 class="text-xl font-black text-white">Unlock Premium Features</h3>
                                <p class="text-violet-200 text-sm">Get unlimited transfers, escrow protection, and priority matching</p>
                            </div>
                        </div>
                        <a href="<?= BASE_PATH ?>/dashboard/subscription" class="shrink-0 inline-flex items-center gap-2 px-6 py-3 bg-white text-violet-600 font-bold rounded-xl hover:bg-violet-50 transition shadow-lg btn-press">
                            <i data-lucide="sparkles" class="w-5 h-5"></i>
                            Upgrade Now
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Quick Stats Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-2xl p-5 border border-slate-100 card-hover animate-fade-in-up" style="animation-delay: 0.1s">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                <i data-lucide="file-text" class="w-6 h-6 text-blue-600"></i>
                            </div>
                        </div>
                        <p class="text-3xl font-black text-slate-900"><?= $myRequestsCount ?></p>
                        <p class="text-sm text-slate-500 font-medium">My Requests</p>
                    </div>
                    <div class="bg-white rounded-2xl p-5 border border-slate-100 card-hover animate-fade-in-up" style="animation-delay: 0.15s">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                                <i data-lucide="eye" class="w-6 h-6 text-green-600"></i>
                            </div>
                        </div>
                        <p class="text-3xl font-black text-slate-900"><?= $viewCount ?></p>
                        <p class="text-sm text-slate-500 font-medium">Profile Views</p>
                    </div>
                    <div class="bg-white rounded-2xl p-5 border border-slate-100 card-hover animate-fade-in-up" style="animation-delay: 0.2s">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-12 h-12 bg-violet-100 rounded-xl flex items-center justify-center">
                                <i data-lucide="message-circle" class="w-6 h-6 text-violet-600"></i>
                            </div>
                        </div>
                        <p class="text-3xl font-black <?= $unreadMessages > 0 ? 'text-red-500' : 'text-slate-900' ?>"><?= $unreadMessages ?></p>
                        <p class="text-sm text-slate-500 font-medium">Unread Messages</p>
                    </div>
                    <div class="bg-white rounded-2xl p-5 border border-slate-100 card-hover animate-fade-in-up" style="animation-delay: 0.25s">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                                <i data-lucide="flame" class="w-6 h-6 text-amber-600"></i>
                            </div>
                        </div>
                        <p class="text-3xl font-black text-amber-500"><?= $dailyStreak ?></p>
                        <p class="text-sm text-slate-500 font-medium">Day Streak</p>
                    </div>
                </div>

                <!-- Feed Section -->
                <div class="bg-white rounded-2xl border border-slate-100 overflow-hidden">
                    <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h3 class="text-xl font-bold text-slate-900">Transfer Feed</h3>
                            <p class="text-sm text-slate-500">Latest transfer opportunities from educators across Namibia</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button onclick="loadFeed('all')" class="feed-filter active px-4 py-2 text-sm font-semibold rounded-xl transition bg-slate-900 text-white" data-filter="all">All</button>
                            <button onclick="loadFeed('my_region')" class="feed-filter px-4 py-2 text-sm font-semibold rounded-xl transition bg-slate-100 text-slate-600 hover:bg-slate-200" data-filter="my_region">My Region</button>
                            <button onclick="loadFeed('featured')" class="feed-filter px-4 py-2 text-sm font-semibold rounded-xl transition bg-slate-100 text-slate-600 hover:bg-slate-200" data-filter="featured">Featured</button>
                        </div>
                    </div>
                    
                    <!-- Feed Container -->
                    <div id="feed-container" class="flex flex-col gap-4 max-w-2xl mx-auto p-5">
                        <!-- Skeleton Loaders -->
                        <?php for ($i = 0; $i < 3; $i++): ?>
                        <div class="skeleton-card bg-white rounded-2xl border border-slate-100 overflow-hidden">
                            <div class="h-16 skeleton"></div>
                            <div class="p-4 space-y-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl skeleton"></div>
                                    <div class="flex-1 space-y-2">
                                        <div class="h-4 skeleton rounded w-3/4"></div>
                                        <div class="h-3 skeleton rounded w-1/2"></div>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div class="h-16 skeleton rounded-xl"></div>
                                    <div class="h-16 skeleton rounded-xl"></div>
                                </div>
                                <div class="h-10 skeleton rounded-xl"></div>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                    
                    <!-- Load More Button -->
                    <div id="load-more-container" class="text-center p-5 border-t border-slate-100 hidden">
                        <button onclick="loadMoreFeed()" id="load-more-btn" class="px-6 py-3 bg-white border border-slate-200 text-slate-700 font-bold rounded-xl hover:bg-slate-50 transition shadow-sm btn-press">
                            <span class="flex items-center gap-2">
                                <i data-lucide="plus" class="w-4 h-4"></i>
                                Load More
                            </span>
                        </button>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- Mobile Bottom Navigation -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-50 glass border-t border-slate-200/60 safe-area-pb">
        <div class="flex items-center justify-around py-2">
            <a href="<?= BASE_PATH ?>/dashboard" class="flex flex-col items-center gap-0.5 px-3 py-2 <?= $roleColor['text'] ?>">
                <i data-lucide="home" class="w-5 h-5"></i>
                <span class="text-[10px] font-semibold">Home</span>
            </a>
            <a href="<?= BASE_PATH ?>/dashboard/browse" class="flex flex-col items-center gap-0.5 px-3 py-2 text-slate-400">
                <i data-lucide="search" class="w-5 h-5"></i>
                <span class="text-[10px] font-semibold">Browse</span>
            </a>
            <a href="<?= BASE_PATH ?>/dashboard/create-request" class="flex items-center justify-center w-14 h-14 -mt-6 bg-gradient-to-r <?= $roleColor['gradient'] ?> text-white rounded-2xl shadow-lg btn-press">
                <i data-lucide="plus" class="w-7 h-7"></i>
            </a>
            <a href="<?= BASE_PATH ?>/dashboard/chat" class="flex flex-col items-center gap-0.5 px-3 py-2 text-slate-400 relative">
                <i data-lucide="message-circle" class="w-5 h-5"></i>
                <span class="text-[10px] font-semibold">Chat</span>
                <?php if ($unreadMessages > 0): ?>
                <span class="absolute top-1 right-2 w-2 h-2 bg-red-500 rounded-full"></span>
                <?php endif; ?>
            </a>
            <a href="<?= BASE_PATH ?>/logout" class="flex flex-col items-center gap-0.5 px-3 py-2 text-red-500">
                <i data-lucide="log-out" class="w-5 h-5"></i>
                <span class="text-[10px] font-semibold">Logout</span>
            </a>
        </div>
    </nav>

    <!-- Adverts Data -->
    <script>
        const adverts = <?= json_encode($adverts) ?>;
        const basePath = '<?= BASE_PATH ?>';
        const roleColors = <?= json_encode($roleColors) ?>;
        const currentPlan = '<?= strtolower($userPlan) ?>';
        const userId = <?= $userId ?>;
    </script>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();
        
        // Sidebar functions
        function openSidebar() {
            document.getElementById('sidebar').classList.remove('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
        
        function closeSidebar() {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
            document.body.style.overflow = '';
        }
        
        document.getElementById('mobile-menu-btn')?.addEventListener('click', openSidebar);
        document.getElementById('close-sidebar')?.addEventListener('click', closeSidebar);
        
        // Command Palette
        function openCommandPalette() {
            document.getElementById('command-palette').classList.remove('hidden');
            document.getElementById('command-input').focus();
            document.body.style.overflow = 'hidden';
        }
        
        function closeCommandPalette() {
            document.getElementById('command-palette').classList.add('hidden');
            document.body.style.overflow = '';
        }
        
        document.addEventListener('keydown', (e) => {
            if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
                e.preventDefault();
                openCommandPalette();
            }
            if (e.key === 'Escape') {
                closeCommandPalette();
            }
        });
        
        let lastKnownPlan = currentPlan;
        
        async function checkPlanStatus() {
            try {
                const response = await fetch(`${basePath}/api/subscription/status.php`);
                const data = await response.json();
                
                if (data.success && data.plan !== lastKnownPlan) {
                    // Plan has changed - show notification and redirect if needed
                    showPlanUpdateToast(data.plan);
                    lastKnownPlan = data.plan;
                    
                    // Update all plan badges on the page
                    updatePlanBadges(data.plan, data.displayName);
                    
                    // If upgraded to premium/standard, redirect to appropriate dashboard
                    if ((data.dashboardType === 'premium' || data.dashboardType === 'standard') && currentPlan === 'free') {
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    }
                }
            } catch (error) {
                console.log('Plan check error:', error);
            }
        }
        
        function showPlanUpdateToast(newPlan) {
            const toast = document.getElementById('plan-update-toast');
            const message = document.getElementById('plan-update-message');
            
            const planNames = { free: 'Free', standard: 'Standard', premium: 'Premium', ultimate: 'Ultimate' };
            message.textContent = `You are now on the ${planNames[newPlan] || newPlan} plan!`;
            
            toast.classList.remove('hidden');
            lucide.createIcons();
            
            setTimeout(() => {
                hidePlanUpdateToast();
            }, 5000);
        }
        
        function hidePlanUpdateToast() {
            document.getElementById('plan-update-toast').classList.add('hidden');
        }
        
        function updatePlanBadges(plan, displayName) {
            const planStyles = {
                free: 'bg-slate-100 text-slate-600',
                standard: 'bg-blue-100 text-blue-700',
                premium: 'bg-gradient-to-r from-amber-100 to-yellow-100 text-amber-800'
            };
            
            const badges = ['sidebar-plan-badge', 'mobile-plan-badge', 'desktop-plan-badge'];
            badges.forEach(id => {
                const badge = document.getElementById(id);
                if (badge) {
                    badge.className = `px-2 py-0.5 ${planStyles[plan] || planStyles.free} text-[10px] font-bold rounded-md`;
                    badge.textContent = displayName || plan.charAt(0).toUpperCase() + plan.slice(1);
                    badge.dataset.plan = plan;
                }
            });
        }
        
        // Check plan status every 30 seconds
        setInterval(checkPlanStatus, 30000);
        
        // Feed Management
        let currentFilter = 'all';
        let currentPage = 1;
        let isLoading = false;
        let hasMore = true;
        
        function loadFeed(filter = 'all', append = false) {
            if (isLoading) return;
            
            currentFilter = filter;
            if (!append) {
                currentPage = 1;
                hasMore = true;
            }
            
            // Update filter buttons
            document.querySelectorAll('.feed-filter').forEach(btn => {
                if (btn.dataset.filter === filter) {
                    btn.classList.add('bg-slate-900', 'text-white');
                    btn.classList.remove('bg-slate-100', 'text-slate-600');
                } else {
                    btn.classList.remove('bg-slate-900', 'text-white');
                    btn.classList.add('bg-slate-100', 'text-slate-600');
                }
            });
            
            isLoading = true;
            
            fetch(`${basePath}/api/transfer/feed.php?filter=${filter}&page=${currentPage}&limit=9`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        renderFeed(data.data, append);
                        hasMore = data.hasMore || (data.data.length === 9);
                        
                        const loadMoreContainer = document.getElementById('load-more-container');
                        if (hasMore && data.data.length > 0) {
                            loadMoreContainer.classList.remove('hidden');
                        } else {
                            loadMoreContainer.classList.add('hidden');
                        }
                    }
                })
                .catch(err => console.error('Feed error:', err))
                .finally(() => {
                    isLoading = false;
                });
        }
        
        function loadMoreFeed() {
            currentPage++;
            loadFeed(currentFilter, true);
        }
        
        function renderFeed(transfers, append = false) {
            const container = document.getElementById('feed-container');
            
            if (!append) {
                container.innerHTML = '';
            } else {
                container.querySelectorAll('.skeleton-card').forEach(el => el.remove());
            }
            
            if (transfers.length === 0 && !append) {
                container.innerHTML = `
                    <div class="col-span-full text-center py-16 bg-white rounded-2xl border border-slate-100">
                        <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="inbox" class="w-10 h-10 text-slate-400"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-xl mb-2">No Transfers Found</h3>
                        <p class="text-slate-500 mb-6">Be the first to post a transfer request!</p>
                        <a href="${basePath}/dashboard/create-request" class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-bold rounded-xl shadow-lg">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            Create Request
                        </a>
                    </div>
                `;
                lucide.createIcons();
                return;
            }
            
            let adIndex = 0;
            transfers.forEach((transfer, index) => {
                if (index > 0 && index % 5 === 0 && adverts.length > 0) {
                    const ad = adverts[adIndex % adverts.length];
                    container.innerHTML += renderAdCard(ad);
                    adIndex++;
                }
                container.innerHTML += renderTransferCard(transfer, index);
            });
            
            lucide.createIcons();
        }
        
        function renderTransferCard(transfer, index) {
            const role = (transfer.user_role || 'Teacher').toLowerCase();
            const roleConfig = roleColors[role] || roleColors.teacher;
            const matchScore = transfer.match_score || (50 + Math.floor(Math.random() * 45));
            const subjects = transfer.subjects ? transfer.subjects.split(',').slice(0, 3) : [];
            const timeAgo = getTimeAgo(transfer.created_at);
            
            return `
                <div class="transfer-card bg-white rounded-2xl border border-slate-100 overflow-hidden animate-fade-in-up" style="animation-delay: ${index * 0.05}s">
                    <div class="bg-gradient-to-r ${roleConfig.gradient} p-4">
                        <div class="flex items-center gap-3">
                            <div class="relative">
                                <div class="card-avatar w-12 h-12 rounded-xl bg-white/20 p-0.5 shadow-lg">
                                    <img src="${transfer.user_avatar}" alt="${transfer.user_name}" class="w-full h-full rounded-lg object-cover bg-white" onerror="this.src='${basePath}/assets/images/avatars/male.webp'">
                                </div>
                                ${transfer.is_featured ? `<div class="absolute -top-1 -right-1 w-5 h-5 bg-amber-400 rounded-full flex items-center justify-center shadow"><i data-lucide="star" class="w-3 h-3 text-amber-900"></i></div>` : ''}
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-bold text-white truncate">${transfer.user_name}</h3>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="px-2 py-0.5 bg-white/20 text-white text-[10px] font-bold rounded">${transfer.user_role}</span>
                                    ${transfer.is_featured ? `<span class="px-2 py-0.5 bg-amber-400 text-amber-900 text-[10px] font-bold rounded flex items-center gap-1"><i data-lucide="sparkles" class="w-3 h-3"></i> Featured</span>` : ''}
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="w-12 h-12 rounded-full bg-white/20 flex items-center justify-center relative">
                                    <svg class="w-12 h-12 absolute" viewBox="0 0 36 36">
                                        <path class="stroke-white/30" stroke-width="3" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                                        <path class="stroke-white" stroke-width="3" fill="none" stroke-dasharray="${matchScore}, 100" stroke-linecap="round" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                                    </svg>
                                    <span class="text-white font-black text-xs">${matchScore}%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-4 space-y-3">
                        <div class="grid grid-cols-2 gap-2">
                            <div class="bg-red-50 border border-red-100 rounded-xl p-3">
                                <div class="flex items-center gap-1.5 mb-1">
                                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-red-500"></i>
                                    <span class="text-[10px] font-bold text-red-600 uppercase">From</span>
                                </div>
                                <p class="font-bold text-slate-900 text-sm truncate">${transfer.current_school || 'School'}</p>
                                <p class="text-[10px] text-slate-500 truncate">${transfer.current_region || 'Region'}</p>
                            </div>
                            <div class="bg-green-50 border border-green-100 rounded-xl p-3">
                                <div class="flex items-center gap-1.5 mb-1">
                                    <i data-lucide="target" class="w-3.5 h-3.5 text-green-500"></i>
                                    <span class="text-[10px] font-bold text-green-600 uppercase">To</span>
                                </div>
                                <p class="font-bold text-slate-900 text-sm truncate">${transfer.desired_regions || 'Flexible'}</p>
                                <p class="text-[10px] text-slate-500 truncate">${transfer.desired_circuit || 'Any Circuit'}</p>
                            </div>
                        </div>
                        
                        ${subjects.length > 0 ? `
                        <div class="flex flex-wrap gap-1.5">
                            ${subjects.map(s => `<span class="px-2 py-1 bg-slate-100 text-slate-600 text-[10px] font-semibold rounded-lg">${s.trim()}</span>`).join('')}
                            ${transfer.subjects && transfer.subjects.split(',').length > 3 ? `<span class="px-2 py-1 bg-slate-100 text-slate-500 text-[10px] font-semibold rounded-lg">+${transfer.subjects.split(',').length - 3}</span>` : ''}
                        </div>
                        ` : ''}
                        
                        <div class="flex items-center justify-between text-[10px] text-slate-400 pt-2 border-t border-slate-100">
                            <span class="flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3"></i> ${timeAgo}</span>
                            <span class="flex items-center gap-1"><i data-lucide="eye" class="w-3 h-3"></i> ${Math.floor(Math.random() * 200) + 50} views</span>
                        </div>
                        
                        <a href="${basePath}/dashboard/request-detail?id=${transfer.id}" class="flex items-center justify-center gap-2 w-full py-3 bg-gradient-to-r ${roleConfig.gradient} text-white font-bold rounded-xl shadow-lg hover:shadow-xl transition-all text-sm btn-press">
                            View Details
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                    </div>
                </div>
            `;
        }
        
        function renderAdCard(ad) {
            return `
                <div class="bg-gradient-to-br from-amber-50 to-yellow-50 rounded-2xl border border-amber-200 overflow-hidden card-hover">
                    <div class="p-4">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="px-2 py-0.5 bg-amber-200 text-amber-800 text-[10px] font-bold rounded">SPONSORED</span>
                        </div>
                        ${ad.image_url ? `<img src="${ad.image_url}" class="w-full h-32 object-cover rounded-xl mb-3" alt="${ad.title}">` : ''}
                        <h4 class="font-bold text-slate-900 mb-1">${ad.title}</h4>
                        <p class="text-sm text-slate-600 line-clamp-2 mb-3">${ad.description || ''}</p>
                        <a href="${ad.target_url || '#'}" target="_blank" class="flex items-center justify-center gap-2 w-full py-2.5 bg-gradient-to-r from-amber-500 to-yellow-500 text-white font-bold rounded-xl text-sm btn-press">
                            Learn More <i data-lucide="external-link" class="w-4 h-4"></i>
                        </a>
                    </div>
                </div>
            `;
        }
        
        function getTimeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const seconds = Math.floor((now - date) / 1000);
            
            if (seconds < 60) return 'Just now';
            if (seconds < 3600) return `${Math.floor(seconds / 60)}m ago`;
            if (seconds < 86400) return `${Math.floor(seconds / 3600)}h ago`;
            if (seconds < 604800) return `${Math.floor(seconds / 86400)}d ago`;
            return date.toLocaleDateString();
        }
        
        // Load feed on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadFeed('all');
        });
    </script>
</body>
</html>
