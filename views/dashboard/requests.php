<?php 
/**
 * My Transfer Requests Page
 * Updated to use shared sidebar and theme system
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

$theme = DashboardTheme::getTheme($isPremium, $isStandard);

// Get user's current region for context
$userRegion = null;
try {
    $stmt = $pdo->prepare("
        SELECT r.name as region_name 
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s ON COALESCE(p.current_school_id, u.current_school_id) = s.id
        LEFT JOIN circuits c ON s.circuit_id = c.id
        LEFT JOIN regions r ON c.region_id = r.id
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $userRegion = $stmt->fetchColumn();
} catch (Exception $e) {}

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen <?= $theme['bg'] ?> pt-8 pb-24 lg:pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="flex-1 space-y-6">
                <!-- Header Card -->
                <div class="<?= $theme['card'] ?> rounded-3xl shadow-xl border p-6 lg:p-8">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="p-3 <?= $isPremium ? 'bg-green-500/20' : 'bg-green-100' ?> rounded-xl">
                                <i data-lucide="file-text" class="w-6 h-6 <?= $isPremium ? 'text-green-400' : 'text-green-600' ?>"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl lg:text-3xl font-bold <?= $theme['text'] ?>">My Transfer Requests</h1>
                                <p class="<?= $theme['textMuted'] ?> text-sm mt-1">
                                    <?php if ($userRegion): ?>
                                    Currently in <span class="font-medium <?= $theme['text'] ?>"><?= htmlspecialchars($userRegion) ?></span>
                                    <?php else: ?>
                                    Manage your transfer applications
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <a href="<?= BASE_PATH ?>/dashboard/create-request" class="inline-flex items-center gap-2 px-5 py-3 <?= $theme['buttonBg'] ?> <?= $theme['buttonText'] ?> rounded-xl transition shadow-lg font-bold">
                            <i data-lucide="plus" class="w-4 h-4"></i> New Request
                        </a>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="<?= $theme['card'] ?> rounded-xl p-4 border">
                        <div class="flex items-center gap-3">
                            <div class="p-2 <?= $isPremium ? 'bg-blue-500/20 text-blue-400' : 'bg-blue-100 text-blue-600' ?> rounded-lg">
                                <i data-lucide="file-text" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <p class="text-2xl font-bold <?= $theme['text'] ?>" id="stat-total">-</p>
                                <p class="text-xs <?= $theme['textMuted'] ?>">Total Requests</p>
                            </div>
                        </div>
                    </div>
                    <div class="<?= $theme['card'] ?> rounded-xl p-4 border">
                        <div class="flex items-center gap-3">
                            <div class="p-2 <?= $isPremium ? 'bg-green-500/20 text-green-400' : 'bg-green-100 text-green-600' ?> rounded-lg">
                                <i data-lucide="check-circle" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <p class="text-2xl font-bold <?= $theme['text'] ?>" id="stat-active">-</p>
                                <p class="text-xs <?= $theme['textMuted'] ?>">Active</p>
                            </div>
                        </div>
                    </div>
                    <div class="<?= $theme['card'] ?> rounded-xl p-4 border">
                        <div class="flex items-center gap-3">
                            <div class="p-2 <?= $isPremium ? 'bg-amber-500/20 text-amber-400' : 'bg-amber-100 text-amber-600' ?> rounded-lg">
                                <i data-lucide="clock" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <p class="text-2xl font-bold <?= $theme['text'] ?>" id="stat-pending">-</p>
                                <p class="text-xs <?= $theme['textMuted'] ?>">Pending</p>
                            </div>
                        </div>
                    </div>
                    <div class="<?= $theme['card'] ?> rounded-xl p-4 border">
                        <div class="flex items-center gap-3">
                            <div class="p-2 <?= $isPremium ? 'bg-purple-500/20 text-purple-400' : 'bg-purple-100 text-purple-600' ?> rounded-lg">
                                <i data-lucide="users" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <p class="text-2xl font-bold <?= $theme['text'] ?>" id="stat-matched">-</p>
                                <p class="text-xs <?= $theme['textMuted'] ?>">Matched</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Requests Container -->
                <div id="requests-container" class="space-y-4">
                    <!-- Loading skeleton -->
                    <div class="<?= $theme['card'] ?> p-12 rounded-2xl border text-center">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 <?= $isPremium ? 'border-amber-500' : 'border-blue-600' ?> mx-auto"></div>
                        <p class="<?= $theme['textMuted'] ?> mt-4">Loading your requests...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div id="toast-container" class="fixed top-20 right-4 z-50 space-y-2"></div>

<script src="<?= BASE_PATH ?>/assets/js/dashboard-utils.js"></script>
<script>
    const BASE_PATH = '<?= BASE_PATH ?>';
    const isPremium = <?= $isPremium ? 'true' : 'false' ?>;
    const theme = {
        card: '<?= $theme['card'] ?>',
        text: '<?= $theme['text'] ?>',
        textMuted: '<?= $theme['textMuted'] ?>',
        buttonBg: '<?= $theme['buttonBg'] ?>',
        buttonText: '<?= $theme['buttonText'] ?>',
        border: '<?= $theme['border'] ?>'
    };

    document.addEventListener('DOMContentLoaded', loadRequests);

    async function loadRequests() {
        try {
            const response = await fetch(`${BASE_PATH}/api/transfer/my-requests.php`);
            const result = await response.json();
            
            if (result.success) {
                renderRequests(result.data || []);
                updateStats(result.data || []);
            } else {
                document.getElementById('requests-container').innerHTML = renderEmptyState();
            }
        } catch (error) {
            console.error('Error loading requests:', error);
            document.getElementById('requests-container').innerHTML = renderErrorState();
        }
        
        lucide.createIcons();
    }

    function updateStats(requests) {
        document.getElementById('stat-total').textContent = requests.length;
        document.getElementById('stat-active').textContent = requests.filter(r => r.status === 'active' || r.status === 'open').length;
        document.getElementById('stat-pending').textContent = requests.filter(r => r.status === 'pending').length;
        document.getElementById('stat-matched').textContent = requests.filter(r => r.status === 'matched').length;
    }

    function renderRequests(requests) {
        const container = document.getElementById('requests-container');
        
        if (requests.length === 0) {
            container.innerHTML = renderEmptyState();
            return;
        }
        
        container.innerHTML = requests.map(req => renderRequestCard(req)).join('');
    }

    function renderRequestCard(req) {
        const statusColors = {
            'active': isPremium ? 'bg-green-500/20 text-green-400 border-green-500/30' : 'bg-green-100 text-green-700 border-green-200',
            'open': isPremium ? 'bg-green-500/20 text-green-400 border-green-500/30' : 'bg-green-100 text-green-700 border-green-200',
            'pending': isPremium ? 'bg-yellow-500/20 text-yellow-400 border-yellow-500/30' : 'bg-yellow-100 text-yellow-700 border-yellow-200',
            'matched': isPremium ? 'bg-blue-500/20 text-blue-400 border-blue-500/30' : 'bg-blue-100 text-blue-700 border-blue-200',
            'completed': isPremium ? 'bg-slate-500/20 text-slate-400 border-slate-500/30' : 'bg-gray-100 text-gray-700 border-gray-200',
            'cancelled': isPremium ? 'bg-red-500/20 text-red-400 border-red-500/30' : 'bg-red-100 text-red-700 border-red-200',
            'expired': isPremium ? 'bg-slate-500/20 text-slate-400 border-slate-500/30' : 'bg-gray-100 text-gray-500 border-gray-200',
        };
        
        const phaseColors = {
            'Junior Primary': { bg: 'bg-yellow-100', text: 'text-yellow-700', border: 'border-yellow-200', icon: '📒' },
            'Upper Primary': { bg: 'bg-blue-100', text: 'text-blue-700', border: 'border-blue-200', icon: '📘' },
            'Junior Secondary': { bg: 'bg-green-100', text: 'text-green-700', border: 'border-green-200', icon: '📗' },
            'Senior Secondary': { bg: 'bg-purple-100', text: 'text-purple-700', border: 'border-purple-200', icon: '📕' }
        };
        
        if (isPremium) {
            phaseColors['Junior Primary'] = { bg: 'bg-yellow-500/20', text: 'text-yellow-400', border: 'border-yellow-500/30', icon: '📒' };
            phaseColors['Upper Primary'] = { bg: 'bg-blue-500/20', text: 'text-blue-400', border: 'border-blue-500/30', icon: '📘' };
            phaseColors['Junior Secondary'] = { bg: 'bg-green-500/20', text: 'text-green-400', border: 'border-green-500/30', icon: '📗' };
            phaseColors['Senior Secondary'] = { bg: 'bg-purple-500/20', text: 'text-purple-400', border: 'border-purple-500/30', icon: '📕' };
        }
        
        function renderPhaseBadges() {
            if (!req.calculated_phases || req.calculated_phases.length === 0) {
                return '';
            }
            
            return `
                <div class="mb-4">
                    <p class="text-xs font-semibold ${isPremium ? 'text-slate-400' : 'text-gray-500'} uppercase mb-2">Teaching Phases:</p>
                    <div class="flex flex-wrap gap-2">
                        ${req.calculated_phases.map(phase => {
                            const colors = phaseColors[phase] || phaseColors['Upper Primary'];
                            const grades = req.phase_grade_mapping && req.phase_grade_mapping[phase] ? req.phase_grade_mapping[phase].join(', ') : '';
                            return `
                                <div class="${colors.bg} ${colors.border} border rounded-lg px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-base">${colors.icon}</span>
                                        <div>
                                            <p class="text-xs font-bold ${colors.text}">${phase}</p>
                                            ${grades ? `<p class="text-xs ${colors.text} opacity-80">Grades: ${grades}</p>` : ''}
                                        </div>
                                    </div>
                                </div>
                            `;
                        }).join('')}
                    </div>
                    ${req.display_subjects ? `
                        <div class="mt-2">
                            <p class="text-xs ${isPremium ? 'text-slate-500' : 'text-gray-500'}">
                                <i data-lucide="book-open" class="w-3 h-3 inline"></i> Subjects: <span class="font-medium">${req.display_subjects}</span>
                            </p>
                        </div>
                    ` : ''}
                </div>
            `;
        }
        
        const statusColor = statusColors[req.status] || statusColors['pending'];
        const preferredRegions = req.preferred_regions || req.desired_region_name || 'Any Region';
        
        return `
            <div class="${isPremium ? 'bg-slate-800/80 border-slate-700 hover:border-amber-500/50' : 'bg-white border-gray-100 hover:border-blue-200'} rounded-2xl p-5 border hover:shadow-lg transition-all duration-300">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <span class="px-3 py-1 ${statusColor} text-xs font-bold rounded-full border uppercase">
                            ${req.status.charAt(0).toUpperCase() + req.status.slice(1)}
                        </span>
                        ${req.is_featured ? `<span class="px-2 py-1 bg-amber-100 text-amber-700 text-xs font-bold rounded-full flex items-center gap-1"><i data-lucide="star" class="w-3 h-3 fill-current"></i> Featured</span>` : ''}
                    </div>
                    <span class="text-xs ${isPremium ? 'text-slate-500' : 'text-gray-500'}">
                        ${new Date(req.created_at).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })}
                    </span>
                </div>

                ${renderPhaseBadges()}

                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div class="${isPremium ? 'bg-red-500/10 border-red-500/20' : 'bg-red-50 border-red-100'} rounded-xl p-3 border">
                        <div class="flex items-center gap-2 mb-1">
                            <i data-lucide="map-pin" class="w-4 h-4 ${isPremium ? 'text-red-400' : 'text-red-500'}"></i>
                            <span class="text-xs font-bold ${isPremium ? 'text-red-400' : 'text-red-600'} uppercase">From</span>
                        </div>
                        <p class="font-semibold ${isPremium ? 'text-white' : 'text-gray-900'} text-sm truncate">${req.current_school_name || 'Not specified'}</p>
                        <p class="text-xs ${isPremium ? 'text-slate-400' : 'text-gray-500'} truncate">${req.current_region_name || 'Region not set'}</p>
                    </div>
                    <div class="${isPremium ? 'bg-green-500/10 border-green-500/20' : 'bg-green-50 border-green-100'} rounded-xl p-3 border">
                        <div class="flex items-center gap-2 mb-1">
                            <i data-lucide="target" class="w-4 h-4 ${isPremium ? 'text-green-400' : 'text-green-500'}"></i>
                            <span class="text-xs font-bold ${isPremium ? 'text-green-400' : 'text-green-600'} uppercase">To</span>
                        </div>
                        <p class="font-semibold ${isPremium ? 'text-white' : 'text-gray-900'} text-sm truncate">${preferredRegions}</p>
                    </div>
                </div>

                <div class="flex gap-2">
                    <a href="${BASE_PATH}/dashboard/request-detail?id=${req.id}" class="flex-1 py-2 px-4 ${isPremium ? 'bg-amber-500 text-slate-900 hover:bg-amber-400' : 'bg-blue-600 text-white hover:bg-blue-700'} text-center font-bold rounded-xl text-sm transition flex items-center justify-center gap-1">
                        <i data-lucide="eye" class="w-4 h-4"></i> View
                    </a>
                    <a href="${BASE_PATH}/dashboard/edit-request?id=${req.id}" class="py-2 px-4 ${isPremium ? 'bg-slate-700 text-white hover:bg-slate-600' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'} font-bold rounded-xl text-sm transition flex items-center justify-center gap-1">
                        <i data-lucide="edit-2" class="w-4 h-4"></i> Edit
                    </a>
                </div>
            </div>
        `;
    }

    function renderEmptyState() {
        return `
            <div class="${isPremium ? 'bg-slate-800/80 border-slate-700' : 'bg-white border-gray-100'} p-12 rounded-2xl border text-center">
                <div class="w-20 h-20 ${isPremium ? 'bg-slate-700' : 'bg-gray-100'} rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="file-plus" class="w-10 h-10 ${isPremium ? 'text-slate-500' : 'text-gray-400'}"></i>
                </div>
                <h3 class="font-bold ${isPremium ? 'text-white' : 'text-gray-900'} text-lg mb-2">No Transfer Requests Yet</h3>
                <p class="${isPremium ? 'text-slate-400' : 'text-gray-500'} mb-6">Create your first transfer request to start finding matches</p>
                <a href="${BASE_PATH}/dashboard/create-request" class="inline-flex items-center gap-2 px-6 py-3 ${isPremium ? 'bg-amber-500 text-slate-900 hover:bg-amber-400' : 'bg-blue-600 text-white hover:bg-blue-700'} rounded-xl font-bold transition">
                    <i data-lucide="plus" class="w-5 h-5"></i>
                    Create Your First Request
                </a>
            </div>
        `;
    }

    function renderErrorState() {
        return `
            <div class="${isPremium ? 'bg-slate-800/80 border-slate-700' : 'bg-white border-gray-100'} p-12 rounded-2xl border text-center">
                <i data-lucide="wifi-off" class="w-12 h-12 mx-auto mb-4 ${isPremium ? 'text-slate-500' : 'text-gray-400'}"></i>
                <p class="${isPremium ? 'text-white' : 'text-gray-900'} font-medium">Unable to load requests</p>
                <button onclick="loadRequests()" class="mt-4 px-4 py-2 ${isPremium ? 'bg-amber-500 text-slate-900' : 'bg-blue-600 text-white'} rounded-lg text-sm font-bold">Retry</button>
            </div>
        `;
    }
</script>

<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>
