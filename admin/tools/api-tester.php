<?php
/**
 * Comprehensive API Tester
 * Test all critical APIs with detailed error reporting
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
requireAdminAccess();

$pageTitle = 'API Tester';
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
            <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900"><?= $pageTitle ?></h1>
                        <p class="text-gray-600 mt-1">Test all critical APIs and diagnose issues</p>
                    </div>
                    <a href="<?= BASE_PATH ?>/admin/dashboard.php" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                        Back
                    </a>
                </div>
            </div>

            <!-- Quick Test All Button -->
            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 rounded-xl shadow-lg p-6 mb-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-bold">Run All Tests</h2>
                        <p class="text-blue-100 text-sm mt-1">Test all APIs at once and get a comprehensive report</p>
                    </div>
                    <button onclick="runAllTests()" id="test-all-btn" class="px-6 py-3 bg-white text-blue-600 rounded-lg hover:bg-blue-50 font-bold flex items-center gap-2 transition">
                        <i data-lucide="play" class="w-5 h-5"></i>
                        Run All Tests
                    </button>
                </div>
            </div>

            <!-- Test Results -->
            <div id="test-results" class="space-y-4"></div>
        </div>
    </div>

    <script>
        const BASE_URL = window.location.origin;
        
        const tests = [
            {
                name: 'Subjects API - Junior Primary',
                endpoint: '/api/subjects/get-by-phase.php?phase=Junior Primary',
                validate: (data) => {
                    if (!data.success) return { pass: false, message: data.message };
                    if (!Array.isArray(data.subjects) || data.subjects.length === 0) {
                        return { pass: false, message: 'No subjects returned' };
                    }
                    return { pass: true, message: `Found ${data.subjects.length} subjects` };
                }
            },
            {
                name: 'Subjects API - Upper Primary',
                endpoint: '/api/subjects/get-by-phase.php?phase=Upper Primary',
                validate: (data) => {
                    if (!data.success) return { pass: false, message: data.message };
                    if (!Array.isArray(data.subjects) || data.subjects.length === 0) {
                        return { pass: false, message: 'No subjects returned' };
                    }
                    return { pass: true, message: `Found ${data.subjects.length} subjects` };
                }
            },
            {
                name: 'Transfer Feed API',
                endpoint: '/api/transfer/feed.php?page=1&limit=5',
                validate: (data) => {
                    if (!data.success) return { pass: false, message: data.message };
                    if (!Array.isArray(data.data)) {
                        return { pass: false, message: 'Invalid data format' };
                    }
                    return { pass: true, message: `Found ${data.data.length} transfer requests` };
                }
            },
            {
                name: 'Matches API',
                endpoint: '/api/transfer/matches.php',
                validate: (data) => {
                    if (!data.success) return { pass: false, message: data.message || 'API error' };
                    if (!Array.isArray(data.data)) {
                        return { pass: false, message: 'Invalid data format' };
                    }
                    return { pass: true, message: `Found ${data.data.length} matches` };
                }
            },
            {
                name: 'Admin User Detail Edit API',
                endpoint: '/admin/api/get-subject-catalog.php',
                validate: (data) => {
                    if (!data.success) return { pass: false, message: data.message };
                    if (!Array.isArray(data.data)) {
                        return { pass: false, message: 'Invalid data format' };
                    }
                    return { pass: true, message: `Subject catalog has ${data.total} entries` };
                }
            }
        ];

        document.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();
        });

        async function runAllTests() {
            const btn = document.getElementById('test-all-btn');
            const resultsContainer = document.getElementById('test-results');
            
            btn.disabled = true;
            btn.innerHTML = '<div class="animate-spin rounded-full h-5 w-5 border-b-2 border-blue-600"></div> Testing...';
            
            resultsContainer.innerHTML = '';
            
            console.log('[v0] Starting API tests...');
            
            for (const test of tests) {
                const result = await runTest(test);
                resultsContainer.appendChild(result);
            }
            
            btn.disabled = false;
            btn.innerHTML = '<i data-lucide="play" class="w-5 h-5"></i> Run All Tests';
            lucide.createIcons();
            
            console.log('[v0] All tests complete');
        }

        async function runTest(test) {
            console.log('[v0] Testing:', test.name, 'at', test.endpoint);
            
            const card = document.createElement('div');
            card.className = 'bg-white rounded-xl shadow-lg p-6 border-l-4';
            
            try {
                const startTime = Date.now();
                const response = await fetch(BASE_URL + test.endpoint);
                const duration = Date.now() - startTime;
                
                console.log('[v0] Response status:', response.status);
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const data = await response.json();
                console.log('[v0] Response data:', data);
                
                const validation = test.validate(data);
                
                if (validation.pass) {
                    card.classList.add('border-green-500');
                    card.innerHTML = `
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <i data-lucide="check-circle" class="w-6 h-6 text-green-600"></i>
                            </div>
                            <div class="flex-1">
                                <h3 class="font-bold text-gray-900 text-lg">${test.name}</h3>
                                <p class="text-green-600 text-sm mt-1">✓ ${validation.message}</p>
                                <div class="text-xs text-gray-500 mt-2">Response time: ${duration}ms</div>
                                <details class="mt-3">
                                    <summary class="cursor-pointer text-sm text-gray-600 hover:text-gray-900">View Response</summary>
                                    <pre class="mt-2 text-xs bg-gray-50 p-3 rounded border overflow-x-auto">${JSON.stringify(data, null, 2)}</pre>
                                </details>
                            </div>
                        </div>
                    `;
                } else {
                    card.classList.add('border-red-500');
                    card.innerHTML = `
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <i data-lucide="x-circle" class="w-6 h-6 text-red-600"></i>
                            </div>
                            <div class="flex-1">
                                <h3 class="font-bold text-gray-900 text-lg">${test.name}</h3>
                                <p class="text-red-600 text-sm mt-1">✗ ${validation.message}</p>
                                <div class="text-xs text-gray-500 mt-2">Response time: ${duration}ms</div>
                                <details open class="mt-3">
                                    <summary class="cursor-pointer text-sm text-red-600 hover:text-red-900 font-semibold">View Error Response</summary>
                                    <pre class="mt-2 text-xs bg-red-50 p-3 rounded border border-red-200 overflow-x-auto">${JSON.stringify(data, null, 2)}</pre>
                                </details>
                            </div>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('[v0] Test error:', error);
                card.classList.add('border-red-500');
                card.innerHTML = `
                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i data-lucide="alert-circle" class="w-6 h-6 text-red-600"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="font-bold text-gray-900 text-lg">${test.name}</h3>
                            <p class="text-red-600 text-sm mt-1">✗ ${error.message}</p>
                            <p class="text-xs text-gray-600 mt-2">Endpoint: ${test.endpoint}</p>
                        </div>
                    </div>
                `;
            }
            
            lucide.createIcons();
            return card;
        }
    </script>
</body>
</html>
