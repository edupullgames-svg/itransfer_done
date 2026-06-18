<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Phase System Integration')
       ->setPageDescription('Verify and integrate the new phase management system')
       ->setSidebarActive('settings')
       ->addBreadcrumb('Settings', BASE_PATH . '/admin/settings.php')
       ->addBreadcrumb('Phase System Integration');

// Check if running verification
$runVerification = isset($_GET['action']) && $_GET['action'] === 'verify';
$verificationResults = null;

if ($runVerification) {
    try {
        $verificationResults = [
            'timestamp' => date('Y-m-d H:i:s'),
            'migrations' => [],
            'statistics' => [],
            'consistency' => [],
            'warnings' => [],
            'checklist' => []
        ];
        
        // Check Migration 020: Phase Validation Layer
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM phase_grade_mapping");
        $phaseGradeMappingCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        $verificationResults['migrations'][] = [
            'name' => 'Migration 020: Phase Validation Layer',
            'status' => $phaseGradeMappingCount > 0 ? 'success' : 'failed',
            'details' => "$phaseGradeMappingCount phase-grade mappings found"
        ];
        
        // Check Migration 021: Unified Teaching Profiles
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM user_teaching_profiles");
        $profilesCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        $verificationResults['migrations'][] = [
            'name' => 'Migration 021: Unified Teaching Profiles',
            'status' => $profilesCount > 0 ? 'success' : 'failed',
            'details' => "$profilesCount teaching profiles created"
        ];
        
        // Check Migration 022: Complete System Integration
        $stmt = $pdo->query("SHOW COLUMNS FROM user_phase_assignments LIKE 'is_primary_assignment'");
        $hasPrimaryColumn = $stmt->rowCount() > 0;
        $verificationResults['migrations'][] = [
            'name' => 'Migration 022: Complete System Integration',
            'status' => $hasPrimaryColumn ? 'success' : 'failed',
            'details' => $hasPrimaryColumn ? 'Primary assignment tracking enabled' : 'Column missing'
        ];
        
        // Multi-phase statistics
        $stmt = $pdo->query("
            SELECT 
                phase,
                COUNT(DISTINCT user_id) as total_users,
                SUM(CASE WHEN is_primary_assignment = 1 THEN 1 ELSE 0 END) as primary_count,
                SUM(CASE WHEN is_primary_assignment = 0 THEN 1 ELSE 0 END) as secondary_count
            FROM user_phase_assignments
            GROUP BY phase
            ORDER BY total_users DESC
        ");
        $verificationResults['statistics'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Find multi-phase users
        $stmt = $pdo->query("
            SELECT COUNT(DISTINCT user_id) as count
            FROM user_phase_assignments
            GROUP BY user_id
            HAVING COUNT(DISTINCT phase) > 1
        ");
        $multiPhaseUsers = $stmt->rowCount();
        $verificationResults['statistics'][] = [
            'phase' => 'Multi-Phase Teachers',
            'total_users' => $multiPhaseUsers,
            'primary_count' => 0,
            'secondary_count' => 0
        ];
        
        // Data consistency checks
        $stmt = $pdo->query("
            SELECT COUNT(*) as count 
            FROM user_phase_assignments upa
            LEFT JOIN phase_grade_mapping pgm 
                ON upa.phase = pgm.phase AND upa.grade_level = pgm.grade_level
            WHERE pgm.phase IS NULL
        ");
        $invalidAssignments = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        $verificationResults['consistency'][] = [
            'check' => 'Invalid Phase-Grade Combinations',
            'status' => $invalidAssignments == 0 ? 'passed' : 'failed',
            'count' => $invalidAssignments
        ];
        
        // Check orphaned assignments
        $stmt = $pdo->query("
            SELECT COUNT(*) as count 
            FROM user_phase_assignments upa
            LEFT JOIN users u ON upa.user_id = u.id
            WHERE u.id IS NULL
        ");
        $orphanedAssignments = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        $verificationResults['consistency'][] = [
            'check' => 'Orphaned Phase Assignments',
            'status' => $orphanedAssignments == 0 ? 'passed' : 'warning',
            'count' => $orphanedAssignments
        ];
        
        // Warnings
        if ($invalidAssignments > 0) {
            $verificationResults['warnings'][] = "Found $invalidAssignments invalid phase-grade combinations that need cleanup";
        }
        if ($orphanedAssignments > 0) {
            $verificationResults['warnings'][] = "Found $orphanedAssignments orphaned assignments (users deleted but assignments remain)";
        }
        
        // Integration checklist
        $verificationResults['checklist'] = [
            [
                'task' => 'Update Admin User Detail Page',
                'file' => 'admin/user-detail.php',
                'status' => 'pending',
                'description' => 'Integrate multi-phase editor JavaScript'
            ],
            [
                'task' => 'Update User Dashboard',
                'file' => 'views/dashboard/edit-phases.php',
                'status' => 'pending',
                'description' => 'Connect to new TeachingProfileService API'
            ],
            [
                'task' => 'Update Matching Engine',
                'file' => 'includes/MatchingEngine.php',
                'status' => 'pending',
                'description' => 'Replace with ImprovedMatchingEngine'
            ],
            [
                'task' => 'Recalculate Match Scores',
                'file' => 'Run from admin panel',
                'status' => 'pending',
                'description' => 'Apply new algorithm to all existing matches'
            ]
        ];
        
    } catch (Exception $e) {
        $verificationResults = [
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
    <div class="bg-gradient-to-br from-blue-600 via-blue-700 to-blue-800 rounded-2xl shadow-xl overflow-hidden">
        <div class="relative z-10 p-8">
            <h1 class="text-3xl font-bold text-white mb-2">Phase System Integration</h1>
            <p class="text-blue-100">Verify and integrate the new multi-phase teaching management system</p>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex flex-col sm:flex-row gap-4">
            <a href="?action=verify" class="inline-flex items-center justify-center px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-semibold">
                <i data-lucide="check-circle" class="w-5 h-5 mr-2"></i>
                Run Verification
            </a>
            <a href="phase-system-recalculate.php" class="inline-flex items-center justify-center px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors font-semibold">
                <i data-lucide="refresh-cw" class="w-5 h-5 mr-2"></i>
                Recalculate Matches
            </a>
            <a href="dashboard.php" class="inline-flex items-center justify-center px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors font-semibold">
                <i data-lucide="arrow-left" class="w-5 h-5 mr-2"></i>
                Back to Dashboard
            </a>
        </div>
    </div>

    <?php if ($verificationResults && isset($verificationResults['error'])): ?>
        <!-- Error Display -->
        <div class="bg-red-50 border border-red-200 rounded-lg p-6">
            <div class="flex items-start">
                <i data-lucide="alert-circle" class="w-6 h-6 text-red-600 mt-0.5 mr-3 flex-shrink-0"></i>
                <div>
                    <h3 class="text-lg font-semibold text-red-900 mb-2">Verification Failed</h3>
                    <p class="text-red-700"><?= htmlspecialchars($verificationResults['error']) ?></p>
                </div>
            </div>
        </div>
    <?php elseif ($verificationResults): ?>
        <!-- Migration Status -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Migration Status</h2>
            <div class="space-y-3">
                <?php foreach ($verificationResults['migrations'] as $migration): ?>
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <?php if ($migration['status'] === 'success'): ?>
                                <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center mr-3">
                                    <i data-lucide="check" class="w-5 h-5 text-green-600"></i>
                                </div>
                            <?php else: ?>
                                <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center mr-3">
                                    <i data-lucide="x" class="w-5 h-5 text-red-600"></i>
                                </div>
                            <?php endif; ?>
                            <div>
                                <div class="font-semibold text-gray-900"><?= htmlspecialchars($migration['name']) ?></div>
                                <div class="text-sm text-gray-600"><?= htmlspecialchars($migration['details']) ?></div>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-sm font-medium <?= $migration['status'] === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                            <?= ucfirst($migration['status']) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Statistics -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Multi-Phase Statistics</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">Phase</th>
                            <th class="text-right py-3 px-4 font-semibold text-gray-700">Total Users</th>
                            <th class="text-right py-3 px-4 font-semibold text-gray-700">Primary</th>
                            <th class="text-right py-3 px-4 font-semibold text-gray-700">Secondary</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($verificationResults['statistics'] as $stat): ?>
                            <tr class="border-b border-gray-100 hover:bg-gray-50">
                                <td class="py-3 px-4 font-medium text-gray-900"><?= htmlspecialchars($stat['phase']) ?></td>
                                <td class="py-3 px-4 text-right text-gray-700"><?= number_format($stat['total_users'] ?? $stat['count'] ?? 0) ?></td>
                                <td class="py-3 px-4 text-right text-gray-700"><?= number_format($stat['primary_count']) ?></td>
                                <td class="py-3 px-4 text-right text-gray-700"><?= number_format($stat['secondary_count']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Consistency Checks -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Data Consistency Checks</h2>
            <div class="space-y-3">
                <?php foreach ($verificationResults['consistency'] as $check): ?>
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <?php if ($check['status'] === 'passed'): ?>
                                <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center mr-3">
                                    <i data-lucide="check" class="w-5 h-5 text-green-600"></i>
                                </div>
                            <?php else: ?>
                                <div class="w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center mr-3">
                                    <i data-lucide="alert-triangle" class="w-5 h-5 text-yellow-600"></i>
                                </div>
                            <?php endif; ?>
                            <div>
                                <div class="font-semibold text-gray-900"><?= htmlspecialchars($check['check']) ?></div>
                                <div class="text-sm text-gray-600">Found: <?= number_format($check['count']) ?> issues</div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Warnings -->
        <?php if (!empty($verificationResults['warnings'])): ?>
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6">
                <div class="flex items-start">
                    <i data-lucide="alert-triangle" class="w-6 h-6 text-yellow-600 mt-0.5 mr-3 flex-shrink-0"></i>
                    <div>
                        <h3 class="text-lg font-semibold text-yellow-900 mb-2">Warnings</h3>
                        <ul class="list-disc list-inside space-y-1 text-yellow-700">
                            <?php foreach ($verificationResults['warnings'] as $warning): ?>
                                <li><?= htmlspecialchars($warning) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Integration Checklist -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Integration Checklist</h2>
            <div class="space-y-3">
                <?php foreach ($verificationResults['checklist'] as $item): ?>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <div class="flex items-start justify-between mb-2">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($item['task']) ?></div>
                            <span class="px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                                Pending
                            </span>
                        </div>
                        <div class="text-sm text-gray-600 mb-1">
                            <strong>File:</strong> <code class="bg-gray-200 px-2 py-1 rounded"><?= htmlspecialchars($item['file']) ?></code>
                        </div>
                        <div class="text-sm text-gray-600">
                            <?= htmlspecialchars($item['description']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else: ?>
        <!-- Instructions -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
            <div class="flex items-start">
                <i data-lucide="info" class="w-6 h-6 text-blue-600 mt-0.5 mr-3 flex-shrink-0"></i>
                <div>
                    <h3 class="text-lg font-semibold text-blue-900 mb-2">How to Use</h3>
                    <ol class="list-decimal list-inside space-y-2 text-blue-700">
                        <li><strong>Run Verification:</strong> Click the "Run Verification" button to check migration status and data consistency</li>
                        <li><strong>Review Results:</strong> Check migration status, statistics, and warnings</li>
                        <li><strong>Fix Issues:</strong> Address any warnings or failed checks before proceeding</li>
                        <li><strong>Recalculate Matches:</strong> Once verified, run the match recalculation to apply the new algorithm</li>
                    </ol>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    lucide.createIcons();
</script>

<?php $layout->renderFooter(); ?>
