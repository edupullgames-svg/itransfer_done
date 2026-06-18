<?php
/**
 * iTransfer Namibia - Public Listing Marketing Page
 * Marketing statistics page for investors, advertisers, and social media campaigns
 * Creates FOMO by showcasing transfer opportunities across Namibia
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';
require_once __DIR__ . '/../includes/AvatarHelper.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Public Listing')
       ->setPageDescription('Marketing statistics and transfer opportunities across Namibia')
       ->setSidebarActive('listing')
       ->addBreadcrumb('Public Listing');

// Get comprehensive statistics for marketing
$stats = [
    'total_opportunities' => 0,
    'total_teachers' => 0,
    'active_transfers' => 0,
    'regions_covered' => 0,
    'circuits_active' => 0,
    'matches_this_month' => 0,
    'success_rate' => 0
];

// Regional statistics
$regionalStats = [];

// Phase statistics
$phaseStats = [];

// Transfer flow data (from region -> to region)
$transferFlows = [];

// Recent activity for FOMO
$recentMatches = 0;
$recentSignups = 0;

try {
    // Total opportunities and teachers
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM transfer_requests WHERE status IN ('active', 'open')");
    $stats['total_opportunities'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role NOT IN ('admin', 'super_admin') AND approval_status = 'approved'");
    $stats['total_teachers'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM transfer_requests WHERE status IN ('active', 'open')");
    $stats['active_transfers'] = $stmt->fetch()['cnt'] ?? 0;
    
    // Regions and circuits covered
    $stmt = $pdo->query("SELECT COUNT(DISTINCT r.id) as cnt FROM regions r INNER JOIN transfer_requests tr ON tr.current_region_id = r.id");
    $stats['regions_covered'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT c.id) as cnt FROM circuits c INNER JOIN transfer_requests tr ON tr.current_circuit_id = c.id");
    $stats['circuits_active'] = $stmt->fetch()['cnt'] ?? 0;
    
    // Matches this month
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM match_scores WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stats['matches_this_month'] = $stmt->fetch()['cnt'] ?? 0;
    
    // Calculate success rate
    $stmt = $pdo->query("SELECT 
        COUNT(CASE WHEN status = 'matched' OR status = 'completed' THEN 1 END) as successful,
        COUNT(*) as total
        FROM transfer_requests WHERE status != 'deleted'");
    $successData = $stmt->fetch();
    $stats['success_rate'] = $successData['total'] > 0 ? round(($successData['successful'] / $successData['total']) * 100, 1) : 0;
    
    // Regional breakdown with transfer desires
    $stmt = $pdo->query("
        SELECT 
            r.id,
            r.name as region_name,
            COUNT(DISTINCT tr.id) as transfer_count,
            COUNT(DISTINCT u.id) as teacher_count
        FROM regions r
        LEFT JOIN transfer_requests tr ON tr.current_region_id = r.id AND tr.status IN ('active', 'open')
        LEFT JOIN users u ON u.id = tr.user_id AND u.approval_status = 'approved'
        GROUP BY r.id, r.name
        ORDER BY transfer_count DESC
    ");
    $regionalStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get desired destinations per region
    $stmt = $pdo->query("
        SELECT 
            r.name as region_name,
            COUNT(DISTINCT td.id) as demand_count
        FROM regions r
        LEFT JOIN transfer_destinations td ON td.region_id = r.id
        LEFT JOIN transfer_requests tr ON tr.id = td.transfer_request_id AND tr.status IN ('active', 'open')
        GROUP BY r.id, r.name
        ORDER BY demand_count DESC
    ");
    $destinationDemand = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Phase breakdown
    $stmt = $pdo->query("
        SELECT 
            up.phase,
            COUNT(DISTINCT up.user_id) as teacher_count,
            COUNT(DISTINCT tr.id) as transfer_count
        FROM user_phases up
        LEFT JOIN transfer_requests tr ON tr.user_id = up.user_id AND tr.status IN ('active', 'open')
        GROUP BY up.phase
        ORDER BY teacher_count DESC
    ");
    $phaseStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Transfer flows (from region to desired region) - top 10
    $stmt = $pdo->query("
        SELECT 
            r_from.name as from_region,
            r_to.name as to_region,
            COUNT(*) as flow_count
        FROM transfer_requests tr
        INNER JOIN regions r_from ON tr.current_region_id = r_from.id
        INNER JOIN transfer_destinations td ON td.transfer_request_id = tr.id
        INNER JOIN regions r_to ON td.region_id = r_to.id
        WHERE tr.status IN ('active', 'open')
        GROUP BY r_from.id, r_to.id
        ORDER BY flow_count DESC
        LIMIT 10
    ");
    $transferFlows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Recent activity for FOMO triggers
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM match_scores WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $recentMatches = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND role NOT IN ('admin', 'super_admin')");
    $recentSignups = $stmt->fetch()['cnt'] ?? 0;
    
} catch (Exception $e) {
    error_log("Listing stats error: " . $e->getMessage());
}

// Get all 14 Namibian regions for the map
$namibianRegions = [
    'Erongo', 'Hardap', 'Karas', 'Kavango East', 'Kavango West',
    'Khomas', 'Kunene', 'Ohangwena', 'Omaheke', 'Omusati',
    'Oshana', 'Oshikoto', 'Otjozondjupa', 'Zambezi'
];

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<style>
    @keyframes pulse-glow {
        0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); }
        50% { box-shadow: 0 0 0 20px rgba(239, 68, 68, 0); }
    }
    .pulse-glow { animation: pulse-glow 2s infinite; }
    
    @keyframes count-up {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .count-up { animation: count-up 0.5s ease-out forwards; }
    
    @keyframes flow-arrow {
        0% { transform: translateX(0); opacity: 0.5; }
        50% { opacity: 1; }
        100% { transform: translateX(10px); opacity: 0.5; }
    }
    .flow-arrow { animation: flow-arrow 1.5s ease-in-out infinite; }
    
    .export-preview {
        background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #2563eb 100%);
    }
    
    @media print {
        .no-print { display: none !important; }
        .print-break { page-break-before: always; }
    }
</style>

<div class="space-y-6">
    <!-- FOMO Hero Banner -->
    <div class="relative overflow-hidden rounded-2xl export-preview shadow-2xl">
        <div class="absolute inset-0 bg-black/20"></div>
        <div class="absolute top-0 right-0 w-96 h-96 bg-orange-500/20 rounded-full blur-3xl -mr-48 -mt-48"></div>
        <div class="absolute bottom-0 left-0 w-72 h-72 bg-blue-400/20 rounded-full blur-3xl -ml-36 -mb-36"></div>
        
        <div class="relative z-10 p-8 md:p-12">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8">
                <div class="flex-1">
                    <div class="flex items-center gap-4 mb-4">
                        <img src="<?= AvatarHelper::getLogoUrl() ?>" alt="iTransfer Namibia" class="w-16 h-16 rounded-xl bg-white p-2 shadow-lg">
                        <div>
                            <h1 class="text-3xl md:text-4xl font-bold text-white">Transfer Opportunities</h1>
                            <p class="text-blue-200 font-semibold">Across Namibia</p>
                        </div>
                    </div>
                    <p class="text-xl text-blue-100 mb-6 max-w-2xl">
                        Join thousands of educators discovering transfer opportunities. Our platform connects teachers seeking transfers with matching positions nationwide.
                    </p>
                    
                    <!-- FOMO Triggers -->
                    <div class="flex flex-wrap gap-4 mb-6">
                        <?php if ($recentMatches > 0): ?>
                        <div class="bg-white/20 backdrop-blur-sm rounded-xl px-4 py-2 border border-white/30 pulse-glow">
                            <div class="flex items-center gap-2">
                                <i data-lucide="zap" class="w-5 h-5 text-yellow-300"></i>
                                <span class="text-white font-bold"><?= $recentMatches ?> matches this week!</span>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if ($recentSignups > 0): ?>
                        <div class="bg-white/20 backdrop-blur-sm rounded-xl px-4 py-2 border border-white/30">
                            <div class="flex items-center gap-2">
                                <i data-lucide="users" class="w-5 h-5 text-green-300"></i>
                                <span class="text-white font-bold"><?= $recentSignups ?> new teachers joined</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Contact Info -->
                    <div class="flex flex-wrap items-center gap-6 text-blue-100 text-sm">
                        <a href="https://itransfernamibia.com" class="flex items-center gap-2 hover:text-white transition-colors">
                            <i data-lucide="globe" class="w-4 h-4"></i>
                            itransfernamibia.com
                        </a>
                        <a href="mailto:info@itransfernamibia.com" class="flex items-center gap-2 hover:text-white transition-colors">
                            <i data-lucide="mail" class="w-4 h-4"></i>
                            info@itransfernamibia.com
                        </a>
                        <a href="tel:+264814574899" class="flex items-center gap-2 hover:text-white transition-colors">
                            <i data-lucide="phone" class="w-4 h-4"></i>
                            +264 81 457 4899
                        </a>
                    </div>
                </div>
                
                <!-- Key Stats Display -->
                <div class="grid grid-cols-2 gap-4 lg:w-80">
                    <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4 border border-white/20 text-center">
                        <div class="text-4xl font-bold text-white count-up"><?= number_format($stats['total_opportunities']) ?></div>
                        <div class="text-sm text-blue-200 font-medium mt-1">Active Opportunities</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4 border border-white/20 text-center">
                        <div class="text-4xl font-bold text-white count-up"><?= number_format($stats['total_teachers']) ?></div>
                        <div class="text-sm text-blue-200 font-medium mt-1">Registered Teachers</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4 border border-white/20 text-center">
                        <div class="text-4xl font-bold text-white count-up"><?= $stats['regions_covered'] ?>/14</div>
                        <div class="text-sm text-blue-200 font-medium mt-1">Regions Active</div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4 border border-white/20 text-center">
                        <div class="text-4xl font-bold text-green-300 count-up"><?= $stats['success_rate'] ?>%</div>
                        <div class="text-sm text-blue-200 font-medium mt-1">Success Rate</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Export Actions Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 no-print">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Export Marketing Materials</h2>
                <p class="text-sm text-gray-500">Generate reports for newspapers, social media, and investor presentations</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <button onclick="exportFullPDF()" class="flex items-center gap-2 px-5 py-2.5 bg-red-600 text-white font-semibold rounded-xl hover:bg-red-700 transition-all shadow-lg hover:shadow-xl">
                    <i data-lucide="file-text" class="w-5 h-5"></i>
                    Full PDF Report
                </button>
                <button onclick="exportSocialImage()" class="flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-pink-500 to-orange-500 text-white font-semibold rounded-xl hover:from-pink-600 hover:to-orange-600 transition-all shadow-lg hover:shadow-xl">
                    <i data-lucide="image" class="w-5 h-5"></i>
                    Social Media Image
                </button>
                <button onclick="exportNewspaperPDF()" class="flex items-center gap-2 px-5 py-2.5 bg-gray-800 text-white font-semibold rounded-xl hover:bg-gray-900 transition-all shadow-lg hover:shadow-xl">
                    <i data-lucide="newspaper" class="w-5 h-5"></i>
                    Newspaper Format
                </button>
                <button onclick="window.print()" class="flex items-center gap-2 px-5 py-2.5 bg-blue-600 text-white font-semibold rounded-xl hover:bg-blue-700 transition-all shadow-lg hover:shadow-xl">
                    <i data-lucide="printer" class="w-5 h-5"></i>
                    Print
                </button>
            </div>
        </div>
    </div>

    <!-- Statistics Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-lg transition-shadow">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i data-lucide="briefcase" class="w-7 h-7 text-white"></i>
                </div>
                <span class="px-3 py-1 bg-blue-50 text-blue-700 text-xs font-bold rounded-full">LIVE</span>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1">Transfer Opportunities</p>
            <p class="text-4xl font-bold text-gray-900"><?= number_format($stats['total_opportunities']) ?></p>
            <p class="text-xs text-gray-500 mt-2 flex items-center gap-1">
                <i data-lucide="trending-up" class="w-3 h-3 text-green-500"></i>
                Active positions available
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-lg transition-shadow">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i data-lucide="users" class="w-7 h-7 text-white"></i>
                </div>
                <span class="px-3 py-1 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-full">GROWING</span>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1">Registered Teachers</p>
            <p class="text-4xl font-bold text-gray-900"><?= number_format($stats['total_teachers']) ?></p>
            <p class="text-xs text-gray-500 mt-2 flex items-center gap-1">
                <i data-lucide="user-plus" class="w-3 h-3 text-green-500"></i>
                +<?= $recentSignups ?> this week
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-lg transition-shadow">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i data-lucide="heart-handshake" class="w-7 h-7 text-white"></i>
                </div>
                <span class="px-3 py-1 bg-orange-50 text-orange-700 text-xs font-bold rounded-full">HOT</span>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1">Successful Matches</p>
            <p class="text-4xl font-bold text-gray-900"><?= number_format($stats['matches_this_month']) ?></p>
            <p class="text-xs text-gray-500 mt-2 flex items-center gap-1">
                <i data-lucide="check-circle" class="w-3 h-3 text-green-500"></i>
                This month
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-lg transition-shadow">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i data-lucide="map" class="w-7 h-7 text-white"></i>
                </div>
                <span class="px-3 py-1 bg-purple-50 text-purple-700 text-xs font-bold rounded-full">NATIONWIDE</span>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1">Regions Covered</p>
            <p class="text-4xl font-bold text-gray-900"><?= $stats['regions_covered'] ?> <span class="text-lg text-gray-400">/ 14</span></p>
            <p class="text-xs text-gray-500 mt-2 flex items-center gap-1">
                <i data-lucide="map-pin" class="w-3 h-3 text-purple-500"></i>
                <?= $stats['circuits_active'] ?> circuits active
            </p>
        </div>
    </div>

    <!-- Regional Distribution -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Regional Breakdown -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Regional Distribution</h3>
                    <p class="text-sm text-gray-500">Teachers seeking transfers by region</p>
                </div>
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="bar-chart-3" class="w-5 h-5 text-blue-600"></i>
                </div>
            </div>
            
            <div class="space-y-3 max-h-96 overflow-y-auto pr-2">
                <?php 
                $maxCount = max(array_column($regionalStats, 'transfer_count') ?: [1]);
                foreach ($regionalStats as $region): 
                    $percentage = $maxCount > 0 ? ($region['transfer_count'] / $maxCount) * 100 : 0;
                ?>
                <div class="group">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-semibold text-gray-900 group-hover:text-blue-600 transition-colors"><?= htmlspecialchars($region['region_name']) ?></span>
                        <div class="flex items-center gap-3">
                            <span class="text-sm text-gray-500"><?= $region['teacher_count'] ?> teachers</span>
                            <span class="font-bold text-blue-600"><?= $region['transfer_count'] ?></span>
                        </div>
                    </div>
                    <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-blue-500 to-blue-600 rounded-full transition-all duration-500" style="width: <?= $percentage ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Phase Distribution -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Phase Distribution</h3>
                    <p class="text-sm text-gray-500">Teachers by educational phase</p>
                </div>
                <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="graduation-cap" class="w-5 h-5 text-emerald-600"></i>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <?php 
                $phaseColors = [
                    'Junior Primary' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-600', 'border' => 'border-blue-200'],
                    'Senior Primary' => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-600', 'border' => 'border-emerald-200'],
                    'Junior Secondary' => ['bg' => 'bg-orange-100', 'text' => 'text-orange-600', 'border' => 'border-orange-200'],
                    'Senior Secondary' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-600', 'border' => 'border-purple-200'],
                ];
                foreach ($phaseStats as $phase): 
                    $colors = $phaseColors[$phase['phase']] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-600', 'border' => 'border-gray-200'];
                ?>
                <div class="<?= $colors['bg'] ?> <?= $colors['border'] ?> border-2 rounded-xl p-4 text-center hover:scale-105 transition-transform">
                    <div class="<?= $colors['text'] ?> font-bold text-3xl mb-1"><?= $phase['teacher_count'] ?></div>
                    <div class="text-gray-700 text-sm font-semibold"><?= htmlspecialchars($phase['phase']) ?></div>
                    <div class="text-gray-500 text-xs mt-1"><?= $phase['transfer_count'] ?> transfers</div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Phase Legend -->
            <div class="mt-6 pt-4 border-t border-gray-100">
                <p class="text-xs text-gray-500 text-center">
                    Education phases represent the grade levels teachers are qualified to teach
                </p>
            </div>
        </div>
    </div>

    <!-- Transfer Flow Visualization -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h3 class="text-lg font-bold text-gray-900">Transfer Flow Patterns</h3>
                <p class="text-sm text-gray-500">Top movement patterns: From current region to desired destination</p>
            </div>
            <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                <i data-lucide="arrow-right-left" class="w-5 h-5 text-orange-600"></i>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <?php foreach ($transferFlows as $index => $flow): ?>
            <div class="bg-gradient-to-r from-gray-50 to-blue-50 rounded-xl p-4 border border-gray-200 hover:border-blue-300 transition-colors">
                <div class="flex items-center justify-between">
                    <div class="flex-1">
                        <div class="flex items-center gap-2">
                            <span class="text-gray-900 font-semibold text-sm"><?= htmlspecialchars($flow['from_region']) ?></span>
                            <i data-lucide="arrow-right" class="w-4 h-4 text-blue-500 flow-arrow"></i>
                            <span class="text-blue-600 font-semibold text-sm"><?= htmlspecialchars($flow['to_region']) ?></span>
                        </div>
                    </div>
                    <div class="bg-blue-600 text-white text-xs font-bold px-3 py-1 rounded-full">
                        <?= $flow['flow_count'] ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($transferFlows)): ?>
            <div class="col-span-full text-center py-8 text-gray-500">
                <i data-lucide="arrow-right-left" class="w-12 h-12 mx-auto mb-3 text-gray-300"></i>
                <p>No transfer flow data available yet</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Investor/Advertiser Appeal Section -->
    <div class="bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 rounded-2xl shadow-xl p-8 text-white">
        <div class="flex flex-col lg:flex-row lg:items-center gap-8">
            <div class="flex-1">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-12 h-12 bg-gradient-to-br from-yellow-400 to-orange-500 rounded-xl flex items-center justify-center">
                        <i data-lucide="rocket" class="w-6 h-6 text-white"></i>
                    </div>
                    <h3 class="text-2xl font-bold">Advertising Opportunities</h3>
                </div>
                <p class="text-gray-300 text-lg mb-6">
                    Reach <?= number_format($stats['total_teachers']) ?>+ educators across Namibia. 
                    Our platform sees high engagement from teachers actively planning their career moves.
                </p>
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div class="text-center">
                        <div class="text-3xl font-bold text-yellow-400"><?= number_format($stats['total_teachers']) ?>+</div>
                        <div class="text-sm text-gray-400">Active Users</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-green-400"><?= $stats['regions_covered'] ?></div>
                        <div class="text-sm text-gray-400">Regions</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-blue-400"><?= $stats['circuits_active'] ?>+</div>
                        <div class="text-sm text-gray-400">Circuits</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-purple-400"><?= $stats['success_rate'] ?>%</div>
                        <div class="text-sm text-gray-400">Success Rate</div>
                    </div>
                </div>
                
                <div class="flex flex-wrap gap-3">
                    <a href="mailto:info@itransfernamibia.com?subject=Advertising Inquiry" class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-yellow-500 to-orange-500 text-white font-bold rounded-xl hover:from-yellow-600 hover:to-orange-600 transition-all shadow-lg">
                        <i data-lucide="mail" class="w-5 h-5"></i>
                        Contact for Advertising
                    </a>
                    <a href="tel:+264814574899" class="inline-flex items-center gap-2 px-6 py-3 bg-white/10 text-white font-bold rounded-xl hover:bg-white/20 transition-all border border-white/20">
                        <i data-lucide="phone" class="w-5 h-5"></i>
                        +264 81 457 4899
                    </a>
                </div>
            </div>
            
            <div class="lg:w-72">
                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-6 border border-white/20">
                    <h4 class="font-bold text-lg mb-4 text-center">Platform Reach</h4>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-300">Monthly Views</span>
                            <span class="font-bold text-white">10,000+</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-300">Avg. Session</span>
                            <span class="font-bold text-white">8 mins</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-300">Return Rate</span>
                            <span class="font-bold text-white">72%</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-300">Mobile Users</span>
                            <span class="font-bold text-white">65%</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer with branding for exports -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-center" id="export-footer">
        <div class="flex items-center justify-center gap-4 mb-4">
            <img src="<?= AvatarHelper::getLogoUrl() ?>" alt="iTransfer Namibia" class="w-12 h-12 rounded-lg">
            <div class="text-left">
                <h4 class="font-bold text-gray-900">iTransfer Namibia</h4>
                <p class="text-sm text-gray-500">Teacher Transfer Platform</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-6 text-sm text-gray-600">
            <span class="flex items-center gap-2">
                <i data-lucide="globe" class="w-4 h-4"></i>
                itransfernamibia.com
            </span>
            <span class="flex items-center gap-2">
                <i data-lucide="mail" class="w-4 h-4"></i>
                info@itransfernamibia.com
            </span>
            <span class="flex items-center gap-2">
                <i data-lucide="phone" class="w-4 h-4"></i>
                +264 81 457 4899
            </span>
        </div>
        <p class="text-xs text-gray-400 mt-4">
            Report generated on <?= date('F j, Y \a\t H:i') ?> | Data reflects current platform statistics
        </p>
    </div>
</div>

<!-- Export Modal -->
<div id="exportModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full mx-4 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold text-gray-900">Generating Export</h3>
            <button onclick="closeExportModal()" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                <i data-lucide="x" class="w-5 h-5 text-gray-500"></i>
            </button>
        </div>
        <div id="exportProgress" class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center animate-pulse">
                    <i data-lucide="loader-2" class="w-4 h-4 text-blue-600 animate-spin"></i>
                </div>
                <span class="text-gray-700">Preparing your export...</span>
            </div>
        </div>
    </div>
</div>

<script>
// Statistics data for exports
const statsData = {
    totalOpportunities: <?= $stats['total_opportunities'] ?>,
    totalTeachers: <?= $stats['total_teachers'] ?>,
    regionsActive: <?= $stats['regions_covered'] ?>,
    circuitsActive: <?= $stats['circuits_active'] ?>,
    matchesThisMonth: <?= $stats['matches_this_month'] ?>,
    successRate: <?= $stats['success_rate'] ?>,
    generatedAt: '<?= date('Y-m-d H:i:s') ?>'
};

const regionalData = <?= json_encode($regionalStats) ?>;
const phaseData = <?= json_encode($phaseStats) ?>;
const flowData = <?= json_encode($transferFlows) ?>;

function showExportModal() {
    const modal = document.getElementById('exportModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    lucide.createIcons();
}

function closeExportModal() {
    const modal = document.getElementById('exportModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function exportFullPDF() {
    showExportModal();
    
    // Call API to generate full PDF report
    window.location.href = '<?= BASE_PATH ?>/api/admin/listing/export-pdf.php?type=full';
    
    setTimeout(closeExportModal, 2000);
}

function exportSocialImage() {
    showExportModal();
    
    // Call API to generate social media image
    window.location.href = '<?= BASE_PATH ?>/api/admin/listing/export-image.php?type=social';
    
    setTimeout(closeExportModal, 2000);
}

function exportNewspaperPDF() {
    showExportModal();
    
    // Call API to generate newspaper format PDF
    window.location.href = '<?= BASE_PATH ?>/api/admin/listing/export-pdf.php?type=newspaper';
    
    setTimeout(closeExportModal, 2000);
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    lucide.createIcons();
});
</script>

<?php $layout->renderFooter(); ?>
