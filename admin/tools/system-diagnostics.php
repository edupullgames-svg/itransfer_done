<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$pageTitle = "System Diagnostics";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - iTransfer Namibia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-50">

<div class="container mx-auto px-4 py-8">
    <div class="mb-6">
        <a href="<?= BASE_PATH ?>/admin/dashboard.php" class="text-blue-600 hover:text-blue-800 mb-4 inline-block">
            ← Back to Admin Dashboard
        </a>
        <h1 class="text-3xl font-bold text-gray-900">System Diagnostics</h1>
        <p class="text-gray-600 mt-2">Real-time system health monitoring and troubleshooting</p>
    </div>

    <!-- Quick Actions -->
    <div class="mb-6 flex gap-4 flex-wrap">
        <button onclick="runDiagnostics()" class="px-6 py-3 bg-blue-600 text-white font-bold rounded-lg hover:bg-blue-700 transition">
            <i data-lucide="refresh-cw" class="inline-block w-5 h-5 mr-2"></i>
            Run Diagnostics
        </button>
        <button onclick="testAPI('subjects')" class="px-6 py-3 bg-green-600 text-white font-bold rounded-lg hover:bg-green-700 transition">
            <i data-lucide="book-open" class="inline-block w-5 h-5 mr-2"></i>
            Test Subjects API
        </button>
        <button onclick="testAPI('matches')" class="px-6 py-3 bg-purple-600 text-white font-bold rounded-lg hover:bg-purple-700 transition">
            <i data-lucide="users" class="inline-block w-5 h-5 mr-2"></i>
            Test Matches API
        </button>
        <button onclick="testAPI('feed')" class="px-6 py-3 bg-orange-600 text-white font-bold rounded-lg hover:bg-orange-700 transition">
            <i data-lucide="rss" class="inline-block w-5 h-5 mr-2"></i>
            Test Feed API
        </button>
    </div>

    <!-- System Status -->
    <div id="diagnostic-results" class="bg-white rounded-xl shadow-sm border p-6">
        <p class="text-gray-500 text-center py-8">Click "Run Diagnostics" to check system health</p>
    </div>

    <!-- API Test Results -->
    <div id="api-test-results" class="mt-6 bg-white rounded-xl shadow-sm border p-6 hidden">
        <h2 class="text-xl font-bold mb-4">API Test Results</h2>
        <div id="api-response" class="bg-gray-50 p-4 rounded-lg font-mono text-sm overflow-auto max-h-96"></div>
    </div>
</div>

<script>
async function runDiagnostics() {
    const resultsDiv = document.getElementById('diagnostic-results');
    resultsDiv.innerHTML = '<div class="text-center py-8"><div class="inline-block animate-spin rounded-full h-10 w-10 border-4 border-blue-500 border-t-transparent"></div><p class="text-gray-600 mt-4">Running diagnostics...</p></div>';
    
    console.log('[v0] Starting diagnostics check');
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/diagnostics/system-check.php');
        console.log('[v0] Diagnostics response status:', response.status);
        
        const data = await response.json();
        console.log('[v0] Diagnostics data:', data);
        
        let html = `
            <div class="mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-2xl font-bold">System Status: ${data.overall_status}</h2>
                    <span class="px-4 py-2 rounded-full font-bold ${
                        data.overall_status === 'OK' ? 'bg-green-100 text-green-700' :
                        data.overall_status === 'WARNING' ? 'bg-yellow-100 text-yellow-700' :
                        'bg-red-100 text-red-700'
                    }">${data.overall_status}</span>
                </div>
                <p class="text-gray-600">Last checked: ${data.timestamp}</p>
            </div>
            
            <div class="grid md:grid-cols-2 gap-4 mb-6">
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="text-3xl font-bold text-blue-600">${data.summary.passed}/${data.summary.total_checks}</div>
                    <div class="text-sm text-gray-600">Checks Passed</div>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="text-3xl font-bold ${data.summary.errors > 0 ? 'text-red-600' : 'text-green-600'}">${data.summary.errors}</div>
                    <div class="text-sm text-gray-600">Errors Found</div>
                </div>
            </div>
            
            <div class="space-y-4">
        `;
        
        for (const [key, check] of Object.entries(data.checks)) {
            html += `
                <div class="border rounded-lg p-4 ${
                    check.status === 'OK' ? 'border-green-200 bg-green-50' :
                    check.status === 'WARNING' ? 'border-yellow-200 bg-yellow-50' :
                    'border-red-200 bg-red-50'
                }">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="font-bold text-lg capitalize">${key.replace(/_/g, ' ')}</h3>
                        <span class="px-3 py-1 rounded-full text-sm font-bold ${
                            check.status === 'OK' ? 'bg-green-200 text-green-800' :
                            check.status === 'WARNING' ? 'bg-yellow-200 text-yellow-800' :
                            'bg-red-200 text-red-800'
                        }">${check.status}</span>
                    </div>
                    <p class="text-gray-700 mb-2">${check.message}</p>
                    ${check.breakdown ? `<pre class="bg-white p-2 rounded text-sm overflow-auto">${JSON.stringify(check.breakdown, null, 2)}</pre>` : ''}
                    ${check.total !== undefined ? `<p class="text-sm text-gray-600 mt-2">Total: ${check.total}</p>` : ''}
                    ${check.total_matches !== undefined ? `<p class="text-sm text-gray-600 mt-2">Total Matches: ${check.total_matches}</p>` : ''}
                    ${check.total_active !== undefined ? `<p class="text-sm text-gray-600 mt-2">Total Active Users: ${check.total_active}</p>` : ''}
                    ${check.active_requests !== undefined ? `<p class="text-sm text-gray-600 mt-2">Active Requests: ${check.active_requests}</p>` : ''}
                </div>
            `;
        }
        
        html += '</div>';
        resultsDiv.innerHTML = html;
        
    } catch (error) {
        console.error('[v0] Diagnostics error:', error);
        resultsDiv.innerHTML = `
            <div class="bg-red-50 border-2 border-red-200 rounded-lg p-6 text-center">
                <p class="text-red-700 font-bold text-lg mb-2">Diagnostic Failed</p>
                <p class="text-red-600">${error.message}</p>
            </div>
        `;
    }
}

async function testAPI(type) {
    const apiMap = {
        'subjects': '<?= BASE_PATH ?>/api/subjects/get-by-phase.php?phase=Junior%20Primary',
        'matches': '<?= BASE_PATH ?>/api/transfer/matches.php',
        'feed': '<?= BASE_PATH ?>/api/transfer/feed.php?page=1&limit=5'
    };
    
    const resultDiv = document.getElementById('api-test-results');
    const responseDiv = document.getElementById('api-response');
    resultDiv.classList.remove('hidden');
    responseDiv.innerHTML = 'Testing API...';
    
    console.log('[v0] Testing API:', type, apiMap[type]);
    
    try {
        const response = await fetch(apiMap[type]);
        const text = await response.text();
        
        console.log('[v0] API response status:', response.status);
        console.log('[v0] API raw response (first 500 chars):', text.substring(0, 500));
        console.log('[v0] API content-type:', response.headers.get('content-type'));
        
        try {
            const data = JSON.parse(text);
            responseDiv.innerHTML = `
                <div class="mb-4 pb-4 border-b">
                    <span class="font-bold">Status:</span> 
                    <span class="${data.success ? 'text-green-600' : 'text-red-600'} font-bold">${response.status} ${response.statusText}</span>
                </div>
                <div class="mb-4 pb-4 border-b">
                    <span class="font-bold">Success:</span> 
                    <span class="font-bold ${data.success ? 'text-green-600' : 'text-red-600'}">${data.success ? '✅ Yes' : '❌ No'}</span>
                </div>
                <div class="mb-4 pb-4 border-b">
                    <span class="font-bold">Content-Type:</span> ${response.headers.get('content-type')}
                </div>
                ${data.message ? `<div class="mb-4 pb-4 border-b"><span class="font-bold">Message:</span> <span class="text-gray-700">${data.message}</span></div>` : ''}
                ${data.debug ? `<div class="mb-4 pb-4 border-b"><span class="font-bold">Debug:</span> <span class="text-blue-600">${data.debug}</span></div>` : ''}
                ${data.debug_info ? `<div class="mb-4 pb-4 border-b"><span class="font-bold">Debug Info:</span> <span class="text-blue-600">${data.debug_info}</span></div>` : ''}
                ${data.error ? `<div class="mb-4 pb-4 border-b"><span class="font-bold text-red-600">Error:</span> <span class="text-red-600">${data.error}</span></div>` : ''}
                <div class="mt-4">
                    <div class="font-bold mb-2">Full JSON Response:</div>
                    <pre class="bg-gray-900 text-green-400 p-4 rounded overflow-auto max-h-96">${JSON.stringify(data, null, 2)}</pre>
                </div>
            `;
        } catch (jsonError) {
            console.error('[v0] JSON parse error:', jsonError);
            responseDiv.innerHTML = `
                <div class="mb-4 pb-4 border-b">
                    <div class="text-red-600 font-bold text-xl">❌ API Returned HTML Instead of JSON</div>
                    <div class="text-gray-600 mt-2">This usually means there's a PHP error or authentication issue</div>
                </div>
                <div class="mb-4 pb-4 border-b">
                    <span class="font-bold">HTTP Status:</span> 
                    <span class="font-bold ${response.ok ? 'text-green-600' : 'text-red-600'}">${response.status} ${response.statusText}</span>
                </div>
                <div class="mb-4 pb-4 border-b">
                    <span class="font-bold">Content-Type:</span> 
                    <span class="text-red-600">${response.headers.get('content-type')} (Expected: application/json)</span>
                </div>
                <div class="mb-4">
                    <div class="font-bold mb-2 text-red-600">Actual HTML Response (First 2000 characters):</div>
                    <div class="bg-red-50 p-4 rounded border-2 border-red-200 overflow-auto max-h-96">
                        <pre class="text-xs text-red-900 whitespace-pre-wrap">${text.substring(0, 2000).replace(/</g, '&lt;').replace(/>/g, '&gt;')}</pre>
                    </div>
                    ${text.length > 2000 ? `<div class="text-sm text-gray-600 mt-2">... and ${text.length - 2000} more characters</div>` : ''}
                </div>
                <div class="mt-4 p-4 bg-yellow-50 border-2 border-yellow-300 rounded">
                    <div class="font-bold text-yellow-800 mb-2">🔧 Troubleshooting Steps:</div>
                    <ul class="list-disc list-inside text-sm text-yellow-900 space-y-1">
                        <li>Check if the API file exists at the path</li>
                        <li>Look for PHP syntax errors in the API file</li>
                        <li>Check if authentication is properly configured</li>
                        <li>Look for "Fatal Error" or "Parse Error" in the HTML above</li>
                        <li>Check server error logs for more details</li>
                    </ul>
                </div>
            `;
        }
    } catch (fetchError) {
        console.error('[v0] Fetch error:', fetchError);
        responseDiv.innerHTML = `
            <div class="bg-red-50 border-2 border-red-200 rounded p-6">
                <div class="text-red-700 font-bold text-lg mb-2">❌ Network Error</div>
                <div class="text-red-600 mb-4">${fetchError.message}</div>
                <div class="text-sm text-gray-600">
                    <div class="font-bold mb-2">Possible causes:</div>
                    <ul class="list-disc list-inside space-y-1">
                        <li>API endpoint doesn't exist (404)</li>
                        <li>Server is down or unreachable</li>
                        <li>Network connection issue</li>
                        <li>CORS policy blocking the request</li>
                    </ul>
                </div>
            </div>
        `;
    }
}

// Run diagnostics on page load
document.addEventListener('DOMContentLoaded', () => {
    runDiagnostics();
    if (typeof lucide !== 'undefined') lucide.createIcons();
});
</script>

</body>
</html>
