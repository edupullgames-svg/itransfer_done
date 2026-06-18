<?php
$pageTitle = 'Transfer Statistics - Admin';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EscrowService.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !in_array($_SESSION['user_role'], ['admin', 'super_admin'])) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$escrowService = new EscrowService();
$stats = $escrowService->getStatistics();

require_once __DIR__ . '/../layouts/admin.php';
?>

<div class="p-6 bg-gradient-to-br from-slate-50 to-indigo-50 min-h-screen">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Transfer Statistics</h1>
        <p class="text-gray-600 mt-1">Platform performance and successful transfer metrics</p>
    </div>

    <!-- Main KPIs -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-gradient-to-br from-green-500 to-emerald-600 rounded-2xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-white/20 backdrop-blur rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="text-4xl font-bold" id="stat-successful"><?= $stats['successful_transfers'] ?? 0 ?></div>
            <div class="text-white/80 mt-1">Successful Transfers</div>
        </div>

        <div class="bg-gradient-to-br from-blue-500 to-indigo-600 rounded-2xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-white/20 backdrop-blur rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            <div class="text-4xl font-bold" id="stat-matches"><?= $stats['total_matches'] ?? 0 ?></div>
            <div class="text-white/80 mt-1">Total Matches Made</div>
        </div>

        <div class="bg-gradient-to-br from-purple-500 to-pink-600 rounded-2xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-white/20 backdrop-blur rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="text-4xl font-bold">N$<?= number_format($stats['total_volume'] ?? 0) ?></div>
            <div class="text-white/80 mt-1">Total Transaction Volume</div>
        </div>

        <div class="bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-white/20 backdrop-blur rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                </div>
            </div>
            <div class="text-4xl font-bold">N$<?= number_format($stats['platform_revenue'] ?? 0) ?></div>
            <div class="text-white/80 mt-1">Platform Revenue (10% fee)</div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Monthly Transfers Chart -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-6">Monthly Successful Transfers</h3>
            <div class="h-64" id="monthly-chart">
                <canvas id="monthlyTransfersChart"></canvas>
            </div>
        </div>

        <!-- Transfer Status Breakdown -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-6">Offer Status Breakdown</h3>
            <div class="h-64" id="status-chart">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Detailed Stats -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Conversion Funnel -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-6">Conversion Funnel</h3>
            <div class="space-y-4">
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-gray-600">Total Matches</span>
                        <span class="font-semibold"><?= $stats['total_matches'] ?? 0 ?></span>
                    </div>
                    <div class="h-3 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-blue-500 rounded-full" style="width: 100%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-gray-600">Offers Made</span>
                        <span class="font-semibold"><?= $stats['total_offers'] ?? 0 ?></span>
                    </div>
                    <div class="h-3 bg-gray-100 rounded-full overflow-hidden">
                        <?php $offerPct = ($stats['total_matches'] ?? 1) > 0 ? (($stats['total_offers'] ?? 0) / ($stats['total_matches'] ?? 1)) * 100 : 0; ?>
                        <div class="h-full bg-indigo-500 rounded-full" style="width: <?= min(100, $offerPct) ?>%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-gray-600">Payments Verified</span>
                        <span class="font-semibold"><?= $stats['payments_verified'] ?? 0 ?></span>
                    </div>
                    <div class="h-3 bg-gray-100 rounded-full overflow-hidden">
                        <?php $payPct = ($stats['total_offers'] ?? 1) > 0 ? (($stats['payments_verified'] ?? 0) / ($stats['total_offers'] ?? 1)) * 100 : 0; ?>
                        <div class="h-full bg-purple-500 rounded-full" style="width: <?= min(100, $payPct) ?>%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-gray-600">Transfers Complete</span>
                        <span class="font-semibold"><?= $stats['successful_transfers'] ?? 0 ?></span>
                    </div>
                    <div class="h-3 bg-gray-100 rounded-full overflow-hidden">
                        <?php $completePct = ($stats['payments_verified'] ?? 1) > 0 ? (($stats['successful_transfers'] ?? 0) / ($stats['payments_verified'] ?? 1)) * 100 : 0; ?>
                        <div class="h-full bg-green-500 rounded-full" style="width: <?= min(100, $completePct) ?>%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Regions -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-6">Top Regions by Transfers</h3>
            <div class="space-y-3" id="top-regions">
                <div class="text-center text-gray-400 py-8">Loading...</div>
            </div>
        </div>

        <!-- Recent Completions -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-6">Recent Successful Transfers</h3>
            <div class="space-y-3" id="recent-completions">
                <div class="text-center text-gray-400 py-8">Loading...</div>
            </div>
        </div>
    </div>

    <!-- Pending Actions -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-6">Pending Actions Required</h3>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                <div class="text-3xl font-bold text-amber-600"><?= $stats['pending_verification'] ?? 0 ?></div>
                <div class="text-sm text-amber-700 mt-1">POPs to Verify</div>
                <a href="<?= BASE_PATH ?>/admin/escrow?filter=pop_uploaded" class="text-xs text-amber-600 hover:underline mt-2 inline-block">View all →</a>
            </div>
            <div class="bg-purple-50 border border-purple-200 rounded-xl p-4">
                <div class="text-3xl font-bold text-purple-600"><?= $stats['pending_documents'] ?? 0 ?></div>
                <div class="text-sm text-purple-700 mt-1">Documents to Review</div>
                <a href="<?= BASE_PATH ?>/admin/escrow?filter=documents_pending" class="text-xs text-purple-600 hover:underline mt-2 inline-block">View all →</a>
            </div>
            <div class="bg-teal-50 border border-teal-200 rounded-xl p-4">
                <div class="text-3xl font-bold text-teal-600"><?= $stats['ready_for_payout'] ?? 0 ?></div>
                <div class="text-sm text-teal-700 mt-1">Ready for Payout</div>
                <a href="<?= BASE_PATH ?>/admin/escrow?filter=transfer_complete" class="text-xs text-teal-600 hover:underline mt-2 inline-block">View all →</a>
            </div>
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
                <div class="text-3xl font-bold text-blue-600">N$<?= number_format($stats['funds_on_hold'] ?? 0) ?></div>
                <div class="text-sm text-blue-700 mt-1">Funds on Hold</div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const BASE_PATH = '<?= BASE_PATH ?>';

// Monthly Transfers Chart
const monthlyCtx = document.getElementById('monthlyTransfersChart').getContext('2d');
new Chart(monthlyCtx, {
    type: 'bar',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        datasets: [{
            label: 'Successful Transfers',
            data: <?= json_encode($stats['monthly_transfers'] ?? array_fill(0, 12, 0)) ?>,
            backgroundColor: 'rgba(34, 197, 94, 0.8)',
            borderRadius: 8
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

// Status Breakdown Chart
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: ['Completed', 'In Progress', 'Pending POP', 'Awaiting Docs', 'Cancelled'],
        datasets: [{
            data: [
                <?= $stats['successful_transfers'] ?? 0 ?>,
                <?= $stats['in_progress'] ?? 0 ?>,
                <?= $stats['pending_pop'] ?? 0 ?>,
                <?= $stats['pending_documents'] ?? 0 ?>,
                <?= $stats['cancelled'] ?? 0 ?>
            ],
            backgroundColor: ['#22c55e', '#3b82f6', '#f59e0b', '#8b5cf6', '#ef4444'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});

// Load top regions
async function loadTopRegions() {
    try {
        const response = await fetch(`${BASE_PATH}/api/escrow/statistics.php?type=regions`);
        const data = await response.json();
        
        if (data.success && data.regions) {
            const container = document.getElementById('top-regions');
            container.innerHTML = data.regions.slice(0, 5).map((r, i) => `
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div class="flex items-center gap-3">
                        <span class="w-6 h-6 rounded-full bg-blue-100 text-blue-600 text-xs flex items-center justify-center font-semibold">${i + 1}</span>
                        <span class="font-medium">${r.region_name}</span>
                    </div>
                    <span class="text-sm text-gray-600">${r.count} transfers</span>
                </div>
            `).join('') || '<div class="text-center text-gray-400 py-4">No data yet</div>';
        }
    } catch (error) {
        console.error('Error:', error);
    }
}

// Load recent completions
async function loadRecentCompletions() {
    try {
        const response = await fetch(`${BASE_PATH}/api/escrow/statistics.php?type=recent`);
        const data = await response.json();
        
        if (data.success && data.completions) {
            const container = document.getElementById('recent-completions');
            container.innerHTML = data.completions.slice(0, 5).map(c => `
                <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                    <div>
                        <div class="font-medium text-sm">${c.payer_name} ↔ ${c.payee_name}</div>
                        <div class="text-xs text-gray-500">${new Date(c.completed_at).toLocaleDateString()}</div>
                    </div>
                    <span class="text-sm font-semibold text-green-600">N$${parseFloat(c.amount).toLocaleString()}</span>
                </div>
            `).join('') || '<div class="text-center text-gray-400 py-4">No completions yet</div>';
        }
    } catch (error) {
        console.error('Error:', error);
    }
}

loadTopRegions();
loadRecentCompletions();
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
