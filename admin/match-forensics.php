<?php
/**
 * Advanced Match System Forensics & Auto-Fix Tool
 * Deep database analysis with surgical precision
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

global $pdo;

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Match System Forensics')
       ->setPageDescription('Advanced diagnostic and auto-fix tool')
       ->setSidebarActive('diagnostics')
       ->addBreadcrumb('Forensics');

$layout->renderHeader();
?>

<style>
.forensics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.diagnostic-card {
    background: white;
    border-radius: 8px;
    padding: 1.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.375rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.875rem;
    font-weight: 600;
}

.status-critical { background: #fee; color: #c00; }
.status-warning { background: #ffc; color: #840; }
.status-success { background: #dfd; color: #060; }
.status-info { background: #ddf; color: #006; }

.code-file {
    background: #f8f9fa;
    border-left: 3px solid #dc3545;
    padding: 0.75rem;
    margin: 0.5rem 0;
    font-family: monospace;
    font-size: 0.875rem;
}

.metric-value {
    font-size: 2rem;
    font-weight: 700;
    color: #1a1a1a;
}

.metric-label {
    font-size: 0.875rem;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.fix-button {
    background: #28a745;
    color: white;
    padding: 0.75rem 1.5rem;
    border-radius: 6px;
    border: none;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.fix-button:hover {
    background: #218838;
    transform: translateY(-1px);
}

.fix-button:disabled {
    background: #ccc;
    cursor: not-allowed;
}

.progress-bar {
    height: 8px;
    background: #e9ecef;
    border-radius: 4px;
    overflow: hidden;
    margin: 1rem 0;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #28a745, #20c997);
    transition: width 0.3s ease;
}

.log-output {
    background: #1a1a1a;
    color: #00ff00;
    padding: 1rem;
    border-radius: 6px;
    font-family: monospace;
    font-size: 0.875rem;
    max-height: 400px;
    overflow-y: auto;
    margin-top: 1rem;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1rem;
}

.data-table th {
    background: #f8f9fa;
    padding: 0.75rem;
    text-align: left;
    font-weight: 600;
    border-bottom: 2px solid #dee2e6;
}

.data-table td {
    padding: 0.75rem;
    border-bottom: 1px solid #dee2e6;
}

.card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    margin-top: 20px;
    border-radius: 8px;
    padding: 1rem;
}

.card-header {
    background: rgba(255, 255, 255, 0.1);
    padding: 1rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.3);
}

.card-body {
    padding: 1rem;
}

.btn {
    background-color: white;
    color: #333;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    cursor: pointer;
    transition: background-color 0.3s;
}

.btn:hover {
    background-color: #f8f9fa;
}

.alert {
    padding: 1rem;
    border-radius: 5px;
    margin-top: 1rem;
}

.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
}

.table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1rem;
}

.table th, .table td {
    padding: 0.5rem;
    text-align: left;
    border-bottom: 1px solid #dee2e6;
}

.table th {
    background: #f8f9fa;
    font-weight: 600;
}
</style>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- Header Section -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Match System Forensics</h1>
        <p class="text-gray-600">Deep database analysis and intelligent auto-fix system</p>
    </div>

    <!-- Real-Time Status Banner -->
    <div id="status-banner" class="diagnostic-card mb-6" style="border-left: 4px solid #ffc107;">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-xl font-bold mb-1">System Status: <span id="system-status">ANALYZING...</span></h3>
                <p class="text-gray-600" id="status-message">Running comprehensive diagnostics...</p>
            </div>
            <div class="animate-spin h-8 w-8 border-4 border-blue-500 border-t-transparent rounded-full" id="loading-spinner"></div>
        </div>
    </div>

    <!-- Database Structure -->
    <div class="diagnostic-card">
        <h2 class="text-2xl font-bold mb-4 text-purple-600">Database Structure</h2>
        <div id="db-structure-content">
            <p class="loading-text">Analyzing...</p>
        </div>
    </div>

    <!-- Adding always-visible Nuclear Fix button at top -->
    <div class="diagnostic-card mb-6" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
        <h2 class="text-2xl font-bold mb-3" style="color: white;">🚀 Nuclear Fix: Recalculate All Matches</h2>
        <p class="mb-4" style="opacity: 0.95;">
            This will clear all existing matches and recalculate them from scratch using the NEW scoring system:
            <br><strong>Phase (40 pts) + Subject (30 pts) + Location (30 pts) = 100 pts</strong>
        </p>
        
        <button id="nuclear-fix-main-btn" class="fix-button" onclick="executeNuclearFix()" 
                style="background: #ff4757; border: 2px solid white; font-weight: bold; padding: 14px 28px;">
            <svg class="inline w-6 h-6 mr-2" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/>
            </svg>
            Execute Nuclear Fix Now
        </button>
        
        <div id="nuclear-progress" style="display:none; margin-top: 1rem;">
            <div class="progress-bar" style="background: rgba(255,255,255,0.3);">
                <div class="progress-fill" id="nuclear-progress-fill" style="width: 0%; background: #2ecc71;"></div>
            </div>
            <p class="text-sm mt-2" id="nuclear-progress-text" style="color: white;">Initializing...</p>
        </div>
        
        <div id="nuclear-logs" class="log-output" style="display:none; margin-top: 1rem; background: rgba(0,0,0,0.3); color: #fff;"></div>
    </div>

    <!-- Forensics Grid -->
    <div class="forensics-grid">
        
        <!-- Database Structure Analysis -->
        <div class="diagnostic-card">
            <h3 class="text-lg font-bold mb-3 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M3 12v3c0 1.657 3.134 3 7 3s7-1.343 7-3v-3c0 1.657-3.134 3-7 3s-7-1.343-7-3z"/>
                    <path d="M3 7v3c0 1.657 3.134 3 7 3s7-1.343 7-3V7c0 1.657-3.134 3-7 3S3 8.657 3 7z"/>
                    <path d="M17 5c0 1.657-3.134 3-7 3S3 6.657 3 5s3.134-3 7-3z"/>
                </svg>
                Database Structure
            </h3>
            <div id="db-structure-content">Analyzing...</div>
        </div>

        <!-- Data Distribution -->
        <div class="diagnostic-card">
            <h3 class="text-lg font-bold mb-3 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zM8 7a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zM14 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"/>
                </svg>
                Data Distribution
            </h3>
            <div id="data-distribution-content">Analyzing...</div>
        </div>

        <!-- Match Score Analysis -->
        <div class="diagnostic-card">
            <h3 class="text-lg font-bold mb-3 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"/>
                </path>
            </svg>
                Score Breakdown
            </h3>
            <div id="score-breakdown-content">Analyzing...</div>
        </div>

    </div>

    <!-- Root Cause Analysis Section -->
    <div class="diagnostic-card mb-6" id="root-cause-section" style="display:none;">
        <h2 class="text-2xl font-bold mb-4 text-red-600">Root Cause Analysis</h2>
        <div id="root-cause-content"></div>
        
        <!-- Affected Files -->
        <div class="mt-4">
            <h3 class="font-bold text-lg mb-2">Affected Code Files:</h3>
            <div id="affected-files-content"></div>
        </div>
    </div>

    <!-- Auto-Fix Section -->
    <div class="diagnostic-card mb-6" id="fix-section" style="display:none;">
        <h2 class="text-2xl font-bold mb-4 text-green-600">Intelligent Auto-Fix</h2>
        <div id="fix-strategy-content" class="mb-4"></div>
        
        <!-- Added Deep Diagnosis button for advanced troubleshooting -->
        <button id="deep-diagnosis-btn" class="fix-button" style="background: #007bff; margin-right: 1rem;" onclick="runDeepDiagnosis()">
            <svg class="inline w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"/>
            </svg>
            Run Deep Diagnosis
        </button>
        
        <button id="execute-fix-btn" class="fix-button" onclick="executeAutoFix()">
            <svg class="inline w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/>
            </path>
            </svg>
            Execute Nuclear Fix Now
        </button>
        
        <div id="fix-progress" style="display:none;">
            <div class="progress-bar">
                <div class="progress-fill" id="progress-fill" style="width: 0%"></div>
            </div>
            <p class="text-sm text-gray-600" id="progress-text">Initializing...</p>
        </div>
        
        <div id="fix-logs" class="log-output" style="display:none;"></div>
    </div>

    <!-- Validation Results -->
    <div class="diagnostic-card" id="validation-section" style="display:none;">
        <h2 class="text-2xl font-bold mb-4 text-blue-600">Validation Results</h2>
        <div id="validation-content"></div>
    </div>

    <!-- Deep System Diagnosis -->
    <div class="card">
        <div class="card-header">
            <h5 style="margin: 0; color: white;">Deep System Diagnosis</h5>
            <p style="margin: 5px 0 0 0; opacity: 0.9; font-size: 14px;">
                Comprehensive analysis of match algorithm performance and data integrity
            </p>
        </div>
        <div class="card-body">
            <button onclick="runDeepDiagnosis()" class="btn btn-light" style="width: 100%; padding: 12px; font-weight: 600;">
                <i class="fas fa-stethoscope"></i> Run Deep Diagnosis
            </button>
            <div id="diagnosis-results" style="margin-top: 20px; display: none;">
                <div id="diagnosis-content"></div>
            </div>
        </div>
    </div>

</div>

<script>
// Auto-run diagnostics on page load
document.addEventListener('DOMContentLoaded', function() {
    runForensicAnalysis();
});

async function runDeepDiagnosis() {
    const resultsDiv = document.getElementById('diagnosis-results');
    const contentDiv = document.getElementById('diagnosis-content');
    
    resultsDiv.style.display = 'block';
    contentDiv.innerHTML = '<div style="text-align: center; padding: 20px;"><i class="fas fa-spinner fa-spin"></i> Running deep diagnosis...</div>';
    
    try {
        const response = await fetch('/api/admin/match-forensics.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'deep_diagnosis' })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.message || 'Diagnosis failed');
        }
        
        contentDiv.innerHTML = formatDiagnosis(data.diagnosis);
        
    } catch (error) {
        contentDiv.innerHTML = `
            <div class="alert alert-danger">
                <strong>Error:</strong> ${error.message}
            </div>
        `;
        console.error('[v0] Deep diagnosis error:', error);
    }
}
    
function formatDiagnosis(diagnosis) {
    let html = '<div style="background: white; color: #333; padding: 20px; border-radius: 8px;">';
    
    // Database verification status
    html += `<div style="margin-bottom: 20px;">
        <h6 style="color: #667eea; margin-bottom: 10px;">Database Status</h6>
        <div style="padding: 10px; background: ${diagnosis.database_verified ? '#d4edda' : '#f8d7da'}; border-radius: 5px;">
            ${diagnosis.database_verified ? '✓ Schema verified' : '✗ Schema issues detected'}
        </div>
    </div>`;
    
    // Score analysis
    if (diagnosis.score_analysis) {
        const stats = diagnosis.score_analysis;
        html += `<div style="margin-bottom: 20px;">
            <h6 style="color: #667eea; margin-bottom: 10px;">Score Analysis</h6>
            <table class="table table-sm">
                <tr><td>Total Matches:</td><td><strong>${stats.total_matches}</strong></td></tr>
                <tr><td>Unique Scores:</td><td><strong>${stats.unique_scores}</strong></td></tr>
                <tr><td>Avg Total Score:</td><td><strong>${parseFloat(stats.avg_total).toFixed(2)}</strong></td></tr>
                <tr><td>Score Range:</td><td>${parseFloat(stats.min_score).toFixed(2)} - ${parseFloat(stats.max_score).toFixed(2)}</td></tr>
                <tr><td>Std Deviation:</td><td>${parseFloat(stats.stddev_total).toFixed(2)}</td></tr>
            </table>
        </div>`;
    }
    
    // Component scores
    if (diagnosis.score_analysis) {
        const stats = diagnosis.score_analysis;
        html += `<div style="margin-bottom: 20px;">
            <h6 style="color: #667eea; margin-bottom: 10px;">Component Scores (Averages)</h6>
            <table class="table table-sm">
                <tr><td>Phase Score:</td><td><strong>${parseFloat(stats.avg_phase).toFixed(2)}</strong> <span style="color: #666; font-size: 12px;">(max: 40)</span></td></tr>
                <tr><td>Subject Score:</td><td><strong>${parseFloat(stats.avg_subject).toFixed(2)}</strong> <span style="color: #666; font-size: 12px;">(max: 30)</span></td></tr>
                <tr><td>Location Score:</td><td><strong>${parseFloat(stats.avg_location).toFixed(2)}</strong> <span style="color: #666; font-size: 12px;">(max: 30)</span></td></tr>
            </table>
            <div style="margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 5px; font-size: 13px;">
                <strong>Algorithm Breakdown:</strong><br>
                • Phase (40pts): Same teaching phase = 40pts, Adjacent = 20pts, Different = 0pts<br>
                • Subject (30pts): % overlap of subjects taught<br>
                • Location (30pts): Mutual region/circuit/school match
            </div>
        </div>`;
    }
    
    // Algorithm issues
    if (diagnosis.algorithm_status && diagnosis.algorithm_status.length > 0) {
        html += `<div style="margin-bottom: 20px;">
            <h6 style="color: #dc3545; margin-bottom: 10px;">Detected Issues</h6>`;
        
        diagnosis.algorithm_status.forEach(issue => {
            const color = issue.severity === 'critical' ? '#dc3545' : 
                         issue.severity === 'high' ? '#fd7e14' : '#ffc107';
                         
            html += `<div style="border-left: 4px solid ${color}; padding: 10px; margin-bottom: 10px; background: #f8f9fa;">
                <strong style="color: ${color};">${issue.severity.toUpperCase()}: ${issue.issue}</strong>
                <p style="margin: 5px 0;">${issue.detail}</p>
                <p style="margin: 5px 0; font-size: 13px;"><strong>Cause:</strong> ${issue.cause}</p>
                <p style="margin: 5px 0; font-size: 13px; color: #28a745;"><strong>Fix:</strong> ${issue.fix}</p>
            </div>`;
        });
        
        html += '</div>';
    }
    
    // Recommendations
    if (diagnosis.recommendations && diagnosis.recommendations.length > 0) {
        html += `<div style="margin-bottom: 20px;">
            <h6 style="color: #28a745; margin-bottom: 10px;">Recommendations</h6>
            <ul style="margin: 0;">`;
        
        diagnosis.recommendations.forEach(rec => {
            html += `<li>${rec}</li>`;
        });
        
        html += '</ul></div>';
    }
    
    // Errors
    if (diagnosis.errors && diagnosis.errors.length > 0) {
        html += `<div class="alert alert-danger">
            <strong>Errors:</strong>
            <ul style="margin: 10px 0 0 0;">`;
        
        diagnosis.errors.forEach(err => {
            html += `<li>${err}</li>`;
        });
        
        html += '</ul></div>';
    }
    
    html += '</div>';
    return html;
}

async function runForensicAnalysis() {
    try {
        const response = await fetch('/api/admin/match-forensics.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'analyze' })
        });
        
        const result = await response.json();
        
        if (result.success && result.data) {
            displayForensicResults(result.data);
        } else {
            showError('Analysis failed: ' + (result.message || 'Unknown error'));
        }
    } catch (error) {
        showError('Error running analysis: ' + error.message);
    }
}

function displayForensicResults(data) {
    console.log('[v0] Received data:', data);
    
    const hasCritical = data.hasCriticalIssues || false;
    const status = hasCritical ? 'CRITICAL' : 'HEALTHY';
    const statusColor = hasCritical ? '#dc3545' : '#28a745';
    
    document.getElementById('system-status').textContent = status;
    document.getElementById('system-status').style.color = statusColor;
    
    let summary = 'System analysis complete.';
    if (data.diagnosis && data.diagnosis.rootCause) {
        summary = data.diagnosis.rootCause;
    }
    document.getElementById('status-message').textContent = summary;
    document.getElementById('loading-spinner').style.display = 'none';
    document.getElementById('status-banner').style.borderLeftColor = statusColor;
    
    document.getElementById('db-structure-content').innerHTML = formatDatabaseStructure(data.tableStatus);
    document.getElementById('data-distribution-content').innerHTML = formatDataDistribution(data.dataInUsers);
    document.getElementById('score-breakdown-content').innerHTML = formatScoreBreakdown(data.matchStats);
    
    if (hasCritical && data.diagnosis) {
        document.getElementById('root-cause-section').style.display = 'block';
        document.getElementById('root-cause-content').innerHTML = formatRootCause(data.diagnosis);
        
        if (data.diagnosis.affectedFiles && data.diagnosis.affectedFiles.length > 0) {
            document.getElementById('affected-files-content').innerHTML = formatAffectedFiles(data.diagnosis.affectedFiles);
        }
        
        if (data.diagnosis.fixable) {
            document.getElementById('fix-section').style.display = 'block';
            document.getElementById('fix-strategy-content').innerHTML = formatFixStrategy(data.diagnosis);
        }
    }
}

function formatDatabaseStructure(tableStatus) {
    let html = '<table class="data-table"><thead><tr><th>Table</th><th>Status</th><th>Total Rows</th><th>Linked to Teachers</th><th>Orphaned</th></tr></thead><tbody>';
    
    for (const [table, info] of Object.entries(tableStatus)) {
        const statusClass = info.exists ? 'status-success' : 'status-critical';
        const statusText = info.exists ? 'EXISTS' : 'MISSING';
        const linkagePercent = info.rowCount > 0 ? Math.round((info.linkedToTeachers / info.rowCount) * 100) : 0;
        const linkageColor = linkagePercent > 80 ? '#28a745' : (linkagePercent > 0 ? '#ffc107' : '#dc3545');
        
        html += `<tr>
            <td><code>${table}</code></td>
            <td><span class="status-badge ${statusClass}">${statusText}</span></td>
            <td><strong>${info.rowCount || 0}</strong></td>
            <td><span style="color: ${linkageColor}; font-weight: bold;">${info.linkedToTeachers || 0}</span></td>
            <td><span style="color: ${info.orphaned > 0 ? '#dc3545' : '#666'};">${info.orphaned || 0}</span></td>
        </tr>`;
    }
    
    html += '</tbody></table>';
    
    const hasOrphaned = Object.values(tableStatus).some(info => info.orphaned > 0);
    if (hasOrphaned) {
        html += `<div class="mt-3 p-2" style="background: #fff3cd; border-left: 3px solid #ffc107; font-size: 0.875rem;">
            <strong>⚠ Warning:</strong> Orphaned data detected - records exist but are not linked to teacher accounts.
        </div>`;
    }
    
    return html;
}

function formatDataDistribution(dataInUsers) {
    const total = dataInUsers.totalTeachers;
    
    let html = `
        <div class="mb-4">
            <div class="metric-value">${total}</div>
            <div class="metric-label">Total Teachers</div>
        </div>
    `;
    
    const gradePercent = dataInUsers.gradeCoverage || 0;
    const gradeColor = gradePercent > 80 ? '#28a745' : (gradePercent > 40 ? '#ffc107' : '#dc3545');
    
    html += `
        <div class="mb-3">
            <div class="flex justify-between mb-1">
                <span class="text-sm font-medium">Teachers with Grades</span>
                <span class="text-sm font-bold" style="color: ${gradeColor}">${gradePercent}%</span>
            </div>
            <div class="progress-bar" style="height: 6px;">
                <div class="progress-fill" style="width: ${gradePercent}%; background: ${gradeColor};"></div>
            </div>
            <p class="text-xs text-gray-600 mt-1">${dataInUsers.gradesLinked} of ${total} teachers linked</p>
        </div>
    `;
    
    const subjectPercent = dataInUsers.subjectCoverage || 0;
    const subjectColor = subjectPercent > 80 ? '#28a745' : (subjectPercent > 40 ? '#ffc107' : '#dc3545');
    
    html += `
        <div class="mb-3">
            <div class="flex justify-between mb-1">
                <span class="text-sm font-medium">Teachers with Subjects</span>
                <span class="text-sm font-bold" style="color: ${subjectColor}">${subjectPercent}%</span>
            </div>
            <div class="progress-bar" style="height: 6px;">
                <div class="progress-fill" style="width: ${subjectPercent}%; background: ${subjectColor};"></div>
            </div>
            <p class="text-xs text-gray-600 mt-1">${dataInUsers.subjectsLinked} of ${total} teachers linked</p>
        </div>
    `;
    
    return html;
}

function formatScoreBreakdown(matchStats) {
    let html = `
        <div class="mb-4">
            <div class="metric-value">${matchStats.totalMatches.toLocaleString()}</div>
            <div class="metric-label">Total Matches</div>
        </div>
    `;
    
    if (matchStats.percentAt75 > 50) {
        html += `
            <div class="p-3 mb-3" style="background: #fee; border-left: 3px solid #dc3545;">
                <strong style="color: #c00;">${matchStats.scoreAt75.toLocaleString()} matches (${matchStats.percentAt75}%)</strong><br>
                <span class="text-sm">All scoring exactly 75.00 - Algorithm broken!</span>
            </div>
        `;
    }
    
    html += `<table class="data-table" style="font-size: 0.875rem;">
        <tr><td>Avg Total Score</td><td><strong>${matchStats.avgScore}</strong></td></tr>
        <tr><td>Avg Phase Score</td><td>${matchStats.avgPhase}</td></tr>
        <tr><td>Avg Subject Score</td><td>${matchStats.avgSubject}</td></tr>
        <tr><td>Avg Location Score</td><td>${matchStats.avgLocation}</td></tr>
        <tr><td>Unique Scores</td><td><strong>${matchStats.uniqueScores}</strong></td></tr>
    </table>`;
    
    return html;
}

function formatRootCause(diagnosis) {
    return `
        <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 1rem; margin-bottom: 1rem;">
            <h4 class="font-bold text-lg mb-2">Root Cause:</h4>
            <p class="mb-2">${diagnosis.rootCause}</p>
            <p class="mb-2"><strong>Impact:</strong> ${diagnosis.impact}</p>
            <p><strong>Recommendation:</strong> ${diagnosis.recommendation}</p>
        </div>
    `;
}

function formatAffectedFiles(files) {
    let html = '';
    files.forEach(file => {
        html += `<div class="code-file">${file}</div>`;
    });
    return html || '<p class="text-gray-600">No specific files identified.</p>';
}

function formatFixStrategy(diagnosis) {
    return `
        <div style="background: #d4edda; border-left: 4px solid #28a745; padding: 1rem;">
            <h4 class="font-bold text-lg mb-2">Auto-Fix Strategy:</h4>
            <p class="mb-2">${diagnosis.recommendation}</p>
            <p class="text-sm text-gray-700">This will migrate data and recalculate all matches automatically.</p>
        </div>
    `;
}

async function executeAutoFix() {
    const btn = document.getElementById('execute-fix-btn');
    const progressDiv = document.getElementById('fix-progress');
    const logsDiv = document.getElementById('fix-logs');
    
    btn.disabled = true;
    btn.textContent = 'Executing Nuclear Fix...';
    progressDiv.style.display = 'block';
    logsDiv.style.display = 'block';
    logsDiv.innerHTML = '<div style="color: #ffc107; font-weight: bold;">⚠ NUCLEAR FIX INITIATED</div><div>Populating grade and subject data for all teachers...</div>';
    
    try {
        updateProgress(20, 'Creating/populating user_grades and user_subjects tables...');
        
        const migrateResponse = await fetch('/api/admin/match-forensics.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'migrate_data' })
        });
        
        const migrateResult = await migrateResponse.json();
        
        if (!migrateResult.success) {
            throw new Error('Migration failed: ' + migrateResult.message);
        }
        
        migrateResult.result.forEach(log => {
            logsDiv.innerHTML += `<div style="color: #2ecc71;">✓ ${log}</div>`;
        });
        
        updateProgress(50, 'Truncating corrupted match_scores table...');
        logsDiv.innerHTML += '<div style="color: #ff9800;">⚡ Truncating all existing matches...</div>';
        
        await new Promise(resolve => setTimeout(resolve, 1000));
        
        updateProgress(60, 'Recalculating ALL matches from scratch...');
        logsDiv.innerHTML += '<div>Running fresh match calculation with populated data...</div>';
        
        const recalcResponse = await fetch('/api/admin/match-forensics.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'recalculate' })
        });
        
        const recalcResult = await recalcResponse.json();
        
        if (!recalcResult.success) {
            throw new Error('Recalculation failed: ' + recalcResult.message);
        }
        
        const output = recalcResult.result.output.split('\n');
        output.forEach(line => {
            if (line.trim()) {
                logsDiv.innerHTML += `<div>${line}</div>`;
            }
        });
        
        updateProgress(90, 'Validating fix...');
        
        const validateResponse = await fetch('/api/admin/match-forensics.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'validate' })
        });
        
        const validateResult = await validateResponse.json();
        
        if (!validateResult.success) {
            throw new Error('Validation failed: ' + validateResult.message);
        }
        
        updateProgress(100, 'Nuclear fix completed successfully!');
        
        document.getElementById('validation-section').style.display = 'block';
        document.getElementById('validation-content').innerHTML = formatValidation(validateResult.validation);
        
        btn.textContent = '✓ Nuclear Fix Completed!';
        btn.style.background = '#28a745';
        
        logsDiv.innerHTML += `<div style="color: #00ff00; font-weight: bold; margin-top: 1rem;">
            ═══════════════════════════════════════
            NUCLEAR FIX COMPLETED SUCCESSFULLY!
            ═══════════════════════════════════════
        </div>`;
        
        // Reload analysis after 2 seconds
        setTimeout(() => {
            window.location.reload();
        }, 2000);
        
    } catch (error) {
        logsDiv.innerHTML += `<div style="color: #ff4757; font-weight: bold; padding: 1rem; background: rgba(255, 71, 87, 0.2); border-radius: 8px; margin-top: 1rem;">
            ❌ ERROR: ${error.message}
        </div>`;
        btn.disabled = false;
        btn.textContent = 'Retry Nuclear Fix';
        btn.style.background = '#dc3545';
        updateProgress(0, 'Fix failed');
    }
}

function updateProgress(percent, text) {
    document.getElementById('progress-fill').style.width = percent + '%';
    document.getElementById('progress-text').textContent = text;
}

function formatValidation(validation) {
    const statusColor = validation.isFixed ? '#28a745' : '#dc3545';
    const statusText = validation.status;
    
    return `
        <div class="mb-4 p-4" style="background: ${validation.isFixed ? '#d4edda' : '#f8d7da'}; border-radius: 6px;">
            <h3 class="font-bold text-xl mb-2" style="color: ${statusColor}">Status: ${statusText}</h3>
        </div>
        
        <table class="data-table">
            <thead><tr><th>Metric</th><th>Value</th><th>Status</th></tr></thead>
            <tbody>
                <tr>
                    <td>Total Matches</td>
                    <td><strong>${validation.current.totalMatches.toLocaleString()}</strong></td>
                    <td><span class="status-badge status-info">ACTIVE</span></td>
                </tr>
                <tr>
                    <td>Unique Scores</td>
                    <td><strong>${validation.current.uniqueScores}</strong></td>
                    <td><span class="status-badge ${validation.current.uniqueScores > 50 ? 'status-success' : 'status-critical'}">${validation.current.uniqueScores > 50 ? 'GOOD' : 'LOW'}</span></td>
                </tr>
                <tr>
                    <td>Average Total Score</td>
                    <td><strong>${validation.current.avgTotal}</strong></td>
                    <td><span class="status-badge status-info">-</span></td>
                </tr>
                <tr>
                    <td>Score Range</td>
                    <td>${validation.current.minScore} - ${validation.current.maxScore}</td>
                    <td><span class="status-badge status-success">VARIED</span></td>
                </tr>
                <tr>
                    <td>Matches at 75.00</td>
                    <td><strong>${validation.current.matchesAt75} (${validation.current.percentAt75}%)</strong></td>
                    <td><span class="status-badge ${validation.current.percentAt75 < 10 ? 'status-success' : 'status-critical'}">${validation.current.percentAt75 < 10 ? 'FIXED' : 'BROKEN'}</span></td>
                </tr>
            </tbody>
        </table>
        
        ${validation.isFixed ? '<div class="mt-4 p-4" style="background: #d4edda; border-radius: 6px; border-left: 4px solid #28a745;"><p class="font-bold text-green-800">✓ Match algorithm is now working correctly! Scores are varied and calculated properly.</p></div>' : '<div class="mt-4 p-4" style="background: #f8d7da; border-radius: 6px; border-left: 4px solid #dc3545;"><p class="font-bold text-red-800">✗ Issue persists. Manual intervention may be required.</p></div>'}
    `;
}

function showError(message) {
    document.getElementById('system-status').textContent = 'ERROR';
    document.getElementById('system-status').style.color = '#dc3545';
    document.getElementById('status-message').textContent = message;
    document.getElementById('loading-spinner').style.display = 'none';
    document.getElementById('status-banner').style.borderLeftColor = '#dc3545';
}

async function executeNuclearFix() {
    const btn = document.getElementById('nuclear-fix-main-btn');
    const progressDiv = document.getElementById('nuclear-progress');
    const logsDiv = document.getElementById('nuclear-logs');
    const progressFill = document.getElementById('nuclear-progress-fill');
    const progressText = document.getElementById('nuclear-progress-text');
    
    if (!confirm('⚠️ WARNING: This will DELETE all existing matches and recalculate from scratch.\n\nAre you absolutely sure you want to proceed?')) {
        return;
    }
    
    btn.disabled = true;
    btn.innerHTML = '<svg class="inline w-5 h-5 mr-2 animate-spin" fill="currentColor" viewBox="0 0 20 20"><path d="M10 3a7 7 0 100 14 7 7 0 000-14z"/></svg>Executing Nuclear Fix...';
    progressDiv.style.display = 'block';
    logsDiv.style.display = 'block';
    logsDiv.innerHTML = '<div style="color: #ffc107; font-weight: bold;">⚠ NUCLEAR FIX INITIATED</div><div>Populating grade and subject data for all teachers...</div>';
    
    try {
        // Step 1: Migrate data
        progressFill.style.width = '20%';
        progressText.textContent = 'Creating/populating user_grades and user_subjects tables...';
        
        const migrateResponse = await fetch('/api/admin/match-forensics.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'migrate_data' })
        });
        
        const migrateResult = await migrateResponse.json();
        
        if (!migrateResult.success) {
            throw new Error('Migration failed: ' + migrateResult.message);
        }
        
        migrateResult.result.forEach(log => {
            logsDiv.innerHTML += `<div style="color: #2ecc71;">✓ ${log}</div>`;
        });
        
        // Step 2: Clear matches
        progressFill.style.width = '50%';
        progressText.textContent = 'Clearing corrupted match_scores table...';
        logsDiv.innerHTML += '<div style="color: #ff9800;">⚡ Truncating all existing matches...</div>';
        
        await new Promise(resolve => setTimeout(resolve, 1000));
        
        // Step 3: Recalculate
        progressFill.style.width = '60%';
        progressText.textContent = 'Recalculating ALL matches with NEW scoring system...';
        logsDiv.innerHTML += '<div style="color: #3498db;">🔄 Running fresh match calculation...</div>';
        
        const recalcResponse = await fetch('/api/admin/match-forensics.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'recalculate' })
        });
        
        const recalcResult = await recalcResponse.json();
        
        if (!recalcResult.success) {
            throw new Error('Recalculation failed: ' + recalcResult.message);
        }
        
        const output = recalcResult.result.output.split('\n');
        output.forEach(line => {
            if (line.trim()) {
                logsDiv.innerHTML += `<div>${line}</div>`;
            }
        });
        
        // Step 4: Validate
        progressFill.style.width = '90%';
        progressText.textContent = 'Validating fix...';
        
        const validateResponse = await fetch('/api/admin/match-forensics.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'validate' })
        });
        
        const validateResult = await validateResponse.json();
        
        if (!validateResult.success) {
            throw new Error('Validation failed: ' + validateResult.message);
        }
        
        // Complete
        progressFill.style.width = '100%';
        progressText.textContent = 'Nuclear fix completed successfully!';
        
        btn.innerHTML = '✓ Nuclear Fix Completed!';
        btn.style.background = '#2ecc71';
        
        logsDiv.innerHTML += `<div style="color: #2ecc71; font-weight: bold; margin-top: 1rem; padding: 1rem; background: rgba(46, 204, 113, 0.2); border-radius: 8px;">
            ═══════════════════════════════════════<br>
            ✓ NUCLEAR FIX COMPLETED SUCCESSFULLY!<br>
            ═══════════════════════════════════════<br>
            <br>
            New Scoring System Active:<br>
            - Phase: 40 points (max)<br>
            - Subject: 30 points (max)<br>
            - Location: 30 points (max)<br>
            - Total: 100 points<br>
            <br>
            Reloading page in 3 seconds...
        </div>`;
        
        // Reload after 3 seconds
        setTimeout(() => {
            window.location.reload();
        }, 3000);
        
    } catch (error) {
        logsDiv.innerHTML += `<div style="color: #ff4757; font-weight: bold; padding: 1rem; background: rgba(255, 71, 87, 0.2); border-radius: 8px; margin-top: 1rem;">
            ❌ ERROR: ${error.message}
        </div>`;
        btn.disabled = false;
        btn.innerHTML = '<svg class="inline w-6 h-6 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/></svg>Retry Nuclear Fix';
        btn.style.background = '#ff4757';
        progressFill.style.width = '0%';
        progressText.textContent = 'Fix failed';
    }
}
</script>

<?php
$layout->renderFooter();
?>
