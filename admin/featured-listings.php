<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Featured Listings')
       ->setPageDescription('Manage featured post requests and approvals')
       ->setSidebarActive('featured-listings')
       ->addBreadcrumb('Featured Listings', BASE_PATH . '/admin/featured-listings.php')
       ->addBreadcrumb('Management');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Featured Listings</h1>
            <p class="text-gray-600 mt-1">Manage featured post requests and approvals</p>
        </div>
        <button onclick="loadFeaturedListings()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center gap-2">
            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
            Refresh
        </button>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Pending</p>
                    <p class="text-3xl font-bold text-yellow-600" id="stat-pending">0</p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="clock" class="w-6 h-6 text-yellow-600"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Active</p>
                    <p class="text-3xl font-bold text-green-600" id="stat-active">0</p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="star" class="w-6 h-6 text-green-600"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">This Month</p>
                    <p class="text-3xl font-bold text-blue-600" id="stat-month">0</p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="trending-up" class="w-6 h-6 text-blue-600"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Revenue</p>
                    <p class="text-3xl font-bold text-purple-600" id="stat-revenue">N$ 0</p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="wallet" class="w-6 h-6 text-purple-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs and content container updated with modern styling -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="border-b border-gray-200">
            <nav class="flex space-x-4 px-6" id="tabs">
                <button onclick="filterListings('pending')" class="tab-btn py-4 px-1 border-b-2 border-blue-600 font-semibold text-blue-600 text-sm uppercase tracking-wide" data-tab="pending">
                    Pending Approval
                </button>
                <button onclick="filterListings('active')" class="tab-btn py-4 px-1 border-b-2 border-transparent font-medium text-gray-500 hover:text-gray-700 text-sm uppercase tracking-wide" data-tab="active">
                    Active
                </button>
                <button onclick="filterListings('expired')" class="tab-btn py-4 px-1 border-b-2 border-transparent font-medium text-gray-500 hover:text-gray-700 text-sm uppercase tracking-wide" data-tab="expired">
                    Expired
                </button>
                <button onclick="filterListings('all')" class="tab-btn py-4 px-1 border-b-2 border-transparent font-medium text-gray-500 hover:text-gray-700 text-sm uppercase tracking-wide" data-tab="all">
                    All
                </button>
            </nav>
        </div>

        <div class="p-6">
            <div id="listings-container">
                <div class="flex items-center justify-center py-12">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Approval Modal -->
<div id="approval-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 p-6">
        <h3 class="text-xl font-bold text-gray-900 mb-4" id="modal-title">Approve Featured Listing</h3>
        <p class="text-gray-600 mb-6" id="modal-message">Are you sure you want to approve this featured listing?</p>
        
        <div class="mb-4">
            <label class="block text-sm font-semibold text-gray-700 mb-2">Notes (Optional)</label>
            <textarea id="approval-notes" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Add any notes..."></textarea>
        </div>
        
        <div class="flex gap-3">
            <button onclick="closeApprovalModal()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-bold rounded-lg hover:bg-gray-200 transition">
                Cancel
            </button>
            <button onclick="confirmAction()" id="confirm-btn" class="flex-1 px-4 py-3 bg-blue-600 text-white font-bold rounded-lg hover:bg-blue-700 transition">
                Confirm
            </button>
        </div>
    </div>
</div>

<script>
let currentFilter = 'pending';
let currentFeaturedId = null;
let currentAction = null;

async function loadFeaturedListings() {
    const container = document.getElementById('listings-container');
    container.innerHTML = '<div class="flex items-center justify-center py-12"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/featured-listings.php');
        const result = await response.json();
        
        if (result.success) {
            updateStats(result.stats);
            displayListings(result.data);
        } else {
            container.innerHTML = '<p class="text-center text-red-600 py-12">Failed to load data</p>';
        }
    } catch (error) {
        console.error('[v0] Error loading featured listings:', error);
        container.innerHTML = '<p class="text-center text-red-600 py-12">Error loading data</p>';
    }
}

function updateStats(stats) {
    document.getElementById('stat-pending').textContent = stats.pending || 0;
    document.getElementById('stat-active').textContent = stats.active || 0;
    document.getElementById('stat-month').textContent = stats.this_month || 0;
    document.getElementById('stat-revenue').textContent = 'N$ ' + (stats.revenue || 0).toFixed(2);
}

function displayListings(data) {
    const container = document.getElementById('listings-container');
    const filtered = data.filter(item => currentFilter === 'all' || item.status === currentFilter);
    
    if (filtered.length === 0) {
        container.innerHTML = '<p class="text-center text-gray-500 py-12">No featured listings found</p>';
        return;
    }
    
    container.innerHTML = filtered.map(item => `
        <div class="border border-gray-200 rounded-xl p-6 mb-4 hover:shadow-md transition">
            <div class="flex items-start justify-between mb-4">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center">
                        <i data-lucide="user" class="w-6 h-6 text-blue-600"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">${item.user_name}</h3>
                        <p class="text-sm text-gray-600">Request #${item.request_id}</p>
                    </div>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold ${getStatusColor(item.status)}">
                    ${item.status.toUpperCase()}
                </span>
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
                <div>
                    <p class="text-xs text-gray-500 mb-1">Amount</p>
                    <p class="font-bold text-gray-900">N$ ${parseFloat(item.amount_paid).toFixed(2)}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 mb-1">Start Date</p>
                    <p class="font-semibold text-gray-900">${new Date(item.start_date).toLocaleDateString()}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 mb-1">End Date</p>
                    <p class="font-semibold text-gray-900">${new Date(item.end_date).toLocaleDateString()}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 mb-1">Payment Method</p>
                    <p class="font-semibold text-gray-900">${item.payment_method || 'N/A'}</p>
                </div>
            </div>
            
            ${item.payment_proof_url ? `
                <div class="mb-4">
                    <p class="text-xs text-gray-500 mb-2">Payment Proof:</p>
                    <img src="${item.payment_proof_url}" alt="Payment Proof" class="max-w-xs rounded-lg border border-gray-300 cursor-pointer" onclick="window.open('${item.payment_proof_url}', '_blank')">
                </div>
            ` : ''}
            
            ${item.notes ? `
                <div class="mb-4 p-3 bg-gray-50 rounded-lg">
                    <p class="text-xs text-gray-500 mb-1">Notes:</p>
                    <p class="text-sm text-gray-700">${item.notes}</p>
                </div>
            ` : ''}
            
            ${item.status === 'pending' ? `
                <div class="flex gap-3 mt-4">
                    <button onclick="openApprovalModal(${item.id}, 'approve')" class="flex-1 px-4 py-2 bg-green-600 text-white font-bold rounded-lg hover:bg-green-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        Approve
                    </button>
                    <button onclick="openApprovalModal(${item.id}, 'reject')" class="flex-1 px-4 py-2 bg-red-600 text-white font-bold rounded-lg hover:bg-red-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="x" class="w-4 h-4"></i>
                        Reject
                    </button>
                </div>
            ` : ''}
        </div>
    `).join('');
    
    lucide.createIcons();
}

function getStatusColor(status) {
    const colors = {
        pending: 'bg-yellow-100 text-yellow-800',
        active: 'bg-green-100 text-green-800',
        expired: 'bg-gray-100 text-gray-800',
        rejected: 'bg-red-100 text-red-800'
    };
    return colors[status] || 'bg-gray-100 text-gray-800';
}

function filterListings(filter) {
    currentFilter = filter;
    
    // Update tab styles
    document.querySelectorAll('.tab-btn').forEach(btn => {
        if (btn.dataset.tab === filter) {
            btn.className = 'tab-btn py-4 px-1 border-b-2 border-blue-600 font-semibold text-blue-600 text-sm uppercase tracking-wide';
        } else {
            btn.className = 'tab-btn py-4 px-1 border-b-2 border-transparent font-medium text-gray-500 hover:text-gray-700 text-sm uppercase tracking-wide';
        }
    });
    
    loadFeaturedListings();
}

function openApprovalModal(featuredId, action) {
    currentFeaturedId = featuredId;
    currentAction = action;
    
    const modal = document.getElementById('approval-modal');
    const title = document.getElementById('modal-title');
    const message = document.getElementById('modal-message');
    const confirmBtn = document.getElementById('confirm-btn');
    
    if (action === 'approve') {
        title.textContent = 'Approve Featured Listing';
        message.textContent = 'This will activate the featured listing and display the post at the top of all listings.';
        confirmBtn.className = 'flex-1 px-4 py-3 bg-green-600 text-white font-bold rounded-lg hover:bg-green-700 transition';
        confirmBtn.textContent = 'Approve';
    } else {
        title.textContent = 'Reject Featured Listing';
        message.textContent = 'This will reject the featured listing request. Please provide a reason in the notes.';
        confirmBtn.className = 'flex-1 px-4 py-3 bg-red-600 text-white font-bold rounded-lg hover:bg-red-700 transition';
        confirmBtn.textContent = 'Reject';
    }
    
    modal.classList.remove('hidden');
}

function closeApprovalModal() {
    document.getElementById('approval-modal').classList.add('hidden');
    document.getElementById('approval-notes').value = '';
    currentFeaturedId = null;
    currentAction = null;
}

async function confirmAction() {
    const notes = document.getElementById('approval-notes').value;
    const confirmBtn = document.getElementById('confirm-btn');
    const originalText = confirmBtn.textContent;
    
    confirmBtn.textContent = 'Processing...';
    confirmBtn.disabled = true;
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/approve-featured-listing.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                featured_id: currentFeaturedId,
                action: currentAction,
                notes: notes
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            closeApprovalModal();
            loadFeaturedListings();
            alert(result.message);
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error('[v0] Error processing action:', error);
        alert('Failed to process request');
    } finally {
        confirmBtn.textContent = originalText;
        confirmBtn.disabled = false;
    }
}

// Load data on page load
loadFeaturedListings();
lucide.createIcons();
</script>

<?php $layout->renderFooter(); ?>
