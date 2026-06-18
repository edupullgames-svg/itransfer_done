<?php
/**
 * Admin Tools Index Page
 * Central hub for all administrative tools
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

global $pdo;

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Admin Tools')
       ->setPageDescription('Administrative tools and utilities')
       ->setSidebarActive('tools')
       ->addBreadcrumb('Tools');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<style>
    .tools-container {
        max-width: 1400px;
        margin: 2rem auto;
        padding: 0 1rem;
    }
    
    .tools-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 1.5rem;
    }
    
    .tool-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        padding: 2rem;
        transition: all 0.3s;
        border: 2px solid transparent;
    }
    
    .tool-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
        border-color: #6366f1;
    }
    
    .tool-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        margin-bottom: 1.5rem;
    }
    
    .tool-card.primary .tool-icon {
        background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
        color: white;
    }
    
    .tool-card.success .tool-icon {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
    }
    
    .tool-card.warning .tool-icon {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: white;
    }
    
    .tool-card h3 {
        font-size: 1.25rem;
        font-weight: 700;
        margin-bottom: 0.75rem;
        color: #0f172a;
    }
    
    .tool-card p {
        color: #64748b;
        line-height: 1.6;
        margin-bottom: 1.5rem;
    }
    
    .tool-card a {
        display: inline-block;
        padding: 0.75rem 1.5rem;
        background: #f1f5f9;
        color: #475569;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .tool-card a:hover {
        background: #6366f1;
        color: white;
    }
</style>

<div class="tools-container">
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2.25rem; font-weight: 700; color: #0f172a; margin-bottom: 0.5rem;">Admin Tools</h1>
        <p style="font-size: 1.125rem; color: #64748b;">Comprehensive administrative tools and utilities</p>
    </div>
    
    <div class="tools-grid">
        <!-- System Readiness Check -->
        <div class="tool-card primary">
            <div class="tool-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3>System Readiness Check</h3>
            <p>Run comprehensive diagnostics to verify the match calculation system is ready to use.</p>
            <a href="/admin/tools/system-readiness-check.php">
                Run Check <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <!-- Match Calculator -->
        <div class="tool-card success">
            <div class="tool-icon">
                <i class="fas fa-calculator"></i>
            </div>
            <h3>Match Calculator</h3>
            <p>Calculate matches between all active users with transfer requests in one click.</p>
            <a href="/admin/tools/run-match-calculation.php">
                Calculate Matches <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <!-- Match Tester -->
        <div class="tool-card warning">
            <div class="tool-icon">
                <i class="fas fa-flask"></i>
            </div>
            <h3>Match Calculator Tester</h3>
            <p>Test match calculations with specific users before saving to database.</p>
            <a href="/admin/tools/match-calculator-tester.php">
                Test Calculator <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <!-- Database Validator -->
        <div class="tool-card primary">
            <div class="tool-icon">
                <i class="fas fa-database"></i>
            </div>
            <h3>Database Structure Validator</h3>
            <p>Validate database schema and ensure all required tables and columns exist.</p>
            <a href="/admin/tools/validate-match-system.php">
                Validate Schema <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <!-- Match Dashboard -->
        <div class="tool-card success">
            <div class="tool-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <h3>Match Calculation Dashboard</h3>
            <p>Advanced dashboard with statistics, quality metrics, and batch operations.</p>
            <a href="/admin/tools/match-calculation-dashboard.php">
                Open Dashboard <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <!-- Recalculate Matches -->
        <div class="tool-card primary">
            <div class="tool-icon">
                <i class="fas fa-redo-alt"></i>
            </div>
            <h3>Recalculate Matches</h3>
            <p>Rebuild match scores after applying fixes. Run for specific users or entire system.</p>
            <a href="/admin/tools/recalculate-matches.php">
                Recalculate <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</div>

<?php
$layout->renderFooter();
?>
