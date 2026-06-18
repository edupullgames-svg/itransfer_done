<?php
/**
 * iTransfer Namibia - User Dashboard
 * Works for ALL plan types: Free, Standard, Premium
 * Reorganized: Hero, Quick Actions, Metrics, Transfer Feed (with ads), Mobile Nav
 */

// Required dependencies
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';
require_once __DIR__ . '/../../includes/TransferCardHelper.php';
require_once __DIR__ . '/../../includes/MatchCountHelper.php'; // v2.6.1: Unified match counting

// Optional components - load silently if they exist
$hasProfileWidget = false;

if (file_exists(__DIR__ . '/../../components/ProfileCompletionWidget.php')) {
    try {
        require_once __DIR__ . '/../../components/ProfileCompletionWidget.php';
        $hasProfileWidget = true;
    } catch (Exception $e) {
        error_log("Failed to load ProfileCompletionWidget: " . $e->getMessage());
    }
}

if (file_exists(__DIR__ . '/../../includes/EnterpriseAdvertCard.php')) {
    try {
        require_once __DIR__ . '/../../includes/EnterpriseAdvertCard.php';
    } catch (Exception $e) {
        error_log("Failed to load EnterpriseAdvertCard: " . $e->getMessage());
    }
}

// Get authenticated user (requireAuth() in index.php already validated this)
$user = Auth::user();
$userId = Auth::id();
$userName = $user['name'] ?? 'User';

// Get user plan and theme
$selectedPlan = PlanHelper::getSelectedPlan($pdo, $userId);
$userPlan = $selectedPlan; // For mobile-nav.php compatibility
$theme = DashboardTheme::getTheme($selectedPlan);
$isPremium = ($selectedPlan === 'premium' || $selectedPlan === 'ultimate');
$isStandard = ($selectedPlan === 'standard');
$isFree = !$isPremium && !$isStandard; // Added for feed upgrade prompt

// Get user avatar
$avatarUrl = AvatarHelper::getAvatarUrl($user);
$maleAvatarUrl = AvatarHelper::getMaleAvatarUrl();
$femaleAvatarUrl = AvatarHelper::getFemaleAvatarUrl();

$pageBasePath = BASE_PATH;

// Greeting based on time of day
$hour = (int)date('H');
if ($hour >= 5 && $hour < 12) {
    $greeting = 'Good morning';
    $greetingIcon = 'sunrise';
} elseif ($hour >= 12 && $hour < 17) {
    $greeting = 'Good afternoon';
    $greetingIcon = 'sun';
} else {
    $greeting = 'Good evening';
    $greetingIcon = 'moon';
}

// Daily quote
$dailyQuote = ['quote' => 'Your perfect match is waiting. Stay patient, stay hopeful.', 'author' => 'iTransfer Team'];
try {
    $quoteStmt = $pdo->prepare("SELECT quote, author FROM daily_quotes WHERE is_active = 1 ORDER BY RAND() LIMIT 1");
    $quoteStmt->execute();
    $fetchedQuote = $quoteStmt->fetch(PDO::FETCH_ASSOC);
    if ($fetchedQuote) {
        $dailyQuote = $fetchedQuote;
    }
} catch (Exception $e) {
    error_log("Error fetching daily quote: " . $e->getMessage());
}

// Dashboard statistics
try {
    // v2.6.1: Use unified MatchCountHelper for consistent match counts
    // This ensures dashboard, mobile nav, and matches page all show the same count
    $matchCount = MatchCountHelper::getMatchCount($pdo, $userId, $selectedPlan);
    
    $statsStmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM transfer_requests WHERE user_id = ? AND status = 'active') as my_requests,
            (SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0) as unread
    ");
    $statsStmt->execute([$userId, $userId]);
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    $stats['matches'] = $matchCount; // Use unified count
    
    // Profile completion
    $profileFields = [
        !empty($user['name']),
        !empty($user['email']),
        !empty($user['phone']),
        !empty($user['bio'])
    ];
    $stats['profile_completion'] = round((array_sum($profileFields) / count($profileFields)) * 100);
    
} catch (Exception $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
    $stats = ['my_requests' => 0, 'matches' => 0, 'unread' => 0, 'profile_completion' => 0];
}


$pageTitle = 'Dashboard - iTransfer Namibia';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen <?= $theme['bg'] ?> pb-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Left Sidebar - Desktop only -->
            <div class="hidden lg:block w-64 shrink-0">
                <div class="sticky top-24 space-y-6">
                    <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="flex-1 min-w-0 space-y-6">
                
                <!-- 1. Welcome Hero Section -->
                <div class="<?= $theme['card'] ?> rounded-2xl shadow-xl border p-8 relative overflow-hidden">
                    <?php if ($isPremium): ?>
                    <div class="absolute top-0 right-0 w-96 h-96 bg-gradient-to-br from-amber-500/5 to-orange-500/5 rounded-full blur-3xl"></div>
                    <?php elseif ($isStandard): ?>
                    <div class="absolute top-0 right-0 w-96 h-96 bg-gradient-to-br from-blue-500/5 to-indigo-500/5 rounded-full blur-3xl"></div>
                    <?php endif; ?>
                    
                    <div class="relative z-10">
                        <div class="flex items-start gap-4 mb-5">
                            <div class="shrink-0">
                                <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="<?= htmlspecialchars($userName) ?>" class="w-16 h-16 rounded-full object-cover border-2 <?= $isPremium ? 'border-amber-400' : ($isStandard ? 'border-blue-400' : 'border-gray-300') ?>">
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <i data-lucide="<?= $greetingIcon ?>" class="w-5 h-5 <?= $theme['accentText'] ?>"></i>
                                    <h1 class="text-2xl lg:text-3xl font-bold <?= $theme['text'] ?> <?= $isPremium ? $theme['textShadow'] : '' ?>">
                                        <?= $greeting ?>, <?= htmlspecialchars(explode(' ', $userName)[0]) ?>!
                                    </h1>
                                </div>
                                <p class="<?= $theme['textMuted'] ?> text-sm font-medium">
                                    <?= DashboardTheme::getPlanBadge($selectedPlan, 'md') ?>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Daily Quote -->
                        <div class="<?= $isPremium ? 'bg-slate-800/50 border-slate-700' : ($isStandard ? 'bg-blue-50 border-blue-200' : 'bg-gray-50 border-gray-200') ?> border rounded-xl p-5 mb-5">
                            <div class="flex gap-3">
                                <i data-lucide="quote" class="w-5 h-5 <?= $theme['accentText'] ?> shrink-0 mt-1"></i>
                                <div class="flex-1">
                                    <p class="<?= $theme['text'] ?> text-base font-semibold leading-relaxed mb-2">
                                        "<?= htmlspecialchars($dailyQuote['quote']) ?>"
                                    </p>
                                    <p class="<?= $theme['textMuted'] ?> text-sm font-medium">
                                        — <?= htmlspecialchars($dailyQuote['author']) ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Profile Strength -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm font-bold <?= $theme['text'] ?>">Profile Strength</span>
                                <span class="text-sm font-extrabold <?= $theme['accentText'] ?>"><?= $stats['profile_completion'] ?>%</span>
                            </div>
                            <div class="w-full h-3 <?= $isPremium ? 'bg-slate-700' : ($isStandard ? 'bg-blue-100' : 'bg-gray-200') ?> rounded-full overflow-hidden">
                                <div class="h-full <?= $theme['accentBg'] ?> transition-all duration-500" style="width: <?= $stats['profile_completion'] ?>%"></div>
                            </div>
                            <?php if ($stats['profile_completion'] < 100): ?>
                            <p class="<?= $theme['textMuted'] ?> text-xs mt-2 font-medium">
                                Complete your profile to attract better matches • <a href="<?= BASE_PATH ?>/dashboard/profile" class="<?= $theme['accentText'] ?> font-bold underline hover:no-underline">Update now</a>
                            </p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Added prominent CTA button for creating transfer requests -->
                        <div class="mt-6 pt-6 border-t <?= $isPremium ? 'border-slate-700' : ($isStandard ? 'border-blue-200' : 'border-gray-200') ?>">
                            <a href="<?= BASE_PATH ?>/dashboard/create-request" 
                               class="group flex items-center justify-center gap-3 w-full py-4 px-6 
                                      <?= $isPremium 
                                          ? 'bg-gradient-to-r from-amber-500 via-amber-600 to-orange-500 hover:from-amber-400 hover:via-amber-500 hover:to-orange-400 shadow-lg shadow-amber-500/30' 
                                          : ($isStandard 
                                              ? 'bg-gradient-to-r from-blue-500 via-blue-600 to-indigo-600 hover:from-blue-400 hover:via-blue-500 hover:to-indigo-500 shadow-lg shadow-blue-500/30' 
                                              : 'bg-gradient-to-r from-slate-800 via-slate-900 to-slate-800 hover:from-slate-700 hover:via-slate-800 hover:to-slate-700 shadow-lg shadow-slate-500/20') ?> 
                                      text-white rounded-2xl font-bold text-lg transition-all duration-300 transform hover:scale-[1.02] active:scale-[0.98]">
                                <span class="flex items-center justify-center w-10 h-10 bg-white/20 rounded-xl group-hover:bg-white/30 transition-colors">
                                    <i data-lucide="plus-circle" class="w-6 h-6"></i>
                                </span>
                                <span class="flex flex-col items-start">
                                    <span class="text-lg font-extrabold">Create Transfer Request</span>
                                    <span class="text-xs font-medium opacity-90">Find your perfect match today</span>
                                </span>
                                <i data-lucide="arrow-right" class="w-5 h-5 ml-auto group-hover:translate-x-1 transition-transform"></i>
                            </a>
                            <p class="text-center <?= $theme['textMuted'] ?> text-xs mt-3 font-medium">
                                <i data-lucide="info" class="w-3 h-3 inline-block mr-1"></i>
                                Post your transfer request to connect with educators across Namibia
                            </p>
                        </div>
                        <!-- End of CTA button -->
                    </div>
                </div>

                <!-- 2. Quick Action Menu - Visible Grid -->
                <div class="<?= $theme['card'] ?> rounded-2xl shadow-lg border p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="p-2 <?= $isPremium ? 'bg-amber-500/10' : ($isStandard ? 'bg-blue-500/10' : 'bg-gray-500/10') ?> rounded-lg">
                            <i data-lucide="layout-grid" class="w-5 h-5 <?= $theme['accentText'] ?>"></i>
                        </div>
                        <h2 class="text-lg font-bold <?= $theme['text'] ?>">Quick Actions</h2>
                    </div>
                    <div class="grid grid-cols-3 sm:grid-cols-6 gap-3">
                        <!-- New Request -->
                        <a href="<?= BASE_PATH ?>/dashboard/create-request" class="flex flex-col items-center gap-2 p-4 <?= $isPremium ? 'bg-slate-800/50 hover:bg-slate-700/50 border-slate-700' : ($isStandard ? 'bg-blue-50 hover:bg-blue-100 border-blue-200' : 'bg-gray-50 hover:bg-gray-100 border-gray-200') ?> border rounded-xl transition-all duration-200 group">
                            <div class="w-12 h-12 <?= $isPremium ? 'bg-blue-500/20' : 'bg-blue-100' ?> rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <i data-lucide="file-plus" class="w-6 h-6 <?= $isPremium ? 'text-blue-400' : 'text-blue-600' ?>"></i>
                            </div>
                            <span class="text-xs font-semibold <?= $theme['text'] ?> text-center">New Request</span>
                        </a>

                        <!-- Browse -->
                        <a href="<?= BASE_PATH ?>/dashboard/browse" class="flex flex-col items-center gap-2 p-4 <?= $isPremium ? 'bg-slate-800/50 hover:bg-slate-700/50 border-slate-700' : ($isStandard ? 'bg-blue-50 hover:bg-blue-100 border-blue-200' : 'bg-gray-50 hover:bg-gray-100 border-gray-200') ?> border rounded-xl transition-all duration-200 group">
                            <div class="w-12 h-12 <?= $isPremium ? 'bg-emerald-500/20' : 'bg-emerald-100' ?> rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <i data-lucide="search" class="w-6 h-6 <?= $isPremium ? 'text-emerald-400' : 'text-emerald-600' ?>"></i>
                            </div>
                            <span class="text-xs font-semibold <?= $theme['text'] ?> text-center">Browse</span>
                        </a>

                        <!-- Matches -->
                        <a href="<?= BASE_PATH ?>/dashboard/matches" class="flex flex-col items-center gap-2 p-4 <?= $isPremium ? 'bg-slate-800/50 hover:bg-slate-700/50 border-slate-700' : ($isStandard ? 'bg-blue-50 hover:bg-blue-100 border-blue-200' : 'bg-gray-50 hover:bg-gray-100 border-gray-200') ?> border rounded-xl transition-all duration-200 group relative">
                            <div class="w-12 h-12 <?= $isPremium ? 'bg-amber-500/20' : 'bg-amber-100' ?> rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <i data-lucide="zap" class="w-6 h-6 <?= $isPremium ? 'text-amber-400' : 'text-amber-600' ?>"></i>
                            </div>
                            <span class="text-xs font-semibold <?= $theme['text'] ?> text-center">Matches</span>
                            <?php if ($stats['matches'] > 0): ?>
                            <span class="absolute top-2 right-2 w-5 h-5 <?= $isPremium ? 'bg-amber-500' : 'bg-amber-500' ?> text-white text-[10px] font-bold rounded-full flex items-center justify-center"><?= $stats['matches'] > 9 ? '9+' : $stats['matches'] ?></span>
                            <?php endif; ?>
                        </a>

                        <!-- Messages -->
                        <a href="<?= BASE_PATH ?>/dashboard/chat" class="flex flex-col items-center gap-2 p-4 <?= $isPremium ? 'bg-slate-800/50 hover:bg-slate-700/50 border-slate-700' : ($isStandard ? 'bg-blue-50 hover:bg-blue-100 border-blue-200' : 'bg-gray-50 hover:bg-gray-100 border-gray-200') ?> border rounded-xl transition-all duration-200 group relative">
                            <div class="w-12 h-12 <?= $isPremium ? 'bg-purple-500/20' : 'bg-purple-100' ?> rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <i data-lucide="message-circle" class="w-6 h-6 <?= $isPremium ? 'text-purple-400' : 'text-purple-600' ?>"></i>
                            </div>
                            <span class="text-xs font-semibold <?= $theme['text'] ?> text-center">Messages</span>
                            <?php if ($stats['unread'] > 0): ?>
                            <span class="absolute top-2 right-2 w-5 h-5 bg-purple-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center"><?= $stats['unread'] > 9 ? '9+' : $stats['unread'] ?></span>
                            <?php endif; ?>
                        </a>

                        <!-- My Requests -->
                        <a href="<?= BASE_PATH ?>/dashboard/requests" class="flex flex-col items-center gap-2 p-4 <?= $isPremium ? 'bg-slate-800/50 hover:bg-slate-700/50 border-slate-700' : ($isStandard ? 'bg-blue-50 hover:bg-blue-100 border-blue-200' : 'bg-gray-50 hover:bg-gray-100 border-gray-200') ?> border rounded-xl transition-all duration-200 group relative">
                            <div class="w-12 h-12 <?= $isPremium ? 'bg-rose-500/20' : 'bg-rose-100' ?> rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <i data-lucide="file-text" class="w-6 h-6 <?= $isPremium ? 'text-rose-400' : 'text-rose-600' ?>"></i>
                            </div>
                            <span class="text-xs font-semibold <?= $theme['text'] ?> text-center">My Requests</span>
                            <?php if ($stats['my_requests'] > 0): ?>
                            <span class="absolute top-2 right-2 w-5 h-5 bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center"><?= $stats['my_requests'] > 9 ? '9+' : $stats['my_requests'] ?></span>
                            <?php endif; ?>
                        </a>

                        <!-- Profile -->
                        <a href="<?= BASE_PATH ?>/dashboard/profile" class="flex flex-col items-center gap-2 p-4 <?= $isPremium ? 'bg-slate-800/50 hover:bg-slate-700/50 border-slate-700' : ($isStandard ? 'bg-blue-50 hover:bg-blue-100 border-blue-200' : 'bg-gray-50 hover:bg-gray-100 border-gray-200') ?> border rounded-xl transition-all duration-200 group">
                            <div class="w-12 h-12 <?= $isPremium ? 'bg-slate-600/50' : 'bg-slate-100' ?> rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <i data-lucide="user" class="w-6 h-6 <?= $isPremium ? 'text-slate-400' : 'text-slate-600' ?>"></i>
                            </div>
                            <span class="text-xs font-semibold <?= $theme['text'] ?> text-center">Profile</span>
                        </a>
                    </div>
                </div>

                <!-- 4. Transfer Feed from Other Users (with interleaved ads) -->
                <div class="<?= $theme['card'] ?> rounded-2xl shadow-lg border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-3">
                            <div class="p-2 <?= $isPremium ? 'bg-gradient-to-br from-amber-400 to-orange-500' : ($isStandard ? 'bg-gradient-to-br from-blue-500 to-indigo-600' : 'bg-slate-800') ?> rounded-xl shadow-lg">
                                <i data-lucide="rss" class="w-5 h-5 text-white"></i>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold <?= $theme['text'] ?>">Transfer Feed</h2>
                                <p class="text-xs <?= $theme['textMuted'] ?>">Latest transfer requests from educators</p>
                            </div>
                        </div>
                        <a href="<?= BASE_PATH ?>/dashboard/feed" class="text-sm <?= $theme['accentText'] ?> font-medium hover:underline flex items-center gap-1">
                            View All <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                    </div>
                    
                    <!-- Feed Container - Loaded via JS -->
                    <div id="feed-container">
                        <!-- Loading skeleton -->
                        <div class="space-y-4">
                            <div class="<?= $isPremium ? 'bg-slate-800/50' : 'bg-gray-100' ?> rounded-2xl p-6 animate-pulse">
                                <div class="flex items-center gap-4 mb-4">
                                    <div class="w-14 h-14 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-200' ?> rounded-2xl"></div>
                                    <div class="flex-1">
                                        <div class="h-4 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-200' ?> rounded w-1/3 mb-2"></div>
                                        <div class="h-3 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-200' ?> rounded w-1/4"></div>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-3 mb-3">
                                    <div class="h-20 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-200' ?> rounded-xl"></div>
                                    <div class="h-20 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-200' ?> rounded-xl"></div>
                                </div>
                                <div class="h-10 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-200' ?> rounded-xl"></div>
                            </div>
                            <div class="<?= $isPremium ? 'bg-slate-800/50' : 'bg-gray-100' ?> rounded-2xl p-6 animate-pulse">
                                <div class="flex items-center gap-4 mb-4">
                                    <div class="w-14 h-14 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-200' ?> rounded-2xl"></div>
                                    <div class="flex-1">
                                        <div class="h-4 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-200' ?> rounded w-1/3 mb-2"></div>
                                        <div class="h-3 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-200' ?> rounded w-1/4"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Load More Button -->
                    <div id="loadMoreContainer" class="text-center mt-6 hidden">
                        <button onclick="loadMore()" class="px-8 py-3 <?= $isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400' : ($isStandard ? 'bg-gradient-to-r from-blue-500 to-indigo-500 hover:from-blue-600 hover:to-indigo-600' : 'bg-slate-800 hover:bg-slate-900') ?> text-white font-bold rounded-xl transition-all shadow-lg">
                            Load More Transfers
                        </button>
                    </div>
                </div>

                <!-- Upgrade CTA for Free Users -->
                <?php if ($selectedPlan === 'free'): ?>
                <div class="bg-gradient-to-r from-blue-600 to-indigo-600 rounded-2xl p-6 text-white">
                    <div class="flex flex-col md:flex-row items-center gap-4">
                        <div class="flex-1">
                            <h3 class="text-xl font-bold mb-2">Upgrade to Premium</h3>
                            <p class="text-blue-100">Get unlimited matches, priority support, and advanced features to find your perfect transfer faster.</p>
                        </div>
                        <a href="<?= BASE_PATH ?>/dashboard/subscription" class="shrink-0 px-6 py-3 bg-white text-blue-600 font-bold rounded-xl hover:bg-blue-50 transition-colors">
                            View Plans
                        </a>
                    </div>
                </div>
                <?php endif; ?>

            </div>
            
            <!-- Removed Right Sidebar as requested -->
        </div>
    </div>
</div>

<!-- JavaScript for Transfer Feed with Ads (same logic as feed.php) -->
<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const isPremium = <?= $isPremium ? 'true' : 'false' ?>;
const isFree = <?= $isFree ? 'true' : 'false' ?>;
const MALE_AVATAR = '<?= $maleAvatarUrl ?>';
const FEMALE_AVATAR = '<?= $femaleAvatarUrl ?>';

// Ads should appear after every 4 transfer cards for better business visibility
const AD_INTERVAL = 4;
const MIN_TRANSFERS_FOR_AD = 2; // Show ad even with small feeds (min 2 transfers)
let currentPage = 1;
let isLoading = false;
let allTransfers = [];
let allAdverts = [];

document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') lucide.createIcons();
    loadFeed();
});

async function loadFeed() {
    if (isLoading) return;
    isLoading = true;
    
    try {
        const [transfersResponse, advertsResponse] = await Promise.all([
            fetch(`${BASE_PATH}/api/transfer/feed.php?page=${currentPage}&limit=10`),
            fetch(`${BASE_PATH}/api/advertisements/active.php?placement=feed&limit=5`)
        ]);
        
        const transfersData = await transfersResponse.json();
        const advertsData = await advertsResponse.json();
        
        if (transfersData.success && transfersData.data) {
            if (currentPage === 1) {
                allTransfers = transfersData.data;
            } else {
                allTransfers = [...allTransfers, ...transfersData.data];
            }
        }
        
        if (advertsData.success && advertsData.ads) {
            allAdverts = advertsData.ads;
        }
        
        renderFeed();
        document.getElementById('loadMoreContainer').classList.toggle('hidden', !transfersData.hasMore);
        
    } catch (error) {
        console.error('Feed load error:', error);
        document.getElementById('feed-container').innerHTML = `
            <div class="${isPremium ? 'bg-slate-800/50 border-slate-700' : 'bg-white border-gray-200'} rounded-2xl p-8 border text-center">
                <i data-lucide="alert-circle" class="w-12 h-12 mx-auto mb-4 ${isPremium ? 'text-red-400' : 'text-red-500'}"></i>
                <p class="text-red-500 font-medium">Failed to load feed. Please refresh the page.</p>
            </div>
        `;
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }
    
    isLoading = false;
}

function renderFeed() {
    const container = document.getElementById('feed-container');
    let html = '<div class="space-y-6">';
    
    let advertIndex = 0;
    const totalTransfers = allTransfers.length;
    
    // FIXED: Show ads after every 4 transfer cards (as requested for business visibility)
    const adInterval = AD_INTERVAL; // Always 4
    
    console.log('[v0] Feed rendering - Transfers:', totalTransfers, 'Adverts:', allAdverts.length, 'Interval:', adInterval);
    
    // Empty state
    if (totalTransfers === 0) {
        html += `
            <div class="${isPremium ? 'bg-slate-800/50 border-slate-700' : 'bg-white border-gray-200'} rounded-2xl p-12 border text-center">
                <div class="w-20 h-20 ${isPremium ? 'bg-slate-700' : 'bg-gray-100'} rounded-full mx-auto mb-4 flex items-center justify-center">
                    <i data-lucide="inbox" class="w-10 h-10 ${isPremium ? 'text-slate-500' : 'text-gray-400'}"></i>
                </div>
                <h3 class="text-lg font-bold ${isPremium ? 'text-white' : 'text-gray-900'} mb-2">No Transfer Requests Yet</h3>
                <p class="${isPremium ? 'text-slate-400' : 'text-gray-500'}">Be the first to post a transfer request!</p>
            </div>
        `;
        // Show ad even with no transfers
        if (allAdverts.length > 0) {
            html += renderAdvertisement(allAdverts[0]);
            console.log('[v0] Showing ad in empty state');
        }
        html += '</div>';
        container.innerHTML = html;
        if (typeof lucide !== 'undefined') lucide.createIcons();
        return;
    }
    
    allTransfers.forEach((transfer, index) => {
        html += renderTransferCard(transfer, index);
        
        // FIXED: Insert ads after every 4 transfers (index 3, 7, 11, etc.)
        // This ensures ads are visible and business-friendly
        if (allAdverts.length > 0 && (index + 1) % adInterval === 0) {
            const adToShow = allAdverts[advertIndex % allAdverts.length];
            console.log('[v0] Inserting ad at position', index + 1, '- Ad:', adToShow?.title || 'N/A');
            html += renderAdvertisement(adToShow);
            advertIndex++;
        }
    });
    
    // FIXED: Show at least one ad for small feeds (2+ transfers)
    if (totalTransfers >= MIN_TRANSFERS_FOR_AD && allAdverts.length > 0 && advertIndex === 0) {
        console.log('[v0] Adding ad at end for small feed');
        html += renderAdvertisement(allAdverts[0]);
    }
    
    // Upgrade prompt for free users
    if (isFree && totalTransfers >= 3) {
        html += renderUpgradePrompt();
    }
    
    html += '</div>';
    container.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function renderAdvertisement(ad) {
    if (!ad) return '';
    return `
        <div class="relative overflow-hidden rounded-2xl border-2 ${isPremium ? 'border-amber-500/40 bg-gradient-to-br from-amber-900/30 to-orange-900/30' : 'border-amber-200 bg-gradient-to-br from-amber-50 to-orange-50'} shadow-lg">
            <div class="absolute top-3 right-3 z-10 px-2 py-0.5 ${isPremium ? 'bg-amber-500/40' : 'bg-amber-100'} rounded-full text-[10px] font-bold ${isPremium ? 'text-amber-200' : 'text-amber-700'} flex items-center gap-1 backdrop-blur-sm">
                <i data-lucide="megaphone" class="w-3 h-3"></i> AD
            </div>
            <a href="${ad.target_url || '#'}" target="_blank" rel="noopener noreferrer" 
               onclick="trackAdClick(${ad.id})" 
               class="block hover:opacity-95 transition-opacity">
                <!-- Image on top -->
                ${ad.image_url ? `
                    <div class="w-full h-40 overflow-hidden">
                        <img src="${ad.image_url}" alt="${ad.title || 'Advertisement'}" 
                             class="w-full h-full object-cover"
                             onerror="this.parentElement.innerHTML='<div class=\\'w-full h-full ${isPremium ? 'bg-amber-500/20' : 'bg-amber-100'} flex items-center justify-center\\'><i data-lucide=\\'image\\' class=\\'w-12 h-12 ${isPremium ? 'text-amber-400' : 'text-amber-500'}\\'></i></div>'">
                    </div>
                ` : `
                    <div class="w-full h-32 ${isPremium ? 'bg-amber-500/20' : 'bg-amber-100'} flex items-center justify-center">
                        <i data-lucide="image" class="w-12 h-12 ${isPremium ? 'text-amber-400' : 'text-amber-500'}"></i>
                    </div>
                `}
                <!-- Text underneath -->
                <div class="p-4">
                    <h3 class="font-bold text-base ${isPremium ? 'text-white' : 'text-gray-900'} mb-1 line-clamp-1">${ad.title || 'Featured Advertisement'}</h3>
                    <p class="${isPremium ? 'text-slate-400' : 'text-gray-500'} text-xs mb-2 line-clamp-1">${ad.company_name || 'Sponsored Content'}</p>
                    <span class="inline-flex items-center gap-1 text-xs font-bold ${isPremium ? 'text-amber-400' : 'text-amber-600'}">
                        Learn more <i data-lucide="arrow-right" class="w-3 h-3"></i>
                    </span>
                </div>
            </a>
        </div>
    `;
}

function renderUpgradePrompt() {
    return `
        <div class="relative overflow-hidden rounded-2xl ${isPremium ? 'bg-gradient-to-br from-purple-900/60 to-indigo-900/60 border-2 border-purple-500/40' : 'bg-gradient-to-br from-slate-800 to-slate-900 border-2 border-slate-700'} p-8 text-center shadow-xl">
            <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-amber-400 via-orange-500 to-amber-400"></div>
            <div class="w-16 h-16 bg-gradient-to-br from-amber-400 to-orange-500 rounded-2xl mx-auto mb-5 flex items-center justify-center shadow-lg shadow-amber-500/30">
                <i data-lucide="crown" class="w-8 h-8 text-white"></i>
            </div>
            <h3 class="text-2xl font-bold text-white mb-3">Unlock Premium Features</h3>
            <p class="text-slate-300 mb-6 max-w-md mx-auto">Upgrade to post unlimited transfers, message freely, and get priority matching with other educators.</p>
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="${BASE_PATH}/dashboard/subscription" class="px-6 py-3 bg-white text-slate-900 font-bold rounded-xl hover:bg-slate-100 transition-all shadow-lg flex items-center justify-center gap-2">
                    <i data-lucide="zap" class="w-4 h-4"></i> Standard N$100
                </a>
                <a href="${BASE_PATH}/dashboard/subscription" class="px-6 py-3 bg-gradient-to-r from-amber-500 to-orange-500 text-white font-bold rounded-xl hover:from-amber-400 hover:to-orange-400 transition-all shadow-lg shadow-amber-500/30 flex items-center justify-center gap-2">
                    <i data-lucide="crown" class="w-4 h-4"></i> Premium N$200
                </a>
            </div>
        </div>
    `;
}

// TransferCardHelper JS (from PHP helper class)
<?= TransferCardHelper::getTransferCardJS($theme, $isPremium ? 'true' : 'false', $maleAvatarUrl, $femaleAvatarUrl, $pageBasePath) ?>

function trackAdClick(adId) {
    fetch(`${BASE_PATH}/api/advertisements/track-click.php`, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ad_id: adId})
    }).catch(err => console.error('Ad tracking error:', err));
}

function loadMore() {
    currentPage++;
    loadFeed();
}
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>

<?php 
require_once __DIR__ . '/../partials/mobile-nav.php'; 
?>
