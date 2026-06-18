<?php
/**
 * System Readiness Check Tool
 * Comprehensive verification before running match calculation
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

global $pdo;

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('System Readiness Check')
       ->setPageDescription('Verify system is ready for match calculation')
       ->setSidebarActive('tools')
       ->addBreadcrumb('Tools', '/admin/tools')
       ->addBreadcrumb('Readiness Check');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<style>
    .readiness-container {
        max-width: 1200px;
        margin: 2rem auto;
        padding: 0 1rem;
    }
    
    .readiness-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        margin-bottom: 2rem;
    }
    
    .readiness-header {
        background: linear-gradient(135deg, #7c3aed 0%, #6366f1 100%);
        padding: 2rem;
        color: white;
    }
    
    .readiness-header h1 {
        font-size: 1.875rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }
    
    .readiness-body {
        padding: 2.5rem;
    }
    
    .test-grid {
        display: grid;
        gap: 1.5rem;
    }
    
    .test-item {
        display: flex;
        align-items: flex-start;
        gap: 1rem;
        padding: 1.5rem;
        border-radius: 12px;
        border: 2px solid #e2e8f0;
        transition: all 0.3s;
    }
    
    .test-item.pass {
        background: #f0fdf4;
        border-color: #10b981;
    }
    
    .test-item.fail {
        background: #fef2f2;
        border-color: #ef4444;
    }
    
    .test-item.warning {
        background: #fffbeb;
        border-color: #f59e0b;
    }
    
    .test-icon {
        font-size: 2rem;
        flex-shrink: 0;
    }
    
    .test-icon.pass { color: #10b981; }
    .test-icon.fail { color: #ef4444; }
    .test-icon.warning { color: #f59e0b; }
    
    .test-content {
        flex: 1;
    }
    
    .test-content h3 {
        font-size: 1.125rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }
    
    .test-content p {
        color: #64748b;
        margin-bottom: 0.5rem;
    }
    
    .test-details {
        font-size: 0.875rem;
        background: rgba(0, 0, 0, 0.05);
        padding: 0.75rem;
        border-radius: 6px;
        margin-top: 0.5rem;
    }
    
    .overall-status {
        text-align: center;
        padding: 2rem;
        border-radius: 16px;
        margin-bottom: 2rem;
    }
    
    .overall-status.ready {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
    }
    
    .overall-status.not-ready {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: white;
    }
    
    .overall-status h2 {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 1rem;
    }
    
    .btn-action {
        background: white;
        color: #10b981;
        border: none;
        padding: 1rem 2rem;
        font-size: 1.125rem;
        font-weight: 700;
        border-radius: 12px;
        cursor: pointer;
        margin-top: 1rem;
        transition: all 0.3s;
    }
    
    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
    }
    
    .loading {
        text-align: center;
        padding: 3rem;
        font-size: 1.125rem;
        color: #64748b;
    }
</style>

<div class="readiness-container">
    <div class="readiness-card">
        <div class="readiness-header">
            <h1>System Readiness Check</h1>
            <p>Comprehensive verification of match calculation system</p>
        </div>
        
        <div class="readiness-body">
            <div id="loadingState" class="loading">
                <i class="fas fa-spinner fa-spin fa-3x" style="color: #6366f1;"></i>
                <p style="margin-top: 1rem;">Running diagnostic tests...</p>
            </div>
            
            <div id="resultsState" style="display: none;">
                <div id="overallStatus"></div>
                <div id="testResults" class="test-grid"></div>
            </div>
        </div>
    </div>
</div>

<script>
window.addEventListener('DOMContentLoaded', runDiagnostics);

async function runDiagnostics() {
    const loadingState = document.getElementById('loadingState');
    const resultsState = document.getElementById('resultsState');
    const overallStatus = document.getElementById('overallStatus');
    const testResults = document.getElementById('testResults');
    
    try {
        const response = await fetch('/api/admin/verify-match-fix.php');
        const data = await response.json();
        
        // Hide loading
        loadingState.style.display = 'none';
        resultsState.style.display = 'block';
        
        // Show overall status
        overallStatus.innerHTML = `
            <div class="overall-status ${data.ready_to_calculate ? 'ready' : 'not-ready'}">
                <div style="font-size: 3rem; margin-bottom: 1rem;">
                    ${data.ready_to_calculate ? '✓' : '⚠'}
                </div>
                <h2>${data.ready_to_calculate ? 'System Ready!' : 'System Not Ready'}</h2>
                <p style="font-size: 1.125rem; opacity: 0.9;">${data.recommendation}</p>
                ${data.ready_to_calculate ? `
                    <a href="/admin/tools/run-match-calculation.php" class="btn-action">
                        <i class="fas fa-calculator"></i> Run Match Calculation
                    </a>
                ` : ''}
            </div>
        `;
        
        // Show test results
        let testsHtml = '';
        for (const [testName, testData] of Object.entries(data.tests)) {
            const icon = testData.status === 'pass' ? '✓' : testData.status === 'fail' ? '✗' : '⚠';
            
            testsHtml += `
                <div class="test-item ${testData.status}">
                    <div class="test-icon ${testData.status}">${icon}</div>
                    <div class="test-content">
                        <h3>${formatTestName(testName)}</h3>
                        <p>${testData.message}</p>
                        ${testData.count !== undefined ? `<div class="test-details">Count: ${testData.count}</div>` : ''}
                        ${testData.missing ? `<div class="test-details">Missing: ${testData.missing.join(', ')}</div>` : ''}
                        ${testData.sample_user ? `<div class="test-details">Sample: ${testData.sample_user}</div>` : ''}
                    </div>
                </div>
            `;
        }
        
        testResults.innerHTML = testsHtml;
        
    } catch (error) {
        loadingState.style.display = 'none';
        resultsState.style.display = 'block';
        overallStatus.innerHTML = `
            <div class="overall-status not-ready">
                <div style="font-size: 3rem; margin-bottom: 1rem;">✗</div>
                <h2>Error Running Diagnostics</h2>
                <p>${error.message}</p>
            </div>
        `;
    }
}

function formatTestName(name) {
    return name
        .split('_')
        .map(word => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}
</script>

<?php
$layout->renderFooter();
?>
