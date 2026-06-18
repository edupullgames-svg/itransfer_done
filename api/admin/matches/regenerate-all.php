<?php
/**
 * MATCH REGENERATION SCRIPT - UNIFIED ENGINE VERSION
 * Populates the match_scores table using the UnifiedMatchingEngine
 * This ensures consistent scoring across the entire platform
 * 
 * @version 3.0.0 - Uses UnifiedMatchingEngine for all calculations
 */
set_time_limit(600); // 10 minutes max
ini_set('memory_limit', '512M');

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/UnifiedMatchingEngine.php';

// Security check
if (php_sapi_name() !== 'cli') {
    if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
        http_response_code(403);
        die(json_encode(['success' => false, 'error' => 'Unauthorized access']));
    }
}

$htmlOutput = isset($_GET['format']) && $_GET['format'] === 'html';
$returnUrl = $_GET['return_url'] ?? BASE_PATH . '/admin/diagnostic-matches.php';
$clearExisting = isset($_GET['clear']) ? $_GET['clear'] === '1' : true;

if ($htmlOutput) {
    echo '<!DOCTYPE html><html><head><title>Match Generation - Unified Engine</title>';
    echo '<style>';
    echo 'body { font-family: system-ui; max-width: 900px; margin: 40px auto; padding: 20px; background: #0f172a; color: #e2e8f0; }';
    echo '.log { background: #1e293b; padding: 15px; border-radius: 8px; margin: 10px 0; border-left: 4px solid #3b82f6; }';
    echo '.success { border-left-color: #10b981; }';
    echo '.error { border-left-color: #ef4444; }';
    echo '.warning { border-left-color: #f59e0b; }';
    echo '.progress { background: #334155; height: 30px; border-radius: 15px; overflow: hidden; margin: 15px 0; }';
    echo '.progress-bar { background: linear-gradient(90deg, #3b82f6, #8b5cf6); height: 100%; transition: width 0.3s; text-align: center; line-height: 30px; color: #fff; font-weight: 600; }';
    echo 'h1 { color: #fb923c; }';
    echo '.code { background: #0c1221; padding: 10px; border-radius: 6px; font-family: monospace; margin: 10px 0; font-size: 12px; }';
    echo '.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin: 20px 0; }';
    echo '.stat-card { background: #334155; padding: 15px; border-radius: 8px; text-align: center; }';
    echo '.stat-value { font-size: 24px; font-weight: bold; color: #60a5fa; }';
    echo '.stat-label { font-size: 12px; color: #94a3b8; margin-top: 5px; }';
    echo '</style></head><body>';
    echo '<h1>🔄 Regenerating All Matches (Unified Engine v3.0)</h1>';
    echo '<div class="log warning"><strong>Using UnifiedMatchingEngine</strong> - Formula v2.3.2 with proper location/phase/grade/subject scoring</div>';
    flush();
}

$startTime = microtime(true);
$stats = [
    'users_processed' => 0,
    'pairs_evaluated' => 0,
    'matches_created' => 0,
    'matches_skipped_disqualified' => 0,
    'matches_skipped_low_score' => 0,
    'errors' => 0,
    'error_details' => [],
    'score_distribution' => [
        'excellent_85plus' => 0,
        'good_70_84' => 0,
        'fair_55_69' => 0,
        'potential_40_54' => 0,
        'low_20_39' => 0
    ]
];

try {
    $matchingEngine = new UnifiedMatchingEngine($pdo);
    
    if ($htmlOutput) {
        echo '<div class="log">✓ UnifiedMatchingEngine initialized (Formula v2.3.2)</div>';
        flush();
    }
    
    // Get all active users with transfer requests
    $stmt = $pdo->query("
        SELECT DISTINCT u.id, u.name, u.role
        FROM users u
        JOIN transfer_requests tr ON u.id = tr.user_id
        WHERE tr.status = 'active'
          AND u.status = 'active'
          AND u.approval_status = 'approved'
        ORDER BY u.id
    ");
    
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalUsers = count($users);
    
    if ($htmlOutput) {
        echo '<div class="log">✓ Found ' . $totalUsers . ' active users with transfer requests</div>';
        echo '<div class="progress"><div class="progress-bar" id="progress" style="width:0%">0%</div></div>';
        flush();
    }
    
    // Optionally clear existing matches
    if ($clearExisting) {
        $pdo->exec("DELETE FROM match_scores WHERE 1=1");
        if ($htmlOutput) {
            echo '<div class="log">✓ Cleared existing matches from database</div>';
            flush();
        }
    }
    
    // Build user profiles cache
    $userProfiles = [];
    foreach ($users as $user) {
        $profile = $matchingEngine->getUserMatchProfile($user['id']);
        if ($profile && !empty($profile['transfer_request_id'])) {
            $userProfiles[$user['id']] = $profile;
        }
    }
    
    $totalWithProfiles = count($userProfiles);
    if ($htmlOutput) {
        echo '<div class="log">✓ Loaded ' . $totalWithProfiles . ' user profiles with active transfer requests</div>';
        flush();
    }
    
    // Calculate all pairs
    $userIds = array_keys($userProfiles);
    $totalPairs = ($totalWithProfiles * ($totalWithProfiles - 1)) / 2;
    $processedPairs = 0;
    
    if ($htmlOutput) {
        echo '<div class="log">✓ Will evaluate up to ' . number_format($totalPairs) . ' user pairs</div>';
        flush();
    }
    
    // Process each unique pair (A,B where A < B to avoid duplicates)
    for ($i = 0; $i < count($userIds); $i++) {
        $userAId = $userIds[$i];
        $userA = $userProfiles[$userAId];
        $stats['users_processed']++;
        
        for ($j = $i + 1; $j < count($userIds); $j++) {
            $userBId = $userIds[$j];
            $userB = $userProfiles[$userBId];
            
            $stats['pairs_evaluated']++;
            $processedPairs++;
            
            try {
                // Calculate match score using UnifiedMatchingEngine
                $scores = $matchingEngine->calculateMatchScore($userA, $userB);
                
                if ($scores['disqualified']) {
                    $stats['matches_skipped_disqualified']++;
                    continue;
                }
                
                $totalScore = $scores['total_score'];
                
                // Track score distribution
                if ($totalScore >= 85) {
                    $stats['score_distribution']['excellent_85plus']++;
                } elseif ($totalScore >= 70) {
                    $stats['score_distribution']['good_70_84']++;
                } elseif ($totalScore >= 55) {
                    $stats['score_distribution']['fair_55_69']++;
                } elseif ($totalScore >= 40) {
                    $stats['score_distribution']['potential_40_54']++;
                } elseif ($totalScore >= 20) {
                    $stats['score_distribution']['low_20_39']++;
                }
                
                // Only store matches with score >= 20 (UnifiedMatchingEngine::MIN_SCORE_TO_STORE)
                if ($totalScore >= 20) {
                    $saved = $matchingEngine->saveMatchScore($userAId, $userBId, $scores);
                    if ($saved) {
                        $stats['matches_created']++;
                    }
                } else {
                    $stats['matches_skipped_low_score']++;
                }
                
            } catch (Exception $e) {
                $stats['errors']++;
                if (count($stats['error_details']) < 10) {
                    $stats['error_details'][] = "Pair ($userAId, $userBId): " . $e->getMessage();
                }
            }
        }
        
        // Update progress every 10 users
        if ($htmlOutput && ($i % 10 == 0 || $i == count($userIds) - 1)) {
            $progress = $totalWithProfiles > 0 ? round((($i + 1) / $totalWithProfiles) * 100) : 100;
            echo '<script>document.getElementById("progress").style.width="' . $progress . '%";document.getElementById("progress").textContent="' . $progress . '% (' . number_format($stats['matches_created']) . ' matches)";</script>';
            flush();
        }
    }
    
    $duration = round(microtime(true) - $startTime, 2);
    
    if ($htmlOutput) {
        echo '<script>document.getElementById("progress").style.width="100%";document.getElementById("progress").textContent="100% Complete";</script>';
        
        echo '<div class="log success">';
        echo '<h2>✅ Match Generation Complete!</h2>';
        echo '</div>';
        
        echo '<div class="stats-grid">';
        echo '<div class="stat-card"><div class="stat-value">' . number_format($stats['users_processed']) . '</div><div class="stat-label">Users Processed</div></div>';
        echo '<div class="stat-card"><div class="stat-value">' . number_format($stats['pairs_evaluated']) . '</div><div class="stat-label">Pairs Evaluated</div></div>';
        echo '<div class="stat-card"><div class="stat-value">' . number_format($stats['matches_created']) . '</div><div class="stat-label">Matches Stored</div></div>';
        echo '<div class="stat-card"><div class="stat-value">' . $duration . 's</div><div class="stat-label">Duration</div></div>';
        echo '</div>';
        
        echo '<div class="log">';
        echo '<h3>Score Distribution (Stored Matches)</h3>';
        echo '<p>🏆 Excellent (85%+): <strong>' . $stats['score_distribution']['excellent_85plus'] . '</strong> - Premium users see these</p>';
        echo '<p>⭐ Good (70-84%): <strong>' . $stats['score_distribution']['good_70_84'] . '</strong></p>';
        echo '<p>👍 Fair (55-69%): <strong>' . $stats['score_distribution']['fair_55_69'] . '</strong></p>';
        echo '<p>📊 Potential (40-54%): <strong>' . $stats['score_distribution']['potential_40_54'] . '</strong> - Standard users see 50%+</p>';
        echo '<p>📉 Low (20-39%): <strong>' . $stats['score_distribution']['low_20_39'] . '</strong> - Free users see 40%+</p>';
        echo '</div>';
        
        echo '<div class="log">';
        echo '<h3>Filtering Summary</h3>';
        echo '<p>Disqualified (role/region mismatch): ' . number_format($stats['matches_skipped_disqualified']) . '</p>';
        echo '<p>Below threshold (&lt;20%): ' . number_format($stats['matches_skipped_low_score']) . '</p>';
        echo '<p>Errors: ' . $stats['errors'] . '</p>';
        echo '</div>';
        
        if ($stats['errors'] > 0 && !empty($stats['error_details'])) {
            echo '<div class="log error">';
            echo '<h3>Error Details (first 10)</h3>';
            echo '<div class="code">';
            foreach ($stats['error_details'] as $error) {
                echo htmlspecialchars($error) . '<br>';
            }
            echo '</div>';
            echo '</div>';
        }
        
        echo '<div style="margin-top:30px; text-align:center;">';
        echo '<a href="' . htmlspecialchars($returnUrl) . '" style="display:inline-block; padding:12px 24px; background:#10b981; color:#fff; text-decoration:none; border-radius:6px; font-weight:600;">← Back to Diagnostic</a>';
        echo ' <a href="' . BASE_PATH . '/admin/matches.php" style="display:inline-block; padding:12px 24px; background:#3b82f6; color:#fff; text-decoration:none; border-radius:6px; font-weight:600;">View Admin Matches →</a>';
        echo '</div>';
        
        echo '</body></html>';
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'stats' => $stats,
            'duration' => $duration,
            'engine_version' => '2.3.2'
        ], JSON_PRETTY_PRINT);
    }
    
} catch (Exception $e) {
    $error = $e->getMessage();
    error_log("[MATCH-GEN-FATAL] " . $error);
    
    if ($htmlOutput) {
        echo '<div class="log error">';
        echo '<h2>❌ Fatal Error During Generation</h2>';
        echo '<div class="code">' . htmlspecialchars($error) . '</div>';
        echo '<p>File: ' . $e->getFile() . '</p>';
        echo '<p>Line: ' . $e->getLine() . '</p>';
        echo '</div>';
        echo '</body></html>';
    } else {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false, 
            'error' => $error,
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ], JSON_PRETTY_PRINT);
    }
}
