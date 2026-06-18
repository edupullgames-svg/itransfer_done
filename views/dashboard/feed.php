<?php
/**
 * User Feed Page - Shows transfer requests with advertisements
 * Premium, modern transfer cards with complete information
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';
require_once __DIR__ . '/../../includes/TransferCardHelper.php';

if (!Auth::check()) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$user = Auth::user();
$userId = $user['id'];
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$isPremium = PlanHelper::isPremium($userPlan);
$isFree = PlanHelper::isFree($userPlan);

$maleAvatarUrl = AvatarHelper::getMaleAvatarUrl();
$femaleAvatarUrl = AvatarHelper::getFemaleAvatarUrl();

$pageBasePath = BASE_PATH;

$theme = [
    'bg' => $isPremium ? 'bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900' : 'bg-slate-50',
    'card' => $isPremium ? 'bg-slate-800/90 border-slate-700' : 'bg-white border-slate-200',
    'text' => $isPremium ? 'text-white' : 'text-slate-900',
    'textMuted' => $isPremium ? 'text-slate-400' : 'text-slate-500',
];

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen <?= $theme['bg'] ?> pb-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Sidebar -->
            <div class="hidden lg:block w-64 shrink-0 sticky top-24 self-start">
                <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>
            </div>
            
            <div class="flex-1 min-w-0 space-y-6">
                <!-- Page Header -->
                <div class="<?= $theme['card'] ?> rounded-2xl shadow-lg border p-6">
                    <div class="flex items-center gap-4">
                        <div class="p-3 <?= $isPremium ? 'bg-gradient-to-br from-amber-400 to-orange-500' : 'bg-slate-800' ?> rounded-xl shadow-lg">
                            <i data-lucide="rss" class="w-6 h-6 text-white"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold <?= $theme['text'] ?>">Transfer Feed</h1>
                            <p class="<?= $theme['textMuted'] ?>">Latest transfer requests from educators across Namibia</p>
                        </div>
                    </div>
                </div>

                <!-- Feed Container -->
                <div id="feed-container">
                    <div class="<?= $theme['card'] ?> rounded-2xl p-8 border animate-pulse">
                        <div class="flex items-center gap-4 mb-6">
                            <div class="w-16 h-16 <?= $isPremium ? 'bg-slate-700' : 'bg-slate-200' ?> rounded-2xl"></div>
                            <div class="flex-1">
                                <div class="h-5 <?= $isPremium ? 'bg-slate-700' : 'bg-slate-200' ?> rounded w-1/3 mb-2"></div>
                                <div class="h-4 <?= $isPremium ? 'bg-slate-700' : 'bg-slate-200' ?> rounded w-1/4"></div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3 mb-4">
                            <div class="h-24 <?= $isPremium ? 'bg-slate-700' : 'bg-slate-200' ?> rounded-xl"></div>
                            <div class="h-24 <?= $isPremium ? 'bg-slate-700' : 'bg-slate-200' ?> rounded-xl"></div>
                        </div>
                        <div class="h-12 <?= $isPremium ? 'bg-slate-700' : 'bg-slate-200' ?> rounded-xl"></div>
                    </div>
                </div>
                
                <div id="loadMoreContainer" class="text-center hidden">
                    <button onclick="loadMore()" class="px-8 py-3 <?= $isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400' : 'bg-slate-800 hover:bg-slate-900' ?> text-white font-bold rounded-xl transition-all shadow-lg">
                        Load More Transfers
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>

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
            fetch(`${BASE_PATH}/api/transfer/feed.php?page=${currentPage}&limit=20`),
            fetch(`${BASE_PATH}/api/advertisements/active.php?placement=feed&limit=10`)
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
            <div class="<?= $theme['card'] ?> rounded-2xl p-8 border text-center">
                <i data-lucide="alert-circle" class="w-12 h-12 mx-auto mb-4 <?= $isPremium ? 'text-red-400' : 'text-red-500' ?>"></i>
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
    
    console.log('[v0] Feed page rendering - Transfers:', totalTransfers, 'Adverts:', allAdverts.length);
    
    // Empty state
    if (totalTransfers === 0) {
        html += `
            <div class="<?= $theme['card'] ?> rounded-2xl p-12 border text-center">
                <div class="w-20 h-20 <?= $isPremium ? 'bg-slate-700' : 'bg-slate-100' ?> rounded-full mx-auto mb-4 flex items-center justify-center">
                    <i data-lucide="inbox" class="w-10 h-10 <?= $isPremium ? 'text-slate-500' : 'text-slate-400' ?>"></i>
                </div>
                <h3 class="text-lg font-bold <?= $theme['text'] ?> mb-2">No Transfer Requests Yet</h3>
                <p class="<?= $theme['textMuted'] ?>">Be the first to post a transfer request!</p>
            </div>
        `;
        // Show ad even with no transfers
        if (allAdverts.length > 0) {
            html += renderAdvertisement(allAdverts[0]);
        }
        html += '</div>';
        container.innerHTML = html;
        if (typeof lucide !== 'undefined') lucide.createIcons();
        return;
    }
    
    allTransfers.forEach((transfer, index) => {
        html += renderTransferCard(transfer);
        
        // FIXED: Insert ads after every 4 transfers (index 3, 7, 11, etc.)
        if (allAdverts.length > 0 && (index + 1) % adInterval === 0) {
            console.log('[v0] Inserting ad after transfer', index + 1);
            html += renderAdvertisement(allAdverts[advertIndex % allAdverts.length]);
            advertIndex++;
        }
    });
    
    // FIXED: Show at least one ad for small feeds (2+ transfers)
    if (totalTransfers >= MIN_TRANSFERS_FOR_AD && allAdverts.length > 0 && advertIndex === 0) {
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
        <div class="relative overflow-hidden rounded-2xl border-2 <?= $isPremium ? 'border-amber-500/40 bg-gradient-to-br from-amber-900/30 to-orange-900/30' : 'border-amber-200 bg-gradient-to-br from-amber-50 to-orange-50' ?> shadow-lg">
            <div class="absolute top-3 right-3 px-2.5 py-1 <?= $isPremium ? 'bg-amber-500/40' : 'bg-amber-100' ?> rounded-full text-xs font-bold <?= $isPremium ? 'text-amber-200' : 'text-amber-700' ?> flex items-center gap-1.5 backdrop-blur-sm">
                <i data-lucide="megaphone" class="w-3.5 h-3.5"></i> SPONSORED
            </div>
            <a href="${ad.target_url || '#'}" target="_blank" rel="noopener noreferrer" 
               onclick="trackAdClick(${ad.id})" 
               class="block p-5 hover:opacity-95 transition-opacity">
                <div class="flex items-center gap-5">
                    ${ad.image_url ? `
                        <img src="${ad.image_url}" alt="${ad.title || 'Advertisement'}" 
                             class="w-28 h-28 object-cover rounded-xl shadow-lg flex-shrink-0 border <?= $isPremium ? 'border-amber-500/30' : 'border-amber-200' ?>"
                             onerror="this.style.display='none'">
                    ` : `
                        <div class="w-28 h-28 <?= $isPremium ? 'bg-amber-500/20' : 'bg-amber-100' ?> rounded-xl flex items-center justify-center flex-shrink-0">
                            <i data-lucide="image" class="w-12 h-12 <?= $isPremium ? 'text-amber-400' : 'text-amber-500' ?>"></i>
                        </div>
                    `}
                    <div class="flex-1 min-w-0">
                        <h3 class="font-bold text-lg <?= $theme['text'] ?> mb-1">${ad.title || 'Featured Advertisement'}</h3>
                        <p class="<?= $theme['textMuted'] ?> text-sm mb-3">${ad.company_name || 'Sponsored Content'}</p>
                        <span class="inline-flex items-center gap-1.5 text-sm font-bold <?= $isPremium ? 'text-amber-400' : 'text-amber-600' ?>">
                            Learn more <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </span>
                    </div>
                </div>
            </a>
        </div>
    `;
}

function renderUpgradePrompt() {
    return `
        <div class="relative overflow-hidden rounded-2xl <?= $isPremium ? 'bg-gradient-to-br from-purple-900/60 to-indigo-900/60 border-2 border-purple-500/40' : 'bg-gradient-to-br from-slate-800 to-slate-900 border-2 border-slate-700' ?> p-8 text-center shadow-xl">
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
