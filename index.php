<?php
/**
 * Main Router - iTransfer Namibia
 * Production-ready error handling
 * Updated: All admin routes now point to new /admin/ directory
 */

ob_start();

// Load config first to get APP_ENV
require_once __DIR__ . '/config.php';

// Set up logging
$debugLogFile = __DIR__ . '/logs/debug_trace.log';
if (!is_dir(__DIR__ . '/logs')) {
    @mkdir(__DIR__ . '/logs', 0755, true);
}

// Error handling is now managed in config.php based on APP_ENV
// Development: Shows errors on screen
// Production: Logs to file only

// Set up error handler to catch all errors
set_error_handler(function($errno, $errstr, $errfile, $errline) use ($debugLogFile) {
    $msg = date('[Y-m-d H:i:s]') . " PHP Error: $errstr in $errfile on line $errline\n";
    @file_put_contents($debugLogFile, $msg, FILE_APPEND);
    // Also display the error in development environment
    if (APP_ENV === 'development' && ini_get('display_errors')) {
        echo "<div style='background:#ffebee;border:1px solid #f44336;padding:10px;margin:10px;font-family:monospace;'>";
        echo "<strong>PHP Error:</strong> $errstr<br>";
        echo "<strong>File:</strong> $errfile on line $errline";
        echo "</div>";
    }
    return false;
});

set_exception_handler(function($e) use ($debugLogFile) {
    $msg = date('[Y-m-d H:i:s]') . " Uncaught Exception: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine() . "\n";
    $msg .= "Stack trace:\n" . $e->getTraceAsString() . "\n";
    @file_put_contents($debugLogFile, $msg, FILE_APPEND);
    // Also display the exception in development environment
    if (APP_ENV === 'development' && ini_get('display_errors')) {
        echo "<div style='background:#ffebee;border:1px solid #f44336;padding:10px;margin:10px;font-family:monospace;'>";
        echo "<strong>Exception:</strong> " . htmlspecialchars($e->getMessage()) . "<br>";
        echo "<strong>File:</strong> " . $e->getFile() . " on line " . $e->getLine();
        echo "</div>";
    }
});

register_shutdown_function(function() use ($debugLogFile) {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $msg = date('[Y-m-d H:i:s]') . " FATAL ERROR: {$error['message']} in {$error['file']} on line {$error['line']}\n";
        @file_put_contents($debugLogFile, $msg, FILE_APPEND);
        // Also display fatal errors in development environment
        if (APP_ENV === 'development' && ini_get('display_errors')) {
            echo "<div style='background:#ffebee;border:1px solid #f44336;padding:10px;margin:10px;font-family:monospace;'>";
            echo "<strong>FATAL ERROR:</strong> " . htmlspecialchars($error['message']) . "<br>";
            echo "<strong>File:</strong> " . $error['file'] . " on line " . $error['line'];
            echo "</div>";
        }
    }
});

@file_put_contents($debugLogFile, date('[Y-m-d H:i:s]') . " === Request Start: {$_SERVER['REQUEST_URI']} ===\n", FILE_APPEND);

try {
    require_once __DIR__ . '/includes/Auth.php';
} catch (Exception $e) {
    error_log("CRITICAL: Auth.php loading error: " . $e->getMessage());
    if (defined('APP_ENV') && APP_ENV === 'development') {
        die("Auth.php error: " . htmlspecialchars($e->getMessage()));
    }
    http_response_code(500);
    echo "<!DOCTYPE html><html><head><title>System Error</title></head><body>";
    echo "<h1>Temporary System Error</h1>";
    echo "<p>We're experiencing technical difficulties. Please try again in a few moments.</p>";
    echo "<p>If this persists, contact support at info@itransfernamibia.com</p>";
    echo "</body></html>";
    exit;
}

try {
    require_once __DIR__ . '/includes/PlanHelper.php';
} catch (Exception $e) {
    error_log("CRITICAL: PlanHelper.php loading error: " . $e->getMessage());
    if (defined('APP_ENV') && APP_ENV === 'development') {
        die("PlanHelper.php error: " . htmlspecialchars($e->getMessage()));
    }
    http_response_code(500);
    echo "<!DOCTYPE html><html><head><title>System Error</title></head><body>";
    echo "<h1>Temporary System Error</h1>";
    echo "<p>We're experiencing technical difficulties. Please try again in a few moments.</p>";
    echo "<p>If this persists, contact support at info@itransfernamibia.com</p>";
    echo "</body></html>";
    exit;
}

if (file_exists(__DIR__ . '/includes/Security.php')) {
    try {
        require_once __DIR__ . '/includes/Security.php';
        Security::init($pdo);
        
        if (Security::isIPBlocked()) {
            http_response_code(403);
            die('<h1>Access Denied</h1><p>Your access has been temporarily restricted due to suspicious activity.</p>');
        }
    } catch (Exception $e) {
        error_log("Security init error: " . $e->getMessage());
    }
}

$request = $_SERVER['REQUEST_URI'];
$path = parse_url($request, PHP_URL_PATH);

// Remove base path if it exists
if (strpos($path, BASE_PATH) === 0) {
    $path = substr($path, strlen(BASE_PATH));
}

$path = rtrim($path, '/');
if ($path === '') {
    $path = '/';
}

// Handle API routes dynamically
if (strpos($path, '/api/') === 0) {
    $apiFile = __DIR__ . $path . '.php';
    if (file_exists($apiFile)) {
        require $apiFile;
        exit;
    }
    $apiIndex = __DIR__ . $path . '/index.php';
    if (file_exists($apiIndex)) {
        require $apiIndex;
        exit;
    }
}

// Handle scripts routes dynamically (preserves $_GET params)
if (strpos($path, '/scripts/') === 0) {
    $scriptFile = __DIR__ . $path;
    if (!file_exists($scriptFile)) {
        $scriptFile = __DIR__ . $path . '.php';
    }
    if (file_exists($scriptFile) && is_file($scriptFile)) {
        require $scriptFile;
        exit;
    }
}

if (strpos($path, '/assets/uploads/') === 0) {
    $staticFile = __DIR__ . $path;
    if (file_exists($staticFile) && is_file($staticFile)) {
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'pdf' => 'application/pdf'
        ];
        $ext = strtolower(pathinfo($staticFile, PATHINFO_EXTENSION));
        if (isset($mimeTypes[$ext])) {
            header('Content-Type: ' . $mimeTypes[$ext]);
            header('Cache-Control: public, max-age=31536000');
            readfile($staticFile);
            exit;
        }
    }
}

// Routes
switch ($path) {
    case '/':
        require __DIR__ . '/views/home.php';
        break;
    case '/login':
    case '/login.php':
        require __DIR__ . '/login.php';
        break;
    case '/register':
    case '/register.php':
        require __DIR__ . '/register.php';
        break;
    case '/forgot-password':
        require __DIR__ . '/views/auth/forgot-password.php';
        break;
    case '/reset-password':
        require __DIR__ . '/views/auth/reset-password.php';
        break;
    case '/onboarding':
        if (!Auth::check()) {
            header('Location: ' . BASE_PATH . '/login');
            exit;
        }
        require __DIR__ . '/views/dashboard/onboarding.php';
        break;
    case '/contact':
        require __DIR__ . '/views/contact.php';
        break;
    case '/about':
        require __DIR__ . '/views/about.php';
        break;
    case '/statistics':
        require __DIR__ . '/views/statistics.php';
        break;
    case '/faq':
        require __DIR__ . '/views/faq.php';
        break;
    case '/privacy':
        require __DIR__ . '/views/privacy.php';
        break;
    case '/terms':
        require __DIR__ . '/views/terms.php';
        break;
    case '/disclaimer':
        require __DIR__ . '/views/disclaimer.php';
        break;
    case '/pricing':
        require __DIR__ . '/views/pricing.php';
        break;
    case '/how-it-works':
        require __DIR__ . '/views/how-it-works.php';
        break;
    
    case '/diagnostic':
    case '/dashboard-diagnostic':
        // No authentication required for diagnostic tool
        require __DIR__ . '/views/dashboard-diagnostic.php';
        break;
    
    case '/dashboard':
        if (isset($_GET['debug_session'])) {
            echo '<!DOCTYPE html><html><head><title>Pre-Dashboard Debug</title>';
            echo '<script src="https://cdn.tailwindcss.com"></script></head>';
            echo '<body class="bg-gray-900 text-white p-8">';
            echo '<div class="max-w-4xl mx-auto bg-gray-800 rounded-xl p-8">';
            echo '<h1 class="text-3xl font-bold mb-6">🔍 Pre-Dashboard Debug (from index.php)</h1>';
            
            echo '<div class="bg-gray-700 rounded-lg p-6 mb-4">';
            echo '<h2 class="text-xl font-bold mb-3">Session Info</h2>';
            echo '<p><strong>Session Active:</strong> ' . (session_status() === PHP_SESSION_ACTIVE ? '✓ Yes' : '✗ No') . '</p>';
            echo '<p><strong>Session ID:</strong> ' . (session_id() ?: 'None') . '</p>';
            echo '<p><strong>$_SESSION contents:</strong></p>';
            echo '<pre class="bg-gray-900 p-3 rounded mt-2 text-sm overflow-auto">';
            print_r($_SESSION);
            echo '</pre>';
            echo '</div>';
            
            echo '<div class="bg-gray-700 rounded-lg p-6 mb-4">';
            echo '<h2 class="text-xl font-bold mb-3">Auth Check</h2>';
            echo '<p><strong>Auth::check():</strong> ';
            echo Auth::check() ? '<span class="text-green-400">✓ TRUE</span>' : '<span class="text-red-400">✗ FALSE</span>';
            echo '</p>';
            echo '<p><strong>Auth::id():</strong> ' . (Auth::id() ?: 'NULL') . '</p>';
            echo '</div>';
            
            echo '<a href="/dashboard" class="bg-blue-600 px-6 py-3 rounded-lg font-bold inline-block">Continue to Dashboard</a>';
            echo '</div></body></html>';
            exit;
        }
        requireAuth();
        require __DIR__ . '/views/dashboard/index.php';
        break;
    case '/dashboard/requests':
        requireAuth();
        require __DIR__ . '/views/dashboard/requests.php';
        break;
    case '/dashboard/create-request':
        requireAuth();
        require __DIR__ . '/views/dashboard/create_request.php';
        break;
    case '/dashboard/edit-request':
        requireAuth();
        require __DIR__ . '/views/dashboard/edit_request.php';
        break;
    case '/dashboard/view-request':
        requireAuth();
        require __DIR__ . '/views/dashboard/request-detail.php';
        break;
    case '/dashboard/matches':
        requireAuth();
        require __DIR__ . '/views/dashboard/matches.php';
        break;
    case '/dashboard/edit-phases':
        requireAuth();
        require __DIR__ . '/views/dashboard/edit-phases.php';
        break;
    case '/dashboard/system-diagnostic':
        requireAuth();
        require __DIR__ . '/views/dashboard/system-diagnostic.php';
        break;
    case '/dashboard/profile':
        requireAuth();
        require __DIR__ . '/views/dashboard/profile.php';
        break;
    case '/dashboard/public_profile':
        requireAuth();
        require __DIR__ . '/views/dashboard/public_profile.php';
        break;
    case '/dashboard/profile/view':
        require __DIR__ . '/views/dashboard/profile/view.php';
        break;

    case '/subscription':
        requireAuth();
        require __DIR__ . '/views/dashboard/subscription.php';
        break;
    case '/subscription/checkout':
        requireAuth();
        require __DIR__ . '/views/dashboard/subscription/checkout.php';
        break;
    case '/subscription/confirmation':
        requireAuth();
        require __DIR__ . '/views/dashboard/subscription/confirmation.php';
        break;
    case '/dashboard/subscription':
        requireAuth();
        require __DIR__ . '/views/dashboard/subscription.php';
        break;
    case '/dashboard/subscription/checkout':
        requireAuth();
        require __DIR__ . '/views/dashboard/subscription/checkout.php';
        break;
    case '/dashboard/subscription/confirmation':
        requireAuth();
        require __DIR__ . '/views/dashboard/subscription/confirmation.php';
        break;
    
    case '/dashboard/settings':
        requireAuth();
        require __DIR__ . '/views/dashboard/settings.php';
        break;
    case '/dashboard/campaigns':
        requireAuth();
        require __DIR__ . '/views/dashboard/campaigns.php';
        break;
    case '/dashboard/campaign-details':
        requireAuth();
        require __DIR__ . '/views/dashboard/campaign-details.php';
        break;
    case '/dashboard/verification':
        requireAuth();
        require __DIR__ . '/views/dashboard/verification.php';
        break;
    case '/dashboard/browse':
        requireAuth();
        require __DIR__ . '/views/dashboard/browse.php';
        break;
    case '/dashboard/request-detail':
        requireAuth();
        require __DIR__ . '/views/dashboard/request-detail.php';
        break;
    case '/dashboard/notifications':
        requireAuth();
        require __DIR__ . '/views/dashboard/notifications.php';
        break;
    case '/dashboard/activity':
        requireAuth();
        require __DIR__ . '/views/dashboard/activity.php';
        break;
    case '/dashboard/notification-detail':
        requireAuth();
        require __DIR__ . '/views/dashboard/notification-detail.php';
        break;
    case '/dashboard/notification-settings':
        requireAuth();
        require __DIR__ . '/views/dashboard/notification-settings.php';
        break;
    case '/dashboard/saved-searches':
        requireAuth();
        require __DIR__ . '/views/dashboard/saved_searches.php';
        break;
    case '/dashboard/chat':
        requireAuth();
        require __DIR__ . '/views/dashboard/chat.php';
        break;
    case '/dashboard/map':
        requireAuth();
        require __DIR__ . '/views/dashboard/map.php';
        break;
    case '/itransfer/dashboard/create-ad':
    case '/dashboard/create-ad':
        requireAuth();
        require __DIR__ . '/views/dashboard/create_ad.php';
        break;
    case '/dashboard/escrow':
        requireAuth();
        require __DIR__ . '/views/dashboard/escrow.php';
        break;
    case '/dashboard/escrow-detail':
        requireAuth();
        require __DIR__ . '/views/dashboard/escrow-detail.php';
        break;
    case '/dashboard/payments':
        requireAuth();
        require __DIR__ . '/views/dashboard/payments.php';
        break;
    case '/dashboard/documents':
        requireAuth();
        require __DIR__ . '/views/dashboard/documents.php';
        break;

    case '/premium_user':
    case '/premium_user/':
    case '/premium_user/dashboard':
    case '/premium_user/browse':
    case '/premium_user/matches':
    case '/premium_user/requests':
    case '/premium_user/chat':
    case '/premium_user/escrow':
    case '/premium_user/profile':
    case '/premium_user/subscription':
    case '/premium_user/settings':
    case '/premium_user/create-request':
    case '/premium_user/notifications':
    case '/premium_user/escrow-detail':
        requireAuth();
        $page = str_replace('/premium_user', '', $path);
        $page = trim($page, '/');
        if (empty($page) || $page === 'dashboard') {
            header('Location: ' . BASE_PATH . '/dashboard');
        } else {
            header('Location: ' . BASE_PATH . '/dashboard/' . $page);
        }
        exit;
        break;

    case '/sales':
    case '/sales/login':
        require __DIR__ . '/views/sales/login.php';
        break;
    case '/sales/dashboard':
        requireAuth();
        $user = Auth::user();
        if (!in_array($user['role'], ['sales_admin', 'admin', 'super_admin'])) {
            header('Location: ' . BASE_PATH . '/dashboard');
            exit;
        }
        require __DIR__ . '/views/sales/dashboard.php';
        break;
    case '/sales/adverts':
        requireAuth();
        if (!in_array(Auth::user()['role'], ['sales_admin', 'admin', 'super_admin'])) {
            header('Location: ' . BASE_PATH . '/dashboard');
            exit;
        }
        require __DIR__ . '/views/sales/adverts.php';
        break;
    case '/sales/invoices':
        requireAuth();
        if (!in_array(Auth::user()['role'], ['sales_admin', 'admin', 'super_admin'])) {
            header('Location: ' . BASE_PATH . '/dashboard');
            exit;
        }
        require __DIR__ . '/views/sales/invoices.php';
        break;
    case '/sales/campaigns':
        requireAuth();
        if (!in_array(Auth::user()['role'], ['sales_admin', 'admin', 'super_admin'])) {
            header('Location: ' . BASE_PATH . '/dashboard');
            exit;
        }
        require __DIR__ . '/views/sales/campaigns.php';
        break;
    case '/sales/settings':
        requireAuth();
        if (!in_array(Auth::user()['role'], ['sales_admin', 'admin', 'super_admin'])) {
            header('Location: ' . BASE_PATH . '/dashboard');
            exit;
        }
        require __DIR__ . '/views/sales/settings.php';
        break;
    case '/sales/escrow':
        requireAuth();
        if (!in_array(Auth::user()['role'], ['sales_admin', 'admin', 'super_admin'])) {
            header('Location: ' . BASE_PATH . '/dashboard');
            exit;
        }
        require __DIR__ . '/views/sales/escrow.php';
        break;
    case '/sales/clients':
        requireAuth();
        if (!in_array(Auth::user()['role'], ['sales_admin', 'admin', 'super_admin'])) {
            header('Location: ' . BASE_PATH . '/dashboard');
            exit;
        }
        require __DIR__ . '/views/sales/clients.php';
        break;
    case '/sales/payments':
        requireAuth();
        if (!in_array(Auth::user()['role'], ['sales_admin', 'admin', 'super_admin'])) {
            header('Location: ' . BASE_PATH . '/dashboard');
            exit;
        }
        require __DIR__ . '/views/sales/payments.php';
        break;

    case '/admin':
        if (Auth::check()) {
            $user = Auth::user();
            if ($user['role'] === 'admin' || $user['role'] === 'super_admin') {
                header('Location: ' . BASE_PATH . '/admin/dashboard');
                exit;
            }
        }
        require __DIR__ . '/admin/index.php';
        break;
    case '/admin/login':
    case '/admin/index.php':
        require __DIR__ . '/admin/index.php';
        break;
    case '/admin/dashboard':
    case '/admin/dashboards':
    case '/admin/dashboard.php':
        requireAdmin();
        require __DIR__ . '/admin/dashboard.php';
        break;
    case '/admin/users':
        requireAdmin();
        require __DIR__ . '/admin/users.php';
        break;
    case '/admin/users/detail':
        // Redirect old route to new canonical URL
        $userId = isset($_GET['id']) ? '?id=' . $_GET['id'] : '';
        header('Location: ' . BASE_PATH . '/admin/user-detail.php' . $userId, true, 301);
        exit;
    case '/admin/user-detail':
        requireAdmin();
        require __DIR__ . '/admin/user-detail.php';
        break;
    case '/admin/payments':
        requireAdmin();
        require __DIR__ . '/admin/payments/index.php';
        break;
    case '/admin/payments/detail':
        requireAdmin();
        require __DIR__ . '/admin/payments/detail.php';
        break;
    case '/admin/map':
        requireAdmin();
        require __DIR__ . '/admin/map.php';
        break;
    case '/admin/notifications':
        requireAdmin();
        require __DIR__ . '/admin/notifications.php';
        break;
    case '/admin/pending-users':
        requireAdmin();
        require __DIR__ . '/admin/pending-users.php';
        break;
    case '/admin/transfers':
        requireAdmin();
        require __DIR__ . '/admin/transfers/index.php';
        break;
    case '/admin/transfers/detail':
        requireAdmin();
        require __DIR__ . '/admin/transfers/detail.php';
        break;
    case '/admin/transfer-detail':
        requireAdmin();
        require __DIR__ . '/admin/transfers/detail.php';
        break;
    case '/admin/schools':
        requireAdmin();
        require __DIR__ . '/admin/schools.php';
        break;
    case '/admin/circuits':
        requireAdmin();
        require __DIR__ . '/admin/circuits.php';
        break;
    case '/admin/regions':
        requireAdmin();
        require __DIR__ . '/admin/regions.php';
        break;
    case '/admin/settings':
    case '/admin/settings.php':
        requireAdmin();
        require __DIR__ . '/admin/settings.php';
        break;
    case '/admin/audit_logs':
    case '/admin/audit_logs.php':
    case '/admin/audit-logs':
        requireAdmin();
        require __DIR__ . '/admin/audit_logs.php';
        break;
    case '/admin/analytics':
        requireAdmin();
        require __DIR__ . '/admin/analytics.php';
        break;
    case '/admin/escrow':
        requireAdmin();
        require __DIR__ . '/admin/escrow/index.php';
        break;
    case '/admin/escrow/detail':
        requireAdmin();
        require __DIR__ . '/admin/escrow/detail.php';
        break;
    case '/admin/refunds':
        requireAdmin();
        require __DIR__ . '/admin/refunds/index.php';
        break;
    case '/admin/reports':
        requireAdmin();
        require __DIR__ . '/admin/reports/index.php';
        break;
    case '/admin/activity':
        requireAdmin();
        require __DIR__ . '/admin/activity/index.php';
        break;
    case '/admin/featured-listings':
        requireAdmin();
        require __DIR__ . '/admin/featured-listings.php';
        break;
    case '/admin/error-tracker':
        requireAdmin();
        require __DIR__ . '/admin/error-tracker.php';
        break;
    case '/admin/broadcast-test':
        requireAdmin();
        require __DIR__ . '/admin/broadcast-test.php';
        break;
    case '/admin/debug_console':
        requireAdmin();
        require __DIR__ . '/admin/debug_console.php';
        break;
    case '/admin/subscriptions':
        requireAdmin();
        require __DIR__ . '/admin/subscriptions/index.php';
        break;
    case '/admin/adverts':
        requireAdmin();
        require __DIR__ . '/admin/adverts/index.php';
        break;
    case '/admin/campaigns':
        requireAdmin();
        require __DIR__ . '/admin/campaigns/index.php';
        break;
    case '/admin/campaigns/create':
        requireAdmin();
        require __DIR__ . '/admin/campaigns/create.php';
        break;
    case '/admin/users/pending':
        requireAdmin();
        require __DIR__ . '/admin/users/pending.php';
        break;
    case '/admin/email-campaigns/view':
        requireAdmin();
        require __DIR__ . '/admin/email-campaigns/view.php';
        break;
    // End of admin routes
        
    case '/logout':
        require __DIR__ . '/api/auth/logout.php';
        break;
    case '/debug_system.php':
        require __DIR__ . '/debug_system.php';
        break;
    case '/sys_check.php':
    case '/sys_check':
        require __DIR__ . '/sys_check.php';
        break;
    default:
        $staticFile = __DIR__ . '/public' . $path;
        if (file_exists($staticFile) && is_file($staticFile)) {
            return false;
        }
        
        $phpFile = __DIR__ . $path;
        if (file_exists($phpFile) && is_file($phpFile) && strpos($path, '.php') !== false) {
            require $phpFile;
            break;
        }

        http_response_code(404);
        require __DIR__ . '/views/404.php';
        break;
}

function requireAuth() {
    if (!Auth::check()) {
        header('Location: ' . BASE_PATH . '/login');
        exit;
    }

    $user = Auth::user();
    
    if (!$user) {
        session_destroy();
        header('Location: ' . BASE_PATH . '/login');
        exit;
    }
    
    $currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    
    if (strpos($currentPath, BASE_PATH) === 0) {
        $currentPath = substr($currentPath, strlen(BASE_PATH));
    }
    
    if (isset($user['onboarding_completed']) && 
        $user['onboarding_completed'] == 0 && 
        $currentPath !== '/onboarding' && 
        strpos($currentPath, '/api/') === false &&
        strpos($currentPath, '/logout') === false) {
        
        header('Location: ' . BASE_PATH . '/onboarding');
        exit;
    }
}

function requireAdmin() {
    requireAuth();
    $user = Auth::user();
    if (!in_array($user['role'], ['admin', 'super_admin'])) {
        header('Location: ' . BASE_PATH . '/dashboard');
        exit;
    }
}
?>
