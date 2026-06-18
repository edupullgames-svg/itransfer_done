<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';
require_once __DIR__ . '/../includes/ImprovedMatchingEngine.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Recalculate Match Scores')
       ->setPageDescription('Apply the new matching algorithm to all users')
       ->setSidebarActive('settings')
       ->addBreadcrumb('Settings', BASE_PATH . '/admin/settings.php')
       ->addBreadcrumb('Recalculate Match Scores');

// Check if running recalculation
$runRecalculation = isset($_GET['action']) && $_GET['action'] === 'run';
$batchSize = isset($_GET['batch']) ? (int)$_GET['batch'] : 50;
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

$recalculationResults = null;

if ($runRecalculation) {
    try {
        set_time_limit(300); // 5 minutes per batch
        
        $recalculationResults = [
            'timestamp' => date('Y-m-d H:i:s'),
            'batch_size' => $batchSize,
            'offset' => $offset,
            'processed' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => [],
            'statistics' => [],
            'next_offset' => null,
            'complete' => false
        ];
        
        // Get total users
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'");
        $totalUsers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Get batch of users
        $stmt = $pdo->prepare("
            SELECT id, name, role 
            FROM users 
            WHERE status = 'active' 
            ORDER BY id 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$batchSize, $offset]);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $matchingEngine = new ImprovedMatchingEngine($pdo);
        
        foreach ($users as $user) {
            try {
                // Skip if not a teacher or principal
                if (!in_array($user['role'], ['teacher', 'principal'])) {
                    $recalculationResults['skipped']++;
                    continue;
                }
                
                // Recalculate matches for this user
                $matchingEngine->calculateMatchesForUser($user['id']);
                
                $recalculationResults['processed']++;
                $recalculationResults['updated']++;
                
            } catch (Exception $e) {
                $recalculationResults['errors'][] = "User {$user['id']}: " . $e->getMessage();
                $recalculationResults['processed']++;
            }
        }
        
        // Determine if complete
        $nextOffset = $offset + $batchSize;
        $recalculationResults['complete'] = $nextOffset >= $totalUsers;
        $recalculationResults['next_offset'] = $recalculationResults['complete'] ? null : $nextOffset;
        $recalculationResults['total_users'] = $totalUsers;
        $recalculationResults['progress_percent'] = min(100, round(($nextOffset / $totalUsers) * 100, 1));
        
        // Get statistics
        $stmt = $pdo->query("
            SELECT 
                COUNT(*) as total_matches,
                AVG(total_score) as avg_score,
                MAX(total_score) as max_score,
                SUM(CASE WHEN multi_phase_bonus > 0 THEN 1 ELSE 0 END) as multi_phase_matches
            FROM match_scores
        ");
        $recalculationResults['statistics'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        $recalculationResults = [
            'error' => $e->getMessage()
        ];
    }
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Page Header -->
    <div class="bg-gradient-to-br from-green-600 via-green-700 to-green-800 rounded-2xl shadow-xl overflow-hidden">
        <div class="relative z-10 p-8">
            <h1 class="text-3xl font-bold text-white mb-2">Recalculate Match Scores</h1>
            <p class="text-green-100">Apply the new multi-phase matching algorithm to all users</p>
        </div>
    </div>

    <?php if ($recalculationResults && isset($recalculationResults['error'])): ?>
        <!-- Error Display -->
        <div class="bg-red-50 border border-red-200 rounded-lg p-6">
            <div class="flex items-start">
                <i data-lucide="alert-circle" class="w-6 h-6 text-red-600 mt-0.5 mr-3 flex-shrink-0"></i>
                <div>
                    <h3 class="text-lg font-semibold text-red-900 mb-2">Recalculation Failed</h3>
                    <p class="text-red-700"><?= htmlspecialchars($recalculationResults['error']) ?></p>
                </div>
            </div>
        </div>
    <?php elseif ($recalculationResults): ?>
        <!-- Progress Display -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Progress</h2>
            
            <div class="mb-6">
                <div class="flex justify-between text-sm text-gray-600 mb-2">
                    <span>Processing users...</span>
                    <span><?= $recalculationResults['progress_percent'] ?>%</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-4">
                    <div class="bg-green-600 h-4 rounded-full transition-all" style="width: <?= $recalculationResults['progress_percent'] ?>%"></div>
                </div>
                <div class="text-sm text-gray-600 mt-2">
                    Processed: <?= number_format($offset + $recalculationResults['processed']) ?> / <?= number_format($recalculationResults['total_users']) ?> users
                </div>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                <div class="bg-green-50 rounded-lg p-4">
                    <div class="text-2xl font-bold text-green-900"><?= number_format($recalculationResults['updated']) ?></div>
                    <div class="text-sm text-green-700">Updated</div>
                </div>
                <div class="bg-gray-50 rounded-lg p-4">
                    <div class="text-2xl font-bold text-gray-900"><?= number_format($recalculationResults['skipped']) ?></div>
                    <div class="text-sm text-gray-700">Skipped</div>
                </div>
                <div class="bg-red-50 rounded-lg p-4">
                    <div class="text-2xl font-bold text-red-900"><?= count($recalculationResults['errors']) ?></div>
                    <div class="text-sm text-red-700">Errors</div>
                </div>
            </div>
            
            <?php if (!$recalculationResults['complete']): ?>
                <div class="flex gap-4">
                    <a href="?action=run&offset=<?= $recalculationResults['next_offset'] ?>&batch=<?= $batchSize ?>" 
                       class="flex-1 inline-flex items-center justify-center px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors font-semibold">
                        <i data-lucide="play" class="w-5 h-5 mr-2"></i>
                        Continue Next Batch
                    </a>
                    <a href="phase-system-integration.php" 
                       class="px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors font-semibold">
                        Pause
                    </a>
                </div>
                <div class="mt-4 text-sm text-gray-600 bg-blue-50 border border-blue-200 rounded p-3">
                    <i data-lucide="info" class="w-4 h-4 inline mr-1"></i>
                    Click "Continue Next Batch" to process the next <?= $batchSize ?> users
                </div>
            <?php else: ?>
                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <div class="flex items-center text-green-800">
                        <i data-lucide="check-circle" class="w-6 h-6 mr-2"></i>
                        <span class="font-semibold">Recalculation Complete!</span>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Statistics -->
        <?php if ($recalculationResults['statistics']): ?>
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">Match Statistics</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-blue-50 rounded-lg p-4">
                        <div class="text-2xl font-bold text-blue-900">
                            <?= number_format($recalculationResults['statistics']['total_matches']) ?>
                        </div>
                        <div class="text-sm text-blue-700">Total Matches</div>
                    </div>
                    <div class="bg-purple-50 rounded-lg p-4">
                        <div class="text-2xl font-bold text-purple-900">
                            <?= number_format($recalculationResults['statistics']['avg_score'], 1) ?>
                        </div>
                        <div class="text-sm text-purple-700">Average Score</div>
                    </div>
                    <div class="bg-green-50 rounded-lg p-4">
                        <div class="text-2xl font-bold text-green-900">
                            <?= number_format($recalculationResults['statistics']['max_score'], 1) ?>
                        </div>
                        <div class="text-sm text-green-700">Max Score</div>
                    </div>
                    <div class="bg-orange-50 rounded-lg p-4">
                        <div class="text-2xl font-bold text-orange-900">
                            <?= number_format($recalculationResults['statistics']['multi_phase_matches']) ?>
                        </div>
                        <div class="text-sm text-orange-700">Multi-Phase Matches</div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Errors -->
        <?php if (!empty($recalculationResults['errors'])): ?>
            <div class="bg-red-50 border border-red-200 rounded-lg p-6">
                <h2 class="text-xl font-bold text-red-900 mb-4">Errors (<?= count($recalculationResults['errors']) ?>)</h2>
                <div class="max-h-64 overflow-y-auto">
                    <ul class="space-y-2 text-sm text-red-700">
                        <?php foreach ($recalculationResults['errors'] as $error): ?>
                            <li class="font-mono"><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <!-- Start Form -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Configuration</h2>
            
            <form method="GET" class="space-y-4">
                <input type="hidden" name="action" value="run">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Batch Size</label>
                    <select name="batch" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        <option value="25">25 users per batch (safer)</option>
                        <option value="50" selected>50 users per batch (recommended)</option>
                        <option value="100">100 users per batch (faster)</option>
                    </select>
                    <p class="mt-1 text-sm text-gray-600">Smaller batches are safer but slower</p>
                </div>
                
                <button type="submit" class="w-full inline-flex items-center justify-center px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors font-semibold">
                    <i data-lucide="play" class="w-5 h-5 mr-2"></i>
                    Start Recalculation
                </button>
            </form>
        </div>

        <!-- Information -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
            <div class="flex items-start">
                <i data-lucide="info" class="w-6 h-6 text-blue-600 mt-0.5 mr-3 flex-shrink-0"></i>
                <div>
                    <h3 class="text-lg font-semibold text-blue-900 mb-2">What This Does</h3>
                    <ul class="list-disc list-inside space-y-2 text-blue-700">
                        <li><strong>Recalculates all match scores</strong> using the new ImprovedMatchingEngine</li>
                        <li><strong>Uses explicit phase data</strong> from user_phase_assignments table</li>
                        <li><strong>Applies multi-phase bonus</strong> (+10 points for flexible teachers)</li>
                        <li><strong>Phase-aware subject scoring</strong> (subjects matched within same phase)</li>
                        <li><strong>Processes in batches</strong> to avoid server timeout</li>
                    </ul>
                    <div class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded">
                        <strong class="text-yellow-900">Note:</strong> 
                        <span class="text-yellow-800">This process may take several minutes depending on the number of users. You can pause and resume at any time.</span>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    lucide.createIcons();
</script>

<?php $layout->renderFooter(); ?>
