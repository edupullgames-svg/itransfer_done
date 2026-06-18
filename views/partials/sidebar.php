<?php
/**
 * Sidebar Partial - Sticky Layout (NOT Fixed)
 * Used inside flex container with w-64 wrapper
 * Added Saved Searches (Standard+), Payment History, and Documents links
 */
require_once __DIR__ . '/../../includes/AvatarHelper.php';

$currentPath = $_SERVER['REQUEST_URI'];
$user = getCurrentUser();

if (!class_exists('PlanHelper') && file_exists(__DIR__ . '/../../includes/PlanHelper.php')) {
    require_once __DIR__ . '/../../includes/PlanHelper.php';
}

$isPremium = false;
$isStandard = false;
$isStandardOrHigher = false;
$userPlan = 'free';
$planDisplayName = 'Free';

try {
    if (class_exists('PlanHelper') && isset($pdo)) {
        $userPlan = PlanHelper::getUserPlan($pdo, $user['id']);
        $planDisplayName = PlanHelper::getDisplayName($userPlan);
        $isPremium = PlanHelper::isPremium($userPlan);
        $isStandard = PlanHelper::isStandardOrHigher($userPlan) && !$isPremium;
        $isStandardOrHigher = PlanHelper::isStandardOrHigher($userPlan);
    } else {
        $userPackage = $user['selected_package'] ?? $_SESSION['user_package'] ?? 'free';
        $isPremium = in_array(strtolower($userPackage), ['premium', 'ultimate']);
        $isStandard = strtolower($userPackage) === 'standard';
        $isStandardOrHigher = $isPremium || $isStandard;
        $planDisplayName = ucfirst($userPackage);
    }
} catch (Exception $e) {
    error_log("Sidebar premium check error: " . $e->getMessage());
}

$isEscrowEnabled = false;
if (class_exists('PlanHelper') && isset($pdo)) {
    $isEscrowEnabled = PlanHelper::hasFeatureAccess($userPlan, 'escrow');
}

$menuItems = [
    // Core Navigation
    ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => BASE_PATH . '/dashboard', 'active' => $currentPath === BASE_PATH . '/dashboard' || $currentPath === BASE_PATH . '/dashboard/'],
    ['label' => 'Browse Requests', 'icon' => 'search', 'href' => BASE_PATH . '/dashboard/browse', 'active' => strpos($currentPath, '/dashboard/browse') !== false],
    ['label' => 'Transfer Map', 'icon' => 'map', 'href' => BASE_PATH . '/dashboard/map', 'active' => strpos($currentPath, '/dashboard/map') !== false],
    ['label' => 'My Requests', 'icon' => 'file-text', 'href' => BASE_PATH . '/dashboard/requests', 'active' => strpos($currentPath, '/dashboard/requests') !== false],
    ['label' => 'Matches', 'icon' => 'user-check', 'href' => BASE_PATH . '/dashboard/matches', 'active' => strpos($currentPath, '/dashboard/matches') !== false],
    ['label' => 'Messages', 'icon' => 'mail', 'href' => BASE_PATH . '/dashboard/chat', 'active' => strpos($currentPath, '/dashboard/chat') !== false],
    ['label' => 'Activity', 'icon' => 'activity', 'href' => BASE_PATH . '/dashboard/activity', 'active' => strpos($currentPath, '/dashboard/activity') !== false],
    ['label' => 'Notifications', 'icon' => 'bell', 'href' => BASE_PATH . '/dashboard/notifications', 'active' => strpos($currentPath, '/dashboard/notifications') !== false],
    ['label' => 'Documents', 'icon' => 'folder', 'href' => BASE_PATH . '/dashboard/documents', 'active' => strpos($currentPath, '/dashboard/documents') !== false],
];

if ($isStandardOrHigher) {
    $menuItems[] = ['label' => 'Saved Searches', 'icon' => 'bookmark', 'href' => BASE_PATH . '/dashboard/saved_searches', 'active' => strpos($currentPath, '/dashboard/saved_searches') !== false, 'badge' => 'Standard+'];
}

// Escrow - Premium only or locked for others
if ($isEscrowEnabled) {
    $menuItems[] = ['label' => 'Offers & Escrow', 'icon' => 'shield-check', 'href' => BASE_PATH . '/dashboard/escrow', 'active' => strpos($currentPath, '/dashboard/escrow') !== false, 'premium' => true];
} else {
    $menuItems[] = ['label' => 'Offers & Escrow', 'icon' => 'shield-check', 'href' => BASE_PATH . '/dashboard/subscription', 'active' => false, 'locked' => true];
}

$menuItems = array_merge($menuItems, [
    ['type' => 'separator', 'label' => 'Account'],
    ['label' => 'Profile', 'icon' => 'user', 'href' => BASE_PATH . '/dashboard/profile', 'active' => strpos($currentPath, '/dashboard/profile') !== false],
    ['label' => 'Payment History', 'icon' => 'receipt', 'href' => BASE_PATH . '/dashboard/payments', 'active' => strpos($currentPath, '/dashboard/payments') !== false],
    ['label' => 'Subscription', 'icon' => 'crown', 'href' => BASE_PATH . '/dashboard/subscription', 'active' => $currentPath === BASE_PATH . '/dashboard/subscription' || $currentPath === BASE_PATH . '/dashboard/subscription/'],
    ['label' => 'Settings', 'icon' => 'settings', 'href' => BASE_PATH . '/dashboard/settings', 'active' => strpos($currentPath, '/dashboard/settings') !== false],
    ['label' => 'Help & Support', 'icon' => 'help-circle', 'href' => BASE_PATH . '/dashboard/help', 'active' => strpos($currentPath, '/dashboard/help') !== false],
]);

$avatarPath = AvatarHelper::getAvatarUrl($user);
$defaultAvatar = AvatarHelper::getDefaultAvatar($user);
?>

<!-- Sidebar is NO LONGER fixed - now uses sticky inside flex container -->
<div class="<?= $isPremium ? 'bg-slate-900 border-slate-800' : 'bg-white border-gray-100' ?> border rounded-2xl p-5 shadow-sm">
    
    <!-- Logo -->
    <div class="mb-5 pb-4 border-b <?= $isPremium ? 'border-slate-800' : 'border-gray-100' ?>">
        <a href="<?= BASE_PATH ?>/" class="flex items-center gap-2">
            <div class="w-9 h-9 <?= $isPremium ? 'bg-gradient-to-br from-amber-400 to-orange-500' : 'bg-gradient-to-br from-blue-500 to-indigo-500' ?> rounded-xl flex items-center justify-center">
                <i data-lucide="repeat" class="w-4 h-4 <?= $isPremium ? 'text-black' : 'text-white' ?>"></i>
            </div>
            <span class="font-bold text-lg <?= $isPremium ? 'text-white' : 'text-gray-900' ?>">iTransfer</span>
        </a>
    </div>
    
    <!-- Profile Section -->
    <div class="flex flex-col items-center mb-5 pb-5 border-b <?= $isPremium ? 'border-slate-800' : 'border-gray-100' ?>">
        <div class="relative w-16 h-16 mb-2">
            <?php if ($isPremium): ?>
            <div class="absolute -inset-1 bg-gradient-to-r from-amber-400 via-yellow-500 to-amber-400 rounded-full animate-pulse"></div>
            <?php endif; ?>
            <img src="<?= htmlspecialchars($avatarPath) ?>" alt="Profile" 
                 class="relative w-full h-full rounded-full object-cover shadow-md border-3 <?= $isPremium ? 'border-slate-900' : 'border-white' ?> ring-2 <?= $isPremium ? 'ring-amber-400' : 'ring-blue-100' ?>"
                 onerror="this.onerror=null; this.src='<?= htmlspecialchars($defaultAvatar) ?>';">
        </div>
        
        <h3 class="font-bold text-sm <?= $isPremium ? 'text-white' : 'text-gray-900' ?> text-center"><?= htmlspecialchars($user['name']) ?></h3>
        <p class="text-xs <?= $isPremium ? 'text-slate-400' : 'text-gray-500' ?> capitalize"><?= htmlspecialchars($user['role']) ?></p>
        
        <!-- Plan Badge -->
        <div class="mt-2">
            <?php if ($isPremium): ?>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-gradient-to-r from-amber-400 to-yellow-500 text-amber-900 text-xs font-bold rounded-full shadow-md">
                <i data-lucide="crown" class="w-3 h-3"></i>
                PREMIUM
            </span>
            <?php elseif ($isStandard): ?>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-gradient-to-r from-blue-500 to-indigo-500 text-white text-xs font-bold rounded-full">
                <i data-lucide="star" class="w-3 h-3"></i>
                STANDARD
            </span>
            <?php else: ?>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-gray-100 text-gray-600 text-xs font-bold rounded-full">FREE</span>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Create Request Button -->
    <a href="<?= BASE_PATH ?>/dashboard/create-request" class="flex items-center justify-center gap-2 w-full py-2.5 mb-4 <?= $isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-black' : 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white' ?> font-bold text-sm rounded-xl hover:scale-[1.02] transition-all shadow-md">
        <i data-lucide="plus-circle" class="w-4 h-4"></i>
        Create Request
    </a>
    
    <!-- Navigation -->
    <nav class="space-y-1">
        <?php foreach ($menuItems as $item): ?>
        
        <?php // Handle separator items for visual grouping ?>
        <?php if (isset($item['type']) && $item['type'] === 'separator'): ?>
        <div class="pt-4 pb-2">
            <p class="px-3 text-xs font-bold uppercase tracking-wider <?= $isPremium ? 'text-slate-500' : 'text-gray-400' ?>"><?= $item['label'] ?></p>
        </div>
        <?php elseif (isset($item['locked']) && $item['locked']): ?>
        <a href="<?= $item['href'] ?>" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-medium transition <?= $isPremium ? 'text-slate-500 hover:bg-slate-800' : 'text-gray-400 hover:bg-gray-50' ?>">
            <i data-lucide="<?= $item['icon'] ?>" class="w-4 h-4"></i> 
            <span><?= $item['label'] ?></span>
            <i data-lucide="lock" class="w-3.5 h-3.5 ml-auto"></i>
        </a>
        <?php else: ?>
        <a href="<?= $item['href'] ?>" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-medium transition <?php 
            if ($item['active']) {
                echo $isPremium ? 'text-amber-400 bg-amber-500/10 border border-amber-500/30' : 'text-blue-700 bg-blue-50 border border-blue-100';
            } else {
                echo $isPremium ? 'text-slate-400 hover:bg-slate-800 hover:text-white' : 'text-gray-600 hover:bg-gray-50';
            }
        ?> <?= isset($item['premium']) && $isPremium ? 'bg-amber-500/5' : '' ?>">
            <i data-lucide="<?= $item['icon'] ?>" class="w-4 h-4 <?= isset($item['premium']) && $isPremium ? 'text-amber-400' : '' ?>"></i> 
            <span><?= $item['label'] ?></span>
            <?php // Show badge for Standard+ features ?>
            <?php if (isset($item['badge'])): ?>
            <span class="ml-auto px-1.5 py-0.5 text-[10px] font-bold <?= $isPremium ? 'bg-amber-500/20 text-amber-400' : 'bg-blue-100 text-blue-600' ?> rounded"><?= $item['badge'] ?></span>
            <?php elseif (isset($item['premium']) && $isPremium): ?>
            <i data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-400 ml-auto"></i>
            <?php endif; ?>
        </a>
        <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    
    <!-- Upgrade CTA -->
    <?php if (!$isPremium): ?>
    <div class="mt-5 pt-5 border-t <?= $isPremium ? 'border-slate-800' : 'border-gray-100' ?>">
        <a href="<?= BASE_PATH ?>/dashboard/subscription" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 transition group">
            <i data-lucide="crown" class="w-4 h-4 text-purple-200"></i>
            <span>Upgrade to Premium</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5 ml-auto group-hover:translate-x-1 transition-transform"></i>
        </a>
    </div>
    <?php endif; ?>
    
    <!-- Logout -->
    <div class="mt-3">
        <a href="<?= BASE_PATH ?>/logout" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-medium text-red-<?= $isPremium ? '400' : '600' ?> hover:bg-red-<?= $isPremium ? '500/10' : '50' ?> transition">
            <i data-lucide="log-out" class="w-4 h-4"></i>
            <span>Logout</span>
        </a>
    </div>
</div>
