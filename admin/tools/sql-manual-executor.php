<?php
/**
 * Manual SQL Script Executor
 * Simple, no-frills SQL execution tool for database fixes
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check admin access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /login');
    exit;
}

$message = '';
$results = [];
$executionTime = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['execute_sql'])) {
    $sqlScript = $_POST['sql_script'] ?? '';
    $confirmText = $_POST['confirm_text'] ?? '';
    
    if ($confirmText !== 'EXECUTE') {
        $message = '<div class="bg-red-100 text-red-700 p-4 rounded-lg">You must type EXECUTE to confirm</div>';
    } elseif (empty($sqlScript)) {
        $message = '<div class="bg-red-100 text-red-700 p-4 rounded-lg">SQL script is empty</div>';
    } else {
        $startTime = microtime(true);
        
        try {
            // Split SQL into individual statements
            $statements = array_filter(array_map('trim', explode(';', $sqlScript)));
            
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($statements as $index => $statement) {
                // Skip comments and empty statements
                if (empty($statement) || strpos($statement, '--') === 0 || strpos($statement, '/*') === 0) {
                    continue;
                }
                
                try {
                    $result = $pdo->exec($statement);
                    $results[] = [
                        'statement' => substr($statement, 0, 200) . (strlen($statement) > 200 ? '...' : ''),
                        'status' => 'success',
                        'affected_rows' => $result !== false ? $result : 0
                    ];
                    $successCount++;
                } catch (PDOException $e) {
                    $results[] = [
                        'statement' => substr($statement, 0, 200) . (strlen($statement) > 200 ? '...' : ''),
                        'status' => 'error',
                        'error' => $e->getMessage()
                    ];
                    $errorCount++;
                }
            }
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            if ($errorCount === 0) {
                $message = '<div class="bg-green-100 text-green-700 p-4 rounded-lg">
                    ✓ Executed ' . $successCount . ' statements successfully in ' . $executionTime . 'ms
                </div>';
            } else {
                $message = '<div class="bg-yellow-100 text-yellow-700 p-4 rounded-lg">
                    ⚠ Completed with ' . $successCount . ' successes and ' . $errorCount . ' errors in ' . $executionTime . 'ms
                </div>';
            }
            
        } catch (Exception $e) {
            $message = '<div class="bg-red-100 text-red-700 p-4 rounded-lg">
                Critical error: ' . htmlspecialchars($e->getMessage()) . '
            </div>';
        }
    }
}

// Load the default SQL script
$defaultSQL = '';
$sqlFile = __DIR__ . '/../../scripts/database_fixes_correct.sql';
if (file_exists($sqlFile)) {
    $defaultSQL = file_get_contents($sqlFile);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manual SQL Executor - iTransfer Namibia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-100">
    <div class="min-h-screen p-4">
        <div class="max-w-6xl mx-auto">
            <!-- Header -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Manual SQL Executor</h1>
                        <p class="text-gray-600 mt-1">Execute database fix scripts manually</p>
                    </div>
                    <a href="/admin/dashboard" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                        <i data-lucide="arrow-left" class="w-4 h-4 inline mr-2"></i>
                        Back to Dashboard
                    </a>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="mb-6"><?php echo $message; ?></div>
            <?php endif; ?>

            <!-- SQL Form -->
            <form method="POST" class="bg-white rounded-lg shadow-md p-6 mb-6">
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">SQL Script</label>
                    <textarea name="sql_script" rows="20" class="w-full p-4 border border-gray-300 rounded-lg font-mono text-sm" placeholder="Paste your SQL script here..."><?php echo htmlspecialchars($defaultSQL); ?></textarea>
                </div>

                <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                    <p class="text-yellow-800 font-semibold mb-2">⚠ Safety Confirmation Required</p>
                    <p class="text-yellow-700 text-sm mb-3">This will execute SQL directly on your database. Type <strong>EXECUTE</strong> below to confirm.</p>
                    <input type="text" name="confirm_text" class="px-4 py-2 border border-yellow-300 rounded-lg w-64" placeholder="Type EXECUTE" required>
                </div>

                <button type="submit" name="execute_sql" class="px-6 py-3 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700">
                    <i data-lucide="play" class="w-5 h-5 inline mr-2"></i>
                    Execute SQL Script
                </button>
            </form>

            <!-- Results -->
            <?php if (!empty($results)): ?>
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">Execution Results</h2>
                <div class="space-y-3">
                    <?php foreach ($results as $index => $result): ?>
                    <div class="border rounded-lg p-4 <?php echo $result['status'] === 'success' ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200'; ?>">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="font-mono text-sm text-gray-700 mb-2"><?php echo htmlspecialchars($result['statement']); ?></div>
                                <?php if ($result['status'] === 'success'): ?>
                                    <div class="text-green-700 text-sm">✓ Success (<?php echo $result['affected_rows']; ?> rows affected)</div>
                                <?php else: ?>
                                    <div class="text-red-700 text-sm">✗ Error: <?php echo htmlspecialchars($result['error']); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
