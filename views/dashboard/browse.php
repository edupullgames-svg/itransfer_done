<?php
/**
 * Browse Transfer Requests Page
 * UPGRADED: Uses TransferCardHelper for enterprise-grade cards with phases, enhanced layout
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

// Get regions for filter
$regions = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM regions ORDER BY name");
    $regions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$roles = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT role FROM users WHERE role IS NOT NULL AND role != '' ORDER BY role");
    $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    // Fallback to default roles if query fails
    $roles = ['teacher', 'hod', 'principal', 'secretary'];
}

$theme = [
    'bg' => $isPremium ? 'bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900' : 'bg-slate-50',
    'card' => $isPremium ? 'bg-slate-800/90 border-slate-700' : 'bg-white border-slate-200',
    'text' => $isPremium ? 'text-white' : 'text-slate-900',
    'textMuted' => $isPremium ? 'text-slate-400' : 'text-slate-500',
];

require_once __DIR__ . '/../partials/header.php';
?>

<style>
.transfer-card {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    animation: slideUp 0.5s ease-out forwards;
    opacity: 0;
}
.transfer-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.25);
}
@keyframes slideUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>

<div class="min-h-screen <?= $theme['bg'] ?> pb-24">
    <!-- Error Display -->
    <div id="page-error-display" class="hidden max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
        <div class="<?= $isPremium ? 'bg-red-900/50 border-red-500' : 'bg-red-50 border-red-500' ?> border-2 rounded-xl p-4">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 <?= $isPremium ? 'text-red-400' : 'text-red-500' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <div class="flex-1">
                    <p class="font-bold <?= $theme['text'] ?>" id="error-title">Error</p>
                    <p class="text-sm <?= $theme['textMuted'] ?>" id="error-message"></p>
                </div>
                <button onclick="location.reload()" class="px-3 py-1 <?= $isPremium ? 'bg-red-800 hover:bg-red-700 text-white' : 'bg-red-100 hover:bg-red-200 text-red-700' ?> rounded-lg text-sm font-medium">
                    Reload
                </button>
            </div>
        </div>
    </div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Sidebar -->
            <div class="hidden lg:block w-64 shrink-0 sticky top-24 self-start">
                <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>
            </div>
            
            <div class="flex-1 min-w-0 space-y-6">
                <!-- Page Header with Filters -->
                <div class="<?= $theme['card'] ?> rounded-2xl shadow-lg border p-6">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="p-3 <?= $isPremium ? 'bg-gradient-to-br from-amber-400 to-orange-500' : 'bg-slate-800' ?> rounded-xl shadow-lg">
                            <i data-lucide="compass" class="w-6 h-6 text-white"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold <?= $theme['text'] ?>">Browse Transfers</h1>
                            <p class="<?= $theme['textMuted'] ?>">Find educators looking to transfer across Namibia</p>
                        </div>
                    </div>
                    
                    <!-- Search and Filters -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold <?= $theme['textMuted'] ?> mb-1.5 uppercase tracking-wide">Search</label>
                            <div class="relative">
                                <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 <?= $theme['textMuted'] ?>"></i>
                                <input type="text" id="searchInput" placeholder="Search by name, school, region..."
                                       class="w-full pl-11 pr-4 py-3 <?= $isPremium ? 'bg-slate-700 border-slate-600 text-white placeholder-slate-400' : 'bg-white border-slate-200' ?> border-2 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold <?= $theme['textMuted'] ?> mb-1.5 uppercase tracking-wide">Region</label>
                            <select id="regionFilter" class="w-full px-4 py-3 <?= $isPremium ? 'bg-slate-700 border-slate-600 text-white' : 'bg-white border-slate-200' ?> border-2 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                                <option value="">All Regions</option>
                                <?php foreach ($regions as $region): ?>
                                <option value="<?= htmlspecialchars($region['name']) ?>"><?= htmlspecialchars($region['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold <?= $theme['textMuted'] ?> mb-1.5 uppercase tracking-wide">Role</label>
                            <select id="roleFilter" class="w-full px-4 py-3 <?= $isPremium ? 'bg-slate-700 border-slate-600 text-white' : 'bg-white border-slate-200' ?> border-2 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                                <option value="">All Roles</option>
                                <?php 
                                foreach ($roles as $role): 
                                    $roleDisplay = ucwords(strtolower($role));
                                ?>
                                <option value="<?= htmlspecialchars($role) ?>"><?= htmlspecialchars($roleDisplay) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Results Count -->
                <div class="flex items-center justify-between">
                    <p class="<?= $theme['textMuted'] ?> text-sm font-medium">
                        <span id="resultsCount" class="font-bold <?= $theme['text'] ?>">0</span> educators found
                    </p>
                    <button onclick="clearFilters()" class="text-sm font-medium <?= $isPremium ? 'text-amber-400 hover:text-amber-300' : 'text-blue-600 hover:text-blue-700' ?> transition">
                        Clear filters
                    </button>
                </div>

                <!-- Results Grid - SINGLE COLUMN for full enterprise cards -->
                <div id="resultsGrid" class="space-y-6">
                    <!-- Loading skeleton cards -->
                    <div class="<?= $theme['card'] ?> rounded-xl p-6 border animate-pulse">
                        <div class="flex items-center gap-4 mb-4">
                            <div class="w-20 h-20 <?= $isPremium ? 'bg-slate-700' : 'bg-slate-200' ?> rounded-2xl"></div>
                            <div class="flex-1">
                                <div class="h-5 <?= $isPremium ? 'bg-slate-700' : 'bg-slate-200' ?> rounded w-2/3 mb-3"></div>
                                <div class="h-4 <?= $isPremium ? 'bg-slate-700' : 'bg-slate-200' ?> rounded w-1/2"></div>
                            </div>
                        </div>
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

<!-- Include centralized message modal with toast notifications -->
<?= TransferCardHelper::getMessageModalHTML($theme, $isPremium) ?>

<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>

<script>
function showToast(message, type = 'info', duration = 5000) {
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        warning: 'bg-orange-500',
        info: 'bg-blue-500'
    };
    
    const icons = {
        success: 'check-circle',
        error: 'x-circle',
        warning: 'alert-triangle',
        info: 'info'
    };
    
    const toast = document.createElement('div');
    toast.className = 'fixed bottom-24 right-4 ' + colors[type] + ' text-white px-6 py-4 rounded-xl shadow-2xl z-50 flex items-center gap-3 max-w-md animate-slideUp transition-all';
    toast.innerHTML = '<i data-lucide="' + icons[type] + '" class="w-5 h-5"></i><span class="font-medium">' + message + '</span>';
    
    document.body.appendChild(toast);
    if (typeof lucide !== 'undefined') lucide.createIcons();
    
    setTimeout(function() {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(20px)';
        setTimeout(function() { toast.remove(); }, 300);
    }, duration);
}

(function () {
    var CONFIG = {
        basePath: '<?= BASE_PATH ?>',
        isPremium: <?= $isPremium ? 'true' : 'false' ?>,
        maleAvatar: '<?= $maleAvatarUrl ?>',
        femaleAvatar: '<?= $femaleAvatarUrl ?>'
    };

    var currentPage = 1;
    var isLoading = false;
    var allData = [];
    var allAdverts = [];
    var isMobile = window.innerWidth < 768;

    window.addEventListener('resize', function () {
        isMobile = window.innerWidth < 768;
    });

    function showError(title, message) {
        var display = document.getElementById('page-error-display');
        var titleEl = document.getElementById('error-title');
        var msgEl = document.getElementById('error-message');
        if (display && titleEl && msgEl) {
            titleEl.textContent = title;
            msgEl.textContent = message;
            display.classList.remove('hidden');
        }
    }

    <?php
    echo TransferCardHelper::getTransferCardJS($theme, $isPremium, $maleAvatarUrl, $femaleAvatarUrl, $pageBasePath);
    echo "\n\n";
    echo TransferCardHelper::getAdvertCardJS($isPremium, $pageBasePath);
    ?>

    function shouldShowAd(index, totalCount, isMobile) {
        if (isMobile) {
            // Mobile: Show ad every 4 items
            return (index + 1) % 4 === 0;
        } else {
            // Desktop: Show ad every 6 items
            return (index + 1) % 6 === 0;
        }
    }

    function renderResults(data) {
        var search = (document.getElementById('searchInput').value || '').toLowerCase();
        var region = (document.getElementById('regionFilter').value || '').toLowerCase();
        var role = (document.getElementById('roleFilter').value || '').toLowerCase();

        var filtered = (data || []).filter(function (t) {
            var matchSearch = !search ||
                (t.user_name || '').toLowerCase().indexOf(search) !== -1 ||
                (t.current_school || '').toLowerCase().indexOf(search) !== -1 ||
                (t.current_region || '').toLowerCase().indexOf(search) !== -1 ||
                (t.desired_region || '').toLowerCase().indexOf(search) !== -1;

            var matchRegion = !region ||
                (t.current_region || '').toLowerCase().indexOf(region) !== -1 ||
                (t.desired_region || '').toLowerCase().indexOf(region) !== -1;

            var matchRole = !role || (t.user_role || '').toLowerCase() === role;

            return matchSearch && matchRegion && matchRole;
        });

        var countEl = document.getElementById('resultsCount');
        if (countEl) countEl.textContent = filtered.length;

        var grid = document.getElementById('resultsGrid');
        if (!grid) return;

        if (filtered.length === 0) {
            grid.innerHTML =
                '<div class="py-12 text-center <?= $theme['card'] ?> rounded-xl border">' +
                    '<div class="w-16 h-16 mx-auto mb-4 <?= $isPremium ? 'bg-slate-700' : 'bg-slate-100' ?> rounded-full flex items-center justify-center">' +
                        '<i data-lucide="search-x" class="w-8 h-8 <?= $isPremium ? 'text-slate-500' : 'text-slate-400' ?>"></i>' +
                    '</div>' +
                    '<p class="<?= $theme['textMuted'] ?> font-medium">No matching results</p>' +
                    '<button onclick="clearFilters()" class="mt-4 px-4 py-2 <?= $isPremium ? 'bg-amber-500 text-black' : 'bg-blue-600 text-white' ?> rounded-lg text-sm font-bold">Clear Filters</button>' +
                '</div>';

            if (typeof lucide !== 'undefined') lucide.createIcons();
            return;
        }

        var html = '';
        var adIndex = 0;

        for (var i = 0; i < filtered.length; i++) {
            html += renderTransferCard(filtered[i], i);

            if (allAdverts.length > 0 && shouldShowAd(i, filtered.length, isMobile)) {
                html += renderAdvertisementCard(allAdverts[adIndex % allAdverts.length]);
                adIndex++;
            }
        }

        if (filtered.length >= 3 && allAdverts.length > 0) {
            html += renderAdvertisementCard(allAdverts[adIndex % allAdverts.length]);
        }

        grid.innerHTML = html;
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    function loadResults() {
        if (isLoading) return;
        isLoading = true;

        var url = CONFIG.basePath + '/api/transfer/feed.php?page=' + currentPage + '&limit=20';

        console.log('[v0] Loading feed from:', url);

        fetch(url, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
        .then(function (response) {
            console.log('[v0] Feed API response status:', response.status);
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.json();
        })
        .then(function (data) {
            console.log('[v0] Feed API data:', data);
            if (!data.success) throw new Error(data.message || 'API error');

            if (currentPage === 1) {
                allData = data.data || [];
            } else {
                allData = allData.concat(data.data || []);
            }

            console.log('[v0] Total loaded transfers:', allData.length);
            renderResults(allData);

            var hasMore = data.has_more || data.hasMore || false;
            var loadMoreBtn = document.getElementById('loadMoreContainer');
            if (loadMoreBtn) loadMoreBtn.classList.toggle('hidden', !hasMore);

            isLoading = false;
        })
        .catch(function (error) {
            console.error('[v0] Feed loading error:', error);
            isLoading = false;
            showError('Failed to Load', error.message);
        });

        // Load advertisements (non-blocking)
        fetch(CONFIG.basePath + '/api/advertisements/active.php?placement=browse&limit=10')
            .then(function (r) { 
                console.log('[v0] Ads API response status:', r.status);
                return r.json(); 
            })
            .then(function (d) {
                console.log('[v0] Ads API data:', d);
                if (d.success) {
                    allAdverts = d.ads || d.data || [];
                    console.log('[v0] Loaded advertisements:', allAdverts.length);
                }
            })
            .catch(function (err) {
                console.log('[v0] Ads loading failed (non-critical):', err);
            });
    }

    function debounce(func, wait) {
        var timeout;
        return function () {
            var args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(function () {
                func.apply(null, args);
            }, wait);
        };
    }

    window.clearFilters = function () {
        document.getElementById('searchInput').value = '';
        document.getElementById('regionFilter').value = '';
        document.getElementById('roleFilter').value = '';
        renderResults(allData);
    };

    window.loadMore = function () {
        currentPage++;
        loadResults();
    };

    var filterResults = debounce(function () {
        renderResults(allData);
    }, 250);

    document.addEventListener('DOMContentLoaded', function () {
        var s = document.getElementById('searchInput');
        var r = document.getElementById('regionFilter');
        var ro = document.getElementById('roleFilter');

        if (s) s.addEventListener('input', filterResults);
        if (r) r.addEventListener('change', filterResults);
        if (ro) ro.addEventListener('change', filterResults);

        loadResults();
    });
})();
</script>

<?= TransferCardHelper::getMessageModalJS(BASE_PATH) ?>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
