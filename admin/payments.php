<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Payment Management')
       ->setPageDescription('Review, approve, and manage all payment transactions')
       ->setSidebarActive('payments')
       ->addBreadcrumb('Payments', BASE_PATH . '/admin/payments.php')
       ->addBreadcrumb('Management');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<!-- Payment Management Content -->
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Payment Management</h1>
            <p class="text-gray-600 mt-1">Review and approve payment transactions</p>
        </div>
        <div class="flex gap-3 flex-wrap">
            <!-- Added bulk actions dropdown -->
            <button id="bulk-action-btn" onclick="performBulkAction()"
                    class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-semibold flex items-center gap-2 transition disabled:opacity-50 disabled:cursor-not-allowed"
                    disabled>
                <i data-lucide="check-square" class="w-4 h-4"></i>
                <span id="bulk-action-text">Bulk Actions</span>
            </button>
            <button onclick="exportPayments()" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg font-semibold flex items-center gap-2 transition">
                <i data-lucide="download" class="w-4 h-4"></i>
                Export
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Total Revenue</p>
                    <p class="text-3xl font-bold text-gray-900" id="total-revenue">N$ 0</p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="wallet" class="w-6 h-6 text-green-600"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Pending Payments</p>
                    <p class="text-3xl font-bold text-yellow-600" id="pending-count">0</p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="clock" class="w-6 h-6 text-yellow-600"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Pending Amount</p>
                    <p class="text-3xl font-bold text-orange-600" id="pending-amount">N$ 0</p>
                </div>
                <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="alert-circle" class="w-6 h-6 text-orange-600"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">This Month</p>
                    <p class="text-3xl font-bold text-blue-600" id="monthly-amount">N$ 0</p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="trending-up" class="w-6 h-6 text-blue-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Advanced Filters Section -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i data-lucide="filter" class="w-5 h-5"></i>
                Advanced Filters
            </h2>
            <button onclick="toggleFilters()" id="filter-toggle" class="text-sm text-blue-600 hover:text-blue-700 font-medium">
                Hide Filters
            </button>
        </div>

        <div id="filters-panel" class="space-y-4">
            <!-- Quick filter buttons -->
            <div class="flex flex-wrap gap-2">
                <button onclick="applyQuickFilter('today')" class="px-3 py-1.5 text-sm bg-gray-100 hover:bg-gray-200 rounded-lg transition">Today</button>
                <button onclick="applyQuickFilter('week')" class="px-3 py-1.5 text-sm bg-gray-100 hover:bg-gray-200 rounded-lg transition">This Week</button>
                <button onclick="applyQuickFilter('month')" class="px-3 py-1.5 text-sm bg-gray-100 hover:bg-gray-200 rounded-lg transition">This Month</button>
                <button onclick="applyQuickFilter('high-value')" class="px-3 py-1.5 text-sm bg-gray-100 hover:bg-gray-200 rounded-lg transition">High Value (>N$500)</button>
                <button onclick="applyQuickFilter('pending-old')" class="px-3 py-1.5 text-sm bg-yellow-100 hover:bg-yellow-200 text-yellow-800 rounded-lg transition">Pending >3 Days</button>
            </div>

            <!-- Main filter controls -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
                    <select id="filterPaymentMethod" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">All Methods</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="FNB eWallet">FNB eWallet</option>
                        <option value="Bank Windhoek EasyWallet">Bank Windhoek EasyWallet</option>
                        <option value="Standard Bank BlueVoucher">Standard Bank BlueVoucher</option>
                        <option value="Nedbank Money">Nedbank Money</option>
                        <option value="WhatsApp">WhatsApp</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Plan Type</label>
                    <select id="filterPlanType" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">All Plans</option>
                        <option value="free">Free</option>
                        <option value="premium">Premium</option>
                        <option value="ultimate">Ultimate</option>
                        <option value="featured">Featured</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Type</label>
                    <select id="filterPaymentType" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">All Types</option>
                        <option value="subscription">Subscription</option>
                        <option value="featured_listing">Featured Listing</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select id="filterStatus" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
            </div>

            <!-- Date and amount range filters -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" id="filterDateFrom" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" id="filterDateTo" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Min Amount (N$)</label>
                    <input type="number" id="filterAmountMin" placeholder="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none" step="0.01">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Max Amount (N$)</label>
                    <input type="number" id="filterAmountMax" placeholder="10000" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none" step="0.01">
                </div>
            </div>

            <!-- Search bar -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Search (Name, Email, Reference)</label>
                <div class="flex gap-2">
                    <input type="text" id="filterSearch" placeholder="Search payments..."
                           class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    <button onclick="applyFilters()" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold flex items-center gap-2 transition">
                        <i data-lucide="search" class="w-4 h-4"></i>
                        Search
                    </button>
                    <button onclick="clearAllFilters()" class="px-6 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg font-semibold transition">
                        Clear All
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Payments Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <!-- Tabs -->
        <div class="border-b border-gray-200 px-6">
            <div class="flex gap-8">
                <button onclick="switchTab('pending')" class="tab-btn py-3 border-b-2 border-blue-600 text-blue-600 font-medium text-sm">Pending Review</button>
                <button onclick="switchTab('approved')" class="tab-btn py-3 border-b-2 border-transparent text-gray-600 hover:text-gray-900 font-medium text-sm">Approved</button>
                <button onclick="switchTab('rejected')" class="tab-btn py-3 border-b-2 border-transparent text-gray-600 hover:text-gray-900 font-medium text-sm">Rejected</button>
                <button onclick="switchTab('all')" class="tab-btn py-3 border-b-2 border-transparent text-gray-600 hover:text-gray-900 font-medium text-sm">All</button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <!-- Added checkbox column for bulk selection -->
                        <th class="px-6 py-3 text-left">
                            <input type="checkbox" id="select-all" onchange="toggleSelectAll()"
                                   class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        </th>
                        <!-- Made columns sortable -->
                        <th onclick="sortTable('user_name')" class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider cursor-pointer hover:bg-gray-100">
                            User <i data-lucide="arrow-up-down" class="w-3 h-3 inline"></i>
                        </th>
                        <th onclick="sortTable('amount')" class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider cursor-pointer hover:bg-gray-100">
                            Amount <i data-lucide="arrow-up-down" class="w-3 h-3 inline"></i>
                        </th>
                        <th onclick="sortTable('payment_method')" class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider cursor-pointer hover:bg-gray-100">
                            Method <i data-lucide="arrow-up-down" class="w-3 h-3 inline"></i>
                        </th>
                        <!-- Added plan type column -->
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Plan</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Reference</th>
                        <th onclick="sortTable('status')" class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider cursor-pointer hover:bg-gray-100">
                            Status <i data-lucide="arrow-up-down" class="w-3 h-3 inline"></i>
                        </th>
                        <th onclick="sortTable('created_at')" class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider cursor-pointer hover:bg-gray-100">
                            Date <i data-lucide="arrow-up-down" class="w-3 h-3 inline"></i>
                        </th>
                        <!-- Added proof preview column -->
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">Proof</th>
                        <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200" id="payments-table-body">
                    <tr>
                        <td colspan="10" class="px-6 py-8 text-center text-gray-500">
                            <div class="flex justify-center gap-2 items-center">
                                <div class="animate-spin rounded-full h-5 w-5 border-b-2 border-blue-600"></div>
                                Loading payments...
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination controls -->
        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex flex-col md:flex-row justify-between items-center gap-4">
            <div class="flex items-center gap-3">
                <span id="result-count" class="text-sm font-medium text-gray-700">Loading...</span>
                <select id="perPageSelect" onchange="changePerPage()" class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs font-medium focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="20" selected>20 per page</option>
                    <option value="50">50 per page</option>
                    <option value="100">100 per page</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button id="prev-btn" onclick="previousPage()" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium hover:bg-white transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    Previous
                </button>
                <span id="page-info" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white rounded-lg border border-gray-300">Page 1</span>
                <button id="next-btn" onclick="nextPage()" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium hover:bg-white transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2">
                    Next
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced payment proof preview modal with quick actions -->
<div id="proof-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4" onclick="closeProofModal(event)">
    <div class="bg-white rounded-lg max-w-3xl w-full max-h-[90vh] overflow-auto" onclick="event.stopPropagation()">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between sticky top-0 bg-white z-10">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">Payment Proof</h3>
                <p class="text-sm text-gray-500" id="proof-modal-payment-info"></p>
            </div>
            <button onclick="closeProofModal()" class="text-gray-400 hover:text-gray-600 p-2">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="p-4" id="proof-modal-content">
            <img src="/placeholder.svg" alt="Payment Proof" class="w-full h-auto rounded-lg">
        </div>
        <div class="p-4 border-t border-gray-200 flex items-center justify-end gap-3 sticky bottom-0 bg-white" id="proof-modal-actions">
            <!-- Quick actions will be added here dynamically -->
        </div>
    </div>
</div>

<!-- Payment history sidebar panel -->
<div id="payment-history-sidebar" class="hidden fixed right-0 top-0 h-full w-96 bg-white shadow-2xl z-40 transform transition-transform duration-300">
    <div class="h-full flex flex-col">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between bg-gray-50">
            <h3 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i data-lucide="history" class="w-5 h-5"></i>
                Payment History
            </h3>
            <button onclick="closePaymentHistory()" class="text-gray-400 hover:text-gray-600 p-2">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-4" id="payment-history-content">
            <div class="flex items-center justify-center h-full text-gray-400">
                <div class="text-center">
                    <i data-lucide="info" class="w-12 h-12 mx-auto mb-2"></i>
                    <p class="text-sm">Click on a user to view history</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced bulk action modal -->
<div id="bulk-action-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-md w-full">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4" id="bulk-modal-title">Confirm Bulk Action</h3>
            <p class="text-gray-600 mb-4" id="bulk-modal-message"></p>
            <div id="bulk-rejection-reason" class="hidden mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Rejection Reason</label>
                <textarea id="bulk-rejection-text" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Enter reason for rejection..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-3">
                <button onclick="closeBulkModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg font-medium transition">
                    Cancel
                </button>
                <button onclick="confirmBulkAction()" id="bulk-confirm-btn" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition">
                    Confirm
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast notification container -->
<div id="toast-container" class="fixed top-4 right-4 z-50 space-y-2"></div>

<!-- Keyboard shortcuts help modal -->
<div id="shortcuts-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-md w-full p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900">Keyboard Shortcuts</h3>
            <button onclick="closeShortcutsModal()" class="text-gray-400 hover:text-gray-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="space-y-3 text-sm">
            <div class="flex items-center justify-between">
                <span class="text-gray-600">Focus search</span>
                <kbd class="px-2 py-1 bg-gray-100 border border-gray-300 rounded text-xs font-mono">/</kbd>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-gray-600">Next page</span>
                <kbd class="px-2 py-1 bg-gray-100 border border-gray-300 rounded text-xs font-mono">N</kbd>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-gray-600">Previous page</span>
                <kbd class="px-2 py-1 bg-gray-100 border border-gray-300 rounded text-xs font-mono">P</kbd>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-gray-600">Select all</span>
                <kbd class="px-2 py-1 bg-gray-100 border border-gray-300 rounded text-xs font-mono">Ctrl + A</kbd>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-gray-600">Show shortcuts</span>
                <kbd class="px-2 py-1 bg-gray-100 border border-gray-300 rounded text-xs font-mono">?</kbd>
            </div>
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
let currentTab = 'pending';
let currentPage = 1;
let perPage = 20;
let totalPages = 1;
let currentFilters = {};
let selectedPayments = new Set();
let currentSort = { column: 'created_at', direction: 'desc' };
let bulkActionType = null; // 'approve' or 'reject'

function getDaysSince(dateString) {
    const now = new Date();
    const paymentDate = new Date(dateString);
    const diffTime = Math.abs(now - paymentDate);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    return diffDays;
}

function getRowColorClass(status, createdAt) {
    if (status !== 'pending') return '';

    const days = getDaysSince(createdAt);
    if (days > 7) return 'bg-yellow-50';
    if (days > 3) return 'bg-red-50';
    return '';
}

async function loadPayments(status = 'pending') {
    let params = new URLSearchParams({
        status: status === 'all' ? '' : status,
        page: currentPage,
        per_page: perPage
    });

    // Add filter parameters
    if (currentFilters.payment_method) params.append('payment_method', currentFilters.payment_method);
    if (currentFilters.plan_type) params.append('plan_type', currentFilters.plan_type);
    if (currentFilters.payment_type) params.append('payment_type', currentFilters.payment_type);
    if (currentFilters.date_from) params.append('date_from', currentFilters.date_from);
    if (currentFilters.date_to) params.append('date_to', currentFilters.date_to);
    if (currentFilters.amount_min) params.append('amount_min', currentFilters.amount_min);
    if (currentFilters.amount_max) params.append('amount_max', currentFilters.amount_max);
    if (currentFilters.search) params.append('search', currentFilters.search);
    if (currentSort.column) {
        params.append('sort', currentSort.column);
        params.append('order', currentSort.direction);
    }

    const url = `${BASE_PATH}/api/admin/payments.php?${params.toString()}`;

    try {
        const response = await fetch(url);
        const result = await response.json();

        if (result.success) {
            displayPayments(result.data || []);

            totalPages = result.total_pages || 1;
            document.getElementById('result-count').textContent = `Showing ${result.count || 0} of ${result.total || 0} payments`;
            document.getElementById('page-info').textContent = `Page ${currentPage} of ${totalPages}`;
            document.getElementById('prev-btn').disabled = currentPage <= 1;
            document.getElementById('next-btn').disabled = currentPage >= totalPages;

            loadStats();
            selectedPayments.clear();
            updateBulkActionButton();
        }
    } catch (error) {
        console.error('Error loading payments:', error);
    }
}

function previousPage() {
    if (currentPage > 1) {
        currentPage--;
        loadPayments(currentTab === 'all' ? '' : currentTab);
    }
}

function nextPage() {
    if (currentPage < totalPages) {
        currentPage++;
        loadPayments(currentTab === 'all' ? '' : currentTab);
    }
}

function changePerPage() {
    perPage = parseInt(document.getElementById('perPageSelect').value);
    currentPage = 1;
    loadPayments(currentTab === 'all' ? '' : currentTab);
}

async function loadStats() {
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/stats.php?type=payments`);
        const result = await response.json();
        if (result.success) {
            document.getElementById('total-revenue').textContent = 'N$ ' + (result.data.total_revenue || 0).toLocaleString('en-ZA');
            document.getElementById('pending-count').textContent = result.data.pending_count || 0;
            document.getElementById('pending-amount').textContent = 'N$ ' + (result.data.pending_amount || 0).toLocaleString('en-ZA');
            document.getElementById('monthly-amount').textContent = 'N$ ' + (result.data.monthly_amount || 0).toLocaleString('en-ZA');
        }
    } catch (error) {
        console.error('Error loading stats:', error);
    }
}

function switchTab(tab) {
    currentTab = tab;
    currentPage = 1;

    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('border-blue-600', 'text-blue-600');
        btn.classList.add('border-transparent', 'text-gray-600');
    });
    event.target.classList.add('border-blue-600', 'text-blue-600');
    loadPayments(tab === 'all' ? '' : tab);
}

function displayPayments(payments) {
    const tbody = document.getElementById('payments-table-body');

    if (payments.length === 0) {
        tbody.innerHTML = '<tr><td colspan="10" class="px-6 py-8 text-center text-gray-500">No payments found</td></tr>';
        return;
    }

    tbody.innerHTML = payments.map(payment => `
        <tr class="hover:bg-gray-50 transition-colors ${getRowColorClass(payment.status, payment.created_at)}">
            <td class="px-6 py-4">
                <input type="checkbox" class="payment-checkbox w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                       data-payment-id="${payment.id}"
                       onchange="togglePaymentSelection(${payment.id})"
                       ${selectedPayments.has(payment.id) ? 'checked' : ''}>
            </td>
            <td class="px-6 py-4">
                <div class="cursor-pointer" onclick="showPaymentHistory(${payment.user_id}, '${escapeHtml(payment.user_name || 'Unknown')}')">
                    <p class="font-medium text-gray-900 hover:text-blue-600 transition">${escapeHtml(payment.user_name || 'Unknown')}</p>
                    <p class="text-sm text-gray-500">${escapeHtml(payment.user_email || '')}</p>
                    ${payment.user_phone ? `<p class="text-xs text-gray-400"><i data-lucide="phone" class="w-3 h-3 inline"></i> ${escapeHtml(payment.user_phone)}</p>` : ''}
                </div>
            </td>
            <td class="px-6 py-4 font-bold text-gray-900">N$ ${parseFloat(payment.amount || 0).toLocaleString('en-ZA', {minimumFractionDigits: 2})}</td>
            <td class="px-6 py-4 text-sm text-gray-600">${escapeHtml(payment.payment_method || 'Bank Transfer')}</td>
            <td class="px-6 py-4">
                <span class="px-2 py-1 text-xs font-semibold rounded-full ${getPlanTypeClass(payment.plan_type)}">
                    ${formatPlanType(payment.plan_type)}
                </span>
            </td>
            <td class="px-6 py-4 text-sm font-mono text-gray-600">${escapeHtml(payment.transaction_reference || 'N/A')}</td>
            <td class="px-6 py-4">
                <span class="px-2.5 py-1 ${getStatusClass(payment.status)} text-xs font-semibold rounded-full">
                    ${formatStatus(payment.status)}
                </span>
            </td>
            <td class="px-6 py-4 text-sm text-gray-600">
                <div>
                    ${payment.created_at ? new Date(payment.created_at).toLocaleDateString() : '-'}
                    ${payment.status === 'pending' ? `<br><span class="text-xs text-gray-400">${getDaysSince(payment.created_at)} days ago</span>` : ''}
                </div>
            </td>
            <td class="px-6 py-4 text-center">
                ${payment.proof_url && payment.proof_url !== 'whatsapp_pending' ? `
                    <button onclick="showProofModal('${payment.proof_url}', ${payment.id}, '${escapeHtml(payment.user_name)}', ${payment.amount}, '${payment.status}')" class="text-blue-600 hover:text-blue-700">
                        <i data-lucide="image" class="w-5 h-5"></i>
                    </button>
                ` : '<span class="text-gray-400 text-xs">No proof</span>'}
            </td>
            <td class="px-6 py-4 text-right">
                <div class="flex items-center justify-end gap-2">
                    ${payment.status === 'pending' ? `
                        <button onclick="quickApprove(${payment.id})"
                                class="p-2 text-green-600 hover:bg-green-50 rounded-lg transition-colors"
                                title="Approve Payment">
                            <i data-lucide="check-circle" class="w-5 h-5"></i>
                        </button>
                        <button onclick="quickReject(${payment.id})"
                                class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                title="Reject Payment">
                            <i data-lucide="x-circle" class="w-5 h-5"></i>
                        </button>
                    ` : ''}
                    <a href="${BASE_PATH}/admin/payments/detail?id=${payment.id}"
                       class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                       title="View Details">
                        <i data-lucide="eye" class="w-5 h-5"></i>
                    </a>
                </div>
            </td>
        </tr>
    `).join('');

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

function applyFilters() {
    currentFilters = {
        payment_method: document.getElementById('filterPaymentMethod').value,
        plan_type: document.getElementById('filterPlanType').value,
        payment_type: document.getElementById('filterPaymentType').value,
        status: document.getElementById('filterStatus').value,
        date_from: document.getElementById('filterDateFrom').value,
        date_to: document.getElementById('filterDateTo').value,
        amount_min: document.getElementById('filterAmountMin').value,
        amount_max: document.getElementById('filterAmountMax').value,
        search: document.getElementById('filterSearch').value
    };

    currentPage = 1;
    loadPayments(currentTab === 'all' ? '' : currentTab);
}

function clearAllFilters() {
    document.getElementById('filterPaymentMethod').value = '';
    document.getElementById('filterPlanType').value = '';
    document.getElementById('filterPaymentType').value = '';
    document.getElementById('filterStatus').value = '';
    document.getElementById('filterDateFrom').value = '';
    document.getElementById('filterDateTo').value = '';
    document.getElementById('filterAmountMin').value = '';
    document.getElementById('filterAmountMax').value = '';
    document.getElementById('filterSearch').value = '';

    currentFilters = {};
    currentPage = 1;
    loadPayments(currentTab === 'all' ? '' : currentTab);
}

function applyQuickFilter(type) {
    clearAllFilters();

    const today = new Date();
    const formatDate = (date) => date.toISOString().split('T')[0];

    switch(type) {
        case 'today':
            document.getElementById('filterDateFrom').value = formatDate(today);
            document.getElementById('filterDateTo').value = formatDate(today);
            break;
        case 'week':
            const weekAgo = new Date(today);
            weekAgo.setDate(today.getDate() - 7);
            document.getElementById('filterDateFrom').value = formatDate(weekAgo);
            document.getElementById('filterDateTo').value = formatDate(today);
            break;
        case 'month':
            const monthAgo = new Date(today);
            monthAgo.setMonth(today.getMonth() - 1);
            document.getElementById('filterDateFrom').value = formatDate(monthAgo);
            document.getElementById('filterDateTo').value = formatDate(today);
            break;
        case 'high-value':
            document.getElementById('filterAmountMin').value = '500';
            break;
        case 'pending-old':
            const threeDaysAgo = new Date(today);
            threeDaysAgo.setDate(today.getDate() - 3);
            document.getElementById('filterDateTo').value = formatDate(threeDaysAgo);
            document.getElementById('filterStatus').value = 'pending';
            break;
    }

    applyFilters();
}

function toggleFilters() {
    const panel = document.getElementById('filters-panel');
    const toggle = document.getElementById('filter-toggle');

    if (panel.classList.contains('hidden')) {
        panel.classList.remove('hidden');
        toggle.textContent = 'Hide Filters';
    } else {
        panel.classList.add('hidden');
        toggle.textContent = 'Show Filters';
    }
}

function sortTable(column) {
    if (currentSort.column === column) {
        currentSort.direction = currentSort.direction === 'asc' ? 'desc' : 'asc';
    } else {
        currentSort.column = column;
        currentSort.direction = 'asc';
    }

    loadPayments(currentTab === 'all' ? '' : currentTab);
}

function toggleSelectAll() {
    const selectAll = document.getElementById('select-all');
    const checkboxes = document.querySelectorAll('.payment-checkbox');

    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll.checked;
        const paymentId = parseInt(checkbox.dataset.paymentId);
        if (selectAll.checked) {
            selectedPayments.add(paymentId);
        } else {
            selectedPayments.delete(paymentId);
        }
    });

    updateBulkActionButton();
}

function togglePaymentSelection(paymentId) {
    if (selectedPayments.has(paymentId)) {
        selectedPayments.delete(paymentId);
    } else {
        selectedPayments.add(paymentId);
    }

    updateBulkActionButton();
}

function updateBulkActionButton() {
    const btn = document.getElementById('bulk-action-btn');
    const text = document.getElementById('bulk-action-text');

    if (selectedPayments.size > 0) {
        btn.disabled = false;
        text.textContent = `Bulk Actions (${selectedPayments.size})`;
    } else {
        btn.disabled = true;
        text.textContent = 'Bulk Actions';
    }
}

function performBulkAction() {
    if (selectedPayments.size === 0) return;

    const actions = [
        { text: 'Approve Selected', value: 'approve', class: 'bg-green-600 hover:bg-green-700' },
        { text: 'Reject Selected', value: 'reject', class: 'bg-red-600 hover:bg-red-700' }
    ];

    // Show selection modal
    const modal = document.getElementById('bulk-action-modal');
    const titleEl = document.getElementById('bulk-modal-title');
    const messageEl = document.getElementById('bulk-modal-message');
    const confirmBtn = document.getElementById('bulk-confirm-btn');

    // First, ask which action
    if (!bulkActionType) {
        titleEl.textContent = 'Select Bulk Action';
        messageEl.innerHTML = `
            <p class="mb-4">You have selected <strong>${selectedPayments.size} payment(s)</strong>.</p>
            <p class="text-sm text-gray-600 mb-4">Choose an action:</p>
            <div class="flex flex-col gap-2">
                <button onclick="setBulkActionType('approve')" class="w-full px-4 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition flex items-center justify-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    Approve ${selectedPayments.size} Payment(s)
                </button>
                <button onclick="setBulkActionType('reject')" class="w-full px-4 py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium transition flex items-center justify-center gap-2">
                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                    Reject ${selectedPayments.size} Payment(s)
                </button>
            </div>
        `;
        confirmBtn.classList.add('hidden');
        modal.classList.remove('hidden');
        if (typeof lucide !== 'undefined') lucide.createIcons();
        return;
    }
}

function setBulkActionType(type) {
    bulkActionType = type;
    const modal = document.getElementById('bulk-action-modal');
    const titleEl = document.getElementById('bulk-modal-title');
    const messageEl = document.getElementById('bulk-modal-message');
    const confirmBtn = document.getElementById('bulk-confirm-btn');
    const rejectionSection = document.getElementById('bulk-rejection-reason');

    if (type === 'approve') {
        titleEl.textContent = 'Confirm Bulk Approval';
        messageEl.textContent = `Are you sure you want to approve ${selectedPayments.size} payment(s)? This will activate their subscriptions immediately.`;
        confirmBtn.textContent = 'Approve All';
        confirmBtn.className = 'px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition';
        rejectionSection.classList.add('hidden');
    } else {
        titleEl.textContent = 'Confirm Bulk Rejection';
        messageEl.textContent = `Are you sure you want to reject ${selectedPayments.size} payment(s)?`;
        confirmBtn.textContent = 'Reject All';
        confirmBtn.className = 'px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium transition';
        rejectionSection.classList.remove('hidden');
    }

    confirmBtn.classList.remove('hidden');
}

async function confirmBulkAction() {
    if (!bulkActionType) return;

    const paymentIds = Array.from(selectedPayments);
    let reason = '';

    if (bulkActionType === 'reject') {
        reason = document.getElementById('bulk-rejection-text').value.trim();
        if (!reason) {
            showToast('Please enter a rejection reason', 'error');
            return;
        }
    }

    closeBulkModal();

    try {
        const endpoint = bulkActionType === 'approve' ?
            `${BASE_PATH}/api/admin/payments/bulk-approve.php` :
            `${BASE_PATH}/api/admin/payments/bulk-reject.php`;

        const body = bulkActionType === 'approve' ?
            { payment_ids: paymentIds } :
            { payment_ids: paymentIds, reason: reason };

        const response = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(body)
        });

        const result = await response.json();

        if (result.success) {
            showToast(`Successfully ${bulkActionType}d ${paymentIds.length} payments`, 'success');
            selectedPayments.clear();
            bulkActionType = null;
            loadPayments(currentTab === 'all' ? '' : currentTab);
        } else {
            showToast(result.message || `Failed to ${bulkActionType} payments`, 'error');
        }
    } catch (error) {
        console.error(`Bulk ${bulkActionType} error:`, error);
        showToast(`Error ${bulkActionType}ing payments`, 'error');
    }
}

function closeBulkModal() {
    document.getElementById('bulk-action-modal').classList.add('hidden');
    document.getElementById('bulk-rejection-text').value = '';
    bulkActionType = null;
}

function showProofModal(proofUrl, paymentId, userName, amount, status) {
    const modal = document.getElementById('proof-modal');
    const content = document.getElementById('proof-modal-content');
    const info = document.getElementById('proof-modal-payment-info');
    const actions = document.getElementById('proof-modal-actions');

    info.textContent = `${userName} - N$ ${parseFloat(amount).toLocaleString('en-ZA', {minimumFractionDigits: 2})}`;
    content.innerHTML = `<img src="${proofUrl}" alt="Payment Proof" class="w-full h-auto rounded-lg shadow-lg">`;

    if (status === 'pending') {
        actions.innerHTML = `
            <button onclick="quickApproveFromModal(${paymentId})" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium flex items-center gap-2 transition">
                <i data-lucide="check-circle" class="w-4 h-4"></i>
                Approve Payment
            </button>
            <button onclick="quickRejectFromModal(${paymentId})" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium flex items-center gap-2 transition">
                <i data-lucide="x-circle" class="w-4 h-4"></i>
                Reject Payment
            </button>
        `;
    } else {
        actions.innerHTML = `<span class="text-sm text-gray-500">Payment already ${status}</span>`;
    }

    modal.classList.remove('hidden');

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

async function quickApproveFromModal(paymentId) {
    closeProofModal();
    await quickApprove(paymentId);
}

async function quickRejectFromModal(paymentId) {
    closeProofModal();
    await quickReject(paymentId);
}

function closeProofModal(event) {
    if (!event || event.target.id === 'proof-modal') {
        document.getElementById('proof-modal').classList.add('hidden');
    }
}

async function showPaymentHistory(userId, userName) {
    const sidebar = document.getElementById('payment-history-sidebar');
    const content = document.getElementById('payment-history-content');

    content.innerHTML = '<div class="flex items-center justify-center py-8"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    sidebar.classList.remove('hidden');

    try {
        const response = await fetch(`${BASE_PATH}/api/admin/payments.php?user_id=${userId}&per_page=100`);
        const result = await response.json();

        if (result.success && result.data) {
            const payments = result.data;
            const totalPaid = payments.filter(p => p.status === 'approved').reduce((sum, p) => sum + parseFloat(p.amount), 0);
            const oldestPayment = payments.length > 0 ? new Date(payments[payments.length - 1].created_at) : null;

            content.innerHTML = `
                <div class="space-y-4">
                    <div class="bg-blue-50 rounded-lg p-4">
                        <h4 class="font-semibold text-gray-900 mb-2">${escapeHtml(userName)}</h4>
                        <div class="space-y-1 text-sm">
                            <p class="text-gray-600"><span class="font-medium">Total Payments:</span> ${payments.length}</p>
                            <p class="text-gray-600"><span class="font-medium">Total Paid:</span> N$ ${totalPaid.toLocaleString('en-ZA', {minimumFractionDigits: 2})}</p>
                            ${oldestPayment ? `<p class="text-gray-600"><span class="font-medium">Member Since:</span> ${oldestPayment.toLocaleDateString()}</p>` : ''}
                        </div>
                    </div>

                    <div>
                        <h5 class="font-medium text-gray-900 mb-3">Payment History</h5>
                        <div class="space-y-2">
                            ${payments.map(p => `
                                <div class="border border-gray-200 rounded-lg p-3 hover:bg-gray-50 transition">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="font-medium text-gray-900">N$ ${parseFloat(p.amount).toLocaleString('en-ZA', {minimumFractionDigits: 2})}</span>
                                        <span class="px-2 py-0.5 ${getStatusClass(p.status)} text-xs font-semibold rounded-full">
                                            ${formatStatus(p.status)}
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-500 space-y-0.5">
                                        <p>${escapeHtml(p.payment_method)}</p>
                                        <p>${new Date(p.created_at).toLocaleDateString()}</p>
                                        ${p.plan_type ? `<p class="font-medium">${formatPlanType(p.plan_type)} Plan</p>` : ''}
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>
            `;
        } else {
            content.innerHTML = '<p class="text-gray-500 text-center py-8">No payment history found</p>';
        }
    } catch (error) {
        console.error('Error loading payment history:', error);
        content.innerHTML = '<p class="text-red-500 text-center py-8">Error loading history</p>';
    }

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

function closePaymentHistory() {
    document.getElementById('payment-history-sidebar').classList.add('hidden');
}

function formatPlanType(planType) {
    const map = {
        free: 'Free',
        premium: 'Premium',
        ultimate: 'Ultimate',
        featured: 'Featured'
    };
    return map[planType] || planType;
}

function getPlanTypeClass(planType) {
    const classes = {
        free: 'bg-gray-100 text-gray-800',
        premium: 'bg-blue-100 text-blue-800',
        ultimate: 'bg-purple-100 text-purple-800',
        featured: 'bg-yellow-100 text-yellow-800'
    };
    return classes[planType] || 'bg-gray-100 text-gray-800';
}

function formatStatus(status) {
    const map = { approved: 'Approved', pending: 'Pending', rejected: 'Rejected' };
    return map[status] || status;
}

function getStatusClass(status) {
    const classes = {
        approved: 'bg-green-100 text-green-800',
        pending: 'bg-yellow-100 text-yellow-800',
        rejected: 'bg-red-100 text-red-800'
    };
    return classes[status] || 'bg-gray-100 text-gray-800';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function exportPayments() {
    let params = new URLSearchParams();
    const status = currentTab === 'all' ? '' : currentTab;
    if (status) params.append('status', status);

    Object.keys(currentFilters).forEach(key => {
        if (currentFilters[key]) {
            params.append(key, currentFilters[key]);
        }
    });

    window.location.href = `${BASE_PATH}/api/admin/export-payments.php?${params.toString()}`;
}

async function quickApprove(paymentId) {
    if (!confirm('Are you sure you want to approve this payment?')) return;

    try {
        const response = await fetch(`${BASE_PATH}/api/admin/payments/approve.php`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                payment_id: paymentId
            })
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const result = await response.json();

        if (result.success) {
            showToast('Payment approved successfully', 'success');
            loadPayments(currentTab === 'all' ? '' : currentTab);
        } else {
            showToast(result.message || 'Failed to approve payment', 'error');
        }
    } catch (error) {
        console.error('Quick approve error:', error);
        showToast('Error approving payment: ' + error.message, 'error');
    }
}

async function quickReject(paymentId) {
    const reason = prompt('Enter rejection reason:');
    if (!reason) return;

    try {
        const response = await fetch(`${BASE_PATH}/api/admin/payments/reject.php`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                payment_id: paymentId,
                reason: reason
            })
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const result = await response.json();

        if (result.success) {
            showToast('Payment rejected', 'success');
            loadPayments(currentTab === 'all' ? '' : currentTab);
        } else {
            showToast(result.message || 'Failed to reject payment', 'error');
        }
    } catch (error) {
        console.error('Quick reject error:', error);
        showToast('Error rejecting payment: ' + error.message, 'error');
    }
}

function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    const id = 'toast-' + Date.now();

    const colors = {
        success: 'bg-green-600',
        error: 'bg-red-600',
        warning: 'bg-yellow-600',
        info: 'bg-blue-600'
    };

    const icons = {
        success: 'check-circle',
        error: 'x-circle',
        warning: 'alert-circle',
        info: 'info'
    };

    toast.id = id;
    toast.className = `${colors[type]} text-white px-6 py-3 rounded-lg shadow-lg flex items-center gap-3 min-w-[300px] animate-slide-in`;
    toast.innerHTML = `
        <i data-lucide="${icons[type]}" class="w-5 h-5"></i>
        <span class="flex-1">${escapeHtml(message)}</span>
        <button onclick="removeToast('${id}')" class="hover:bg-white hover:bg-opacity-20 rounded p-1">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    `;

    container.appendChild(toast);

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    setTimeout(() => removeToast(id), 5000);
}

function removeToast(id) {
    const toast = document.getElementById(id);
    if (toast) {
        toast.style.animation = 'slide-out 0.3s ease-out';
        setTimeout(() => toast.remove(), 300);
    }
}

function showShortcutsModal() {
    document.getElementById('shortcuts-modal').classList.remove('hidden');
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function closeShortcutsModal() {
    document.getElementById('shortcuts-modal').classList.add('hidden');
}

document.addEventListener('DOMContentLoaded', () => {
    loadPayments('pending');

    document.addEventListener('keydown', (e) => {
        // Ignore if typing in input
        if (e.target.matches('input, textarea, select')) return;

        switch(e.key) {
            case '/':
                e.preventDefault();
                document.getElementById('filterSearch').focus();
                break;
            case 'n':
            case 'N':
                if (currentPage < totalPages) nextPage();
                break;
            case 'p':
            case 'P':
                if (currentPage > 1) previousPage();
                break;
            case '?':
                e.preventDefault();
                showShortcutsModal();
                break;
        }

        // Ctrl/Cmd + A for select all
        if ((e.ctrlKey || e.metaKey) && e.key === 'a') {
            e.preventDefault();
            document.getElementById('select-all').checked = true;
            toggleSelectAll();
        }
    });

    // Close sidebar when clicking outside
    document.addEventListener('click', (e) => {
        const sidebar = document.getElementById('payment-history-sidebar');
        if (!sidebar.classList.contains('hidden') && 
            !sidebar.contains(e.target) && 
            !e.target.closest('[onclick*="showPaymentHistory"]')) {
            closePaymentHistory();
        }
    });
});
</script>

<!-- Add animation styles -->
<style>
@keyframes slide-in {
    from {
        transform: translateX(400px);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes slide-out {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(400px);
        opacity: 0;
    }
}

.animate-slide-in {
    animation: slide-in 0.3s ease-out;
}

kbd {
    font-family: ui-monospace, SFMono-Regular, 'SF Mono', Menlo, Monaco, 'Cascadia Mono', 'Segoe UI Mono', 'Roboto Mono', 'Oxygen Mono', 'Ubuntu Monospace', 'Source Code Pro', 'Fira Mono', 'Droid Sans Mono', 'Courier New', monospace;
}
</style>

<?php $layout->renderFooter(); ?>
