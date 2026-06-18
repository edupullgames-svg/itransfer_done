<?php
require_once '../../config.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin_auth.php';

$pageTitle = "Match System Diagnostics";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - iTransfer Namibia Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .status-pulse { animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: .5; }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 min-h-screen">
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-4xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">
                        Match System Diagnostics
                    </h1>
                    <p class="text-slate-600 mt-2">Comprehensive health check and error tracking</p>
                </div>
                <button onclick="runDiagnostics()" class="px-6 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-lg font-medium hover:shadow-lg transform hover:scale-105 transition-all duration-200">
                    <span id="scan-btn-text">🔍 Run Diagnostics</span>
                </button>
            </div>
        </div>

        <!-- Status Overview Cards -->
        <div id="status-cards" class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8" style="display: none;">
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-600 text-sm font-medium">System Status</p>
                        <p id="status-value" class="text-2xl font-bold mt-1">--</p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <span class="text-2xl">✓</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-red-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-600 text-sm font-medium">Critical Errors</p>
                        <p id="errors-value" class="text-2xl font-bold text-red-600 mt-1">--</p>
                    </div>
                    <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                        <span class="text-2xl">🚨</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-yellow-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-600 text-sm font-medium">Warnings</p>
                        <p id="warnings-value" class="text-2xl font-bold text-yellow-600 mt-1">--</p>
                    </div>
                    <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                        <span class="text-2xl">⚠️</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-600 text-sm font-medium">Health Checks</p>
                        <p id="info-value" class="text-2xl font-bold text-blue-600 mt-1">--</p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <span class="text-2xl">ℹ️</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Errors Panel -->
            <div class="lg:col-span-2 space-y-6">
                <div id="errors-panel" class="bg-white rounded-xl shadow-lg p-6" style="display: none;">
                    <h2 class="text-xl font-bold text-red-600 mb-4 flex items-center">
                        <span class="text-2xl mr-2">🚨</span> Critical Errors
                    </h2>
                    <div id="errors-list" class="space-y-3"></div>
                </div>

                <div id="warnings-panel" class="bg-white rounded-xl shadow-lg p-6" style="display: none;">
                    <h2 class="text-xl font-bold text-yellow-600 mb-4 flex items-center">
                        <span class="text-2xl mr-2">⚠️</span> Warnings
                    </h2>
                    <div id="warnings-list" class="space-y-3"></div>
                </div>

                <div id="info-panel" class="bg-white rounded-xl shadow-lg p-6" style="display: none;">
                    <h2 class="text-xl font-bold text-green-600 mb-4 flex items-center">
                        <span class="text-2xl mr-2">✓</span> Healthy Components
                    </h2>
                    <div id="info-list" class="space-y-2"></div>
                </div>
            </div>

            <!-- Quick Actions Sidebar -->
            <div class="space-y-6">
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="text-lg font-bold text-slate-800 mb-4">Quick Actions</h3>
                    <div class="space-y-3">
                        <button onclick="generateMatches()" class="w-full px-4 py-3 bg-gradient-to-r from-green-500 to-emerald-500 text-white rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                            ⚡ Generate Matches
                        </button>
                        <button onclick="assignPhases()" class="w-full px-4 py-3 bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                            📚 Assign Legacy Phases
                        </button>
                        <button onclick="viewMatches()" class="w-full px-4 py-3 bg-gradient-to-r from-blue-500 to-indigo-500 text-white rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                            👀 View Matches
                        </button>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-blue-600 to-indigo-600 rounded-xl shadow-lg p-6 text-white">
                    <h3 class="text-lg font-bold mb-2">System Health</h3>
                    <p id="health-message" class="text-sm opacity-90">Run diagnostics to check system health</p>
                </div>
            </div>

        </div>
    </div>

    <script>
        async function runDiagnostics() {
            const btn = document.getElementById('scan-btn-text');
            btn.innerHTML = '🔄 Scanning...';
            
            try {
                const response = await fetch('match-system-diagnostic.php');
                const data = await response.json();
                
                // Update status cards
                document.getElementById('status-cards').style.display = 'grid';
                document.getElementById('status-value').textContent = data.status.toUpperCase();
                document.getElementById('errors-value').textContent = data.errors.length;
                document.getElementById('warnings-value').textContent = data.warnings.length;
                document.getElementById('info-value').textContent = data.info.length;
                
                // Update health message
                document.getElementById('health-message').textContent = data.message;
                
                // Display errors
                if (data.errors.length > 0) {
                    document.getElementById('errors-panel').style.display = 'block';
                    const errorsList = document.getElementById('errors-list');
                    errorsList.innerHTML = data.errors.map(error => `
                        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg">
                            <div class="flex items-start">
                                <div class="flex-1">
                                    <p class="font-bold text-red-800">${error.code}</p>
                                    <p class="text-red-700 mt-1">${error.message}</p>
                                    <p class="text-red-600 text-sm mt-2"><strong>Solution:</strong> ${error.solution}</p>
                                </div>
                                <span class="bg-red-200 text-red-800 px-2 py-1 rounded text-xs font-bold">P${error.priority}</span>
                            </div>
                        </div>
                    `).join('');
                }
                
                // Display warnings
                if (data.warnings.length > 0) {
                    document.getElementById('warnings-panel').style.display = 'block';
                    const warningsList = document.getElementById('warnings-list');
                    warningsList.innerHTML = data.warnings.map(warning => `
                        <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 rounded-lg">
                            <div class="flex items-start">
                                <div class="flex-1">
                                    <p class="font-bold text-yellow-800">${warning.code}</p>
                                    <p class="text-yellow-700 mt-1">${warning.message}</p>
                                    <p class="text-yellow-600 text-sm mt-2"><strong>Solution:</strong> ${warning.solution}</p>
                                </div>
                                <span class="bg-yellow-200 text-yellow-800 px-2 py-1 rounded text-xs font-bold">P${warning.priority}</span>
                            </div>
                        </div>
                    `).join('');
                }
                
                // Display info
                if (data.info.length > 0) {
                    document.getElementById('info-panel').style.display = 'block';
                    const infoList = document.getElementById('info-list');
                    infoList.innerHTML = data.info.map(info => `
                        <div class="flex items-center p-3 bg-green-50 rounded-lg">
                            <span class="text-green-600 mr-2">✓</span>
                            <p class="text-green-800">${info}</p>
                        </div>
                    `).join('');
                }
                
                btn.innerHTML = '✓ Scan Complete';
                setTimeout(() => { btn.innerHTML = '🔍 Run Diagnostics'; }, 2000);
                
            } catch (error) {
                console.error('Diagnostic error:', error);
                btn.innerHTML = '❌ Scan Failed';
                alert('Failed to run diagnostics: ' + error.message);
            }
        }

        function generateMatches() {
            if (confirm('Generate matches for all active transfer requests?')) {
                window.location.href = '../matches.php?action=regenerate';
            }
        }

        function assignPhases() {
            if (confirm('Assign teaching phases to legacy users based on their subjects?')) {
                window.location.href = 'assign-legacy-phases.php';
            }
        }

        function viewMatches() {
            window.location.href = '../matches.php';
        }

        // Auto-run diagnostics on page load
        window.addEventListener('load', () => {
            runDiagnostics();
        });
    </script>

</body>
</html>
