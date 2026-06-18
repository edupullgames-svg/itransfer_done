<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdvertService.php';

// Ensure sales admin access
if (!Auth::check() || !in_array(Auth::user()['role'], ['sales_admin', 'admin', 'super_admin'])) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$advertService = new AdvertService($pdo);

// Get initial stats
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM adverts WHERE status = 'active'");
    $activeAdverts = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM adverts WHERE status = 'pending'");
    $pendingAdverts = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COALESCE(SUM(impressions), 0) FROM adverts");
    $totalImpressions = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COALESCE(SUM(price), 0) FROM adverts WHERE status = 'active'");
    $totalRevenue = $stmt->fetchColumn();
    
    // Escrow stats
    $pendingPops = 0;
    $fundsOnHold = 0;
    $pendingPayouts = 0;
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status = 'pop_uploaded'");
        $pendingPops = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM escrow_offers WHERE status IN ('payment_verified', 'documents_pending', 'documents_verified')");
        $fundsOnHold = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status = 'ready_for_payout'");
        $pendingPayouts = $stmt->fetchColumn();
    } catch (PDOException $e) {
        // Tables might not exist yet
    }
} catch (PDOException $e) {
    $activeAdverts = $pendingAdverts = $totalImpressions = $totalRevenue = 0;
}

$pageTitle = "Sales Dashboard";
ob_start();
?>

<div class="mb-8">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Sales Dashboard</h1>
            <p class="text-slate-500">Welcome back, <?= htmlspecialchars(Auth::user()['name']) ?></p>
        </div>
        <div class="flex items-center gap-2">
            <span class="flex items-center gap-2 text-sm text-green-600 bg-green-50 px-3 py-1.5 rounded-full">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-green-500"></span>
                </span>
                Real-time
            </span>
            <span id="last-updated" class="text-xs text-slate-400"></span>
        </div>
    </div>
</div>

<!-- Primary Stats Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Revenue -->
    <div class="bg-gradient-to-br from-emerald-500 to-emerald-600 p-6 rounded-xl shadow-lg text-white">
        <div class="flex items-center justify-between mb-4">
            <div class="bg-white/20 p-2 rounded-lg backdrop-blur-sm">
                <i data-lucide="dollar-sign" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium bg-white/20 px-2 py-1 rounded-full backdrop-blur-sm">This Month</span>
        </div>
        <h3 class="text-white/80 text-sm font-medium">Total Revenue</h3>
        <p class="text-3xl font-bold mt-1" id="stat-revenue">N$ <?= number_format($totalRevenue, 2) ?></p>
    </div>

    <!-- Active Adverts -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
        <div class="flex items-center justify-between mb-4">
            <div class="bg-blue-100 p-2 rounded-lg">
                <i data-lucide="megaphone" class="w-6 h-6 text-blue-600"></i>
            </div>
            <span class="text-xs font-medium text-blue-600 bg-blue-50 px-2 py-1 rounded-full">Live</span>
        </div>
        <h3 class="text-slate-500 text-sm font-medium">Active Adverts</h3>
        <p class="text-2xl font-bold text-slate-900 mt-1" id="stat-active-adverts"><?= number_format($activeAdverts) ?></p>
    </div>

    <!-- Pending Adverts -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
        <div class="flex items-center justify-between mb-4">
            <div class="bg-amber-100 p-2 rounded-lg">
                <i data-lucide="clock" class="w-6 h-6 text-amber-600"></i>
            </div>
            <?php if ($pendingAdverts > 0): ?>
            <span class="text-xs font-medium text-amber-600 bg-amber-50 px-2 py-1 rounded-full animate-pulse">Pending</span>
            <?php endif; ?>
        </div>
        <h3 class="text-slate-500 text-sm font-medium">Pending Review</h3>
        <p class="text-2xl font-bold text-slate-900 mt-1" id="stat-pending-adverts"><?= number_format($pendingAdverts) ?></p>
    </div>

    <!-- Impressions -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
        <div class="flex items-center justify-between mb-4">
            <div class="bg-purple-100 p-2 rounded-lg">
                <i data-lucide="eye" class="w-6 h-6 text-purple-600"></i>
            </div>
        </div>
        <h3 class="text-slate-500 text-sm font-medium">Total Impressions</h3>
        <p class="text-2xl font-bold text-slate-900 mt-1" id="stat-impressions"><?= number_format($totalImpressions) ?></p>
    </div>
</div>

<!-- Escrow Section -->
<div class="mb-8">
    <h2 class="text-lg font-bold text-slate-900 mb-4 flex items-center gap-2">
        <i data-lucide="shield-check" class="w-5 h-5 text-emerald-600"></i>
        Escrow Management
    </h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Pending POPs -->
        <a href="<?= BASE_PATH ?>/sales/escrow?filter=pop_uploaded" class="bg-white p-6 rounded-xl shadow-sm border border-slate-100 hover:shadow-md hover:border-amber-200 transition-all group">
            <div class="flex items-center justify-between mb-4">
                <div class="bg-amber-100 p-2 rounded-lg group-hover:bg-amber-200 transition-colors">
                    <i data-lucide="file-scan" class="w-6 h-6 text-amber-600"></i>
                </div>
                <?php if ($pendingPops > 0): ?>
                <span class="text-xs font-bold text-white bg-red-500 px-2 py-1 rounded-full animate-pulse"><?= $pendingPops ?> New</span>
                <?php endif; ?>
            </div>
            <h3 class="text-slate-500 text-sm font-medium">POPs to Verify</h3>
            <p class="text-2xl font-bold text-slate-900 mt-1" id="stat-pending-pops"><?= number_format($pendingPops) ?></p>
            <p class="text-xs text-amber-600 mt-2 group-hover:underline">Click to review &rarr;</p>
        </a>

        <!-- Funds on Hold -->
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 p-6 rounded-xl shadow-sm border border-blue-100">
            <div class="flex items-center justify-between mb-4">
                <div class="bg-blue-100 p-2 rounded-lg">
                    <i data-lucide="vault" class="w-6 h-6 text-blue-600"></i>
                </div>
                <span class="text-xs font-medium text-blue-600 bg-blue-100 px-2 py-1 rounded-full">Secured</span>
            </div>
            <h3 class="text-slate-500 text-sm font-medium">Funds on Hold</h3>
            <p class="text-2xl font-bold text-blue-900 mt-1" id="stat-funds-hold">N$ <?= number_format($fundsOnHold, 2) ?></p>
        </div>

        <!-- Pending Payouts -->
        <a href="<?= BASE_PATH ?>/sales/escrow?filter=ready_for_payout" class="bg-white p-6 rounded-xl shadow-sm border border-slate-100 hover:shadow-md hover:border-emerald-200 transition-all group">
            <div class="flex items-center justify-between mb-4">
                <div class="bg-emerald-100 p-2 rounded-lg group-hover:bg-emerald-200 transition-colors">
                    <i data-lucide="banknote" class="w-6 h-6 text-emerald-600"></i>
                </div>
                <?php if ($pendingPayouts > 0): ?>
                <span class="text-xs font-bold text-white bg-emerald-500 px-2 py-1 rounded-full"><?= $pendingPayouts ?> Ready</span>
                <?php endif; ?>
            </div>
            <h3 class="text-slate-500 text-sm font-medium">Pending Payouts</h3>
            <p class="text-2xl font-bold text-slate-900 mt-1" id="stat-pending-payouts"><?= number_format($pendingPayouts) ?></p>
            <p class="text-xs text-emerald-600 mt-2 group-hover:underline">Process now &rarr;</p>
        </a>
    </div>
</div>

<!-- Charts and Quick Actions -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Revenue Chart -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-100 p-6">
        <div class="flex items-center justify-between mb-6">
            <h2 class="font-bold text-slate-900">Revenue Overview</h2>
            <span class="text-xs text-slate-500 bg-slate-100 px-2 py-1 rounded">Last 6 Months</span>
        </div>
        <div class="h-64">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6">
        <h2 class="font-bold text-slate-900 mb-4">Quick Actions</h2>
        <div class="space-y-3">
            <a href="<?= BASE_PATH ?>/sales/adverts" class="flex items-center w-full p-3 bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100 transition-colors font-medium">
                <i data-lucide="plus-circle" class="w-5 h-5 mr-3"></i>
                Create New Advert
            </a>
            <a href="<?= BASE_PATH ?>/sales/escrow" class="flex items-center w-full p-3 bg-emerald-50 text-emerald-700 rounded-lg hover:bg-emerald-100 transition-colors font-medium">
                <i data-lucide="shield-check" class="w-5 h-5 mr-3"></i>
                Manage Escrow
            </a>
            <button onclick="document.getElementById('quoteModal').classList.remove('hidden')" class="flex items-center w-full p-3 bg-purple-50 text-purple-700 rounded-lg hover:bg-purple-100 transition-colors font-medium">
                <i data-lucide="send" class="w-5 h-5 mr-3"></i>
                Send Quotation
            </button>
            <a href="<?= BASE_PATH ?>/sales/clients" class="flex items-center w-full p-3 bg-slate-50 text-slate-700 rounded-lg hover:bg-slate-100 transition-colors font-medium">
                <i data-lucide="users" class="w-5 h-5 mr-3"></i>
                Manage Clients
            </a>
        </div>
    </div>
</div>

<!-- Recent Activity Tables -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Recent Adverts -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900">Recent Adverts</h3>
            <a href="<?= BASE_PATH ?>/sales/adverts" class="text-sm text-blue-600 hover:text-blue-800 font-medium">View All</a>
        </div>
        <div class="divide-y divide-slate-100" id="recent-adverts">
            <div class="p-4 text-center text-slate-500">Loading...</div>
        </div>
    </div>

    <!-- Recent Escrow -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900">Recent Escrow Offers</h3>
            <a href="<?= BASE_PATH ?>/sales/escrow" class="text-sm text-emerald-600 hover:text-emerald-800 font-medium">View All</a>
        </div>
        <div class="divide-y divide-slate-100" id="recent-escrow">
            <div class="p-4 text-center text-slate-500">Loading...</div>
        </div>
    </div>
</div>

<!-- Quote Modal -->
<div id="quoteModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-slate-900">Send Quotation</h3>
            <button onclick="document.getElementById('quoteModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        
        <form action="<?= BASE_PATH ?>/api/sales/send_quote.php" method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Client Name</label>
                <input type="text" name="name" required class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                <input type="email" name="email" required class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500">
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Duration</label>
                    <select name="duration" class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500">
                        <option value="7">1 Week</option>
                        <option value="14">2 Weeks</option>
                        <option value="30">1 Month</option>
                        <option value="180">6 Months</option>
                        <option value="365">1 Year</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Placement</label>
                    <select name="placement" class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500">
                        <option value="home_top">Home Top</option>
                        <option value="dashboard_sidebar">Sidebar</option>
                        <option value="feed_inline">Feed Inline</option>
                    </select>
                </div>
            </div>
            
            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2.5 rounded-lg hover:bg-blue-700 transition-colors">
                Send Quote
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const basePath = '<?= BASE_PATH ?>';
    
    // Initialize Chart
    const ctx = document.getElementById('revenueChart').getContext('2d');
    let revenueChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'Revenue (N$)',
                data: [],
                borderColor: 'rgb(16, 185, 129)',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
    
    function updateDashboard() {
        fetch(`${basePath}/api/sales/stats.php`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update stats
                    document.getElementById('stat-revenue').textContent = 'N$ ' + new Intl.NumberFormat().format(data.stats.advert_revenue);
                    document.getElementById('stat-active-adverts').textContent = new Intl.NumberFormat().format(data.stats.active_adverts);
                    document.getElementById('stat-pending-adverts').textContent = new Intl.NumberFormat().format(data.stats.pending_adverts);
                    document.getElementById('stat-impressions').textContent = new Intl.NumberFormat().format(data.stats.total_impressions);
                    
                    // Update escrow stats
                    document.getElementById('stat-pending-pops').textContent = new Intl.NumberFormat().format(data.escrow.pending_pops);
                    document.getElementById('stat-funds-hold').textContent = 'N$ ' + new Intl.NumberFormat().format(data.escrow.funds_on_hold);
                    document.getElementById('stat-pending-payouts').textContent = new Intl.NumberFormat().format(data.escrow.pending_payouts);
                    
                    // Update chart
                    if (data.charts && data.charts.advert_revenue) {
                        revenueChart.data.labels = data.charts.advert_revenue.map(item => item.month);
                        revenueChart.data.datasets[0].data = data.charts.advert_revenue.map(item => parseFloat(item.revenue));
                        revenueChart.update();
                    }
                    
                    // Update recent adverts
                    const recentAdvertsContainer = document.getElementById('recent-adverts');
                    if (data.recent_adverts && data.recent_adverts.length > 0) {
                        recentAdvertsContainer.innerHTML = data.recent_adverts.map(ad => `
                            <div class="p-4 hover:bg-slate-50 transition-colors">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-medium text-slate-900">${ad.title || ad.company_name}</span>
                                    <span class="text-xs px-2 py-0.5 rounded-full ${ad.status === 'active' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700'}">${ad.status}</span>
                                </div>
                                <div class="flex items-center justify-between text-sm text-slate-500">
                                    <span>N$ ${new Intl.NumberFormat().format(ad.price || 0)}</span>
                                    <span>${new Intl.NumberFormat().format(ad.impressions || 0)} views</span>
                                </div>
                            </div>
                        `).join('');
                    } else {
                        recentAdvertsContainer.innerHTML = '<div class="p-4 text-center text-slate-500">No recent adverts</div>';
                    }
                    
                    // Update recent escrow
                    const recentEscrowContainer = document.getElementById('recent-escrow');
                    if (data.recent_escrow && data.recent_escrow.length > 0) {
                        recentEscrowContainer.innerHTML = data.recent_escrow.map(offer => `
                            <div class="p-4 hover:bg-slate-50 transition-colors">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-medium text-slate-900">${offer.payer_name} → ${offer.payee_name}</span>
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">${offer.status}</span>
                                </div>
                                <div class="text-sm text-slate-500">N$ ${new Intl.NumberFormat().format(offer.amount)}</div>
                            </div>
                        `).join('');
                    } else {
                        recentEscrowContainer.innerHTML = '<div class="p-4 text-center text-slate-500">No escrow offers yet</div>';
                    }
                    
                    // Update timestamp
                    document.getElementById('last-updated').textContent = 'Updated: ' + new Date().toLocaleTimeString();
                }
            })
            .catch(error => console.error('Error updating dashboard:', error));
    }
    
    // Initial load and refresh every 15 seconds
    updateDashboard();
    setInterval(updateDashboard, 15000);
    
    // Re-init Lucide icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/sales.php';
?>
