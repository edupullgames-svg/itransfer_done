<?php
/**
 * SQL Script Executor
 * Secure tool to execute SQL scripts with proper error handling
 * WARNING: This is a powerful tool - use with caution!
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
requireAdminAccess();

$pageTitle = 'SQL Script Executor';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - iTransfer Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen p-6">
        <div class="max-w-7xl mx-auto">
            <!-- Header -->
            <div class="bg-gradient-to-r from-red-600 to-orange-600 rounded-xl shadow-lg p-6 mb-6 text-white">
                <div class="flex items-start justify-between">
                    <div>
                        <h1 class="text-3xl font-bold flex items-center gap-3">
                            <i data-lucide="alert-triangle" class="w-8 h-8"></i>
                            <?= $pageTitle ?>
                        </h1>
                        <p class="text-red-100 mt-2">Execute SQL scripts directly on the database. Use with extreme caution!</p>
                        <div class="mt-3 bg-red-900/30 rounded-lg p-3 text-sm">
                            <p class="font-semibold mb-1">⚠️ Security Warning:</p>
                            <ul class="list-disc list-inside space-y-1 text-red-100">
                                <li>Always backup your database before running scripts</li>
                                <li>Test scripts on a development environment first</li>
                                <li>Scripts cannot be undone - proceed carefully</li>
                            </ul>
                        </div>
                    </div>
                    <a href="<?= BASE_PATH ?>/admin/dashboard.php" class="px-4 py-2 bg-white text-red-600 rounded-lg hover:bg-red-50 font-bold">
                        Back to Dashboard
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- SQL Editor -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-xl shadow-lg p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-xl font-bold text-gray-900">SQL Script</h2>
                            <div class="flex gap-2">
                                <button onclick="loadDatabaseFixScript()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium flex items-center gap-2">
                                    <i data-lucide="file-text" class="w-4 h-4"></i>
                                    Load database_fixes.sql
                                </button>
                                <button onclick="clearScript()" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 text-sm font-medium">
                                    Clear
                                </button>
                            </div>
                        </div>

                        <textarea 
                            id="sql-script" 
                            class="w-full h-96 font-mono text-sm p-4 border-2 border-gray-300 rounded-lg focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                            placeholder="-- Paste your SQL script here...
-- Example:
-- ALTER TABLE users ADD COLUMN new_field VARCHAR(255);
-- UPDATE users SET new_field = 'default' WHERE new_field IS NULL;"
                        ></textarea>

                        <div class="mt-4 flex items-center gap-3">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" id="dry-run" class="w-5 h-5 text-blue-600 rounded border-gray-300 focus:ring-2 focus:ring-blue-500">
                                <span class="text-sm font-medium text-gray-700">Dry Run (Preview only, don't execute)</span>
                            </label>
                        </div>

                        <div class="mt-4 flex gap-3">
                            <button onclick="executeScript()" id="execute-btn" class="flex-1 px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 font-bold flex items-center justify-center gap-2">
                                <i data-lucide="play" class="w-5 h-5"></i>
                                Execute Script
                            </button>
                            <button onclick="validateScript()" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-bold flex items-center gap-2">
                                <i data-lucide="check-circle" class="w-5 h-5"></i>
                                Validate
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Info Panel -->
                <div class="space-y-6">
                    <!-- Database Info -->
                    <div class="bg-white rounded-xl shadow-lg p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i data-lucide="database" class="w-5 h-5 text-blue-600"></i>
                            Database Info
                        </h3>
                        <div class="space-y-3 text-sm">
                            <div>
                                <span class="text-gray-600">Host:</span>
                                <span class="font-mono font-semibold text-gray-900 ml-2"><?= htmlspecialchars(DB_HOST) ?></span>
                            </div>
                            <div>
                                <span class="text-gray-600">Database:</span>
                                <span class="font-mono font-semibold text-gray-900 ml-2"><?= htmlspecialchars(DB_NAME) ?></span>
                            </div>
                            <div>
                                <span class="text-gray-600">User:</span>
                                <span class="font-mono font-semibold text-gray-900 ml-2"><?= htmlspecialchars(DB_USER) ?></span>
                            </div>
                            <div id="db-version" class="text-gray-600">Loading version...</div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="bg-white rounded-xl shadow-lg p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">Quick Actions</h3>
                        <div class="space-y-2">
                            <button onclick="checkTables()" class="w-full px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium text-left flex items-center gap-2">
                                <i data-lucide="table" class="w-4 h-4"></i>
                                Check Critical Tables
                            </button>
                            <button onclick="checkIndexes()" class="w-full px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium text-left flex items-center gap-2">
                                <i data-lucide="zap" class="w-4 h-4"></i>
                                Check Indexes
                            </button>
                            <button onclick="checkPlans()" class="w-full px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium text-left flex items-center gap-2">
                                <i data-lucide="credit-card" class="w-4 h-4"></i>
                                Verify Plans
                            </button>
                        </div>
                    </div>

                    <!-- Execution History -->
                    <div class="bg-white rounded-xl shadow-lg p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">Execution History</h3>
                        <div id="history" class="space-y-2 text-sm text-gray-600">
                            <p class="text-gray-400 italic">No scripts executed yet</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Results Panel -->
            <div id="results-panel" class="mt-6 hidden">
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-xl font-bold text-gray-900">Execution Results</h2>
                        <button onclick="clearResults()" class="text-gray-500 hover:text-gray-700">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                    <div id="results" class="space-y-4"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const BASE_PATH = '<?= BASE_PATH ?>';
        let executionHistory = [];

        document.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();
            loadDatabaseVersion();
        });

        async function loadDatabaseVersion() {
            try {
                const response = await fetch('<?= BASE_PATH ?>/admin/tools/api/sql-executor-api.php?action=version');
                const data = await response.json();
                if (data.success) {
                    document.getElementById('db-version').innerHTML = `<span class="text-gray-600">Version:</span> <span class="font-mono font-semibold text-gray-900 ml-2">${data.version}</span>`;
                }
            } catch (error) {
                console.error('[v0] Error loading database version:', error);
            }
        }

        function loadDatabaseFixScript() {
            console.log('[v0] Loading database_fixes.sql script');
            fetch('<?= BASE_PATH ?>/scripts/database_fixes.sql')
                .then(response => response.text())
                .then(sql => {
                    document.getElementById('sql-script').value = sql;
                    showNotification('Database fix script loaded successfully', 'success');
                })
                .catch(error => {
                    console.error('[v0] Error loading script:', error);
                    showNotification('Failed to load script: ' + error.message, 'error');
                });
        }

        function clearScript() {
            if (confirm('Clear the SQL script?')) {
                document.getElementById('sql-script').value = '';
            }
        }

        async function validateScript() {
            const script = document.getElementById('sql-script').value.trim();
            if (!script) {
                showNotification('Please enter a SQL script', 'warning');
                return;
            }

            console.log('[v0] Validating SQL script');
            const statements = script.split(';').filter(s => s.trim());
            
            showResults([{
                type: 'info',
                message: `Script contains ${statements.length} SQL statements`,
                details: statements.slice(0, 5).map(s => s.trim().substring(0, 100) + '...')
            }]);
        }

        async function executeScript() {
            const script = document.getElementById('sql-script').value.trim();
            const dryRun = document.getElementById('dry-run').checked;

            if (!script) {
                showNotification('Please enter a SQL script', 'warning');
                return;
            }

            const confirmMsg = dryRun 
                ? 'Run script in DRY RUN mode (no changes will be made)?' 
                : '⚠️ EXECUTE THIS SCRIPT?\n\nThis will make permanent changes to your database!\n\nType "EXECUTE" to confirm:';

            if (dryRun) {
                if (!confirm(confirmMsg)) return;
            } else {
                const userInput = prompt(confirmMsg);
                if (userInput !== 'EXECUTE') {
                    showNotification('Execution cancelled', 'info');
                    return;
                }
            }

            const btn = document.getElementById('execute-btn');
            btn.disabled = true;
            btn.innerHTML = '<div class="animate-spin rounded-full h-5 w-5 border-b-2 border-white mr-2"></div> Executing...';

            console.log('[v0] Executing SQL script, dry_run:', dryRun);

            try {
                const response = await fetch('<?= BASE_PATH ?>/admin/tools/api/sql-executor-api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'execute',
                        script: script,
                        dry_run: dryRun
                    })
                });

                const data = await response.json();
                console.log('[v0] Execution result:', data);

                if (data.success) {
                    showResults(data.results);
                    addToHistory(dryRun ? 'Dry Run' : 'Executed', data.results.length + ' statements', true);
                    if (!dryRun) {
                        showNotification('Script executed successfully!', 'success');
                    } else {
                        showNotification('Dry run completed - no changes made', 'info');
                    }
                } else {
                    showResults([{
                        type: 'error',
                        message: data.message,
                        details: data.details || []
                    }]);
                    addToHistory(dryRun ? 'Dry Run Failed' : 'Failed', data.message, false);
                    showNotification('Execution failed: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('[v0] Execution error:', error);
                showResults([{
                    type: 'error',
                    message: 'Network error: ' + error.message
                }]);
                showNotification('Execution error: ' + error.message, 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i data-lucide="play" class="w-5 h-5"></i> Execute Script';
                lucide.createIcons();
            }
        }

        async function checkTables() {
            console.log('[v0] Checking critical tables');
            const response = await fetch('<?= BASE_PATH ?>/admin/tools/api/sql-executor-api.php?action=check_tables');
            const data = await response.json();
            showResults(data.results || [data]);
        }

        async function checkIndexes() {
            console.log('[v0] Checking indexes');
            const response = await fetch('<?= BASE_PATH ?>/admin/tools/api/sql-executor-api.php?action=check_indexes');
            const data = await response.json();
            showResults(data.results || [data]);
        }

        async function checkPlans() {
            console.log('[v0] Checking subscription plans');
            const response = await fetch('<?= BASE_PATH ?>/admin/tools/api/sql-executor-api.php?action=check_plans');
            const data = await response.json();
            showResults(data.results || [data]);
        }

        function showResults(results) {
            const panel = document.getElementById('results-panel');
            const container = document.getElementById('results');
            
            panel.classList.remove('hidden');
            container.innerHTML = '';

            results.forEach(result => {
                const colors = {
                    success: 'border-green-500 bg-green-50',
                    error: 'border-red-500 bg-red-50',
                    warning: 'border-yellow-500 bg-yellow-50',
                    info: 'border-blue-500 bg-blue-50'
                };

                const icons = {
                    success: 'check-circle',
                    error: 'x-circle',
                    warning: 'alert-triangle',
                    info: 'info'
                };

                const iconColors = {
                    success: 'text-green-600',
                    error: 'text-red-600',
                    warning: 'text-yellow-600',
                    info: 'text-blue-600'
                };

                const card = document.createElement('div');
                card.className = `border-l-4 ${colors[result.type]} p-4 rounded`;
                card.innerHTML = `
                    <div class="flex items-start gap-3">
                        <i data-lucide="${icons[result.type]}" class="w-5 h-5 ${iconColors[result.type]} flex-shrink-0 mt-1"></i>
                        <div class="flex-1">
                            <p class="font-semibold text-gray-900">${result.message}</p>
                            ${result.details ? `
                                <details class="mt-2">
                                    <summary class="cursor-pointer text-sm text-gray-600 hover:text-gray-900">View Details</summary>
                                    <pre class="mt-2 text-xs bg-white p-3 rounded border overflow-x-auto">${typeof result.details === 'string' ? result.details : JSON.stringify(result.details, null, 2)}</pre>
                                </details>
                            ` : ''}
                        </div>
                    </div>
                `;
                container.appendChild(card);
            });

            lucide.createIcons();
        }

        function clearResults() {
            document.getElementById('results-panel').classList.add('hidden');
        }

        function addToHistory(action, details, success) {
            const historyItem = {
                timestamp: new Date().toLocaleString(),
                action,
                details,
                success
            };
            executionHistory.unshift(historyItem);
            executionHistory = executionHistory.slice(0, 5);

            const historyContainer = document.getElementById('history');
            historyContainer.innerHTML = executionHistory.map(item => `
                <div class="flex items-start gap-2 text-xs ${item.success ? 'text-green-700' : 'text-red-700'}">
                    <i data-lucide="${item.success ? 'check' : 'x'}" class="w-3 h-3 mt-0.5"></i>
                    <div>
                        <div class="font-semibold">${item.action}</div>
                        <div class="text-gray-600">${item.details}</div>
                        <div class="text-gray-400">${item.timestamp}</div>
                    </div>
                </div>
            `).join('');
            lucide.createIcons();
        }

        function showNotification(message, type) {
            // Simple notification - you can enhance this
            const bgColors = {
                success: 'bg-green-600',
                error: 'bg-red-600',
                warning: 'bg-yellow-600',
                info: 'bg-blue-600'
            };

            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 ${bgColors[type]} text-white px-6 py-3 rounded-lg shadow-lg z-50 animate-slide-in`;
            notification.textContent = message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.opacity = '0';
                notification.style.transition = 'opacity 0.3s';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
    </script>

    <style>
        @keyframes slide-in {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        .animate-slide-in {
            animation: slide-in 0.3s ease-out;
        }
    </style>
</body>
</html>
