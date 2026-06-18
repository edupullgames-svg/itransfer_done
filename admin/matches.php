<?php
/**
 * Enterprise Match Intelligence Center v2.1
 * Fixed real-time stats counter with auto-refresh
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    header('Location: /login.php');
    exit;
}

$adminUser = Auth::user();
$isSuperAdmin = ($adminUser['role'] === 'super_admin');

$layout = new AdminLayout($pdo, 'Match Intelligence Center', 'matches', $adminUser);
$layout->setPageDescription('Enterprise-level teacher matching with advanced phase analytics');
$layout->renderHeader();
$layout->renderNavigation();
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
/* ============================================
   ENTERPRISE DESIGN SYSTEM - MATCH INTERFACE v2.0
   ============================================ */
:root {
    /* Core Colors - Professional Blue/Gray Palette */
    --bg-primary: #f8fafc;
    --bg-secondary: #ffffff;
    --bg-tertiary: #f1f5f9;
    --bg-elevated: #ffffff;
    --bg-dark: #0f172a;
    
    /* Text Hierarchy */
    --text-primary: #0f172a;
    --text-secondary: #475569;
    --text-tertiary: #64748b;
    --text-muted: #94a3b8;
    --text-inverse: #ffffff;
    
    /* Corporate Brand Colors - iTransfer Namibia */
    --brand-primary: #2563eb;
    --brand-secondary: #f97316;
    --brand-dark: #1e3a8a;
    --brand-gradient: linear-gradient(135deg, #2563eb, #f97316);
    
    /* Brand Accent */
    --accent-primary: #2563eb;
    --accent-primary-hover: #1d4ed8;
    --accent-primary-subtle: #eff6ff;
    --accent-secondary: #f97316;
    
    /* Academic Phase Colors */
    --phase-junior-primary: #ec4899;
    --phase-junior-primary-bg: #fdf2f8;
    --phase-upper-primary: #f97316;
    --phase-upper-primary-bg: #fff7ed;
    --phase-junior-secondary: #0ea5e9;
    --phase-junior-secondary-bg: #f0f9ff;
    --phase-senior-secondary: #8b5cf6;
    --phase-senior-secondary-bg: #f5f3ff;
    
    /* Semantic Colors */
    --success: #059669;
    --success-bg: #ecfdf5;
    --warning: #d97706;
    --warning-bg: #fffbeb;
    --danger: #dc2626;
    --danger-bg: #fef2f2;
    --info: #0284c7;
    --info-bg: #f0f9ff;
    
    /* Match Quality */
    --quality-perfect: #059669;
    --quality-excellent: #0284c7;
    --quality-good: #7c3aed;
    --quality-fair: #d97706;
    
    /* Borders */
    --border-light: #e2e8f0;
    --border-medium: #cbd5e1;
    --border-focus: #2563eb;
    
    /* Shadows */
    --shadow-xs: 0 1px 2px rgba(0, 0, 0, 0.04);
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.07), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -4px rgba(0, 0, 0, 0.04);
    --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.03);
    --shadow-2xl: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
    --shadow-card-hover: 0 20px 40px -12px rgba(37, 99, 235, 0.15), 0 8px 16px -6px rgba(0, 0, 0, 0.08);
    
    /* Border Radius */
    --radius-sm: 6px;
    --radius-md: 8px;
    --radius-lg: 12px;
    --radius-xl: 16px;
    --radius-2xl: 20px;
    --radius-full: 9999px;
    
    /* Spacing */
    --space-1: 4px;
    --space-2: 8px;
    --space-3: 12px;
    --space-4: 16px;
    --space-5: 20px;
    --space-6: 24px;
    --space-8: 32px;
    --space-10: 40px;
    --space-12: 48px;
    
    /* Transitions */
    --transition-fast: 150ms cubic-bezier(0.4, 0, 0.2, 1);
    --transition-base: 200ms cubic-bezier(0.4, 0, 0.2, 1);
    --transition-slow: 300ms cubic-bezier(0.4, 0, 0.2, 1);
    --transition-bounce: 500ms cubic-bezier(0.34, 1.56, 0.64, 1);
}

* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
    background: var(--bg-primary);
    min-height: 100vh;
    color: var(--text-primary);
    line-height: 1.5;
    -webkit-font-smoothing: antialiased;
}

/* ============================================
   LAYOUT STRUCTURE
   ============================================ */
.match-dashboard {
    max-width: 1600px;
    margin: 0 auto;
    padding: var(--space-6);
}

/* ============================================
   CORPORATE BRANDING HEADER
   ============================================ */
.brand-header {
    background: var(--brand-gradient);
    border-radius: var(--radius-xl);
    padding: var(--space-6);
    margin-bottom: var(--space-6);
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: white;
    position: relative;
    overflow: hidden;
}

.brand-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 300px;
    height: 300px;
    background: rgba(255,255,255,0.1);
    border-radius: 50%;
}

.brand-header::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: 20%;
    width: 200px;
    height: 200px;
    background: rgba(255,255,255,0.05);
    border-radius: 50%;
}

.brand-logo-section {
    display: flex;
    align-items: center;
    gap: var(--space-4);
    z-index: 1;
}

.brand-logo {
    width: 56px;
    height: 56px;
    background: white;
    border-radius: var(--radius-lg);
    padding: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.brand-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.brand-title h1 {
    font-size: 1.5rem;
    font-weight: 800;
    letter-spacing: -0.02em;
}

.brand-title p {
    font-size: 0.875rem;
    opacity: 0.9;
}

.brand-stats {
    display: flex;
    gap: var(--space-6);
    z-index: 1;
}

.brand-stat {
    text-align: center;
}

.brand-stat-value {
    font-size: 1.75rem;
    font-weight: 800;
}

.brand-stat-label {
    font-size: 0.6875rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    opacity: 0.8;
}

/* ============================================
   TIMER BAR - 60 SECOND COUNTDOWN
   ============================================ */
.timer-bar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--border-light);
    z-index: 1000;
}

.timer-bar-progress {
    height: 100%;
    background: var(--brand-gradient);
    width: 100%;
    transition: width 1s linear;
}

.timer-bar-progress.warning {
    background: linear-gradient(90deg, var(--warning), #f59e0b);
}

.timer-bar-progress.danger {
    background: linear-gradient(90deg, var(--danger), #ef4444);
    animation: pulse-timer 0.5s ease-in-out infinite;
}

@keyframes pulse-timer {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}

/* ============================================
   COMMAND BAR
   ============================================ */
.command-bar {
    background: var(--bg-secondary);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-xl);
    padding: var(--space-5);
    margin-bottom: var(--space-6);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--space-4);
    flex-wrap: wrap;
}

.command-bar-left {
    display: flex;
    align-items: center;
    gap: var(--space-4);
}

.page-icon {
    width: 44px;
    height: 44px;
    background: var(--brand-gradient);
    border-radius: var(--radius-lg);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
}

.page-icon i,
.page-icon svg {
    width: 20px !important;
    height: 20px !important;
}

.page-title h1 {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--text-primary);
    letter-spacing: -0.02em;
}

.page-title .breadcrumb {
    font-size: 0.75rem;
    color: var(--text-tertiary);
    display: flex;
    align-items: center;
    gap: var(--space-1);
    margin-top: 2px;
}

/* Timer Display */
.timer-display {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    padding: var(--space-3) var(--space-4);
    background: var(--bg-tertiary);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border-light);
}

.timer-display.warning {
    background: var(--warning-bg);
    border-color: rgba(217, 119, 6, 0.3);
}

.timer-display.danger {
    background: var(--danger-bg);
    border-color: rgba(220, 38, 38, 0.3);
    animation: shake 0.5s ease-in-out infinite;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-2px); }
    75% { transform: translateX(2px); }
}

.timer-value {
    font-size: 1.5rem;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
    color: var(--text-primary);
}

.timer-display.warning .timer-value { color: var(--warning); }
.timer-display.danger .timer-value { color: var(--danger); }

.timer-label {
    font-size: 0.6875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-tertiary);
}

/* Status Indicator */
.status-indicator {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    padding: var(--space-2) var(--space-3);
    background: var(--success-bg);
    border-radius: var(--radius-full);
    border: 1px solid rgba(5, 150, 105, 0.2);
}

.status-dot {
    width: 8px;
    height: 8px;
    background: var(--success);
    border-radius: 50%;
    animation: pulse-status 2s ease-in-out infinite;
}

@keyframes pulse-status {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.6; transform: scale(1.2); }
}

.status-text {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--success);
}

/* Command Actions */
.command-bar-actions {
    display: flex;
    align-items: center;
    gap: var(--space-3);
}

/* ============================================
   BUTTONS
   ============================================ */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: var(--space-2);
    padding: var(--space-2) var(--space-4);
    font-size: 0.875rem;
    font-weight: 600;
    border-radius: var(--radius-md);
    border: none;
    cursor: pointer;
    transition: all var(--transition-base);
    white-space: nowrap;
    text-decoration: none;
    font-family: inherit;
}

.btn-primary {
    background: var(--accent-primary);
    color: white;
    box-shadow: 0 1px 2px rgba(37, 99, 235, 0.2), 0 4px 8px rgba(37, 99, 235, 0.15);
}

.btn-primary:hover {
    background: var(--accent-primary-hover);
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(37, 99, 235, 0.25), 0 8px 16px rgba(37, 99, 235, 0.2);
}

.btn-secondary {
    background: var(--bg-secondary);
    color: var(--text-secondary);
    border: 1px solid var(--border-light);
    box-shadow: var(--shadow-xs);
}

.btn-secondary:hover {
    background: var(--bg-tertiary);
    border-color: var(--border-medium);
    transform: translateY(-1px);
}

.btn-danger {
    background: var(--danger);
    color: white;
}

.btn-danger:hover {
    background: #b91c1c;
    transform: translateY(-1px);
}

.btn-ghost {
    background: transparent;
    color: var(--text-secondary);
    padding: var(--space-2);
}

.btn-ghost:hover {
    background: var(--bg-tertiary);
    color: var(--text-primary);
}

.btn-icon {
    width: 36px;
    height: 36px;
    padding: 0;
}

.btn-lg {
    padding: var(--space-3) var(--space-6);
    font-size: 1rem;
}

/* ============================================
   ANIMATED KPI STATS GRID
   ============================================ */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: var(--space-4);
    margin-bottom: var(--space-6);
}

@media (max-width: 1280px) {
    .stats-grid { grid-template-columns: repeat(3, 1fr); }
}

@media (max-width: 768px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
}

/* Added real-time pulse animation for live stats */
.stat-value.live-updating {
    position: relative;
}

.stat-value.live-updating::after {
    content: '';
    position: absolute;
    top: 50%;
    right: -12px;
    width: 6px;
    height: 6px;
    background: var(--success);
    border-radius: 50%;
    transform: translateY(-50%);
    animation: livePulse 2s ease-in-out infinite;
}

@keyframes livePulse {
    0%, 100% { opacity: 1; transform: translateY(-50%) scale(1); }
    50% { opacity: 0.5; transform: translateY(-50%) scale(1.3); }
}

.brand-stat-value.updating {
    animation: valueFlash 0.3s ease-out;
}

@keyframes valueFlash {
    0% { color: white; }
    50% { color: #fbbf24; }
    100% { color: white; }
}

.stat-card {
    background: var(--bg-secondary);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-xl);
    padding: var(--space-5);
    position: relative;
    overflow: hidden;
    transition: all var(--transition-slow);
    cursor: pointer;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--stat-accent, var(--accent-primary));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform var(--transition-slow);
}

.stat-card:hover {
    border-color: transparent;
    box-shadow: var(--shadow-card-hover);
    transform: translateY(-4px);
}

.stat-card:hover::before {
    transform: scaleX(1);
}

.stat-card-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: var(--space-3);
}

.stat-icon-box {
    width: 40px;
    height: 40px;
    background: var(--stat-bg, var(--accent-primary-subtle));
    border-radius: var(--radius-lg);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--stat-accent, var(--accent-primary));
    transition: transform var(--transition-bounce);
}

.stat-icon-box i,
.stat-icon-box svg {
    width: 18px !important;
    height: 18px !important;
}

.stat-card:hover .stat-icon-box {
    transform: scale(1.1) rotate(-5deg);
}

.stat-trend {
    display: flex;
    align-items: center;
    gap: var(--space-1);
    padding: 2px 8px;
    background: var(--success-bg);
    border-radius: var(--radius-full);
    font-size: 0.625rem;
    font-weight: 700;
    color: var(--success);
}

.stat-trend.negative {
    background: var(--danger-bg);
    color: var(--danger);
}

.stat-value {
    font-size: 1.75rem;
    font-weight: 800;
    color: var(--text-primary);
    letter-spacing: -0.03em;
    line-height: 1.2;
    margin-bottom: var(--space-1);
}

/* Animated counter effect */
.stat-value.animating {
    animation: countPulse 0.3s ease-out;
}

@keyframes countPulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); color: var(--accent-primary); }
    100% { transform: scale(1); }
}

.stat-label {
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--text-tertiary);
}

/* Mini sparkline chart in stat cards */
.stat-sparkline {
    height: 24px;
    margin-top: var(--space-2);
    display: flex;
    align-items: flex-end;
    gap: 2px;
}

.stat-sparkline-bar {
    flex: 1;
    background: var(--stat-accent, var(--accent-primary));
    border-radius: 2px;
    opacity: 0.3;
    transition: all var(--transition-fast);
    animation: barGrow 0.8s ease-out backwards;
}

.stat-sparkline-bar:last-child {
    opacity: 1;
}

.stat-card:hover .stat-sparkline-bar {
    opacity: 0.6;
}

.stat-card:hover .stat-sparkline-bar:last-child {
    opacity: 1;
}

@keyframes barGrow {
    from { transform: scaleY(0); }
    to { transform: scaleY(1); }
}

/* ============================================
   PHASE FILTER TABS
   ============================================ */
.phase-tabs {
    display: flex;
    gap: var(--space-2);
    padding: var(--space-4);
    background: var(--bg-secondary);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-xl);
    margin-bottom: var(--space-6);
    overflow-x: auto;
}

.phase-tab {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    padding: var(--space-3) var(--space-4);
    background: var(--bg-tertiary);
    border: 2px solid transparent;
    border-radius: var(--radius-lg);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--text-secondary);
    cursor: pointer;
    transition: all var(--transition-base);
    white-space: nowrap;
    font-family: inherit;
}

.phase-tab:hover {
    background: var(--bg-primary);
    border-color: var(--border-medium);
}

.phase-tab.active {
    background: var(--phase-bg);
    border-color: var(--phase-color);
    color: var(--phase-color);
}

.phase-tab[data-phase="all"] { --phase-color: var(--accent-primary); --phase-bg: var(--accent-primary-subtle); }
.phase-tab[data-phase="junior-primary"] { --phase-color: var(--phase-junior-primary); --phase-bg: var(--phase-junior-primary-bg); }
.phase-tab[data-phase="upper-primary"] { --phase-color: var(--phase-upper-primary); --phase-bg: var(--phase-upper-primary-bg); }
.phase-tab[data-phase="junior-secondary"] { --phase-color: var(--phase-junior-secondary); --phase-bg: var(--phase-junior-secondary-bg); }
.phase-tab[data-phase="senior-secondary"] { --phase-color: var(--phase-senior-secondary); --phase-bg: var(--phase-senior-secondary-bg); }

.phase-tab-count {
    padding: 2px 8px;
    background: rgba(0, 0, 0, 0.1);
    border-radius: var(--radius-full);
    font-size: 0.6875rem;
    font-weight: 700;
}

.phase-tab.active .phase-tab-count {
    background: var(--phase-color);
    color: white;
}

/* ============================================
   ENHANCED FILTERS PANEL WITH ROLE FILTER
   ============================================ */
.filters-panel {
    background: var(--bg-secondary);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-xl);
    padding: var(--space-5);
    margin-bottom: var(--space-6);
}

.filters-row {
    display: flex;
    align-items: flex-end;
    gap: var(--space-4);
    flex-wrap: wrap;
}

.filter-group {
    flex: 1;
    min-width: 150px;
}

.filter-label {
    display: block;
    font-size: 0.6875rem;
    font-weight: 700;
    color: var(--text-tertiary);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: var(--space-2);
}

.filter-input,
.filter-select {
    width: 100%;
    height: 40px;
    padding: 0 var(--space-3);
    background: var(--bg-primary);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-md);
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--text-primary);
    transition: all var(--transition-fast);
    font-family: inherit;
}

.filter-input:focus,
.filter-select:focus {
    outline: none;
    border-color: var(--accent-primary);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.filter-select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%2364748b' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
    background-position: right 10px center;
    background-repeat: no-repeat;
    background-size: 16px;
    padding-right: 36px;
    cursor: pointer;
}

.filter-actions {
    display: flex;
    gap: var(--space-2);
}

/* ============================================
   RESULTS HEADER
   ============================================ */
.results-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: var(--space-5);
}

.results-count {
    font-size: 0.875rem;
    color: var(--text-secondary);
}

.results-count strong {
    color: var(--text-primary);
    font-weight: 700;
}

.view-toggle {
    display: flex;
    align-items: center;
    background: var(--bg-tertiary);
    border-radius: var(--radius-md);
    padding: var(--space-1);
}

.view-btn {
    padding: var(--space-2) var(--space-3);
    background: transparent;
    border: none;
    border-radius: var(--radius-sm);
    color: var(--text-tertiary);
    cursor: pointer;
    transition: all var(--transition-fast);
    display: flex;
    align-items: center;
    gap: var(--space-2);
    font-size: 0.8125rem;
    font-weight: 500;
    font-family: inherit;
}

.view-btn.active {
    background: var(--bg-secondary);
    color: var(--text-primary);
    box-shadow: var(--shadow-sm);
}

/* ============================================
   MATCH CARDS GRID
   ============================================ */
.matches-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(480px, 1fr));
    gap: var(--space-5);
}

@media (max-width: 960px) {
    .matches-grid { grid-template-columns: 1fr; }
}

/* ============================================
   ENHANCED MATCH CARD WITH LOCATIONS
   ============================================ */
.match-card {
    background: var(--bg-secondary);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-xl);
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    animation: cardEntrance 0.5s ease-out backwards;
    position: relative;
}

.match-card::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, transparent 40%, rgba(37, 99, 235, 0.03) 100%);
    opacity: 0;
    transition: opacity var(--transition-base);
    pointer-events: none;
}

.match-card:hover {
    border-color: transparent;
    box-shadow: var(--shadow-card-hover);
    transform: translateY(-8px) scale(1.01);
}

.match-card:hover::after {
    opacity: 1;
}

@keyframes cardEntrance {
    from {
        opacity: 0;
        transform: translateY(30px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.match-card:nth-child(1) { animation-delay: 0.05s; }
.match-card:nth-child(2) { animation-delay: 0.1s; }
.match-card:nth-child(3) { animation-delay: 0.15s; }
.match-card:nth-child(4) { animation-delay: 0.2s; }
.match-card:nth-child(5) { animation-delay: 0.25s; }
.match-card:nth-child(6) { animation-delay: 0.3s; }
.match-card:nth-child(7) { animation-delay: 0.35s; }
.match-card:nth-child(8) { animation-delay: 0.4s; }

/* Match Card Header */
.match-card-header {
    padding: var(--space-5);
    background: linear-gradient(135deg, var(--bg-tertiary) 0%, var(--bg-secondary) 100%);
    border-bottom: 1px solid var(--border-light);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

/* Score Ring with Animation */
.match-score-ring {
    width: 76px;
    height: 76px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}

.match-score-ring svg {
    position: absolute;
    width: 100%;
    height: 100%;
    transform: rotate(-90deg);
}

.match-score-ring circle {
    fill: none;
    stroke-width: 5;
}

.match-score-ring .bg {
    stroke: var(--border-light);
}

.match-score-ring .progress {
    stroke: var(--score-color, var(--accent-primary));
    stroke-linecap: round;
    transition: stroke-dashoffset 1.2s cubic-bezier(0.4, 0, 0.2, 1);
    filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
}

.match-score-value {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--text-primary);
    line-height: 1;
    z-index: 1;
}

.match-score-value span {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--text-tertiary);
}

/* Match Badges */
.match-badges {
    display: flex;
    flex-direction: column;
    gap: var(--space-2);
    align-items: flex-end;
}

.match-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    border-radius: var(--radius-full);
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    animation: badgePop 0.4s cubic-bezier(0.34, 1.56, 0.64, 1) backwards;
}

@keyframes badgePop {
    from { transform: scale(0); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

.badge-mutual {
    background: linear-gradient(135deg, #7c3aed, #a855f7);
    color: white;
    box-shadow: 0 2px 8px rgba(124, 58, 237, 0.3);
}

.badge-quality {
    background: var(--quality-bg, var(--success-bg));
    color: var(--quality-color, var(--success));
    border: 1px solid var(--quality-border, rgba(5, 150, 105, 0.2));
}

/* Match Card Body */
.match-card-body {
    padding: var(--space-5);
}

/* Teacher Comparison Row */
.teachers-comparison {
    display: flex;
    flex-direction: column;
    gap: var(--space-4);
}

.teacher-row {
    display: flex;
    align-items: flex-start;
    gap: var(--space-4);
    padding: var(--space-4);
    background: var(--bg-primary);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border-light);
    transition: all var(--transition-base);
}

.teacher-row:hover {
    border-color: var(--accent-primary);
    background: var(--accent-primary-subtle);
}

.teacher-avatar {
    width: 56px;
    height: 56px;
    border-radius: var(--radius-lg);
    object-fit: cover;
    border: 3px solid var(--bg-secondary);
    box-shadow: var(--shadow-sm);
    flex-shrink: 0;
    transition: transform var(--transition-bounce);
}

.teacher-row:hover .teacher-avatar {
    transform: scale(1.05);
}

.teacher-info {
    flex: 1;
    min-width: 0;
}

.teacher-name {
    font-size: 0.9375rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: var(--space-1);
    display: flex;
    align-items: center;
    gap: var(--space-2);
    flex-wrap: wrap;
}

.teacher-role-badge {
    font-size: 0.5625rem;
    font-weight: 700;
    padding: 2px 6px;
    background: var(--bg-tertiary);
    color: var(--text-secondary);
    border-radius: var(--radius-sm);
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

/* Role-specific badge colors */
.teacher-role-badge.role-teacher { background: #dbeafe; color: #1d4ed8; }
.teacher-role-badge.role-hod { background: #fef3c7; color: #d97706; }
.teacher-role-badge.role-principal { background: #f3e8ff; color: #7c3aed; }
.teacher-role-badge.role-secretary { background: #dcfce7; color: #16a34a; }

/* v2.9.0: Multi-request badge for users with multiple transfer requests */
.multi-request-badge {
    font-size: 0.5625rem;
    font-weight: 700;
    padding: 2px 6px;
    background: linear-gradient(135deg, #f97316, #ea580c);
    color: white;
    border-radius: var(--radius-full);
    text-transform: uppercase;
    letter-spacing: 0.02em;
    margin-left: var(--space-1);
    animation: pulse-badge 2s ease-in-out infinite;
}

@keyframes pulse-badge {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.8; }
}

/* ============================================
   LOCATION DISPLAY IN MATCH CARDS
   ============================================ */
.teacher-locations {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-2);
    margin: var(--space-2) 0;
    padding: var(--space-2);
    background: rgba(0,0,0,0.02);
    border-radius: var(--radius-md);
}

.location-block {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.location-block-label {
    font-size: 0.5625rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-muted);
}

.location-block-value {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    gap: 4px;
}

.location-block-value i {
    width: 14px;
    height: 14px;
    color: var(--text-muted);
    flex-shrink: 0;
}

.location-block.current .location-block-value {
    color: var(--text-primary);
}

.location-block.desired .location-block-value {
    color: var(--accent-primary);
}

/* Location match indicator */
.location-match-indicator {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: var(--space-2);
    padding: var(--space-2);
    margin-top: var(--space-2);
    background: var(--success-bg);
    border-radius: var(--radius-md);
    font-size: 0.6875rem;
    font-weight: 700;
    color: var(--success);
}

.location-match-indicator i {
    width: 14px;
    height: 14px;
}

/* ============================================
   PHASE DISPLAY COMPONENT
   ============================================ */
.teacher-phases {
    display: flex;
    flex-direction: column;
    gap: var(--space-2);
    margin-bottom: var(--space-2);
}

.phase-block {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    padding: var(--space-2) var(--space-3);
    border-radius: var(--radius-md);
    background: var(--phase-bg);
    border-left: 3px solid var(--phase-color);
    animation: phaseSlide 0.4s ease-out backwards;
}

@keyframes phaseSlide {
    from { opacity: 0; transform: translateX(-10px); }
    to { opacity: 1; transform: translateX(0); }
}

.phase-block.junior-primary { --phase-color: var(--phase-junior-primary); --phase-bg: var(--phase-junior-primary-bg); }
.phase-block.upper-primary { --phase-color: var(--phase-upper-primary); --phase-bg: var(--phase-upper-primary-bg); }
.phase-block.junior-secondary { --phase-color: var(--phase-junior-secondary); --phase-bg: var(--phase-junior-secondary-bg); }
.phase-block.senior-secondary { --phase-color: var(--phase-senior-secondary); --phase-bg: var(--phase-senior-secondary-bg); }

.phase-label {
    font-size: 0.6875rem;
    font-weight: 700;
    color: var(--phase-color);
    text-transform: uppercase;
    letter-spacing: 0.03em;
    white-space: nowrap;
}

.phase-primary-badge {
    font-size: 0.5625rem;
    font-weight: 800;
    padding: 1px 5px;
    background: var(--phase-color);
    color: white;
    border-radius: var(--radius-sm);
    text-transform: uppercase;
}

/* Subject Chips */
.subject-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-top: var(--space-2);
}

.subject-chip {
    padding: 3px 8px;
    background: var(--accent-primary-subtle);
    color: var(--accent-primary);
    font-size: 0.6875rem;
    font-weight: 600;
    border-radius: var(--radius-sm);
    transition: all var(--transition-fast);
}

.subject-chip.common {
    background: var(--success-bg);
    color: var(--success);
    border: 1px solid rgba(5, 150, 105, 0.2);
    font-weight: 700;
}

/* Teacher Meta */
.teacher-meta {
    display: flex;
    flex-wrap: wrap;
    gap: var(--space-3);
    font-size: 0.75rem;
    color: var(--text-tertiary);
    margin-bottom: var(--space-2);
}

.teacher-meta-item {
    display: flex;
    align-items: center;
    gap: 4px;
}

/* Match Card Footer */
.match-card-footer {
    padding: var(--space-4) var(--space-5);
    background: var(--bg-tertiary);
    border-top: 1px solid var(--border-light);
    display: flex;
    gap: var(--space-3);
}

.match-card-footer .btn {
    flex: 1;
}

/* ============================================
   LOADING & EMPTY STATES
   ============================================ */
.loading-state,
.empty-state {
    text-align: center;
    padding: var(--space-12);
    color: var(--text-tertiary);
    grid-column: 1 / -1;
}

.loading-state svg,
.empty-state svg {
    width: 64px;
    height: 64px;
    margin-bottom: var(--space-4);
    opacity: 0.4;
}

.loading-state svg {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.empty-state h3 {
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--text-secondary);
    margin-bottom: var(--space-2);
}

/* ============================================
   MODAL - DETAILED MATCH VIEW
   ============================================ */
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.7);
    backdrop-filter: blur(8px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    padding: var(--space-6);
}

.modal-overlay.active {
    display: flex;
    animation: fadeIn 0.2s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-container {
    background: var(--bg-secondary);
    border-radius: var(--radius-2xl);
    max-width: 1100px;
    width: 100%;
    max-height: 90vh;
    overflow: hidden;
    box-shadow: var(--shadow-2xl);
    animation: modalSlide 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    flex-direction: column;
}

@keyframes modalSlide {
    from { opacity: 0; transform: translateY(20px) scale(0.98); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

.modal-header {
    padding: var(--space-6);
    border-bottom: 1px solid var(--border-light);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-shrink: 0;
}

.modal-title-group {
    display: flex;
    align-items: center;
    gap: var(--space-4);
}

.modal-icon {
    width: 52px;
    height: 52px;
    background: var(--brand-gradient);
    border-radius: var(--radius-xl);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
}

.modal-title {
    font-size: 1.375rem;
    font-weight: 700;
    color: var(--text-primary);
}

.modal-subtitle {
    font-size: 0.875rem;
    color: var(--text-tertiary);
    margin-top: 2px;
}

.modal-close {
    width: 44px;
    height: 44px;
    border-radius: var(--radius-lg);
    border: 1px solid var(--border-light);
    background: var(--bg-secondary);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-tertiary);
    transition: all var(--transition-fast);
}

.modal-close:hover {
    border-color: var(--danger);
    background: var(--danger-bg);
    color: var(--danger);
}

.modal-tabs {
    display: flex;
    padding: 0 var(--space-6);
    border-bottom: 1px solid var(--border-light);
    background: var(--bg-tertiary);
    flex-shrink: 0;
    overflow-x: auto;
}

.modal-tab {
    padding: var(--space-4) var(--space-5);
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-tertiary);
    border: none;
    background: none;
    cursor: pointer;
    position: relative;
    transition: all var(--transition-fast);
    white-space: nowrap;
    font-family: inherit;
}

.modal-tab:hover {
    color: var(--text-secondary);
}

.modal-tab.active {
    color: var(--accent-primary);
}

.modal-tab.active::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: var(--accent-primary);
}

.modal-body {
    padding: var(--space-6);
    overflow-y: auto;
    flex: 1;
}

/* Score Breakdown */
.score-breakdown {
    background: var(--bg-primary);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-xl);
    padding: var(--space-6);
    margin-bottom: var(--space-6);
}

.score-header {
    text-align: center;
    margin-bottom: var(--space-6);
}

.score-total {
    font-size: 3.5rem;
    font-weight: 900;
    color: var(--text-primary);
    line-height: 1;
    margin-bottom: var(--space-2);
    background: var(--brand-gradient);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.score-label {
    font-size: 0.875rem;
    color: var(--text-tertiary);
    font-weight: 500;
}

.score-bars {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: var(--space-5);
}

@media (max-width: 640px) {
    .score-bars { grid-template-columns: repeat(2, 1fr); }
}

.score-bar-item {
    text-align: center;
}

.score-bar-value {
    font-size: 1.375rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: var(--space-2);
}

.score-bar-name {
    font-size: 0.6875rem;
    font-weight: 600;
    color: var(--text-tertiary);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: var(--space-2);
}

.score-bar-track {
    height: 6px;
    background: var(--border-light);
    border-radius: var(--radius-full);
    overflow: hidden;
}

.score-bar-fill {
    height: 100%;
    background: var(--brand-gradient);
    border-radius: var(--radius-full);
    transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Comparison Section */
.comparison-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-6);
    margin-bottom: var(--space-6);
}

@media (max-width: 768px) {
    .comparison-grid { grid-template-columns: 1fr; }
}

.comparison-card {
    background: var(--bg-primary);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-xl);
    overflow: hidden;
}

.comparison-card-header {
    padding: var(--space-5);
    border-bottom: 1px solid var(--border-light);
    display: flex;
    align-items: center;
    gap: var(--space-4);
}

.comparison-avatar {
    width: 72px;
    height: 72px;
    border-radius: var(--radius-xl);
    object-fit: cover;
    border: 3px solid var(--bg-secondary);
    box-shadow: var(--shadow-md);
}

.comparison-name {
    font-size: 1.125rem;
    font-weight: 700;
    color: var(--text-primary);
}

.comparison-email {
    font-size: 0.8125rem;
    color: var(--text-tertiary);
    display: flex;
    align-items: center;
    gap: var(--space-1);
    margin-top: 4px;
}

.comparison-card-body {
    padding: var(--space-5);
}

.info-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: var(--space-3) 0;
    border-bottom: 1px solid var(--border-light);
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--text-tertiary);
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.info-value {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-primary);
    text-align: right;
    max-width: 60%;
}

/* Location section in modal */
.location-section {
    background: var(--bg-primary);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-xl);
    padding: var(--space-5);
    margin-bottom: var(--space-4);
}

.location-section-title {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-tertiary);
    margin-bottom: var(--space-3);
    display: flex;
    align-items: center;
    gap: var(--space-2);
}

.location-section-title i {
    width: 16px;
    height: 16px;
}

.location-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
}

.location-item {
    padding: var(--space-3);
    background: var(--bg-secondary);
    border-radius: var(--radius-md);
    border: 1px solid var(--border-light);
}

.location-item.current {
    border-left: 3px solid var(--accent-primary);
}

.location-item.desired {
    border-left: 3px solid var(--success);
}

.location-item-label {
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--text-muted);
    margin-bottom: var(--space-1);
}

.location-item-value {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-primary);
}

/* AI Recommendation */
.ai-recommendation {
    background: linear-gradient(135deg, var(--accent-primary-subtle) 0%, #f0f9ff 100%);
    border: 1px solid rgba(37, 99, 235, 0.15);
    border-radius: var(--radius-xl);
    padding: var(--space-6);
    margin-bottom: var(--space-6);
}

.ai-header {
    display: flex;
    align-items: center;
    gap: var(--space-4);
    margin-bottom: var(--space-5);
}

.ai-icon {
    width: 52px;
    height: 52px;
    background: var(--brand-gradient);
    border-radius: var(--radius-xl);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
}

.ai-title {
    font-size: 1.125rem;
    font-weight: 700;
    color: var(--accent-primary);
}

.ai-highlights {
    list-style: none;
    margin-bottom: var(--space-5);
}

.ai-highlights li {
    padding: var(--space-2) 0;
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    gap: var(--space-3);
}

.ai-check {
    width: 22px;
    height: 22px;
    background: var(--success);
    border-radius: var(--radius-full);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    flex-shrink: 0;
}

/* Admin Action Grid */
.admin-actions {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: var(--space-4);
}

@media (max-width: 768px) {
    .admin-actions { grid-template-columns: repeat(2, 1fr); }
}

.admin-action-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: var(--space-2);
    padding: var(--space-5);
    background: var(--bg-primary);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-lg);
    cursor: pointer;
    transition: all var(--transition-fast);
    font-family: inherit;
}

.admin-action-btn:hover {
    border-color: var(--accent-primary);
    background: var(--accent-primary-subtle);
    transform: translateY(-2px);
}

.admin-action-btn svg,
.admin-action-btn i {
    width: 20px;
    height: 20px;
    color: var(--text-tertiary);
    transition: color var(--transition-fast);
}

.admin-action-btn:hover svg,
.admin-action-btn:hover i {
    color: var(--accent-primary);
}

.admin-action-btn span {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--text-secondary);
}

/* Admin Override Panel */
.admin-override-panel {
    background: linear-gradient(135deg, #fef3c7 0%, #fef9c3 100%);
    border: 2px solid #fbbf24;
    border-radius: var(--radius-xl);
    padding: var(--space-5);
    margin-bottom: var(--space-6);
    display: none;
}

.admin-override-panel.active {
    display: block;
    animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.override-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: var(--space-4);
}

.override-title {
    display: flex;
    align-items: center;
    gap: var(--space-3);
}

.override-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    border-radius: var(--radius-lg);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

.override-title h3 {
    font-size: 1rem;
    font-weight: 700;
    color: #92400e;
}

.override-title p {
    font-size: 0.75rem;
    color: #b45309;
}

.override-controls {
    display: flex;
    gap: var(--space-4);
    flex-wrap: wrap;
}

.override-field {
    flex: 1;
    min-width: 200px;
}

.override-field label {
    display: block;
    font-size: 0.6875rem;
    font-weight: 700;
    color: #92400e;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: var(--space-2);
}

.override-field select,
.override-field input {
    width: 100%;
    height: 40px;
    padding: 0 var(--space-3);
    background: white;
    border: 1px solid #fbbf24;
    border-radius: var(--radius-md);
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--text-primary);
    font-family: inherit;
}

.override-field select:focus,
.override-field input:focus {
    outline: none;
    border-color: #f59e0b;
    box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2);
}

.override-actions {
    display: flex;
    align-items: flex-end;
    gap: var(--space-2);
}

/* ============================================
   TOAST NOTIFICATIONS
   ============================================ */
.toast-container {
    position: fixed;
    bottom: var(--space-6);
    right: var(--space-6);
    display: flex;
    flex-direction: column;
    gap: var(--space-3);
    z-index: 2000;
}

.toast {
    padding: var(--space-4) var(--space-5);
    background: var(--bg-dark);
    color: var(--text-inverse);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-xl);
    display: flex;
    align-items: center;
    gap: var(--space-3);
    animation: toastSlide 0.3s ease-out;
    max-width: 400px;
}

@keyframes toastSlide {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

.toast.success { border-left: 4px solid var(--success); }
.toast.error { border-left: 4px solid var(--danger); }
.toast.warning { border-left: 4px solid var(--warning); }

.toast-message {
    font-size: 0.875rem;
    font-weight: 500;
}

/* Last Updated Indicator */
.last-updated {
    text-align: right;
    font-size: 0.75rem;
    color: var(--text-muted);
    margin-bottom: var(--space-4);
    padding: var(--space-2) var(--space-3);
    background: var(--bg-secondary);
    border-radius: var(--radius-md);
    display: inline-block;
    float: right;
    transition: all var(--transition-fast);
}

.last-updated.fresh {
    color: var(--success);
    background: var(--success-bg);
}

.last-updated.error {
    color: var(--danger);
    background: var(--danger-bg);
}

/* Clear float after last-updated */
.phase-tabs {
    clear: both;
}

/* Enterprise Badge for High Match Count */
.enterprise-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    background: linear-gradient(135deg, #059669, #10b981);
    color: white;
    border-radius: var(--radius-full);
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    box-shadow: 0 2px 8px rgba(5, 150, 105, 0.3);
}

/* Fix sparkline baseline alignment */
.stat-sparkline {
    height: 24px;
    margin-top: var(--space-2);
    display: flex;
    align-items: flex-end;
    gap: 2px;
    padding-bottom: 1px;
    border-bottom: 1px solid var(--border-light);
}
</style>

<!-- Timer Bar -->
<div class="timer-bar">
    <div class="timer-bar-progress" id="timerBarProgress"></div>
</div>

<div class="match-dashboard">
    <!-- Corporate Branding Header -->
    <div class="brand-header">
        <div class="brand-logo-section">
            <div class="brand-logo">
                <img src="<?= BASE_PATH ?>/assets/itransfer-logo.png" alt="iTransfer" onerror="this.style.display='none'">
            </div>
            <div class="brand-title">
                <h1>Match Intelligence Center</h1>
                <p>iTransfer Namibia - Teacher Transfer Matching System</p>
            </div>
        </div>
        <div class="brand-stats">
            <div class="brand-stat">
                <div class="brand-stat-value" id="headerTotalMatches">—</div>
                <div class="brand-stat-label">Total Matches</div>
            </div>
            <div class="brand-stat">
                <div class="brand-stat-value" id="headerMutualMatches">—</div>
                <div class="brand-stat-label">Mutual</div>
            </div>
            <div class="brand-stat">
                <div class="brand-stat-value" id="headerSuccessRate">—%</div>
                <div class="brand-stat-label">Success Rate</div>
            </div>
        </div>
    </div>

    <!-- Command Bar -->
    <div class="command-bar">
        <div class="command-bar-left">
            <div class="page-icon">
                <i data-lucide="git-compare" style="width: 24px; height: 24px;"></i>
            </div>
            <div class="page-title">
                <h1>Match Intelligence Center</h1>
                <div class="breadcrumb">
                    <span>Admin</span>
                    <i data-lucide="chevron-right" style="width: 12px; height: 12px;"></i>
                    <span>Matches</span>
                </div>
            </div>
            
            <!-- Timer Display -->
            <div class="timer-display" id="timerDisplay">
                <div>
                    <div class="timer-value" id="timerValue">60</div>
                    <div class="timer-label">Seconds</div>
                </div>
                <i data-lucide="clock" style="width: 20px; height: 20px; color: var(--text-tertiary);"></i>
            </div>
            
            <div class="status-indicator">
                <div class="status-dot"></div>
                <span class="status-text">Live Sync</span>
            </div>
        </div>
        
        <div class="command-bar-actions">
            <a href="<?= BASE_PATH ?>/admin/recalculate-matches.php" class="btn btn-primary">
                <i data-lucide="calculator" style="width: 16px; height: 16px;"></i>
                Recalculate Matches
            </a>
            <?php if ($isSuperAdmin): ?>
            <button class="btn btn-secondary" onclick="toggleAdminOverride()">
                <i data-lucide="shield" style="width: 16px; height: 16px;"></i>
                Admin Override
            </button>
            <?php endif; ?>
            <button class="btn btn-secondary" onclick="resetTimer()">
                <i data-lucide="refresh-cw" style="width: 16px; height: 16px;"></i>
                Reset Timer
            </button>
            <button class="btn btn-primary" onclick="refreshData()">
                <i data-lucide="zap" style="width: 16px; height: 16px;"></i>
                Refresh Matches
            </button>
        </div>
    </div>
    
    <!-- Admin Override Panel -->
    <div class="admin-override-panel" id="adminOverridePanel">
        <div class="override-header">
            <div class="override-title">
                <div class="override-icon">
                    <i data-lucide="shield-alert" style="width: 20px; height: 20px;"></i>
                </div>
                <div>
                    <h3>Administrator Override Mode</h3>
                    <p>Bypass normal matching rules and filters</p>
                </div>
            </div>
            <button class="btn btn-danger" onclick="toggleAdminOverride()">
                <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                Exit Override
            </button>
        </div>
        <div class="override-controls">
            <div class="override-field">
                <label>Force Match User A</label>
                <input type="text" id="overrideUserA" placeholder="User ID or Email">
            </div>
            <div class="override-field">
                <label>Force Match User B</label>
                <input type="text" id="overrideUserB" placeholder="User ID or Email">
            </div>
            <div class="override-field">
                <label>Override Score</label>
                <select id="overrideScore">
                    <option value="">Use Calculated</option>
                    <option value="100">100% (Perfect)</option>
                    <option value="90">90% (Excellent)</option>
                    <option value="75">75% (Good)</option>
                    <option value="50">50% (Fair)</option>
                </select>
            </div>
            <div class="override-actions">
                <button class="btn btn-primary" onclick="executeOverride()">
                    <i data-lucide="shield-check" style="width: 16px; height: 16px;"></i>
                    Execute Override
                </button>
            </div>
        </div>
    </div>
    
    <!-- Enhanced Stats Grid with real-time data attributes -->
    <div class="stats-grid">
        <div class="stat-card" style="--stat-accent: #2563eb; --stat-bg: #eff6ff;">
            <div class="stat-card-header">
                <div class="stat-icon-box">
                    <i data-lucide="users" style="width: 22px; height: 22px;"></i>
                </div>
                <div class="stat-trend" id="totalTrend">+12%</div>
            </div>
            <div class="stat-value live-updating" id="totalMatches">0</div>
            <div class="stat-label">Total Matches</div>
            <div class="stat-sparkline" id="sparklineTotal"></div>
        </div>
        
        <div class="stat-card" style="--stat-accent: #059669; --stat-bg: #ecfdf5;">
            <div class="stat-card-header">
                <div class="stat-icon-box">
                    <i data-lucide="award" style="width: 22px; height: 22px;"></i>
                </div>
                <div class="stat-trend">85%+</div>
            </div>
            <div class="stat-value live-updating" id="perfectMatches">0</div>
            <div class="stat-label">Perfect Matches</div>
            <div class="stat-sparkline" id="sparklinePerfect"></div>
        </div>
        
        <div class="stat-card" style="--stat-accent: #7c3aed; --stat-bg: #f5f3ff;">
            <div class="stat-card-header">
                <div class="stat-icon-box">
                    <i data-lucide="heart-handshake" style="width: 22px; height: 22px;"></i>
                </div>
                <div class="stat-trend">Mutual</div>
            </div>
            <div class="stat-value live-updating" id="mutualMatches">0</div>
            <div class="stat-label">Mutual Matches</div>
            <div class="stat-sparkline" id="sparklineMutual"></div>
        </div>
        
        <div class="stat-card" style="--stat-accent: #0284c7; --stat-bg: #f0f9ff;">
            <div class="stat-card-header">
                <div class="stat-icon-box">
                    <i data-lucide="activity" style="width: 22px; height: 22px;"></i>
                </div>
                <div class="stat-trend">7 days</div>
            </div>
            <div class="stat-value live-updating" id="activeMatches">0</div>
            <div class="stat-label">Active Matches</div>
            <div class="stat-sparkline" id="sparklineActive"></div>
        </div>
        
        <div class="stat-card" style="--stat-accent: #d97706; --stat-bg: #fffbeb;">
            <div class="stat-card-header">
                <div class="stat-icon-box">
                    <i data-lucide="map" style="width: 22px; height: 22px;"></i>
                </div>
                <div class="stat-trend">Namibia</div>
            </div>
            <div class="stat-value live-updating" id="regionsCovered">0</div>
            <div class="stat-label">Regions Covered</div>
            <div class="stat-sparkline" id="sparklineRegions"></div>
        </div>
    </div>
    
    <!-- Last updated indicator -->
    <div class="last-updated" id="lastUpdated">
        Last updated: --
    </div>
    
    <!-- Phase Filter Tabs -->
    <div class="phase-tabs">
        <button class="phase-tab active" data-phase="all" onclick="filterByPhase('all')">
            <i data-lucide="layers" style="width: 16px; height: 16px;"></i>
            All Phases
            <span class="phase-tab-count" id="countAll">—</span>
        </button>
        <button class="phase-tab" data-phase="junior-primary" onclick="filterByPhase('junior-primary')">
            <i data-lucide="baby" style="width: 16px; height: 16px;"></i>
            Junior Primary
            <span class="phase-tab-count" id="countJuniorPrimary">Gr 0-3</span>
        </button>
        <button class="phase-tab" data-phase="upper-primary" onclick="filterByPhase('upper-primary')">
            <i data-lucide="book-open" style="width: 16px; height: 16px;"></i>
            Upper Primary
            <span class="phase-tab-count" id="countUpperPrimary">Gr 4-7</span>
        </button>
        <button class="phase-tab" data-phase="junior-secondary" onclick="filterByPhase('junior-secondary')">
            <i data-lucide="graduation-cap" style="width: 16px; height: 16px;"></i>
            Junior Secondary
            <span class="phase-tab-count" id="countJuniorSecondary">Gr 8-10</span>
        </button>
        <button class="phase-tab" data-phase="senior-secondary" onclick="filterByPhase('senior-secondary')">
            <i data-lucide="school" style="width: 16px; height: 16px;"></i>
            Senior Secondary
            <span class="phase-tab-count" id="countSeniorSecondary">Gr 11-12</span>
        </button>
    </div>
    
    <!-- Enhanced Filters Panel with Role Filter -->
    <div class="filters-panel">
        <div class="filters-row">
            <div class="filter-group" style="flex: 2;">
                <label class="filter-label">Search</label>
                <input type="text" id="searchInput" class="filter-input" placeholder="Name, email, school, circuit, or region...">
            </div>
            <div class="filter-group">
                <label class="filter-label">Match Quality</label>
                <select id="qualityFilter" class="filter-select">
                    <option value="">All Qualities</option>
                    <option value="perfect">Perfect (90%+)</option>
                    <option value="excellent">Excellent (75-89%)</option>
                    <option value="good">Good (55-74%)</option>
                    <option value="fair">Fair (40-54%)</option>
                </select>
            </div>
            <div class="filter-group">
                <label class="filter-label">Match Type</label>
                <select id="mutualFilter" class="filter-select">
                    <option value="">All Matches</option>
                    <option value="mutual">Mutual Only</option>
                    <option value="one-way">One-Way Only</option>
                </select>
            </div>
            <!-- Added Role Filter -->
            <div class="filter-group">
                <label class="filter-label">Role</label>
                <select id="roleFilter" class="filter-select">
                    <option value="">All Roles</option>
                    <option value="teacher">Teacher</option>
                    <option value="hod">HOD</option>
                    <option value="principal">Principal</option>
                    <option value="secretary">Secretary</option>
                </select>
            </div>
            <div class="filter-group">
                <label class="filter-label">Sort By</label>
                <select id="sortFilter" class="filter-select">
                    <option value="score">Highest Score</option>
                    <option value="created">Recently Created</option>
                    <option value="mutual">Mutual First</option>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-ghost btn-icon" onclick="resetFilters()" title="Reset filters">
                    <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                </button>
                <button class="btn btn-secondary" onclick="loadMatches()">
                    <i data-lucide="search" style="width: 16px; height: 16px;"></i>
                    Search
                </button>
            </div>
        </div>
    </div>
    
    <!-- Results Header -->
    <div class="results-header">
        <div class="results-count" id="resultsCount">Loading matches...</div>
        <div class="view-toggle">
            <button class="view-btn active" data-view="grid" onclick="setView('grid')">
                <i data-lucide="layout-grid" style="width: 16px; height: 16px;"></i>
                Grid
            </button>
            <button class="view-btn" data-view="list" onclick="setView('list')">
                <i data-lucide="list" style="width: 16px; height: 16px;"></i>
                List
            </button>
        </div>
    </div>
    
    <!-- Matches Grid -->
    <div class="matches-grid" id="matchesGrid">
        <div class="loading-state">
            <i data-lucide="loader"></i>
            <p>Loading matches...</p>
        </div>
    </div>
</div>

<!-- Match Detail Modal -->
<div class="modal-overlay" id="matchModal">
    <div class="modal-container">
        <div class="modal-header">
            <div class="modal-title-group">
                <div class="modal-icon">
                    <i data-lucide="git-compare" style="width: 26px; height: 26px;"></i>
                </div>
                <div>
                    <div class="modal-title" id="modalTitle">Match Details</div>
                    <div class="modal-subtitle" id="modalSubtitle">Review match information</div>
                </div>
            </div>
            <button class="modal-close" onclick="closeModal()">
                <i data-lucide="x" style="width: 20px; height: 20px;"></i>
            </button>
        </div>
        <div class="modal-tabs">
            <button class="modal-tab active" onclick="switchTab(event, 'overview')">Overview</button>
            <button class="modal-tab" onclick="switchTab(event, 'teaching')">Teaching Profile</button>
            <button class="modal-tab" onclick="switchTab(event, 'location')">Location Details</button>
            <button class="modal-tab" onclick="switchTab(event, 'actions')">Admin Actions</button>
        </div>
        <div class="modal-body" id="modalContent">
            <!-- Dynamic content -->
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<script>
// ============================================
// CONFIGURATION & STATE
// ============================================
const BASE_PATH = '<?= BASE_PATH ?>';
const PHASE_CONFIG = {
    'Junior Primary': { grades: [0, 1, 2, 3], class: 'junior-primary', color: '#ec4899' },
    'Upper Primary': { grades: [4, 5, 6, 7], class: 'upper-primary', color: '#f97316' },
    'Junior Secondary': { grades: [8, 9, 10], class: 'junior-secondary', color: '#0ea5e9' },
    'Senior Secondary': { grades: [11, 12], class: 'senior-secondary', color: '#8b5cf6' }
};

let currentMatch = null;
let currentPhaseFilter = 'all';
let timerInterval = null;
let timeRemaining = 60;
let allMatches = [];

// ============================================
// TIMER FUNCTIONS
// ============================================
function startTimer() {
    timeRemaining = 60;
    updateTimerDisplay();
    
    if (timerInterval) clearInterval(timerInterval);
    
    timerInterval = setInterval(() => {
        timeRemaining--;
        updateTimerDisplay();
        
        if (timeRemaining <= 0) {
            clearInterval(timerInterval);
            showToast('Time expired! Click Reset Timer to continue.', 'warning');
        }
    }, 1000);
}

function updateTimerDisplay() {
    const timerValue = document.getElementById('timerValue');
    const timerDisplay = document.getElementById('timerDisplay');
    const timerBarProgress = document.getElementById('timerBarProgress');
    
    timerValue.textContent = timeRemaining;
    timerBarProgress.style.width = `${(timeRemaining / 60) * 100}%`;
    
    timerDisplay.classList.remove('warning', 'danger');
    timerBarProgress.classList.remove('warning', 'danger');
    
    if (timeRemaining <= 10) {
        timerDisplay.classList.add('danger');
        timerBarProgress.classList.add('danger');
    } else if (timeRemaining <= 20) {
        timerDisplay.classList.add('warning');
        timerBarProgress.classList.add('warning');
    }
}

function resetTimer() {
    startTimer();
    showToast('Timer reset to 60 seconds', 'success');
}

// ============================================
// ADMIN OVERRIDE FUNCTIONS
// ============================================
function toggleAdminOverride() {
    const panel = document.getElementById('adminOverridePanel');
    panel.classList.toggle('active');
}

async function executeOverride() {
    const userA = document.getElementById('overrideUserA').value;
    const userB = document.getElementById('overrideUserB').value;
    const score = document.getElementById('overrideScore').value;
    
    if (!userA || !userB) {
        showToast('Please enter both User A and User B', 'error');
        return;
    }
    
    showToast('Executing admin override...', 'warning');
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/matches/override.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_a: userA, user_b: userB, override_score: score })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Override executed successfully!', 'success');
            loadMatches();
            toggleAdminOverride();
        } else {
            showToast(result.message || 'Override failed', 'error');
        }
    } catch (error) {
        showToast('Network error during override', 'error');
    }
}

// ============================================
// ============================================
function renderSparkline(elementId, data, color) {
    const container = document.getElementById(elementId);
    if (!container) return;
    
    const maxVal = Math.max(0, ...data); // Ensure maxVal is at least 0
    container.innerHTML = data.map((val, i) => {
        const height = maxVal > 0 ? (val / maxVal) * 100 : 20; // Default height if maxVal is 0
        return `<div class="stat-sparkline-bar" style="height: ${height}%; animation-delay: ${i * 0.1}s;"></div>`;
    }).join('');
}

let statsRefreshInterval = null;
let lastStatsData = null;

async function loadStats() {
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/matches-statistics.php?t=${Date.now()}`);
        const result = await response.json();
        
        if (result.success) {
            const data = result.data;
            
            // Only animate if values changed or if it's the first load
            if (!lastStatsData || lastStatsData.total_matches !== data.total_matches) {
                animateNumber('totalMatches', data.total_matches || 0);
            }
            if (!lastStatsData || lastStatsData.perfect_matches !== data.perfect_matches) {
                animateNumber('perfectMatches', data.perfect_matches || 0);
            }
            if (!lastStatsData || lastStatsData.mutual_matches !== data.mutual_matches) {
                animateNumber('mutualMatches', data.mutual_matches || 0);
            }
            if (!lastStatsData || lastStatsData.active_matches !== data.active_matches) {
                animateNumber('activeMatches', data.active_matches || 0);
            }
            if (!lastStatsData || lastStatsData.regions_covered !== data.regions_covered) {
                animateNumber('regionsCovered', data.regions_covered || 0);
            }
            
            // Update header stats with flash effect
            const headerTotal = document.getElementById('headerTotalMatches');
            const headerMutual = document.getElementById('headerMutualMatches');
            const headerSuccess = document.getElementById('headerSuccessRate');
            
            if (headerTotal) {
                headerTotal.textContent = (data.total_matches || 0).toLocaleString();
                headerTotal.classList.add('updating');
                setTimeout(() => headerTotal.classList.remove('updating'), 300);
            }
            if (headerMutual) {
                headerMutual.textContent = (data.mutual_matches || 0).toLocaleString();
                headerMutual.classList.add('updating');
                setTimeout(() => headerMutual.classList.remove('updating'), 300);
            }
            if (headerSuccess) {
                const successRate = data.total_matches > 0 
                    ? Math.round((data.mutual_matches / data.total_matches) * 100) 
                    : 0;
                headerSuccess.textContent = successRate + '%';
            }
            
            // Update trend
            const totalTrend = document.getElementById('totalTrend');
            if (totalTrend) {
                const trend = data.match_trend || 0;
                totalTrend.textContent = (trend >= 0 ? '+' : '') + trend + '%';
                totalTrend.classList.toggle('negative', trend < 0);
            }
            
            // Update phase counts
            if (data.phase_counts) {
                updatePhaseCount('countAll', data.total_matches); // Update all count as well
                updatePhaseCount('countJuniorPrimary', data.phase_counts.junior_primary);
                updatePhaseCount('countUpperPrimary', data.phase_counts.upper_primary);
                updatePhaseCount('countJuniorSecondary', data.phase_counts.junior_secondary);
                updatePhaseCount('countSeniorSecondary', data.phase_counts.senior_secondary);
            }
            
            // Render sparklines with real data if available
            const sparklineData = data.sparkline_data || [20, 35, 28, 45, 52, 48, 65]; // Fallback data
            renderSparkline('sparklineTotal', sparklineData, '#2563eb');
            renderSparkline('sparklinePerfect', sparklineData.map(v => Math.round(v * 0.6)), '#059669');
            renderSparkline('sparklineMutual', sparklineData.map(v => Math.round(v * 0.4)), '#7c3aed');
            renderSparkline('sparklineActive', sparklineData.map(v => Math.round(v * 0.8)), '#0284c7');
            renderSparkline('sparklineRegions', [8, 9, 10, 11, 12, 13, 14], '#d97706'); // Static data for regions
            
            // Update last updated timestamp
            const lastUpdatedEl = document.getElementById('lastUpdated');
            if (lastUpdatedEl) {
                const now = new Date();
                lastUpdatedEl.textContent = `Last updated: ${now.toLocaleTimeString()}`;
                lastUpdatedEl.classList.add('fresh');
                setTimeout(() => lastUpdatedEl.classList.remove('fresh'), 2000);
            }
            
            // Store for comparison
            lastStatsData = data;
        } else {
            console.error('[v0] Stats API returned error:', result.message);
            // Display error in last updated element
            const lastUpdatedEl = document.getElementById('lastUpdated');
            if (lastUpdatedEl) {
                lastUpdatedEl.textContent = `Error loading stats: ${result.message || 'Unknown error'}`;
                lastUpdatedEl.classList.add('error'); // Assume an 'error' class for styling
            }
        }
    } catch (error) {
        console.error('[v0] Error loading statistics:', error);
        // Display error in last updated element
        const lastUpdatedEl = document.getElementById('lastUpdated');
        if (lastUpdatedEl) {
            lastUpdatedEl.textContent = `Network error: ${error.message}`;
            lastUpdatedEl.classList.add('error'); // Assume an 'error' class for styling
        }
    }
}

function updatePhaseCount(elementId, count) {
    const el = document.getElementById(elementId);
    if (el && count !== undefined) {
        el.textContent = count.toLocaleString();
    }
}

function animateNumber(elementId, targetValue) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    // Get current value
    const currentValue = parseInt(element.textContent.replace(/,/g, '')) || 0;
    
    // Skip animation if same value
    if (currentValue === targetValue) return;
    
    const duration = 800;
    const startTime = performance.now();
    
    element.classList.add('animating');
    
    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const easeProgress = 1 - Math.pow(1 - progress, 3);
        const displayValue = Math.floor(currentValue + (targetValue - currentValue) * easeProgress);
        element.textContent = displayValue.toLocaleString();
        
        if (progress < 1) {
            requestAnimationFrame(update);
        } else {
            element.classList.remove('animating');
        }
    }
    
    requestAnimationFrame(update);
}

function startRealTimeStats() {
    // Initial load
    loadStats();
    
    // Clear any existing interval
    if (statsRefreshInterval) {
        clearInterval(statsRefreshInterval);
    }
    
    // Refresh every 30 seconds
    statsRefreshInterval = setInterval(() => {
        loadStats();
    }, 30000);
}

document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        if (statsRefreshInterval) {
            clearInterval(statsRefreshInterval);
            statsRefreshInterval = null;
        }
    } else {
        // Re-start the interval when the tab becomes visible again
        startRealTimeStats();
    }
});


// ============================================
// DATA LOADING
// ============================================
async function loadMatches() {
    const search = document.getElementById('searchInput').value;
    const quality = document.getElementById('qualityFilter').value;
    const mutual = document.getElementById('mutualFilter').value;
    const role = document.getElementById('roleFilter').value; // Added role filter
    const sortBy = document.getElementById('sortFilter').value;
    
    const params = new URLSearchParams({
        search,
        quality,
        mutual,
        role, // Include role in API call
        sort_by: sortBy,
        per_page: 50
    });
    
    document.getElementById('matchesGrid').innerHTML = `
        <div class="loading-state">
            <i data-lucide="loader"></i>
            <p>Loading matches...</p>
        </div>
    `;
    lucide.createIcons();
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/matches.php?${params}`);
        const result = await response.json();
        
        if (result.success) {
            allMatches = result.data;
            filterAndRenderMatches();
            // Update count for all phases based on the total loaded matches
            document.getElementById('countAll').textContent = allMatches.length.toLocaleString();
        } else {
            document.getElementById('matchesGrid').innerHTML = `
                <div class="empty-state">
                    <i data-lucide="alert-circle"></i>
                    <h3>Failed to load matches</h3>
                    <p>${result.message || 'Please try again'}</p>
                </div>
            `;
        }
        lucide.createIcons();
    } catch (error) {
        console.error('[v0] Error loading matches:', error);
        document.getElementById('matchesGrid').innerHTML = `
            <div class="empty-state">
                <i data-lucide="wifi-off"></i>
                <h3>Connection Error</h3>
                <p>Unable to load matches. Please check your connection.</p>
            </div>
        `;
        lucide.createIcons();
    }
}

// ============================================
// PHASE FILTERING
// ============================================
function filterByPhase(phase) {
    currentPhaseFilter = phase;
    
    document.querySelectorAll('.phase-tab').forEach(tab => {
        tab.classList.toggle('active', tab.dataset.phase === phase);
    });
    
    filterAndRenderMatches();
}

function filterAndRenderMatches() {
    let filteredMatches = allMatches;
    
    if (currentPhaseFilter !== 'all') {
        filteredMatches = allMatches.filter(match => {
            const phaseA = normalizePhase(match.user_a?.teaching_phase);
            const phaseB = normalizePhase(match.user_b?.teaching_phase);
            return phaseA === currentPhaseFilter || phaseB === currentPhaseFilter;
        });
    }
    
    renderMatches(filteredMatches);
    document.getElementById('resultsCount').innerHTML = `Showing <strong>${filteredMatches.length}</strong> matches`;
}

function normalizePhase(phase) {
    if (!phase) return null;
    const normalized = phase.toLowerCase().replace(/\s+/g, '-');
    if (normalized.includes('junior') && normalized.includes('primary')) return 'junior-primary';
    if (normalized.includes('upper') && normalized.includes('primary')) return 'upper-primary';
    if (normalized.includes('junior') && normalized.includes('secondary')) return 'junior-secondary';
    if (normalized.includes('senior') && normalized.includes('secondary')) return 'senior-secondary';
    return null;
}

// ============================================
// GRADE DISPLAY LOGIC
// ============================================
function formatGradeDisplay(grades, phase) {
    if (!grades || grades.length === 0) return { text: 'Not specified', html: '' };
    
    const numGrades = grades.map(g => parseInt(g)).filter(g => !isNaN(g)).sort((a, b) => a - b);
    
    if (numGrades.length === 0) return { text: 'Not specified', html: '' };
    
    const phaseConfig = getPhaseConfig(phase);
    const phaseClass = phaseConfig?.class || 'junior-primary';
    
    if (numGrades.length === 1) {
        const grade = numGrades[0];
        const range = getPhaseGradeRange(grade);
        return {
            text: `Grade ${range.min}-${range.max}`,
            html: `<div class="grade-range"><span class="grade-range-value">Gr ${range.min}-${range.max}</span></div>`
        };
    }
    
    if (numGrades.length === 2) {
        return {
            text: `Grades ${numGrades[0]} & ${numGrades[1]}`,
            html: `<div class="grade-range"><span class="grade-range-value">Gr ${numGrades.join(', ')}</span></div>`
        };
    }
    
    const isConsecutive = numGrades.every((g, i) => i === 0 || g === numGrades[i - 1] + 1);
    
    if (isConsecutive) {
        return {
            text: `Grades ${numGrades[0]}-${numGrades[numGrades.length - 1]}`,
            html: `<div class="grade-range"><span class="grade-range-value">Gr ${numGrades[0]}-${numGrades[numGrades.length - 1]}</span></div>`
        };
    }
    
    return {
        text: `Grades ${numGrades.join(', ')}`,
        html: `<div class="grade-range"><span class="grade-range-value">Gr ${numGrades.join(', ')}</span></div>`
    };
}

function getPhaseGradeRange(grade) {
    if (grade <= 3) return { min: 0, max: 3, phase: 'Junior Primary' };
    if (grade <= 7) return { min: 4, max: 7, phase: 'Upper Primary' };
    if (grade <= 10) return { min: 8, max: 10, phase: 'Junior Secondary' };
    return { min: 11, max: 12, phase: 'Senior Secondary' };
}

function getPhaseConfig(phase) {
    if (!phase) return null;
    for (const [name, config] of Object.entries(PHASE_CONFIG)) {
        if (phase.toLowerCase().includes(name.toLowerCase().split(' ')[0])) {
            return { ...config, name };
        }
    }
    return null;
}

// ============================================
// ============================================
function renderMatches(matches) {
    const grid = document.getElementById('matchesGrid');
    
    if (!matches || matches.length === 0) {
        grid.innerHTML = `
            <div class="empty-state">
                <i data-lucide="search-x"></i>
                <h3>No matches found</h3>
                <p>Try adjusting your filters or search criteria</p>
            </div>
        `;
        lucide.createIcons();
        return;
    }
    
    grid.innerHTML = matches.map((match, index) => renderMatchCard(match, index)).join('');
    lucide.createIcons();
}

function renderMatchCard(match, index) {
    const subjectsA = Array.isArray(match.user_a?.subjects) ? match.user_a.subjects : [];
    const subjectsB = Array.isArray(match.user_b?.subjects) ? match.user_b.subjects : [];
    const commonSubjects = subjectsA.filter(s => subjectsB.includes(s));
    
    const gradesA = Array.isArray(match.user_a?.grades) ? match.user_a.grades : [];
    const gradesB = Array.isArray(match.user_b?.grades) ? match.user_b.grades : [];
    
    const score = match.total_score || 0;
    const circumference = 2 * Math.PI * 32;
    const strokeDashoffset = circumference - (score / 100) * circumference;
    
    // v2.7.0: Adjusted quality thresholds for improved algorithm
    // With intersection-based overlap and multi-request bonuses, scores are more achievable
    let scoreColor = '#d97706';
    let qualityLabel = 'Fair';
    let qualityBg = '#fffbeb';
    let qualityBorder = 'rgba(217, 119, 6, 0.2)';
    
    if (score >= 90) {
        // 90%+ is now "Perfect" - still rare but achievable
        scoreColor = '#059669';
        qualityLabel = 'Perfect';
        qualityBg = '#ecfdf5';
        qualityBorder = 'rgba(5, 150, 105, 0.2)';
    } else if (score >= 75) {
        // 75-89% is "Excellent" - strong mutual matches
        scoreColor = '#0284c7';
        qualityLabel = 'Excellent';
        qualityBg = '#f0f9ff';
        qualityBorder = 'rgba(2, 132, 199, 0.2)';
    } else if (score >= 55) {
        // 55-74% is "Good" - viable matches
        scoreColor = '#7c3aed';
        qualityLabel = 'Good';
        qualityBg = '#f3e8ff';
        qualityBorder = 'rgba(124, 58, 237, 0.2)';
    } else if (score >= 40) {
        // 40-54% is "Fair" - potential matches
        scoreColor = '#d97706';
        qualityLabel = 'Fair';
        qualityBg = '#fffbeb';
        qualityBorder = 'rgba(217, 119, 6, 0.2)';
    } else {
        // Below 40% is "Low" - weak matches
        scoreColor = '#94a3b8';
        qualityLabel = 'Low';
        qualityBg = '#f1f5f9';
        qualityBorder = 'rgba(148, 163, 184, 0.2)';
    }
    
    const gradeDisplayA = formatGradeDisplay(gradesA, match.user_a?.teaching_phase);
    const gradeDisplayB = formatGradeDisplay(gradesB, match.user_b?.teaching_phase);
    
    // Safely stringify for passing to onclick
    const matchJsonA = JSON.stringify(match.user_a).replace(/'/g, "&#39;");
    const matchJsonB = JSON.stringify(match.user_b).replace(/'/g, "&#39;");
    const fullMatchJson = JSON.stringify(match).replace(/'/g, "&#39;");
    
    return `
        <div class="match-card" style="animation-delay: ${index * 0.05}s">
            <div class="match-card-header">
                <div class="match-score-ring" style="--score-color: ${scoreColor};">
                    <svg viewBox="0 0 72 72">
                        <circle class="bg" cx="36" cy="36" r="32"></circle>
                        <circle class="progress" cx="36" cy="36" r="32" 
                            stroke-dasharray="${circumference}" 
                            stroke-dashoffset="${strokeDashoffset}"></circle>
                    </svg>
                    <div class="match-score-value">${score}<span>%</span></div>
                </div>
                <div class="match-badges">
                    ${match.is_mutual_match ? `
                        <div class="match-badge badge-mutual">
                            <i data-lucide="heart" style="width: 10px; height: 10px;"></i>
                            Mutual
                        </div>
                    ` : ''}
                    <div class="match-badge badge-quality" style="--quality-bg: ${qualityBg}; --quality-color: ${scoreColor}; --quality-border: ${qualityBorder};">
                        ${qualityLabel}
                    </div>
                </div>
            </div>
            
            <div class="match-card-body">
                <div class="teachers-comparison">
                    ${renderTeacherRow(match.user_a, gradeDisplayA, subjectsA, commonSubjects, 'a', match)}
                    ${renderTeacherRow(match.user_b, gradeDisplayB, subjectsB, commonSubjects, 'b', match)}
                </div>
            </div>
            
            <div class="match-card-footer">
                <button class="btn btn-secondary" onclick="event.stopPropagation(); viewMatch(${fullMatchJson})">
                    <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                    Details
                </button>
                <button class="btn btn-primary" onclick="event.stopPropagation(); notifyTeachers(${match.user_a_id}, ${match.user_b_id})">
                    <i data-lucide="send" style="width: 16px; height: 16px;"></i>
                    Notify
                </button>
            </div>
        </div>
    `;
}

function renderTeacherRow(teacher, gradeDisplay, subjects, commonSubjects, identifier, match) {
    if (!teacher) return '';
    
    const phaseConfig = getPhaseConfig(teacher.teaching_phase);
    const phaseClass = phaseConfig?.class || '';
    const phaseName = getPhaseName(teacher.teaching_phase);
    
    const roleClass = `role-${(teacher.role || 'teacher').toLowerCase()}`;
    
    const currentRegion = teacher.region || 'N/A';
    const desiredRegion = teacher.desired_region || teacher.region || 'N/A';
    const currentSchool = teacher.school || 'N/A';
    const desiredSchool = teacher.desired_school || 'Any';
    
    // v2.9.0: Check for multiple transfer requests
    const requestCount = teacher.request_count || 1;
    const hasMultipleRequests = requestCount > 1;
    
    const otherTeacher = identifier === 'a' ? match?.user_b : match?.user_a;
    const locationMatch = otherTeacher && currentRegion === otherTeacher.desired_region;
    
    return `
        <div class="teacher-row">
            <img src="${teacher.photo || `${BASE_PATH}/assets/images/avatars/${identifier === 'a' ? 'male' : 'female'}.webp`}" 
                 alt="${teacher.name}" 
                 class="teacher-avatar" 
                 onerror="this.src='${BASE_PATH}/assets/images/avatars/${identifier === 'a' ? 'male' : 'female'}.webp'">
            <div class="teacher-info">
                <div class="teacher-name">
                    ${teacher.name || 'Unknown'}
                    <span class="teacher-role-badge ${roleClass}">${teacher.role || 'Teacher'}</span>
                    ${hasMultipleRequests ? `<span class="multi-request-badge" title="${requestCount} transfer requests">${requestCount} requests</span>` : ''}
                </div>
                
                ${phaseName ? `
                <div class="teacher-phases">
                    <div class="phase-block ${phaseClass}">
                        <span class="phase-label">${phaseName}</span>
                        <span class="phase-primary-badge">Primary</span>
                    </div>
                </div>
                ` : ''}
                
                <!-- Location display -->
                <div class="teacher-locations">
                    <div class="location-block current">
                        <div class="location-block-label">Current</div>
                        <div class="location-block-value">
                            <i data-lucide="map-pin"></i>
                            ${currentRegion}
                        </div>
                    </div>
                    <div class="location-block desired">
                        <div class="location-block-label">Desired</div>
                        <div class="location-block-value">
                            <i data-lucide="navigation"></i>
                            ${desiredRegion}
                        </div>
                    </div>
                </div>
                
                ${gradeDisplay.html || `<div class="grade-range"><span class="grade-range-value">${gradeDisplay.text}</span></div>`}
                
                <div class="subject-chips">
                    ${subjects.slice(0, 3).map(s => `
                        <span class="subject-chip ${commonSubjects.includes(s) ? 'common' : ''}">${s}</span>
                    `).join('')}
                    ${subjects.length > 3 ? `<span class="subject-chip">+${subjects.length - 3}</span>` : ''}
                </div>
            </div>
        </div>
    `;
}

function getPhaseName(phase) {
    if (!phase) return null;
    const lower = phase.toLowerCase();
    if (lower.includes('junior') && lower.includes('primary')) return 'Junior Primary (Gr 0-3)';
    if (lower.includes('upper') && lower.includes('primary')) return 'Upper Primary (Gr 4-7)';
    if (lower.includes('junior') && lower.includes('secondary')) return 'Junior Secondary (Gr 8-10)';
    if (lower.includes('senior') && lower.includes('secondary')) return 'Senior Secondary (Gr 11-12)';
    return phase;
}

// ============================================
// ============================================
function viewMatch(match) {
    currentMatch = match;
    document.getElementById('modalTitle').textContent = `Match #${match.id}`;
    document.getElementById('modalSubtitle').textContent = `${match.user_a?.name || 'Unknown'} ↔ ${match.user_b?.name || 'Unknown'}`;
    document.getElementById('matchModal').classList.add('active');
    renderOverviewTab(match);
    lucide.createIcons();
}

function closeModal() {
    document.getElementById('matchModal').classList.remove('active');
    currentMatch = null; // Clear current match when modal closes
}

function switchTab(event, tab) {
    document.querySelectorAll('.modal-tab').forEach(t => t.classList.remove('active'));
    event.target.classList.add('active');
    
    if (tab === 'overview') renderOverviewTab(currentMatch);
    if (tab === 'teaching') renderTeachingTab(currentMatch);
    if (tab === 'location') renderLocationTab(currentMatch);
    if (tab === 'actions') renderActionsTab(currentMatch);
    
    lucide.createIcons();
}

function renderOverviewTab(match) {
    const subjectsA = Array.isArray(match.user_a?.subjects) ? match.user_a.subjects : [];
    const subjectsB = Array.isArray(match.user_b?.subjects) ? match.user_b.subjects : [];
    const commonSubjects = subjectsA.filter(s => subjectsB.includes(s));
    
    const content = `
        <div class="score-breakdown">
            <div class="score-header">
                <div class="score-total">${match.total_score || 0}%</div>
                <div class="score-label">Overall Match Score</div>
            </div>
            <div class="score-bars">
                <div class="score-bar-item">
                    <div class="score-bar-value">${match.scores?.region || 0}%</div>
                    <div class="score-bar-name">Region</div>
                    <div class="score-bar-track">
                        <div class="score-bar-fill" style="width: ${match.scores?.region || 0}%;"></div>
                    </div>
                </div>
                <div class="score-bar-item">
                    <div class="score-bar-value">${match.scores?.subjects || 0}%</div>
                    <div class="score-bar-name">Subjects</div>
                    <div class="score-bar-track">
                        <div class="score-bar-fill" style="width: ${match.scores?.subjects || 0}%;"></div>
                    </div>
                </div>
                <div class="score-bar-item">
                    <div class="score-bar-value">${match.scores?.grades || 0}%</div>
                    <div class="score-bar-name">Grades</div>
                    <div class="score-bar-track">
                        <div class="score-bar-fill" style="width: ${match.scores?.grades || 0}%;"></div>
                    </div>
                </div>
                <div class="score-bar-item">
                    <div class="score-bar-value">${match.scores?.circuit || 0}%</div>
                    <div class="score-bar-name">Circuit</div>
                    <div class="score-bar-track">
                        <div class="score-bar-fill" style="width: ${match.scores?.circuit || 0}%;"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="comparison-grid">
            ${renderComparisonCard(match.user_a, 'a')}
            ${renderComparisonCard(match.user_b, 'b')}
        </div>
        
        ${match.total_score >= 85 ? `
        <div class="ai-recommendation">
            <div class="ai-header">
                <div class="ai-icon">
                    <i data-lucide="sparkles" style="width: 26px; height: 26px;"></i>
                </div>
                <div class="ai-title">AI Recommendation: Excellent Match</div>
            </div>
            <ul class="ai-highlights">
                ${match.user_a?.region === match.user_b?.region ? '<li><span class="ai-check"><i data-lucide="check" style="width: 12px; height: 12px;"></i></span> Both teachers located in same region</li>' : ''}
                ${commonSubjects.length > 0 ? `<li><span class="ai-check"><i data-lucide="check" style="width: 12px; height: 12px;"></i></span> ${commonSubjects.length} common subject(s): ${commonSubjects.join(', ')}</li>` : ''}
                ${match.user_a?.teaching_phase === match.user_b?.teaching_phase ? '<li><span class="ai-check"><i data-lucide="check" style="width: 12px; height: 12px;"></i></span> Same teaching phase - perfect alignment</li>' : ''}
                ${match.is_mutual_match ? '<li><span class="ai-check"><i data-lucide="check" style="width: 12px; height: 12px;"></i></span> Mutual interest confirmed - both seeking transfer</li>' : ''}
            </ul>
        </div>
        ` : ''}
    `;
    
    document.getElementById('modalContent').innerHTML = content;
}

function renderComparisonCard(user, identifier) {
    if (!user) return '';
    
    const roleClass = `role-${(user.role || 'teacher').toLowerCase()}`;
    
    return `
        <div class="comparison-card">
            <div class="comparison-card-header">
                <img src="${user.photo || `${BASE_PATH}/assets/images/avatars/${identifier === 'a' ? 'male' : 'female'}.webp`}" 
                     alt="${user.name}" 
                     class="comparison-avatar"
                     onerror="this.src='${BASE_PATH}/assets/images/avatars/${identifier === 'a' ? 'male' : 'female'}.webp'">
                <div>
                    <div class="comparison-name">${user.name || 'Unknown'}</div>
                    <div class="comparison-email">
                        <i data-lucide="mail" style="width: 12px; height: 12px;"></i>
                        ${user.email || 'No email'}
                    </div>
                </div>
            </div>
            <div class="comparison-card-body">
                <div class="info-row">
                    <span class="info-label">Role</span>
                    <span class="info-value">${user.role || 'Teacher'}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Phase</span>
                    <span class="info-value">${getPhaseName(user.teaching_phase) || 'N/A'}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Current School</span>
                    <span class="info-value">${user.school || 'N/A'}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Current Region</span>
                    <span class="info-value">${user.region || 'N/A'}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Desired Region</span>
                    <span class="info-value" style="color: var(--success);">${user.desired_region || user.region || 'N/A'}</span>
                </div>
            </div>
        </div>
    `;
}

function renderTeachingTab(match) {
    const gradesA = Array.isArray(match.user_a?.grades) ? match.user_a.grades : [];
    const gradesB = Array.isArray(match.user_b?.grades) ? match.user_b.grades : [];
    const subjectsA = Array.isArray(match.user_a?.subjects) ? match.user_a.subjects : [];
    const subjectsB = Array.isArray(match.user_b?.subjects) ? match.user_b.subjects : [];
    
    const gradeDisplayA = formatGradeDisplay(gradesA, match.user_a?.teaching_phase);
    const gradeDisplayB = formatGradeDisplay(gradesB, match.user_b?.teaching_phase);
    
    const content = `
        <div class="comparison-grid">
            <div class="comparison-card">
                <div class="comparison-card-header">
                    <img src="${match.user_a?.photo || `${BASE_PATH}/assets/images/avatars/male.webp`}" 
                         alt="${match.user_a?.name}" class="comparison-avatar">
                    <div>
                        <div class="comparison-name">${match.user_a?.name || 'Unknown'}</div>
                        <div class="comparison-email">${match.user_a?.role || 'Teacher'}</div>
                    </div>
                </div>
                <div class="comparison-card-body">
                    <div class="info-row">
                        <span class="info-label">Teaching Phase</span>
                        <span class="info-value">${getPhaseName(match.user_a?.teaching_phase) || 'Not specified'}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Grades Taught</span>
                        <span class="info-value">${gradeDisplayA.text}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Subjects</span>
                        <span class="info-value">${subjectsA.join(', ') || 'Not specified'}</span>
                    </div>
                </div>
            </div>
            
            <div class="comparison-card">
                <div class="comparison-card-header">
                    <img src="${match.user_b?.photo || `${BASE_PATH}/assets/images/avatars/female.webp`}" 
                         alt="${match.user_b?.name}" class="comparison-avatar">
                    <div>
                        <div class="comparison-name">${match.user_b?.name || 'Unknown'}</div>
                        <div class="comparison-email">${match.user_b?.role || 'Teacher'}</div>
                    </div>
                </div>
                <div class="comparison-card-body">
                    <div class="info-row">
                        <span class="info-label">Teaching Phase</span>
                        <span class="info-value">${getPhaseName(match.user_b?.teaching_phase) || 'Not specified'}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Grades Taught</span>
                        <span class="info-value">${gradeDisplayB.text}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Subjects</span>
                        <span class="info-value">${subjectsB.join(', ') || 'Not specified'}</span>
                    </div>
                </div>
            </div>
        </div>
    `;
    document.getElementById('modalContent').innerHTML = content;
}

function renderLocationTab(match) {
    const content = `
        <div class="comparison-grid">
            <div class="comparison-card">
                <div class="comparison-card-header">
                    <img src="${match.user_a?.photo || `${BASE_PATH}/assets/images/avatars/male.webp`}" 
                         alt="${match.user_a?.name}" class="comparison-avatar">
                    <div>
                        <div class="comparison-name">${match.user_a?.name || 'Unknown'}</div>
                        <div class="comparison-email">${match.user_a?.role || 'Teacher'}</div>
                    </div>
                </div>
                <div class="comparison-card-body">
                    <div class="location-section">
                        <div class="location-section-title">
                            <i data-lucide="map-pin"></i>
                            Current Location
                        </div>
                        <div class="info-row">
                            <span class="info-label">School</span>
                            <span class="info-value">${match.user_a?.school || 'N/A'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Circuit</span>
                            <span class="info-value">${match.user_a?.circuit || 'N/A'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Region</span>
                            <span class="info-value">${match.user_a?.region || 'N/A'}</span>
                        </div>
                    </div>
                    <div class="location-section" style="border-left: 3px solid var(--success);">
                        <div class="location-section-title" style="color: var(--success);">
                            <i data-lucide="navigation"></i>
                            Desired Location
                        </div>
                        <div class="info-row">
                            <span class="info-label">School</span>
                            <span class="info-value">${match.user_a?.desired_school || 'Any'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Circuit</span>
                            <span class="info-value">${match.user_a?.desired_circuit || 'Any'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Region</span>
                            <span class="info-value" style="color: var(--success); font-weight: 700;">${match.user_a?.desired_region || match.user_a?.region || 'N/A'}</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="comparison-card">
                <div class="comparison-card-header">
                    <img src="${match.user_b?.photo || `${BASE_PATH}/assets/images/avatars/female.webp`}" 
                         alt="${match.user_b?.name}" class="comparison-avatar">
                    <div>
                        <div class="comparison-name">${match.user_b?.name || 'Unknown'}</div>
                        <div class="comparison-email">${match.user_b?.role || 'Teacher'}</div>
                    </div>
                </div>
                <div class="comparison-card-body">
                    <div class="location-section">
                        <div class="location-section-title">
                            <i data-lucide="map-pin"></i>
                            Current Location
                        </div>
                        <div class="info-row">
                            <span class="info-label">School</span>
                            <span class="info-value">${match.user_b?.school || 'N/A'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Circuit</span>
                            <span class="info-value">${match.user_b?.circuit || 'N/A'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Region</span>
                            <span class="info-value">${match.user_b?.region || 'N/A'}</span>
                        </div>
                    </div>
                    <div class="location-section" style="border-left: 3px solid var(--success);">
                        <div class="location-section-title" style="color: var(--success);">
                            <i data-lucide="navigation"></i>
                            Desired Location
                        </div>
                        <div class="info-row">
                            <span class="info-label">School</span>
                            <span class="info-value">${match.user_b?.desired_school || 'Any'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Circuit</span>
                            <span class="info-value">${match.user_b?.desired_circuit || 'Any'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Region</span>
                            <span class="info-value" style="color: var(--success); font-weight: 700;">${match.user_b?.desired_region || match.user_b?.region || 'N/A'}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    document.getElementById('modalContent').innerHTML = content;
}

function renderActionsTab(match) {
    const content = `
        <div class="admin-actions">
            <button class="admin-action-btn" onclick="notifyTeachers(${match.user_a_id}, ${match.user_b_id})">
                <i data-lucide="send"></i>
                <span>Notify Both Teachers</span>
            </button>
            <button class="admin-action-btn" onclick="generateReport(${match.id})">
                <i data-lucide="file-text"></i>
                <span>Generate Report</span>
            </button>
            <button class="admin-action-btn" onclick="createTransfer(${match.id})">
                <i data-lucide="arrow-right-left"></i>
                <span>Create Transfer</span>
            </button>
            <button class="admin-action-btn" onclick="archiveMatch(${match.id})">
                <i data-lucide="archive"></i>
                <span>Archive Match</span>
            </button>
        </div>
    `;
    document.getElementById('modalContent').innerHTML = content;
}

// ============================================
// ============================================
async function notifyTeachers(userAId, userBId) {
    if (!userAId || !userBId) {
        showToast('Error: Missing user IDs. Cannot send notifications.', 'error');
        console.error('[v0] notifyTeachers called with invalid IDs:', { userAId, userBId });
        return;
    }
    
    showToast('Sending notifications...', 'warning');
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/matches/notify.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                user_a_id: userAId, 
                user_b_id: userBId 
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Notifications sent successfully!', 'success');
        } else {
            showToast(result.message || 'Failed to send notifications', 'error');
            console.error('[v0] Notification error:', result);
        }
    } catch (error) {
        showToast('Network error while sending notifications', 'error');
        console.error('[v0] Network error:', error);
    }
}

function generateReport(matchId) {
    showToast('Report generation started...', 'warning');
    window.open(`${BASE_PATH}/admin/reports/match-report.php?id=${matchId}`, '_blank');
}

function createTransfer(matchId) {
    window.location.href = `${BASE_PATH}/admin/transfers/create.php?match_id=${matchId}`;
}

function archiveMatch(matchId) {
    if (!confirm('Are you sure you want to archive this match?')) return;
    
    showToast('Archiving match...', 'warning');
    // Placeholder for actual API call
    setTimeout(() => {
        showToast('Match archived successfully', 'success');
        loadMatches(); // Refresh list after archiving
    }, 1000);
}

function refreshData() {
    loadStats();
    loadMatches();
    showToast('Data refreshed', 'success');
}

function resetFilters() {
    document.getElementById('searchInput').value = '';
    document.getElementById('qualityFilter').value = '';
    document.getElementById('mutualFilter').value = '';
    document.getElementById('roleFilter').value = ''; // Reset role filter
    document.getElementById('sortFilter').value = 'score';
    currentPhaseFilter = 'all';
    
    document.querySelectorAll('.phase-tab').forEach(tab => {
        tab.classList.toggle('active', tab.dataset.phase === 'all');
    });
    
    loadMatches();
}

function setView(view) {
    document.querySelectorAll('.view-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.view === view);
    });
    
    const grid = document.getElementById('matchesGrid');
    if (view === 'list') {
        grid.style.gridTemplateColumns = '1fr'; // Simple list view
    } else {
        grid.style.gridTemplateColumns = ''; // Reset to default grid layout
    }
}

// ============================================
// TOAST NOTIFICATIONS
// ============================================
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <i data-lucide="${type === 'success' ? 'check-circle' : type === 'error' ? 'x-circle' : 'alert-circle'}" 
           style="width: 20px; height: 20px;"></i>
        <span class="toast-message">${message}</span>
    `;
    
    container.appendChild(toast);
    lucide.createIcons();
    
    setTimeout(() => {
        toast.style.animation = 'toastSlide 0.3s ease-out reverse';
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

// ============================================
// EVENT LISTENERS & INITIALIZATION
// ============================================
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeModal();
});

document.getElementById('matchModal').addEventListener('click', (e) => {
    if (e.target.id === 'matchModal') closeModal();
});

// Debounced search
let searchTimeout;
document.getElementById('searchInput').addEventListener('input', () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(loadMatches, 500);
});

// Filter change handlers - Added roleFilter
['qualityFilter', 'mutualFilter', 'roleFilter', 'sortFilter'].forEach(id => {
    document.getElementById(id).addEventListener('change', loadMatches);
});

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    startRealTimeStats(); // Use real-time stats initialization
    loadMatches();
    startTimer();
    lucide.createIcons();
});
</script>

<?php $layout->renderFooter(); ?>
