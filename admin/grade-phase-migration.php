<?php
/**
 * GRADE-TO-PHASE MIGRATION TOOL
 * Comprehensive tool to identify grades each user teaches and migrate them to correct education phases
 * 
 * Purpose: Fix data consistency and enable correct matching by properly assigning phases
 * Author: System Administrator
 * Date: 2026-01-01
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';
require_once __DIR__ . '/../includes/AuditLogger.php';

requireLogin();
$adminUser = requireAdminAccess();

global $pdo;

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Grade-to-Phase Migration Tool')
       ->setPageDescription('Identify grades and migrate users to correct education phases')
       ->setSidebarActive('tools')
       ->addBreadcrumb('Grade-Phase Migration');

$layout->renderHeader();
?>

<style>
.migration-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 20px;
}

.tool-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    padding: 24px;
    margin-bottom: 24px;
}

.tool-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 32px;
    border-radius: 12px;
    margin-bottom: 32px;
}

.tool-header h1 {
    margin: 0 0 12px 0;
    font-size: 32px;
    font-weight: 700;
}

.tool-header p {
    margin: 0;
    opacity: 0.95;
    font-size: 16px;
}

.action-buttons {
    display: flex;
    gap: 12px;
    margin-top: 20px;
}

.btn-primary {
    background: #667eea;
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-primary:hover {
    background: #5568d3;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

.btn-danger {
    background: #dc3545;
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
}

.btn-success {
    background: #28a745;
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
}

.phase-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    margin: 2px;
}

.phase-junior-primary { background: #e3f2fd; color: #1976d2; }
.phase-upper-primary { background: #f3e5f5; color: #7b1fa2; }
.phase-junior-secondary { background: #fff3e0; color: #f57c00; }
.phase-senior-secondary { background: #e8f5e9; color: #388e3c; }

.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-pending { background: #fff3cd; color: #856404; }
.status-migrated { background: #d4edda; color: #155724; }
.status-failed { background: #f8d7da; color: #721c24; }
.status-no-data { background: #e7e7e7; color: #383838; }

.user-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

.user-table th {
    background: #f8f9fa;
    padding: 12px;
    text-align: left;
    font-weight: 600;
    border-bottom: 2px solid #dee2e6;
}

.user-table td {
    padding: 12px;
    border-bottom: 1px solid #dee2e6;
}

.user-table tr:hover {
    background: #f8f9fa;
}

.info-box {
    background: #e7f3ff;
    border-left: 4px solid #2196f3;
    padding: 16px;
    border-radius: 8px;
    margin: 20px 0;
}

.warning-box {
    background: #fff3cd;
    border-left: 4px solid #ffc107;
    padding: 16px;
    border-radius: 8px;
    margin: 20px 0;
}

.success-box {
    background: #d4edda;
    border-left: 4px solid #28a745;
    padding: 16px;
    border-radius: 8px;
    margin: 20px 0;
}

.error-box {
    background: #f8d7da;
    border-left: 4px solid #dc3545;
    padding: 16px;
    border-radius: 8px;
    margin: 20px 0;
}

#loading-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.7);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}

.spinner {
    width: 50px;
    height: 50px;
    border: 5px solid #f3f3f3;
    border-top: 5px solid #667eea;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin: 20px 0;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 8px;
    border-left: 4px solid #667eea;
}

.stat-value {
    font-size: 32px;
    font-weight: 700;
    color: #667eea;
}

.stat-label {
    font-size: 14px;
    color: #6c757d;
    margin-top: 8px;
}
</style>

<div class="migration-container">
    <div class="tool-header">
        <h1>Grade-to-Phase Migration Tool</h1>
        <p>Identify which grades each user teaches and migrate them to the correct education phases for accurate matching</p>
    </div>

    <div class="info-box">
        <h3 style="margin-top: 0;">Phase Assignment Rules</h3>
        <ul style="margin-bottom: 0;">
            <li><strong>Grades 1-3</strong> → Junior Primary</li>
            <li><strong>Grades 4-7</strong> → Upper Primary</li>
            <li><strong>Grades 8-9</strong> → Junior Secondary</li>
            <li><strong>Grades 10-12</strong> → Senior Secondary</li>
        </ul>
    </div>

    <div class="tool-card">
        <h2>Step 1: Analyze Current Data</h2>
        <p>Click to scan all users and identify their grades from multiple sources</p>
        <div class="action-buttons">
            <button class="btn-primary" onclick="analyzeUsers()">
                <svg style="display: inline; width: 20px; height: 20px; margin-right: 8px;" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"></path>
                    <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd"></path>
                </svg>
                Analyze All Users
            </button>
        </div>
        <div id="analysis-results" style="margin-top: 20px;"></div>
    </div>

    <div class="tool-card">
        <h2>Step 2: Preview Phase Assignments</h2>
        <p>Review calculated phases before migration</p>
        <div id="preview-section" style="display: none;">
            <div class="action-buttons">
                <button class="btn-success" onclick="executeMigration()">
                    <svg style="display: inline; width: 20px; height: 20px; margin-right: 8px;" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                    Execute Migration
                </button>
                <button class="btn-danger" onclick="cancelMigration()">Cancel</button>
            </div>
            <div id="preview-results"></div>
        </div>
    </div>

    <div class="tool-card">
        <h2>Migration History & Audit Log</h2>
        <div id="audit-log"></div>
    </div>
</div>

<div id="loading-overlay">
    <div style="text-align: center; color: white;">
        <div class="spinner" style="margin: 0 auto 20px;"></div>
        <p id="loading-text">Processing...</p>
    </div>
</div>

<script>
let analysisData = null;

function showLoading(message = 'Processing...') {
    document.getElementById('loading-text').textContent = message;
    document.getElementById('loading-overlay').style.display = 'flex';
}

function hideLoading() {
    document.getElementById('loading-overlay').style.display = 'none';
}

async function analyzeUsers() {
    showLoading('Analyzing all users...');
    
    try {
        const response = await fetch('/api/admin/grade-phase-migration.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'analyze' })
        });
        
        const data = await response.json();
        
        if (data.success) {
            analysisData = data.data;
            displayAnalysisResults(data.data);
        } else {
            showError('Analysis failed: ' + (data.error || 'Unknown error'));
        }
    } catch (error) {
        showError('Network error: ' + error.message);
    } finally {
        hideLoading();
    }
}

function displayAnalysisResults(data) {
    const container = document.getElementById('analysis-results');
    
    let html = '<div class="success-box">';
    html += '<h3>Analysis Complete</h3>';
    html += `<p>Found ${data.total_users} users (${data.teachers} teachers, ${data.hods} HODs, ${data.principals} principals)</p>`;
    html += '</div>';
    
    html += '<div class="stats-grid">';
    html += `<div class="stat-card"><div class="stat-value">${data.users_with_grades}</div><div class="stat-label">Users with Grades</div></div>`;
    html += `<div class="stat-card"><div class="stat-value">${data.users_without_grades}</div><div class="stat-label">Users without Grades</div></div>`;
    html += `<div class="stat-card"><div class="stat-value">${data.total_phases_calculated}</div><div class="stat-label">Phases Calculated</div></div>`;
    html += '</div>';
    
    html += '<table class="user-table">';
    html += '<thead><tr>';
    html += '<th>User ID</th><th>Name</th><th>Role</th><th>Grades Found</th><th>Data Source</th><th>Calculated Phases</th><th>Status</th>';
    html += '</tr></thead><tbody>';
    
    data.users.forEach(user => {
        html += '<tr>';
        html += `<td>${user.user_id}</td>`;
        html += `<td>${user.name}</td>`;
        html += `<td><span class="phase-badge">${user.role}</span></td>`;
        html += `<td>${user.grades.length > 0 ? user.grades.join(', ') : '<span style="color: #dc3545;">None</span>'}</td>`;
        html += `<td>${user.grade_source || 'N/A'}</td>`;
        html += `<td>`;
        if (user.phases.length > 0) {
            user.phases.forEach(phase => {
                html += `<span class="phase-badge phase-${phase.replace(' ', '-').toLowerCase()}">${phase}</span>`;
            });
        } else {
            html += '<span style="color: #dc3545;">No phases</span>';
        }
        html += `</td>`;
        html += `<td><span class="status-badge status-${user.status}">${user.status}</span></td>`;
        html += '</tr>';
    });
    
    html += '</tbody></table>';
    
    container.innerHTML = html;
    
    // Show preview section
    document.getElementById('preview-section').style.display = 'block';
    displayPreview(data);
}

function displayPreview(data) {
    const container = document.getElementById('preview-results');
    
    let html = '<div class="warning-box" style="margin-top: 20px;">';
    html += '<h3>⚠️ Migration Preview</h3>';
    html += '<p><strong>This will:</strong></p>';
    html += '<ul>';
    html += `<li>Create phase records for ${data.users_with_grades} users</li>`;
    html += `<li>Skip ${data.users_without_grades} users with no grade data</li>`;
    html += `<li>Total phase assignments: ${data.total_phases_calculated}</li>`;
    html += '</ul>';
    html += '<p><strong>Note:</strong> Migration is safe and can be reversed. All actions are logged.</p>';
    html += '</div>';
    
    container.innerHTML = html;
}

async function executeMigration() {
    if (!confirm('Are you sure you want to migrate users to their calculated phases? This action will be logged in the audit trail.')) {
        return;
    }
    
    showLoading('Executing migration...');
    
    try {
        const response = await fetch('/api/admin/grade-phase-migration.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'migrate', data: analysisData })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showSuccess(`Migration completed successfully! ${data.migrated_count} users migrated to ${data.total_phases} phases.`);
            loadAuditLog();
            // Refresh analysis
            setTimeout(() => analyzeUsers(), 2000);
        } else {
            showError('Migration failed: ' + (data.error || 'Unknown error'));
        }
    } catch (error) {
        showError('Network error: ' + error.message);
    } finally {
        hideLoading();
    }
}

function cancelMigration() {
    document.getElementById('preview-section').style.display = 'none';
    document.getElementById('analysis-results').innerHTML = '';
}

async function loadAuditLog() {
    try {
        const response = await fetch('/api/admin/grade-phase-migration.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'get_audit_log' })
        });
        
        const data = await response.json();
        
        if (data.success) {
            displayAuditLog(data.logs);
        }
    } catch (error) {
        console.error('Failed to load audit log:', error);
    }
}

function displayAuditLog(logs) {
    const container = document.getElementById('audit-log');
    
    if (logs.length === 0) {
        container.innerHTML = '<p style="color: #6c757d;">No migration history yet.</p>';
        return;
    }
    
    let html = '<table class="user-table">';
    html += '<thead><tr>';
    html += '<th>Date</th><th>Admin</th><th>Action</th><th>Users Affected</th><th>Phases Created</th>';
    html += '</tr></thead><tbody>';
    
    logs.forEach(log => {
        const metadata = JSON.parse(log.metadata || '{}');
        html += '<tr>';
        html += `<td>${new Date(log.created_at).toLocaleString()}</td>`;
        html += `<td>${log.admin_name}</td>`;
        html += `<td>${log.action}</td>`;
        html += `<td>${metadata.users_migrated || 0}</td>`;
        html += `<td>${metadata.phases_created || 0}</td>`;
        html += '</tr>';
    });
    
    html += '</tbody></table>';
    container.innerHTML = html;
}

function showError(message) {
    const container = document.getElementById('analysis-results');
    container.innerHTML = `<div class="error-box"><h3>Error</h3><p>${message}</p></div>`;
}

function showSuccess(message) {
    const container = document.getElementById('analysis-results');
    container.innerHTML = `<div class="success-box"><h3>Success</h3><p>${message}</p></div>`;
}

// Load audit log on page load
document.addEventListener('DOMContentLoaded', () => {
    loadAuditLog();
});
</script>

<?php
$layout->renderFooter();
?>
