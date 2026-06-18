<?php
/**
 * Web-Based Phase Assignment Fix Tool
 * Provides browser interface to run diagnostic and fix SQL scripts
 */

require_once '../../config.php';
require_once '../../includes/db.php';

// Authentication check
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die('Access denied. Admin only.');
}

$db = Database::getInstance()->getConnection();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        $action = $_POST['action'];
        
        if ($action === 'run_diagnostic') {
            $sql = file_get_contents(__DIR__ . '/../../sql/01_DIAGNOSTIC_ALL_USERS.sql');
            $results = executeSQLScript($db, $sql);
            echo json_encode(['success' => true, 'results' => $results]);
            
        } elseif ($action === 'run_fix') {
            $sql = file_get_contents(__DIR__ . '/../../sql/02_GLOBAL_FIX_ALL_USERS.sql');
            $results = executeSQLScript($db, $sql);
            echo json_encode(['success' => true, 'results' => $results]);
            
        } elseif ($action === 'run_verification') {
            $sql = file_get_contents(__DIR__ . '/../../sql/03_VERIFICATION_ALL_USERS.sql');
            $results = executeSQLScript($db, $sql);
            echo json_encode(['success' => true, 'results' => $results]);
            
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    
    exit;
}

function executeSQLScript($db, $sql) {
    $results = [];
    
    // Split by semicolons (basic approach)
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            return !empty($stmt) && 
                   !preg_match('/^--/', $stmt) && 
                   !preg_match('/^\/\*/', $stmt);
        }
    );
    
    foreach ($statements as $statement) {
        if (empty($statement)) continue;
        
        try {
            // Skip SET and variable declarations for simplicity
            if (preg_match('/^(SET|START|COMMIT|DEALLOCATE)/i', $statement)) {
                continue;
            }
            
            $stmt = $db->query($statement);
            
            if ($stmt) {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    $results[] = [
                        'query' => substr($statement, 0, 100) . '...',
                        'rows' => $rows
                    ];
                }
            }
            
        } catch (PDOException $e) {
            $results[] = [
                'error' => $e->getMessage(),
                'query' => substr($statement, 0, 200)
            ];
        }
    }
    
    return $results;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phase Assignment Fix Tool - iTransfer Namibia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50">
    <div class="min-h-screen p-8">
        <div class="max-w-6xl mx-auto">
            <!-- Header -->
            <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900">Phase Assignment Fix Tool</h1>
                        <p class="text-slate-600 mt-1">Global database repair for teacher phase/grade/subject assignments</p>
                    </div>
                    <a href="../dashboard.php" class="text-indigo-600 hover:text-indigo-700 font-medium">
                        ← Back to Admin
                    </a>
                </div>
            </div>

            <!-- Instructions -->
            <div class="bg-blue-50 border-2 border-blue-200 rounded-xl p-6 mb-6">
                <div class="flex items-start gap-3">
                    <i data-lucide="info" class="w-6 h-6 text-blue-600 flex-shrink-0 mt-1"></i>
                    <div>
                        <h3 class="font-bold text-blue-900 mb-2">How to Use This Tool</h3>
                        <ol class="text-sm text-blue-800 space-y-1 list-decimal list-inside">
                            <li><strong>Step 1:</strong> Run Diagnostic to see current problems</li>
                            <li><strong>Step 2:</strong> Review the diagnostic results carefully</li>
                            <li><strong>Step 3:</strong> Click "Run Global Fix" to repair all users</li>
                            <li><strong>Step 4:</strong> Run Verification to confirm success</li>
                        </ol>
                        <p class="text-sm text-blue-700 mt-3">
                            <strong>Important:</strong> The fix creates automatic backups. Safe to run multiple times.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="grid md:grid-cols-3 gap-4 mb-6">
                <button onclick="runScript('diagnostic')" 
                        class="bg-white border-2 border-slate-300 hover:border-blue-500 rounded-xl p-6 text-left transition-all group">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                            <i data-lucide="search" class="w-6 h-6 text-blue-600"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-lg">1. Diagnostic</h3>
                    </div>
                    <p class="text-sm text-slate-600">Analyze current database state and identify issues</p>
                </button>

                <button onclick="runScript('fix')" 
                        class="bg-white border-2 border-slate-300 hover:border-emerald-500 rounded-xl p-6 text-left transition-all group">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                            <i data-lucide="wrench" class="w-6 h-6 text-emerald-600"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-lg">2. Run Fix</h3>
                    </div>
                    <p class="text-sm text-slate-600">Execute global repair for all users</p>
                </button>

                <button onclick="runScript('verification')" 
                        class="bg-white border-2 border-slate-300 hover:border-purple-500 rounded-xl p-6 text-left transition-all group">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                            <i data-lucide="check-circle" class="w-6 h-6 text-purple-600"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-lg">3. Verify</h3>
                    </div>
                    <p class="text-sm text-slate-600">Confirm the fix was successful</p>
                </button>
            </div>

            <!-- Loading Indicator -->
            <div id="loading" class="hidden bg-white rounded-xl shadow-sm p-8 text-center">
                <div class="inline-block animate-spin rounded-full h-12 w-12 border-4 border-slate-200 border-t-indigo-600 mb-4"></div>
                <p class="text-slate-600 font-medium">Processing... This may take up to 60 seconds</p>
            </div>

            <!-- Results Container -->
            <div id="results" class="hidden bg-white rounded-xl shadow-sm p-6">
                <h3 class="text-xl font-bold text-slate-900 mb-4">Results</h3>
                <div id="results-content" class="space-y-4"></div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        async function runScript(type) {
            const loading = document.getElementById('loading');
            const results = document.getElementById('results');
            const resultsContent = document.getElementById('results-content');

            // Show loading
            loading.classList.remove('hidden');
            results.classList.add('hidden');

            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=run_${type}`
                });

                const data = await response.json();

                if (data.success) {
                    resultsContent.innerHTML = renderResults(data.results);
                    results.classList.remove('hidden');
                } else {
                    resultsContent.innerHTML = `
                        <div class="bg-red-50 border-2 border-red-200 rounded-xl p-4">
                            <p class="text-red-800 font-medium">Error: ${data.error}</p>
                        </div>
                    `;
                    results.classList.remove('hidden');
                }

            } catch (error) {
                resultsContent.innerHTML = `
                    <div class="bg-red-50 border-2 border-red-200 rounded-xl p-4">
                        <p class="text-red-800 font-medium">Error: ${error.message}</p>
                    </div>
                `;
                results.classList.remove('hidden');
            } finally {
                loading.classList.add('hidden');
            }
        }

        function renderResults(results) {
            if (!results || results.length === 0) {
                return '<p class="text-slate-500">No results returned</p>';
            }

            return results.map(result => {
                if (result.error) {
                    return `
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <p class="text-sm text-red-800 font-mono">${result.error}</p>
                            <p class="text-xs text-red-600 mt-1">${result.query}</p>
                        </div>
                    `;
                }

                if (result.rows && result.rows.length > 0) {
                    const table = `
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        ${Object.keys(result.rows[0]).map(key => 
                                            `<th class="px-4 py-2 text-left text-xs font-medium text-slate-700 uppercase tracking-wider">${key}</th>`
                                        ).join('')}
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-slate-200">
                                    ${result.rows.map(row => `
                                        <tr>
                                            ${Object.values(row).map(val => 
                                                `<td class="px-4 py-2 text-sm text-slate-900">${val !== null ? val : '<span class="text-slate-400">NULL</span>'}</td>`
                                            ).join('')}
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    `;
                    return `<div class="border border-slate-200 rounded-lg overflow-hidden">${table}</div>`;
                }

                return '';
            }).join('');
        }
    </script>
</body>
</html>
