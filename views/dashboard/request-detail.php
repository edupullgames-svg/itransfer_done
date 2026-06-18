<?php
/**
 * Transfer Request Detail Page - MODERNIZED Professional Design
 * Clean, professional layout with improved visual hierarchy
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';
require_once __DIR__ . '/../../includes/TransferCardHelper.php';

requireLogin();

$user = getCurrentUser();
if (!$user) {
    redirect('/login');
}

$requestId = $_GET['id'] ?? null;
if (!$requestId) {
    redirect('/dashboard/browse');
}

$userId = $user['id'];
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$isPremium = PlanHelper::isPremium($userPlan);
$isStandard = PlanHelper::isStandardOrHigher($userPlan) && !$isPremium;
$isFree = !PlanHelper::isStandardOrHigher($userPlan);

// Theme configuration - Modern color palette
$theme = [
    'bg' => $isPremium ? 'bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950' : 'bg-gradient-to-br from-slate-50 via-white to-slate-100',
    'card' => $isPremium ? 'bg-slate-800/80 backdrop-blur-xl border-slate-700/50' : 'bg-white/80 backdrop-blur-xl border-slate-200/80',
    'cardSolid' => $isPremium ? 'bg-slate-800 border-slate-700' : 'bg-white border-slate-200',
    'text' => $isPremium ? 'text-white' : 'text-slate-900',
    'textMuted' => $isPremium ? 'text-slate-400' : 'text-slate-500',
    'textSubtle' => $isPremium ? 'text-slate-500' : 'text-slate-400',
    'accentBg' => $isPremium ? 'bg-amber-500' : 'bg-blue-600',
    'accentText' => $isPremium ? 'text-amber-400' : 'text-blue-600',
    'buttonBg' => $isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600' : 'bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700',
    'buttonText' => 'text-white font-semibold',
    'border' => $isPremium ? 'border-slate-700/50' : 'border-slate-200',
    'sectionBg' => $isPremium ? 'bg-slate-900/50' : 'bg-slate-50/50',
];

$maleAvatarCDN = AvatarHelper::getMaleAvatarUrl();
$femaleAvatarCDN = AvatarHelper::getFemaleAvatarUrl();

require_once __DIR__ . '/../partials/header.php';
?>

<style>
/* Animations */
@keyframes slideUp {
    from { opacity: 0; transform: translateY(24px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
@keyframes scaleIn {
    from { opacity: 0; transform: scale(0.95); }
    to { opacity: 1; transform: scale(1); }
}
@keyframes shimmer {
    0% { background-position: -200% 0; }
    100% { background-position: 200% 0; }
}
.animate-slideUp { animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
.animate-fadeIn { animation: fadeIn 0.5s ease-out forwards; opacity: 0; }
.animate-scaleIn { animation: scaleIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
.delay-75 { animation-delay: 75ms; }
.delay-150 { animation-delay: 150ms; }
.delay-225 { animation-delay: 225ms; }
.delay-300 { animation-delay: 300ms; }
.delay-375 { animation-delay: 375ms; }

/* Skeleton loading */
.skeleton {
    background: linear-gradient(90deg,
        <?= $isPremium ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.06)' ?> 25%,
        <?= $isPremium ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)' ?> 50%,
        <?= $isPremium ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.06)' ?> 75%
    );
    background-size: 200% 100%;
    animation: shimmer 1.5s infinite;
}

/* Glass morphism effect */
.glass {
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
}

/* Smooth hover transitions */
.hover-lift {
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s ease;
}
.hover-lift:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 40px -12px rgba(0,0,0,0.2);
}

/* Status indicator pulse */
@keyframes pulse-ring {
    0% { transform: scale(0.8); opacity: 1; }
    100% { transform: scale(2); opacity: 0; }
}
.pulse-indicator::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: 50%;
    animation: pulse-ring 2s ease-out infinite;
}
</style>

<div class="min-h-screen <?= $theme['bg'] ?> pb-28 lg:pb-12">
    <!-- Decorative background elements -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-0 left-1/4 w-96 h-96 <?= $isPremium ? 'bg-amber-500/5' : 'bg-blue-500/5' ?> rounded-full blur-3xl"></div>
        <div class="absolute bottom-1/4 right-1/4 w-80 h-80 <?= $isPremium ? 'bg-purple-500/5' : 'bg-indigo-500/5' ?> rounded-full blur-3xl"></div>
    </div>

    <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-10">
        <!-- Back Navigation -->
        <div class="mb-6 lg:mb-8 animate-slideUp">
            <a href="<?= BASE_PATH ?>/dashboard/browse"
               class="inline-flex items-center gap-2.5 <?= $theme['textMuted'] ?> hover:<?= str_replace('text-', '', $theme['text']) ?> transition-all duration-300 group">
                <span class="flex items-center justify-center w-10 h-10 <?= $theme['card'] ?> rounded-xl border shadow-sm group-hover:shadow-md transition-all">
                    <i data-lucide="arrow-left" class="w-5 h-5 group-hover:-translate-x-0.5 transition-transform"></i>
                </span>
                <span class="font-medium">Back to Browse</span>
            </a>
        </div>

        <!-- Main Content Container -->
        <div id="requestDetail">
            <!-- Loading State with Skeleton -->
            <div class="space-y-6">
                <!-- Profile Header Skeleton -->
                <div class="<?= $theme['cardSolid'] ?> rounded-3xl shadow-xl border overflow-hidden animate-scaleIn">
                    <div class="h-32 sm:h-40 skeleton"></div>
                    <div class="px-6 pb-6">
                        <div class="flex flex-col sm:flex-row items-center sm:items-end gap-4 -mt-14 sm:-mt-16">
                            <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-2xl skeleton border-4 <?= $isPremium ? 'border-slate-800' : 'border-white' ?>"></div>
                            <div class="flex-1 text-center sm:text-left space-y-3 py-2">
                                <div class="h-8 w-48 skeleton rounded-lg mx-auto sm:mx-0"></div>
                                <div class="h-6 w-32 skeleton rounded-full mx-auto sm:mx-0"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Location Cards Skeleton -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="<?= $theme['cardSolid'] ?> rounded-2xl border p-6 animate-scaleIn delay-75">
                        <div class="space-y-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 skeleton rounded-xl"></div>
                                <div class="h-6 w-40 skeleton rounded-lg"></div>
                            </div>
                            <div class="space-y-3">
                                <div class="h-5 w-full skeleton rounded"></div>
                                <div class="h-5 w-3/4 skeleton rounded"></div>
                                <div class="h-5 w-2/3 skeleton rounded"></div>
                            </div>
                        </div>
                    </div>
                    <div class="<?= $theme['cardSolid'] ?> rounded-2xl border p-6 animate-scaleIn delay-150">
                        <div class="space-y-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 skeleton rounded-xl"></div>
                                <div class="h-6 w-40 skeleton rounded-lg"></div>
                            </div>
                            <div class="space-y-3">
                                <div class="h-5 w-full skeleton rounded"></div>
                                <div class="h-5 w-3/4 skeleton rounded"></div>
                                <div class="h-5 w-2/3 skeleton rounded"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Message Modal with Toast Notifications -->
<?= TransferCardHelper::getMessageModalHTML($theme, $isPremium) ?>

<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>

<script>
const requestId = <?= json_encode($requestId) ?>;
const BASE_PATH = <?= json_encode(BASE_PATH) ?>;
const currentUserId = <?= json_encode($userId) ?>;
const isPremium = <?= $isPremium ? 'true' : 'false' ?>;
const MALE_AVATAR = <?= json_encode($maleAvatarCDN) ?>;
const FEMALE_AVATAR = <?= json_encode($femaleAvatarCDN) ?>;

// Theme variables for JS
const theme = {
    card: <?= json_encode($theme['card']) ?>,
    cardSolid: <?= json_encode($theme['cardSolid']) ?>,
    text: <?= json_encode($theme['text']) ?>,
    textMuted: <?= json_encode($theme['textMuted']) ?>,
    textSubtle: <?= json_encode($theme['textSubtle']) ?>,
    buttonBg: <?= json_encode($theme['buttonBg']) ?>,
    buttonText: <?= json_encode($theme['buttonText']) ?>,
    accentBg: <?= json_encode($theme['accentBg']) ?>,
    accentText: <?= json_encode($theme['accentText']) ?>,
    sectionBg: <?= json_encode($theme['sectionBg']) ?>,
    border: <?= json_encode($theme['border']) ?>
};

let currentRequest = null;

document.addEventListener('DOMContentLoaded', function() {
    loadRequestDetail();
    if (typeof lucide !== 'undefined') lucide.createIcons();
});

async function loadRequestDetail() {
    const container = document.getElementById('requestDetail');

    try {
        const res = await fetch(BASE_PATH + '/api/transfer/detail.php?id=' + requestId);
        const text = await res.text();

        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            container.innerHTML = renderErrorState('Invalid response from server');
            if (typeof lucide !== 'undefined') lucide.createIcons();
            return;
        }

        if (!data.success && data.limit_reached) {
            container.innerHTML = renderViewLimitReached(data);
            if (typeof lucide !== 'undefined') lucide.createIcons();
            return;
        }

        if (!data.success) {
            container.innerHTML = renderNotFoundState(data.message);
            if (typeof lucide !== 'undefined') lucide.createIcons();
            return;
        }

        currentRequest = data.data;

        if (data.usage_stats && data.views_remaining !== -1) {
            showUsageToast(data.usage_stats);
        }

        renderRequestDetail(data.data);

    } catch (error) {
        console.error('Error:', error);
        container.innerHTML = renderConnectionError(error.message);
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }
}

function renderErrorState(message) {
    return `
        <div class="${theme.cardSolid} rounded-3xl shadow-xl border p-8 sm:p-12 text-center animate-scaleIn">
            <div class="w-20 h-20 bg-red-500/10 rounded-2xl mx-auto mb-6 flex items-center justify-center">
                <i data-lucide="alert-circle" class="w-10 h-10 text-red-500"></i>
            </div>
            <h3 class="text-xl sm:text-2xl font-bold ${theme.text} mb-3">Error Loading Request</h3>
            <p class="${theme.textMuted} mb-8 max-w-md mx-auto">${message}</p>
            <a href="${BASE_PATH}/dashboard/browse"
               class="inline-flex items-center gap-2 px-6 py-3.5 ${theme.buttonBg} ${theme.buttonText} rounded-xl flex items-center gap-3 transition-all">
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
                Back to Browse
            </a>
        </div>
    `;
}

function renderNotFoundState(message) {
    const iconBg = isPremium ? 'bg-amber-500/10' : 'bg-slate-100';
    const iconColor = isPremium ? 'text-amber-400' : 'text-slate-400';
    return `
        <div class="${theme.cardSolid} rounded-3xl shadow-xl border p-8 sm:p-12 text-center animate-scaleIn">
            <div class="w-20 h-20 ${iconBg} rounded-2xl mx-auto mb-6 flex items-center justify-center">
                <i data-lucide="file-x-2" class="w-10 h-10 ${iconColor}"></i>
            </div>
            <h3 class="text-xl sm:text-2xl font-bold ${theme.text} mb-3">Request Not Found</h3>
            <p class="${theme.textMuted} mb-8 max-w-md mx-auto">${message || 'This transfer request may have been removed or is no longer available.'}</p>
            <a href="${BASE_PATH}/dashboard/browse"
               class="inline-flex items-center gap-2 px-6 py-3.5 ${theme.buttonBg} ${theme.buttonText} rounded-xl shadow-lg hover:shadow-xl transition-all">
                <i data-lucide="search" class="w-5 h-5"></i>
                Browse Requests
            </a>
        </div>
    `;
}

function renderConnectionError(message) {
    return `
        <div class="${theme.cardSolid} rounded-3xl shadow-xl border p-8 sm:p-12 text-center animate-scaleIn">
            <div class="w-20 h-20 bg-orange-500/10 rounded-2xl mx-auto mb-6 flex items-center justify-center">
                <i data-lucide="wifi-off" class="w-10 h-10 text-orange-500"></i>
            </div>
            <h3 class="text-xl sm:text-2xl font-bold ${theme.text} mb-3">Connection Error</h3>
            <p class="${theme.textMuted} mb-8 max-w-md mx-auto">${message}</p>
            <button onclick="loadRequestDetail()"
                    class="inline-flex items-center gap-2 px-6 py-3.5 ${theme.buttonBg} ${theme.buttonText} rounded-xl shadow-lg hover:shadow-xl transition-all">
                <i data-lucide="refresh-cw" class="w-5 h-5"></i>
                Try Again
            </button>
        </div>
    `;
}

function getAvatar(req) {
    if (req.user_avatar && req.user_avatar !== 'null' && req.user_avatar !== 'undefined') {
        if (req.user_avatar.indexOf('avator') === -1 || req.user_avatar.indexOf('blob.vercel-storage.com') !== -1) {
            return req.user_avatar;
        }
    }
    const gender = (req.gender || 'male').toLowerCase();
    return gender === 'female' ? FEMALE_AVATAR : MALE_AVATAR;
}

function parseJsonField(field) {
    if (!field) return [];
    try {
        const parsed = typeof field === 'string' ? JSON.parse(field) : field;
        return Array.isArray(parsed) ? parsed : [];
    } catch (e) {
        if (typeof field === 'string') return field.split(',').map(s => s.trim()).filter(Boolean);
        return [];
    }
}

function formatTimeAgo(dateStr) {
    if (!dateStr) return '';
    const date = new Date(dateStr);
    const now = new Date();
    const diffMs = now - date;
    const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));

    if (diffDays === 0) return 'Today';
    if (diffDays === 1) return 'Yesterday';
    if (diffDays < 7) return diffDays + ' days ago';
    if (diffDays < 30) return Math.floor(diffDays / 7) + ' weeks ago';
    if (diffDays < 365) return Math.floor(diffDays / 30) + ' months ago';
    return Math.floor(diffDays / 365) + ' years ago';
}

function renderRequestDetail(req) {
    const container = document.getElementById('requestDetail');
    const role = (req.user_role || 'teacher').toLowerCase();
    const nameParts = (req.user_name || 'Unknown').split(' ');
    const displayName = nameParts[0] + (nameParts[1] ? ' ' + nameParts[1].charAt(0) + '.' : '');
    const fullName = req.user_name || 'Unknown';
    const plan = (req.subscription_plan || 'free').toLowerCase();

    const avatar = getAvatar(req);
    const fallbackAvatar = (req.gender || 'male').toLowerCase() === 'female' ? FEMALE_AVATAR : MALE_AVATAR;

    const subjects = parseJsonField(req.subjects_taught);
    const grades = parseJsonField(req.grades_taught);

    // Role styling
    const roleStyles = {
        'teacher': { bg: 'bg-blue-500', gradient: 'from-blue-500 to-blue-600', light: 'bg-blue-500/10', text: 'text-blue-500' },
        'hod': { bg: 'bg-indigo-500', gradient: 'from-indigo-500 to-purple-600', light: 'bg-indigo-500/10', text: 'text-indigo-500' },
        'principal': { bg: 'bg-emerald-500', gradient: 'from-emerald-500 to-teal-600', light: 'bg-emerald-500/10', text: 'text-emerald-500' },
        'secretary': { bg: 'bg-rose-500', gradient: 'from-rose-500 to-pink-600', light: 'bg-rose-500/10', text: 'text-rose-500' }
    };
    const rs = roleStyles[role] || roleStyles['teacher'];

    // Plan badge
    let planBadge = '';
    if (plan === 'premium' || plan === 'elite') {
        planBadge = `<span class="inline-flex items-center gap-1.5 px-3 py-1 bg-gradient-to-r from-amber-400 to-orange-500 text-white text-xs font-bold rounded-full shadow-lg">
            <i data-lucide="crown" class="w-3.5 h-3.5"></i>ELITE
        </span>`;
    } else if (plan === 'standard' || plan === 'pro') {
        planBadge = `<span class="inline-flex items-center gap-1.5 px-3 py-1 bg-gradient-to-r from-blue-500 to-indigo-600 text-white text-xs font-bold rounded-full">
            <i data-lucide="zap" class="w-3.5 h-3.5"></i>PRO
        </span>`;
    }

    // Urgency badge
    const urgency = (req.urgency || 'normal').toLowerCase();
    let urgencyBadge = '';
    if (urgency === 'urgent') {
        urgencyBadge = `<span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-500/10 text-red-500 text-xs font-semibold rounded-full">
            <span class="w-2 h-2 bg-red-500 rounded-full animate-pulse"></span>Urgent
        </span>`;
    } else if (urgency === 'flexible') {
        urgencyBadge = `<span class="inline-flex items-center gap-1.5 px-3 py-1.5 ${isPremium ? 'bg-slate-700 text-slate-300' : 'bg-slate-100 text-slate-600'} text-xs font-semibold rounded-full">
            <i data-lucide="clock" class="w-3.5 h-3.5"></i>Flexible
        </span>`;
    }

    // Transfer type badge
    const transferType = (req.transfer_type || 'either').toLowerCase();
    let transferTypeBadge = '';
    if (transferType === 'mutual') {
        transferTypeBadge = `<span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-purple-500/10 text-purple-500 text-xs font-semibold rounded-full">
            <i data-lucide="repeat" class="w-3.5 h-3.5"></i>Mutual Exchange
        </span>`;
    } else if (transferType === 'one_way') {
        transferTypeBadge = `<span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-500/10 text-emerald-500 text-xs font-semibold rounded-full">
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>One-Way
        </span>`;
    }

    // Featured badge
    const featuredBadge = req.is_featured == 1 ? `
        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gradient-to-r from-amber-500 to-orange-500 text-white text-xs font-bold rounded-full shadow-md">
            <i data-lucide="star" class="w-3.5 h-3.5"></i>Featured
        </span>` : '';

    // Time posted
    const timeAgo = formatTimeAgo(req.created_at);

    const profileUrl = `${BASE_PATH}/dashboard/public_profile?user_id=${req.user_id}`;
    const isOwnProfile = req.user_id == currentUserId;

    // Build the profile header with clickable profile link
    const profileHeaderHtml = `
        <div class="${theme.cardSolid} rounded-3xl shadow-2xl border overflow-hidden animate-slideUp">
            <!-- Cover gradient with pattern -->
            <div class="h-36 sm:h-44 bg-gradient-to-r ${rs.gradient} relative overflow-hidden">
                <div class="absolute inset-0 opacity-20" style="background-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48ZyBmaWxsPSJub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxjaXJjbGUgZmlsbD0id2hpdGUiIGN4PSIyMCIgY3k9IjIwIiByPSIyIi8+PC9nPjwvc3ZnPg==');"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-black/30 to-transparent"></div>

                <!-- Stats on cover -->
                <div class="absolute top-4 right-4 flex flex-wrap gap-2">
                    ${planBadge}
                    ${featuredBadge}
                </div>
            </div>

            <!-- Profile Info with CLICKABLE avatar and name -->
            <div class="px-6 sm:px-8 pb-6">
                <div class="flex flex-col sm:flex-row items-center sm:items-end gap-5 -mt-14 sm:-mt-16">
                    <!-- Clickable Avatar -->
                    <a href="${profileUrl}" 
                       class="group relative block hover:-translate-y-1 transition-transform duration-300"
                       ${isOwnProfile ? 'onclick="return confirm(\'This is your own profile. View anyway?\')"' : ''}>
                        <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-2xl shadow-2xl border-4 ${isPremium ? 'border-slate-800' : 'border-white'} overflow-hidden group-hover:shadow-xl transition-shadow">
                            <img src="${avatar}" 
                                 alt="${fullName}" 
                                 class="w-full h-full object-cover"
                                 onerror="this.onerror=null; this.src='${fallbackAvatar}';">
                        </div>
                        <!-- View profile icon on hover -->
                        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/40 rounded-2xl transition-colors flex items-center justify-center">
                            <i data-lucide="eye" class="w-8 h-8 text-white opacity-0 group-hover:opacity-100 transition-opacity"></i>
                        </div>
                    </a>

                    <!-- Clickable Name and Details -->
                    <div class="flex-1 text-center sm:text-left space-y-3 py-2">
                        <div class="space-y-2">
                            <a href="${profileUrl}" 
                               class="inline-block hover:opacity-80 transition-opacity"
                               ${isOwnProfile ? 'onclick="return confirm(\'This is your own profile. View anyway?\')"' : ''}>
                                <h2 class="text-2xl sm:text-3xl font-black ${theme.text} flex items-center justify-center sm:justify-start gap-3 flex-wrap">
                                    ${fullName}
                                    <i data-lucide="external-link" class="w-5 h-5 opacity-60"></i>
                                </h2>
                            </a>
                            <div class="flex items-center justify-center sm:justify-start gap-2 flex-wrap">
                                <span class="inline-flex items-center gap-2 px-3 py-1.5 ${rs.light} ${rs.text} text-sm font-bold rounded-full">
                                    <i data-lucide="briefcase" class="w-4 h-4"></i>
                                    ${(req.user_role || 'Teacher').toUpperCase()}
                                </span>
                                ${urgencyBadge}
                                ${transferTypeBadge}
                            </div>
                        </div>
                        
                        <p class="${theme.textMuted} flex items-center justify-center sm:justify-start gap-2 text-sm">
                            <i data-lucide="clock" class="w-4 h-4"></i>
                            Posted ${timeAgo}
                        </p>
                    </div>

                    ${!isOwnProfile ? `
                    <button onclick="openMessageModal(${req.user_id}, '${fullName.replace(/'/g, "\\'")}')"
                            class="px-6 py-3.5 ${theme.buttonBg} ${theme.buttonText} rounded-xl shadow-lg hover:shadow-xl transition-all flex items-center gap-2">
                        <i data-lucide="message-circle" class="w-5 h-5"></i>
                        Send Message
                    </button>
                    ` : `
                    <a href="${BASE_PATH}/dashboard/my-requests" 
                       class="px-6 py-3.5 ${theme.buttonBg} ${theme.buttonText} rounded-xl shadow-lg hover:shadow-xl transition-all flex items-center gap-2">
                        <i data-lucide="edit" class="w-5 h-5"></i>
                        Edit Request
                    </a>
                    `}
                </div>
            </div>
        </div>
    `;

    // Location cards HTML
    const locationCardsHtml = `
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 animate-slideUp delay-75">
            <!-- Current Location -->
            <div class="${theme.cardSolid} rounded-2xl shadow-xl border p-6 relative overflow-hidden hover-lift">
                <div class="absolute top-0 left-0 w-40 h-40 bg-red-500/5 rounded-full -ml-16 -mt-16"></div>
                <div class="relative">
                    <div class="flex items-center gap-4 mb-5">
                        <div class="w-14 h-14 bg-gradient-to-br from-red-500 to-rose-600 rounded-xl flex items-center justify-center shadow-lg">
                            <i data-lucide="map-pin" class="w-7 h-7 text-white"></i>
                        </div>
                        <div>
                            <h2 class="text-lg sm:text-xl font-bold ${theme.text}">Current Location</h2>
                            <p class="${theme.textMuted} text-sm">Where they currently teach</p>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <div class="flex items-start gap-3 p-3 ${theme.sectionBg} rounded-xl">
                            <i data-lucide="school" class="w-5 h-5 ${theme.textMuted} mt-0.5 flex-shrink-0"></i>
                            <div class="min-w-0">
                                <p class="text-xs ${theme.textSubtle} mb-0.5">School</p>
                                <p class="${theme.text} font-semibold truncate">${req.current_school_name || req.current_school || 'Not specified'}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 p-3 ${theme.sectionBg} rounded-xl">
                            <i data-lucide="radio" class="w-5 h-5 ${theme.textMuted} mt-0.5 flex-shrink-0"></i>
                            <div class="min-w-0">
                                <p class="text-xs ${theme.textSubtle} mb-0.5">Circuit</p>
                                <p class="${theme.text} font-semibold truncate">${req.current_circuit_name || req.current_circuit || 'Not specified'}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 p-3 ${theme.sectionBg} rounded-xl">
                            <i data-lucide="map" class="w-5 h-5 ${theme.textMuted} mt-0.5 flex-shrink-0"></i>
                            <div class="min-w-0">
                                <p class="text-xs ${theme.textSubtle} mb-0.5">Region</p>
                                <p class="${theme.text} font-semibold truncate">${req.current_region_name || req.current_region || 'Not specified'}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Desired Location -->
            <div class="${theme.cardSolid} rounded-2xl shadow-xl border p-6 relative overflow-hidden hover-lift">
                <div class="absolute top-0 right-0 w-40 h-40 bg-emerald-500/5 rounded-full -mr-16 -mt-16"></div>
                <div class="relative">
                    <div class="flex items-center gap-4 mb-5">
                        <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-xl flex items-center justify-center shadow-lg">
                            <i data-lucide="navigation" class="w-7 h-7 text-white"></i>
                        </div>
                        <div>
                            <h2 class="text-lg sm:text-xl font-bold ${theme.text}">Preferred Location</h2>
                            <p class="${theme.textMuted} text-sm">Where they want to go</p>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <div class="flex items-start gap-3 p-3 ${theme.sectionBg} rounded-xl">
                            <i data-lucide="school" class="w-5 h-5 ${theme.textMuted} mt-0.5 flex-shrink-0"></i>
                            <div class="min-w-0">
                                <p class="text-xs ${theme.textSubtle} mb-0.5">School</p>
                                <p class="${theme.text} font-semibold truncate">${req.desired_school_name || req.desired_school || 'Open to options'}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 p-3 ${theme.sectionBg} rounded-xl">
                            <i data-lucide="radio" class="w-5 h-5 ${theme.textMuted} mt-0.5 flex-shrink-0"></i>
                            <div class="min-w-0">
                                <p class="text-xs ${theme.textSubtle} mb-0.5">Circuit</p>
                                <p class="${theme.text} font-semibold truncate">${req.desired_circuit_name || req.desired_circuit || 'Open to options'}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 p-3 ${theme.sectionBg} rounded-xl">
                            <i data-lucide="map" class="w-5 h-5 ${theme.textMuted} mt-0.5 flex-shrink-0"></i>
                            <div class="min-w-0">
                                <p class="text-xs ${theme.textSubtle} mb-0.5">Region</p>
                                <p class="${theme.text} font-semibold truncate">${req.desired_region_name || req.desired_region || 'Open to options'}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Teaching info section
    const subjectBg = isPremium ? 'bg-blue-500/10 text-blue-300 border border-blue-500/20' : 'bg-blue-50 text-blue-700 border border-blue-200';
    const gradeBg = isPremium ? 'bg-emerald-500/10 text-emerald-300 border border-emerald-500/20' : 'bg-emerald-50 text-emerald-700 border border-emerald-200';

    const subjectsHtml = subjects.length > 0
        ? subjects.map(s => `<span class="px-3 py-1.5 ${subjectBg} text-sm font-medium rounded-lg">${s}</span>`).join('')
        : `<span class="${theme.textMuted} text-sm italic">Not specified</span>`;

    const gradesHtml = grades.length > 0
        ? grades.map(g => `<span class="px-3 py-1.5 ${gradeBg} text-sm font-medium rounded-lg">${g}</span>`).join('')
        : `<span class="${theme.textMuted} text-sm italic">Not specified</span>`;

    const teachingInfoHtml = `
        <div class="${theme.cardSolid} rounded-2xl shadow-xl border p-6 animate-slideUp delay-150 hover-lift">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i data-lucide="book-open" class="w-7 h-7 text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg sm:text-xl font-bold ${theme.text}">Teaching Information</h2>
                    <p class="${theme.textMuted} text-sm">Subjects and grades taught</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <p class="text-sm font-semibold ${theme.text} mb-3 flex items-center gap-2">
                        <i data-lucide="book" class="w-4 h-4 ${theme.accentText}"></i>
                        Subjects
                    </p>
                    <div class="flex flex-wrap gap-2">${subjectsHtml}</div>
                </div>
                <div>
                    <p class="text-sm font-semibold ${theme.text} mb-3 flex items-center gap-2">
                        <i data-lucide="layers" class="w-4 h-4 ${theme.accentText}"></i>
                        Grades
                    </p>
                    <div class="flex flex-wrap gap-2">${gradesHtml}</div>
                </div>
            </div>
        </div>
    `;

    // Educator profile section
    let educatorProfileHtml = '';
    if (req.qualification || req.years_experience || req.employment_status || req.employer_code) {
        const qualBg = isPremium ? 'bg-purple-500/10 text-purple-300' : 'bg-purple-50 text-purple-700';
        const expBg = isPremium ? 'bg-green-500/10 text-green-300' : 'bg-green-50 text-green-700';
        const empBg = isPremium ? 'bg-orange-500/10 text-orange-300' : 'bg-orange-50 text-orange-700';

        let profileItems = '';

        if (req.qualification) {
            profileItems += `
                <div class="flex items-center gap-4 p-4 ${theme.sectionBg} rounded-xl">
                    <div class="w-10 h-10 bg-purple-500/10 rounded-lg flex items-center justify-center flex-shrink-0">
                        <i data-lucide="graduation-cap" class="w-5 h-5 text-purple-500"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs ${theme.textSubtle}">Qualification</p>
                        <p class="${theme.text} font-semibold">${req.qualification}</p>
                    </div>
                </div>
            `;
        }

        if (req.years_experience) {
            profileItems += `
                <div class="flex items-center gap-4 p-4 ${theme.sectionBg} rounded-xl">
                    <div class="w-10 h-10 bg-green-500/10 rounded-lg flex items-center justify-center flex-shrink-0">
                        <i data-lucide="briefcase" class="w-5 h-5 text-green-500"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs ${theme.textSubtle}">Experience</p>
                        <p class="${theme.text} font-semibold">${req.years_experience} years</p>
                    </div>
                </div>
            `;
        }

        if (req.employment_status) {
            profileItems += `
                <div class="flex items-center gap-4 p-4 ${theme.sectionBg} rounded-xl">
                    <div class="w-10 h-10 bg-orange-500/10 rounded-lg flex items-center justify-center flex-shrink-0">
                        <i data-lucide="file-check" class="w-5 h-5 text-orange-500"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs ${theme.textSubtle}">Employment Status</p>
                        <p class="${theme.text} font-semibold">${req.employment_status.charAt(0).toUpperCase() + req.employment_status.slice(1)}</p>
                    </div>
                </div>
            `;
        }

        if (req.employer_code) {
            profileItems += `
                <div class="flex items-center gap-4 p-4 ${theme.sectionBg} rounded-xl">
                    <div class="w-10 h-10 bg-blue-500/10 rounded-lg flex items-center justify-center flex-shrink-0">
                        <i data-lucide="hash" class="w-5 h-5 text-blue-500"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs ${theme.textSubtle}">Employer Code</p>
                        <p class="${theme.text} font-semibold font-mono">${req.employer_code}</p>
                    </div>
                </div>
            `;
        }

        educatorProfileHtml = `
            <div class="${theme.cardSolid} rounded-2xl shadow-xl border p-6 animate-slideUp delay-225 hover-lift">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-14 h-14 bg-gradient-to-br from-purple-500 to-pink-600 rounded-xl flex items-center justify-center shadow-lg">
                        <i data-lucide="user-check" class="w-7 h-7 text-white"></i>
                    </div>
                    <div>
                        <h2 class="text-lg sm:text-xl font-bold ${theme.text}">Educator Profile</h2>
                        <p class="${theme.textMuted} text-sm">Professional details</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    ${profileItems}
                </div>
            </div>
        `;
    }

    // Notes/Reason section
    let notesHtml = '';
    if (req.notes && req.notes.trim()) {
        notesHtml = `
            <div class="${theme.cardSolid} rounded-2xl shadow-xl border p-6 animate-slideUp delay-300 hover-lift">
                <div class="flex items-start gap-4">
                    <div class="w-14 h-14 bg-gradient-to-br from-amber-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg flex-shrink-0">
                        <i data-lucide="message-square-text" class="w-7 h-7 text-white"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h2 class="text-lg sm:text-xl font-bold ${theme.text} mb-1">Transfer Reason</h2>
                        <p class="${theme.textMuted} text-sm mb-4">Why they want to transfer</p>
                        <div class="p-4 ${theme.sectionBg} rounded-xl">
                            <p class="${theme.text} text-sm sm:text-base leading-relaxed whitespace-pre-wrap">${req.notes}</p>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    // Bio section
    let bioHtml = '';
    if (req.bio && req.bio.trim()) {
        bioHtml = `
            <div class="${theme.cardSolid} rounded-2xl shadow-xl border p-6 animate-slideUp delay-375 hover-lift">
                <div class="flex items-start gap-4">
                    <div class="w-14 h-14 bg-gradient-to-br from-indigo-500 to-violet-600 rounded-xl flex items-center justify-center shadow-lg flex-shrink-0">
                        <i data-lucide="user" class="w-7 h-7 text-white"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h2 class="text-lg sm:text-xl font-bold ${theme.text} mb-1">About</h2>
                        <p class="${theme.textMuted} text-sm mb-4">Personal introduction</p>
                        <p class="${theme.text} text-sm sm:text-base leading-relaxed">${req.bio}</p>
                    </div>
                </div>
            </div>
        `;
    }

    // Mobile action button
    let mobileActionHtml = '';
    if (req.user_id != currentUserId) {
        mobileActionHtml = `
            <div class="fixed bottom-20 left-4 right-4 sm:hidden z-40">
                <button onclick="openCardMessageModal(${req.user_id}, '${displayName.replace(/'/g, "\\'")}', ${requestId})"
                        class="w-full py-4 ${theme.buttonBg} ${theme.buttonText} rounded-2xl flex items-center justify-center gap-3 shadow-2xl active:scale-95 transition-transform">
                    <i data-lucide="message-circle" class="w-5 h-5"></i>
                    <span>Message ${displayName}</span>
                </button>
            </div>
        `;
    }

    // Assemble full layout
    container.innerHTML = `
        <div class="space-y-5">
            ${profileHeaderHtml}
            ${locationCardsHtml}
            ${teachingInfoHtml}
            ${educatorProfileHtml}
            ${notesHtml}
            ${bioHtml}
        </div>
        ${mobileActionHtml}
    `;

    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function renderViewLimitReached(data) {
    return `
        <div class="${theme.cardSolid} rounded-3xl shadow-xl border p-8 sm:p-12 text-center animate-scaleIn">
            <div class="w-20 h-20 bg-orange-500/10 rounded-2xl mx-auto mb-6 flex items-center justify-center">
                <i data-lucide="eye-off" class="w-10 h-10 text-orange-500"></i>
            </div>
            <h3 class="text-xl sm:text-2xl font-bold ${theme.text} mb-3">View Limit Reached</h3>
            <p class="${theme.textMuted} mb-2 max-w-md mx-auto">${data.message}</p>
            <div class="inline-flex items-center gap-2 px-4 py-2 ${theme.sectionBg} rounded-xl mb-8">
                <i data-lucide="bar-chart-3" class="w-4 h-4 ${theme.textMuted}"></i>
                <span class="${theme.text} font-semibold">${data.views_used}/${data.views_limit}</span>
                <span class="${theme.textMuted} text-sm">views used this month</span>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="${BASE_PATH}/dashboard/subscription"
                   class="inline-flex items-center gap-2 px-6 py-3.5 bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transition-all">
                    <i data-lucide="zap" class="w-5 h-5"></i>
                    Upgrade to Standard - N$100/mo
                </a>
                <a href="${BASE_PATH}/dashboard/browse"
                   class="inline-flex items-center gap-2 px-6 py-3.5 ${theme.buttonBg} ${theme.buttonText} rounded-xl shadow-lg hover:shadow-xl transition-all">
                    <i data-lucide="arrow-left" class="w-5 h-5"></i>
                    Back to Browse
                </a>
            </div>
            <div class="mt-8 p-4 ${theme.sectionBg} rounded-xl">
                <p class="${theme.textMuted} text-sm font-medium mb-2">With Standard Plan (N$100/month):</p>
                <ul class="${theme.text} text-sm space-y-1">
                    <li>✓ Unlimited profile views</li>
                    <li>✓ 5 active transfer posts</li>
                    <li>✓ Unlimited daily messages</li>
                    <li>✓ Priority matching algorithm</li>
                </ul>
            </div>
        </div>
    `;
}

function showUsageToast(stats) {
    if (stats.views_remaining > 0 && stats.views_remaining <= 2) {
        const toast = document.createElement('div');
        toast.className = 'fixed bottom-24 right-4 ' + theme.card + ' border rounded-xl p-4 shadow-2xl z-50 animate-slideUp max-w-sm';
        toast.innerHTML = `
            <div class="flex items-start gap-3">
                <div class="p-2 bg-orange-500/10 rounded-lg shrink-0">
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-orange-500"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="${theme.text} font-bold text-sm mb-1">Low on Views</p>
                    <p class="${theme.textMuted} text-xs">
                        Only ${stats.views_remaining} of ${stats.views_limit} profile views remaining this month.
                        <a href="${BASE_PATH}/dashboard/subscription" class="text-orange-500 hover:text-orange-600 font-semibold">Upgrade for unlimited</a>
                    </p>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="${theme.textMuted} hover:${theme.text}">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        `;
        document.body.appendChild(toast);
        if (typeof lucide !== 'undefined') lucide.createIcons();

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(20px)';
            setTimeout(() => toast.remove(), 300);
        }, 8000);
    }
}

// Renamed from openCardMessageModal to openMessageModal for consistency
function openMessageModal(userId, userName) {
    const modal = document.getElementById('messageModal');
    const userNameSpan = modal.querySelector('#modalUserName');
    const userIdInput = modal.querySelector('#modalUserId');
    const messageForm = modal.querySelector('#messageForm');

    userNameSpan.textContent = userName;
    userIdInput.value = userId;
    messageForm.reset(); // Reset form on open

    // Show modal
    modal.classList.remove('hidden');
    modal.classList.add('flex'); // Use flex for centering

    // Add focus trap or other accessibility features here if needed
    // For simplicity, we'll just ensure the input is focused
    modal.querySelector('textarea').focus();
}

</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
