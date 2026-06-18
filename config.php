<?php
/**
 * iTransfer Namibia - Configuration File
 * Core configuration and initialization
 */

// Start output buffering to prevent any accidental output before headers
ob_start();

require_once __DIR__ . '/includes/ErrorTracker.php';

$isProduction = (strpos($_SERVER['HTTP_HOST'] ?? '', 'itransfernamibia.com') !== false);

define('APP_ENV', $isProduction ? 'production' : 'development');

$errorTracker = ErrorTracker::getInstance([
    'log_file' => __DIR__ . '/logs/debug_trace.log',
    'error_log_file' => __DIR__ . '/logs/error_tracker.log',
    'display_errors' => !$isProduction || isset($_GET['debug']),
    'email_notifications' => $isProduction,
    'admin_email' => 'admin@itransfernamibia.com'
]);

$errorTracker->log('Config.php loaded', 'INFO');

// Environment Detection
define('IS_PRODUCTION', $isProduction);
define('FILE_BASE_PATH', __DIR__);
define('WEB_BASE_PATH', '');
define('BASE_PATH', WEB_BASE_PATH);
define('SITE_URL', IS_PRODUCTION ? 'https://www.itransfernamibia.com' : 'http://localhost');

$errorTracker->log('Environment: ' . (IS_PRODUCTION ? 'PRODUCTION' : 'DEVELOPMENT'), 'INFO');

// Error Reporting - Now managed by ErrorTracker
if (!IS_PRODUCTION || isset($_GET['debug'])) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

if (!defined('API_ERROR_LOG')) {
    define('API_ERROR_LOG', __DIR__ . '/logs/api_errors.log');
}

ini_set('error_log', __DIR__ . '/logs/php_errors.log');
ini_set('log_errors', 1);

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.cookie_lifetime', 86400); // 24 hours

if (session_status() === PHP_SESSION_NONE) {
    session_start();
    $errorTracker->log('Session started: ' . session_id(), 'INFO');
}

if (defined('CONFIG_LOADED')) {
    return;
}
define('CONFIG_LOADED', true);

$envFile = __DIR__ . '/.env';
$envLoaded = false;

if (file_exists($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || $line[0] === '#') continue;
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                // Remove quotes
                if (preg_match('/^"(.*)"$/', $value, $matches)) {
                    $value = $matches[1];
                } elseif (preg_match("/^'(.*)'$/", $value, $matches)) {
                    $value = $matches[1];
                }
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
        $envLoaded = true;
        error_log("Config: .env file loaded successfully");
    }
} else {
    error_log("Config: .env file not found at: $envFile - using environment variables or defaults");
}

// Database Configuration
if (!defined('DB_HOST')) define('DB_HOST', $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', $_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: '');
if (!defined('DB_USER')) define('DB_USER', $_ENV['DB_USER'] ?? getenv('DB_USER') ?: '');
if (!defined('DB_PASS')) define('DB_PASS', $_ENV['DB_PASS'] ?? getenv('DB_PASS') ?: '');

$defaultJwtSecret = hash('sha256', 'itransfer_' . ($_ENV['DB_NAME'] ?? '') . '_' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
if (!defined('JWT_SECRET')) define('JWT_SECRET', $_ENV['JWT_SECRET'] ?? getenv('JWT_SECRET') ?: $defaultJwtSecret);

// App Configuration
if (!defined('APP_NAME')) define('APP_NAME', $_ENV['APP_NAME'] ?? 'iTransfer Namibia');

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
if (!defined('APP_URL')) define('APP_URL', $_ENV['APP_URL'] ?? "$protocol://$host");

// SMTP Configuration
if (!defined('SMTP_HOST')) define('SMTP_HOST', $_ENV['SMTP_HOST'] ?? getenv('SMTP_HOST') ?: '');
if (!defined('SMTP_PORT')) define('SMTP_PORT', $_ENV['SMTP_PORT'] ?? getenv('SMTP_PORT') ?: '465');
if (!defined('SMTP_USER')) define('SMTP_USER', $_ENV['SMTP_USER'] ?? getenv('SMTP_USER') ?: '');
if (!defined('SMTP_PASS')) define('SMTP_PASS', $_ENV['SMTP_PASS'] ?? getenv('SMTP_PASS') ?: '');
if (!defined('SMTP_SECURE')) define('SMTP_SECURE', $_ENV['SMTP_SECURE'] ?? getenv('SMTP_SECURE') ?: 'ssl');
if (!defined('FROM_EMAIL')) define('FROM_EMAIL', $_ENV['FROM_EMAIL'] ?? getenv('FROM_EMAIL') ?: '');
if (!defined('FROM_NAME')) define('FROM_NAME', $_ENV['FROM_NAME'] ?? 'iTransfer Namibia');
if (!defined('ADMIN_EMAIL')) define('ADMIN_EMAIL', $_ENV['ADMIN_EMAIL'] ?? '');
if (!defined('CRON_NOTIFICATION_EMAIL')) define('CRON_NOTIFICATION_EMAIL', $_ENV['CRON_NOTIFICATION_EMAIL'] ?? '');

// Notification Configuration
if (!defined('NOTIFICATION_POLL_INTERVAL')) define('NOTIFICATION_POLL_INTERVAL', $_ENV['NOTIFICATION_POLL_INTERVAL'] ?? 60); // seconds
if (!defined('NOTIFICATION_MATCH_POLL_INTERVAL')) define('NOTIFICATION_MATCH_POLL_INTERVAL', $_ENV['NOTIFICATION_MATCH_POLL_INTERVAL'] ?? 120); // seconds
if (!defined('NOTIFICATION_TOAST_DURATION')) define('NOTIFICATION_TOAST_DURATION', $_ENV['NOTIFICATION_TOAST_DURATION'] ?? 4000); // milliseconds
if (!defined('NOTIFICATION_MATCH_TOAST_DURATION')) define('NOTIFICATION_MATCH_TOAST_DURATION', $_ENV['NOTIFICATION_MATCH_TOAST_DURATION'] ?? 6000); // milliseconds
if (!defined('NOTIFICATION_RATE_LIMIT_MATCHES')) define('NOTIFICATION_RATE_LIMIT_MATCHES', $_ENV['NOTIFICATION_RATE_LIMIT_MATCHES'] ?? 5); // per day
if (!defined('NOTIFICATION_DEDUP_WINDOW')) define('NOTIFICATION_DEDUP_WINDOW', $_ENV['NOTIFICATION_DEDUP_WINDOW'] ?? 24); // hours

// OpenAI Configuration
if (!defined('OPENAI_API_KEY')) define('OPENAI_API_KEY', $_ENV['OPENAI_API_KEY'] ?? getenv('OPENAI_API_KEY') ?: '');
if (!defined('OPENAI_MODEL')) define('OPENAI_MODEL', $_ENV['OPENAI_MODEL'] ?? 'gpt-4o-mini');

// Base Path Logic
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$dirName = dirname($scriptName);
$dirName = str_replace('\\', '/', $dirName);

if (substr($dirName, -6) === '/admin') {
    $basePath = substr($dirName, 0, -6);
} else {
    $basePath = $dirName;
}
$basePath = rtrim($basePath, '/');
if (!defined('BASE_PATH')) define('BASE_PATH', $basePath);
if (!defined('BASE_URL')) define('BASE_URL', APP_URL . WEB_BASE_PATH);

// Ensure logs directory exists
$logDir = __DIR__ . '/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}

if (IS_PRODUCTION) {
    set_error_handler(function($errno, $errstr, $errfile, $errline) use ($errorTracker) {
        // Don't handle suppressed errors
        if (!(error_reporting() & $errno)) {
            return false;
        }
        
        $errorTypes = [
            E_ERROR => 'Error',
            E_WARNING => 'Warning',
            E_PARSE => 'Parse Error',
            E_NOTICE => 'Notice',
            E_CORE_ERROR => 'Core Error',
            E_CORE_WARNING => 'Core Warning',
            E_COMPILE_ERROR => 'Compile Error',
            E_COMPILE_WARNING => 'Compile Warning',
            E_USER_ERROR => 'User Error',
            E_USER_WARNING => 'User Warning',
            E_USER_NOTICE => 'User Notice',
            E_STRICT => 'Strict',
            E_RECOVERABLE_ERROR => 'Recoverable Error',
            E_DEPRECATED => 'Deprecated',
            E_USER_DEPRECATED => 'User Deprecated'
        ];
        
        $type = $errorTypes[$errno] ?? 'Unknown Error';
        $message = "[" . date('Y-m-d H:i:s') . "] $type: $errstr in $errfile on line $errline";
        error_log($message);
        $errorTracker->log($message, 'ERROR');
        
        // Don't terminate on warnings/notices
        if (in_array($errno, [E_WARNING, E_NOTICE, E_USER_WARNING, E_USER_NOTICE, E_DEPRECATED, E_USER_DEPRECATED, E_STRICT])) {
            return true;
        }
        
        return false;
    });
    
    register_shutdown_function(function() use ($errorTracker) {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            error_log("[" . date('Y-m-d H:i:s') . "] FATAL: {$error['message']} in {$error['file']} on line {$error['line']}");
            $errorTracker->log("FATAL: {$error['message']} in {$error['file']} on line {$error['line']}", 'FATAL');
            
            // Show more detailed error in production for debugging
            if (!headers_sent()) {
                http_response_code(500);
                
                $errorDisplay = IS_PRODUCTION ? htmlspecialchars($error['message']) : 'A fatal error occurred on line ' . $error['line'];
                
                echo '<!DOCTYPE html><html><head><title>Error</title>
                <script src="https://cdn.tailwindcss.com"></script></head>
                <body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
                    <div class="max-w-2xl w-full">
                        <div class="bg-white rounded-2xl shadow-xl p-8">
                            <div class="flex items-start gap-4 mb-6">
                                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center flex-shrink-0">
                                    <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                    </svg>
                                </div>
                                <div class="flex-1">
                                    <h1 class="text-2xl font-bold text-gray-900 mb-2">Application Error</h1>
                                    <p class="text-red-600 font-mono text-sm mb-4">' . $errorDisplay . '</p>
                                    <div class="bg-gray-50 rounded-lg p-4 mb-4">
                                        <p class="text-sm text-gray-600"><strong>Error Type:</strong> Fatal Error</p>
                                        <p class="text-sm text-gray-600"><strong>File:</strong> ' . basename($error['file']) . '</p>
                                        <p class="text-sm text-gray-600"><strong>Line:</strong> ' . $error['line'] . '</p>
                                        <p class="text-sm text-gray-600"><strong>Timestamp:</strong> ' . date('Y-m-d H:i:s') . '</p>
                                    </div>
                                    <p class="text-sm text-gray-600 mb-6">This error has been logged. Please contact support if the problem persists.</p>
                                </div>
                            </div>
                            <div class="flex gap-3">
                                <a href="/" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition">
                                    Return to Home
                                </a>
                                <button onclick="location.reload()" class="px-6 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold rounded-xl transition">
                                    Try Again
                                </button>
                                <a href="mailto:info@itransfernamibia.com" class="px-6 py-3 bg-red-50 hover:bg-red-100 text-red-600 font-semibold rounded-xl transition">
                                    Contact Support
                                </a>
                            </div>
                        </div>
                    </div>
                </body></html>';
            }
        }
    });
}

if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
    $dbHosts = [DB_HOST, 'localhost', '127.0.0.1'];
    $connectionSuccess = false;
    $lastError = '';
    
    foreach ($dbHosts as $tryHost) {
        try {
            $dsn = "mysql:host=" . $tryHost . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 10,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, SESSION wait_timeout=300, SESSION interactive_timeout=300",
                PDO::ATTR_PERSISTENT => true
            ];
            
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            $GLOBALS['pdo'] = $pdo;
            $connectionSuccess = true;
            break;
        } catch (PDOException $e) {
            $lastError = $e->getMessage();
            error_log("Database Connection Error (host: $tryHost): " . $e->getMessage());
            $errorTracker->log("Database Connection Error (host: $tryHost): " . $e->getMessage(), 'ERROR');
            continue;
        }
    }
    
    if (!$connectionSuccess) {
        $logDir = __DIR__ . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $debugInfo = [
            'timestamp' => date('Y-m-d H:i:s'),
            'error' => $lastError,
            'db_host' => DB_HOST,
            'db_name' => DB_NAME,
            'db_user' => DB_USER,
            'db_pass_set' => !empty(DB_PASS) ? 'YES' : 'NO',
            'env_loaded' => $envLoaded ? 'YES' : 'NO',
            'env_file_exists' => file_exists($envFile) ? 'YES' : 'NO'
        ];
        @file_put_contents($logDir . '/db_connection_error.log', print_r($debugInfo, true) . "\n", FILE_APPEND);
        
        if (!IS_PRODUCTION) {
            die("<!DOCTYPE html><html><head><title>Database Connection Failed</title></head>
            <body style='font-family:sans-serif;padding:40px;max-width:800px;margin:0 auto;'>
                <h1 style='color:#dc2626;'>Database Connection Failed</h1>
                <p><strong>Error:</strong> " . htmlspecialchars($lastError) . "</p>
                <h2>Troubleshooting Steps:</h2>
                <ol>
                    <li>Make sure your <code>.env</code> file exists in the root directory</li>
                    <li>Verify database credentials:
                        <ul>
                            <li>DB_HOST: " . htmlspecialchars(DB_HOST) . "</li>
                            <li>DB_NAME: " . htmlspecialchars(DB_NAME) . "</li>
                            <li>DB_USER: " . htmlspecialchars(DB_USER) . "</li>
                            <li>DB_PASS: " . (DB_PASS ? '(set - ' . strlen(DB_PASS) . ' chars)' : '<span style=\"color:#dc2626;\">(empty)</span>') . "</li>
                            <li>.env loaded: " . ($envLoaded ? 'YES' : 'NO') . "</li>
                        </ul>
                    </li>
                    <li>Ensure MySQL/MariaDB is running</li>
                    <li>Verify the database exists: <code>CREATE DATABASE IF NOT EXISTS " . htmlspecialchars(DB_NAME) . ";</code></li>
                    <li>Check user permissions: <code>GRANT ALL ON " . htmlspecialchars(DB_NAME) . ".* TO '" . htmlspecialchars(DB_USER) . "'@'localhost';</code></li>
                </ol>
            </body></html>");
        } else {
            die('<!DOCTYPE html><html><head><title>Service Unavailable</title></head><body style="font-family:sans-serif;text-align:center;padding:50px;">
                <h1>Service Temporarily Unavailable</h1>
                <p>We are experiencing technical difficulties. Please try again later.</p>
                <p style="margin-top:20px;"><a href="/" style="color:#2563eb;">Try Again</a></p>
            </body></html>');
        }
    }
} else {
    $pdo = $GLOBALS['pdo'];
}

try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        
        // Test connection
        $pdo->query('SELECT 1');
        
        error_log("Config: Database connection validated successfully");
    }
} catch (PDOException $e) {
    error_log("Config: Database connection validation failed - " . $e->getMessage());
    if (!IS_PRODUCTION) {
        die("Database connection error. Check logs for details.");
    }
}

// Helper Functions
function redirect($path) {
    if (strpos($path, 'http') === 0) {
        header("Location: " . $path);
    } else {
        header("Location: " . BASE_PATH . $path);
    }
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    global $pdo;
    
    static $cachedUser = null;
    if ($cachedUser !== null) return $cachedUser;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $cachedUser = $stmt->fetch();
        return $cachedUser;
    } catch (Exception $e) {
        error_log("getCurrentUser error: " . $e->getMessage());
        return null;
    }
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('/login');
    }
}

function requireAdminAccess() {
    requireLogin();
    $user = getCurrentUser();
    if (!$user || !in_array($user['role'], ['admin', 'super_admin', 'sales_admin'])) {
        redirect('/dashboard');
    }
    return $user;
}

function requireRole($role) {
    requireLogin();
    $user = getCurrentUser();
    if ($user['role'] !== $role && $user['role'] !== 'admin' && $user['role'] !== 'super_admin') {
        redirect('/dashboard');
    }
}

function jsonResponse($success, $message, $data = [], $code = 200) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Autoloader
spl_autoload_register(function ($class_name) {
    $file = __DIR__ . '/includes/' . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});
?>
