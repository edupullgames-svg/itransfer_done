<?php
/**
 * Browser-Based Match Calculation Runner
 * Safely execute match calculation from admin panel
 */

session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';

// Require admin access
Auth::requireAdmin();

$action = $_GET['action'] ?? 'form';
$useNewScript = isset($_GET['script']) && $_GET['script'] === 'new';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Run Match Calculation - iTransfer Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 { font-size: 28px; margin-bottom: 10px; }
        .header p { opacity: 0.9; }
        .content { padding: 40px; }
        .warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 4px;
        }
        .info {
            background: #d1ecf1;
            border-left: 4px solid #0dcaf0;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 4px;
        }
        .success {
            background: #d4edda;
            border-left: 4px solid #28a745;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 4px;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s;
            margin-right: 10px;
        }
        .btn:hover { background: #5568d3; transform: translateY(-2px); }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .script-option {
            border: 2px solid #e9ecef;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .script-option:hover { border-color: #667eea; background: #f8f9fa; }
        .script-option input[type="radio"] { margin-right: 10px; }
        .script-option h3 { margin-bottom: 10px; color: #333; }
        .script-option p { color: #666; font-size: 14px; }
        .output {
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            line-height: 1.6;
            max-height: 500px;
            overflow-y: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .loader {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .stat-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        .stat-card h4 {
            color: #667eea;
            font-size: 32px;
            margin-bottom: 5px;
        }
        .stat-card p { color: #666; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔄 Match Calculation Runner</h1>
            <p>Execute match calculation algorithm to generate teacher compatibility scores</p>
        </div>
        
        <div class="content">
            <?php if ($action === 'form'): ?>
                
                <div class="warning">
                    <strong>⚠️ Important:</strong> Before running match calculation, ensure the <code>user_grades</code> and <code>user_subjects</code> tables exist in your database. If not, run the migration first.
                </div>
                
                <div class="info">
                    <strong>ℹ️ What this does:</strong>
                    <ul style="margin-top: 10px; margin-left: 20px;">
                        <li>Calculates compatibility scores between all active teachers</li>
                        <li>Considers: teaching phase, subjects, location, experience, and distance</li>
                        <li>Creates/updates match records in the database</li>
                        <li>Sends notifications for high-quality matches (score ≥ 75)</li>
                        <li>Cleans up obsolete matches from inactive users</li>
                    </ul>
                </div>
                
                <h3 style="margin-bottom: 20px;">Choose Match Algorithm:</h3>
                
                <form method="get" action="">
                    <input type="hidden" name="action" value="execute">
                    
                    <label class="script-option">
                        <input type="radio" name="script" value="new" checked>
                        <div>
                            <h3>✨ Advanced Algorithm (Recommended)</h3>
                            <p><strong>Location:</strong> <code>/scripts/calculate-matches.php</code></p>
                            <p>Uses sophisticated 4-factor scoring system with user_grades and user_subjects tables. Best for accurate matching.</p>
                        </div>
                    </label>
                    
                    <label class="script-option">
                        <input type="radio" name="script" value="old">
                        <div>
                            <h3>🔧 Legacy Algorithm</h3>
                            <p><strong>Location:</strong> <code>/cron/calculate_matches.php</code></p>
                            <p>Original algorithm using inline subject/grade fields. Use if new tables don't exist yet.</p>
                        </div>
                    </label>
                    
                    <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e9ecef;">
                        <button type="submit" class="btn">▶️ Run Match Calculation</button>
                        <a href="system-diagnostics.php" class="btn btn-secondary">← Back to Diagnostics</a>
                    </div>
                </form>
                
            <?php elseif ($action === 'execute'): ?>
                
                <div class="info">
                    <strong>🚀 Executing Match Calculation...</strong>
                    <p>This may take 30-60 seconds depending on the number of users. Please wait...</p>
                </div>
                
                <div class="loader"></div>
                
                <?php
                // Determine which script to run
                $scriptPath = $useNewScript 
                    ? __DIR__ . '/../scripts/calculate-matches.php'
                    : __DIR__ . '/../cron/calculate_matches.php';
                
                if (!file_exists($scriptPath)) {
                    echo '<div class="warning"><strong>Error:</strong> Script file not found: ' . htmlspecialchars($scriptPath) . '</div>';
                    echo '<a href="?action=form" class="btn">← Try Again</a>';
                    exit;
                }
                
                // Capture output
                ob_start();
                $startTime = microtime(true);
                
                try {
                    // Execute the script
                    include $scriptPath;
                    $output = ob_get_clean();
                    $duration = round(microtime(true) - $startTime, 2);
                    $success = true;
                } catch (Exception $e) {
                    $output = ob_get_clean();
                    $output .= "\n\nERROR: " . $e->getMessage();
                    $output .= "\n\nStack Trace:\n" . $e->getTraceAsString();
                    $duration = round(microtime(true) - $startTime, 2);
                    $success = false;
                }
                
                // Parse results from output
                preg_match('/Total matches processed: (\d+)/', $output, $totalMatches);
                preg_match('/New matches created: (\d+)/', $output, $newMatches);
                preg_match('/Existing matches updated: (\d+)/', $output, $updatedMatches);
                preg_match('/Obsolete matches deleted: (\d+)/', $output, $deletedMatches);
                
                // Fallback: try to get counts from database
                if (!isset($totalMatches[1])) {
                    try {
                        $pdo = Database::getInstance()->getConnection();
                        $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores");
                        $totalMatches[1] = $stmt->fetchColumn();
                    } catch (Exception $e) {
                        $totalMatches[1] = 'N/A';
                    }
                }
                ?>
                
                <?php if ($success): ?>
                    <div class="success">
                        <strong>✅ Match Calculation Completed Successfully!</strong>
                        <p>Execution time: <?php echo $duration; ?> seconds</p>
                    </div>
                <?php else: ?>
                    <div class="warning">
                        <strong>⚠️ Match Calculation Completed with Errors</strong>
                        <p>Execution time: <?php echo $duration; ?> seconds</p>
                    </div>
                <?php endif; ?>
                
                <div class="stats">
                    <div class="stat-card">
                        <h4><?php echo $totalMatches[1] ?? '0'; ?></h4>
                        <p>Total Matches</p>
                    </div>
                    <div class="stat-card">
                        <h4><?php echo $newMatches[1] ?? '0'; ?></h4>
                        <p>New Matches</p>
                    </div>
                    <div class="stat-card">
                        <h4><?php echo $updatedMatches[1] ?? '0'; ?></h4>
                        <p>Updated</p>
                    </div>
                    <div class="stat-card">
                        <h4><?php echo $deletedMatches[1] ?? '0'; ?></h4>
                        <p>Deleted</p>
                    </div>
                </div>
                
                <h3 style="margin-top: 30px; margin-bottom: 15px;">Execution Output:</h3>
                <div class="output"><?php echo htmlspecialchars($output); ?></div>
                
                <div style="margin-top: 30px;">
                    <a href="system-diagnostics.php" class="btn">📊 View Diagnostics</a>
                    <a href="?action=form" class="btn btn-secondary">🔄 Run Again</a>
                </div>
                
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
