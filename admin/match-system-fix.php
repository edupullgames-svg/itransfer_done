<?php
/**
 * Enhanced Match System Fix Tool
 * Lock file management, direct execution, and real-time diagnostics
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

global $pdo;

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Match System Fix Tool')
       ->setPageDescription('Advanced diagnostic with lock management and direct execution')
       ->setSidebarActive('diagnostics')
       ->addBreadcrumb('Match Fix');

$layout->renderHeader();
?>

<style>
.fix-grid {
    display: grid;
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.diagnostic-panel {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #f0f0f0;
}

.panel-title {
    font-size: 1.25rem;
    font-weight: 700;
    color: #1a1a1a;
}

.status-indicator {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.875rem;
    font-weight: 600;
}

.status-error { background: #fee; color: #c00; }
.status-warning { background: #fff3cd; color: #856404; }
.status-success { background: #d4edda; color: #155724; }
.status-pending { background: #e7f3ff; color: #004085; }

.metric-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin: 1rem 0;
}

.metric-card {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 8px;
    text-align: center;
}

.metric-value {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1a1a1a;
    line-height: 1;
}

.metric-label {
    font-size: 0.75rem;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-top: 0.5rem;
}

.log-container {
    background: #1e1e1e;
    color: #d4d4d4;
    padding: 1rem;
    border-radius: 8px;
    font-family: 'Courier New', monospace;
    font-size: 0.875rem;
    max-height: 400px;
    overflow-y: auto;
    white-space: pre-wrap;
    word-wrap: break-word;
}

.log-line {
    margin: 0.25rem 0;
    padding: 0.25rem 0;
}

.log-success { color: #4ec9b0; }
.log-error { color: #f48771; }
.log-warning { color: #dcdcaa; }
.log-info { color: #9cdcfe; }

.button-group {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.btn-primary {
    background: #007bff;
    color: white;
    padding: 0.75rem 1.5rem;
    border-radius: 6px;
    border: none;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-primary:hover:not(:disabled) {
    background: #0056b3;
    transform: translateY(-1px);
}

.btn-danger {
    background: #dc3545;
    color: white;
    padding: 0.75rem 1.5rem;
    border-radius: 6px;
    border: none;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-danger:hover:not(:disabled) {
    background: #c82333;
}

.btn-success {
    background: #28a745;
    color: white;
    padding: 0.75rem 1.5rem;
    border-radius: 6px;
    border: none;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-success:hover:not(:disabled) {
    background: #218838;
}

button:disabled {
    opacity: 0.5;
    cursor: not-allowed !important;
}

.alert {
    padding: 1rem;
    border-radius: 6px;
    margin-bottom: 1rem;
}

.alert-warning {
    background: #fff3cd;
    border-left: 4px solid #ffc107;
    color: #856404;
}

.alert-danger {
    background: #f8d7da;
    border-left: 4px solid #dc3545;
    color: #721c24;
}

.alert-success {
    background: #d4edda;
    border-left: 4px solid #28a745;
    color: #155724;
}

.spinner {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 2px solid #ffffff;
    border-top-color: transparent;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

.file-list {
    background: #f8f9fa;
    border-radius: 6px;
    padding: 1rem;
    margin: 1rem 0;
}

.file-item {
    padding: 0.5rem;
    border-left: 3px solid #dc3545;
    margin: 0.5rem 0;
    font-family: monospace;
    font-size: 0.875rem;
}

.progress-bar-container {
    background: #e9ecef;
    height: 8px;
    border-radius: 4px;
    overflow: hidden;
    margin: 1rem 0;
}

.progress-bar {
    height: 100%;
    background: linear-gradient(90deg, #007bff, #0056b3);
    transition: width 0.3s ease;
}
</style>

<div class="container-fluid px-4 py-4">
    <div class="fix-grid">
        <!-- Lock File Status Panel -->
        <div class="diagnostic-panel">
            <div class="panel-header">
                <h2 class="panel-title">Lock File Status</h2>
                <span id="lockStatus" class="status-indicator status-pending">Checking...</span>
            </div>
            
            <div id="lockInfo"></div>
            
            <div class="button-group" style="margin-top: 1rem;">
                <button onclick="checkLock()" class="btn-primary">
                    Refresh Lock Status
                </button>
                <button onclick="removeLock()" class="btn-danger" id="removeLockBtn" style="display: none;">
                    Force Remove Lock
                </button>
            </div>
        </div>

        <!-- System Status Panel -->
        <div class="diagnostic-panel">
            <div class="panel-header">
                <h2 class="panel-title">System Status</h2>
                <span id="systemStatus" class="status-indicator status-pending">Analyzing...</span>
            </div>
            
            <div class="metric-grid" id="metricsContainer">
                <div class="metric-card">
                    <div class="metric-value" id="matchCount">-</div>
                    <div class="metric-label">Total Matches</div>
                </div>
                <div class="metric-card">
                    <div class="metric-value" id="uniqueScores">-</div>
                    <div class="metric-label">Unique Scores</div>
                </div>
                <div class="metric-card">
                    <div class="metric-value" id="avgScore">-</div>
                    <div class="metric-label">Average Score</div>
                </div>
                <div class="metric-card">
                    <div class="metric-value" id="coveragePercent">-</div>
                    <div class="metric-label">Data Coverage</div>
                </div>
            </div>
            
            <div id="diagnosisInfo"></div>
        </div>

        <!-- Execution Panel -->
        <div class="diagnostic-panel">
            <div class="panel-header">
                <h2 class="panel-title">Direct Execution</h2>
            </div>
            
            <div class="alert alert-warning">
                <strong>Direct Execution Mode:</strong> Bypasses shell_exec() and runs the match algorithm directly in PHP with full error reporting and real-time logging.
            </div>
            
            <div class="button-group">
                <button onclick="runDirectExecution()" class="btn-success" id="directExecBtn">
                    <span id="execBtnText">Run Direct Match Calculation</span>
                    <span id="execSpinner" style="display: none;" class="spinner"></span>
                </button>
                <button onclick="runFullFix()" class="btn-primary" id="fullFixBtn">
                    <span id="fixBtnText">Nuclear Fix (Populate + Recalculate)</span>
                    <span id="fixSpinner" style="display: none;" class="spinner"></span>
                </button>
            </div>
            
            <div id="progressContainer" style="display: none; margin-top: 1rem;">
                <div class="progress-bar-container">
                    <div class="progress-bar" id="progressBar" style="width: 0%"></div>
                </div>
                <div id="progressText" style="text-align: center; font-size: 0.875rem; color: #666; margin-top: 0.5rem;"></div>
            </div>
            
            <div id="executionLog" style="margin-top: 1.5rem; display: none;">
                <h3 style="font-size: 1rem; font-weight: 600; margin-bottom: 0.5rem;">Execution Log</h3>
                <div class="log-container" id="logContainer"></div>
            </div>
        </div>

        <!-- Results Panel -->
        <div class="diagnostic-panel" id="resultsPanel" style="display: none;">
            <div class="panel-header">
                <h2 class="panel-title">Execution Results</h2>
                <span id="resultsStatus" class="status-indicator"></span>
            </div>
            
            <div id="resultsContent"></div>
        </div>

        <!-- Score Analysis Section -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="diagnostic-panel">
                    <div class="panel-header">
                        <h3 class="panel-title">Match Score Analysis</h3>
                        <button onclick="analyzeScores()" class="btn btn-sm btn-info">
                            <i class="fas fa-chart-bar"></i> Analyze Scores
                        </button>
                    </div>
                    <div id="scoreAnalysisResults"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let logLines = [];

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    checkLock();
    analyzeSystem();
});

// Check lock file status
async function checkLock() {
    try {
        const response = await fetch('/api/admin/match-execution.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'check_lock' })
        });
        
        const data = await response.json();
        
        if (data.success) {
            const lockStatus = document.getElementById('lockStatus');
            const lockInfo = document.getElementById('lockInfo');
            const removeLockBtn = document.getElementById('removeLockBtn');
            
            if (data.lockExists) {
                lockStatus.className = 'status-indicator status-warning';
                lockStatus.textContent = 'Lock File Exists';
                
                const ageMinutes = Math.floor(data.lockAge / 60);
                const isStale = data.lockAge > 3600;
                
                lockInfo.innerHTML = `
                    <div class="alert ${isStale ? 'alert-danger' : 'alert-warning'}">
                        <strong>${isStale ? 'STALE LOCK DETECTED' : 'Lock File Found'}</strong><br>
                        Age: ${ageMinutes} minutes old<br>
                        Path: <code>${data.lockPath}</code><br>
                        ${isStale ? '<br><strong>This lock is stale and should be removed.</strong>' : ''}
                    </div>
                `;
                
                removeLockBtn.style.display = 'inline-block';
            } else {
                lockStatus.className = 'status-indicator status-success';
                lockStatus.textContent = 'No Lock File';
                lockInfo.innerHTML = '<div class="alert alert-success">No lock file exists. System is ready for execution.</div>';
                removeLockBtn.style.display = 'none';
            }
        }
    } catch (error) {
        console.error('Error checking lock:', error);
        addLog('Error checking lock file: ' + error.message, 'error');
    }
}

// Remove lock file
async function removeLock() {
    if (!confirm('Are you sure you want to force remove the lock file? Only do this if you are certain no match calculation is running.')) {
        return;
    }
    
    try {
        const response = await fetch('/api/admin/match-execution.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'remove_lock' })
        });
        
        const data = await response.json();
        
        if (data.success) {
            addLog('Lock file removed successfully', 'success');
            checkLock();
        } else {
            addLog('Failed to remove lock: ' + data.message, 'error');
        }
    } catch (error) {
        addLog('Error removing lock: ' + error.message, 'error');
    }
}

// Analyze system status
async function analyzeSystem() {
    try {
        const response = await fetch('/api/admin/match-execution.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'analyze' })
        });
        
        const data = await response.json();
        
        if (data.success && data.analysis) {
            const analysis = data.analysis;
            
            // Update metrics
            document.getElementById('matchCount').textContent = analysis.matchStats.totalMatches.toLocaleString();
            document.getElementById('uniqueScores').textContent = analysis.matchStats.uniqueScores;
            document.getElementById('avgScore').textContent = analysis.matchStats.avgScore.toFixed(1);
            document.getElementById('coveragePercent').textContent = analysis.dataInUsers.gradeCoverage.toFixed(0) + '%';
            
            // Update system status
            const systemStatus = document.getElementById('systemStatus');
            if (analysis.hasCriticalIssues) {
                systemStatus.className = 'status-indicator status-error';
                systemStatus.textContent = 'CRITICAL ISSUES';
            } else {
                systemStatus.className = 'status-indicator status-success';
                systemStatus.textContent = 'HEALTHY';
            }
            
            // Show diagnosis
            const diagnosisInfo = document.getElementById('diagnosisInfo');
            if (analysis.hasCriticalIssues) {
                diagnosisInfo.innerHTML = `
                    <div class="alert alert-danger">
                        <h4 style="margin: 0 0 0.5rem 0; font-weight: 600;">Root Cause</h4>
                        <p style="margin: 0 0 1rem 0;">${analysis.diagnosis.rootCause}</p>
                        
                        <h4 style="margin: 0 0 0.5rem 0; font-weight: 600;">Impact</h4>
                        <p style="margin: 0 0 1rem 0;">${analysis.diagnosis.impact}</p>
                        
                        <h4 style="margin: 0 0 0.5rem 0; font-weight: 600;">Recommendation</h4>
                        <p style="margin: 0;">${analysis.diagnosis.recommendation}</p>
                    </div>
                    
                    <div class="file-list">
                        <h4 style="margin: 0 0 0.5rem 0; font-weight: 600;">Affected Files:</h4>
                        ${analysis.diagnosis.affectedFiles.map(file => `<div class="file-item">${file}</div>`).join('')}
                    </div>
                `;
            }
        }
    } catch (error) {
        console.error('Error analyzing system:', error);
        addLog('Error analyzing system: ' + error.message, 'error');
    }
}

// Add log entry
function addLog(message, type = 'info') {
    const timestamp = new Date().toLocaleTimeString();
    logLines.push({ timestamp, message, type });
    
    // Show log container if hidden
    document.getElementById('executionLog').style.display = 'block';
    
    // Update log display
    const logContainer = document.getElementById('logContainer');
    const logLine = document.createElement('div');
    logLine.className = `log-line log-${type}`;
    logLine.textContent = `[${timestamp}] ${message}`;
    logContainer.appendChild(logLine);
    
    // Auto-scroll to bottom
    logContainer.scrollTop = logContainer.scrollHeight;
}

// Clear logs
function clearLogs() {
    logLines = [];
    document.getElementById('logContainer').innerHTML = '';
}

// Run direct execution
async function runDirectExecution() {
    if (!confirm('This will run the match calculation directly. Continue?')) {
        return;
    }
    
    const btn = document.getElementById('directExecBtn');
    const btnText = document.getElementById('execBtnText');
    const spinner = document.getElementById('execSpinner');
    
    btn.disabled = true;
    btnText.style.display = 'none';
    spinner.style.display = 'inline-block';
    
    clearLogs();
    addLog('Starting direct match calculation...', 'info');
    
    document.getElementById('progressContainer').style.display = 'block';
    updateProgress(10, 'Initializing...');
    
    try {
        const response = await fetch('/api/admin/match-execution.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'direct_execute' })
        });
        
        updateProgress(90, 'Processing results...');
        
        const data = await response.json();
        
        if (data.success) {
            updateProgress(100, 'Complete!');
            addLog('Match calculation completed successfully', 'success');
            
            if (data.stats) {
                addLog(`Processed: ${data.stats.totalMatches} matches`, 'success');
                addLog(`New: ${data.stats.newMatches}, Updated: ${data.stats.updatedMatches}`, 'success');
            }
            
            if (data.output) {
                addLog('Full output:', 'info');
                data.output.split('\n').forEach(line => {
                    if (line.trim()) addLog(line, 'info');
                });
            }
            
            // Show results
            showResults(data);
            
            // Refresh system status
            setTimeout(() => analyzeSystem(), 2000);
        } else {
            addLog('Execution failed: ' + data.message, 'error');
            if (data.error) {
                addLog('Error details: ' + data.error, 'error');
            }
        }
    } catch (error) {
        addLog('Fatal error: ' + error.message, 'error');
    } finally {
        btn.disabled = false;
        btnText.style.display = 'inline';
        spinner.style.display = 'none';
        setTimeout(() => {
            document.getElementById('progressContainer').style.display = 'none';
        }, 3000);
    }
}

// Run full nuclear fix
async function runFullFix() {
    if (!confirm('NUCLEAR FIX: This will populate missing data and recalculate ALL matches from scratch. Continue?')) {
        return;
    }
    
    const btn = document.getElementById('fullFixBtn');
    const btnText = document.getElementById('fixBtnText');
    const spinner = document.getElementById('fixSpinner');
    
    btn.disabled = true;
    btnText.style.display = 'none';
    spinner.style.display = 'inline-block';
    
    clearLogs();
    addLog('Starting nuclear fix procedure...', 'warning');
    
    document.getElementById('progressContainer').style.display = 'block';
    
    try {
        // Step 1: Populate data
        updateProgress(20, 'Populating grade and subject data...');
        addLog('Step 1: Populating missing data...', 'info');
        
        const populateResponse = await fetch('/api/admin/match-execution.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'populate_data' })
        });
        
        const populateData = await populateResponse.json();
        
        if (!populateData.success) {
            throw new Error('Data population failed: ' + populateData.message);
        }
        
        if (populateData.results) {
            populateData.results.forEach(result => addLog(result, 'success'));
        }
        
        // Step 2: Recalculate matches
        updateProgress(60, 'Recalculating all matches...');
        addLog('Step 2: Recalculating matches...', 'info');
        
        const recalcResponse = await fetch('/api/admin/match-execution.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'direct_execute' })
        });
        
        const recalcData = await recalcResponse.json();
        
        if (!recalcData.success) {
            throw new Error('Match recalculation failed: ' + recalcData.message);
        }
        
        updateProgress(100, 'Nuclear fix complete!');
        addLog('Nuclear fix completed successfully!', 'success');
        
        if (recalcData.stats) {
            addLog(`Final results: ${recalcData.stats.totalMatches} matches processed`, 'success');
        }
        
        // Show results
        showResults(recalcData);
        
        // Refresh system status
        setTimeout(() => analyzeSystem(), 2000);
        
    } catch (error) {
        addLog('Nuclear fix failed: ' + error.message, 'error');
    } finally {
        btn.disabled = false;
        btnText.style.display = 'inline';
        spinner.style.display = 'none';
    }
}

// Update progress bar
function updateProgress(percent, text) {
    document.getElementById('progressBar').style.width = percent + '%';
    document.getElementById('progressText').textContent = text;
}

// Show results panel
function showResults(data) {
    const panel = document.getElementById('resultsPanel');
    const status = document.getElementById('resultsStatus');
    const content = document.getElementById('resultsContent');
    
    panel.style.display = 'block';
    
    if (data.success) {
        status.className = 'status-indicator status-success';
        status.textContent = 'SUCCESS';
        
        content.innerHTML = `
            <div class="alert alert-success">
                <h4 style="margin: 0 0 1rem 0;">Match Calculation Completed Successfully</h4>
                ${data.stats ? `
                    <div class="metric-grid">
                        <div class="metric-card">
                            <div class="metric-value">${data.stats.totalMatches}</div>
                            <div class="metric-label">Total Processed</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value">${data.stats.newMatches}</div>
                            <div class="metric-label">New Matches</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value">${data.stats.updatedMatches}</div>
                            <div class="metric-label">Updated</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value">${data.stats.deletedMatches || 0}</div>
                            <div class="metric-label">Deleted</div>
                        </div>
                    </div>
                ` : ''}
            </div>
        `;
    } else {
        status.className = 'status-indicator status-error';
        status.textContent = 'FAILED';
        
        content.innerHTML = `
            <div class="alert alert-danger">
                <h4 style="margin: 0 0 0.5rem 0;">Execution Failed</h4>
                <p>${data.message || 'Unknown error occurred'}</p>
                ${data.error ? `<pre style="background: #f8f9fa; padding: 1rem; border-radius: 4px; margin-top: 1rem;">${data.error}</pre>` : ''}
            </div>
        `;
    }
}

// Analyze scores function
function analyzeScores() {
    const resultsDiv = document.getElementById('scoreAnalysisResults');
    resultsDiv.innerHTML = '<div class="log-entry" style="text-align: center;"><i class="fas fa-spinner fa-spin"></i> Analyzing match scores...</div>';
    
    fetch('<?php echo BASE_PATH; ?>/api/admin/analyze-match-scores.php')
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                resultsDiv.innerHTML = `<div class="alert alert-danger">Error: ${data.error}</div>`;
                return;
            }
            
            let html = '<div class="score-analysis-grid">';
            
            // Diagnosis
            html += `<div class="alert ${data.diagnosis.includes('CRITICAL') ? 'alert-danger' : 'alert-success'}" style="margin: 20px 0;">
                <strong>Diagnosis:</strong> ${data.diagnosis}
            </div>`;
            
            // Score Patterns
            html += '<h4 style="margin: 20px 0;">Score Patterns</h4>';
            data.scorePatterns.forEach((pattern, index) => {
                const hasIssues = pattern.identified_issues.length > 0;
                html += `
                    <div style="background: ${hasIssues ? '#fff5f5' : '#f0f9ff'}; padding: 15px; margin: 10px 0; border-radius: 8px; border-left: 4px solid ${hasIssues ? '#dc3545' : '#0d6efd'};">
                        <div style="margin-bottom: 10px;"><strong>Pattern ${index + 1}</strong> (${pattern.count} matches) - Total Score: ${pattern.total_score}</div>
                        <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; font-size: 12px;">
                            <div>Region: <strong>${pattern.region_score || 0}</strong></div>
                            <div>Circuit: <strong>${pattern.circuit_score || 0}</strong></div>
                            <div>School: <strong>${pattern.school_score || 0}</strong></div>
                            <div>Phase: <strong>${pattern.phase_score || 0}</strong></div>
                            <div>Subject: <strong>${pattern.subject_score || 0}</strong></div>
                            <div>Distance: <strong>${pattern.distance_score || 0}</strong></div>
                        </div>
                        ${pattern.identified_issues.length > 0 ? `
                            <div style="margin-top: 10px; color: #dc3545;">
                                <strong>Issues:</strong> ${pattern.identified_issues.join(', ')}
                            </div>
                        ` : ''}
                    </div>
                `;
            });
            
            html += '</div>';
            resultsDiv.innerHTML = html;
        })
        .catch(err => {
            resultsDiv.innerHTML = `<div class="alert alert-danger">Error: ${err.message}</div>`;
        });
}
</script>

<?php
$layout->renderFooter();
?>
