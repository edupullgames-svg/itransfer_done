<?php
/**
 * Match Diagnostic Tool v3.1
 * Enterprise-Grade User Match Analysis System with Real-Time Preview
 * 
 * v3.1 Changes:
 * - Now uses UnifiedMatchingEngine v2.6.0 which reads from normalized tables (AUTHORITATIVE)
 * - Fixed critical bug where stale profiles table data was used instead of user_grades/user_subjects
 * - Shows data source verification (profiles JSON vs normalized tables)
 * 
 * Features:
 * - User profile, plan, transfer requests, phases, grades, subjects
 * - Match counts at all thresholds (40, 45, 50, 65, 75, 90)
 * - Detailed match list with phase compatibility analysis
 * - Badge vs API count discrepancy explanation
 * - Data issue recommendations
 * - REAL-TIME match calculation preview
 * - Compare two users side-by-side
 * - Live score recalculation
 * - Multi-request match analysis
 * 
 * Access: /admin/match-diagnostic.php or /admin/match-diagnostic.php?uid=795
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';
require_once __DIR__ . '/../includes/PlanHelper.php';
require_once __DIR__ . '/../includes/UnifiedMatchingEngine.php';

// Check authentication
if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    header('Location: /login.php');
    exit;
}

$adminUser = Auth::user();
$layout = new AdminLayout($pdo, 'Match Diagnostic Tool v3.1', 'matches', $adminUser);
$layout->setPageDescription('Advanced diagnostics with real-time match preview and analysis');
$layout->renderHeader();
$layout->renderNavigation();

$userId = isset($_GET['uid']) ? (int)$_GET['uid'] : null;
$compareUserId = isset($_GET['compare']) ? (int)$_GET['compare'] : null;
$diagnostic = null;
$comparison = null;
$error = null;

// Initialize matching engine for real-time calculations
$matchingEngine = new UnifiedMatchingEngine($pdo);

// If user ID provided, run diagnostic
if ($userId) {
    try {
        $diagnostic = runDiagnostic($pdo, $userId, $matchingEngine);
        
        // If comparing two users, run comparison
        if ($compareUserId) {
            $comparison = runComparison($pdo, $userId, $compareUserId, $matchingEngine);
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

function runDiagnostic($pdo, $userId, $matchingEngine) {
    $diagnostic = [];
    
    // 1. Get user info
    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.email, u.role, u.status, u.approval_status, u.created_at,
               p.primary_teaching_phase, p.teaching_phases, p.grades_taught, p.subjects_taught
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        throw new Exception("User ID $userId not found");
    }
    
    $diagnostic['user'] = $user;
    
    // 2. Get user's plan
    $userPlan = PlanHelper::getUserPlan($pdo, $userId);
    $isPremium = PlanHelper::isPremium($userPlan);
    $isStandard = PlanHelper::isStandard($userPlan);
    // v2.6.0: Adjusted thresholds to match /api/transfer/matches.php
    // Premium: 50% | Standard: 40% | Free: 35%
    $minScore = $isPremium ? 50 : ($isStandard ? 40 : 35);
    
    $diagnostic['plan'] = [
        'current_plan' => $userPlan,
        'is_premium' => $isPremium,
        'is_standard' => $isStandard,
        'min_score_threshold' => $minScore
    ];
    
    // 3. Get user's transfer requests - ALL of them for multi-request analysis
    $stmt = $pdo->prepare("
        SELECT tr.id, tr.status, tr.created_at,
               cr.name as current_region, cc.name as current_circuit, cs.name as current_school,
               dr.name as desired_region, dc.name as desired_circuit, ds.name as desired_school,
               tr.current_region_id, tr.current_circuit_id, tr.desired_region_id, tr.desired_circuit_id
        FROM transfer_requests tr
        LEFT JOIN regions cr ON tr.current_region_id = cr.id
        LEFT JOIN circuits cc ON tr.current_circuit_id = cc.id
        LEFT JOIN schools cs ON tr.current_school_id = cs.id
        LEFT JOIN regions dr ON tr.desired_region_id = dr.id
        LEFT JOIN circuits dc ON tr.desired_circuit_id = dc.id
        LEFT JOIN schools ds ON tr.desired_school_id = ds.id
        WHERE tr.user_id = ?
        ORDER BY tr.status = 'active' DESC, tr.created_at DESC
    ");
    $stmt->execute([$userId]);
    $diagnostic['transfer_requests'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 4. Get user's phases
    $stmt = $pdo->prepare("SELECT DISTINCT phase FROM user_phase_assignments WHERE user_id = ?");
    $stmt->execute([$userId]);
    $diagnostic['user_phases'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // 5. Get user's grades
    $stmt = $pdo->prepare("SELECT DISTINCT grade_level FROM user_grades WHERE user_id = ? ORDER BY grade_level");
    $stmt->execute([$userId]);
    $diagnostic['user_grades'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // 6. Get user's subjects
    $stmt = $pdo->prepare("
        SELECT DISTINCT s.name 
        FROM user_subjects us 
        JOIN subjects s ON us.subject_id = s.id 
        WHERE us.user_id = ?
        ORDER BY s.name
    ");
    $stmt->execute([$userId]);
    $diagnostic['user_subjects'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // 7. Count matches at different thresholds using CORRECTED query (LEFT JOIN with EXISTS fallback)
    $thresholds = [40, 45, 50, 65, 75, 90, 100];
    $matchCounts = [];
    
    foreach ($thresholds as $threshold) {
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT 
                CASE WHEN ms.user_a_id = ? THEN ms.user_b_id ELSE ms.user_a_id END
            ) as count
            FROM match_scores ms
            INNER JOIN users ua ON ms.user_a_id = ua.id
            INNER JOIN users ub ON ms.user_b_id = ub.id
            LEFT JOIN transfer_requests tra ON ms.request_a_id = tra.id
            LEFT JOIN transfer_requests trb ON ms.request_b_id = trb.id
            WHERE (ms.user_a_id = ? OR ms.user_b_id = ?)
            AND ms.user_a_id != ms.user_b_id
            AND ua.approval_status = 'approved'
            AND ub.approval_status = 'approved'
            AND ua.status = 'active'
            AND ub.status = 'active'
            AND UPPER(TRIM(ua.role)) = UPPER(TRIM(ub.role))
            AND ms.total_score >= ?
            AND (
                (tra.status = 'active' AND trb.status = 'active')
                OR (
                    EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = ms.user_a_id AND status = 'active')
                    AND EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = ms.user_b_id AND status = 'active')
                )
            )
        ");
        $stmt->execute([$userId, $userId, $userId, $threshold]);
        $matchCounts[$threshold] = (int)$stmt->fetchColumn();
    }
    $diagnostic['match_counts'] = $matchCounts;
    
    // 8. Get detailed match list with real-time recalculation option
    $stmt = $pdo->prepare("
        SELECT 
            ms.id,
            ms.user_a_id,
            ms.user_b_id,
            ms.request_a_id,
            ms.request_b_id,
            CASE WHEN ms.user_a_id = ? THEN ms.user_b_id ELSE ms.user_a_id END as match_user_id,
            CASE WHEN ms.user_a_id = ? THEN ub.name ELSE ua.name END as match_user_name,
            CASE WHEN ms.user_a_id = ? THEN ub.email ELSE ua.email END as match_user_email,
            ms.total_score,
            ms.phase_score,
            ms.subject_score,
            ms.location_score,
            ms.grade_score,
            ms.match_quality,
            ms.phase_breakdown,
            ms.created_at,
            ms.updated_at
        FROM match_scores ms
        INNER JOIN users ua ON ms.user_a_id = ua.id
        INNER JOIN users ub ON ms.user_b_id = ub.id
        LEFT JOIN transfer_requests tra ON ms.request_a_id = tra.id
        LEFT JOIN transfer_requests trb ON ms.request_b_id = trb.id
        WHERE (ms.user_a_id = ? OR ms.user_b_id = ?)
        AND ms.user_a_id != ms.user_b_id
        AND ua.approval_status = 'approved'
        AND ub.approval_status = 'approved'
        AND ms.total_score >= ?
        AND (
            (tra.status = 'active' AND trb.status = 'active')
            OR (
                EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = ms.user_a_id AND status = 'active')
                AND EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = ms.user_b_id AND status = 'active')
            )
        )
        ORDER BY ms.total_score DESC
        LIMIT 100
    ");
    $stmt->execute([$userId, $userId, $userId, $userId, $userId, $minScore]);
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 9. Enhanced phase compatibility analysis with multi-request support
    $phaseAdjacency = [
        'Junior Primary' => ['Upper Primary'],
        'Upper Primary' => ['Junior Primary', 'Junior Secondary'],
        'Junior Secondary' => ['Upper Primary', 'Senior Secondary'],
        'Senior Secondary' => ['Junior Secondary']
    ];
    
    $userPhases = $diagnostic['user_phases'];
    $detailedMatches = [];
    $passCount = 0;
    $failCount = 0;
    
    foreach ($matches as $match) {
        $matchUserId = $match['match_user_id'];
        
        // Get match user's grades
        $gradesStmt = $pdo->prepare("SELECT DISTINCT grade_level FROM user_grades WHERE user_id = ?");
        $gradesStmt->execute([$matchUserId]);
        $matchGrades = $gradesStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get match user's subjects
        $subjectsStmt = $pdo->prepare("
            SELECT DISTINCT s.name FROM user_subjects us 
            JOIN subjects s ON us.subject_id = s.id WHERE us.user_id = ?
        ");
        $subjectsStmt->execute([$matchUserId]);
        $matchSubjects = $subjectsStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get match user's transfer requests count
        $requestsStmt = $pdo->prepare("SELECT COUNT(*) FROM transfer_requests WHERE user_id = ? AND status = 'active'");
        $requestsStmt->execute([$matchUserId]);
        $matchRequestCount = (int)$requestsStmt->fetchColumn();
        
        // Calculate phases from grades
        $matchPhases = [];
        if (!empty($matchGrades)) {
            $grades = array_map('intval', $matchGrades);
            if (array_intersect($grades, [1,2,3])) $matchPhases[] = "Junior Primary";
            if (array_intersect($grades, [4,5,6,7])) $matchPhases[] = "Upper Primary";
            if (array_intersect($grades, [8,9])) $matchPhases[] = "Junior Secondary";
            if (array_intersect($grades, [10,11,12])) $matchPhases[] = "Senior Secondary";
        }
        
        // Check phase compatibility
        $hasRelevantPhase = false;
        $phaseFilterReason = 'no_user_phases';
        
        if (!empty($userPhases) && !empty($matchPhases)) {
            foreach ($userPhases as $userPhase) {
                if (in_array($userPhase, $matchPhases)) {
                    $hasRelevantPhase = true;
                    $phaseFilterReason = "Direct: $userPhase";
                    break;
                }
                $adjacentPhases = $phaseAdjacency[$userPhase] ?? [];
                foreach ($adjacentPhases as $adjacentPhase) {
                    if (in_array($adjacentPhase, $matchPhases)) {
                        $hasRelevantPhase = true;
                        $phaseFilterReason = "Adjacent: $userPhase -> $adjacentPhase";
                        break 2;
                    }
                }
            }
            if (!$hasRelevantPhase) {
                $phaseFilterReason = "Incompatible phases";
            }
        } elseif (empty($matchPhases)) {
            $hasRelevantPhase = true;
            $phaseFilterReason = 'Match has no phases';
        } elseif (empty($userPhases)) {
            $hasRelevantPhase = true;
            $phaseFilterReason = 'User has no phases';
        }
        
        // Check subject overlap
        $subjectOverlap = array_intersect($diagnostic['user_subjects'], $matchSubjects);
        $gradeOverlap = array_intersect($diagnostic['user_grades'], $matchGrades);
        
        $wouldPassFilter = !$isPremium || $hasRelevantPhase;
        
        if ($wouldPassFilter) $passCount++;
        else $failCount++;
        
        $match['match_grades'] = $matchGrades;
        $match['match_subjects'] = $matchSubjects;
        $match['match_phases'] = $matchPhases;
        $match['match_request_count'] = $matchRequestCount;
        $match['phase_compatible'] = $hasRelevantPhase;
        $match['phase_reason'] = $phaseFilterReason;
        $match['would_pass'] = $wouldPassFilter;
        $match['subject_overlap'] = $subjectOverlap;
        $match['grade_overlap'] = $gradeOverlap;
        $match['subject_overlap_pct'] = count($diagnostic['user_subjects']) > 0 
            ? round((count($subjectOverlap) / count($diagnostic['user_subjects'])) * 100) 
            : 0;
        $match['grade_overlap_pct'] = count($diagnostic['user_grades']) > 0 
            ? round((count($gradeOverlap) / count($diagnostic['user_grades'])) * 100) 
            : 0;
        
        $detailedMatches[] = $match;
    }
    
    $diagnostic['matches'] = $detailedMatches;
    $diagnostic['filter_summary'] = [
        'pass_count' => $passCount,
        'fail_count' => $failCount,
        'is_premium' => $isPremium,
        'filter_applied' => $isPremium
    ];
    
    // 10. Get user's full match profile for real-time calculations
    $diagnostic['match_profile'] = $matchingEngine->getUserMatchProfile($userId);
    
    // 11. Recommendations
    $recommendations = [];
    $rawCount = $matchCounts[$minScore];
    $discrepancy = $rawCount - $passCount;
    
    if ($discrepancy > 0 && $isPremium) {
        $recommendations[] = [
            'type' => 'info',
            'title' => 'Phase Filtering Active',
            'message' => "Premium phase filtering is removing $discrepancy matches. Badge may show $rawCount but matches page shows $passCount."
        ];
    }
    if (empty($diagnostic['user_phases'])) {
        $recommendations[] = [
            'type' => 'warning',
            'title' => 'No Phases Assigned',
            'message' => 'User has no phases in user_phase_assignments table. Run phase assignment migration.'
        ];
    }
    if (empty($diagnostic['transfer_requests'])) {
        $recommendations[] = [
            'type' => 'warning',
            'title' => 'No Transfer Requests',
            'message' => 'User has no transfer requests. They need to create one to appear in matches.'
        ];
    }
    if (empty($diagnostic['user_grades'])) {
        $recommendations[] = [
            'type' => 'warning',
            'title' => 'No Grades Assigned',
            'message' => 'User has no grades in user_grades table. This affects phase calculation.'
        ];
    }
    if (empty($diagnostic['user_subjects'])) {
        $recommendations[] = [
            'type' => 'warning',
            'title' => 'No Subjects Assigned',
            'message' => 'User has no subjects in user_subjects table. They cannot match with other teachers.'
        ];
    }
    if ($user['approval_status'] !== 'approved') {
        $recommendations[] = [
            'type' => 'error',
            'title' => 'User Not Approved',
            'message' => "User approval status is '{$user['approval_status']}'. They won't appear in matches until approved."
        ];
    }
    if ($user['status'] !== 'active') {
        $recommendations[] = [
            'type' => 'error',
            'title' => 'User Not Active',
            'message' => "User status is '{$user['status']}'. Account must be active for matching."
        ];
    }
    
    // Check for multi-request optimization
    $activeRequestCount = count(array_filter($diagnostic['transfer_requests'], fn($r) => $r['status'] === 'active'));
    if ($activeRequestCount > 1) {
        $recommendations[] = [
            'type' => 'info',
            'title' => 'Multiple Active Requests',
            'message' => "User has $activeRequestCount active transfer requests. The matching system considers ALL desired locations for optimal matching."
        ];
    }
    
    $diagnostic['recommendations'] = $recommendations;
    $diagnostic['discrepancy'] = $discrepancy;
    
    return $diagnostic;
}

function runComparison($pdo, $userAId, $userBId, $matchingEngine) {
    $comparison = [];
    
    // Get both user profiles
    $profileA = $matchingEngine->getUserMatchProfile($userAId);
    $profileB = $matchingEngine->getUserMatchProfile($userBId);
    
    if (!$profileA || !$profileB) {
        throw new Exception("Could not load profiles for comparison");
    }
    
    $comparison['user_a'] = $profileA;
    $comparison['user_b'] = $profileB;
    
    // Calculate real-time match score with full debug
    $scores = $matchingEngine->calculateMatchScore($profileA, $profileB, true);
    $comparison['calculated_score'] = $scores;
    
    // Get existing match from database
    $stmt = $pdo->prepare("
        SELECT * FROM match_scores 
        WHERE (user_a_id = ? AND user_b_id = ?) OR (user_a_id = ? AND user_b_id = ?)
    ");
    $stmt->execute([$userAId, $userBId, $userBId, $userAId]);
    $comparison['stored_match'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get user A's subjects and grades
    $stmt = $pdo->prepare("SELECT DISTINCT s.name FROM user_subjects us JOIN subjects s ON us.subject_id = s.id WHERE us.user_id = ?");
    $stmt->execute([$userAId]);
    $comparison['user_a_subjects'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $stmt->execute([$userBId]);
    $comparison['user_b_subjects'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $stmt = $pdo->prepare("SELECT DISTINCT grade_level FROM user_grades WHERE user_id = ? ORDER BY grade_level");
    $stmt->execute([$userAId]);
    $comparison['user_a_grades'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $stmt->execute([$userBId]);
    $comparison['user_b_grades'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Calculate overlaps
    $comparison['subject_overlap'] = array_intersect($comparison['user_a_subjects'], $comparison['user_b_subjects']);
    $comparison['grade_overlap'] = array_intersect($comparison['user_a_grades'], $comparison['user_b_grades']);
    
    return $comparison;
}
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>

<style>
:root {
    --bg-primary: #f8fafc;
    --bg-card: #ffffff;
    --text-primary: #0f172a;
    --text-secondary: #475569;
    --brand-primary: #2563eb;
    --brand-orange: #f97316;
    --success: #10b981;
    --warning: #f59e0b;
    --error: #ef4444;
}

body { font-family: 'Inter', sans-serif; background: var(--bg-primary); }

.stat-card {
    background: var(--bg-card);
    border-radius: 12px;
    padding: 1.25rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    transition: all 0.2s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.badge-pass { background: #d1fae5; color: #065f46; }
.badge-fail { background: #fee2e2; color: #991b1b; }
.badge-info { background: #dbeafe; color: #1e40af; }
.badge-warning { background: #fef3c7; color: #92400e; }
.badge-perfect { background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #fff; }

.match-row { transition: all 0.15s ease; }
.match-row:hover { background: #f8fafc; }

.phase-tag {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 500;
    margin: 2px;
}

.phase-jp { background: #fef3c7; color: #92400e; }
.phase-up { background: #d1fae5; color: #065f46; }
.phase-js { background: #dbeafe; color: #1e40af; }
.phase-ss { background: #ede9fe; color: #5b21b6; }

.score-ring {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.score-ring::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: 50%;
    padding: 6px;
    background: conic-gradient(from 0deg, #10b981 var(--score-pct), #e2e8f0 var(--score-pct));
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    mask-composite: exclude;
}

.comparison-card {
    background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
    border-radius: 16px;
    padding: 1.5rem;
    color: white;
}

.debug-section {
    background: #1e293b;
    border-radius: 8px;
    padding: 1rem;
    font-family: 'Monaco', 'Menlo', monospace;
    font-size: 12px;
    color: #94a3b8;
    overflow-x: auto;
}

.debug-key { color: #60a5fa; }
.debug-value { color: #4ade80; }
.debug-string { color: #fbbf24; }
</style>

<div class="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto">
        
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center gap-3 mb-2">
                <h1 class="text-3xl font-bold text-slate-900">Match Diagnostic Tool</h1>
                <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm font-semibold">v3.1</span>
            </div>
            <p class="text-slate-600">Advanced diagnostics with real-time match preview, multi-request analysis, and live score calculation</p>
        </div>
        
        <!-- Search Form -->
        <div class="bg-white rounded-xl shadow-sm p-6 mb-8">
            <form method="GET" class="flex flex-col lg:flex-row gap-4">
                <div class="flex-1">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Primary User ID</label>
                    <input type="number" name="uid" value="<?= htmlspecialchars($userId ?? '') ?>" 
                           placeholder="Enter user ID (e.g., 795)"
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-lg">
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Compare With User ID (Optional)</label>
                    <input type="number" name="compare" value="<?= htmlspecialchars($compareUserId ?? '') ?>" 
                           placeholder="Enter second user ID (e.g., 639)"
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-lg">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" 
                            class="px-8 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors">
                        Run Diagnostic
                    </button>
                    <?php if ($userId): ?>
                    <a href="?uid=<?= $userId ?>&compare=639" 
                       class="px-6 py-3 bg-slate-100 text-slate-700 font-semibold rounded-lg hover:bg-slate-200 transition-colors">
                        Compare 639
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 rounded-xl p-6 mb-8">
            <div class="flex items-center">
                <svg class="w-6 h-6 text-red-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="text-red-800 font-medium"><?= htmlspecialchars($error) ?></span>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($comparison): ?>
        <!-- Real-Time Comparison Section -->
        <div class="comparison-card mb-8">
            <h2 class="text-xl font-bold mb-6 flex items-center gap-2">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                Real-Time Match Comparison
            </h2>
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- User A -->
                <div class="bg-white/10 backdrop-blur rounded-xl p-4">
                    <div class="text-blue-200 text-sm mb-1">User A</div>
                    <div class="text-xl font-bold"><?= htmlspecialchars($comparison['user_a']['name'] ?? 'Unknown') ?></div>
                    <div class="text-blue-200 text-sm">ID: <?= $userId ?></div>
                    <div class="mt-3 space-y-1 text-sm">
                        <div><span class="text-blue-200">Current:</span> <?= htmlspecialchars($comparison['user_a']['current_region_name'] ?? 'N/A') ?></div>
                        <div><span class="text-blue-200">Desired:</span> <?= htmlspecialchars($comparison['user_a']['desired_region_name'] ?? 'N/A') ?></div>
                        <div><span class="text-blue-200">Subjects:</span> <?= implode(', ', $comparison['user_a_subjects']) ?: 'None' ?></div>
                        <div><span class="text-blue-200">Grades:</span> <?= implode(', ', $comparison['user_a_grades']) ?: 'None' ?></div>
                    </div>
                </div>
                
                <!-- Score Ring -->
                <div class="flex flex-col items-center justify-center">
                    <div class="score-ring" style="--score-pct: <?= $comparison['calculated_score']['total_score'] ?? 0 ?>%">
                        <div class="text-center">
                            <div class="text-4xl font-bold"><?= $comparison['calculated_score']['total_score'] ?? 0 ?></div>
                            <div class="text-blue-200 text-sm">/ 100</div>
                        </div>
                    </div>
                    <div class="mt-3 text-center">
                        <span class="px-4 py-1 rounded-full text-sm font-bold <?= ($comparison['calculated_score']['total_score'] ?? 0) >= 90 ? 'badge-perfect' : 'bg-white/20' ?>">
                            <?= ucfirst($comparison['calculated_score']['match_quality'] ?? 'unknown') ?>
                        </span>
                    </div>
                    <?php if (isset($comparison['calculated_score']['disqualified']) && $comparison['calculated_score']['disqualified']): ?>
                    <div class="mt-2 px-3 py-1 bg-red-500 rounded-lg text-sm">
                        <?= htmlspecialchars($comparison['calculated_score']['disqualified_reason'] ?? 'Disqualified') ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- User B -->
                <div class="bg-white/10 backdrop-blur rounded-xl p-4">
                    <div class="text-blue-200 text-sm mb-1">User B</div>
                    <div class="text-xl font-bold"><?= htmlspecialchars($comparison['user_b']['name'] ?? 'Unknown') ?></div>
                    <div class="text-blue-200 text-sm">ID: <?= $compareUserId ?></div>
                    <div class="mt-3 space-y-1 text-sm">
                        <div><span class="text-blue-200">Current:</span> <?= htmlspecialchars($comparison['user_b']['current_region_name'] ?? 'N/A') ?></div>
                        <div><span class="text-blue-200">Desired:</span> <?= htmlspecialchars($comparison['user_b']['desired_region_name'] ?? 'N/A') ?></div>
                        <div><span class="text-blue-200">Subjects:</span> <?= implode(', ', $comparison['user_b_subjects']) ?: 'None' ?></div>
                        <div><span class="text-blue-200">Grades:</span> <?= implode(', ', $comparison['user_b_grades']) ?: 'None' ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Score Breakdown -->
            <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white/10 backdrop-blur rounded-lg p-3 text-center">
                    <div class="text-2xl font-bold"><?= $comparison['calculated_score']['location_score'] ?? 0 ?>/50</div>
                    <div class="text-blue-200 text-sm">Location</div>
                </div>
                <div class="bg-white/10 backdrop-blur rounded-lg p-3 text-center">
                    <div class="text-2xl font-bold"><?= $comparison['calculated_score']['phase_score'] ?? 0 ?>/20</div>
                    <div class="text-blue-200 text-sm">Phase</div>
                </div>
                <div class="bg-white/10 backdrop-blur rounded-lg p-3 text-center">
                    <div class="text-2xl font-bold"><?= $comparison['calculated_score']['grade_score'] ?? 0 ?>/15</div>
                    <div class="text-blue-200 text-sm">Grade</div>
                </div>
                <div class="bg-white/10 backdrop-blur rounded-lg p-3 text-center">
                    <div class="text-2xl font-bold"><?= $comparison['calculated_score']['subject_score'] ?? 0 ?>/15</div>
                    <div class="text-blue-200 text-sm">Subject</div>
                </div>
            </div>
            
            <!-- Overlap Analysis -->
            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white/10 backdrop-blur rounded-lg p-4">
                    <div class="font-semibold mb-2">Subject Overlap (<?= count($comparison['subject_overlap']) ?>/<?= count($comparison['user_a_subjects']) ?>)</div>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($comparison['user_a_subjects'] as $subject): ?>
                        <span class="px-2 py-1 rounded text-xs <?= in_array($subject, $comparison['subject_overlap']) ? 'bg-green-500' : 'bg-white/20' ?>">
                            <?= htmlspecialchars($subject) ?>
                        </span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="bg-white/10 backdrop-blur rounded-lg p-4">
                    <div class="font-semibold mb-2">Grade Overlap (<?= count($comparison['grade_overlap']) ?>/<?= count($comparison['user_a_grades']) ?>)</div>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($comparison['user_a_grades'] as $grade): ?>
                        <span class="px-2 py-1 rounded text-xs <?= in_array($grade, $comparison['grade_overlap']) ? 'bg-green-500' : 'bg-white/20' ?>">
                            Grade <?= htmlspecialchars($grade) ?>
                        </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Stored vs Calculated -->
            <?php if ($comparison['stored_match']): ?>
            <div class="mt-6 bg-white/10 backdrop-blur rounded-lg p-4">
                <div class="font-semibold mb-2">Database vs Real-Time Comparison</div>
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4 text-center text-sm">
                    <div>
                        <div class="text-blue-200">Stored</div>
                        <div class="text-xl font-bold"><?= $comparison['stored_match']['total_score'] ?></div>
                    </div>
                    <div>
                        <div class="text-blue-200">Calculated</div>
                        <div class="text-xl font-bold"><?= $comparison['calculated_score']['total_score'] ?? 0 ?></div>
                    </div>
                    <div>
                        <div class="text-blue-200">Difference</div>
                        <div class="text-xl font-bold <?= abs(($comparison['calculated_score']['total_score'] ?? 0) - $comparison['stored_match']['total_score']) > 0 ? 'text-yellow-300' : 'text-green-300' ?>">
                            <?= ($comparison['calculated_score']['total_score'] ?? 0) - $comparison['stored_match']['total_score'] ?>
                        </div>
                    </div>
                    <div>
                        <div class="text-blue-200">Last Updated</div>
                        <div class="text-sm"><?= date('M j, Y H:i', strtotime($comparison['stored_match']['updated_at'] ?? $comparison['stored_match']['created_at'])) ?></div>
                    </div>
                    <div>
                        <div class="text-blue-200">Match ID</div>
                        <div class="text-sm">#<?= $comparison['stored_match']['id'] ?></div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="mt-6 bg-yellow-500/20 backdrop-blur rounded-lg p-4 text-center">
                <div class="font-semibold">No stored match found in database</div>
                <div class="text-sm text-blue-200">These users haven't been matched yet or their match was removed</div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Debug Output -->
        <?php if (isset($comparison['calculated_score']['debug']) && $comparison['calculated_score']['debug']): ?>
        <div class="bg-white rounded-xl shadow-sm p-6 mb-8">
            <h3 class="text-lg font-bold text-slate-900 mb-4">Calculation Debug Output</h3>
            <div class="debug-section">
                <pre><?= htmlspecialchars(json_encode($comparison['calculated_score']['debug'], JSON_PRETTY_PRINT)) ?></pre>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        
        <?php if ($diagnostic): ?>
        
        <!-- Recommendations Alert -->
        <?php if (!empty($diagnostic['recommendations'])): ?>
        <div class="mb-8 space-y-3">
            <?php foreach ($diagnostic['recommendations'] as $rec): ?>
            <div class="rounded-xl p-4 flex items-start gap-3 <?= $rec['type'] === 'error' ? 'bg-red-50 border border-red-200' : ($rec['type'] === 'warning' ? 'bg-amber-50 border border-amber-200' : 'bg-blue-50 border border-blue-200') ?>">
                <div class="flex-shrink-0">
                    <?php if ($rec['type'] === 'error'): ?>
                    <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <?php elseif ($rec['type'] === 'warning'): ?>
                    <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <?php else: ?>
                    <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <?php endif; ?>
                </div>
                <div>
                    <h4 class="font-semibold <?= $rec['type'] === 'error' ? 'text-red-800' : ($rec['type'] === 'warning' ? 'text-amber-800' : 'text-blue-800') ?>"><?= htmlspecialchars($rec['title']) ?></h4>
                    <p class="text-sm <?= $rec['type'] === 'error' ? 'text-red-700' : ($rec['type'] === 'warning' ? 'text-amber-700' : 'text-blue-700') ?>"><?= htmlspecialchars($rec['message']) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- User Profile Card -->
        <div class="bg-white rounded-xl shadow-sm p-6 mb-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-slate-900">User Profile</h2>
                <div class="flex gap-2">
                    <span class="px-3 py-1 rounded-full text-sm font-medium <?= $diagnostic['user']['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                        <?= ucfirst($diagnostic['user']['status']) ?>
                    </span>
                    <span class="px-3 py-1 rounded-full text-sm font-medium <?= $diagnostic['user']['approval_status'] === 'approved' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                        <?= ucfirst($diagnostic['user']['approval_status']) ?>
                    </span>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div>
                    <p class="text-sm text-slate-500">Name</p>
                    <p class="font-semibold text-slate-900"><?= htmlspecialchars($diagnostic['user']['name']) ?></p>
                </div>
                <div>
                    <p class="text-sm text-slate-500">Email</p>
                    <p class="font-semibold text-slate-900"><?= htmlspecialchars($diagnostic['user']['email']) ?></p>
                </div>
                <div>
                    <p class="text-sm text-slate-500">Role</p>
                    <p class="font-semibold text-slate-900"><?= ucfirst($diagnostic['user']['role']) ?></p>
                </div>
                <div>
                    <p class="text-sm text-slate-500">User ID</p>
                    <p class="font-semibold text-slate-900">#<?= $diagnostic['user']['id'] ?></p>
                </div>
            </div>
        </div>
        
        <!-- Plan & Match Counts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            
            <!-- Plan Info -->
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-xl font-bold text-slate-900 mb-4">Subscription Plan</h2>
                <div class="flex items-center gap-4 mb-4">
                    <div class="w-16 h-16 rounded-xl flex items-center justify-center <?= $diagnostic['plan']['is_premium'] ? 'bg-gradient-to-br from-amber-400 to-orange-500' : ($diagnostic['plan']['is_standard'] ? 'bg-gradient-to-br from-blue-400 to-blue-600' : 'bg-gradient-to-br from-slate-300 to-slate-400') ?>">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-slate-900"><?= ucfirst($diagnostic['plan']['current_plan']) ?></p>
                        <p class="text-slate-500">Minimum Score: <?= $diagnostic['plan']['min_score_threshold'] ?>+</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div class="bg-slate-50 rounded-lg p-3">
                        <span class="text-slate-500">Phase Filtering:</span>
                        <span class="font-semibold ml-1 <?= $diagnostic['plan']['is_premium'] ? 'text-green-600' : 'text-slate-600' ?>">
                            <?= $diagnostic['plan']['is_premium'] ? 'Active' : 'Inactive' ?>
                        </span>
                    </div>
                    <div class="bg-slate-50 rounded-lg p-3">
                        <span class="text-slate-500">Plan Type:</span>
                        <span class="font-semibold ml-1"><?= $diagnostic['plan']['is_premium'] ? 'Premium' : ($diagnostic['plan']['is_standard'] ? 'Standard' : 'Free') ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Match Counts by Threshold -->
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-xl font-bold text-slate-900 mb-4">Match Counts by Threshold</h2>
                <div class="grid grid-cols-4 gap-3">
                    <?php foreach ($diagnostic['match_counts'] as $threshold => $count): ?>
                    <div class="stat-card text-center <?= $threshold == $diagnostic['plan']['min_score_threshold'] ? 'ring-2 ring-blue-500' : '' ?> <?= $threshold == 100 ? 'ring-2 ring-amber-400' : '' ?>">
                        <p class="text-2xl font-bold <?= $threshold == 100 ? 'text-amber-500' : ($threshold == $diagnostic['plan']['min_score_threshold'] ? 'text-blue-600' : 'text-slate-900') ?>"><?= $count ?></p>
                        <p class="text-xs text-slate-500"><?= $threshold == 100 ? 'Perfect' : ">= $threshold" ?></p>
                        <?php if ($threshold == $diagnostic['plan']['min_score_threshold']): ?>
                        <span class="inline-block mt-1 text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded">Active</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Phases, Grades, Subjects -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
            
            <!-- Phases -->
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-3">User Phases</h2>
                <?php if (!empty($diagnostic['user_phases'])): ?>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($diagnostic['user_phases'] as $phase): ?>
                    <span class="phase-tag <?= strpos($phase, 'Junior Primary') !== false ? 'phase-jp' : (strpos($phase, 'Upper Primary') !== false ? 'phase-up' : (strpos($phase, 'Junior Secondary') !== false ? 'phase-js' : 'phase-ss')) ?>">
                        <?= htmlspecialchars($phase) ?>
                    </span>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-slate-500 text-sm">No phases assigned</p>
                <?php endif; ?>
            </div>
            
            <!-- Grades -->
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-3">User Grades</h2>
                <?php if (!empty($diagnostic['user_grades'])): ?>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($diagnostic['user_grades'] as $grade): ?>
                    <span class="px-3 py-1 bg-slate-100 text-slate-700 rounded-lg text-sm font-medium">Grade <?= htmlspecialchars($grade) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-slate-500 text-sm">No grades assigned</p>
                <?php endif; ?>
            </div>
            
            <!-- Subjects -->
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-3">User Subjects</h2>
                <?php if (!empty($diagnostic['user_subjects'])): ?>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($diagnostic['user_subjects'] as $subject): ?>
                    <span class="px-3 py-1 bg-blue-50 text-blue-700 rounded-lg text-sm font-medium"><?= htmlspecialchars($subject) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-slate-500 text-sm">No subjects assigned</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Transfer Requests -->
        <div class="bg-white rounded-xl shadow-sm p-6 mb-8">
            <h2 class="text-xl font-bold text-slate-900 mb-4">Transfer Requests (<?= count($diagnostic['transfer_requests']) ?>)</h2>
            <?php if (!empty($diagnostic['transfer_requests'])): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200">
                            <th class="text-left py-3 px-4 font-semibold text-slate-600">ID</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-600">Current Location</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-600">Desired Location</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-600">Status</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-600">Created</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-600">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($diagnostic['transfer_requests'] as $tr): ?>
                        <tr class="border-b border-slate-100 hover:bg-slate-50">
                            <td class="py-3 px-4 font-medium">#<?= $tr['id'] ?></td>
                            <td class="py-3 px-4">
                                <span class="text-slate-600"><?= htmlspecialchars($tr['current_region'] ?? 'N/A') ?></span>
                                <span class="text-slate-400 mx-1">/</span>
                                <span class="text-slate-600"><?= htmlspecialchars($tr['current_circuit'] ?? 'N/A') ?></span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="text-blue-600 font-medium"><?= htmlspecialchars($tr['desired_region'] ?? 'N/A') ?></span>
                                <span class="text-slate-400 mx-1">/</span>
                                <span class="text-blue-600"><?= htmlspecialchars($tr['desired_circuit'] ?? 'N/A') ?></span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= $tr['status'] === 'active' ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600' ?>">
                                    <?= ucfirst($tr['status']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-slate-500"><?= date('M j, Y', strtotime($tr['created_at'])) ?></td>
                            <td class="py-3 px-4">
                                <a href="/admin/transfer-requests.php?id=<?= $tr['id'] ?>" class="text-blue-600 hover:underline text-xs">View</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-slate-500">No transfer requests found</p>
            <?php endif; ?>
        </div>
        
        <!-- Phase Filter Summary -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 rounded-xl shadow-lg p-6 mb-8 text-white">
            <h2 class="text-xl font-bold mb-4">Phase Filter Analysis</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div class="text-center">
                    <p class="text-4xl font-bold"><?= $diagnostic['match_counts'][$diagnostic['plan']['min_score_threshold']] ?></p>
                    <p class="text-blue-200 text-sm">Raw Matches (Badge)</p>
                </div>
                <div class="text-center">
                    <p class="text-4xl font-bold"><?= $diagnostic['filter_summary']['pass_count'] ?></p>
                    <p class="text-blue-200 text-sm">After Phase Filter (API)</p>
                </div>
                <div class="text-center">
                    <p class="text-4xl font-bold"><?= $diagnostic['discrepancy'] ?></p>
                    <p class="text-blue-200 text-sm">Filtered Out</p>
                </div>
                <div class="text-center">
                    <p class="text-4xl font-bold"><?= $diagnostic['filter_summary']['filter_applied'] ? 'Yes' : 'No' ?></p>
                    <p class="text-blue-200 text-sm">Filter Active?</p>
                </div>
            </div>
        </div>
        
        <!-- Detailed Matches Table -->
        <div class="bg-white rounded-xl shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold text-slate-900">Detailed Match List (<?= count($diagnostic['matches']) ?>)</h2>
                <div class="flex gap-2 text-sm">
                    <span class="badge-pass px-3 py-1 rounded-full">Pass: <?= $diagnostic['filter_summary']['pass_count'] ?></span>
                    <span class="badge-fail px-3 py-1 rounded-full">Fail: <?= $diagnostic['filter_summary']['fail_count'] ?></span>
                </div>
            </div>
            
            <?php if (!empty($diagnostic['matches'])): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b-2 border-slate-200 bg-slate-50">
                            <th class="text-left py-3 px-4 font-semibold text-slate-600">Match User</th>
                            <th class="text-center py-3 px-4 font-semibold text-slate-600">Total</th>
                            <th class="text-center py-3 px-4 font-semibold text-slate-600">Loc/50</th>
                            <th class="text-center py-3 px-4 font-semibold text-slate-600">Phase/20</th>
                            <th class="text-center py-3 px-4 font-semibold text-slate-600">Grade/15</th>
                            <th class="text-center py-3 px-4 font-semibold text-slate-600">Subj/15</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-600">Subject Overlap</th>
                            <th class="text-center py-3 px-4 font-semibold text-slate-600">Filter</th>
                            <th class="text-center py-3 px-4 font-semibold text-slate-600">Compare</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($diagnostic['matches'] as $match): ?>
                        <tr class="match-row border-b border-slate-100 <?= !$match['would_pass'] ? 'bg-red-50' : '' ?> <?= $match['total_score'] >= 90 ? 'bg-amber-50' : '' ?>">
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-900"><?= htmlspecialchars($match['match_user_name']) ?></div>
                                <div class="text-xs text-slate-500">ID: <?= $match['match_user_id'] ?> | <?= $match['match_request_count'] ?> req</div>
                            </td>
                            <td class="text-center py-3 px-4">
                                <span class="inline-block px-3 py-1 rounded-full font-bold <?= $match['total_score'] >= 90 ? 'badge-perfect' : ($match['total_score'] >= 75 ? 'bg-green-100 text-green-700' : ($match['total_score'] >= 50 ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-700')) ?>">
                                    <?= $match['total_score'] ?>
                                </span>
                            </td>
                            <td class="text-center py-3 px-4 text-slate-600"><?= $match['location_score'] ?? 0 ?></td>
                            <td class="text-center py-3 px-4 text-slate-600"><?= $match['phase_score'] ?? 0 ?></td>
                            <td class="text-center py-3 px-4 text-slate-600"><?= $match['grade_score'] ?? 0 ?></td>
                            <td class="text-center py-3 px-4 text-slate-600"><?= $match['subject_score'] ?? 0 ?></td>
                            <td class="py-3 px-4">
                                <?php if (!empty($match['subject_overlap'])): ?>
                                <div class="flex flex-wrap gap-1">
                                    <?php foreach (array_slice($match['subject_overlap'], 0, 3) as $subj): ?>
                                    <span class="px-2 py-0.5 bg-green-100 text-green-700 rounded text-xs"><?= htmlspecialchars($subj) ?></span>
                                    <?php endforeach; ?>
                                    <?php if (count($match['subject_overlap']) > 3): ?>
                                    <span class="px-2 py-0.5 bg-slate-100 text-slate-600 rounded text-xs">+<?= count($match['subject_overlap']) - 3 ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-slate-400 mt-1"><?= $match['subject_overlap_pct'] ?>% overlap</div>
                                <?php else: ?>
                                <span class="text-xs text-red-500">No overlap</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center py-3 px-4">
                                <?php if ($match['would_pass']): ?>
                                <span class="badge-pass px-2 py-1 rounded text-xs font-medium">PASS</span>
                                <?php else: ?>
                                <span class="badge-fail px-2 py-1 rounded text-xs font-medium">FAIL</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center py-3 px-4">
                                <a href="?uid=<?= $userId ?>&compare=<?= $match['match_user_id'] ?>" 
                                   class="px-2 py-1 bg-blue-100 text-blue-700 rounded text-xs hover:bg-blue-200">
                                    Compare
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-slate-500 text-center py-8">No matches found at the minimum score threshold (<?= $diagnostic['plan']['min_score_threshold'] ?>)</p>
            <?php endif; ?>
        </div>
        
        <!-- Scoring Formula Reference -->
        <div class="mt-8 bg-slate-100 rounded-xl p-6">
            <h3 class="font-bold text-slate-700 mb-3">Scoring Formula Reference (v2.5.0)</h3>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4 text-sm">
                <div class="bg-white rounded-lg p-3 text-center">
                    <p class="text-2xl font-bold text-blue-600">50</p>
                    <p class="text-slate-500">Location Max</p>
                    <p class="text-xs text-slate-400">Mutual swap = 50</p>
                </div>
                <div class="bg-white rounded-lg p-3 text-center">
                    <p class="text-2xl font-bold text-green-600">20</p>
                    <p class="text-slate-500">Phase Max</p>
                    <p class="text-xs text-slate-400">Same phase = 20</p>
                </div>
                <div class="bg-white rounded-lg p-3 text-center">
                    <p class="text-2xl font-bold text-purple-600">15</p>
                    <p class="text-slate-500">Grade Max</p>
                    <p class="text-xs text-slate-400">% overlap based</p>
                </div>
                <div class="bg-white rounded-lg p-3 text-center">
                    <p class="text-2xl font-bold text-orange-600">15</p>
                    <p class="text-slate-500">Subject Max</p>
                    <p class="text-xs text-slate-400">% overlap based</p>
                </div>
                <div class="bg-white rounded-lg p-3 text-center">
                    <p class="text-2xl font-bold text-slate-800">100</p>
                    <p class="text-slate-500">Total Max</p>
                    <p class="text-xs text-slate-400">Perfect match</p>
                </div>
            </div>
        </div>
        
        <?php else: ?>
        
        <!-- No User Selected -->
        <div class="bg-white rounded-xl shadow-sm p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-slate-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <h3 class="text-xl font-semibold text-slate-700 mb-2">Enter a User ID to Begin</h3>
            <p class="text-slate-500 mb-6">This tool will analyze match discrepancies and data issues for any user.</p>
            <div class="max-w-md mx-auto text-left bg-slate-50 rounded-lg p-4">
                <p class="font-medium text-slate-700 mb-2">What this tool shows:</p>
                <ul class="text-sm text-slate-600 space-y-1">
                    <li>- User profile, plan, and approval status</li>
                    <li>- Match counts at all score thresholds including perfect (100)</li>
                    <li>- Phases, grades, and subjects assigned</li>
                    <li>- All transfer requests (active and inactive)</li>
                    <li>- Detailed match list with subject/grade overlap analysis</li>
                    <li>- Real-time match comparison between two users</li>
                    <li>- Live score recalculation with debug output</li>
                    <li>- Why badge count differs from matches page</li>
                    <li>- Data issues and recommendations</li>
                </ul>
            </div>
            <div class="mt-6">
                <a href="?uid=795&compare=639" class="inline-flex items-center px-6 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors">
                    Try Example: User 795 vs 639
                </a>
            </div>
        </div>
        
        <?php endif; ?>
        
    </div>
</div>

<?php $layout->renderFooter(); ?>
