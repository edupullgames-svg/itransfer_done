<?php
/**
 * Admin Payment Management - Complete CRUD with modern UI
 * Features: Full CRUD, POP viewer, status badges, refund support
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    header('Location: ' . BASE_PATH . '/admin/login');
    exit;
}

$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Management - <?= APP_NAME ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_PATH ?>/public/favicon.svg">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .glass-card { background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 to-slate-100 min-h-screen">

<div class="min-h-screen">
    <!-- Header -->
    <div class="bg-white/80 backdrop-blur-md border-b border-slate-200 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <a href="<?= BASE_PATH ?>/admin/dashboard" class="p-2 text-slate-500 hover:text-slate-700 hover:bg-slate-100 rounded-xl transition">
                        <i data-lucide="arrow-left" class="w-5 h-5"></i>
                    </a>
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900">Payment Management</h1>
                        <p class="text-sm text-slate-500 mt-0.5">Review, approve, and manage subscription payments</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <button onclick="exportPayments()" class="px-4 py-2.5 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 transition inline-flex items-center gap-2 font-medium">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        Export
                    </button>
                    <button onclick="openCreateModal()" class="px-4 py-2.5 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition inline-flex items-center gap-2 font-medium shadow-lg shadow-blue-600/20">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Add Payment
                    </button>
                    <button onclick="refreshData()" class="p-2.5 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 transition">
                        <i data-lucide="refresh-cw" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-8">
            <div class="glass-card rounded-2xl shadow-sm border border-slate-200/50 p-5 hover:shadow-md transition">
                <div class="flex items-center gap-4">
                    <div class="bg-gradient-to-br from-emerald-400 to-emerald-600 p-3 rounded-xl shadow-lg shadow-emerald-500/30">
                        <i data-lucide="wallet" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium uppercase tracking-wide">Total Revenue</p>
                        <p class="text-2xl font-bold text-slate-900" id="total-revenue">N$ 0</p>
                    </div>
                </div>
            </div>
            <div class="glass-card rounded-2xl shadow-sm border border-slate-200/50 p-5 hover:shadow-md transition">
                <div class="flex items-center gap-4">
                    <div class="bg-gradient-to-br from-blue-400 to-blue-600 p-3 rounded-xl shadow-lg shadow-blue-500/30">
                        <i data-lucide="trending-up" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium uppercase tracking-wide">This Month</p>
                        <p class="text-2xl font-bold text-slate-900" id="monthly-revenue">N$ 0</p>
                    </div>
                </div>
            </div>
            <div class="glass-card rounded-2xl shadow-sm border border-slate-200/50 p-5 hover:shadow-md transition">
                <div class="flex items-center gap-4">
                    <div class="bg-gradient-to-br from-amber-400 to-orange-500 p-3 rounded-xl shadow-lg shadow-amber-500/30">
                        <i data-lucide="clock" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium uppercase tracking-wide">Pending</p>
                        <p class="text-2xl font-bold text-slate-900" id="pending-count">0</p>
                        <p class="text-xs text-slate-400" id="pending-amount"></p>
                    </div>
                </div>
            </div>
            <div class="glass-card rounded-2xl shadow-sm border border-slate-200/50 p-5 hover:shadow-md transition">
                <div class="flex items-center gap-4">
                    <div class="bg-gradient-to-br from-green-400 to-green-600 p-3 rounded-xl shadow-lg shadow-green-500/30">
                        <i data-lucide="check-circle" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium uppercase tracking-wide">Approved</p>
                        <p class="text-2xl font-bold text-slate-900" id="approved-count">0</p>
                    </div>
                </div>
            </div>
            <div class="glass-card rounded-2xl shadow-sm border border-slate-200/50 p-5 hover:shadow-md transition">
                <div class="flex items-center gap-4">
                    <div class="bg-gradient-to-br from-purple-400 to-purple-600 p-3 rounded-xl shadow-lg shadow-purple-500/30">
                        <i data-lucide="users" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium uppercase tracking-wide">Active Subs</p>
                        <p class="text-2xl font-bold text-slate-900" id="active-subs">0</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart Section -->
        <div class="glass-card rounded-2xl shadow-sm border border-slate-200/50 p-6 mb-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-900">Revenue Trend</h3>
                <select id="chartPeriod" onchange="updateChartPeriod()" class="px-3 py-2 border border-slate-200 rounded-lg text-sm font-medium">
                    <option value="6">Last 6 Months</option>
                    <option value="12">Last 12 Months</option>
                </select>
            </div>
            <div class="h-64">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>

        <!-- Payments Table -->
        <div class="glass-card rounded-2xl shadow-sm border border-slate-200/50 overflow-hidden">
            <!-- Tabs and Search -->
            <div class="border-b border-slate-200 p-4">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <nav class="flex gap-1 bg-slate-100 p-1 rounded-xl">
                        <button id="tab-pending" onclick="switchTab('pending')" class="tab-button px-4 py-2 text-sm font-bold rounded-lg bg-white text-blue-600 shadow-sm">
                            Pending <span id="pending-badge" class="ml-1 px-2 py-0.5 bg-amber-100 text-amber-700 rounded-full text-xs">0</span>
                        </button>
                        <button id="tab-approved" onclick="switchTab('approved')" class="tab-button px-4 py-2 text-sm font-medium rounded-lg text-slate-600 hover:bg-white/50">
                            Approved
                        </button>
                        <button id="tab-rejected" onclick="switchTab('rejected')" class="tab-button px-4 py-2 text-sm font-medium rounded-lg text-slate-600 hover:bg-white/50">
                            Rejected
                        </button>
                        <button id="tab-refunded" onclick="switchTab('refunded')" class="tab-button px-4 py-2 text-sm font-medium rounded-lg text-slate-600 hover:bg-white/50">
                            Refunded
                        </button>
                        <button id="tab-all" onclick="switchTab('all')" class="tab-button px-4 py-2 text-sm font-medium rounded-lg text-slate-600 hover:bg-white/50">
                            All
                        </button>
                    </nav>
                    <div class="relative">
                        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" id="searchInput" onkeyup="filterPayments()" placeholder="Search payments..." 
                               class="pl-10 pr-4 py-2.5 border border-slate-200 rounded-xl text-sm w-full md:w-72 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">User</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Plan</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Method</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Reference</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">POP</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-4 text-right text-xs font-bold text-slate-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" id="payments-table">
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-slate-500">
                                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto mb-3"></div>
                                Loading payments...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div class="border-t border-slate-200 px-6 py-4 flex items-center justify-between bg-slate-50/50">
                <p class="text-sm text-slate-600" id="pagination-info">Showing 0 payments</p>
                <div class="flex gap-2" id="pagination-controls"></div>
            </div>
        </div>
    </div>
    
    <!-- POP Viewer Modal -->
    <div id="pop-modal" class="hidden fixed inset-0 bg-black/80 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden shadow-2xl">
            <div class="flex justify-between items-center p-5 border-b border-slate-200">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Proof of Payment</h3>
                    <p class="text-sm text-slate-500" id="pop-user-info"></p>
                </div>
                <button onclick="closePopModal()" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition">
                    <i data-lucide="x" class="w-6 h-6"></i>
                </button>
            </div>
            <div class="p-6 overflow-auto max-h-[70vh] bg-slate-50" id="pop-content">
                <!-- Content will be loaded here -->
            </div>
            <div class="p-4 border-t border-slate-200 flex justify-end gap-3" id="pop-actions"></div>
        </div>
    </div>

    <!-- Rejection Modal -->
    <div id="reject-modal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-slate-900">Reject Payment</h3>
                <button onclick="closeRejectModal()" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            
            <div class="mb-6">
                <p class="text-slate-600 text-sm mb-4">Please provide a reason for rejection. The user will be notified via email and can re-upload their proof of payment.</p>
                <label class="block text-sm font-medium text-slate-700 mb-2">Rejection Reason <span class="text-red-500">*</span></label>
                <textarea id="rejectionReason" rows="3" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-red-500 focus:border-red-500 transition resize-none" placeholder="e.g., Payment proof is unclear, amount does not match..."></textarea>
            </div>
            
            <div class="flex gap-3">
                <button onclick="closeRejectModal()" class="flex-1 py-3 bg-slate-100 text-slate-700 font-medium rounded-xl hover:bg-slate-200 transition">Cancel</button>
                <button onclick="confirmReject()" class="flex-1 py-3 bg-red-600 text-white font-bold rounded-xl hover:bg-red-700 transition shadow-lg shadow-red-600/20">Reject Payment</button>
            </div>
        </div>
    </div>
    
    <!-- Create/Edit Payment Modal -->
    <div id="create-modal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl max-h-[90vh] overflow-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold text-slate-900" id="modal-title">Add Payment Record</h3>
                <button onclick="closeCreateModal()" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            
            <form id="payment-form" class="space-y-5">
                <input type="hidden" id="edit-payment-id" value="">
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">User Email <span class="text-red-500">*</span></label>
                    <input type="email" id="form-user-email" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" placeholder="user@example.com">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Plan Type <span class="text-red-500">*</span></label>
                        <select id="form-plan-type" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                            <option value="standard">Standard (N$100)</option>
                            <option value="premium">Premium (N$200)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Amount (N$) <span class="text-red-500">*</span></label>
                        <input type="number" id="form-amount" required min="0" step="0.01" class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" placeholder="100.00">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Payment Method <span class="text-red-500">*</span></label>
                    <select id="form-method" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="FNB eWallet">FNB eWallet</option>
                        <option value="Bank Windhoek EasyWallet">Bank Windhoek EasyWallet</option>
                        <option value="Standard Bank BlueVoucher">Standard Bank BlueVoucher</option>
                        <option value="Nedbank Money">Nedbank Money</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Transaction Reference</label>
                    <input type="text" id="form-reference" class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" placeholder="e.g., TXN123456789">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Status</label>
                    <select id="form-status" class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="refunded">Refunded</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Admin Notes</label>
                    <textarea id="form-notes" rows="2" class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition resize-none" placeholder="Optional notes..."></textarea>
                </div>
                
                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeCreateModal()" class="flex-1 py-3 bg-slate-100 text-slate-700 font-medium rounded-xl hover:bg-slate-200 transition">Cancel</button>
                    <button type="submit" class="flex-1 py-3 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 transition shadow-lg shadow-blue-600/20">
                        <span id="form-submit-text">Save Payment</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Refund Modal -->
    <div id="refund-modal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-slate-900">Process Refund</h3>
                <button onclick="closeRefundModal()" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            
            <div class="mb-6">
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4">
                    <p class="text-amber-800 text-sm font-medium">This will downgrade the user to free plan and mark the payment as refunded.</p>
                </div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Refund Reason <span class="text-red-500">*</span></label>
                <textarea id="refundReason" rows="3" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition resize-none" placeholder="e.g., Customer requested cancellation..."></textarea>
            </div>
            
            <div class="flex gap-3">
                <button onclick="closeRefundModal()" class="flex-1 py-3 bg-slate-100 text-slate-700 font-medium rounded-xl hover:bg-slate-200 transition">Cancel</button>
                <button onclick="confirmRefund()" class="flex-1 py-3 bg-amber-600 text-white font-bold rounded-xl hover:bg-amber-700 transition shadow-lg shadow-amber-600/20">Process Refund</button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    const BASE_PATH = '<?= BASE_PATH ?>';
    let currentTab = 'pending';
    let revenueChart = null;
    let pendingRejectPaymentId = null;
    let pendingRefundPaymentId = null;
    let allPayments = [];
    let currentPage = 1;
    const perPage = 20;

    document.addEventListener('DOMContentLoaded', function() {
        lucide.createIcons();
        refreshData();
        
        // Form handlers
        document.getElementById('payment-form').addEventListener('submit', handleFormSubmit);
        document.getElementById('form-plan-type').addEventListener('change', function() {
            const amounts = { 'standard': 100, 'premium': 200 };
            document.getElementById('form-amount').value = amounts[this.value] || 100;
        });
    });

    function refreshData() {
        loadRevenue();
        loadPayments(currentTab);
    }

    async function loadRevenue() {
        try {
            const response = await fetch(`${BASE_PATH}/api/admin/revenue.php`);
            if (!response.ok) return;
            const result = await response.json();
            
            if (result.success) {
                document.getElementById('total-revenue').textContent = 'N$ ' + (result.data.total_revenue || 0).toLocaleString();
                document.getElementById('monthly-revenue').textContent = 'N$ ' + (result.data.monthly_revenue || 0).toLocaleString();
                document.getElementById('pending-count').textContent = result.data.pending_count || 0;
                document.getElementById('pending-badge').textContent = result.data.pending_count || 0;
                document.getElementById('pending-amount').textContent = 'N$ ' + (result.data.pending_amount || 0).toLocaleString();
                document.getElementById('approved-count').textContent = result.data.approved_count || 0;
                document.getElementById('active-subs').textContent = result.data.active_subscriptions || 0;

                if (result.data.monthly_trend) {
                    updateChart(result.data.monthly_trend);
                }
            }
        } catch (error) {
            console.error('Error loading revenue:', error);
        }
    }

    function updateChart(trendData) {
        const ctx = document.getElementById('revenueChart');
        if (!ctx) return;
        
        const labels = trendData.map(item => item.month);
        const data = trendData.map(item => item.revenue);

        if (revenueChart) revenueChart.destroy();

        revenueChart = new Chart(ctx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Revenue (N$)',
                    data: data,
                    backgroundColor: 'rgba(59, 130, 246, 0.8)',
                    borderColor: 'rgb(59, 130, 246)',
                    borderWidth: 1,
                    borderRadius: 8,
                    barThickness: 32
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    async function loadPayments(status = 'pending') {
        const tbody = document.getElementById('payments-table');
        tbody.innerHTML = `
            <tr>
                <td colspan="9" class="px-6 py-12 text-center text-slate-500">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto mb-3"></div>
                    Loading payments...
                </td>
            </tr>
        `;
        
        try {
            const response = await fetch(`${BASE_PATH}/api/admin/payments.php?status=${status}`);
            
            if (!response.ok) {
                throw new Error('Server error: ' + response.status);
            }
            
            const result = await response.json();
            
            if (result.success && result.data) {
                allPayments = result.data;
                renderPaymentsTable();
            } else {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center text-slate-500">
                            <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                            <p class="text-lg font-medium">No ${status === 'all' ? '' : status} payments found</p>
                        </td>
                    </tr>
                `;
                lucide.createIcons();
            }
        } catch (error) {
            console.error('Error loading payments:', error);
            tbody.innerHTML = `
                <tr><td colspan="9" class="px-6 py-12 text-center text-red-500">
                    <i data-lucide="alert-circle" class="w-12 h-12 mx-auto mb-3 text-red-300"></i>
                    Error loading payments. Please refresh the page.
                </td></tr>
            `;
            lucide.createIcons();
        }
    }
    
    function renderPaymentsTable() {
        const tbody = document.getElementById('payments-table');
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();
        
        let filtered = allPayments;
        if (searchTerm) {
            filtered = allPayments.filter(p => 
                (p.user_name || '').toLowerCase().includes(searchTerm) ||
                (p.user_email || '').toLowerCase().includes(searchTerm) ||
                (p.transaction_reference || '').toLowerCase().includes(searchTerm)
            );
        }
        
        const totalPages = Math.ceil(filtered.length / perPage);
        const start = (currentPage - 1) * perPage;
        const paginated = filtered.slice(start, start + perPage);
        
        document.getElementById('pagination-info').textContent = `Showing ${start + 1}-${Math.min(start + perPage, filtered.length)} of ${filtered.length} payments`;
        
        if (paginated.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="9" class="px-6 py-12 text-center text-slate-500">
                        <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                        <p class="text-lg font-medium">No payments found</p>
                    </td>
                </tr>
            `;
            lucide.createIcons();
            return;
        }
        
        tbody.innerHTML = paginated.map(payment => {
            const statusConfig = {
                'pending': { bg: 'bg-amber-100', text: 'text-amber-800', icon: 'clock', label: 'Pending' },
                'approved': { bg: 'bg-emerald-100', text: 'text-emerald-800', icon: 'check-circle', label: 'Approved' },
                'rejected': { bg: 'bg-red-100', text: 'text-red-800', icon: 'x-circle', label: 'Rejected' },
                'refunded': { bg: 'bg-purple-100', text: 'text-purple-800', icon: 'rotate-ccw', label: 'Refunded' }
            };
            const sc = statusConfig[payment.status] || statusConfig['pending'];
            
            const planConfig = {
                'premium': { bg: 'bg-gradient-to-r from-amber-100 to-orange-100', text: 'text-amber-800', label: 'Premium' },
                'standard': { bg: 'bg-blue-100', text: 'text-blue-800', label: 'Standard' },
                'free': { bg: 'bg-slate-100', text: 'text-slate-600', label: 'Free' }
            };
            const pc = planConfig[payment.plan_type] || planConfig['standard'];
            
            let actions = '';
            if (payment.status === 'pending') {
                actions = `
                    <div class="flex items-center justify-end gap-1">
                        <button onclick="approvePayment(${payment.id}, '${escapeHtml(payment.user_name || 'User')}')" 
                                class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition" title="Approve">
                            <i data-lucide="check" class="w-4 h-4"></i>
                        </button>
                        <button onclick="openRejectModal(${payment.id})" 
                                class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition" title="Reject">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                        <button onclick="editPayment(${payment.id})" 
                                class="p-2 text-slate-600 hover:bg-slate-100 rounded-lg transition" title="Edit">
                            <i data-lucide="edit-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                `;
            } else if (payment.status === 'approved') {
                actions = `
                    <div class="flex items-center justify-end gap-1">
                        <button onclick="openRefundModal(${payment.id})" 
                                class="p-2 text-amber-600 hover:bg-amber-50 rounded-lg transition" title="Refund">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        </button>
                        <button onclick="editPayment(${payment.id})" 
                                class="p-2 text-slate-600 hover:bg-slate-100 rounded-lg transition" title="Edit">
                            <i data-lucide="edit-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                `;
            } else if (payment.status === 'rejected') {
                actions = `
                    <div class="flex items-center justify-end gap-1">
                        <button onclick="approvePayment(${payment.id}, '${escapeHtml(payment.user_name || 'User')}')" 
                                class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition" title="Re-approve">
                            <i data-lucide="check" class="w-4 h-4"></i>
                        </button>
                        <button onclick="deletePayment(${payment.id})" 
                                class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition" title="Delete">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                `;
            } else {
                actions = `
                    <button onclick="deletePayment(${payment.id})" 
                            class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition" title="Delete">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                `;
            }
            
            const popCell = payment.proof_url && payment.proof_url !== 'whatsapp_pending' ? 
                `<button onclick="viewProof('${escapeHtml(payment.proof_url)}', '${escapeHtml(payment.user_name || '')}', ${payment.id}, '${payment.status}')" 
                         class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-blue-50 text-blue-700 text-xs font-medium rounded-lg hover:bg-blue-100 transition">
                    <i data-lucide="eye" class="w-3.5 h-3.5"></i> View
                </button>` : 
                '<span class="text-slate-400 text-xs">No POP</span>';
            
            return `
                <tr class="hover:bg-slate-50/80 transition-colors">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center font-bold text-slate-600">
                                ${(payment.user_name || 'U')[0].toUpperCase()}
                            </div>
                            <div>
                                <p class="font-semibold text-slate-900">${escapeHtml(payment.user_name || 'Unknown')}</p>
                                <p class="text-xs text-slate-500">${escapeHtml(payment.user_email || '')}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-2.5 py-1 ${pc.bg} ${pc.text} text-xs font-bold rounded-full">${pc.label}</span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="font-bold text-slate-900">N$ ${parseFloat(payment.amount || 0).toLocaleString()}</span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="text-sm text-slate-600">${escapeHtml(payment.payment_method || 'Bank Transfer')}</span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="text-sm font-mono text-slate-600 bg-slate-100 px-2 py-1 rounded">${escapeHtml(payment.transaction_reference || payment.reference || 'N/A')}</span>
                    </td>
                    <td class="px-6 py-4">${popCell}</td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 ${sc.bg} ${sc.text} text-xs font-bold rounded-full">
                            <i data-lucide="${sc.icon}" class="w-3 h-3"></i>
                            ${sc.label}
                        </span>
                        ${payment.admin_notes && payment.status === 'rejected' ? `
                            <p class="text-xs text-slate-500 mt-1 max-w-[150px] truncate" title="${escapeHtml(payment.admin_notes)}">
                                ${escapeHtml(payment.admin_notes)}
                            </p>
                        ` : ''}
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-500">
                        ${payment.created_at ? new Date(payment.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '-'}
                    </td>
                    <td class="px-6 py-4">${actions}</td>
                </tr>
            `;
        }).join('');
        
        lucide.createIcons();
        renderPagination(totalPages);
    }
    
    function renderPagination(totalPages) {
        const controls = document.getElementById('pagination-controls');
        if (totalPages <= 1) {
            controls.innerHTML = '';
            return;
        }
        
        let html = '';
        if (currentPage > 1) {
            html += `<button onclick="goToPage(${currentPage - 1})" class="px-3 py-1.5 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 transition text-sm font-medium">Prev</button>`;
        }
        
        for (let i = Math.max(1, currentPage - 2); i <= Math.min(totalPages, currentPage + 2); i++) {
            html += `<button onclick="goToPage(${i})" class="px-3 py-1.5 ${i === currentPage ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'} rounded-lg transition text-sm font-medium">${i}</button>`;
        }
        
        if (currentPage < totalPages) {
            html += `<button onclick="goToPage(${currentPage + 1})" class="px-3 py-1.5 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 transition text-sm font-medium">Next</button>`;
        }
        
        controls.innerHTML = html;
    }
    
    function goToPage(page) {
        currentPage = page;
        renderPaymentsTable();
    }
    
    function filterPayments() {
        currentPage = 1;
        renderPaymentsTable();
    }
    
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function switchTab(tab) {
        currentTab = tab;
        currentPage = 1;
        
        document.querySelectorAll('.tab-button').forEach(btn => {
            btn.classList.remove('bg-white', 'text-blue-600', 'shadow-sm', 'font-bold');
            btn.classList.add('text-slate-600', 'font-medium');
        });
        const activeBtn = document.getElementById(`tab-${tab}`);
        activeBtn.classList.remove('text-slate-600', 'font-medium');
        activeBtn.classList.add('bg-white', 'text-blue-600', 'shadow-sm', 'font-bold');
        
        loadPayments(tab);
    }

    function viewProof(url, userName, paymentId, status) {
        const content = document.getElementById('pop-content');
        const userInfo = document.getElementById('pop-user-info');
        const actions = document.getElementById('pop-actions');
        
        userInfo.textContent = userName ? `Payment from ${userName}` : '';
        
        const fullUrl = url.startsWith('http') || url.startsWith('/') ? url : `${BASE_PATH}/${url}`;
        
        if (url.toLowerCase().endsWith('.pdf')) {
            content.innerHTML = `<iframe src="${fullUrl}" class="w-full h-[60vh] rounded-lg" frameborder="0"></iframe>`;
        } else {
            content.innerHTML = `
                <div class="flex items-center justify-center">
                    <img src="${fullUrl}" alt="Proof of Payment" class="max-w-full max-h-[60vh] rounded-lg shadow-lg" 
                         onerror="this.parentElement.innerHTML='<div class=\\'text-red-500 text-center py-12\\'><i data-lucide=\\'image-off\\' class=\\'w-16 h-16 mx-auto mb-4 text-slate-300\\'></i><p>Failed to load image</p></div>'">
                </div>
            `;
        }
        
        // Add action buttons if pending
        if (status === 'pending') {
            actions.innerHTML = `
                <button onclick="closePopModal(); openRejectModal(${paymentId})" class="px-4 py-2.5 bg-red-100 text-red-700 font-medium rounded-xl hover:bg-red-200 transition">Reject</button>
                <button onclick="closePopModal(); approvePayment(${paymentId}, '${escapeHtml(userName)}')" class="px-4 py-2.5 bg-emerald-600 text-white font-bold rounded-xl hover:bg-emerald-700 transition shadow-lg shadow-emerald-600/20">Approve</button>
            `;
        } else {
            actions.innerHTML = `
                <button onclick="closePopModal()" class="px-4 py-2.5 bg-slate-100 text-slate-700 font-medium rounded-xl hover:bg-slate-200 transition">Close</button>
            `;
        }
        
        document.getElementById('pop-modal').classList.remove('hidden');
        lucide.createIcons();
    }

    function closePopModal() {
        document.getElementById('pop-modal').classList.add('hidden');
    }

    async function approvePayment(paymentId, userName) {
        if (!confirm(`Approve payment and activate subscription for ${userName}?`)) return;
        
        try {
            const response = await fetch(`${BASE_PATH}/api/admin/approve_payment.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payment_id: paymentId, action: 'approve' })
            });
            
            const text = await response.text();
            let result;
            
            try {
                result = JSON.parse(text);
            } catch (e) {
                console.error('Invalid JSON response:', text.substring(0, 500));
                throw new Error('Server returned invalid response. Please try again.');
            }
            
            if (result.success) {
                showToast('success', 'Payment Approved!', `${userName}'s subscription is now active.`);
                refreshData();
            } else {
                showToast('error', 'Error', result.message || 'Failed to approve payment');
            }
        } catch (error) {
            console.error('Approve payment error:', error);
            showToast('error', 'Error', error.message || 'Failed to approve payment. Please try again.');
        }
    }

    function openRejectModal(paymentId) {
        pendingRejectPaymentId = paymentId;
        document.getElementById('rejectionReason').value = '';
        document.getElementById('reject-modal').classList.remove('hidden');
        lucide.createIcons();
    }

    function closeRejectModal() {
        document.getElementById('reject-modal').classList.add('hidden');
        pendingRejectPaymentId = null;
    }

    async function confirmReject() {
        const reason = document.getElementById('rejectionReason').value.trim();
        if (!reason) {
            showToast('error', 'Error', 'Please provide a rejection reason');
            return;
        }
        
        try {
            const response = await fetch(`${BASE_PATH}/api/admin/approve_payment.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payment_id: pendingRejectPaymentId, action: 'reject', admin_notes: reason })
            });
            
            const text = await response.text();
            let result;
            
            try {
                result = JSON.parse(text);
            } catch (e) {
                console.error('Invalid JSON response:', text.substring(0, 500));
                throw new Error('Server returned invalid response. Please try again.');
            }
            
            if (result.success) {
                showToast('success', 'Payment Rejected', 'User has been notified and can re-upload.');
                closeRejectModal();
                refreshData();
            } else {
                showToast('error', 'Error', result.message || 'Failed to reject payment');
            }
        } catch (error) {
            console.error('Reject payment error:', error);
            showToast('error', 'Error', error.message || 'Failed to reject payment. Please try again.');
        }
    }
    
    // Create/Edit functions
    function openCreateModal() {
        document.getElementById('modal-title').textContent = 'Add Payment Record';
        document.getElementById('form-submit-text').textContent = 'Save Payment';
        document.getElementById('edit-payment-id').value = '';
        document.getElementById('payment-form').reset();
        document.getElementById('create-modal').classList.remove('hidden');
        lucide.createIcons();
    }
    
    function closeCreateModal() {
        document.getElementById('create-modal').classList.add('hidden');
    }
    
    function editPayment(paymentId) {
        const payment = allPayments.find(p => p.id === paymentId);
        if (!payment) return;
        
        document.getElementById('modal-title').textContent = 'Edit Payment';
        document.getElementById('form-submit-text').textContent = 'Update Payment';
        document.getElementById('edit-payment-id').value = paymentId;
        document.getElementById('form-user-email').value = payment.user_email || '';
        document.getElementById('form-plan-type').value = payment.plan_type || 'standard';
        document.getElementById('form-amount').value = payment.amount || '';
        document.getElementById('form-method').value = payment.payment_method || 'Bank Transfer';
        document.getElementById('form-reference').value = payment.transaction_reference || '';
        document.getElementById('form-status').value = payment.status || 'pending';
        document.getElementById('form-notes').value = payment.admin_notes || '';
        
        document.getElementById('create-modal').classList.remove('hidden');
        lucide.createIcons();
    }
    
    async function handleFormSubmit(e) {
        e.preventDefault();
        
        const paymentId = document.getElementById('edit-payment-id').value;
        const isEdit = !!paymentId;
        
        const data = {
            user_email: document.getElementById('form-user-email').value,
            plan_type: document.getElementById('form-plan-type').value,
            amount: document.getElementById('form-amount').value,
            payment_method: document.getElementById('form-method').value,
            transaction_reference: document.getElementById('form-reference').value,
            status: document.getElementById('form-status').value,
            admin_notes: document.getElementById('form-notes').value
        };
        
        if (isEdit) {
            data.payment_id = paymentId;
        }
        
        try {
            const url = isEdit 
                ? `${BASE_PATH}/api/admin/payments/update.php`
                : `${BASE_PATH}/api/admin/payments/create.php`;
                
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            
            const result = await response.json();
            
            if (result.success) {
                showToast('success', isEdit ? 'Payment Updated' : 'Payment Created', result.message || 'Operation successful');
                closeCreateModal();
                refreshData();
            } else {
                showToast('error', 'Error', result.message || 'Operation failed');
            }
        } catch (error) {
            console.error('Form submit error:', error);
            showToast('error', 'Error', 'Failed to save. Please try again.');
        }
    }
    
    async function deletePayment(paymentId) {
        if (!confirm('Are you sure you want to delete this payment record? This action cannot be undone.')) return;
        
        try {
            const response = await fetch(`${BASE_PATH}/api/admin/payments/delete.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payment_id: paymentId })
            });
            
            const result = await response.json();
            
            if (result.success) {
                showToast('success', 'Payment Deleted', 'The payment record has been removed.');
                refreshData();
            } else {
                showToast('error', 'Error', result.message || 'Failed to delete');
            }
        } catch (error) {
            console.error('Delete error:', error);
            showToast('error', 'Error', 'Failed to delete. Please try again.');
        }
    }
    
    // Refund functions
    function openRefundModal(paymentId) {
        pendingRefundPaymentId = paymentId;
        document.getElementById('refundReason').value = '';
        document.getElementById('refund-modal').classList.remove('hidden');
        lucide.createIcons();
    }
    
    function closeRefundModal() {
        document.getElementById('refund-modal').classList.add('hidden');
        pendingRefundPaymentId = null;
    }
    
    async function confirmRefund() {
        const reason = document.getElementById('refundReason').value.trim();
        if (!reason) {
            showToast('error', 'Error', 'Please provide a refund reason');
            return;
        }
        
        try {
            const response = await fetch(`${BASE_PATH}/api/admin/payments/refund.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payment_id: pendingRefundPaymentId, reason: reason })
            });
            
            const result = await response.json();
            
            if (result.success) {
                showToast('success', 'Refund Processed', 'User has been downgraded to free plan.');
                closeRefundModal();
                refreshData();
            } else {
                showToast('error', 'Error', result.message || 'Failed to process refund');
            }
        } catch (error) {
            console.error('Refund error:', error);
            showToast('error', 'Error', 'Failed to process refund. Please try again.');
        }
    }
    
    async function exportPayments() {
        try {
            window.location.href = `${BASE_PATH}/api/admin/payments/export.php?status=${currentTab}`;
        } catch (error) {
            showToast('error', 'Error', 'Failed to export payments');
        }
    }

    function showToast(type, title, message) {
        const toast = document.createElement('div');
        const bgColor = type === 'success' ? 'bg-emerald-600' : 'bg-red-600';
        toast.className = `fixed bottom-4 right-4 z-[60] px-6 py-4 rounded-2xl shadow-2xl ${bgColor} text-white max-w-sm animate-[slideIn_0.3s_ease-out]`;
        toast.innerHTML = `
            <div class="flex items-start gap-3">
                <i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-5 h-5 mt-0.5 flex-shrink-0"></i>
                <div>
                    <p class="font-bold">${title}</p>
                    <p class="text-sm opacity-90">${message}</p>
                </div>
            </div>
        `;
        document.body.appendChild(toast);
        lucide.createIcons();
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            toast.style.transition = 'all 0.3s ease-out';
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }
    </script>
    
    <style>
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    </style>
</div>

</body>
</html>
