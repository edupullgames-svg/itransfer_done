<?php
/**
 * Error Tracker Dashboard
 * Access: https://www.itransfernamibia.com/error-tracker.php
 * 
 * Professional error monitoring interface
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

ob_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/Auth.php';

$isLoggedIn = Auth::check();
$isAdmin = false;

if ($isLoggedIn) {
    // Check session role directly - more reliable than querying database
    $isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    
    // Fallback: check user_role if role not set
    if (!$isAdmin && isset($_SESSION['user_role'])) {
        $isAdmin = $_SESSION['user_role'] === 'admin';
    }
}

$debugKey = isset($_GET['key']) ? $_GET['key'] : '';
$validDebugKey = 'debug2024'; // Change this to a secure random string

$hasAccess = $isAdmin || ($debugKey === $validDebugKey);

if (!$hasAccess) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error Tracker - Authentication Required</title>
        <style>
            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
                margin: 0;
                padding: 20px;
            }
            .auth-box {
                background: white;
                border-radius: 16px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                padding: 40px;
                max-width: 600px;
                width: 100%;
            }
            h1 {
                color: #2d3748;
                margin: 0 0 20px;
                font-size: 28px;
                font-weight: 700;
            }
            .status-grid {
                display: grid;
                gap: 15px;
                margin: 25px 0;
            }
            .status-item {
                padding: 15px;
                border-radius: 8px;
                background: #f7fafc;
                border-left: 4px solid #cbd5e0;
            }
            .status-item.success {
                background: #f0fdf4;
                border-left-color: #22c55e;
            }
            .status-item.error {
                background: #fef2f2;
                border-left-color: #ef4444;
            }
            .status-label {
                font-size: 12px;
                color: #718096;
                font-weight: 600;
                text-transform: uppercase;
                margin-bottom: 5px;
            }
            .status-value {
                font-size: 16px;
                color: #2d3748;
                font-weight: 600;
            }
            .debug-info {
                background: #fef3c7;
                border: 2px solid #fbbf24;
                padding: 15px;
                border-radius: 8px;
                margin: 20px 0;
            }
            .debug-info h3 {
                color: #92400e;
                margin-bottom: 10px;
            }
            .debug-info pre {
                background: white;
                padding: 10px;
                border-radius: 4px;
                overflow-x: auto;
                font-size: 12px;
            }
            .access-options {
                margin-top: 30px;
                padding-top: 30px;
                border-top: 2px solid #e2e8f0;
            }
            .option {
                margin: 15px 0;
                padding: 15px;
                background: #edf2f7;
                border-radius: 8px;
            }
            .option-title {
                font-weight: 700;
                color: #2d3748;
                margin-bottom: 8px;
            }
            .option-desc {
                font-size: 14px;
                color: #4a5568;
                margin-bottom: 10px;
            }
            .btn {
                display: inline-block;
                padding: 10px 20px;
                background: #667eea;
                color: white;
                text-decoration: none;
                border-radius: 6px;
                font-weight: 600;
                transition: background 0.3s;
            }
            .btn:hover {
                background: #5a67d8;
            }
            code {
                background: #2d3748;
                color: #68d391;
                padding: 3px 8px;
                border-radius: 4px;
                font-size: 13px;
            }
        </style>
    </head>
    <body>
        <div class="auth-box">
            <h1>🔒 Error Tracker - Authentication Required</h1>
            
            <p style="color: #4a5568; margin-bottom: 20px;">
                This diagnostic tool requires authentication to protect sensitive system information.
            </p>
            
            <div class="status-grid">
                <div class="status-item <?php echo $isLoggedIn ? 'success' : 'error'; ?>">
                    <div class="status-label">Login Status</div>
                    <div class="status-value"><?php echo $isLoggedIn ? '✓ Logged In' : '✗ Not Logged In'; ?></div>
                </div>
                
                <?php if ($isLoggedIn): ?>
                <div class="status-item <?php echo $isAdmin ? 'success' : 'error'; ?>">
                    <div class="status-label">Admin Status</div>
                    <div class="status-value"><?php echo $isAdmin ? '✓ Admin User' : '✗ Not Admin'; ?></div>
                </div>
                
                <div class="status-item">
                    <div class="status-label">User Info</div>
                    <div class="status-value" style="font-size: 14px;">
                        <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Unknown'); ?><br>
                        <span style="font-size: 12px; opacity: 0.7;">
                            <?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>
                        </span>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="status-item">
                    <div class="status-label">Session ID</div>
                    <div class="status-value" style="font-size: 12px; word-break: break-all;">
                        <?php echo session_id() ?: 'No session active'; ?>
                    </div>
                </div>
            </div>
            
            <?php if ($isLoggedIn): ?>
            <div class="debug-info">
                <h3>🔍 Session Debug Information</h3>
                <pre><?php print_r($_SESSION); ?></pre>
            </div>
            <?php endif; ?>
            
            <div class="access-options">
                <h3 style="margin: 0 0 20px; color: #2d3748;">Access Options:</h3>
                
                <?php if (!$isLoggedIn): ?>
                <div class="option">
                    <div class="option-title">1. Login as Admin</div>
                    <div class="option-desc">Log in with an admin account to access the error tracker.</div>
                    <a href="/login" class="btn">Go to Login</a>
                </div>
                <?php endif; ?>
                
                <div class="option">
                    <div class="option-title"><?php echo !$isLoggedIn ? '2' : '1'; ?>. Use Debug Key</div>
                    <div class="option-desc">Access the error tracker using a debug key parameter.</div>
                    <code>?key=debug2024</code>
                    <div style="margin-top: 10px;">
                        <a href="?key=debug2024" class="btn">Access with Debug Key</a>
                    </div>
                </div>
                
                <div class="option">
                    <div class="option-title"><?php echo !$isLoggedIn ? '3' : '2'; ?>. Check Session Debug</div>
                    <div class="option-desc">View detailed session information and diagnostics.</div>
                    <a href="/dashboard?debug_session=1" class="btn">View Session Debug</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Get error tracker instance
$errorTracker = ErrorTracker::getInstance();

// Display the debug panel
echo $errorTracker->renderDebugPanel();
