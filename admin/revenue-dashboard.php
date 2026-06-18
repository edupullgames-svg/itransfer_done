<?php
/**
 * Revenue Dashboard - Enterprise Analytics
 * Admin view for advertisement performance and revenue tracking
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdvertService.php';

// Check admin access
if (!Auth::check() || !Auth::isAdmin()) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$advertService = new AdvertService($pdo);
$stats = $advertService->getStats();

// Get ad performance by tier
try {
    $tierStmt = $pdo->query("
        SELECT 
            ad_tier,
            COUNT(*) as total_ads,
            SUM(impressions) as total_impressions,
            SUM(clicks) as total_clicks,
            ROUND(AVG(CASE WHEN impressions > 0 THEN (clicks / impressions) * 100 ELSE 0 END), 2) as avg_ctr
        FROM adverts
        WHERE status = 'active'
        GROUP BY ad_tier
    ");
    $tierPerformance = $tierStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Tier performance error: " . $e->getMessage());
    $tierPerformance = [];
}

// Get recent transactions
try {
    $transStmt = $pdo->query("
        SELECT 
            a.company_name,
            a.ad_tier,
            i.amount,
            i.status as payment_status,
            i.created_at
        FROM adverts a
        INNER JOIN invoices i ON a.id = i.advert_id
        ORDER BY i.created_at DESC
        LIMIT 10
    ");
    $recentTransactions = $transStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Transactions error: " . $e->getMessage());
    $recentTransactions = [];
}

// Calculate projected monthly revenue (from active ads)
try {
    $projectedStmt = $pdo->query("
        SELECT 
            COUNT(*) as active_slots,
            SUM(amount) as current_revenue
        FROM adverts
        WHERE status = 'active' AND end_date >= CURDATE()
    ");
    $projected = $projectedStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $projected = ['active_slots' => 0, 'current_revenue' => 0];
}

$pageTitle = 'Revenue Dashboard - iTransfer Admin';
require_once __DIR__ . '/../views/partials/header.php';
?>

<div class="min-h-screen bg-slate-50 pb-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-extrabold text-slate-900 mb-2">Revenue Dashboard</h1>
            <p class="text-slate-600">Advertisement performance and financial analytics</p>
        </div>

        <!-- Key Metrics -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            
            <!-- Total Revenue -->
            <div class="bg-white rounded-xl border-2 border-slate-200 p-6 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-12 h-12 rounded-lg bg-gradient-to-br from-green-500 to-emerald-600 flex items-center justify-center">
                        <i data-lucide="dollar-sign" class="w-6 h-6 text-white"></i>
                    </div>
                </div>
                <div class="text-3xl font-extrabold text-slate-900 mb-1">
                    N$<?= number_format($stats['total_revenue'], 2) ?>
                </div>
                <div class="text-sm text-slate-500 font-medium">Total Revenue (All Time)</div>
            </div>

            <!-- Monthly Revenue -->
            <div class="bg-white rounded-xl border-2 border-slate-200 p-6 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-12 h-12 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center">
                        <i data-lucide="trending-up" class="w-6 h-6 text-white"></i>
                    </div>
                </div>
                <div class="text-3xl font-extrabold text-slate-900 mb-1">
                    N$<?= number_format($stats['monthly_revenue'], 2) ?>
                </div>
                <div class="text-sm text-slate-500 font-medium">This Month</div>
            </div>

            <!-- Active Ads -->
            <div class="bg-white rounded-xl border-2 border-slate-200 p-6 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-12 h-12 rounded-lg bg-gradient-to-br from-purple-500 to-pink-600 flex items-center justify-center">
                        <i data-lucide="megaphone" class="w-6 h-6 text-white"></i>
                    </div>
                </div>
                <div class="text-3xl font-extrabold text-slate-900 mb-1">
                    <?= $stats['active_adverts'] ?>
                </div>
                <div class="text-sm text-slate-500 font-medium">Active Campaigns</div>
            </div>

            <!-- Pending Payments -->
            <div class="bg-white rounded-xl border-2 border-slate-200 p-6 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-12 h-12 rounded-lg bg-gradient-to-br from-orange-500 to-red-600 flex items-center justify-center">
                        <i data-lucide="clock" class="w-6 h-6 text-white"></i>
                    </div>
                </div>
                <div class="text-3xl font-extrabold text-slate-900 mb-1">
                    <?= $stats['pending_invoices'] ?>
                </div>
                <div class="text-sm text-slate-500 font-medium">Pending Invoices</div>
            </div>

        </div>

        <!-- Performance by Tier -->
        <div class="bg-white rounded-xl border-2 border-slate-200 shadow-lg p-6 mb-8">
            <h2 class="text-xl font-extrabold text-slate-900 mb-4">Performance by Ad Tier</h2>
            
            <div class="space-y-4">
                <?php foreach ($tierPerformance as $tier): 
                    $tierLabels = [
                        'hero' => ['label' => 'Hero Placement', 'color' => 'amber', 'icon' => 'star'],
                        'premium' => ['label' => 'Premium In-Feed', 'color' => 'blue', 'icon' => 'award'],
                        'standard' => ['label' => 'Standard In-Feed', 'color' => 'slate', 'icon' => 'megaphone'],
                        'listing' => ['label' => 'Sponsored Listing', 'color' => 'green', 'icon' => 'tag']
                    ];
                    $tierInfo = $tierLabels[$tier['ad_tier']] ?? ['label' => ucfirst($tier['ad_tier']), 'color' => 'gray', 'icon' => 'circle'];
                ?>
                <div class="flex items-center gap-4 p-4 rounded-lg border border-slate-200 hover:border-<?= $tierInfo['color'] ?>-300 hover:bg-<?= $tierInfo['color'] ?>-50 transition-all">
                    <div class="w-12 h-12 rounded-lg bg-gradient-to-br from-<?= $tierInfo['color'] ?>-500 to-<?= $tierInfo['color'] ?>-600 flex items-center justify-center shrink-0">
                        <i data-lucide="<?= $tierInfo['icon'] ?>" class="w-6 h-6 text-white"></i>
                    </div>
                    <div class="flex-1">
                        <div class="font-extrabold text-slate-900 mb-1"><?= $tierInfo['label'] ?></div>
                        <div class="flex items-center gap-4 text-sm text-slate-600">
                            <span><?= $tier['total_ads'] ?> active ads</span>
                            <span>•</span>
                            <span><?= number_format($tier['total_impressions']) ?> impressions</span>
                            <span>•</span>
                            <span><?= number_format($tier['total_clicks']) ?> clicks</span>
                            <span>•</span>
                            <span class="font-bold text-green-600"><?= $tier['avg_ctr'] ?>% CTR</span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="bg-white rounded-xl border-2 border-slate-200 shadow-lg p-6">
            <h2 class="text-xl font-extrabold text-slate-900 mb-4">Recent Transactions</h2>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b-2 border-slate-200">
                            <th class="text-left py-3 px-4 text-sm font-bold text-slate-600 uppercase">Company</th>
                            <th class="text-left py-3 px-4 text-sm font-bold text-slate-600 uppercase">Tier</th>
                            <th class="text-left py-3 px-4 text-sm font-bold text-slate-600 uppercase">Amount</th>
                            <th class="text-left py-3 px-4 text-sm font-bold text-slate-600 uppercase">Status</th>
                            <th class="text-left py-3 px-4 text-sm font-bold text-slate-600 uppercase">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentTransactions)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-8 text-slate-500">No transactions yet</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($recentTransactions as $trans): ?>
                        <tr class="border-b border-slate-100 hover:bg-slate-50 transition-colors">
                            <td class="py-3 px-4 font-semibold text-slate-900"><?= htmlspecialchars($trans['company_name']) ?></td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-bold bg-slate-100 text-slate-700">
                                    <?= strtoupper($trans['ad_tier']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-900">N$<?= number_format($trans['amount'], 2) ?></td>
                            <td class="py-3 px-4">
                                <?php 
                                $statusColors = [
                                    'paid' => 'bg-green-100 text-green-700',
                                    'pending' => 'bg-orange-100 text-orange-700',
                                    'failed' => 'bg-red-100 text-red-700'
                                ];
                                $statusColor = $statusColors[$trans['payment_status']] ?? 'bg-gray-100 text-gray-700';
                                ?>
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-bold <?= $statusColor ?>">
                                    <?= strtoupper($trans['payment_status']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-sm text-slate-600"><?= date('M d, Y', strtotime($trans['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../views/partials/footer.php'; ?>
