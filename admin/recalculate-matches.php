<?php
/**
 * Match Recalculation Tool v2.9.0
 * Browser-based interface to run match calculation script
 * 
 * ENHANCED: 
 * - Clear stale matches before recalculating
 * - Better diagnostics for multi-request users
 * - Force full recalculation option
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

global $pdo;

// Get diagnostic stats
$stats = [
    'total_users' => 0,
    'users_with_active_requests' => 0,
    'users_with_multiple_requests' => 0,
    'total_active_requests' => 0,
    'current_matches' => 0,
    'perfect_matches' => 0,
    'avg_score' => 0
];

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active' AND approval_status = 'approved'");
    $stats['total_users'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM transfer_requests WHERE status = 'active'");
    $stats['users_with_active_requests'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM (SELECT user_id FROM transfer_requests WHERE status = 'active' GROUP BY user_id HAVING COUNT(*) > 1) as multi");
    $stats['users_with_multiple_requests'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status = 'active'");
    $stats['total_active_requests'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores");
    $stats['current_matches'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 90");
    $stats['perfect_matches'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT AVG(total_score) FROM match_scores");
    $stats['avg_score'] = round($stmt->fetchColumn() ?? 0, 1);
} catch (Exception $e) {
    error_log("Stats error: " . $e->getMessage());
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Recalculate Matches')
       ->setPageDescription('Run match calculation algorithm to update all compatibility scores')
       ->setSidebarActive('system-health')
       ->addBreadcrumb('Recalculate Matches');

$layout->renderHeader();
?>

<div class="container-fluid px-4 py-4">
    
    <!-- Header -->
    <div class="d-flex align-items-center mb-4">
        <div class="p-3 bg-gradient-primary rounded-3 shadow-sm me-3">
            <i data-lucide="refresh-cw" class="text-white" style="width: 32px; height: 32px;"></i>
        </div>
        <div>
            <h1 class="h3 mb-0 fw-bold">Match Recalculation</h1>
            <p class="text-muted mb-0">Run match calculation algorithm to update all compatibility scores</p>
        </div>
    </div>

    <!-- Pre-Calculation Diagnostics -->
    <div class="row mb-4">
        <div class="col-lg-12">
            <div class="card border-0 shadow-sm border-info border-2">
                <div class="card-header bg-info bg-opacity-10 border-0 py-3">
                    <h5 class="mb-0 fw-bold text-info">
                        <i data-lucide="bar-chart-3" class="me-2" style="width: 20px; height: 20px;"></i>
                        System Diagnostics (v2.9.0)
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-2">
                            <div class="p-3 bg-light rounded-3 text-center">
                                <div class="text-muted small mb-1">Active Users</div>
                                <div class="h4 mb-0 fw-bold"><?= number_format($stats['total_users']) ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="p-3 bg-light rounded-3 text-center">
                                <div class="text-muted small mb-1">With Requests</div>
                                <div class="h4 mb-0 fw-bold text-primary"><?= number_format($stats['users_with_active_requests']) ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="p-3 bg-warning bg-opacity-10 rounded-3 text-center border border-warning">
                                <div class="text-muted small mb-1">Multi-Request</div>
                                <div class="h4 mb-0 fw-bold text-warning"><?= number_format($stats['users_with_multiple_requests']) ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="p-3 bg-light rounded-3 text-center">
                                <div class="text-muted small mb-1">Total Requests</div>
                                <div class="h4 mb-0 fw-bold"><?= number_format($stats['total_active_requests']) ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="p-3 bg-success bg-opacity-10 rounded-3 text-center border border-success">
                                <div class="text-muted small mb-1">Current Matches</div>
                                <div class="h4 mb-0 fw-bold text-success"><?= number_format($stats['current_matches']) ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="p-3 bg-danger bg-opacity-10 rounded-3 text-center border border-danger">
                                <div class="text-muted small mb-1">Perfect (90%+)</div>
                                <div class="h4 mb-0 fw-bold text-danger"><?= number_format($stats['perfect_matches']) ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($stats['users_with_multiple_requests'] > 0): ?>
                    <div class="alert alert-warning mt-3 mb-0">
                        <strong><i data-lucide="info" style="width: 16px; height: 16px;"></i> Multi-Request Users:</strong> 
                        <?= $stats['users_with_multiple_requests'] ?> users have submitted requests to multiple regions. 
                        The match calculator (v2.8.0+) will find the best matching pair for each user combination.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Current Status Card -->
    <div class="row mb-4">
        <div class="col-lg-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0 fw-bold">
                        <i data-lucide="activity" class="me-2" style="width: 20px; height: 20px;"></i>
                        Current Match Status
                    </h5>
                </div>
                <div class="card-body">
                    <div id="current-status-container">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary mb-3" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="text-muted">Loading current match statistics...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Card -->
    <div class="row mb-4">
        <div class="col-lg-12">
            <div class="card border-0 shadow-sm border-warning border-2">
                <div class="card-header bg-warning bg-opacity-10 border-0 py-3">
                    <h5 class="mb-0 fw-bold text-warning">
                        <i data-lucide="alert-triangle" class="me-2" style="width: 20px; height: 20px;"></i>
                        Recalculate All Matches
                    </h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info mb-3">
                        <strong>What this does:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Recalculates compatibility scores for all active user pairs</li>
                            <li>Updates match_scores table with new scores</li>
                            <li>Removes obsolete matches where users are no longer active</li>
                            <li>Sends notifications for new high-quality matches</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-warning mb-3">
                        <strong><i data-lucide="clock" style="width: 16px; height: 16px;"></i> Processing Time:</strong> 
                        This may take 30-120 seconds depending on the number of users.
                    </div>

                    <div class="d-flex gap-3 flex-wrap">
                        <button 
                            id="run-calculation-btn" 
                            class="btn btn-lg btn-primary px-5"
                            onclick="runCalculation(false)">
                            <i data-lucide="play-circle" class="me-2" style="width: 20px; height: 20px;"></i>
                            Run Match Calculation
                        </button>
                        
                        <button 
                            id="force-calculation-btn" 
                            class="btn btn-lg btn-danger px-4"
                            onclick="runCalculation(true)">
                            <i data-lucide="refresh-cw" class="me-2" style="width: 20px; height: 20px;"></i>
                            Force Full Recalculation
                        </button>
                    </div>
                    
                    <div class="alert alert-secondary mt-3 mb-0">
                        <strong>Force Full Recalculation:</strong> Clears ALL existing matches and recalculates from scratch. 
                        Use this if matches are missing for users with multiple transfer requests.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Results Card -->
    <div id="results-card" class="row d-none">
        <div class="col-lg-12">
            <div class="card border-0 shadow-sm" id="results-card-element">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0 fw-bold">
                        <i data-lucide="check-circle" class="me-2" style="width: 20px; height: 20px;"></i>
                        Calculation Results
                    </h5>
                </div>
                <div class="card-body">
                    <div id="results-container"></div>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';

// Load current status on page load
document.addEventListener('DOMContentLoaded', function() {
    loadCurrentStatus();
    if (typeof lucide !== 'undefined') lucide.createIcons();
});

async function loadCurrentStatus() {
    try {
        const response = await fetch(BASE_PATH + '/api/admin/match-diagnostics.php?action=calculate&test_mode=1');
        const data = await response.json();
        
        const stats = data.details?.score_statistics || {};
        const issues = data.details?.issues || [];
        const warnings = data.details?.warnings || [];
        
        let html = '<div class="row g-3">';
        
        // Total Matches
        html += `
            <div class="col-md-3">
                <div class="p-3 bg-light rounded-3">
                    <div class="text-muted small mb-1">Total Matches</div>
                    <div class="h4 mb-0 fw-bold">${stats.total_matches?.toLocaleString() || 0}</div>
                </div>
            </div>
        `;
        
        // Unique Scores
        const uniqueScores = parseInt(stats.unique_scores) || 0;
        const scoreColor = uniqueScores === 1 ? 'danger' : (uniqueScores < 10 ? 'warning' : 'success');
        html += `
            <div class="col-md-3">
                <div class="p-3 bg-light rounded-3">
                    <div class="text-muted small mb-1">Unique Scores</div>
                    <div class="h4 mb-0 fw-bold text-${scoreColor}">${uniqueScores}</div>
                </div>
            </div>
        `;
        
        // Score Range
        html += `
            <div class="col-md-3">
                <div class="p-3 bg-light rounded-3">
                    <div class="text-muted small mb-1">Score Range</div>
                    <div class="h4 mb-0 fw-bold">${stats.min_score || 0} - ${stats.max_score || 0}</div>
                </div>
            </div>
        `;
        
        // Average Score
        html += `
            <div class="col-md-3">
                <div class="p-3 bg-light rounded-3">
                    <div class="text-muted small mb-1">Average Score</div>
                    <div class="h4 mb-0 fw-bold">${parseFloat(stats.avg_score || 0).toFixed(2)}</div>
                </div>
            </div>
        `;
        
        html += '</div>';
        
        // Issues
        if (issues.length > 0) {
            html += '<div class="alert alert-danger mt-3 mb-0"><strong>Issues Detected:</strong><ul class="mb-0 mt-2">';
            issues.forEach(issue => {
                html += `<li>${escapeHtml(issue)}</li>`;
            });
            html += '</ul></div>';
        }
        
        // Warnings
        if (warnings.length > 0) {
            html += '<div class="alert alert-warning mt-3 mb-0"><strong>Warnings:</strong><ul class="mb-0 mt-2">';
            warnings.forEach(warning => {
                html += `<li>${escapeHtml(warning)}</li>`;
            });
            html += '</ul></div>';
        }
        
        document.getElementById('current-status-container').innerHTML = html;
        
    } catch (error) {
        document.getElementById('current-status-container').innerHTML = `
            <div class="alert alert-danger">
                <strong>Error:</strong> Failed to load current status. ${escapeHtml(error.message)}
            </div>
        `;
    }
}

async function runCalculation(forceFullRecalculation = false) {
    const btn = document.getElementById('run-calculation-btn');
    const forceBtn = document.getElementById('force-calculation-btn');
    const resultsCard = document.getElementById('results-card');
    const resultsContainer = document.getElementById('results-container');
    const resultsCardElement = document.getElementById('results-card-element');
    
    // Disable both buttons and show loading
    btn.disabled = true;
    forceBtn.disabled = true;
    
    if (forceFullRecalculation) {
        forceBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Clearing & Recalculating...';
    } else {
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Running calculation...';
    }
    
    resultsCard.classList.remove('d-none');
    resultsCardElement.className = 'card border-0 shadow-sm border-primary border-2';
    resultsContainer.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">Processing...</span>
            </div>
            <h5 class="fw-bold mb-2">${forceFullRecalculation ? 'Force Recalculating All Matches...' : 'Calculating Matches...'}</h5>
            <p class="text-muted">${forceFullRecalculation ? 'Clearing existing matches and recalculating from scratch. This may take 2-5 minutes.' : 'This may take 30-120 seconds. Please wait...'}</p>
        </div>
    `;
    
    try {
        const startTime = Date.now();
        
        // Call the calculation script via API
        const response = await fetch(BASE_PATH + '/api/admin/run-match-calculation.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                force_full_recalculation: forceFullRecalculation
            })
        });
        
        const data = await response.json();
        const duration = ((Date.now() - startTime) / 1000).toFixed(2);
        
        if (data.success) {
            resultsCardElement.className = 'card border-0 shadow-sm border-success border-2';
            resultsContainer.innerHTML = `
                <div class="alert alert-success mb-3">
                    <h5 class="alert-heading">
                        <i data-lucide="check-circle" class="me-2" style="width: 20px; height: 20px;"></i>
                        Match Calculation Completed Successfully!
                    </h5>
                    <p class="mb-0">All matches have been recalculated with updated scores.</p>
                </div>
                
                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <div class="p-3 bg-success bg-opacity-10 rounded-3 border border-success">
                            <div class="text-muted small mb-1">Total Processed</div>
                            <div class="h3 mb-0 fw-bold text-success">${data.total_matches?.toLocaleString() || 0}</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-primary bg-opacity-10 rounded-3 border border-primary">
                            <div class="text-muted small mb-1">New Matches</div>
                            <div class="h3 mb-0 fw-bold text-primary">${data.new_matches?.toLocaleString() || 0}</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-info bg-opacity-10 rounded-3 border border-info">
                            <div class="text-muted small mb-1">Updated</div>
                            <div class="h3 mb-0 fw-bold text-info">${data.updated_matches?.toLocaleString() || 0}</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-warning bg-opacity-10 rounded-3 border border-warning">
                            <div class="text-muted small mb-1">Deleted</div>
                            <div class="h3 mb-0 fw-bold text-warning">${data.deleted_matches?.toLocaleString() || 0}</div>
                        </div>
                    </div>
                </div>
                
                <div class="p-3 bg-light rounded-3">
                    <small class="text-muted">
                        <i data-lucide="clock" style="width: 14px; height: 14px;"></i>
                        Duration: ${duration} seconds
                    </small>
                </div>
                
                ${data.output ? `
                    <details class="mt-3">
                        <summary class="btn btn-sm btn-outline-secondary">View Execution Log</summary>
                        <pre class="mt-2 p-3 bg-dark text-light rounded-3 small" style="max-height: 400px; overflow-y: auto;">${escapeHtml(data.output)}</pre>
                    </details>
                ` : ''}
            `;
            
            // Reload current status
            setTimeout(loadCurrentStatus, 1000);
            
        } else {
            throw new Error(data.message || 'Calculation failed');
        }
        
    } catch (error) {
        resultsCardElement.className = 'card border-0 shadow-sm border-danger border-2';
        resultsContainer.innerHTML = `
            <div class="alert alert-danger">
                <h5 class="alert-heading">
                    <i data-lucide="x-circle" class="me-2" style="width: 20px; height: 20px;"></i>
                    Calculation Failed
                </h5>
                <p class="mb-0">${escapeHtml(error.message)}</p>
            </div>
        `;
    } finally {
        // Re-enable buttons
        btn.disabled = false;
        forceBtn.disabled = false;
        btn.innerHTML = '<i data-lucide="play-circle" class="me-2" style="width: 20px; height: 20px;"></i> Run Match Calculation';
        forceBtn.innerHTML = '<i data-lucide="refresh-cw" class="me-2" style="width: 20px; height: 20px;"></i> Force Full Recalculation';
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<?php $layout->renderFooter(); ?>
