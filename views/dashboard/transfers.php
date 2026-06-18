<?php
/**
 * My Transfers Page - User's transfer request management
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';

requireLogin();

$user = Auth::user();
$userId = $user['id'];
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$theme = DashboardTheme::getTheme($userPlan);
$isPremium = PlanHelper::isPremium($userPlan);

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen <?= $theme['bg'] ?> pt-8 pb-24 lg:pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="flex-1 space-y-6">
                <!-- Header -->
                <div class="<?= $theme['cardSolid'] ?> rounded-3xl shadow-xl border p-6 lg:p-8">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="p-3 <?= $isPremium ? 'bg-amber-500/20' : 'bg-blue-100' ?> rounded-xl">
                                <i data-lucide="list" class="w-6 h-6 <?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?>"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl lg:text-3xl font-bold <?= $theme['text'] ?>">My Transfer Requests</h1>
                                <p class="<?= $theme['textMuted'] ?>">Manage your transfer listings</p>
                            </div>
                        </div>
                        <a href="<?= BASE_PATH ?>/dashboard/create-request" 
                           class="<?= $theme['buttonPrimary'] ?> px-6 py-3 rounded-xl shadow-lg hover:shadow-xl transition-all flex items-center gap-2">
                            <i data-lucide="plus" class="w-5 h-5"></i>
                            Create New Request
                        </a>
                    </div>
                </div>

                <!-- Transfers List -->
                <div id="transfers-container" class="space-y-4">
                    <div class="<?= $theme['card'] ?> p-8 rounded-2xl border text-center">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 <?= $isPremium ? 'border-amber-500' : 'border-blue-600' ?> mx-auto"></div>
                        <p class="<?= $theme['textMuted'] ?> mt-4">Loading your transfers...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const theme = <?= json_encode($theme) ?>;

document.addEventListener('DOMContentLoaded', loadTransfers);

async function loadTransfers() {
    try {
        const response = await fetch(`${BASE_PATH}/api/transfer/my-requests.php`);
        const data = await response.json();
        
        const container = document.getElementById('transfers-container');
        
        if (data.success && data.data && data.data.length > 0) {
            container.innerHTML = data.data.map(renderTransferCard).join('');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        } else {
            container.innerHTML = renderEmptyState();
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }
    } catch (error) {
        console.error('Error loading transfers:', error);
        document.getElementById('transfers-container').innerHTML = renderErrorState();
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }
}

function renderTransferCard(transfer) {
    const statusColors = {
        'active': 'bg-green-500/10 text-green-500',
        'pending': 'bg-yellow-500/10 text-yellow-500',
        'completed': 'bg-blue-500/10 text-blue-500',
        'expired': 'bg-gray-500/10 text-gray-500'
    };
    const statusClass = statusColors[transfer.status] || statusColors['active'];
    
    return `
        <div class="${theme.card} rounded-2xl border p-6 hover:shadow-lg transition-all">
            <div class="flex flex-col lg:flex-row gap-4 justify-between">
                <div class="flex-1">
                    <div class="flex items-start justify-between gap-4 mb-3">
                        <div>
                            <h3 class="text-lg font-bold ${theme.text} mb-1">
                                Transfer from ${transfer.current_location || 'Current Location'}
                            </h3>
                            <p class="${theme.textMuted} text-sm flex items-center gap-2">
                                <i data-lucide="calendar" class="w-4 h-4"></i>
                                Posted ${formatTimeAgo(transfer.created_at)}
                            </p>
                        </div>
                        <span class="px-3 py-1 ${statusClass} text-xs font-bold rounded-full">
                            ${transfer.status.toUpperCase()}
                        </span>
                    </div>
                    
                    <div class="flex flex-wrap gap-4 text-sm ${theme.textMuted}">
                        <div class="flex items-center gap-2">
                            <i data-lucide="map-pin" class="w-4 h-4"></i>
                            <span>${transfer.desired_location || 'Flexible'}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                            <span>${transfer.view_count || 0} views</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="users" class="w-4 h-4"></i>
                            <span>${transfer.match_count || 0} matches</span>
                        </div>
                    </div>
                </div>
                
                <div class="flex lg:flex-col gap-2">
                    <a href="${BASE_PATH}/dashboard/request-detail?id=${transfer.id}" 
                       class="flex-1 lg:flex-none px-4 py-2 ${theme.buttonPrimary} rounded-lg text-sm font-semibold text-center">
                        View Details
                    </a>
                    <button onclick="editTransfer(${transfer.id})" 
                            class="flex-1 lg:flex-none px-4 py-2 border ${theme.border} ${theme.text} rounded-lg text-sm font-semibold hover:bg-opacity-10">
                        Edit
                    </button>
                </div>
            </div>
        </div>
    `;
}

function renderEmptyState() {
    return `
        <div class="${theme.cardSolid} rounded-2xl border p-12 text-center">
            <div class="w-20 h-20 mx-auto mb-6 ${theme.sectionBg} rounded-2xl flex items-center justify-center">
                <i data-lucide="inbox" class="w-10 h-10 ${theme.textMuted}"></i>
            </div>
            <h3 class="text-xl font-bold ${theme.text} mb-2">No Transfer Requests Yet</h3>
            <p class="${theme.textMuted} mb-6 max-w-md mx-auto">
                Create your first transfer request to start finding potential matches.
            </p>
            <a href="${BASE_PATH}/dashboard/create-request" 
               class="${theme.buttonPrimary} inline-flex items-center gap-2 px-6 py-3 rounded-xl shadow-lg">
                <i data-lucide="plus" class="w-5 h-5"></i>
                Create Transfer Request
            </a>
        </div>
    `;
}

function renderErrorState() {
    return `
        <div class="${theme.cardSolid} rounded-2xl border p-12 text-center">
            <div class="w-20 h-20 mx-auto mb-6 bg-red-500/10 rounded-2xl flex items-center justify-center">
                <i data-lucide="alert-circle" class="w-10 h-10 text-red-500"></i>
            </div>
            <h3 class="text-xl font-bold ${theme.text} mb-2">Failed to Load Transfers</h3>
            <p class="${theme.textMuted} mb-6">
                There was an error loading your transfer requests.
            </p>
            <button onclick="loadTransfers()" 
                    class="px-6 py-3 ${theme.buttonPrimary} rounded-xl">
                Try Again
            </button>
        </div>
    `;
}

function formatTimeAgo(dateStr) {
    const date = new Date(dateStr);
    const now = new Date();
    const diffMs = now - date;
    const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
    
    if (diffDays === 0) return 'today';
    if (diffDays === 1) return 'yesterday';
    if (diffDays < 7) return `${diffDays} days ago`;
    if (diffDays < 30) return `${Math.floor(diffDays / 7)} weeks ago`;
    return `${Math.floor(diffDays / 30)} months ago`;
}

function editTransfer(id) {
    window.location.href = `${BASE_PATH}/dashboard/edit-request?id=${id}`;
}
</script>
