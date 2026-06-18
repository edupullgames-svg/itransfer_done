<?php
/**
 * Modern Mobile Navigation System
 * Plan-Adaptive, gesture-enabled mobile navigation with quick actions
 *
 * Features:
 * - Smart bottom navigation bar with FAB
 * - Full-screen navigation sheet with sections
 * - Quick actions radial menu
 * - Context-aware active states
 * - Badge notifications with live counts
 * - Gesture support (swipe, long-press)
 * - Haptic feedback
 * - Safe area handling
 * - PLAN-ADAPTIVE THEMING (Premium dark, Standard blue, Free gray)
 * 
 * v2.6.1: Uses unified MatchCountHelper for consistent match counts
 */

// Ensure we have user data
if (!isset($user)) {
    require_once __DIR__ . '/../../includes/Auth.php';
    $user = getCurrentUser();
}

if (!isset($userPlan)) {
    require_once __DIR__ . '/../../includes/PlanHelper.php';
    $userPlan = PlanHelper::getUserPlan($pdo, $user['id'] ?? 0);
}

// Load unified MatchCountHelper for consistent match counts
require_once __DIR__ . '/../../includes/MatchCountHelper.php';

$isPremiumNav = strtolower($userPlan ?? 'free') === 'premium';
$isStandardNav = strtolower($userPlan ?? 'standard') === 'standard';
$isFreeNav = !$isPremiumNav && !$isStandardNav;

// Get avatar URL
if (!isset($userAvatar)) {
    require_once __DIR__ . '/../../includes/AvatarHelper.php';
    $userAvatar = AvatarHelper::getAvatarUrl($user);
}

// Get notification counts using unified helper
$unreadNotifications = 0;
$unreadMessages = 0;
$matchesCount = 0;
$pendingRequests = 0;
$activityCount = 0;

if (isset($pdo) && isset($user['id'])) {
    try {
        // Unread notifications
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user['id']]);
        $unreadNotifications = (int)$stmt->fetchColumn();

        // Unread messages
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
        $stmt->execute([$user['id']]);
        $unreadMessages = (int)$stmt->fetchColumn();

        // v2.6.1: Use unified MatchCountHelper for consistent match counts
        // This ensures mobile nav, dashboard, and matches page all show the same count
        $matchesCount = MatchCountHelper::getMatchCount($pdo, $user['id'], $userPlan);

        // Pending requests
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM transfer_requests WHERE user_id = ? AND status = 'pending'");
        $stmt->execute([$user['id']]);
        $pendingRequests = (int)$stmt->fetchColumn();
        
        $activityCount = $unreadNotifications;
    } catch (PDOException $e) {
        // Silent fail - badges will show 0
        error_log("[v0] Mobile nav badge count error: " . $e->getMessage());
    }
}

$currentPath = $_SERVER['REQUEST_URI'];
$basePath = defined('BASE_PATH') ? BASE_PATH : '';

// Helper function to check active state
function isNavActive($path, $exact = false) {
    global $currentPath, $basePath;
    $fullPath = $basePath . $path;
    if ($exact) {
        return $currentPath === $fullPath || $currentPath === $fullPath . '/';
    }
    return strpos($currentPath, $fullPath) === 0;
}

// Total badge count for "More" indicator
$totalBadgeCount = $unreadNotifications + $matchesCount;
?>

<style>
/* Plan-Adaptive CSS Variables */
:root {
    <?php if ($isPremiumNav): ?>
    /* Premium Theme - Dark with Amber/Gold accents */
    --nav-bg: rgba(15, 23, 42, 0.98);
    --nav-bg-solid: #0f172a;
    --nav-text: #f8fafc;
    --nav-text-muted: #94a3b8;
    --nav-active-color: #f59e0b;
    --nav-active-bg: rgba(245, 158, 11, 0.15);
    --nav-fab-gradient: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);
    --nav-fab-shadow: rgba(245, 158, 11, 0.4);
    --nav-fab-close-gradient: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
    --nav-sheet-bg: #1e293b;
    --nav-sheet-border: #334155;
    --nav-item-hover: rgba(248, 250, 252, 0.05);
    --nav-item-active-bg: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(234, 88, 12, 0.1) 100%);
    --nav-item-active-border: #f59e0b;
    --nav-search-bg: #334155;
    --nav-search-border: #475569;
    --nav-badge-bg: #f59e0b;
    --nav-badge-text: #0f172a;
    <?php elseif ($isStandardNav): ?>
    /* Standard Theme - Light with Blue accents */
    --nav-bg: rgba(255, 255, 255, 0.98);
    --nav-bg-solid: #ffffff;
    --nav-text: #1e293b;
    --nav-text-muted: #64748b;
    --nav-active-color: #2563eb;
    --nav-active-bg: rgba(37, 99, 235, 0.1);
    --nav-fab-gradient: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
    --nav-fab-shadow: rgba(37, 99, 235, 0.4);
    --nav-fab-close-gradient: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
    --nav-sheet-bg: #ffffff;
    --nav-sheet-border: #e2e8f0;
    --nav-item-hover: rgba(0, 0, 0, 0.02);
    --nav-item-active-bg: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
    --nav-item-active-border: #2563eb;
    --nav-search-bg: #f1f5f9;
    --nav-search-border: #e2e8f0;
    --nav-badge-bg: #2563eb;
    --nav-badge-text: #ffffff;
    <?php else: ?>
    /* Free Theme - Light with Gray accents */
    --nav-bg: rgba(255, 255, 255, 0.98);
    --nav-bg-solid: #ffffff;
    --nav-text: #1e293b;
    --nav-text-muted: #64748b;
    --nav-active-color: #475569;
    --nav-active-bg: rgba(71, 85, 105, 0.1);
    --nav-fab-gradient: linear-gradient(135deg, #475569 0%, #334155 100%);
    --nav-fab-shadow: rgba(71, 85, 105, 0.3);
    --nav-fab-close-gradient: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
    --nav-sheet-bg: #ffffff;
    --nav-sheet-border: #e2e8f0;
    --nav-item-hover: rgba(0, 0, 0, 0.02);
    --nav-item-active-bg: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
    --nav-item-active-border: #475569;
    --nav-search-bg: #f1f5f9;
    --nav-search-border: #e2e8f0;
    --nav-badge-bg: #475569;
    --nav-badge-text: #ffffff;
    <?php endif; ?>
}

/* Mobile Navigation Styles - Plan Adaptive */
.mobile-nav-bottom {
    background: var(--nav-bg);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    box-shadow: 0 -4px 30px rgba(0, 0, 0, <?= $isPremiumNav ? '0.3' : '0.08' ?>);
    padding-bottom: env(safe-area-inset-bottom, 0);
    border-top: 1px solid <?= $isPremiumNav ? 'rgba(51, 65, 85, 0.5)' : 'rgba(226, 232, 240, 0.8)' ?>;
}

.nav-item-mobile {
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    color: var(--nav-text-muted);
}

.nav-item-mobile.active {
    color: var(--nav-active-color);
}

.nav-item-mobile.active .nav-icon-bg {
    background: var(--nav-active-bg);
}

.nav-item-mobile:active {
    transform: scale(0.92);
}

/* Floating Action Button - Plan Adaptive */
.fab-button {
    background: var(--nav-fab-gradient);
    box-shadow: 0 8px 32px var(--nav-fab-shadow), 0 2px 8px rgba(0, 0, 0, 0.1);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.fab-button:active {
    transform: scale(0.9);
    box-shadow: 0 4px 16px var(--nav-fab-shadow);
}

.fab-button.expanded {
    transform: rotate(45deg);
    background: var(--nav-fab-close-gradient);
    box-shadow: 0 8px 32px rgba(220, 38, 38, 0.4);
}

/* Quick Actions Overlay */
.quick-actions-overlay {
    background: rgba(15, 23, 42, <?= $isPremiumNav ? '0.8' : '0.6' ?>);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
}

.quick-action-item {
    transform: scale(0) translateY(20px);
    opacity: 0;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    background: var(--nav-sheet-bg);
    border: 1px solid var(--nav-sheet-border);
}

.quick-actions-visible .quick-action-item {
    transform: scale(1) translateY(0);
    opacity: 1;
}

.quick-action-item:nth-child(1) { transition-delay: 0.02s; }
.quick-action-item:nth-child(2) { transition-delay: 0.04s; }
.quick-action-item:nth-child(3) { transition-delay: 0.06s; }
.quick-action-item:nth-child(4) { transition-delay: 0.08s; }
.quick-action-item:nth-child(5) { transition-delay: 0.10s; }
.quick-action-item:nth-child(6) { transition-delay: 0.12s; }

.quick-action-item span {
    color: var(--nav-text);
}

/* Full Menu Sheet - Plan Adaptive */
.menu-sheet {
    background: var(--nav-sheet-bg);
    border-radius: 24px 24px 0 0;
    box-shadow: 0 -10px 60px rgba(0, 0, 0, <?= $isPremiumNav ? '0.4' : '0.15' ?>);
    transform: translateY(100%);
    transition: transform 0.4s cubic-bezier(0.32, 0.72, 0, 1);
    max-height: 85vh;
    padding-bottom: env(safe-area-inset-bottom, 20px);
    border-top: 1px solid var(--nav-sheet-border);
}

.menu-sheet.open {
    transform: translateY(0);
}

.menu-sheet-handle {
    width: 36px;
    height: 4px;
    background: <?= $isPremiumNav ? '#475569' : '#cbd5e1' ?>;
    border-radius: 2px;
    margin: 12px auto 8px;
}

/* Menu Items - Plan Adaptive */
.menu-item {
    transition: all 0.2s ease;
    color: var(--nav-text);
}

.menu-item:active {
    background: var(--nav-item-hover);
    transform: scale(0.98);
}

.menu-item.active {
    background: var(--nav-item-active-bg);
    border-left: 3px solid var(--nav-item-active-border);
}

.menu-item .font-semibold {
    color: var(--nav-text);
}

.menu-item p {
    color: var(--nav-text-muted);
}

/* Badge Animations - Plan Adaptive */
@keyframes badge-pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

.badge-pulse {
    animation: badge-pulse 2s ease-in-out infinite;
}

.nav-badge {
    background: var(--nav-badge-bg);
    color: var(--nav-badge-text);
}

/* Swipe Indicator */
.swipe-indicator {
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%);
    padding: 8px 16px;
    background: rgba(0, 0, 0, 0.7);
    color: white;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
    opacity: 0;
    transition: opacity 0.2s;
    pointer-events: none;
}

/* Search Bar in Menu - Plan Adaptive */
.menu-search {
    background: var(--nav-search-bg);
    border: 2px solid var(--nav-search-border);
    color: var(--nav-text);
    transition: all 0.2s ease;
}

.menu-search::placeholder {
    color: var(--nav-text-muted);
}

.menu-search:focus {
    background: var(--nav-sheet-bg);
    border-color: var(--nav-active-color);
    box-shadow: 0 0 0 4px <?= $isPremiumNav ? 'rgba(245, 158, 11, 0.1)' : ($isStandardNav ? 'rgba(37, 99, 235, 0.1)' : 'rgba(71, 85, 105, 0.1)') ?>;
}

/* User profile section in menu */
.menu-user-section {
    border-bottom: 1px solid var(--nav-sheet-border);
}

.menu-user-name {
    color: var(--nav-text);
}

.menu-user-email {
    color: var(--nav-text-muted);
}

/* Section headers */
.menu-section-header {
    color: var(--nav-text-muted);
}

/* Logout button */
.menu-logout-btn {
    background: <?= $isPremiumNav ? 'rgba(239, 68, 68, 0.1)' : '#fef2f2' ?>;
    color: <?= $isPremiumNav ? '#f87171' : '#dc2626' ?>;
}

.menu-logout-btn:hover {
    background: <?= $isPremiumNav ? 'rgba(239, 68, 68, 0.2)' : '#fee2e2' ?>;
}

/* Plan badge in menu */
.plan-badge-premium {
    background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);
    color: #0f172a;
}
.plan-badge-standard {
    background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
    color: #ffffff;
}
.plan-badge-free {
    background: <?= $isPremiumNav ? '#475569' : '#e2e8f0' ?>;
    color: <?= $isPremiumNav ? '#e2e8f0' : '#475569' ?>;
}

/* Quick action icon backgrounds - Plan adaptive */
.qa-icon-blue { background: <?= $isPremiumNav ? 'rgba(59, 130, 246, 0.2)' : '#dbeafe' ?>; }
.qa-icon-emerald { background: <?= $isPremiumNav ? 'rgba(16, 185, 129, 0.2)' : '#d1fae5' ?>; }
.qa-icon-amber { background: <?= $isPremiumNav ? 'rgba(245, 158, 11, 0.2)' : '#fef3c7' ?>; }
.qa-icon-purple { background: <?= $isPremiumNav ? 'rgba(139, 92, 246, 0.2)' : '#ede9fe' ?>; }
.qa-icon-rose { background: <?= $isPremiumNav ? 'rgba(244, 63, 94, 0.2)' : '#ffe4e6' ?>; }
.qa-icon-slate { background: <?= $isPremiumNav ? 'rgba(100, 116, 139, 0.2)' : '#f1f5f9' ?>; }

/* Menu item icon backgrounds - Plan adaptive */
.mi-icon-blue { background: <?= $isPremiumNav ? 'rgba(59, 130, 246, 0.15)' : '#dbeafe' ?>; }
.mi-icon-emerald { background: <?= $isPremiumNav ? 'rgba(16, 185, 129, 0.15)' : '#d1fae5' ?>; }
.mi-icon-amber { background: <?= $isPremiumNav ? 'rgba(245, 158, 11, 0.15)' : '#fef3c7' ?>; }
.mi-icon-purple { background: <?= $isPremiumNav ? 'rgba(139, 92, 246, 0.15)' : '#ede9fe' ?>; }
.mi-icon-rose { background: <?= $isPremiumNav ? 'rgba(244, 63, 94, 0.15)' : '#ffe4e6' ?>; }
.mi-icon-indigo { background: <?= $isPremiumNav ? 'rgba(99, 102, 241, 0.15)' : '#e0e7ff' ?>; }
.mi-icon-slate { background: <?= $isPremiumNav ? 'rgba(100, 116, 139, 0.15)' : '#f1f5f9' ?>; }
.mi-icon-cyan { background: <?= $isPremiumNav ? 'rgba(6, 182, 212, 0.15)' : '#cffafe' ?>; }
</style>

<!-- Quick Actions Overlay -->
<div id="quickActionsOverlay" class="lg:hidden fixed inset-0 z-[60] quick-actions-overlay hidden" onclick="closeQuickActions()">
    <div class="absolute bottom-28 left-0 right-0 px-6" onclick="event.stopPropagation()">
        <div id="quickActionsGrid" class="grid grid-cols-3 gap-4 max-w-sm mx-auto">
            <!-- Quick Action: New Request -->
            <a href="<?= $basePath ?>/dashboard/create-request" class="quick-action-item flex flex-col items-center gap-2 p-4 rounded-2xl shadow-lg">
                <div class="w-12 h-12 qa-icon-blue rounded-xl flex items-center justify-center">
                    <i data-lucide="file-plus" class="w-6 h-6 text-blue-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                </div>
                <span class="text-xs font-semibold">New Request</span>
            </a>

            <!-- Quick Action: Browse -->
            <a href="<?= $basePath ?>/dashboard/browse" class="quick-action-item flex flex-col items-center gap-2 p-4 rounded-2xl shadow-lg">
                <div class="w-12 h-12 qa-icon-emerald rounded-xl flex items-center justify-center">
                    <i data-lucide="search" class="w-6 h-6 text-emerald-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                </div>
                <span class="text-xs font-semibold">Browse</span>
            </a>

            <!-- Quick Action: Matches - Changed icon from zap to heart -->
            <a href="<?= $basePath ?>/dashboard/matches" class="quick-action-item flex flex-col items-center gap-2 p-4 rounded-2xl shadow-lg relative">
                <div class="w-12 h-12 qa-icon-amber rounded-xl flex items-center justify-center">
                    <i data-lucide="heart" class="w-6 h-6 text-amber-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                </div>
                <span class="text-xs font-semibold">Matches</span>
                <?php if ($matchesCount > 0): ?>
                    <span class="absolute top-2 right-2 w-5 h-5 nav-badge text-[10px] font-bold rounded-full flex items-center justify-center badge-pulse"><?= $matchesCount > 9 ? '9+' : $matchesCount ?></span>
                <?php endif; ?>
            </a>

            <!-- Quick Action: Messages -->
            <a href="<?= $basePath ?>/dashboard/chat" class="quick-action-item flex flex-col items-center gap-2 p-4 rounded-2xl shadow-lg relative">
                <div class="w-12 h-12 qa-icon-purple rounded-xl flex items-center justify-center">
                    <i data-lucide="message-circle" class="w-6 h-6 text-purple-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                </div>
                <span class="text-xs font-semibold">Messages</span>
                <?php if ($unreadMessages > 0): ?>
                    <span class="absolute top-2 right-2 w-5 h-5 bg-purple-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center badge-pulse"><?= $unreadMessages > 9 ? '9+' : $unreadMessages ?></span>
                <?php endif; ?>
            </a>

            <!-- Changed from Notifications to Activity -->
            <!-- Quick Action: Activity -->
            <a href="<?= $basePath ?>/dashboard/activity" class="quick-action-item flex flex-col items-center gap-2 p-4 rounded-2xl shadow-lg relative">
                <div class="w-12 h-12 qa-icon-rose rounded-xl flex items-center justify-center">
                    <i data-lucide="activity" class="w-6 h-6 text-rose-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                </div>
                <span class="text-xs font-semibold">Activity</span>
                <?php if ($activityCount > 0): ?>
                    <span class="absolute top-2 right-2 w-5 h-5 bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center badge-pulse"><?= $activityCount > 9 ? '9+' : $activityCount ?></span>
                <?php endif; ?>
            </a>

            <!-- Quick Action: Profile -->
            <a href="<?= $basePath ?>/dashboard/profile" class="quick-action-item flex flex-col items-center gap-2 p-4 rounded-2xl shadow-lg">
                <div class="w-12 h-12 qa-icon-slate rounded-xl flex items-center justify-center">
                    <i data-lucide="user" class="w-6 h-6 text-slate-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                </div>
                <span class="text-xs font-semibold">Profile</span>
            </a>
        </div>
    </div>
</div>

<!-- Full Menu Sheet -->
<div id="menuSheetOverlay" class="lg:hidden fixed inset-0 z-[55] bg-slate-900/40 backdrop-blur-sm hidden" onclick="closeMenuSheet()"></div>
<div id="menuSheet" class="lg:hidden fixed bottom-0 left-0 right-0 z-[56] menu-sheet">
    <div class="menu-sheet-handle"></div>

    <!-- User Profile Header -->
    <div class="menu-user-section px-5 pb-4 pt-2">
        <div class="flex items-center gap-4">
            <img src="<?= htmlspecialchars($userAvatar) ?>"
                 alt="<?= htmlspecialchars($user['name'] ?? 'User') ?>"
                 class="w-14 h-14 rounded-2xl object-cover border-2 <?= $isPremiumNav ? 'border-slate-600' : 'border-slate-100' ?> shadow-sm"
                 onerror="this.src='<?= $basePath ?>/assets/images/avatars/<?= ($user['gender'] ?? 'Male') === 'Female' ? 'female' : 'male' ?>.webp'">
            <div class="flex-1 min-w-0">
                <h3 class="font-bold menu-user-name truncate"><?= htmlspecialchars($user['name'] ?? 'User') ?></h3>
                <p class="text-sm menu-user-email truncate"><?= htmlspecialchars($user['email'] ?? '') ?></p>
                <div class="flex items-center gap-2 mt-1">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 <?= $isPremiumNav ? 'bg-blue-500/20 text-blue-400' : 'bg-blue-100 text-blue-700' ?> text-xs font-semibold rounded-full">
                        <i data-lucide="badge-check" class="w-3 h-3"></i>
                        <?= ucfirst(htmlspecialchars($user['role'] ?? 'Teacher')) ?>
                    </span>
                    <!-- Plan badge with adaptive colors -->
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 plan-badge-<?= $isPremiumNav ? 'premium' : ($isStandardNav ? 'standard' : 'free') ?> text-xs font-bold rounded-full">
                        <?php if ($isPremiumNav): ?>
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <?php endif; ?>
                        <?= strtoupper($userPlan ?? 'FREE') ?>
                    </span>
                </div>
            </div>
            <a href="<?= $basePath ?>/dashboard/settings" class="p-2 <?= $isPremiumNav ? 'text-slate-400 hover:text-slate-200 hover:bg-slate-700' : 'text-slate-400 hover:text-slate-600 hover:bg-slate-100' ?> rounded-xl transition-colors">
                <i data-lucide="settings" class="w-5 h-5"></i>
            </a>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="px-5 py-3">
        <div class="relative">
            <i data-lucide="search" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2" style="color: var(--nav-text-muted)"></i>
            <input type="text"
                   id="menuSearchInput"
                   placeholder="Search menu..."
                   class="menu-search w-full pl-11 pr-4 py-3 rounded-xl text-sm outline-none"
                   onkeyup="filterMenuItems(this.value)">
        </div>
    </div>

    <!-- Menu Sections -->
    <div class="overflow-y-auto max-h-[calc(85vh-280px)] pb-4 px-5">
        <!-- Main Navigation -->
        <div class="mb-4">
            <p class="menu-section-header px-3 py-2 text-xs font-bold uppercase tracking-wider">Navigation</p>
            <div class="space-y-1" id="menuNavItems">
                <a href="<?= $basePath ?>/dashboard" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard', true) ? 'active' : '' ?>" data-search="home dashboard overview">
                    <div class="w-10 h-10 mi-icon-blue rounded-xl flex items-center justify-center">
                        <i data-lucide="layout-dashboard" class="w-5 h-5 text-blue-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Dashboard</p>
                        <p class="text-xs">Your overview</p>
                    </div>
                </a>

                <a href="<?= $basePath ?>/dashboard/browse" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/browse') ? 'active' : '' ?>" data-search="browse search find transfers">
                    <div class="w-10 h-10 mi-icon-emerald rounded-xl flex items-center justify-center">
                        <i data-lucide="search" class="w-5 h-5 text-emerald-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Browse Requests</p>
                        <p class="text-xs">Find transfers</p>
                    </div>
                </a>

                <!-- Added Transfer Map link for mobile navigation -->
                <a href="<?= $basePath ?>/dashboard/map" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/map') ? 'active' : '' ?>" data-search="map geographic location transfers namibia">
                    <div class="w-10 h-10 mi-icon-cyan rounded-xl flex items-center justify-center">
                        <i data-lucide="map" class="w-5 h-5 text-cyan-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Transfer Map</p>
                        <p class="text-xs">Geographic view</p>
                    </div>
                </a>
                <!-- End of added Transfer Map link -->

                <a href="<?= $basePath ?>/dashboard/matches" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/matches') ? 'active' : '' ?>" data-search="matches connections pairs">
                    <div class="w-10 h-10 mi-icon-amber rounded-xl flex items-center justify-center">
                        <i data-lucide="heart" class="w-5 h-5 text-amber-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Matches</p>
                        <p class="text-xs">Your connections</p>
                    </div>
                    <?php if ($matchesCount > 0): ?>
                    <span class="nav-badge text-xs font-bold px-2 py-0.5 rounded-full"><?= $matchesCount ?></span>
                    <?php endif; ?>
                </a>

                <a href="<?= $basePath ?>/dashboard/requests" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/requests') ? 'active' : '' ?>" data-search="requests my transfer applications">
                    <div class="w-10 h-10 mi-icon-indigo rounded-xl flex items-center justify-center">
                        <i data-lucide="file-text" class="w-5 h-5 text-indigo-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">My Requests</p>
                        <p class="text-xs">Manage your requests</p>
                    </div>
                    <?php if ($pendingRequests > 0): ?>
                        <span class="px-2.5 py-1 <?= $isPremiumNav ? 'bg-indigo-500/30 text-indigo-300' : 'bg-indigo-500 text-white' ?> text-xs font-bold rounded-full"><?= $pendingRequests ?></span>
                    <?php endif; ?>
                </a>

                <a href="<?= $basePath ?>/dashboard/chat" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/chat') ? 'active' : '' ?>" data-search="chat messages inbox conversations">
                    <div class="w-10 h-10 mi-icon-purple rounded-xl flex items-center justify-center">
                        <i data-lucide="message-circle" class="w-5 h-5 text-purple-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Messages</p>
                        <p class="text-xs">Chat with matches</p>
                    </div>
                    <?php if ($unreadMessages > 0): ?>
                        <span class="px-2.5 py-1 bg-purple-500 text-white text-xs font-bold rounded-full"><?= $unreadMessages ?></span>
                    <?php endif; ?>
                </a>

                <!-- Added Activity navigation item -->
                <a href="<?= $basePath ?>/dashboard/activity" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/activity') ? 'active' : '' ?>" data-search="activity feed recent updates timeline">
                    <div class="w-10 h-10 mi-icon-rose rounded-xl flex items-center justify-center">
                        <i data-lucide="activity" class="w-5 h-5 text-rose-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Activity</p>
                        <p class="text-xs">Recent updates</p>
                    </div>
                    <?php if ($activityCount > 0): ?>
                        <span class="px-2.5 py-1 bg-rose-500 text-white text-xs font-bold rounded-full"><?= $activityCount ?></span>
                    <?php endif; ?>
                </a>

                <a href="<?= $basePath ?>/dashboard/notifications" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/notifications') ? 'active' : '' ?>" data-search="notifications alerts updates">
                    <div class="w-10 h-10 mi-icon-slate rounded-xl flex items-center justify-center">
                        <i data-lucide="bell" class="w-5 h-5 text-slate-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Notifications</p>
                        <p class="text-xs">System alerts</p>
                    </div>
                    <?php if ($unreadNotifications > 0): ?>
                        <span class="px-2.5 py-1 <?= $isPremiumNav ? 'bg-slate-600 text-slate-300' : 'bg-slate-500 text-white' ?> text-xs font-bold rounded-full"><?= $unreadNotifications ?></span>
                    <?php endif; ?>
                </a>
                
                <!-- Added Documents link to mobile navigation -->
                <a href="<?= $basePath ?>/dashboard/documents" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/documents') ? 'active' : '' ?>" data-search="documents files uploads cv id qualifications">
                    <div class="w-10 h-10 mi-icon-slate rounded-xl flex items-center justify-center">
                        <i data-lucide="folder" class="w-5 h-5 text-slate-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Documents</p>
                        <p class="text-xs">Upload files</p>
                    </div>
                </a>

                <!-- Added Saved Searches link for Standard+ users -->
                <?php
                // Check if user has Standard or Premium plan
                $hasStandardOrHigher = false;
                if (!isset($userPlan)) {
                    require_once __DIR__ . '/../../includes/PlanHelper.php';
                    $userPlan = PlanHelper::getUserPlan($pdo, $user['id'] ?? 0);
                }
                $hasStandardOrHigher = in_array(strtolower($userPlan), ['standard', 'premium', 'ultimate']);
                ?>
                <?php if ($hasStandardOrHigher): ?>
                <a href="<?= $basePath ?>/dashboard/saved_searches" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/saved_searches') ? 'active' : '' ?>" data-search="saved searches alerts job criteria">
                    <div class="w-10 h-10 mi-icon-purple rounded-xl flex items-center justify-center">
                        <i data-lucide="bookmark" class="w-5 h-5 text-purple-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Saved Searches</p>
                        <p class="text-xs">Job alerts</p>
                    </div>
                    <span class="px-1.5 py-0.5 text-[10px] font-bold <?= $isPremiumNav ? 'bg-amber-500/20 text-amber-400' : 'bg-blue-100 text-blue-600' ?> rounded">PRO</span>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Account Section -->
        <div class="mb-4">
            <p class="menu-section-header px-3 py-2 text-xs font-bold uppercase tracking-wider">Account</p>
            <div class="space-y-1" id="menuAccountItems">
                <!-- Added prominent "Upgrade Now" button as first item in Account section -->
                <button onclick="openUpgradeModal()" class="menu-item w-full flex items-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 transition-all duration-300 shadow-lg hover:shadow-xl" data-search="upgrade premium standard plan">
                    <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center backdrop-blur-sm">
                        <i data-lucide="crown" class="w-5 h-5 text-white"></i>
                    </div>
                    <div class="flex-1 text-left">
                        <p class="font-bold text-sm text-white">Upgrade Now</p>
                        <p class="text-xs text-white/90">Unlock more features</p>
                    </div>
                    <i data-lucide="sparkles" class="w-4 h-4 text-white"></i>
                </button>

                <a href="<?= $basePath ?>/dashboard/profile" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/profile') ? 'active' : '' ?>" data-search="profile account info personal">
                    <div class="w-10 h-10 mi-icon-slate rounded-xl flex items-center justify-center">
                        <i data-lucide="user" class="w-5 h-5 text-slate-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Profile</p>
                        <p class="text-xs">Edit your profile</p>
                    </div>
                </a>

                <!-- Added Payment History link to mobile navigation -->
                <a href="<?= $basePath ?>/dashboard/payments" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/payments') ? 'active' : '' ?>" data-search="payments history transactions billing receipts">
                    <div class="w-10 h-10 mi-icon-emerald rounded-xl flex items-center justify-center">
                        <i data-lucide="receipt" class="w-5 h-5 text-emerald-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Payment History</p>
                        <p class="text-xs">View transactions</p>
                    </div>
                </a>

                <a href="<?= $basePath ?>/dashboard/subscription" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/subscription') ? 'active' : '' ?>" data-search="subscription plan billing payment upgrade">
                    <div class="w-10 h-10 mi-icon-amber rounded-xl flex items-center justify-center">
                        <i data-lucide="credit-card" class="w-5 h-5 text-amber-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Subscription</p>
                        <p class="text-xs">Manage your plan</p>
                    </div>
                </a>

                <a href="<?= $basePath ?>/dashboard/settings" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/settings') ? 'active' : '' ?>" data-search="settings preferences options config">
                    <div class="w-10 h-10 mi-icon-slate rounded-xl flex items-center justify-center">
                        <i data-lucide="settings" class="w-5 h-5 text-slate-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Settings</p>
                        <p class="text-xs">App preferences</p>
                    </div>
                </a>

                <a href="<?= $basePath ?>/dashboard/help" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl <?= isNavActive('/dashboard/help') ? 'active' : '' ?>" data-search="help support faq contact assistance">
                    <div class="w-10 h-10 mi-icon-cyan rounded-xl flex items-center justify-center">
                        <i data-lucide="help-circle" class="w-5 h-5 text-cyan-<?= $isPremiumNav ? '400' : '600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">Help & Support</p>
                        <p class="text-xs">Get assistance</p>
                    </div>
                </a>
            </div>
        </div>

        <!-- Logout Section -->
        <div class="px-3 pb-4">
            <a href="<?= $basePath ?>/logout" class="menu-logout-btn flex items-center justify-center gap-2 w-full px-4 py-3 font-semibold rounded-xl transition-colors">
                <i data-lucide="log-out" class="w-5 h-5"></i>
                <span>Sign Out</span>
            </a>
        </div>
    </div>
</div>

<!-- Bottom Navigation Bar -->
<nav class="lg:hidden fixed bottom-0 left-0 right-0 z-50 mobile-nav-bottom">
    <div class="flex items-center justify-around py-2 px-1">
        <!-- Home -->
        <a href="<?= $basePath ?>/dashboard" class="nav-item-mobile flex flex-col items-center gap-0.5 px-4 py-2 rounded-xl <?= isNavActive('/dashboard', true) ? 'active' : '' ?>">
            <div class="nav-icon-bg p-1.5 rounded-lg">
                <i data-lucide="home" class="w-5 h-5"></i>
            </div>
            <span class="text-[10px] font-semibold">Home</span>
        </a>

        <!-- Matches - Changed icon from zap to heart for better UX -->
        <a href="<?= $basePath ?>/dashboard/matches" class="nav-item-mobile flex flex-col items-center gap-0.5 px-4 py-2 rounded-xl relative <?= isNavActive('/dashboard/matches') ? 'active' : '' ?>">
            <div class="nav-icon-bg p-1.5 rounded-lg relative">
                <i data-lucide="heart" class="w-5 h-5"></i>
                <?php if ($matchesCount > 0): ?>
                    <span id="matchesBadge" class="absolute -top-1 -right-1 w-4 h-4 nav-badge text-[9px] font-bold rounded-full flex items-center justify-center badge-pulse"><?= $matchesCount > 9 ? '9+' : $matchesCount ?></span>
                <?php endif; ?>
            </div>
            <span class="text-[10px] font-semibold">Matches</span>
        </a>

        <!-- FAB (Center) - Direct link to Create Request -->
        <div class="relative -mt-6">
            <a href="<?= $basePath ?>/dashboard/create-request" id="fabButton" class="fab-button w-14 h-14 rounded-full flex items-center justify-center text-white">
                <i data-lucide="plus" class="w-7 h-7"></i>
            </a>
        </div>

        <!-- Chat (Messages) -->
        <a href="<?= $basePath ?>/dashboard/chat" class="nav-item-mobile flex flex-col items-center gap-0.5 px-4 py-2 rounded-xl relative <?= isNavActive('/dashboard/chat') ? 'active' : '' ?>">
            <div class="nav-icon-bg p-1.5 rounded-lg relative">
                <i data-lucide="message-circle" class="w-5 h-5"></i>
                <?php if ($unreadMessages > 0): ?>
                    <span id="chatBadge" class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center badge-pulse"><?= $unreadMessages > 9 ? '9+' : $unreadMessages ?></span>
                <?php endif; ?>
            </div>
            <span class="text-[10px] font-semibold">Chat</span>
        </a>

        <!-- More Menu -->
        <button id="moreMenuBtn" class="nav-item-mobile flex flex-col items-center gap-0.5 px-4 py-2 rounded-xl" onclick="openMenuSheet()">
            <div class="nav-icon-bg p-1.5 rounded-lg relative">
                <i data-lucide="menu" class="w-5 h-5"></i>
                <?php if ($totalBadgeCount > 0): ?>
                    <span class="absolute -top-1 -right-1 w-4 h-4 nav-badge text-[9px] font-bold rounded-full flex items-center justify-center"><?= $totalBadgeCount > 9 ? '9+' : $totalBadgeCount ?></span>
                <?php endif; ?>
            </div>
            <span class="text-[10px] font-semibold">More</span>
        </button>
    </div>
</nav>

<!-- Added inline upgrade modal for quick plan selection -->
<!-- Upgrade Modal -->
<div id="upgradeModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[9999] hidden opacity-0 transition-opacity duration-300" onclick="closeUpgradeModal(event)">
    <div class="flex items-end sm:items-center justify-center min-h-screen p-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-2xl w-full max-w-md transform translate-y-full sm:translate-y-0 transition-transform duration-300" onclick="event.stopPropagation()" id="upgradeModalContent">
            <!-- Header -->
            <div class="relative px-6 pt-6 pb-4 border-b dark:border-slate-700">
                <button onclick="closeUpgradeModal()" class="absolute top-4 right-4 p-2 hover:bg-gray-100 dark:hover:bg-slate-700 rounded-lg transition-colors">
                    <i data-lucide="x" class="w-5 h-5 text-gray-500 dark:text-slate-400"></i>
                </button>
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-orange-500 rounded-xl flex items-center justify-center">
                        <i data-lucide="crown" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold dark:text-white">Choose Your Plan</h3>
                        <p class="text-sm text-gray-600 dark:text-slate-400">Select the plan that fits your needs</p>
                    </div>
                </div>
            </div>

            <!-- Plans -->
            <div class="p-6 space-y-3">
                <!-- Standard Plan -->
                <a href="<?= $basePath ?>/subscription/checkout?plan=standard" class="block group">
                    <div class="border-2 border-blue-200 dark:border-blue-800 rounded-xl p-5 hover:border-blue-400 dark:hover:border-blue-600 transition-all duration-300 hover:shadow-lg">
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-500 rounded-lg flex items-center justify-center">
                                    <i data-lucide="zap" class="w-5 h-5 text-white"></i>
                                </div>
                                <div>
                                    <h4 class="font-bold text-lg dark:text-white">Standard</h4>
                                    <p class="text-sm text-gray-600 dark:text-slate-400">Perfect for most teachers</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">N$100</p>
                                <p class="text-xs text-gray-500 dark:text-slate-500">/month</p>
                            </div>
                        </div>
                        <ul class="space-y-2">
                            <li class="flex items-center gap-2 text-sm text-gray-700 dark:text-slate-300">
                                <i data-lucide="check" class="w-4 h-4 text-blue-500"></i>
                                <span>Up to 5 active requests</span>
                            </li>
                            <li class="flex items-center gap-2 text-sm text-gray-700 dark:text-slate-300">
                                <i data-lucide="check" class="w-4 h-4 text-blue-500"></i>
                                <span>30-day duration</span>
                            </li>
                            <li class="flex items-center gap-2 text-sm text-gray-700 dark:text-slate-300">
                                <i data-lucide="check" class="w-4 h-4 text-blue-500"></i>
                                <span>Priority support</span>
                            </li>
                        </ul>
                        <div class="mt-4 pt-4 border-t dark:border-slate-700">
                            <div class="flex items-center justify-center gap-2 text-blue-600 dark:text-blue-400 font-semibold group-hover:gap-3 transition-all">
                                <span>Choose Standard</span>
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </div>
                        </div>
                    </div>
                </a>

                <!-- Premium Plan -->
                <a href="<?= $basePath ?>/subscription/checkout?plan=premium" class="block group">
                    <div class="border-2 border-amber-200 dark:border-amber-800 rounded-xl p-5 bg-gradient-to-br from-amber-50 to-orange-50 dark:from-amber-950/20 dark:to-orange-950/20 hover:border-amber-400 dark:hover:border-amber-600 transition-all duration-300 hover:shadow-lg">
                        <div class="absolute top-3 right-3">
                            <span class="px-3 py-1 bg-gradient-to-r from-amber-500 to-orange-500 text-white text-xs font-bold rounded-full">POPULAR</span>
                        </div>
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gradient-to-br from-amber-500 to-orange-500 rounded-lg flex items-center justify-center">
                                    <i data-lucide="crown" class="w-5 h-5 text-white"></i>
                                </div>
                                <div>
                                    <h4 class="font-bold text-lg dark:text-white">Premium</h4>
                                    <p class="text-sm text-gray-600 dark:text-slate-400">Best for serious job seekers</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400">N$200</p>
                                <p class="text-xs text-gray-500 dark:text-slate-500">/month</p>
                            </div>
                        </div>
                        <ul class="space-y-2">
                            <li class="flex items-center gap-2 text-sm text-gray-700 dark:text-slate-300">
                                <i data-lucide="check" class="w-4 h-4 text-amber-500"></i>
                                <span class="font-semibold">Unlimited requests</span>
                            </li>
                            <li class="flex items-center gap-2 text-sm text-gray-700 dark:text-slate-300">
                                <i data-lucide="check" class="w-4 h-4 text-amber-500"></i>
                                <span>90-day duration</span>
                            </li>
                            <li class="flex items-center gap-2 text-sm text-gray-700 dark:text-slate-300">
                                <i data-lucide="check" class="w-4 h-4 text-amber-500"></i>
                                <span>Priority support</span>
                            </li>
                            <li class="flex items-center gap-2 text-sm text-gray-700 dark:text-slate-300">
                                <i data-lucide="check" class="w-4 h-4 text-amber-500"></i>
                                <span>Featured listings</span>
                            </li>
                        </ul>
                        <div class="mt-4 pt-4 border-t dark:border-amber-300/20">
                            <div class="flex items-center justify-center gap-2 text-amber-600 dark:text-amber-400 font-semibold group-hover:gap-3 transition-all">
                                <span>Choose Premium</span>
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Footer -->
            <div class="px-6 pb-6">
                <p class="text-xs text-center text-gray-500 dark:text-slate-500">
                    Need help? <a href="mailto:support@itransfix.com" class="text-blue-600 dark:text-blue-400 hover:underline">Contact support</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
// Mobile Navigation Controller
const MobileNav = {
    menuSheetOpen: false,

    init() {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        // Setup gesture listeners
        this.setupGestures();

        // Setup keyboard shortcuts
        this.setupKeyboard();

        // Auto-refresh badge counts
        this.startBadgeRefresh();
    },

    // Haptic feedback helper
    haptic(type = 'light') {
        if ('vibrate' in navigator) {
            const patterns = {
                light: [10],
                medium: [20],
                heavy: [30],
                success: [10, 50, 10],
                error: [50, 50, 50]
            };
            navigator.vibrate(patterns[type] || patterns.light);
        }
    },

    setupGestures() {
        let touchStartY = 0;
        let touchEndY = 0;

        const menuSheet = document.getElementById('menuSheet');

        // Swipe down to close menu sheet
        menuSheet?.addEventListener('touchstart', (e) => {
            touchStartY = e.changedTouches[0].screenY;
        }, { passive: true });

        menuSheet?.addEventListener('touchend', (e) => {
            touchEndY = e.changedTouches[0].screenY;
            if (touchEndY - touchStartY > 100) {
                closeMenuSheet();
            }
        }, { passive: true });
    },

    setupKeyboard() {
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (this.menuSheetOpen) closeMenuSheet();
                closeUpgradeModal(); // Also close upgrade modal if open
            }
        });
    },

    startBadgeRefresh() {
        // Refresh badge counts every 30 seconds
        setInterval(() => {
            this.refreshBadges();
        }, 30000);
    },

    async refreshBadges() {
        try {
            // Refresh unread messages
            const msgResponse = await fetch('<?= $basePath ?>/api/messages/unread_count.php');
            const msgData = await msgResponse.json();
            if (msgData.success) {
                const badge = document.getElementById('chatBadge');
                if (msgData.count > 0) {
                    if (badge) {
                        badge.textContent = msgData.count > 9 ? '9+' : msgData.count;
                        badge.classList.remove('hidden');
                    }
                } else {
                    badge?.classList.add('hidden');
                }
            }

            // Refresh notifications
            const notifResponse = await fetch('<?= $basePath ?>/api/notifications/unread_count.php');
            const notifData = await notifResponse.json();
            // Update notification badges in UI as needed

            // Refresh activity count
            const activityResponse = await fetch('<?= $basePath ?>/api/activity/unread_count.php');
            const activityData = await activityResponse.json();
            if (activityData.success) {
                const badge = document.querySelector('.quick-action-item[href="<?= $basePath ?>/dashboard/activity"] .nav-badge');
                const menuBadge = document.querySelector('.menu-item[href="<?= $basePath ?>/dashboard/activity"] .px-2\\\.5');
                const quickActionBadge = document.querySelector('.quick-action-item[href="<?= $basePath ?>/dashboard/activity"] .absolute');

                if (activityData.count > 0) {
                    if (badge) {
                        badge.textContent = activityData.count > 9 ? '9+' : activityData.count;
                        badge.classList.remove('hidden');
                    }
                    if (quickActionBadge) {
                        quickActionBadge.textContent = activityData.count > 9 ? '9+' : activityData.count;
                        quickActionBadge.classList.remove('hidden');
                    }
                } else {
                    badge?.classList.add('hidden');
                    quickActionBadge?.classList.add('hidden');
                }
            }
            

        } catch (e) {
            // Silent fail
        }
    }
};

// Menu Sheet Functions
function openMenuSheet() {
    MobileNav.haptic('light');

    const overlay = document.getElementById('menuSheetOverlay');
    const sheet = document.getElementById('menuSheet');

    overlay.classList.remove('hidden');

    setTimeout(() => {
        sheet.classList.add('open');
        
        setTimeout(() => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }, 100);
    }, 10);

    MobileNav.menuSheetOpen = true;
    document.body.style.overflow = 'hidden';
}

function closeMenuSheet() {
    const overlay = document.getElementById('menuSheetOverlay');
    const sheet = document.getElementById('menuSheet');

    sheet.classList.remove('open');

    setTimeout(() => {
        overlay.classList.add('hidden');
    }, 400);

    MobileNav.menuSheetOpen = false;
    document.body.style.overflow = '';
}

// Menu Search Filter
function filterMenuItems(query) {
    const items = document.querySelectorAll('.menu-item');
    const lowerQuery = query.toLowerCase();

    items.forEach(item => {
        const searchText = item.getAttribute('data-search') || '';
        const label = item.querySelector('.font-semibold')?.textContent || '';
        const combined = (searchText + ' ' + label).toLowerCase();

        if (combined.includes(lowerQuery) || query === '') {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
}

function openUpgradeModal() {
    const modal = document.getElementById('upgradeModal');
    const content = document.getElementById('upgradeModalContent');

    // Close mobile menu first if it's open
    if (MobileNav.menuSheetOpen) {
        closeMenuSheet();
    }

    // Show and animate modal
    modal.style.display = 'flex';
    setTimeout(() => {
        modal.classList.remove('hidden');
        modal.classList.remove('opacity-0');
        content.classList.remove('translate-y-full');
        content.classList.remove('sm:translate-y-0');
        
        setTimeout(() => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }, 100);
    }, 10);

    document.body.style.overflow = 'hidden'; // Prevent scrolling behind modal
}

function closeUpgradeModal(event) {
    // Check if the click was outside the modal content to close it, or if it's an escape key press
    if (event && event.target !== event.currentTarget && !event.key) return;

    const modal = document.getElementById('upgradeModal');
    const content = document.getElementById('upgradeModalContent');

    modal.classList.add('opacity-0');
    content.classList.add('translate-y-full');
    content.classList.add('sm:translate-y-0');

    setTimeout(() => {
        modal.classList.add('hidden');
        modal.style.display = 'none';
        // Restore scrolling only after the modal has fully faded out and is hidden
        if (document.getElementById('upgradeModal').classList.contains('hidden')) {
             document.body.style.overflow = '';
        }
    }, 300);
}

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    MobileNav.init();
});
</script>
