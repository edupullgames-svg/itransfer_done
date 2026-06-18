<?php
/**
 * Enhanced Match Recalculation Tool v3.0.0
 * 
 * Features:
 * - Real-time progress tracking with visual indicators
 * - Improved matching algorithm with better scoring
 * - Multi-request user support
 * - Detailed statistics and analytics
 * - Professional enterprise UI
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

global $pdo;

// Get comprehensive diagnostic stats
$stats = [
    'total_users' => 0,
    'active_users' => 0,
    'users_with_requests' => 0,
    'users_with_multiple_requests' => 0,
    'total_active_requests' => 0,
    'current_matches' => 0,
    'excellent_matches' => 0,
    'good_matches' => 0,
    'fair_matches' => 0,
    'potential_matches' => 0,
    'avg_score' => 0,
    'min_score' => 0,
    'max_score' => 0,
    'teachers' => 0,
    'hods' => 0,
    'principals' => 0,
    'other_roles' => 0
];

try {
    // Total and active users
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role NOT IN ('admin', 'super_admin')");
    $stats['total_users'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active' AND approval_status = 'approved' AND role NOT IN ('admin', 'super_admin')");
    $stats['active_users'] = $stmt->fetchColumn();
    
    // Users with active requests
    $stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM transfer_requests WHERE status = 'active'");
    $stats['users_with_requests'] = $stmt->fetchColumn();
    
    // Users with multiple requests (different desired regions)
    $stmt = $pdo->query("SELECT COUNT(*) FROM (SELECT user_id FROM transfer_requests WHERE status = 'active' GROUP BY user_id HAVING COUNT(*) > 1) as multi");
    $stats['users_with_multiple_requests'] = $stmt->fetchColumn();
    
    // Total active transfer requests
    $stmt = $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status = 'active'");
    $stats['total_active_requests'] = $stmt->fetchColumn();
    
    // Current matches
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores");
    $stats['current_matches'] = $stmt->fetchColumn();
    
    // Match quality breakdown
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 85");
    $stats['excellent_matches'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 70 AND total_score < 85");
    $stats['good_matches'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 55 AND total_score < 70");
    $stats['fair_matches'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 40 AND total_score < 55");
    $stats['potential_matches'] = $stmt->fetchColumn();
    
    // Score statistics
    $stmt = $pdo->query("SELECT AVG(total_score), MIN(total_score), MAX(total_score) FROM match_scores");
    $scoreStats = $stmt->fetch(PDO::FETCH_NUM);
    $stats['avg_score'] = round($scoreStats[0] ?? 0, 1);
    $stats['min_score'] = round($scoreStats[1] ?? 0, 1);
    $stats['max_score'] = round($scoreStats[2] ?? 0, 1);
    
    // Role breakdown
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher' AND status = 'active'");
    $stats['teachers'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'hod' AND status = 'active'");
    $stats['hods'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('principal', 'deputy_principal') AND status = 'active'");
    $stats['principals'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role NOT IN ('teacher', 'hod', 'principal', 'deputy_principal', 'admin', 'super_admin') AND status = 'active'");
    $stats['other_roles'] = $stmt->fetchColumn();
    
} catch (Exception $e) {
    error_log("Stats error: " . $e->getMessage());
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Match Recalculation Tool')
       ->setPageDescription('Recalculate all match scores with progress tracking and detailed analytics')
       ->setSidebarActive('system-health')
       ->addBreadcrumb('Tools', BASE_PATH . '/admin/tools/index.php')
       ->addBreadcrumb('Match Recalculation');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<style>
    .progress-ring {
        transform: rotate(-90deg);
        transition: stroke-dashoffset 0.35s;
    }
    .stat-card {
        transition: all 0.3s ease;
    }
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    .match-quality-bar {
        height: 8px;
        border-radius: 4px;
        overflow: hidden;
    }
    .pulse-animation {
        animation: pulse 2s infinite;
    }
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
    }
    .log-entry {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
    }
    .calculation-step {
        transition: all 0.3s ease;
    }
    .calculation-step.active {
        background: linear-gradient(to right, rgba(59, 130, 246, 0.1), transparent);
        border-left: 3px solid #3B82F6;
    }
    .calculation-step.completed {
        background: linear-gradient(to right, rgba(34, 197, 94, 0.1), transparent);
        border-left: 3px solid #22C55E;
    }
</style>

<div class="container-fluid px-4 py-6">
    <!-- Header Section -->
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-4">
            <div class="p-4 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-2xl shadow-lg">
                <i data-lucide="refresh-cw" class="w-8 h-8 text-white"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Match Recalculation Tool</h1>
                <p class="text-gray-600">v3.0.0 - Enhanced Multi-Request Support</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= BASE_PATH ?>/admin/matches.php" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-semibold text-sm transition flex items-center gap-2">
                <i data-lucide="eye" class="w-4 h-4"></i>
                View Matches
            </a>
            <a href="<?= BASE_PATH ?>/admin/tools/match-diagnostics.php" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-semibold text-sm transition flex items-center gap-2">
                <i data-lucide="activity" class="w-4 h-4"></i>
                Diagnostics
            </a>
        </div>
    </div>
    
    <!-- Statistics Overview -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
        <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="users" class="w-5 h-5 text-blue-600"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase tracking-wider">Active Users</p>
                    <p class="text-xl font-bold text-gray-900"><?= number_format($stats['active_users']) ?></p>
                </div>
            </div>
        </div>
        
        <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="file-text" class="w-5 h-5 text-green-600"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase tracking-wider">With Requests</p>
                    <p class="text-xl font-bold text-gray-900"><?= number_format($stats['users_with_requests']) ?></p>
                </div>
            </div>
        </div>
        
        <div class="stat-card bg-white rounded-xl shadow-sm border border-amber-200 p-4 bg-amber-50/50">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="layers" class="w-5 h-5 text-amber-600"></i>
                </div>
                <div>
                    <p class="text-xs text-amber-700 uppercase tracking-wider">Multi-Request</p>
                    <p class="text-xl font-bold text-amber-700"><?= number_format($stats['users_with_multiple_requests']) ?></p>
                </div>
            </div>
        </div>
        
        <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="git-branch" class="w-5 h-5 text-purple-600"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase tracking-wider">Total Requests</p>
                    <p class="text-xl font-bold text-gray-900"><?= number_format($stats['total_active_requests']) ?></p>
                </div>
            </div>
        </div>
        
        <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="heart" class="w-5 h-5 text-indigo-600"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase tracking-wider">Current Matches</p>
                    <p class="text-xl font-bold text-gray-900"><?= number_format($stats['current_matches']) ?></p>
                </div>
            </div>
        </div>
        
        <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="trending-up" class="w-5 h-5 text-emerald-600"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase tracking-wider">Avg Score</p>
                    <p class="text-xl font-bold text-gray-900"><?= $stats['avg_score'] ?>%</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Match Quality Distribution -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-gray-900">Current Match Quality Distribution</h3>
            <span class="text-sm text-gray-500">Score Range: <?= $stats['min_score'] ?>% - <?= $stats['max_score'] ?>%</span>
        </div>
        
        <div class="flex items-center gap-4 mb-4">
            <?php 
            $total = max(1, $stats['current_matches']);
            $excellentPct = round(($stats['excellent_matches'] / $total) * 100, 1);
            $goodPct = round(($stats['good_matches'] / $total) * 100, 1);
            $fairPct = round(($stats['fair_matches'] / $total) * 100, 1);
            $potentialPct = round(($stats['potential_matches'] / $total) * 100, 1);
            ?>
            <div class="flex-1 match-quality-bar flex">
                <div class="bg-emerald-500 h-full" style="width: <?= $excellentPct ?>%"></div>
                <div class="bg-blue-500 h-full" style="width: <?= $goodPct ?>%"></div>
                <div class="bg-amber-500 h-full" style="width: <?= $fairPct ?>%"></div>
                <div class="bg-gray-400 h-full" style="width: <?= $potentialPct ?>%"></div>
            </div>
        </div>
        
        <div class="grid grid-cols-4 gap-4">
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 rounded-full bg-emerald-500"></div>
                <span class="text-sm text-gray-600">Excellent (85%+): <strong><?= number_format($stats['excellent_matches']) ?></strong></span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 rounded-full bg-blue-500"></div>
                <span class="text-sm text-gray-600">Good (70-84%): <strong><?= number_format($stats['good_matches']) ?></strong></span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 rounded-full bg-amber-500"></div>
                <span class="text-sm text-gray-600">Fair (55-69%): <strong><?= number_format($stats['fair_matches']) ?></strong></span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 rounded-full bg-gray-400"></div>
                <span class="text-sm text-gray-600">Potential (40-54%): <strong><?= number_format($stats['potential_matches']) ?></strong></span>
            </div>
        </div>
    </div>
    
    <!-- Calculation Panel -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- Main Action Card -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4">
                <h3 class="text-lg font-bold text-white flex items-center gap-2">
                    <i data-lucide="calculator" class="w-5 h-5"></i>
                    Match Calculation Engine
                </h3>
                <p class="text-blue-100 text-sm mt-1">Formula: Location (50) + Phase (20) + Grade (15) + Subject (15) = 100 points</p>
            </div>
            
            <div class="p-6">
                <!-- Progress Container (hidden by default) -->
                <div id="progress-container" class="hidden mb-6">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-3">
                            <div id="progress-spinner" class="w-8 h-8 border-3 border-blue-200 border-t-blue-600 rounded-full animate-spin"></div>
                            <div>
                                <p id="progress-status" class="font-semibold text-gray-900">Initializing...</p>
                                <p id="progress-detail" class="text-sm text-gray-500">Preparing calculation engine</p>
                            </div>
                        </div>
                        <div id="progress-percentage" class="text-2xl font-bold text-blue-600">0%</div>
                    </div>
                    
                    <div class="h-3 bg-gray-200 rounded-full overflow-hidden mb-4">
                        <div id="progress-bar" class="h-full bg-gradient-to-r from-blue-500 to-indigo-500 rounded-full transition-all duration-300" style="width: 0%"></div>
                    </div>
                    
                    <!-- Calculation Steps -->
                    <div id="calculation-steps" class="space-y-2 bg-gray-50 rounded-xl p-4">
                        <div id="step-1" class="calculation-step flex items-center gap-3 p-3 rounded-lg">
                            <div id="step-1-icon" class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-xs font-bold text-gray-500">1</div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-700">Loading user profiles</p>
                                <p id="step-1-detail" class="text-xs text-gray-500">Waiting...</p>
                            </div>
                        </div>
                        <div id="step-2" class="calculation-step flex items-center gap-3 p-3 rounded-lg">
                            <div id="step-2-icon" class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-xs font-bold text-gray-500">2</div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-700">Processing transfer requests</p>
                                <p id="step-2-detail" class="text-xs text-gray-500">Waiting...</p>
                            </div>
                        </div>
                        <div id="step-3" class="calculation-step flex items-center gap-3 p-3 rounded-lg">
                            <div id="step-3-icon" class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-xs font-bold text-gray-500">3</div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-700">Calculating match scores</p>
                                <p id="step-3-detail" class="text-xs text-gray-500">Waiting...</p>
                            </div>
                        </div>
                        <div id="step-4" class="calculation-step flex items-center gap-3 p-3 rounded-lg">
                            <div id="step-4-icon" class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-xs font-bold text-gray-500">4</div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-700">Saving results</p>
                                <p id="step-4-detail" class="text-xs text-gray-500">Waiting...</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Results Container (hidden by default) -->
                <div id="results-container" class="hidden mb-6">
                    <div id="results-content"></div>
                </div>
                
                <!-- Action Buttons -->
                <div id="action-buttons" class="flex flex-wrap gap-3">
                    <button id="btn-standard" onclick="runCalculation(false)" class="flex-1 px-6 py-4 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold text-sm transition flex items-center justify-center gap-2 shadow-lg shadow-blue-200">
                        <i data-lucide="play" class="w-5 h-5"></i>
                        Run Standard Calculation
                    </button>
                    <button id="btn-force" onclick="runCalculation(true)" class="px-6 py-4 bg-red-600 hover:bg-red-700 text-white rounded-xl font-bold text-sm transition flex items-center justify-center gap-2">
                        <i data-lucide="refresh-cw" class="w-5 h-5"></i>
                        Force Full Recalculation
                    </button>
                </div>
                
                <div class="mt-4 p-4 bg-amber-50 border border-amber-200 rounded-xl">
                    <div class="flex gap-3">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5"></i>
                        <div class="text-sm text-amber-800">
                            <p class="font-semibold">Force Full Recalculation</p>
                            <p class="text-amber-700">Clears ALL existing matches and rebuilds from scratch. Use this if matches are missing for users with multiple transfer requests. This may take 2-5 minutes.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Algorithm Info Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-600 to-teal-600 px-6 py-4">
                <h3 class="text-lg font-bold text-white flex items-center gap-2">
                    <i data-lucide="cpu" class="w-5 h-5"></i>
                    Algorithm v3.0.0
                </h3>
            </div>
            
            <div class="p-6 space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="text-sm text-gray-600">Location Match</span>
                        <span class="font-bold text-gray-900">50 pts</span>
                    </div>
                    <div class="text-xs text-gray-500 px-3">
                        Mutual region swap (35) + Circuit bonus (15)
                    </div>
                    
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="text-sm text-gray-600">Phase Match</span>
                        <span class="font-bold text-gray-900">20 pts</span>
                    </div>
                    <div class="text-xs text-gray-500 px-3">
                        Same phase (20) or Adjacent phase (10)
                    </div>
                    
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="text-sm text-gray-600">Grade Overlap</span>
                        <span class="font-bold text-gray-900">15 pts</span>
                    </div>
                    <div class="text-xs text-gray-500 px-3">
                        Intersection formula (common/min set)
                    </div>
                    
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="text-sm text-gray-600">Subject Overlap</span>
                        <span class="font-bold text-gray-900">15 pts</span>
                    </div>
                    <div class="text-xs text-gray-500 px-3">
                        Intersection formula (common/min set)
                    </div>
                </div>
                
                <div class="pt-4 border-t border-gray-200">
                    <p class="text-xs text-gray-500 mb-2">Quality Thresholds:</p>
                    <div class="space-y-1 text-xs">
                        <div class="flex justify-between"><span class="text-emerald-600">Excellent</span><span>85%+</span></div>
                        <div class="flex justify-between"><span class="text-blue-600">Good</span><span>70-84%</span></div>
                        <div class="flex justify-between"><span class="text-amber-600">Fair</span><span>55-69%</span></div>
                        <div class="flex justify-between"><span class="text-gray-600">Potential</span><span>40-54%</span></div>
                    </div>
                </div>
                
                <div class="pt-4 border-t border-gray-200">
                    <div class="flex items-center gap-2 text-sm text-emerald-700 bg-emerald-50 p-3 rounded-lg">
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                        <span>Multi-request optimization enabled</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Execution Log -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <i data-lucide="terminal" class="w-5 h-5 text-gray-400"></i>
                Execution Log
            </h3>
            <button onclick="clearLog()" class="px-3 py-1.5 text-xs font-semibold text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                Clear Log
            </button>
        </div>
        <div id="execution-log" class="bg-gray-900 p-4 h-64 overflow-y-auto font-mono text-xs text-green-400">
            <p class="log-entry text-gray-500">[System] Match Recalculation Tool ready. Click "Run Standard Calculation" or "Force Full Recalculation" to begin.</p>
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
let isRunning = false;
let logEntries = [];

function log(message, type = 'info') {
    const logEl = document.getElementById('execution-log');
    const timestamp = new Date().toLocaleTimeString();
    let colorClass = 'text-green-400';
    
    switch(type) {
        case 'error': colorClass = 'text-red-400'; break;
        case 'warning': colorClass = 'text-amber-400'; break;
        case 'success': colorClass = 'text-emerald-400'; break;
        case 'info': colorClass = 'text-blue-400'; break;
        case 'debug': colorClass = 'text-gray-500'; break;
    }
    
    const entry = document.createElement('p');
    entry.className = `log-entry ${colorClass}`;
    entry.textContent = `[${timestamp}] ${message}`;
    logEl.appendChild(entry);
    logEl.scrollTop = logEl.scrollHeight;
}

function clearLog() {
    const logEl = document.getElementById('execution-log');
    logEl.innerHTML = '<p class="log-entry text-gray-500">[System] Log cleared.</p>';
}

function updateProgress(percentage, status, detail) {
    document.getElementById('progress-percentage').textContent = `${percentage}%`;
    document.getElementById('progress-bar').style.width = `${percentage}%`;
    if (status) document.getElementById('progress-status').textContent = status;
    if (detail) document.getElementById('progress-detail').textContent = detail;
}

function updateStep(stepNum, status, detail) {
    const stepEl = document.getElementById(`step-${stepNum}`);
    const iconEl = document.getElementById(`step-${stepNum}-icon`);
    const detailEl = document.getElementById(`step-${stepNum}-detail`);
    
    stepEl.classList.remove('active', 'completed');
    
    if (status === 'active') {
        stepEl.classList.add('active');
        iconEl.className = 'w-6 h-6 rounded-full bg-blue-500 flex items-center justify-center text-xs font-bold text-white pulse-animation';
    } else if (status === 'completed') {
        stepEl.classList.add('completed');
        iconEl.innerHTML = '<i data-lucide="check" class="w-3 h-3"></i>';
        iconEl.className = 'w-6 h-6 rounded-full bg-green-500 flex items-center justify-center text-white';
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }
    
    if (detail) detailEl.textContent = detail;
}

function showResults(data) {
    const container = document.getElementById('results-content');
    
    let qualityHtml = '';
    if (data.quality_breakdown) {
        qualityHtml = `
            <div class="grid grid-cols-4 gap-2 mt-3">
                <div class="text-center p-2 bg-emerald-50 rounded-lg">
                    <p class="text-lg font-bold text-emerald-600">${data.quality_breakdown.excellent || 0}</p>
                    <p class="text-xs text-emerald-700">Excellent</p>
                </div>
                <div class="text-center p-2 bg-blue-50 rounded-lg">
                    <p class="text-lg font-bold text-blue-600">${data.quality_breakdown.good || 0}</p>
                    <p class="text-xs text-blue-700">Good</p>
                </div>
                <div class="text-center p-2 bg-amber-50 rounded-lg">
                    <p class="text-lg font-bold text-amber-600">${data.quality_breakdown.fair || 0}</p>
                    <p class="text-xs text-amber-700">Fair</p>
                </div>
                <div class="text-center p-2 bg-gray-100 rounded-lg">
                    <p class="text-lg font-bold text-gray-600">${data.quality_breakdown.potential || 0}</p>
                    <p class="text-xs text-gray-700">Potential</p>
                </div>
            </div>
        `;
    }
    
    container.innerHTML = `
        <div class="bg-gradient-to-r from-emerald-50 to-green-50 border border-emerald-200 rounded-xl p-6">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 bg-emerald-500 rounded-full flex items-center justify-center flex-shrink-0">
                    <i data-lucide="check" class="w-6 h-6 text-white"></i>
                </div>
                <div class="flex-1">
                    <h4 class="text-lg font-bold text-emerald-800">Calculation Completed Successfully!</h4>
                    <p class="text-sm text-emerald-700 mt-1">All matches have been recalculated with the v3.0.0 algorithm.</p>
                    
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4">
                        <div class="bg-white rounded-lg p-3 border border-emerald-200">
                            <p class="text-xs text-gray-500">Total Matches</p>
                            <p class="text-xl font-bold text-gray-900">${(data.total_matches || 0).toLocaleString()}</p>
                        </div>
                        <div class="bg-white rounded-lg p-3 border border-emerald-200">
                            <p class="text-xs text-gray-500">New Created</p>
                            <p class="text-xl font-bold text-green-600">${(data.new_matches || 0).toLocaleString()}</p>
                        </div>
                        <div class="bg-white rounded-lg p-3 border border-emerald-200">
                            <p class="text-xs text-gray-500">Users Processed</p>
                            <p class="text-xl font-bold text-blue-600">${(data.users_processed || 0).toLocaleString()}</p>
                        </div>
                        <div class="bg-white rounded-lg p-3 border border-emerald-200">
                            <p class="text-xs text-gray-500">Duration</p>
                            <p class="text-xl font-bold text-gray-900">${data.duration || 0}s</p>
                        </div>
                    </div>
                    
                    ${qualityHtml}
                </div>
            </div>
        </div>
    `;
    
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

async function runCalculation(forceFullRecalculation = false) {
    if (isRunning) {
        log('Calculation already in progress. Please wait.', 'warning');
        return;
    }
    
    isRunning = true;
    const btnStandard = document.getElementById('btn-standard');
    const btnForce = document.getElementById('btn-force');
    const progressContainer = document.getElementById('progress-container');
    const resultsContainer = document.getElementById('results-container');
    
    // Disable buttons
    btnStandard.disabled = true;
    btnForce.disabled = true;
    btnStandard.classList.add('opacity-50', 'cursor-not-allowed');
    btnForce.classList.add('opacity-50', 'cursor-not-allowed');
    
    // Show progress
    progressContainer.classList.remove('hidden');
    resultsContainer.classList.add('hidden');
    
    // Reset steps
    for (let i = 1; i <= 4; i++) {
        const stepEl = document.getElementById(`step-${i}`);
        const iconEl = document.getElementById(`step-${i}-icon`);
        const detailEl = document.getElementById(`step-${i}-detail`);
        stepEl.classList.remove('active', 'completed');
        iconEl.className = 'w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-xs font-bold text-gray-500';
        iconEl.textContent = i;
        detailEl.textContent = 'Waiting...';
    }
    
    log(`Starting ${forceFullRecalculation ? 'FORCE FULL' : 'standard'} match recalculation...`, 'info');
    
    try {
        // Step 1: Initialize
        updateStep(1, 'active', 'Loading user data...');
        updateProgress(10, 'Initializing', 'Loading user profiles and transfer requests');
        log('Step 1: Loading user profiles and transfer requests', 'debug');
        
        await sleep(500);
        updateStep(1, 'completed', 'User data loaded');
        
        // Step 2: Processing
        updateStep(2, 'active', 'Processing multi-request users...');
        updateProgress(30, 'Processing', 'Analyzing transfer request combinations');
        log('Step 2: Processing transfer requests', 'debug');
        
        await sleep(300);
        
        // Step 3: Calculating
        updateStep(2, 'completed', 'Transfer requests processed');
        updateStep(3, 'active', 'Calculating compatibility scores...');
        updateProgress(50, 'Calculating', 'Running match algorithm for all user pairs');
        log('Step 3: Running match calculation algorithm', 'debug');
        
        // Make API call
        log('Making API call to run-match-calculation.php...', 'debug');
        const response = await fetch(`${BASE_PATH}/api/admin/run-match-calculation.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                force_full_recalculation: forceFullRecalculation
            })
        });
        
        // Check if response is OK
        if (!response.ok) {
            log(`HTTP Error: ${response.status} ${response.statusText}`, 'error');
        }
        
        // Get response text first to debug non-JSON responses
        const responseText = await response.text();
        
        // Try to parse as JSON
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            // Response is not valid JSON - likely an HTML error page
            log('Server returned non-JSON response (likely PHP error)', 'error');
            log('Response preview: ' + responseText.substring(0, 200), 'debug');
            
            // Try to extract error message from HTML
            let errorMessage = 'Server returned an invalid response. Check PHP error logs.';
            const titleMatch = responseText.match(/<title>(.*?)<\/title>/i);
            const h1Match = responseText.match(/<h1[^>]*>(.*?)<\/h1>/i);
            if (titleMatch) errorMessage = 'Server Error: ' + titleMatch[1];
            else if (h1Match) errorMessage = 'Server Error: ' + h1Match[1];
            
            throw new Error(errorMessage);
        }
        
        updateProgress(80, 'Processing results', 'Analyzing calculation output');
        
        // Step 4: Saving
        updateStep(3, 'completed', `${(data.matches_created || 0).toLocaleString()} matches calculated`);
        updateStep(4, 'active', 'Saving results...');
        
        await sleep(300);
        
        if (data.success) {
            updateStep(4, 'completed', 'Results saved to database');
            updateProgress(100, 'Complete!', 'Match recalculation finished successfully');
            
            log(`Calculation completed: ${data.total_matches} total matches`, 'success');
            log(`New matches: ${data.new_matches}, Updated: ${data.updated_matches || 0}`, 'info');
            log(`Users processed: ${data.users_processed}, Duration: ${data.duration}s`, 'info');
            
            // Get quality breakdown
            try {
                const statsResponse = await fetch(`${BASE_PATH}/api/admin/match-diagnostics.php?action=stats`);
                const statsData = await statsResponse.json();
                if (statsData.success) {
                    data.quality_breakdown = statsData.quality_breakdown;
                }
            } catch (e) {
                // Non-critical
            }
            
            // Show results
            resultsContainer.classList.remove('hidden');
            showResults(data);
            
        } else {
            throw new Error(data.message || 'Calculation failed');
        }
        
    } catch (error) {
        log(`Error: ${error.message}`, 'error');
        updateProgress(0, 'Error', error.message);
        
        document.getElementById('results-content').innerHTML = `
            <div class="bg-red-50 border border-red-200 rounded-xl p-4">
                <div class="flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5"></i>
                    <div>
                        <p class="font-semibold text-red-800">Calculation Failed</p>
                        <p class="text-sm text-red-700 mt-1">${error.message}</p>
                    </div>
                </div>
            </div>
        `;
        resultsContainer.classList.remove('hidden');
        if (typeof lucide !== 'undefined') lucide.createIcons();
        
    } finally {
        isRunning = false;
        btnStandard.disabled = false;
        btnForce.disabled = false;
        btnStandard.classList.remove('opacity-50', 'cursor-not-allowed');
        btnForce.classList.remove('opacity-50', 'cursor-not-allowed');
    }
}

function sleep(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
}

// Initialize icons
document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') lucide.createIcons();
});
</script>

<?php
$layout->renderFooter();
?>
