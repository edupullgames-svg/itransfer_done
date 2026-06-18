<?php
/**
 * COMPREHENSIVE TRANSFER FEED DIAGNOSTIC TOOL
 * ===========================================
 * Purpose: Identify and fix all errors preventing transfer requests from displaying
 * in dashboard and browse pages
 * 
 * This tool will:
 * 1. Test all API endpoints related to transfer requests
 * 2. Validate database connectivity and data integrity
 * 3. Check for path resolution issues (serve-image.php)
 * 4. Test JavaScript/PHP integration points
 * 5. Identify infinite loading issues
 * 6. Provide specific fixes for each error found
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config.php';

// Force JSON output if requested
if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json');
    $jsonOutput = true;
} else {
    $jsonOutput = false;
}

class TransferFeedDiagnostic {
    private $pdo;
    private $results = [];
    private $errors = [];
    private $warnings = [];
    private $fixes = [];
    private $criticalIssues = [];
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Run all diagnostic tests
     */
    public function runFullDiagnostic() {
        $this->logSection("STARTING COMPREHENSIVE TRANSFER FEED DIAGNOSTIC");
        
        // Test 1: Database connectivity and table structure
        $this->testDatabaseConnection();
        
        // Test 2: Check if transfer requests exist
        $this->testTransferRequestsExist();
        
        // Test 3: Test API endpoint directly
        $this->testTransferFeedAPI();
        
        // Test 4: Test avatar/image serving
        $this->testImageServing();
        
        // Test 5: Test JavaScript target elements
        $this->testJavaScriptTargets();
        
        // Test 6: Test CORS headers
        $this->testCorsHeaders();
        
        // Test 7: Test error handler
        $this->testErrorHandler();
        
        // Test 8: Test authentication
        $this->testAuthentication();
        
        // Test 9: Check for infinite loading causes
        $this->testInfiniteLoadingCauses();
        
        // Test 10: Validate data format
        $this->testDataFormat();
        
        $this->logSection("DIAGNOSTIC COMPLETE");
        
        return $this->generateReport();
    }
    
    /**
     * Test database connection and table structure
     */
    private function testDatabaseConnection() {
        $this->logTest("Database Connection & Structure");
        
        try {
            // Test connection
            $this->pdo->query("SELECT 1");
            $this->logSuccess("Database connection active");
            
            // Check transfer_requests table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'transfer_requests'");
            if ($stmt->rowCount() === 0) {
                $this->logCritical("transfer_requests table does NOT exist!");
                $this->addFix("Create transfer_requests table using migration scripts");
                return false;
            }
            $this->logSuccess("transfer_requests table exists");
            
            // Check table structure
            $columns = $this->pdo->query("DESCRIBE transfer_requests")->fetchAll(PDO::FETCH_COLUMN);
            $requiredColumns = ['id', 'user_id', 'status', 'created_at', 'current_region', 'desired_region'];
            $missingColumns = array_diff($requiredColumns, $columns);
            
            if (!empty($missingColumns)) {
                $this->logError("Missing columns: " . implode(', ', $missingColumns));
                $this->addFix("Run database migration to add missing columns");
            } else {
                $this->logSuccess("All required columns present");
            }
            
            // Check indexes
            $indexes = $this->pdo->query("SHOW INDEX FROM transfer_requests")->fetchAll(PDO::FETCH_ASSOC);
            $indexNames = array_column($indexes, 'Key_name');
            
            if (!in_array('idx_status', $indexNames)) {
                $this->logWarning("Missing index on 'status' column - may cause slow queries");
                $this->addFix("ADD INDEX idx_status (status)");
            }
            
            if (!in_array('idx_user_id', $indexNames)) {
                $this->logWarning("Missing index on 'user_id' column");
                $this->addFix("ADD INDEX idx_user_id (user_id)");
            }
            
            return true;
            
        } catch (PDOException $e) {
            $this->logCritical("Database error: " . $e->getMessage());
            $this->addFix("Check database credentials in config.php or .env file");
            return false;
        }
    }
    
    /**
     * Check if any transfer requests exist
     */
    private function testTransferRequestsExist() {
        $this->logTest("Transfer Requests Data");
        
        try {
            // Count total requests
            $total = $this->pdo->query("SELECT COUNT(*) FROM transfer_requests")->fetchColumn();
            $this->logInfo("Total transfer requests in database: $total");
            
            if ($total == 0) {
                $this->logWarning("No transfer requests found in database!");
                $this->addFix("Users need to create transfer requests, or seed sample data");
                return false;
            }
            
            // Count active requests
            $active = $this->pdo->query("
                SELECT COUNT(*) FROM transfer_requests 
                WHERE status IN ('active', 'open', 'pending')
            ")->fetchColumn();
            
            $this->logInfo("Active/Open/Pending requests: $active");
            
            if ($active == 0) {
                $this->logWarning("No active transfer requests found!");
                $this->addFix("Check request statuses - may all be expired, closed, or deleted");
                return false;
            }
            
            // Get sample request
            $sample = $this->pdo->query("
                SELECT tr.*, u.name, u.gender, u.profile_picture_url 
                FROM transfer_requests tr
                LEFT JOIN users u ON tr.user_id = u.id
                WHERE tr.status IN ('active', 'open', 'pending')
                LIMIT 1
            ")->fetch(PDO::FETCH_ASSOC);
            
            if ($sample) {
                $this->logSuccess("Sample request found (ID: {$sample['id']})");
                $this->logInfo("  User: {$sample['name']}");
                $this->logInfo("  Status: {$sample['status']}");
                $this->logInfo("  Created: {$sample['created_at']}");
                
                // Check for missing user data
                if (empty($sample['name'])) {
                    $this->logError("User name is empty for request {$sample['id']}");
                    $this->addFix("Check users table - ensure JOIN is working");
                }
            }
            
            return true;
            
        } catch (PDOException $e) {
            $this->logError("Query error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Test the transfer feed API endpoint directly
     */
    private function testTransferFeedAPI() {
        $this->logTest("Transfer Feed API Endpoint");
        
        $apiUrl = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . 
                  $_SERVER['HTTP_HOST'] . 
                  BASE_PATH . '/api/transfer/feed.php?page=1&limit=5&debug=1';
        
        $this->logInfo("Testing URL: $apiUrl");
        
        try {
            // Use file_get_contents with error suppression
            $context = stream_context_create([
                'http' => [
                    'timeout' => 10,
                    'ignore_errors' => true
                ]
            ]);
            
            $response = @file_get_contents($apiUrl, false, $context);
            
            if ($response === false) {
                $this->logError("API request failed - no response");
                $this->addFix("Check if api/transfer/feed.php file exists and is readable");
                return false;
            }
            
            // Check if response is valid JSON
            $data = json_decode($response, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->logError("API returned invalid JSON: " . json_last_error_msg());
                $this->logError("Response preview: " . substr($response, 0, 500));
                $this->addFix("Check api/transfer/feed.php for PHP errors or unexpected output");
                return false;
            }
            
            $this->logSuccess("API returned valid JSON");
            
            // Check response structure
            if (!isset($data['success'])) {
                $this->logWarning("Response missing 'success' field");
            }
            
            if (isset($data['success']) && $data['success'] === false) {
                $this->logError("API returned error: " . ($data['message'] ?? 'Unknown error'));
                $this->addFix("Check error message: " . ($data['message'] ?? 'No message'));
                return false;
            }
            
            if (!isset($data['data'])) {
                $this->logError("Response missing 'data' field");
                $this->addFix("API should return 'data' array with transfer requests");
                return false;
            }
            
            $transferCount = count($data['data']);
            $this->logSuccess("API returned $transferCount transfer requests");
            
            // Analyze first request
            if ($transferCount > 0) {
                $first = $data['data'][0];
                $this->logInfo("Sample transfer data:");
                $this->logInfo("  ID: " . ($first['id'] ?? 'MISSING'));
                $this->logInfo("  User Name: " . ($first['user_name'] ?? 'MISSING'));
                $this->logInfo("  Avatar URL: " . ($first['user_avatar'] ?? 'MISSING'));
                $this->logInfo("  Status: " . ($first['status'] ?? 'MISSING'));
                
                // Check for path issues in avatar
                if (isset($first['user_avatar'])) {
                    $avatar = $first['user_avatar'];
                    
                    if (strpos($avatar, '/api/serve-image.php') !== false) {
                        $this->logCritical("CRITICAL: Avatar URL contains /api/serve-image.php - This will cause 404!");
                        $this->addFix("Avatar URLs should use /serve-image.php (root level), not /api/serve-image.php");
                        $this->addFix("Fix in api/transfer/feed.php around line 119-140");
                    } elseif (strpos($avatar, '/serve-image.php') !== false && !strpos($avatar, 'http')) {
                        $this->logWarning("Avatar URL is relative: $avatar");
                        $this->logWarning("This MAY cause issues in AJAX context");
                        $this->addFix("Consider using absolute URLs with full domain");
                    } else {
                        $this->logSuccess("Avatar URL format looks correct");
                    }
                }
                
                // Check for missing required fields
                $requiredFields = ['id', 'user_id', 'user_name', 'user_avatar', 'status'];
                foreach ($requiredFields as $field) {
                    if (!isset($first[$field]) || empty($first[$field])) {
                        $this->logError("Missing required field: $field");
                    }
                }
            }
            
            return true;
            
        } catch (Exception $e) {
            $this->logError("API test exception: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Test image serving functionality
     */
    private function testImageServing() {
        $this->logTest("Image Serving System");
        
        // Check if serve-image.php exists
        $serveImagePath = __DIR__ . '/serve-image.php';
        
        if (!file_exists($serveImagePath)) {
            $this->logCritical("serve-image.php NOT FOUND at root level!");
            $this->addFix("Create serve-image.php in root directory (same level as index.php)");
            return false;
        }
        
        $this->logSuccess("serve-image.php exists at root level");
        
        // Check if avatars exist
        $maleAvatar = __DIR__ . '/assets/images/avatars/male.webp';
        $femaleAvatar = __DIR__ . '/assets/images/avatars/female.webp';
        
        if (!file_exists($maleAvatar)) {
            $this->logError("Male avatar missing: $maleAvatar");
            $this->addFix("Upload male.webp to assets/images/avatars/");
        } else {
            $this->logSuccess("Male avatar exists");
        }
        
        if (!file_exists($femaleAvatar)) {
            $this->logError("Female avatar missing: $femaleAvatar");
            $this->addFix("Upload female.webp to assets/images/avatars/");
        } else {
            $this->logSuccess("Female avatar exists");
        }
        
        // Test direct access
        $testUrl = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . 
                   $_SERVER['HTTP_HOST'] . 
                   BASE_PATH . '/serve-image.php?path=' . urlencode('/assets/images/avatars/male.webp');
        
        $this->logInfo("Testing image URL: $testUrl");
        
        $headers = @get_headers($testUrl);
        if ($headers && strpos($headers[0], '200') !== false) {
            $this->logSuccess("Image serving is working (HTTP 200)");
        } else {
            $this->logError("Image URL returns error: " . ($headers[0] ?? 'No response'));
            $this->addFix("Check file permissions on serve-image.php and assets directory");
        }
        
        return true;
    }
    
    /**
     * Test JavaScript target elements in dashboard pages
     */
    private function testJavaScriptTargets() {
        $this->logTest("JavaScript Target Elements");
        
        $dashboardFile = __DIR__ . '/views/dashboard/index.php';
        $browseFile = __DIR__ . '/views/dashboard/browse.php';
        
        $issues = [];
        
        // Check dashboard/index.php
        if (file_exists($dashboardFile)) {
            $content = file_get_contents($dashboardFile);
            
            // Check for feed-container
            if (strpos($content, 'getElementById(\'feed-container\')') !== false) {
                $this->logInfo("Dashboard JS looks for #feed-container");
                
                if (strpos($content, 'id="feed-container"') === false && 
                    strpos($content, 'id=\'feed-container\'') === false) {
                    $this->logCritical("CRITICAL: JavaScript targets #feed-container but HTML doesn't have it!");
                    $this->addFix("In views/dashboard/index.php around line 655: Change getElementById('feed-container') to getElementById('feed-results')");
                    $issues[] = 'dashboard-container-mismatch';
                } else {
                    $this->logSuccess("Container #feed-container found in HTML");
                }
            }
            
            // Check for feed-results
            if (strpos($content, 'id="feed-results"') !== false || strpos($content, 'id=\'feed-results\'') !== false) {
                $this->logInfo("HTML has #feed-results element");
            }
        }
        
        // Check browse.php
        if (file_exists($browseFile)) {
            $content = file_get_contents($browseFile);
            
            if (strpos($content, 'getElementById(\'resultsGrid\')') !== false) {
                if (strpos($content, 'id="resultsGrid"') === false) {
                    $this->logError("Browse page: JS targets #resultsGrid but element missing");
                    $issues[] = 'browse-container-mismatch';
                } else {
                    $this->logSuccess("Browse page container matches");
                }
            }
        }
        
        return empty($issues);
    }
    
    /**
     * Test CORS headers
     */
    private function testCorsHeaders() {
        $this->logTest("CORS Headers");
        
        $apiUrl = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . 
                  $_SERVER['HTTP_HOST'] . 
                  BASE_PATH . '/api/transfer/feed.php';
        
        $headers = @get_headers($apiUrl, 1);
        
        if (!$headers) {
            $this->logWarning("Could not retrieve headers from API");
            return false;
        }
        
        $hasCors = false;
        foreach ($headers as $key => $value) {
            if (stripos($key, 'Access-Control-Allow-Origin') !== false) {
                $hasCors = true;
                $this->logSuccess("CORS header present: $key = $value");
                break;
            }
        }
        
        if (!$hasCors) {
            $this->logWarning("No CORS headers found - may cause issues in some browsers");
            $this->addFix("CORS headers are set in ErrorHandler::setCorsHeaders() - ensure it's being called");
        }
        
        return true;
    }
    
    /**
     * Test error handler
     */
    private function testErrorHandler() {
        $this->logTest("Error Handler System");
        
        if (!class_exists('ErrorHandler')) {
            $this->logError("ErrorHandler class not found!");
            $this->addFix("Ensure includes/ErrorHandler.php exists and is autoloaded");
            return false;
        }
        
        $this->logSuccess("ErrorHandler class exists");
        
        // Check if error log file exists
        $logFile = __DIR__ . '/logs/api_errors.log';
        if (file_exists($logFile)) {
            $this->logSuccess("Error log file exists: $logFile");
            
            // Check recent errors
            $recentErrors = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($recentErrors) {
                $lastError = end($recentErrors);
                $this->logInfo("Last logged error: " . substr($lastError, 0, 100) . "...");
            }
        } else {
            $this->logWarning("Error log file doesn't exist yet (will be created on first error)");
        }
        
        return true;
    }
    
    /**
     * Test authentication
     */
    private function testAuthentication() {
        $this->logTest("Authentication System");
        
        if (!class_exists('Auth')) {
            $this->logError("Auth class not found!");
            return false;
        }
        
        $this->logSuccess("Auth class exists");
        
        // Check if user is logged in for this diagnostic run
        if (Auth::check()) {
            $user = Auth::user();
            $this->logInfo("Diagnostic running as logged-in user: " . $user['name']);
        } else {
            $this->logInfo("Diagnostic running without authentication (API should still work)");
        }
        
        return true;
    }
    
    /**
     * Test for infinite loading causes
     */
    private function testInfiniteLoadingCauses() {
        $this->logTest("Infinite Loading Issue Detection");
        
        $dashboardFile = __DIR__ . '/views/dashboard/index.php';
        $browseFile = __DIR__ . '/views/dashboard/browse.php';
        
        $causes = [];
        
        // Check for isLoading flag issues
        foreach ([$dashboardFile => 'dashboard', $browseFile => 'browse'] as $file => $page) {
            if (!file_exists($file)) continue;
            
            $content = file_get_contents($file);
            
            // Check if isLoading is properly reset on error
            if (strpos($content, 'isLoading = true') !== false) {
                $this->logInfo("$page uses isLoading flag");
                
                // Check if it's reset in catch block
                if (strpos($content, '.catch') !== false && strpos($content, 'isLoading = false') === false) {
                    $this->logWarning("$page may not reset isLoading in error handler");
                    $causes[] = "$page-isLoading-not-reset";
                    $this->addFix("Add 'isLoading = false;' in all .catch() blocks in $page");
                }
            }
            
            // Check if errors are displayed or hidden
            $errorCount = substr_count($content, 'showError') + substr_count($content, 'console.error');
            if ($errorCount === 0) {
                $this->logWarning("$page has no error display mechanism");
                $causes[] = "$page-no-error-display";
            } else {
                $this->logInfo("$page has $errorCount error handling statements");
            }
        }
        
        if (empty($causes)) {
            $this->logSuccess("No obvious infinite loading causes detected");
        } else {
            $this->logError("Found " . count($causes) . " potential infinite loading causes");
        }
        
        return empty($causes);
    }
    
    /**
     * Test data format from API
     */
    private function testDataFormat() {
        $this->logTest("API Data Format Validation");
        
        try {
            // Make direct database query like the API does
            $stmt = $this->pdo->prepare("
                SELECT 
                    tr.id,
                    tr.user_id,
                    tr.status,
                    u.name as user_name,
                    u.gender,
                    u.profile_picture_url,
                    u.avatar_url
                FROM transfer_requests tr
                INNER JOIN users u ON tr.user_id = u.id
                WHERE tr.status IN ('active', 'open', 'pending')
                LIMIT 1
            ");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$result) {
                $this->logWarning("No results from query (no active transfer requests)");
                return false;
            }
            
            $this->logSuccess("Successfully queried transfer request data");
            
            // Check for null values
            $nullFields = [];
            foreach ($result as $key => $value) {
                if ($value === null) {
                    $nullFields[] = $key;
                }
            }
            
            if (!empty($nullFields)) {
                $this->logWarning("Null fields in data: " . implode(', ', $nullFields));
                $this->addFix("Ensure all required fields have default values or are properly populated");
            }
            
            // Check gender value
            $gender = strtolower($result['gender'] ?? '');
            if (!in_array($gender, ['male', 'female'])) {
                $this->logError("Invalid gender value: '$gender' (should be 'male' or 'female')");
                $this->addFix("Update users table to ensure gender is either 'male' or 'female'");
            }
            
            return true;
            
        } catch (PDOException $e) {
            $this->logError("Data format test query failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Logging methods
     */
    private function logSection($message) {
        $this->results[] = [
            'type' => 'section',
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    private function logTest($message) {
        $this->results[] = [
            'type' => 'test',
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    private function logSuccess($message) {
        $this->results[] = [
            'type' => 'success',
            'message' => $message
        ];
    }
    
    private function logInfo($message) {
        $this->results[] = [
            'type' => 'info',
            'message' => $message
        ];
    }
    
    private function logWarning($message) {
        $this->warnings[] = $message;
        $this->results[] = [
            'type' => 'warning',
            'message' => $message
        ];
    }
    
    private function logError($message) {
        $this->errors[] = $message;
        $this->results[] = [
            'type' => 'error',
            'message' => $message
        ];
    }
    
    private function logCritical($message) {
        $this->criticalIssues[] = $message;
        $this->results[] = [
            'type' => 'critical',
            'message' => $message
        ];
    }
    
    private function addFix($fix) {
        if (!in_array($fix, $this->fixes)) {
            $this->fixes[] = $fix;
        }
    }
    
    /**
     * Generate comprehensive report
     */
    private function generateReport() {
        return [
            'results' => $this->results,
            'summary' => [
                'total_tests' => count(array_filter($this->results, function($r) { 
                    return $r['type'] === 'test'; 
                })),
                'critical_issues' => count($this->criticalIssues),
                'errors' => count($this->errors),
                'warnings' => count($this->warnings),
                'status' => empty($this->criticalIssues) && empty($this->errors) ? 'HEALTHY' : 'ISSUES_FOUND'
            ],
            'critical_issues' => $this->criticalIssues,
            'errors' => $this->errors,
            'warnings' => $this->warnings,
            'recommended_fixes' => $this->fixes,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
}

// Run diagnostic
$diagnostic = new TransferFeedDiagnostic($pdo);
$report = $diagnostic->runFullDiagnostic();

// Output results
if ($jsonOutput) {
    echo json_encode($report, JSON_PRETTY_PRINT);
    exit;
}

// HTML output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Feed Diagnostic Tool - iTransfer Namibia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .log-section { @apply text-2xl font-bold text-blue-900 border-b-4 border-blue-500 pb-2 mb-4 mt-8; }
        .log-test { @apply text-xl font-semibold text-gray-800 bg-gray-100 px-4 py-2 rounded-lg mb-2 mt-4; }
        .log-success { @apply text-green-700 bg-green-50 px-4 py-2 rounded border-l-4 border-green-500 mb-1; }
        .log-info { @apply text-blue-700 bg-blue-50 px-4 py-2 rounded border-l-4 border-blue-400 mb-1 ml-4; }
        .log-warning { @apply text-yellow-800 bg-yellow-50 px-4 py-2 rounded border-l-4 border-yellow-500 mb-1 font-semibold; }
        .log-error { @apply text-red-700 bg-red-50 px-4 py-2 rounded border-l-4 border-red-500 mb-1 font-bold; }
        .log-critical { @apply text-white bg-red-600 px-4 py-2 rounded border-l-4 border-red-900 mb-1 font-bold shadow-lg; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="max-w-6xl mx-auto p-6">
        <!-- Header -->
        <div class="bg-white rounded-2xl shadow-xl p-8 mb-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-blue-700 rounded-xl flex items-center justify-center">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Transfer Feed Diagnostic Tool</h1>
                    <p class="text-gray-600">Comprehensive analysis of API endpoints and error detection</p>
                </div>
            </div>
            
            <!-- Summary Cards -->
            <div class="grid grid-cols-4 gap-4 mt-6">
                <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-4 border border-blue-200">
                    <div class="text-blue-600 text-sm font-semibold uppercase tracking-wide mb-1">Total Tests</div>
                    <div class="text-3xl font-bold text-blue-900"><?= $report['summary']['total_tests'] ?></div>
                </div>
                <div class="bg-gradient-to-br from-red-50 to-red-100 rounded-xl p-4 border border-red-200">
                    <div class="text-red-600 text-sm font-semibold uppercase tracking-wide mb-1">Critical Issues</div>
                    <div class="text-3xl font-bold text-red-900"><?= $report['summary']['critical_issues'] ?></div>
                </div>
                <div class="bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl p-4 border border-orange-200">
                    <div class="text-orange-600 text-sm font-semibold uppercase tracking-wide mb-1">Errors</div>
                    <div class="text-3xl font-bold text-orange-900"><?= $report['summary']['errors'] ?></div>
                </div>
                <div class="bg-gradient-to-br from-yellow-50 to-yellow-100 rounded-xl p-4 border border-yellow-200">
                    <div class="text-yellow-700 text-sm font-semibold uppercase tracking-wide mb-1">Warnings</div>
                    <div class="text-3xl font-bold text-yellow-900"><?= $report['summary']['warnings'] ?></div>
                </div>
            </div>
            
            <!-- Overall Status -->
            <div class="mt-6 p-4 rounded-xl <?= $report['summary']['status'] === 'HEALTHY' ? 'bg-green-100 border-2 border-green-500' : 'bg-red-100 border-2 border-red-500' ?>">
                <div class="flex items-center gap-3">
                    <?php if ($report['summary']['status'] === 'HEALTHY'): ?>
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div>
                            <div class="text-xl font-bold text-green-900">System Status: HEALTHY</div>
                            <div class="text-green-700">All critical systems are functioning properly</div>
                        </div>
                    <?php else: ?>
                        <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div>
                            <div class="text-xl font-bold text-red-900">System Status: ISSUES FOUND</div>
                            <div class="text-red-700">Review the diagnostic results below for details</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Detailed Results -->
        <div class="bg-white rounded-2xl shadow-xl p-8 mb-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Detailed Diagnostic Results</h2>
            <div class="space-y-1 font-mono text-sm">
                <?php foreach ($report['results'] as $result): ?>
                    <div class="log-<?= $result['type'] ?>">
                        <?php if ($result['type'] === 'section'): ?>
                            <div class="flex items-center gap-2">
                                <span><?= htmlspecialchars($result['message']) ?></span>
                                <span class="text-xs text-gray-500">[<?= $result['timestamp'] ?>]</span>
                            </div>
                        <?php elseif ($result['type'] === 'test'): ?>
                            🔍 <?= htmlspecialchars($result['message']) ?>
                        <?php elseif ($result['type'] === 'success'): ?>
                            ✅ <?= htmlspecialchars($result['message']) ?>
                        <?php elseif ($result['type'] === 'info'): ?>
                            ℹ️ <?= htmlspecialchars($result['message']) ?>
                        <?php elseif ($result['type'] === 'warning'): ?>
                            ⚠️ WARNING: <?= htmlspecialchars($result['message']) ?>
                        <?php elseif ($result['type'] === 'error'): ?>
                            ❌ ERROR: <?= htmlspecialchars($result['message']) ?>
                        <?php elseif ($result['type'] === 'critical'): ?>
                            🚨 CRITICAL: <?= htmlspecialchars($result['message']) ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Recommended Fixes -->
        <?php if (!empty($report['recommended_fixes'])): ?>
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-2xl shadow-xl p-8 border-2 border-blue-300">
            <h2 class="text-2xl font-bold text-blue-900 mb-4 flex items-center gap-3">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path>
                </svg>
                Recommended Fixes
            </h2>
            <ol class="space-y-3">
                <?php foreach ($report['recommended_fixes'] as $index => $fix): ?>
                    <li class="bg-white rounded-lg p-4 border-l-4 border-blue-500 shadow">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center font-bold flex-shrink-0">
                                <?= $index + 1 ?>
                            </div>
                            <div class="flex-1">
                                <p class="text-gray-900 font-medium"><?= htmlspecialchars($fix) ?></p>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
        <?php endif; ?>
        
        <!-- Actions -->
        <div class="mt-6 flex gap-4">
            <button onclick="location.reload()" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl transition shadow-lg">
                🔄 Run Diagnostic Again
            </button>
            <a href="<?= BASE_PATH ?>/dashboard" class="px-6 py-3 bg-gray-600 hover:bg-gray-700 text-white font-bold rounded-xl transition shadow-lg">
                👀 View Dashboard
            </a>
            <a href="?format=json" class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl transition shadow-lg">
                📊 Export as JSON
            </a>
        </div>
        
        <!-- Footer -->
        <div class="mt-8 text-center text-gray-500 text-sm">
            <p>Diagnostic completed at <?= $report['timestamp'] ?></p>
            <p class="mt-1">iTransfer Namibia &copy; 2026 - Transfer Feed Diagnostic Tool v1.0</p>
        </div>
    </div>
</body>
</html>
