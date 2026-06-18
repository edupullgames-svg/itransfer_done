<?php
/**
 * Matches Page
 * Updated with premium escrow offer functionality and consistent theme
 * Added teaser card support for free users
 * FIXED: Hide sidebar on mobile, improved upgrade CTA visibility, fixed ad images
 * ENHANCED: Added school, phases, subjects display + View Details button + Premium contact features
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';

requireLogin();

$user = Auth::user();
$userId = $user['id'];
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$isPremium = PlanHelper::isPremium($userPlan);
$isStandard = PlanHelper::isStandardOrHigher($userPlan) && !$isPremium;
$isFree = !PlanHelper::isStandardOrHigher($userPlan);
$hasUnlimitedViews = PlanHelper::hasUnlimitedTransferViews($userPlan);
$transferViewLimit = PlanHelper::getTransferViewLimit($userPlan);
$isEscrowEnabled = PlanHelper::hasFeatureAccess($userPlan, 'escrow');
$canViewFullMatches = PlanHelper::canViewFullMatch($userPlan);

$theme = DashboardTheme::getTheme($isPremium, $isStandard);

$currentUserName = $user['name'] ?? 'A teacher';
$currentUserSchool = '';
$currentUserRegion = '';

try {
    $stmt = $pdo->prepare("SELECT current_school, current_region FROM transfer_requests WHERE user_id = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$userId]);
    $userRequest = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($userRequest) {
        $currentUserSchool = $userRequest['current_school'] ?? '';
        $currentUserRegion = $userRequest['current_region'] ?? '';
    }
} catch (Exception $e) {
    // Silent fail
}

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen <?= $theme['bg'] ?> pt-8 pb-24 lg:pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Hide sidebar on mobile - only show on lg screens -->
            <div class="hidden lg:block w-64 shrink-0">
                <div class="sticky top-24 space-y-6">
                    <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>
                </div>
            </div>

            <!-- Main Content -->
            <div class="flex-1 space-y-6">
                <!-- Header Card -->
                <div class="<?= $theme['card'] ?> rounded-3xl shadow-xl border p-6 lg:p-8">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="p-3 <?= $isPremium ? 'bg-purple-500/20' : 'bg-purple-100' ?> rounded-xl">
                                <i data-lucide="heart" class="w-6 h-6 <?= $isPremium ? 'text-purple-400' : 'text-purple-600' ?>"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl lg:text-3xl font-bold <?= $theme['text'] ?>">Your Matches</h1>
                                <p class="<?= $theme['textMuted'] ?>">Teachers interested in locations matching your preferences</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <button id="refresh-matches-btn" onclick="refreshMatches()"
                                class="px-4 py-2 <?= $isPremium ? 'bg-slate-700 text-slate-100 hover:bg-slate-600' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?> text-sm font-bold rounded-full transition flex items-center gap-2">
                                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                <span>Refresh</span>
                            </button>
                            <span class="px-4 py-2 <?= $isPremium ? 'bg-green-500/20 text-green-400' : 'bg-green-50 text-green-700' ?> text-sm font-bold rounded-full">
                                <span id="match-count">0</span> Matches Found
                            </span>
                        </div>
                    </div>

                    <!-- Enhanced Free user upgrade notice - more visible -->
                    <?php if ($isFree): ?>
                    <div class="mt-4 bg-gradient-to-r from-orange-500 to-amber-500 rounded-xl p-5 shadow-lg">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                            <div class="p-3 bg-white/20 rounded-xl shrink-0">
                                <i data-lucide="crown" class="w-6 h-6 text-white"></i>
                            </div>
                            <div class="flex-1">
                                <p class="font-bold text-white text-lg">Upgrade to See Full Match Details</p>
                                <p class="text-sm text-orange-100 mt-1">You have matches waiting! Upgrade now to view names, schools, subjects and connect directly.</p>
                            </div>
                            <a href="<?= BASE_PATH ?>/dashboard/subscription" class="w-full sm:w-auto px-6 py-3 bg-white hover:bg-orange-50 text-orange-600 rounded-xl text-sm font-bold transition shadow-lg flex items-center justify-center gap-2">
                                <i data-lucide="unlock" class="w-4 h-4"></i>
                                Upgrade to Premium
                            </a>
                        </div>
                    </div>
                    <?php elseif (!$hasUnlimitedViews): ?>
                    <div class="mt-4 <?= $isPremium ? 'bg-amber-500/10 border-amber-500/30' : 'bg-amber-50 border-amber-200' ?> rounded-xl p-3 flex items-center gap-3 border">
                        <i data-lucide="info" class="w-5 h-5 <?= $isPremium ? 'text-amber-400' : 'text-amber-600' ?>"></i>
                        <p class="text-sm <?= $isPremium ? 'text-amber-300' : 'text-amber-800' ?>">
                            <strong>Standard Plan:</strong> Viewing <?= $transferViewLimit ?> matches max.
                            <a href="<?= BASE_PATH ?>/dashboard/subscription" class="underline font-semibold hover:opacity-80">Upgrade for unlimited</a>
                        </p>
                    </div>
                    <?php endif; ?>

                    <!-- Escrow feature highlight for premium users -->
                    <?php if ($isEscrowEnabled): ?>
                    <div class="mt-4 bg-gradient-to-r <?= $isPremium ? 'from-amber-500/10 to-orange-500/10 border-amber-500/30' : 'from-purple-50 to-indigo-50 border-purple-200' ?> rounded-xl p-4 border flex items-center gap-3">
                        <div class="p-2 <?= $isPremium ? 'bg-amber-500/20' : 'bg-purple-100' ?> rounded-lg">
                            <i data-lucide="shield-check" class="w-5 h-5 <?= $isPremium ? 'text-amber-400' : 'text-purple-600' ?>"></i>
                        </div>
                        <div class="flex-1">
                            <p class="font-bold <?= $theme['text'] ?> text-sm">Secure Escrow Available</p>
                            <p class="text-xs <?= $theme['textMuted'] ?>">Make binding offers to your matches with payment protection</p>
                        </div>
                        <a href="<?= BASE_PATH ?>/dashboard/escrow" class="px-3 py-1.5 <?= $isPremium ? 'bg-amber-500 text-slate-900' : 'bg-purple-600 text-white' ?> rounded-lg text-xs font-bold transition hover:opacity-90">
                            View Escrow
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Advertisement banner below header on matches page -->
                <?php
                // Load advertisement component
                if (file_exists(__DIR__ . '/../../components/advertisement.php')) {
                    require_once __DIR__ . '/../../components/advertisement.php';
                    renderAdvertisement('feed', 'banner', 1);
                }
                ?>

                <!-- Matches Container -->
                <div id="matches-container" class="space-y-6">
                    <div class="<?= $theme['card'] ?> p-8 rounded-2xl border text-center">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 <?= $isPremium ? 'border-amber-500' : 'border-blue-600' ?> mx-auto"></div>
                        <p class="<?= $theme['textMuted'] ?> mt-4">Finding matches for you...</p>
                    </div>
                </div>

                <!-- Always visible upgrade CTA for non-premium users -->
                <?php if (!$isPremium): ?>
                <div id="upgrade-matches-cta" class="bg-gradient-to-r from-purple-600 via-indigo-600 to-purple-700 rounded-2xl p-6 sm:p-8 text-center text-white shadow-xl">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-white/20 rounded-full mb-4">
                        <i data-lucide="crown" class="w-8 h-8"></i>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-bold mb-2">Unlock Premium Features</h3>
                    <p class="text-purple-100 mb-6 text-sm sm:text-base max-w-md mx-auto">
                        Get unlimited matches, direct WhatsApp contact, phone calls, priority support, and exclusive escrow protection.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center">
                        <a href="<?= BASE_PATH ?>/dashboard/subscription" class="inline-flex items-center justify-center gap-2 px-8 py-4 bg-white text-purple-600 font-bold rounded-xl hover:bg-purple-50 transition shadow-lg">
                            <i data-lucide="crown" class="w-5 h-5"></i>
                            Upgrade to Premium - N$200/mo
                        </a>
                        <a href="<?= BASE_PATH ?>/dashboard/subscription" class="inline-flex items-center justify-center gap-2 px-6 py-4 bg-purple-500/30 text-white font-bold rounded-xl hover:bg-purple-500/40 transition border border-white/20">
                            <i data-lucide="star" class="w-4 h-4"></i>
                            View All Plans
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Message Modal -->
<?php require_once __DIR__ . '/../../components/message-modal.php'; ?>

<!-- Escrow Offer Modal (Premium Only) -->
<?php if ($isEscrowEnabled): ?>
<div id="escrow-offer-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="<?= $theme['card'] ?> rounded-2xl shadow-2xl max-w-md w-full p-6 border">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-3">
                <div class="p-2 <?= $isPremium ? 'bg-amber-500/20' : 'bg-purple-100' ?> rounded-lg">
                    <i data-lucide="handshake" class="w-5 h-5 <?= $isPremium ? 'text-amber-400' : 'text-purple-600' ?>"></i>
                </div>
                <h3 class="text-xl font-bold <?= $theme['text'] ?>">Make Escrow Offer</h3>
            </div>
            <button onclick="closeEscrowModal()" class="p-2 <?= $theme['hoverBg'] ?> rounded-lg transition">
                <i data-lucide="x" class="w-5 h-5 <?= $theme['textMuted'] ?>"></i>
            </button>
        </div>

        <div class="mb-4 p-3 <?= $isPremium ? 'bg-slate-700/50' : 'bg-gray-50' ?> rounded-xl border">
            <p class="text-sm <?= $theme['textMuted'] ?>">Making offer to:</p>
            <p id="offer-recipient-name" class="font-bold <?= $theme['text'] ?>">-</p>
        </div>

        <form id="escrow-offer-form" class="space-y-4">
            <input type="hidden" name="payee_id" id="escrow-payee-id">
            <input type="hidden" name="request_id" id="escrow-request-id">

            <div>
                <label class="block text-sm font-medium <?= $theme['text'] ?> mb-1">Offer Amount (N$)</label>
                <input type="number" name="amount" id="escrow-amount" min="100" step="50" class="w-full px-4 py-3 rounded-xl <?= $theme['input'] ?> border focus:ring-2 outline-none" placeholder="e.g., 1000" required>
                <p class="text-xs <?= $theme['textMuted'] ?> mt-1">Minimum offer: N$100</p>
            </div>

            <div>
                <label class="block text-sm font-medium <?= $theme['text'] ?> mb-1">Message (Optional)</label>
                <textarea name="message" rows="3" class="w-full px-4 py-3 rounded-xl <?= $theme['input'] ?> border focus:ring-2 outline-none" placeholder="Add a message to your offer..."></textarea>
            </div>

            <div class="<?= $isPremium ? 'bg-amber-500/10 border-amber-500/30' : 'bg-blue-50 border-blue-200' ?> rounded-xl p-4 border">
                <div class="flex items-start gap-3">
                    <i data-lucide="info" class="w-5 h-5 <?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?> mt-0.5"></i>
                    <div class="text-sm <?= $isPremium ? 'text-amber-300' : 'text-blue-700' ?>">
                        <p class="font-medium mb-1">How Escrow Works:</p>
                        <ul class="space-y-1 text-xs">
                            <li>1. You make an offer to the other teacher</li>
                            <li>2. If accepted, you pay into our escrow account</li>
                            <li>3. Funds released when transfer is confirmed</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="pt-4 flex gap-3">
                <button type="button" onclick="closeEscrowModal()" class="flex-1 px-4 py-3 <?= $isPremium ? 'bg-slate-700 text-white hover:bg-slate-600' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?> rounded-xl font-bold transition">Cancel</button>
                <button type="submit" class="flex-1 px-4 py-3 <?= $isPremium ? 'bg-amber-500 text-slate-900 hover:bg-amber-400' : 'bg-purple-600 text-white hover:bg-purple-700' ?> rounded-xl font-bold transition flex items-center justify-center gap-2">
                    <i data-lucide="send" class="w-4 h-4"></i>
                    Send Offer
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php
ob_start();
try {
    $modalPath = __DIR__ . '/../../components/match-profile-modal.php';
    if (file_exists($modalPath)) {
        require_once $modalPath;
    } else {
        throw new Exception('Modal file not found');
    }
    ob_end_flush();
} catch (Exception $e) {
    ob_end_clean();
    error_log('[Match Profile] Error including modal: ' . $e->getMessage());
    echo '<!-- Match profile modal error: ' . htmlspecialchars($e->getMessage()) . ' -->';
}
?>

<!-- Match Detail Modal -->
<div id="matchDetailModal" class="fixed inset-0 bg-black/70 backdrop-blur-md z-[100] hidden items-center justify-center p-4 transition-opacity duration-300 opacity-0" onclick="closeMatchDetailModal(event)">
    <div class="<?= $isPremium ? 'bg-slate-900 border-slate-700' : 'bg-white border-gray-200' ?> rounded-2xl shadow-2xl max-w-2xl w-full max-h-[92vh] overflow-hidden flex flex-col transform transition-all duration-300 scale-95 border" onclick="event.stopPropagation()">
        <!-- Header -->
        <div class="<?= $isPremium ? 'bg-gradient-to-r from-amber-600 to-orange-600' : 'bg-gradient-to-r from-blue-600 to-indigo-600' ?> px-6 py-4 flex items-center justify-between">
            <h3 class="text-xl font-bold text-white tracking-tight">Match Details</h3>
            <button onclick="closeMatchDetailModal()" class="p-2 hover:bg-white/20 rounded-lg transition-all duration-200 group">
                <i data-lucide="x" class="w-5 h-5 text-white group-hover:rotate-90 transition-transform duration-200"></i>
            </button>
        </div>

        <!-- Scrollable content -->
        <div class="overflow-y-auto flex-1 p-6" id="matchDetailContent">
            <!-- Content populated by JavaScript -->
        </div>

        <!-- Footer Actions -->
        <div class="<?= $isPremium ? 'bg-slate-800 border-slate-700' : 'bg-gray-50 border-gray-200' ?> border-t px-6 py-4">
            <div id="matchDetailActions" class="flex flex-wrap gap-3">
                <!-- Actions populated by JavaScript -->
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div id="toast-container" class="fixed top-20 right-4 z-50 space-y-2"></div>

<script src="<?= BASE_PATH ?>/assets/js/dashboard-utils.js"></script>
<script>
    const CONFIG = {
        basePath: '<?= BASE_PATH ?>',
        isPremium: <?= $isPremium ? 'true' : 'false' ?>
    };

    const BASE_PATH = '<?= BASE_PATH ?>';
    const isPremium = <?= $isPremium ? 'true' : 'false' ?>;
    const isStandard = <?= $isStandard ? 'true' : 'false' ?>;
    const isEscrowEnabled = <?= $isEscrowEnabled ? 'true' : 'false' ?>;
    const hasUnlimitedViews = <?= $hasUnlimitedViews ? 'true' : 'false' ?>;
    const transferViewLimit = <?= $transferViewLimit ?>;
    const canViewFullMatches = <?= $canViewFullMatches ? 'true' : 'false' ?>;
    const isFree = <?= $isFree ? 'true' : 'false' ?>;
    
    const currentUserName = <?= json_encode($currentUserName) ?>;
    const currentUserSchool = <?= json_encode($currentUserSchool) ?>;
    const currentUserRegion = <?= json_encode($currentUserRegion) ?>;

    // Match-quality helpers - mirror UnifiedMatchingEngine classification thresholds:
    // Perfect 85%+, Excellent 70-84%, Good 55-69%, Fair below 55%.
    function formatQualityLabel(quality) {
        const q = String(quality || '').toLowerCase();
        if (q === 'perfect') return 'Perfect';
        if (q === 'excellent') return 'Excellent';
        if (q === 'good') return 'Good';
        if (q === 'fair' || q === 'low') return 'Fair';
        // Fallback: title-case whatever the server sent.
        return q ? q.charAt(0).toUpperCase() + q.slice(1) : 'Good';
    }

    function qualityBadgeClass(quality) {
        const q = String(quality || '').toLowerCase();
        if (q === 'perfect') return isPremium ? 'bg-emerald-900/30 text-emerald-300 border-emerald-700' : 'bg-emerald-100 text-emerald-700 border-emerald-200';
        if (q === 'excellent') return isPremium ? 'bg-blue-900/30 text-blue-300 border-blue-700' : 'bg-blue-100 text-blue-700 border-blue-200';
        if (q === 'good') return isPremium ? 'bg-amber-900/30 text-amber-300 border-amber-700' : 'bg-amber-100 text-amber-700 border-amber-200';
        return isPremium ? 'bg-slate-700 text-slate-300 border-slate-600' : 'bg-gray-100 text-gray-600 border-gray-200';
    }

    // Advertisement loading and rendering for matches page
    let allAdverts = [];

    async function loadAdvertisements() {
        try {
            const response = await fetch(`${BASE_PATH}/api/advertisements/active.php?placement=feed&limit=10`);
            const data = await response.json();
            if (data.success && Array.isArray(data.ads || data.data)) {
                allAdverts = data.ads || data.data || [];
            }
        } catch (error) {
            console.log('[v0] Failed to load ads (non-critical):', error.message);
        }
    }

    function renderAdvertisementCard(ad) {
        return `
            <div class="advertisement-container rounded-lg overflow-hidden shadow-sm border ${isPremium ? 'border-slate-700' : 'border-gray-200'} ${isPremium ? 'bg-slate-800/95' : 'bg-white'} hover:shadow-md transition-shadow my-6">
                <div class="relative w-full" style="min-height: 200px;">
                    <div class="absolute top-2 left-2 bg-gray-900/80 backdrop-blur-sm text-white text-xs px-2 py-1 rounded-md z-10 font-medium">
                        Sponsored
                    </div>
                    <a href="${ad.target_url || '#'}"
                       target="_blank"
                       rel="noopener noreferrer"
                       onclick="trackAdClick(${ad.id})"
                       class="block w-full h-full">
                        ${ad.image_url ? `
                            <img src="${ad.image_url}"
                                 alt="${ad.title || 'Advertisement'}"
                                 class="w-full object-cover"
                                 style="min-height: 200px; max-height: 300px;"
                                 loading="lazy"
                                 onerror="this.parentElement.innerHTML='<div class=\\'w-full bg-gradient-to-br from-blue-50 to-purple-50 flex flex-col items-center justify-center p-6 text-center\\' style=\\'min-height: 200px;\\'><i data-lucide=\\'image-off\\' class=\\'w-12 h-12 text-gray-400 mb-2\\'></i><p class=\\'text-sm text-gray-500\\'>Image unavailable</p></div>'">
                        ` : `
                            <div class="w-full bg-gradient-to-br from-blue-50 to-purple-50 flex flex-col items-center justify-center p-6 text-center" style="min-height: 200px;">
                                <i data-lucide="image" class="w-12 h-12 text-gray-400 mb-3"></i>
                                <h3 class="text-lg font-bold text-gray-900 mb-1">${ad.title || 'Advertisement'}</h3>
                                <p class="text-sm text-gray-600">${ad.company_name || 'Sponsor'}</p>
                            </div>
                        `}
                    </a>
                </div>
                <div class="p-4 ${isPremium ? 'bg-slate-800' : 'bg-white'}">
                    <h3 class="font-bold text-base ${isPremium ? 'text-white' : 'text-gray-900'} mb-2 line-clamp-2">${ad.title || 'Special Offer'}</h3>
                    ${ad.description ? `<p class="text-sm ${isPremium ? 'text-slate-400' : 'text-gray-600'} mb-3 line-clamp-2">${ad.description}</p>` : ''}
                    <a href="${ad.target_url || '#'}"
                       target="_blank"
                       rel="noopener noreferrer"
                       onclick="trackAdClick(${ad.id})"
                       class="inline-flex items-center gap-2 px-4 py-2 ${isPremium ? 'bg-amber-500 hover:bg-amber-400 text-slate-900' : 'bg-blue-600 hover:bg-blue-700 text-white'} rounded-lg text-sm font-bold transition-all transform hover:scale-105">
                        <span>Learn More</span>
                        <i data-lucide="external-link" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
        `;
    }

    function trackAdClick(adId) {
        fetch(`${BASE_PATH}/api/adverts/track-click.php`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({advert_id: adId})
        }).catch(err => console.error('Ad click tracking failed:', err));
    }

    document.addEventListener('DOMContentLoaded', async function() {
        await loadAdvertisements();
        await loadMatches();
    });

    function showToast(message, type = 'success') {
        if (typeof DashboardUtils !== 'undefined' && DashboardUtils.showToast) {
            DashboardUtils.showToast(message, type);
        } else {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            const bgColor = type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500';
            toast.className = `${bgColor} text-white px-6 py-3 rounded-xl shadow-lg flex items-center gap-2`;
            toast.innerHTML = `<span>${message}</span>`;
            container.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }
    }

    function openMessageModal(userId, userName) {
        if (typeof DashboardUtils !== 'undefined' && DashboardUtils.openMessageModal) {
            DashboardUtils.openMessageModal(userId, userName);
        } else {
            window.location.href = `${BASE_PATH}/dashboard/chat?user_id=${userId}`;
        }
    }

    <?php if ($isEscrowEnabled): ?>
    function openEscrowModal(userId, userName, requestId) {
        document.getElementById('escrow-payee-id').value = userId;
        document.getElementById('escrow-request-id').value = requestId;
        document.getElementById('offer-recipient-name').textContent = userName;
        document.getElementById('escrow-offer-modal').classList.remove('hidden');
        document.getElementById('escrow-offer-modal').classList.add('flex');
    }

    function closeEscrowModal() {
        document.getElementById('escrow-offer-modal').classList.add('hidden');
        document.getElementById('escrow-offer-modal').classList.remove('flex');
    }

    document.getElementById('escrow-offer-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        try {
            const response = await fetch(`${BASE_PATH}/api/escrow/create-offer.php`, {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                closeEscrowModal();
                showToast('Escrow offer sent successfully!', 'success');
                setTimeout(() => {
                    window.location.href = `${BASE_PATH}/dashboard/escrow`;
                }, 1500);
            } else {
                showToast(result.message || 'Failed to send offer', 'error');
            }
        } catch (error) {
            showToast('Error sending offer', 'error');
        }
    });
    <?php endif; ?>

    function formatPhoneForWhatsApp(phone) {
        if (!phone) return '';
        let cleaned = phone.replace(/[\s\-$$$$]/g, '');
        if (cleaned.startsWith('0')) {
            cleaned = '264' + cleaned.substring(1);
        } else if (!cleaned.startsWith('264') && !cleaned.startsWith('+264')) {
            cleaned = '264' + cleaned;
        }
        cleaned = cleaned.replace('+', '');
        return cleaned;
    }

    function generateWhatsAppMessage(matchName, matchScore, matchRegion) {
        return encodeURIComponent(
            `Hi ${matchName}!\n\n` +
            `I found your profile on iTransfer Namibia and we have a ${matchScore}% match score.\n\n` +
            `I'm currently teaching at ${currentUserSchool || 'my school'} in ${currentUserRegion || 'my region'} and I'm looking to transfer to ${matchRegion || 'your region'}.\n\n` +
            `Would you be interested in discussing a potential mutual transfer?\n\n` +
            `Looking forward to hearing from you!\n${currentUserName}`
        );
    }

    let currentMatchData = null;

    function openMatchDetailModal(match) {
        currentMatchData = match;
        const modal = document.getElementById('matchDetailModal');
        const content = document.getElementById('matchDetailContent');
        const actions = document.getElementById('matchDetailActions');
        
        // Build content HTML
        let html = `
            <!-- Profile Header -->
            <div class="flex items-start gap-4 mb-6">
                <div class="relative flex-shrink-0">
                    ${match.profile_picture_url 
                        ? `<img src="${match.profile_picture_url}" alt="${match.user_name}" class="w-20 h-20 rounded-2xl object-cover shadow-lg border-2 ${isPremium ? 'border-amber-500/50' : 'border-blue-500/50'}"
                               onerror="this.src='${BASE_PATH}/assets/images/avatars/${match.gender === 'female' ? 'female' : 'male'}.webp';">`
                        : `<img src="${BASE_PATH}/assets/images/avatars/${match.gender === 'female' ? 'female' : 'male'}.webp" alt="${match.user_name}" class="w-20 h-20 rounded-2xl object-cover shadow-lg">`
                    }
                    ${match.is_perfect_match == 1 ? `
                        <div class="absolute -top-2 -right-2 w-8 h-8 bg-green-500 rounded-full flex items-center justify-center shadow-lg">
                            <i data-lucide="star" class="w-4 h-4 text-white"></i>
                        </div>
                    ` : ''}
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="text-2xl font-bold ${isPremium ? 'text-white' : 'text-gray-900'} mb-1">${match.user_name}</h2>
                    <p class="text-sm ${isPremium ? 'text-slate-400' : 'text-gray-600'} capitalize mb-2">
                        ${match.role === 'secretary' ? 'Administrative Officer' : (match.role || 'Teacher')}
                    </p>
                    <p class="text-sm ${isPremium ? 'text-slate-400' : 'text-gray-600'}">
                        <i data-lucide="building-2" class="w-4 h-4 inline mr-1"></i>
                        ${match.current_school || 'School not specified'}
                    </p>
                </div>
                <!-- Match Score Badge -->
                <div class="text-center px-4 py-3 rounded-2xl ${isPremium ? 'bg-amber-500/20 border-amber-500/30' : 'bg-blue-50 border-blue-200'} border">
                    <div class="text-3xl font-bold ${isPremium ? 'text-amber-400' : 'text-blue-600'}">${match.match_score}%</div>
                    <div class="text-xs ${isPremium ? 'text-amber-300' : 'text-blue-500'} font-semibold uppercase">
                        ${match.match_quality ? formatQualityLabel(match.match_quality) : (match.match_score >= 85 ? 'Perfect' : match.match_score >= 70 ? 'Excellent' : 'Good')}
                    </div>
                </div>
            </div>

            <!-- Location Details -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                <div class="${isPremium ? 'bg-slate-800 border-slate-700' : 'bg-gray-50 border-gray-200'} p-4 rounded-xl border">
                    <div class="flex items-center gap-2 mb-2">
                        <i data-lucide="map-pin" class="w-4 h-4 ${isPremium ? 'text-amber-400' : 'text-blue-600'}"></i>
                        <span class="text-xs font-bold ${isPremium ? 'text-slate-400' : 'text-gray-500'} uppercase">Current Location</span>
                    </div>
                    <p class="font-bold ${isPremium ? 'text-white' : 'text-gray-900'}">${match.current_region || 'Not specified'}</p>
                    <p class="text-sm ${isPremium ? 'text-slate-400' : 'text-gray-600'}">${match.current_circuit || ''}</p>
                    <p class="text-xs ${isPremium ? 'text-slate-500' : 'text-gray-500'}">${match.current_school || ''}</p>
                    <div class="mt-3 pt-3 border-t ${isPremium ? 'border-slate-700' : 'border-gray-200'}">
                        <div class="flex items-center gap-2 mb-1">
                            <i data-lucide="target" class="w-4 h-4 ${isPremium ? 'text-green-400' : 'text-green-600'}"></i>
                            <span class="text-xs font-bold ${isPremium ? 'text-slate-400' : 'text-gray-500'} uppercase">Transfer Destination</span>
                        </div>
                        <p class="font-bold ${isPremium ? 'text-white' : 'text-gray-900'}">${match.desired_region || 'Flexible'}</p>
                        <p class="text-sm ${isPremium ? 'text-slate-400' : 'text-gray-600'}">${match.desired_circuit || ''}</p>
                        <p class="text-xs ${isPremium ? 'text-slate-500' : 'text-gray-500'}">${match.desired_school || ''}</p>
                    </div>
                </div>
                <div class="${isPremium ? 'bg-slate-800 border-slate-700' : 'bg-gray-50 border-gray-200'} p-4 rounded-xl border">
                    <div class="flex items-center gap-2 mb-2">
                        <i data-lucide="target" class="w-4 h-4 ${isPremium ? 'text-green-400' : 'text-green-600'}"></i>
                        <span class="text-xs font-bold ${isPremium ? 'text-slate-400' : 'text-gray-500'} uppercase">Match Breakdown</span>
                    </div>
                    <div class="space-y-2">
                        <div class="flex justify-between text-sm">
                            <span class="${isPremium ? 'text-slate-400' : 'text-gray-600'}">Subject</span>
                            <span class="${isPremium ? 'text-white' : 'text-gray-900'} font-semibold">${match.subject_score || 0}/40</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="${isPremium ? 'text-slate-400' : 'text-gray-600'}">Phase</span>
                            <span class="${isPremium ? 'text-white' : 'text-gray-900'} font-semibold">${match.phase_score || 0}/25</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="${isPremium ? 'text-slate-400' : 'text-gray-600'}">Location</span>
                            <span class="${isPremium ? 'text-white' : 'text-gray-900'} font-semibold">${match.location_score || 0}/20</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="${isPremium ? 'text-slate-400' : 'text-gray-600'}">Grade</span>
                            <span class="${isPremium ? 'text-white' : 'text-gray-900'} font-semibold">${match.grade_score || 0}/15</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Teaching Profile (Multi-Phase Support) -->
            <div class="${isPremium ? 'bg-slate-800 border-slate-700' : 'bg-gray-50 border-gray-200'} p-4 rounded-xl border mb-6">
                <div class="flex items-center gap-2 mb-4">
                    <i data-lucide="graduation-cap" class="w-5 h-5 ${isPremium ? 'text-amber-400' : 'text-blue-600'}"></i>
                    <span class="font-bold ${isPremium ? 'text-white' : 'text-gray-900'}">Teaching Profile</span>
                </div>
        `;

        if (match.calculated_phases && match.calculated_phases.length > 0) {
            const phaseColors = {
                'Junior Primary': isPremium ? 'bg-pink-900/30 text-pink-300 border-pink-700' : 'bg-pink-100 text-pink-700 border-pink-200',
                'Upper Primary': isPremium ? 'bg-blue-900/30 text-blue-300 border-blue-700' : 'bg-blue-100 text-blue-700 border-blue-200',
                'Junior Secondary': isPremium ? 'bg-green-900/30 text-green-300 border-green-700' : 'bg-green-100 text-green-700 border-green-200',
                'Senior Secondary': isPremium ? 'bg-orange-900/30 text-orange-300 border-orange-700' : 'bg-orange-100 text-orange-700 border-orange-200'
            };

            html += `<div class="space-y-4">`;
            
            match.calculated_phases.forEach(phase => {
                const colorClass = phaseColors[phase] || (isPremium ? 'bg-slate-700 text-slate-300' : 'bg-gray-100 text-gray-700');
                const grades = match.phase_grades && match.phase_grades[phase] ? match.phase_grades[phase] : [];
                const subjects = match.phase_subjects && match.phase_subjects[phase] ? match.phase_subjects[phase] : [];
                
                html += `
                    <div class="${isPremium ? 'bg-slate-700/50' : 'bg-white'} rounded-lg p-3 border ${isPremium ? 'border-slate-600' : 'border-gray-200'}">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="px-3 py-1 ${colorClass} rounded-lg text-xs font-bold border inline-flex items-center gap-1.5">
                                <i data-lucide="graduation-cap" class="w-3 h-3"></i>
                                ${phase}
                            </span>
                            ${grades.length > 0 ? `<span class="text-xs ${isPremium ? 'text-slate-400' : 'text-gray-500'}">Grades: ${grades.join(', ')}</span>` : ''}
                        </div>
                        <div class="flex items-start gap-2">
                            <i data-lucide="book-open" class="w-4 h-4 ${isPremium ? 'text-slate-400' : 'text-gray-500'} mt-0.5 flex-shrink-0"></i>
                            <div class="flex flex-wrap gap-1">
                                ${subjects.length > 0 
                                    ? subjects.map(s => `<span class="px-2 py-0.5 ${isPremium ? 'bg-slate-600 text-slate-200' : 'bg-gray-100 text-gray-700'} rounded text-xs">${s}</span>`).join('')
                                    : `<span class="text-xs ${isPremium ? 'text-slate-500' : 'text-gray-400'}">No subjects specified</span>`
                                }
                            </div>
                        </div>
                    </div>
                `;
            });
            
            html += `</div>`;
        } else {
            html += `<p class="text-sm ${isPremium ? 'text-slate-400' : 'text-gray-500'}">No teaching phases specified</p>`;
        }

        html += `</div>`;

        if (isPremium) {
            html += `
                <div class="bg-gradient-to-br ${isPremium ? 'from-amber-500/10 to-orange-500/10 border-amber-500/30' : 'from-amber-50 to-orange-50 border-amber-200'} p-4 rounded-xl border">
                    <div class="flex items-center gap-2 mb-4">
                        <i data-lucide="crown" class="w-5 h-5 ${isPremium ? 'text-amber-400' : 'text-amber-600'}"></i>
                        <span class="font-bold ${isPremium ? 'text-amber-300' : 'text-amber-800'}">Contact Details</span>
                        <span class="px-2 py-0.5 bg-amber-500 text-slate-900 rounded text-xs font-bold">Premium</span>
                    </div>
                    ${match.phone ? `
                        <div class="flex items-center gap-3 mb-3 p-3 ${isPremium ? 'bg-slate-800/80' : 'bg-white'} rounded-lg">
                            <div class="p-2 ${isPremium ? 'bg-slate-700' : 'bg-gray-100'} rounded-lg">
                                <i data-lucide="phone" class="w-5 h-5 ${isPremium ? 'text-amber-400' : 'text-blue-600'}"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-xs ${isPremium ? 'text-slate-400' : 'text-gray-500'}">Phone Number</p>
                                <p class="font-bold ${isPremium ? 'text-white' : 'text-gray-900'}">${match.phone}</p>
                            </div>
                            <a href="tel:${match.phone}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition flex items-center gap-2">
                                <i data-lucide="phone" class="w-4 h-4"></i>
                                Call
                            </a>
                        </div>
                        <div class="flex gap-3">
                            <a href="https://wa.me/${formatPhoneForWhatsApp(match.phone)}?text=${generateWhatsAppMessage(match.user_name, match.match_score, match.current_region)}"
                               target="_blank"
                               class="flex-1 px-4 py-3 bg-green-600 hover:bg-green-700 text-white rounded-xl text-sm font-bold transition flex items-center justify-center gap-2">
                                <i data-lucide="message-circle" class="w-5 h-5"></i>
                                WhatsApp Chat
                            </a>
                        </div>
                    ` : `
                        <p class="text-sm ${isPremium ? 'text-slate-400' : 'text-gray-500'}">Phone number not available for this user.</p>
                    `}
                </div>
            `;
        } else if (isStandard) {
            // Standard user upgrade prompt
            html += `
                <div class="bg-gradient-to-br from-amber-500/10 to-orange-500/10 border-amber-500/30 p-5 rounded-xl border text-center">
                    <div class="inline-flex items-center justify-center w-14 h-14 bg-amber-500/20 rounded-full mb-3">
                        <i data-lucide="crown" class="w-7 h-7 text-amber-400"></i>
                    </div>
                    <h4 class="font-bold text-white text-lg mb-2">Unlock Direct Contact</h4>
                    <p class="text-amber-200 text-sm mb-4">Premium members get exclusive access to:</p>
                    <ul class="text-left text-sm text-amber-100 space-y-2 mb-4 max-w-xs mx-auto">
                        <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-400"></i> View phone numbers</li>
                        <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-400"></i> One-tap calling</li>
                        <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-400"></i> WhatsApp direct messaging</li>
                        <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-400"></i> Secure Escrow transfers</li>
                    </ul>
                    <a href="${BASE_PATH}/dashboard/subscription" class="inline-flex items-center gap-2 px-6 py-3 bg-amber-500 text-slate-900 rounded-xl font-bold hover:bg-amber-400 transition">
                        <i data-lucide="crown" class="w-5 h-5"></i>
                        Upgrade to Premium - N$200
                    </a>
                </div>
            `;
        }

        content.innerHTML = html;

        // Build action buttons
        let actionsHtml = '';
        
        if (isPremium && match.phone) {
            actionsHtml += `
                <a href="https://wa.me/${formatPhoneForWhatsApp(match.phone)}?text=${generateWhatsAppMessage(match.user_name, match.match_score, match.current_region)}"
                   target="_blank"
                   class="flex-1 flex items-center justify-center gap-2 px-4 py-3 bg-green-600 hover:bg-green-700 text-white rounded-xl font-bold transition">
                    <i data-lucide="message-circle" class="w-4 h-4"></i>
                    WhatsApp
                </a>
                <a href="tel:${match.phone}"
                   class="flex items-center justify-center gap-2 px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold transition">
                    <i data-lucide="phone" class="w-4 h-4"></i>
                    Call
                </a>
            `;
        }

        actionsHtml += `
            <button onclick="openMessageModal(${match.match_id}, '${match.user_name.replace(/'/g, "\\'")}')"
                    class="flex-1 flex items-center justify-center gap-2 px-4 py-3 ${isPremium ? 'bg-amber-500 text-slate-900 hover:bg-amber-400' : 'bg-blue-600 text-white hover:bg-blue-700'} rounded-xl font-bold transition">
                <i data-lucide="mail" class="w-4 h-4"></i>
                Message
            </button>
        `;

        if (isEscrowEnabled) {
            actionsHtml += `
                <button onclick="closeMatchDetailModal(); openEscrowModal(${match.match_id}, '${match.user_name.replace(/'/g, "\\'")}', ${match.request_id})"
                        class="flex items-center justify-center gap-2 px-4 py-3 ${isPremium ? 'bg-purple-600 hover:bg-purple-500' : 'bg-purple-600 hover:bg-purple-700'} text-white rounded-xl font-bold transition">
                    <i data-lucide="handshake" class="w-4 h-4"></i>
                    Offer
                </button>
            `;
        }

        actionsHtml += `
            <button onclick="closeMatchDetailModal()"
                    class="flex items-center justify-center gap-2 px-4 py-3 ${isPremium ? 'bg-slate-700 text-white hover:bg-slate-600' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'} rounded-xl font-bold transition">
                <i data-lucide="x" class="w-4 h-4"></i>
                Close
            </button>
        `;

        actions.innerHTML = actionsHtml;

        // Show modal with animation
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            modal.querySelector('div').classList.remove('scale-95');
        }, 10);

        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    function closeMatchDetailModal(event) {
        if (event && event.target !== event.currentTarget) return;
        const modal = document.getElementById('matchDetailModal');
        modal.classList.add('opacity-0');
        modal.querySelector('div').classList.add('scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }, 300);
    }

    // v3.2.0: Force a real-time server-side recalculation of the current user's matches.
    async function refreshMatches() {
        const btn = document.getElementById('refresh-matches-btn');
        if (btn) {
            btn.disabled = true;
            const icon = btn.querySelector('[data-lucide]');
            if (icon) icon.classList.add('animate-spin');
            const label = btn.querySelector('span');
            if (label) label.textContent = 'Recalculating...';
        }
        try {
            await loadMatches(true);
        } finally {
            if (btn) {
                btn.disabled = false;
                const icon = btn.querySelector('[data-lucide]');
                if (icon) icon.classList.remove('animate-spin');
                const label = btn.querySelector('span');
                if (label) label.textContent = 'Refresh';
            }
        }
    }

    async function loadMatches(forceRefresh = false) {
        try {
            // v3.2.0: matches are recalculated in real time on the server for the current
            // user. Passing refresh=1 forces an immediate recompute (used by the Refresh button).
            const url = `${BASE_PATH}/api/transfer/matches.php` + (forceRefresh ? '?refresh=1' : '');
            const response = await fetch(url);

            if (!response.ok) {
                throw new Error(`Failed to load matches (HTTP ${response.status})`);
            }

            const text = await response.text();

            if (!text || text.trim().length === 0) {
                throw new Error('Empty response from server');
            }

            if (text.trim().startsWith('<') || text.trim().startsWith('<!')) {
                throw new Error('Server returned HTML instead of JSON. Check API endpoint.');
            }

            let data;
            try {
                data = JSON.parse(text);
            } catch (parseError) {
                throw new Error('Invalid JSON response from server');
            }

            if (!data || typeof data !== 'object') {
                throw new Error('Invalid response format');
            }

            const container = document.getElementById('matches-container');

            if (data.success && data.data && data.data.length > 0) {
                document.getElementById('match-count').textContent = data.total_matches || data.data.length;

                if (data.is_teaser === true || data.is_teaser === 'true') {
                    container.innerHTML = data.data.map(match => renderTeaserCard(match)).join('');
                } else {
                    let html = '';
                    let adIndex = 0;
                    const totalMatches = data.data.length;
                    const totalAds = allAdverts.length;
                    
                    let adFrequency = 3;
                    
                    if (totalAds > 0) {
                        if (totalMatches >= 10) {
                            adFrequency = 4;
                        } else if (totalMatches >= 6) {
                            adFrequency = 3;
                        } else if (totalMatches >= 3) {
                            adFrequency = 3;
                        }
                    }
                    
                    data.data.forEach((match, index) => {
                        html += renderMatchCard(match);

                        if ((index + 1) % adFrequency === 0 && (index + 1) < totalMatches && allAdverts.length > 0) {
                            const adToShow = allAdverts[adIndex % allAdverts.length];
                            html += renderAdvertisementCard(adToShow);
                            adIndex++;
                        }
                    });
                    
                    if (totalMatches >= 3 && allAdverts.length > 0) {
                        const finalAdToShow = allAdverts[adIndex % allAdverts.length];
                        html += renderAdvertisementCard(finalAdToShow);
                    }
                    
                    container.innerHTML = html;
                }

                if (typeof lucide !== 'undefined') lucide.createIcons();
            } else if (data.success && (!data.data || data.data.length === 0)) {
                container.innerHTML = renderEmptyState();
                document.getElementById('match-count').textContent = '0';
                if (typeof lucide !== 'undefined') lucide.createIcons();
            } else {
                throw new Error(data.message || 'Failed to load matches');
            }
        } catch (error) {
            const container = document.getElementById('matches-container');
            if (container) {
                container.innerHTML = `
                    <div class="${isPremium ? 'bg-slate-800' : 'bg-white'} p-8 rounded-2xl border text-center">
                        <div class="p-3 ${isPremium ? 'bg-red-500/20' : 'bg-red-100'} rounded-full w-12 h-12 mx-auto mb-4 flex items-center justify-center">
                            <i data-lucide="alert-circle" class="w-6 h-6 ${isPremium ? 'text-red-400' : 'text-red-600'}"></i>
                        </div>
                        <p class="${isPremium ? 'text-white' : 'text-gray-900'} font-bold mb-2">Unable to Load Matches</p>
                        <p class="${isPremium ? 'text-slate-400' : 'text-gray-600'} text-sm mb-4">${error.message}</p>
                        <button onclick="loadMatches()" class="px-4 py-2 ${isPremium ? 'bg-amber-500 text-slate-900 hover:bg-amber-400' : 'bg-blue-600 text-white hover:bg-blue-700'} rounded-lg font-bold transition">
                            Try Again
                        </button>
                    </div>
                `;
            }
            if (typeof lucide !== 'undefined') lucide.createIcons();

            showToast(error.message || 'Failed to load matches', 'error');
        }
    }

    function renderTeaserCard(match) {
        const cardClass = 'bg-gradient-to-br from-slate-800 to-slate-900 border-orange-500/60 hover:border-orange-400 shadow-xl';
        const timeAgo = match.time_posted || 'Recently';
        const matchScore = match.match_score || 0;

        const avatarHtml = `
            <div class="relative">
                <div class="h-16 w-16 rounded-2xl bg-gradient-to-br from-slate-700 to-slate-600 flex items-center justify-center shadow-lg border-2 border-orange-500/40">
                    <i data-lucide="user" class="w-8 h-8 text-slate-400"></i>
                </div>
                <div class="absolute -top-1 -right-1 w-6 h-6 bg-orange-500 rounded-full flex items-center justify-center">
                    <i data-lucide="lock" class="w-3 h-3 text-white"></i>
                </div>
            </div>
        `;

        return `
        <div class="${cardClass} p-6 lg:p-8 rounded-3xl border-2 transition-all duration-300 transform relative overflow-hidden">
            <!-- Locked Overlay Pattern -->
            <div class="absolute inset-0 bg-gradient-to-br from-orange-500/5 to-amber-500/5 pointer-events-none"></div>

            ${match.is_perfect_match == 1 ? `
            <div class="absolute top-0 right-0 bg-green-500/80 text-white text-xs font-bold px-3 py-1 rounded-bl-xl z-10 shadow-sm flex items-center gap-1">
                <i data-lucide="star" class="w-3 h-3"></i>
                PERFECT MATCH
            </div>
            ` : ''}

            <!-- Urgency Badge -->
            <div class="absolute top-4 left-4 bg-red-500/90 text-white text-xs font-bold px-2 py-1 rounded-lg shadow-lg flex items-center gap-1 animate-pulse">
                <i data-lucide="clock" class="w-3 h-3"></i>
                Posted ${timeAgo}
            </div>

            <div class="flex flex-col lg:flex-row gap-6 lg:gap-6 relative z-10 mt-8">
                <div class="flex-1">
                    <div class="flex items-center gap-4 mb-6">
                        ${avatarHtml}
                        <div>
                            <h3 class="font-bold text-xl lg:text-2xl text-white flex items-center gap-2">
                                ${match.user_name}
                                <i data-lucide="lock" class="w-4 h-4 text-orange-400"></i>
                            </h3>
                            <p class="text-base text-slate-300 capitalize font-medium">
                                ${match.role === 'secretary' ? 'Administrative Officer' : (match.role || 'Teacher')}
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div class="bg-slate-700/50 border-slate-600 p-4 lg:p-5 rounded-2xl border relative">
                            <div class="absolute inset-0 bg-gradient-to-r from-orange-500/10 to-transparent rounded-2xl"></div>
                            <p class="text-xs text-slate-400 uppercase font-bold mb-2 tracking-wide relative z-10">Current Location</p>
                            <p class="font-bold text-orange-300 text-sm lg:text-lg truncate relative z-10">
                                ${match.current_region || 'Region'}
                            </p>
                            <p class="text-sm text-slate-400 mt-1 truncate relative z-10 flex items-center gap-1">
                                <i data-lucide="lock" class="w-3 h-3"></i>
                                ${match.current_circuit || '●●●●●●'}
                            </p>
                        </div>
                        <div class="bg-gradient-to-br from-orange-500/20 to-amber-500/10 border-orange-500/40 p-4 lg:p-5 rounded-2xl border relative">
                            <p class="text-xs text-orange-300 uppercase font-bold mb-2 tracking-wide">Match Score</p>
                            <p class="font-bold text-orange-400 text-sm lg:text-lg">${matchScore}%</p>
                            <p class="text-xs text-orange-200 mt-1">${matchScore >= 80 ? 'Excellent Match' : 'Good Match'}</p>
                        </div>
                    </div>

                    <!-- Blurred Details Section -->
                    <div class="bg-slate-700/30 border-slate-600/50 p-4 rounded-2xl border mb-6 relative overflow-hidden">
                        <div class="absolute inset-0 backdrop-blur-[2px] bg-slate-900/40 z-10"></div>
                        <div class="relative z-0">
                            <div class="flex items-start gap-3 mb-3">
                                <i data-lucide="graduation-cap" class="w-4 h-4 text-slate-500 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-xs text-slate-500 uppercase font-semibold mb-1">Phases</p>
                                    <p class="text-sm text-slate-400">${match.calculated_phases ? match.calculated_phases.join(', ') : '●●●●●●'}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <i data-lucide="book-open" class="w-4 h-4 text-slate-500 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-xs text-slate-500 uppercase font-semibold mb-1">Subjects</p>
                                    <p class="text-sm text-slate-400">${match.subjects || '●●●●●●'}</p>
                                </div>
                            </div>
                        </div>
                        <!-- Lock Icon Overlay -->
                        <div class="absolute inset-0 z-20 flex items-center justify-center">
                            <div class="bg-orange-500/90 p-3 rounded-full shadow-2xl">
                                <i data-lucide="lock" class="w-6 h-6 text-white"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Enhanced Upgrade Prompt -->
                    <div class="bg-gradient-to-r from-orange-500 to-amber-500 p-5 rounded-2xl text-center shadow-lg">
                        <div class="inline-flex items-center justify-center w-14 h-14 bg-white/20 rounded-full mb-3">
                            <i data-lucide="crown" class="w-7 h-7 text-white"></i>
                        </div>
                        <h4 class="font-bold text-white text-xl mb-2">Unlock This Match Now!</h4>
                        <p class="text-orange-100 text-sm mb-4">
                            See full name, school, contact details, subjects taught, and send messages to connect!
                        </p>
                        <a href="${BASE_PATH}/dashboard/subscription"
                           class="inline-flex items-center gap-2 px-8 py-4 bg-white text-orange-600 font-bold rounded-xl hover:bg-orange-50 transition-all shadow-lg text-lg">
                            <i data-lucide="unlock" class="w-5 h-5"></i>
                            <span>Upgrade to Premium</span>
                        </a>
                        <div class="mt-4 flex flex-col sm:flex-row gap-2 justify-center text-xs text-orange-100">
                            <span class="flex items-center gap-1"><i data-lucide="check" class="w-3 h-3"></i> Standard: N$100/mo</span>
                            <span class="hidden sm:inline">•</span>
                            <span class="flex items-center gap-1"><i data-lucide="star" class="w-3 h-3"></i> Premium: N$200/mo</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        `;
    }

    function renderMatchCard(match) {
        const cardClass = isPremium
            ? 'bg-gradient-to-br from-slate-800 to-slate-900 border-amber-500/40 hover:border-amber-400 shadow-xl'
            : 'bg-white border-gray-200 hover:border-blue-500 shadow-sm hover:shadow-md';

        const avatarHtml = match.profile_picture_url
            ? `<img src="${match.profile_picture_url}" alt="${match.user_name}"
                   class="h-16 w-16 rounded-2xl object-cover shadow-lg"
                   onerror="this.onerror=null; this.src='${CONFIG.basePath}/assets/images/avatars/${match.gender === 'female' ? 'female' : 'male'}.webp';">`
            : `<img src="${CONFIG.basePath}/assets/images/avatars/${match.gender === 'female' ? 'female' : 'male'}.webp"
                   alt="${match.user_name}"
                   class="h-16 w-16 rounded-2xl object-cover shadow-lg">`;

        let phaseBadgesHTML = '';
        if (match.calculated_phases && match.calculated_phases.length > 0) {
            const phaseColors = {
                'Junior Primary': 'bg-pink-100 text-pink-700 border-pink-200',
                'Upper Primary': 'bg-blue-100 text-blue-700 border-blue-200',
                'Junior Secondary': 'bg-green-100 text-green-700 border-green-200',
                'Senior Secondary': 'bg-orange-100 text-orange-700 border-orange-200'
            };
            const phaseColorsDark = {
                'Junior Primary': 'bg-pink-900/30 text-pink-300 border-pink-700',
                'Upper Primary': 'bg-blue-900/30 text-blue-300 border-blue-700',
                'Junior Secondary': 'bg-green-900/30 text-green-300 border-green-700',
                'Senior Secondary': 'bg-orange-900/30 text-orange-300 border-orange-700'
            };

            phaseBadgesHTML = `<div class="flex flex-wrap gap-2 mb-3">`;
            match.calculated_phases.forEach(phase => {
                const colorClass = isPremium ? (phaseColorsDark[phase] || 'bg-slate-700 text-slate-300') : (phaseColors[phase] || 'bg-gray-100 text-gray-700');
                const grades = match.phase_grades && match.phase_grades[phase] ? match.phase_grades[phase].join(', ') : '';
                phaseBadgesHTML += `<span class="px-2 py-1 ${colorClass} rounded-lg text-xs font-bold border inline-flex items-center gap-1">
                    <i data-lucide="graduation-cap" class="w-3 h-3"></i>
                    ${phase}${grades ? ` (Gr ${grades})` : ''}
                </span>`;
            });
            phaseBadgesHTML += `</div>`;
        }

        let subjectsByPhaseHTML = '';
        if (match.phase_subjects && Object.keys(match.phase_subjects).length > 0) {
            const phases = Object.keys(match.phase_subjects);
            subjectsByPhaseHTML = `<div class="space-y-3 mb-4">`;
            phases.forEach((phase) => {
                const subjects = match.phase_subjects[phase];
                if (subjects && subjects.length > 0) {
                    const displaySubjects = subjects.slice(0, 4);
                    const remainingCount = subjects.length - 4;
                    subjectsByPhaseHTML += `
                        <div class="${isPremium ? 'bg-slate-700/40 border-slate-600/50' : 'bg-gradient-to-r from-blue-50 to-indigo-50 border-blue-100'} rounded-xl p-3 border">
                            <div class="flex items-center gap-2 mb-2">
                                <svg class="w-4 h-4 ${isPremium ? 'text-amber-400' : 'text-blue-600'}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                                </svg>
                                <span class="text-xs font-bold ${isPremium ? 'text-amber-400' : 'text-blue-700'} uppercase tracking-wide">${phase}</span>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                ${displaySubjects.map(s => `
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 ${isPremium ? 'bg-slate-600/80 text-slate-200 border-slate-500' : 'bg-white text-gray-700 border-gray-200'} rounded-lg text-xs font-medium border shadow-sm">
                                        <svg class="w-3 h-3 ${isPremium ? 'text-amber-400/70' : 'text-blue-500/70'}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M4 19.5A2.5 2.5 0 016.5 17H20"/>
                                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/>
                                        </svg>
                                        ${s}
                                    </span>
                                `).join('')}
                                ${remainingCount > 0 ? `<span class="px-2.5 py-1 ${isPremium ? 'bg-amber-500/20 text-amber-300 border-amber-500/30' : 'bg-blue-100 text-blue-600 border-blue-200'} rounded-lg text-xs font-semibold border">+${remainingCount} more</span>` : ''}
                            </div>
                        </div>
                    `;
                }
            });
            subjectsByPhaseHTML += `</div>`;
        }

        // Store match data for modal
        const matchDataStr = JSON.stringify(match).replace(/'/g, "\\'").replace(/"/g, "&quot;");

        const matchedUserIsPremium = match.subscription_plan === 'premium' || match.is_premium === 1;

        return `
        <div class="${cardClass} p-6 lg:p-8 rounded-3xl border-2 transition-all duration-300 transform hover:-translate-y-1 relative ${isPremium ? 'hover:shadow-amber-500/20 hover:shadow-xl' : 'hover:shadow-xl'}">
            <!-- Premium badge now shows based on MATCHED user's subscription, not viewer -->
            ${matchedUserIsPremium ? `
            <div class="absolute top-0 left-0 bg-gradient-to-r from-amber-500 to-orange-500 text-slate-900 text-xs font-bold px-3 py-1 rounded-br-xl rounded-tl-3xl z-10 shadow-lg flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M2.5 7.5L5 10l2.5-5L10 8l2-6 2 6 2.5-3 2.5 5L21.5 7.5 20 18H4L2.5 7.5z"/>
                </svg>
                <span>PREMIUM</span>
            </div>
            ` : ''}
            
            ${match.is_perfect_match == 1 ? `
            <div class="absolute top-0 right-0 bg-gradient-to-r from-emerald-500 to-green-600 text-white text-xs font-bold px-3 py-1 rounded-bl-xl rounded-tr-3xl z-10 shadow-lg flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                </svg>
                <span>PERFECT MATCH</span>
            </div>
            ` : ''}

            <div class="flex flex-col lg:flex-row gap-6 lg:gap-8">
                <div class="flex-1">
                    <!-- Header with Avatar, Name, and Score -->
                    <div class="flex items-start gap-4 mb-4">
                        ${avatarHtml}
                        <div class="flex-1 min-w-0">
                            <h3 class="text-xl lg:text-2xl font-bold ${isPremium ? 'text-white' : 'text-gray-900'} mb-1 truncate">${match.user_name}</h3>
                            <p class="text-sm ${isPremium ? 'text-slate-400' : 'text-gray-600'} capitalize mb-1 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 7h-9m9 10h-9M4 12h16M4 6l2 2-2 2M4 16l2 2-2 2"/>
                                </svg>
                                ${match.role === 'secretary' ? 'Administrative Officer' : (match.role || 'Teacher')}
                            </p>
                            <!-- School name display -->
                            <p class="text-sm ${isPremium ? 'text-amber-400' : 'text-blue-600'} font-medium truncate flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M3 21h18M9 8h1M9 12h1M9 16h1M14 8h1M14 12h1M14 16h1"/>
                                    <path d="M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16"/>
                                </svg>
                                ${match.current_school || 'School not specified'}
                            </p>
                        </div>
                        <!-- Enhanced Match Score with circular progress indicator -->
                        <div class="relative flex-shrink-0">
                            <div class="w-16 h-16 rounded-full ${isPremium ? 'bg-gradient-to-br from-amber-500/20 to-orange-500/20 border-2 border-amber-500/30' : 'bg-gradient-to-br from-blue-50 to-indigo-50 border-2 border-blue-200'} flex items-center justify-center">
                                <div class="text-center">
                                    <div class="text-lg font-bold ${isPremium ? 'text-amber-400' : 'text-blue-600'}">${match.match_score}%</div>
                                    <div class="text-[9px] ${isPremium ? 'text-amber-300/80' : 'text-blue-500'} font-semibold uppercase tracking-wide">
                                        ${match.match_score >= 90 ? 'Perfect' : match.match_score >= 70 ? 'Great' : 'Good'}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Teaching Phases (Multi-Phase Support) -->
                    ${phaseBadgesHTML}
                    
                    <!-- Subjects grouped by phase with PRIMARY/ALSO TEACHES labels -->
                    ${subjectsByPhaseHTML}

                    <!-- Location Info - Removed breakdown from card, now only in modal -->
                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <div class="${isPremium ? 'bg-slate-700/50 border-slate-600' : 'bg-gray-50 border-gray-200'} p-3 rounded-xl border">
                            <p class="text-xs ${isPremium ? 'text-slate-400' : 'text-gray-500'} uppercase font-semibold mb-1 flex items-center gap-1">
                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                                    <circle cx="12" cy="10" r="3"/>
                                </svg>
                                Current
                            </p>
                            <p class="font-semibold ${isPremium ? 'text-amber-400' : 'text-blue-600'} text-sm truncate">${match.current_region || 'Not specified'}</p>
                            <p class="text-xs ${isPremium ? 'text-slate-400' : 'text-gray-600'} truncate">${match.current_circuit || ''}</p>
                        </div>
                        <div class="${isPremium ? 'bg-slate-700/50 border-slate-600' : 'bg-gray-50 border-gray-200'} p-3 rounded-xl border">
                            <p class="text-xs ${isPremium ? 'text-slate-400' : 'text-gray-500'} uppercase font-semibold mb-1 flex items-center gap-1">
                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path d="M12 2a14.5 14.5 0 000 20 14.5 14.5 0 000-20M2 12h20"/>
                                </svg>
                                Transfer Destination
                            </p>
                            <p class="font-semibold ${isPremium ? 'text-amber-400' : 'text-blue-600'} text-sm truncate">${match.desired_region || 'Flexible'}</p>
                            <p class="text-xs ${isPremium ? 'text-slate-400' : 'text-gray-600'} truncate">${match.desired_circuit || ''}</p>
                            ${match.desired_school ? `<p class="text-xs ${isPremium ? 'text-slate-500' : 'text-gray-500'} truncate">${match.desired_school}</p>` : ''}
                        </div>
                    </div>

                    <!-- Match quality + grades summary -->
                    <div class="flex flex-wrap items-center gap-2 mb-4">
                        ${match.match_quality ? `
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold border ${qualityBadgeClass(match.match_quality)}">
                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>
                            ${formatQualityLabel(match.match_quality)} Match
                        </span>` : ''}
                        ${match.grades ? `
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium border ${isPremium ? 'bg-slate-700/50 text-slate-300 border-slate-600' : 'bg-gray-50 text-gray-600 border-gray-200'}">
                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/></svg>
                            Grades ${match.grades}
                        </span>` : ''}
                    </div>

                    <!-- Redesigned Action Buttons with Message, WhatsApp, View Details -->
                    <div class="flex flex-wrap gap-2">
                        <!-- Message button - always visible -->
                        <button onclick="openMessageModal(${match.match_id}, '${match.user_name.replace(/'/g, "\\'")}')"
                                class="flex-1 flex items-center justify-center gap-2 px-4 py-3 ${isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-slate-900 hover:from-amber-400 hover:to-orange-400 shadow-lg shadow-amber-500/25' : 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white hover:from-blue-500 hover:to-indigo-500 shadow-lg shadow-blue-500/25'} rounded-xl font-bold transition-all">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/>
                            </svg>
                            Message
                        </button>
                        
                        <!-- WhatsApp button - only for premium users with phone -->
                        ${isPremium && match.phone ? `
                        <a href="https://wa.me/${formatPhoneForWhatsApp(match.phone)}?text=${generateWhatsAppMessage(match.user_name, match.match_score, match.current_region)}"
                           target="_blank"
                           class="flex items-center justify-center gap-2 px-4 py-3 bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-400 hover:to-emerald-500 text-white rounded-xl font-bold transition-all shadow-lg shadow-green-500/25">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                            </svg>
                            WhatsApp
                        </a>
                        ` : ''}
                        
                        <!-- View Details button -->
                        <button onclick='openMatchDetailModal(${matchDataStr.replace(/&quot;/g, "&#34;")})'
                                class="flex items-center justify-center gap-2 px-4 py-3 ${isPremium ? 'bg-slate-700 text-white hover:bg-slate-600 border border-slate-600' : 'bg-white text-gray-700 hover:bg-gray-50 border border-gray-300'} rounded-xl font-bold transition-all">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="3"/>
                                <path d="M20.188 10.934c.388.472.582.707.582 1.066s-.194.594-.582 1.066C18.768 14.79 15.636 18 12 18c-3.636 0-6.768-3.21-8.188-4.934-.388-.472-.582-.707-.582-1.066s.194-.594.582-1.066C5.232 9.21 8.364 6 12 6c3.636 0 6.768 3.21 8.188 4.934z"/>
                            </svg>
                            Details
                        </button>
                        
                        ${isEscrowEnabled ? `
                        <button onclick="openEscrowModal(${match.match_id}, '${match.user_name.replace(/'/g, "\\'")}', ${match.request_id})"
                                class="flex items-center justify-center gap-2 px-4 py-3 ${isPremium ? 'bg-gradient-to-r from-purple-500 to-violet-600 text-white hover:from-purple-400 hover:to-violet-500' : 'bg-purple-600 text-white hover:bg-purple-700'} rounded-xl font-bold transition-all shadow-lg shadow-purple-500/25">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M19 5H5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2z"/>
                                <path d="M3 7l9 6 9-6"/>
                            </svg>
                            Offer
                        </button>
                        ` : ''}
                    </div>
                </div>
            </div>
        </div>
        `;
    }

    function renderEmptyState() {
        return `
            <div class="${isPremium ? 'bg-slate-800' : 'bg-white'} p-8 lg:p-12 rounded-3xl border text-center">
                <div class="w-20 h-20 ${isPremium ? 'bg-slate-700' : 'bg-gray-100'} rounded-full flex items-center justify-center mx-auto mb-6">
                    <i data-lucide="heart" class="w-10 h-10 ${isPremium ? 'text-slate-500' : 'text-gray-400'}"></i>
                </div>
                <h3 class="text-xl font-bold ${isPremium ? 'text-white' : 'text-gray-900'} mb-3">No Matches Yet</h3>
                <p class="${isPremium ? 'text-slate-400' : 'text-gray-600'} mb-6 max-w-md mx-auto">
                    We're looking for teachers who match your transfer preferences. Make sure your profile is complete and you have an active transfer request.
                </p>
                <div class="flex flex-col sm:flex-row gap-3 justify-center">
                    <a href="${BASE_PATH}/dashboard/create-request" class="inline-flex items-center gap-2 px-6 py-3 ${isPremium ? 'bg-amber-500 text-slate-900 hover:bg-amber-400' : 'bg-blue-600 text-white hover:bg-blue-700'} rounded-xl font-bold transition">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        Create Request
                    </a>
                    <a href="${BASE_PATH}/dashboard/profile" class="inline-flex items-center gap-2 px-6 py-3 ${isPremium ? 'bg-slate-700 text-white hover:bg-slate-600' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'} rounded-xl font-bold transition">
                        <i data-lucide="user" class="w-4 h-4"></i>
                        Update Profile
                    </a>
                </div>
            </div>
        `;
    }
</script>

<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
