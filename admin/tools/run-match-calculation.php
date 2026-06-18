<?php
/**
 * One-Click Match Calculation Tool
 * Simple interface to trigger match calculation
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

global $pdo;

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Match Calculation Tool')
       ->setPageDescription('Run match calculations for all active users')
       ->setSidebarActive('matches')
       ->addBreadcrumb('Tools', '/admin/tools')
       ->addBreadcrumb('Match Calculator');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<style>
    .calculator-container {
        max-width: 900px;
        margin: 2rem auto;
        padding: 0 1rem;
    }
    
    .calculator-card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    }
    
    .calculator-header {
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        padding: 2rem;
        color: white;
        text-align: center;
    }
    
    .calculator-header h1 {
        font-size: 1.875rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }
    
    .calculator-header p {
        font-size: 1rem;
        opacity: 0.9;
    }
    
    .calculator-body {
        padding: 2.5rem;
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .info-card {
        background: #f8fafc;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.5rem;
        text-align: center;
    }
    
    .info-card .label {
        font-size: 0.875rem;
        color: #64748b;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }
    
    .info-card .value {
        font-size: 2rem;
        font-weight: 700;
        color: #0f172a;
    }
    
    .info-card .icon {
        font-size: 2rem;
        margin-bottom: 0.5rem;
    }
    
    .action-section {
        background: #fef3c7;
        border: 2px solid #f59e0b;
        border-radius: 12px;
        padding: 2rem;
        margin-bottom: 2rem;
        text-align: center;
    }
    
    .action-section h3 {
        font-size: 1.25rem;
        font-weight: 700;
        color: #92400e;
        margin-bottom: 1rem;
    }
    
    .action-section p {
        color: #78350f;
        margin-bottom: 1.5rem;
    }
    
    .btn-calculate {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        border: none;
        padding: 1rem 2.5rem;
        font-size: 1.125rem;
        font-weight: 700;
        border-radius: 12px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
        transition: all 0.3s;
        box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);
    }
    
    .btn-calculate:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(16, 185, 129, 0.4);
    }
    
    .btn-calculate:disabled {
        background: #94a3b8;
        cursor: not-allowed;
        transform: none;
    }
    
    .progress-section {
        display: none;
        margin-top: 2rem;
        padding: 1.5rem;
        background: #f1f5f9;
        border-radius: 12px;
    }
    
    .progress-bar {
        width: 100%;
        height: 8px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        margin-bottom: 1rem;
    }
    
    .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #2563eb, #10b981);
        transition: width 0.3s;
        animation: shimmer 2s infinite;
    }
    
    @keyframes shimmer {
        0% { background-position: -1000px 0; }
        100% { background-position: 1000px 0; }
    }
    
    .progress-text {
        text-align: center;
        font-weight: 600;
        color: #475569;
    }
    
    .results-section {
        display: none;
        margin-top: 2rem;
        padding: 2rem;
        background: #f0fdf4;
        border: 2px solid #10b981;
        border-radius: 12px;
    }
    
    .results-section h3 {
        color: #065f46;
        font-weight: 700;
        font-size: 1.5rem;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .result-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }
    
    .result-item {
        background: white;
        padding: 1rem;
        border-radius: 8px;
        border: 1px solid #d1fae5;
    }
    
    .result-item .label {
        font-size: 0.875rem;
        color: #047857;
        font-weight: 600;
    }
    
    .result-item .value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #065f46;
    }
    
    .error-section {
        display: none;
        margin-top: 2rem;
        padding: 2rem;
        background: #fee;
        border: 2px solid #ef4444;
        border-radius: 12px;
    }
    
    .error-section h3 {
        color: #b91c1c;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }
    
    .error-section p {
        color: #7f1d1d;
    }
</style>

<div class="calculator-container">
    <div class="calculator-card">
        <div class="calculator-header">
            <h1>Match Calculation Tool</h1>
            <p>Calculate matches between all active users with transfer requests</p>
        </div>
        
        <div class="calculator-body">
            <!-- System Status -->
            <div id="systemStatus" class="info-grid">
                <div class="info-card">
                    <div class="icon">👥</div>
                    <div class="label">Active Users</div>
                    <div class="value" id="activeUsers">-</div>
                </div>
                <div class="info-card">
                    <div class="icon">📋</div>
                    <div class="label">Transfer Requests</div>
                    <div class="value" id="activeRequests">-</div>
                </div>
                <div class="info-card">
                    <div class="icon">🔗</div>
                    <div class="label">Current Matches</div>
                    <div class="value" id="currentMatches">-</div>
                </div>
            </div>
            
            <!-- Action Section -->
            <div class="action-section">
                <h3>Ready to Calculate Matches?</h3>
                <p>This will calculate match scores between all active users based on teaching phase, subjects, and location preferences.</p>
                <button class="btn-calculate" onclick="startCalculation()">
                    <i class="fas fa-calculator"></i>
                    Calculate All Matches
                </button>
            </div>
            
            <!-- Progress Section -->
            <div class="progress-section" id="progressSection">
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill" style="width: 0%"></div>
                </div>
                <div class="progress-text" id="progressText">Initializing...</div>
            </div>
            
            <!-- Results Section -->
            <div class="results-section" id="resultsSection">
                <h3>
                    <i class="fas fa-check-circle"></i>
                    Calculation Complete!
                </h3>
                <div class="result-grid">
                    <div class="result-item">
                        <div class="label">Total Processed</div>
                        <div class="value" id="resultTotal">0</div>
                    </div>
                    <div class="result-item">
                        <div class="label">New Matches</div>
                        <div class="value" id="resultNew">0</div>
                    </div>
                    <div class="result-item">
                        <div class="label">Updated</div>
                        <div class="value" id="resultUpdated">0</div>
                    </div>
                    <div class="result-item">
                        <div class="label">Duration</div>
                        <div class="value" id="resultDuration">0s</div>
                    </div>
                </div>
                <div style="margin-top: 1.5rem; text-align: center;">
                    <a href="/admin/matches.php" class="btn-calculate">
                        <i class="fas fa-eye"></i>
                        View Matches
                    </a>
                </div>
            </div>
            
            <!-- Error Section -->
            <div class="error-section" id="errorSection">
                <h3><i class="fas fa-exclamation-triangle"></i> Error</h3>
                <p id="errorMessage"></p>
            </div>
        </div>
    </div>
</div>

<script>
// Load system status on page load
window.addEventListener('DOMContentLoaded', loadSystemStatus);

async function loadSystemStatus() {
    try {
        const response = await fetch('/api/admin/matches/system-diagnostics.php');
        const data = await response.json();
        
        if (data.success) {
            document.getElementById('activeUsers').textContent = data.diagnostics.active_users;
            document.getElementById('activeRequests').textContent = data.diagnostics.active_requests;
            document.getElementById('currentMatches').textContent = data.diagnostics.match_count;
        }
    } catch (error) {
        console.error('[v0] Failed to load system status:', error);
    }
}

async function startCalculation() {
    const btn = document.querySelector('.btn-calculate');
    const progressSection = document.getElementById('progressSection');
    const resultsSection = document.getElementById('resultsSection');
    const errorSection = document.getElementById('errorSection');
    const progressFill = document.getElementById('progressFill');
    const progressText = document.getElementById('progressText');
    
    // Confirm action
    if (!confirm('This will recalculate all matches. This may take a minute. Continue?')) {
        return;
    }
    
    // Reset UI
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Calculating...';
    progressSection.style.display = 'block';
    resultsSection.style.display = 'none';
    errorSection.style.display = 'none';
    
    // Animate progress
    let progress = 0;
    const progressInterval = setInterval(() => {
        progress += 5;
        if (progress >= 95) {
            clearInterval(progressInterval);
        }
        progressFill.style.width = progress + '%';
        progressText.textContent = 'Processing... ' + progress + '%';
    }, 200);
    
    try {
        const response = await fetch('/api/admin/trigger-match-calculation.php', {
            method: 'POST'
        });
        
        const data = await response.json();
        
        // Complete progress
        clearInterval(progressInterval);
        progressFill.style.width = '100%';
        progressText.textContent = 'Complete!';
        
        if (data.success) {
            // Show results
            setTimeout(() => {
                progressSection.style.display = 'none';
                resultsSection.style.display = 'block';
                
                document.getElementById('resultTotal').textContent = data.total_matches;
                document.getElementById('resultNew').textContent = data.new_matches;
                document.getElementById('resultUpdated').textContent = data.updated_matches;
                document.getElementById('resultDuration').textContent = data.duration.toFixed(2) + 's';
                
                // Reload system status
                loadSystemStatus();
            }, 500);
        } else {
            // Show error
            progressSection.style.display = 'none';
            errorSection.style.display = 'block';
            document.getElementById('errorMessage').textContent = data.message;
        }
    } catch (error) {
        clearInterval(progressInterval);
        progressSection.style.display = 'none';
        errorSection.style.display = 'block';
        document.getElementById('errorMessage').textContent = 'Network error: ' + error.message;
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-calculator"></i> Calculate All Matches';
    }
}
</script>

<?php
$layout->renderFooter();
?>
