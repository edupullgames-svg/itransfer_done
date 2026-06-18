<?php
/**
 * Browser-Runnable Match Recalculation Tool
 * Admin tool to recalculate all matches using UnifiedMatchingEngine
 * 
 * URL: /admin/tools/run-recalculate-matches.php
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['user_id'])) {
    // Allow with admin_key for direct access
    $adminKey = 'itransfer_recalc_admin_key_2024';
    if (!isset($_GET['admin_key']) || $_GET['admin_key'] !== $adminKey) {
        header('Location: /admin/login.php');
        exit;
    }
}

$isRunning = isset($_POST['run_recalculation']) || isset($_GET['run']);
$output = [];
$error = null;
$success = false;

define('TEST_USER_A', 676);
define('TEST_USER_B', 639);

function addOutput(&$output, $message, $type = 'info') {
    $output[] = ['message' => $message, 'type' => $type, 'time' => date('H:i:s')];
}

if ($isRunning) {
    set_time_limit(0);
    ini_set('memory_limit', '512M');
    
    try {
        global $pdo;
        
        $startTime = microtime(true);
        $testPairResult = null;
        
        addOutput($output, "Starting Unified Match Recalculation...", 'header');
        
        // Get formula info
        $formula = UnifiedMatchingEngine::getFormulaInfo();
        addOutput($output, "Formula: Subject({$formula['components']['subject']['max']}) + Phase({$formula['components']['phase']['max']}) + Location({$formula['components']['location']['max']}) + Grade({$formula['components']['grade']['max']}) = {$formula['total_max']}", 'info');
        
        // Step 1: Check test pair BEFORE
        addOutput($output, "Checking test pair BEFORE recalculation...", 'step');
        $testPairBefore = $pdo->prepare("
            SELECT total_score, location_score, phase_score, grade_score, subject_score 
            FROM match_scores 
            WHERE (user_a_id = ? AND user_b_id = ?) OR (user_a_id = ? AND user_b_id = ?)
        ");
        $testPairBefore->execute([TEST_USER_A, TEST_USER_B, TEST_USER_B, TEST_USER_A]);
        $beforeScore = $testPairBefore->fetch(PDO::FETCH_ASSOC);
        
        if ($beforeScore) {
            addOutput($output, "BEFORE: User " . TEST_USER_A . " <-> User " . TEST_USER_B . ": {$beforeScore['total_score']}%", 'highlight');
            addOutput($output, "Breakdown: L={$beforeScore['location_score']} P={$beforeScore['phase_score']} G={$beforeScore['grade_score']} S={$beforeScore['subject_score']}", 'detail');
        } else {
            addOutput($output, "BEFORE: No stored match for test pair", 'warning');
        }
        
        // Step 2: Backup
        addOutput($output, "Creating backup...", 'step');
        $backupTable = 'match_scores_backup_unified_' . date('Ymd_His');
        $pdo->exec("CREATE TABLE IF NOT EXISTS `{$backupTable}` AS SELECT * FROM match_scores");
        $backupCount = $pdo->query("SELECT COUNT(*) FROM `{$backupTable}`")->fetchColumn();
        addOutput($output, "Backed up {$backupCount} records to {$backupTable}", 'success');
        
        // Step 3: Clear
        addOutput($output, "Clearing existing match_scores...", 'step');
        $pdo->exec("TRUNCATE TABLE match_scores");
        addOutput($output, "Cleared match_scores table", 'success');
        
        // Step 4: Get users
        addOutput($output, "Getting users with active transfer requests...", 'step');
        $stmt = $pdo->query("
            SELECT DISTINCT u.id, u.name, u.role
            FROM users u
            JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
            WHERE u.status = 'active'
            AND u.approval_status = 'approved'
            ORDER BY u.id
        ");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $totalUsers = count($users);
        addOutput($output, "Found {$totalUsers} users with active transfer requests", 'info');
        
        // Step 5: Calculate
        addOutput($output, "Calculating matches using UnifiedMatchingEngine...", 'step');
        $matchingEngine = new UnifiedMatchingEngine($pdo);
        
        $processedPairs = 0;
        $matchesCreated = 0;
        $disqualified = 0;
        $skipped = 0;
        
        $totalPairs = ($totalUsers * ($totalUsers - 1)) / 2;
        addOutput($output, "Total pairs to process: {$totalPairs}", 'info');
        
        for ($i = 0; $i < count($users); $i++) {
            $userAId = $users[$i]['id'];
            $userA = $matchingEngine->getUserMatchProfile($userAId);
            
            if (!$userA) {
                $skipped++;
                continue;
            }
            
            for ($j = $i + 1; $j < count($users); $j++) {
                $userBId = $users[$j]['id'];
                $userB = $matchingEngine->getUserMatchProfile($userBId);
                
                if (!$userB) {
                    $skipped++;
                    continue;
                }
                
                $processedPairs++;
                
                $scores = $matchingEngine->calculateMatchScore($userA, $userB);
                
                // Check for test pair
                if (($userAId == TEST_USER_A && $userBId == TEST_USER_B) || 
                    ($userAId == TEST_USER_B && $userBId == TEST_USER_A)) {
                    $testPairResult = $scores;
                    addOutput($output, "*** TEST PAIR FOUND ***", 'highlight');
                    addOutput($output, "User A: {$userAId} ({$userA['name']})", 'detail');
                    addOutput($output, "User B: {$userBId} ({$userB['name']})", 'detail');
                    addOutput($output, "Disqualified: " . ($scores['disqualified'] ? "YES - {$scores['disqualification_reason']}" : "NO"), 'detail');
                    addOutput($output, "CALCULATED SCORE: {$scores['total_score']}%", 'highlight');
                    addOutput($output, "Breakdown: L={$scores['location_score']} P={$scores['phase_score']} G={$scores['grade_score']} S={$scores['subject_score']}", 'detail');
                }
                
                if ($scores['disqualified']) {
                    $disqualified++;
                } elseif ($scores['total_score'] >= 30) {
                    $saved = $matchingEngine->saveMatchScore($userAId, $userBId, $scores);
                    if ($saved) {
                        $matchesCreated++;
                    }
                }
            }
        }
        
        $executionTime = round(microtime(true) - $startTime, 2);
        
        // Results
        addOutput($output, "RECALCULATION COMPLETE", 'header');
        addOutput($output, "Total pairs processed: {$processedPairs}", 'info');
        addOutput($output, "Matches created: {$matchesCreated}", 'success');
        addOutput($output, "Disqualified: {$disqualified}", 'info');
        addOutput($output, "Execution time: {$executionTime}s", 'info');
        
        // Quality breakdown
        $qualityStmt = $pdo->query("
            SELECT match_quality, COUNT(*) as count
            FROM match_scores
            GROUP BY match_quality
            ORDER BY FIELD(match_quality, 'excellent', 'good', 'fair', 'potential', 'low')
        ");
        $qualityBreakdown = $qualityStmt->fetchAll(PDO::FETCH_ASSOC);
        
        addOutput($output, "QUALITY BREAKDOWN:", 'step');
        foreach ($qualityBreakdown as $row) {
            addOutput($output, "{$row['match_quality']}: {$row['count']}", 'detail');
        }
        
        // Check test pair AFTER
        addOutput($output, "Checking test pair AFTER recalculation...", 'step');
        $testPairAfter = $pdo->prepare("
            SELECT total_score, location_score, phase_score, grade_score, subject_score, match_quality
            FROM match_scores 
            WHERE (user_a_id = ? AND user_b_id = ?) OR (user_a_id = ? AND user_b_id = ?)
        ");
        $testPairAfter->execute([TEST_USER_A, TEST_USER_B, TEST_USER_B, TEST_USER_A]);
        $afterScore = $testPairAfter->fetch(PDO::FETCH_ASSOC);
        
        if ($afterScore) {
            addOutput($output, "AFTER: User " . TEST_USER_A . " <-> User " . TEST_USER_B . ": {$afterScore['total_score']}% ({$afterScore['match_quality']})", 'highlight');
            addOutput($output, "Breakdown: L={$afterScore['location_score']} P={$afterScore['phase_score']} G={$afterScore['grade_score']} S={$afterScore['subject_score']}", 'detail');
            addOutput($output, "This score should now match the Match Calculator Tester!", 'success');
        } else {
            addOutput($output, "WARNING: Test pair was not saved!", 'error');
            if ($testPairResult) {
                if ($testPairResult['disqualified']) {
                    addOutput($output, "Reason: DISQUALIFIED - {$testPairResult['disqualification_reason']}", 'error');
                } elseif ($testPairResult['total_score'] < 30) {
                    addOutput($output, "Reason: Score below threshold (30%)", 'error');
                }
            }
        }
        
        addOutput($output, "Backup table: {$backupTable}", 'info');
        $success = true;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        addOutput($output, "ERROR: " . $e->getMessage(), 'error');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recalculate Matches - iTransfer Admin</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; }
        .card { background: white; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); padding: 24px; margin-bottom: 20px; }
        h1 { color: #1a1a1a; margin-bottom: 8px; }
        .subtitle { color: #666; margin-bottom: 24px; }
        .warning-box { background: #fff3cd; border: 1px solid #ffc107; border-radius: 6px; padding: 16px; margin-bottom: 20px; }
        .warning-box h3 { color: #856404; margin-bottom: 8px; }
        .warning-box ul { margin-left: 20px; color: #856404; }
        .info-box { background: #e7f3ff; border: 1px solid #0066cc; border-radius: 6px; padding: 16px; margin-bottom: 20px; }
        .info-box h3 { color: #004085; margin-bottom: 8px; }
        .info-box p { color: #004085; }
        .btn { display: inline-block; padding: 12px 24px; border-radius: 6px; font-size: 16px; font-weight: 600; cursor: pointer; border: none; transition: all 0.2s; }
        .btn-primary { background: #0066cc; color: white; }
        .btn-primary:hover { background: #0052a3; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }
        .btn-back { background: #6c757d; color: white; text-decoration: none; }
        .btn-back:hover { background: #5a6268; }
        .output-container { background: #1a1a1a; border-radius: 6px; padding: 16px; max-height: 600px; overflow-y: auto; }
        .output-line { font-family: 'Monaco', 'Menlo', monospace; font-size: 13px; padding: 4px 0; border-bottom: 1px solid #333; }
        .output-line .time { color: #666; margin-right: 8px; }
        .output-line.info { color: #ccc; }
        .output-line.header { color: #fff; font-weight: bold; font-size: 14px; background: #333; padding: 8px; margin: 8px -16px; }
        .output-line.step { color: #17a2b8; }
        .output-line.success { color: #28a745; }
        .output-line.warning { color: #ffc107; }
        .output-line.error { color: #dc3545; }
        .output-line.highlight { color: #ff6b6b; font-weight: bold; }
        .output-line.detail { color: #888; padding-left: 20px; }
        .result-box { padding: 20px; border-radius: 6px; margin-bottom: 20px; }
        .result-box.success { background: #d4edda; border: 1px solid #28a745; }
        .result-box.error { background: #f8d7da; border: 1px solid #dc3545; }
        .result-box h3 { margin-bottom: 8px; }
        .actions { display: flex; gap: 12px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Recalculate All Matches</h1>
            <p class="subtitle">Using UnifiedMatchingEngine v2.2.0</p>
            
            <?php if (!$isRunning): ?>
                <div class="info-box">
                    <h3>Formula</h3>
                    <p>Location (50) + Phase (20) + Grade (15) + Subject (15) = 100 points max</p>
                    <p style="margin-top: 8px;">Same-region rule: Users in the same region will be disqualified from matching.</p>
                </div>
                
                <div class="warning-box">
                    <h3>Warning</h3>
                    <ul>
                        <li>This will backup and then clear all existing match scores</li>
                        <li>All matches will be recalculated using UnifiedMatchingEngine</li>
                        <li>This may take several minutes depending on the number of users</li>
                        <li>Test pair (User 676 <-> User 639) will be verified</li>
                    </ul>
                </div>
                
                <form method="POST">
                    <button type="submit" name="run_recalculation" class="btn btn-danger">
                        Run Recalculation Now
                    </button>
                </form>
            <?php else: ?>
                <?php if ($success): ?>
                    <div class="result-box success">
                        <h3>Recalculation Complete</h3>
                        <p>All matches have been recalculated using UnifiedMatchingEngine. Check the output below for details.</p>
                    </div>
                <?php elseif ($error): ?>
                    <div class="result-box error">
                        <h3>Error Occurred</h3>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    </div>
                <?php endif; ?>
                
                <h3 style="margin-bottom: 12px;">Output Log</h3>
                <div class="output-container">
                    <?php foreach ($output as $line): ?>
                        <div class="output-line <?php echo $line['type']; ?>">
                            <span class="time">[<?php echo $line['time']; ?>]</span>
                            <?php echo htmlspecialchars($line['message']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="actions">
                    <a href="match-calculator-tester.php" class="btn btn-primary">Go to Match Calculator Tester</a>
                    <a href="run-recalculate-matches.php" class="btn btn-back">Run Again</a>
                    <a href="../matches.php" class="btn btn-back">Back to Matches</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
