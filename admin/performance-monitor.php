<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';

requireLogin();
$adminUser = requireAdminAccess();

$pageTitle = 'Performance Monitor - Real-Time Debug Tool';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body class="bg-gray-50">

<div class="min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Header -->
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-3xl font-black text-gray-900 flex items-center gap-3">
                    <i data-lucide="activity" class="text-red-500"></i>
                    Performance Monitor
                </h1>
                <p class="text-gray-500 mt-1">Real-time debugging for slow loading and freezing issues</p>
            </div>
            <div class="flex gap-3">
                <button onclick="startMonitoring()" id="startBtn" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center gap-2">
                    <i data-lucide="play" class="w-4 h-4"></i>
                    Start Monitoring
                </button>
                <button onclick="stopMonitoring()" id="stopBtn" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition flex items-center gap-2 hidden">
                    <i data-lucide="stop-circle" class="w-4 h-4"></i>
                    Stop Monitoring
                </button>
                <a href="<?= BASE_PATH ?>/admin/dashboard.php" class="px-4 py-2 bg-gray-900 text-white rounded-lg hover:bg-gray-800 transition">
                    Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Status Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <i data-lucide="zap" class="w-8 h-8 text-yellow-500"></i>
                    <span class="text-3xl font-black text-gray-900" id="page-load-time">0ms</span>
                </div>
                <p class="text-sm font-bold text-gray-600">Current Page Load</p>
                <div class="mt-2 h-2 bg-gray-200 rounded-full overflow-hidden">
                    <div id="page-load-bar" class="h-full bg-yellow-500 transition-all" style="width: 0%"></div>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <i data-lucide="database" class="w-8 h-8 text-blue-500"></i>
                    <span class="text-3xl font-black text-gray-900" id="db-query-time">0ms</span>
                </div>
                <p class="text-sm font-bold text-gray-600">Database Query Time</p>
                <p class="text-xs text-gray-500 mt-1" id="db-query-count">0 queries</p>
            </div>
            
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <i data-lucide="cpu" class="w-8 h-8 text-purple-500"></i>
                    <span class="text-3xl font-black text-gray-900" id="js-execution-time">0ms</span>
                </div>
                <p class="text-sm font-bold text-gray-600">JS Execution Time</p>
                <p class="text-xs text-gray-500 mt-1" id="js-blocking-count">0 blocking scripts</p>
            </div>
            
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <i data-lucide="wifi" class="w-8 h-8 text-green-500"></i>
                    <span class="text-3xl font-black text-gray-900" id="api-response-time">0ms</span>
                </div>
                <p class="text-sm font-bold text-gray-600">Avg API Response</p>
                <p class="text-xs text-gray-500 mt-1" id="failed-api-count">0 failed requests</p>
            </div>
        </div>

        <!-- Real-Time Performance Chart -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-xl font-black text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="line-chart" class="text-blue-500"></i>
                Real-Time Performance Graph
            </h2>
            <canvas id="performanceChart" height="80"></canvas>
        </div>

        <!-- Browser Performance Metrics -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-xl font-black text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="gauge" class="text-purple-500"></i>
                Browser Performance Metrics
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="p-4 bg-gray-50 rounded-lg">
                    <p class="text-sm text-gray-600 mb-1">DOM Content Loaded</p>
                    <p class="text-2xl font-black text-gray-900" id="dom-load-time">-</p>
                </div>
                <div class="p-4 bg-gray-50 rounded-lg">
                    <p class="text-sm text-gray-600 mb-1">Window Load Complete</p>
                    <p class="text-2xl font-black text-gray-900" id="window-load-time">-</p>
                </div>
                <div class="p-4 bg-gray-50 rounded-lg">
                    <p class="text-sm text-gray-600 mb-1">First Contentful Paint</p>
                    <p class="text-2xl font-black text-gray-900" id="fcp-time">-</p>
                </div>
            </div>
        </div>

        <!-- API Call Monitor -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-black text-gray-900 flex items-center gap-2">
                    <i data-lucide="network" class="text-orange-500"></i>
                    API Call Monitor (Live)
                </h2>
                <button onclick="clearApiLogs()" class="text-sm text-red-600 hover:underline">Clear Logs</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="text-left px-4 py-2 text-xs font-bold text-gray-500 uppercase">Time</th>
                            <th class="text-left px-4 py-2 text-xs font-bold text-gray-500 uppercase">Method</th>
                            <th class="text-left px-4 py-2 text-xs font-bold text-gray-500 uppercase">Endpoint</th>
                            <th class="text-left px-4 py-2 text-xs font-bold text-gray-500 uppercase">Status</th>
                            <th class="text-left px-4 py-2 text-xs font-bold text-gray-500 uppercase">Duration</th>
                            <th class="text-left px-4 py-2 text-xs font-bold text-gray-500 uppercase">Size</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100" id="api-logs">
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                No API calls monitored yet. Click "Start Monitoring" above.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Database Query Monitor -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-black text-gray-900 flex items-center gap-2">
                    <i data-lucide="database" class="text-blue-500"></i>
                    Slow Database Queries (>100ms)
                </h2>
                <button onclick="testDbQueries()" class="px-3 py-1 bg-blue-600 text-white rounded text-sm hover:bg-blue-700">
                    Run DB Test
                </button>
            </div>
            <div id="slow-queries-container" class="space-y-3">
                <p class="text-gray-500 text-sm">Run DB test to identify slow queries...</p>
            </div>
        </div>

        <!-- JavaScript Performance Issues -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-xl font-black text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="alert-triangle" class="text-red-500"></i>
                Potential Issues Detected
            </h2>
            <div id="issues-container" class="space-y-3">
                <div class="flex items-start gap-3 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                    <i data-lucide="info" class="w-5 h-5 text-yellow-600 mt-0.5"></i>
                    <div>
                        <p class="font-bold text-gray-900 text-sm">Monitoring Not Started</p>
                        <p class="text-sm text-gray-600">Click "Start Monitoring" to detect performance issues in real-time</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Memory Usage -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 class="text-xl font-black text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="hard-drive" class="text-green-500"></i>
                Memory & Resources
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 bg-gray-50 rounded-lg">
                    <p class="text-sm text-gray-600 mb-1">JS Heap Size</p>
                    <p class="text-2xl font-black text-gray-900" id="heap-size">-</p>
                    <div class="mt-2 h-2 bg-gray-200 rounded-full overflow-hidden">
                        <div id="heap-bar" class="h-full bg-green-500 transition-all" style="width: 0%"></div>
                    </div>
                </div>
                <div class="p-4 bg-gray-50 rounded-lg">
                    <p class="text-sm text-gray-600 mb-1">DOM Nodes</p>
                    <p class="text-2xl font-black text-gray-900" id="dom-nodes">-</p>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
let monitoring = false;
let apiCallCount = 0;
let failedApiCalls = 0;
let totalApiTime = 0;
let performanceChart = null;
let chartData = {
    labels: [],
    datasets: [{
        label: 'Page Load Time (ms)',
        data: [],
        borderColor: 'rgb(59, 130, 246)',
        backgroundColor: 'rgba(59, 130, 246, 0.1)',
        tension: 0.4
    }, {
        label: 'API Response Time (ms)',
        data: [],
        borderColor: 'rgb(16, 185, 129)',
        backgroundColor: 'rgba(16, 185, 129, 0.1)',
        tension: 0.4
    }]
};

// Initialize performance monitoring
document.addEventListener('DOMContentLoaded', function() {
    initChart();
    captureInitialMetrics();
    setupFetchInterceptor();
    lucide.createIcons();
});

function initChart() {
    const ctx = document.getElementById('performanceChart').getContext('2d');
    performanceChart = new Chart(ctx, {
        type: 'line',
        data: chartData,
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Time (ms)'
                    }
                }
            }
        }
    });
}

function captureInitialMetrics() {
    // Capture page load metrics
    if (window.performance && window.performance.timing) {
        const timing = window.performance.timing;
        const domLoad = timing.domContentLoadedEventEnd - timing.navigationStart;
        const windowLoad = timing.loadEventEnd - timing.navigationStart;
        
        document.getElementById('dom-load-time').textContent = domLoad + 'ms';
        document.getElementById('window-load-time').textContent = windowLoad > 0 ? windowLoad + 'ms' : 'Loading...';
        document.getElementById('page-load-time').textContent = domLoad + 'ms';
        
        const loadPercent = Math.min((domLoad / 5000) * 100, 100);
        document.getElementById('page-load-bar').style.width = loadPercent + '%';
    }
    
    // Capture First Contentful Paint
    if (window.performance && window.performance.getEntriesByType) {
        const paintEntries = window.performance.getEntriesByType('paint');
        const fcp = paintEntries.find(entry => entry.name === 'first-contentful-paint');
        if (fcp) {
            document.getElementById('fcp-time').textContent = Math.round(fcp.startTime) + 'ms';
        }
    }
    
    // Update memory usage
    updateMemoryUsage();
}

function updateMemoryUsage() {
    if (window.performance && window.performance.memory) {
        const used = (window.performance.memory.usedJSHeapSize / 1048576).toFixed(2);
        const total = (window.performance.memory.totalJSHeapSize / 1048576).toFixed(2);
        document.getElementById('heap-size').textContent = `${used} / ${total} MB`;
        
        const heapPercent = (window.performance.memory.usedJSHeapSize / window.performance.memory.jsHeapSizeLimit) * 100;
        document.getElementById('heap-bar').style.width = heapPercent + '%';
        
        if (heapPercent > 80) {
            document.getElementById('heap-bar').classList.remove('bg-green-500');
            document.getElementById('heap-bar').classList.add('bg-red-500');
        }
    }
    
    // Count DOM nodes
    const nodeCount = document.getElementsByTagName('*').length;
    document.getElementById('dom-nodes').textContent = nodeCount.toLocaleString();
    
    if (monitoring) {
        setTimeout(updateMemoryUsage, 2000);
    }
}

function setupFetchInterceptor() {
    const originalFetch = window.fetch;
    
    window.fetch = function(...args) {
        const startTime = performance.now();
        const url = args[0];
        const options = args[1] || {};
        const method = options.method || 'GET';
        
        return originalFetch.apply(this, args)
            .then(response => {
                const endTime = performance.now();
                const duration = Math.round(endTime - startTime);
                
                if (monitoring) {
                    logApiCall(method, url, response.status, duration, response.headers.get('content-length'));
                }
                
                return response;
            })
            .catch(error => {
                const endTime = performance.now();
                const duration = Math.round(endTime - startTime);
                
                if (monitoring) {
                    logApiCall(method, url, 'ERROR', duration, 0);
                    failedApiCalls++;
                    document.getElementById('failed-api-count').textContent = `${failedApiCalls} failed requests`;
                }
                
                throw error;
            });
    };
}

function logApiCall(method, url, status, duration, size) {
    apiCallCount++;
    totalApiTime += duration;
    
    const avgApiTime = Math.round(totalApiTime / apiCallCount);
    document.getElementById('api-response-time').textContent = avgApiTime + 'ms';
    
    const statusClass = status >= 200 && status < 300 ? 'text-green-600' : 'text-red-600';
    const durationClass = duration > 1000 ? 'text-red-600 font-bold' : duration > 500 ? 'text-yellow-600' : 'text-green-600';
    
    const tbody = document.getElementById('api-logs');
    if (tbody.querySelector('td[colspan="6"]')) {
        tbody.innerHTML = '';
    }
    
    const row = document.createElement('tr');
    row.className = 'hover:bg-gray-50';
    row.innerHTML = `
        <td class="px-4 py-2 text-sm text-gray-600">${new Date().toLocaleTimeString()}</td>
        <td class="px-4 py-2 text-sm font-mono font-bold text-gray-900">${method}</td>
        <td class="px-4 py-2 text-sm font-mono text-gray-700 max-w-xs truncate" title="${url}">${url}</td>
        <td class="px-4 py-2 text-sm ${statusClass} font-bold">${status}</td>
        <td class="px-4 py-2 text-sm ${durationClass} font-bold">${duration}ms</td>
        <td class="px-4 py-2 text-sm text-gray-600">${size ? (parseInt(size) / 1024).toFixed(2) + ' KB' : '-'}</td>
    `;
    
    tbody.insertBefore(row, tbody.firstChild);
    
    // Keep only last 50 rows
    while (tbody.children.length > 50) {
        tbody.removeChild(tbody.lastChild);
    }
    
    // Update chart
    updateChart(duration);
    
    // Detect issues
    if (duration > 2000) {
        addIssue(`Slow API call detected: ${url} took ${duration}ms`, 'error');
    }
}

function updateChart(apiTime) {
    const now = new Date().toLocaleTimeString();
    chartData.labels.push(now);
    chartData.datasets[0].data.push(performance.now());
    chartData.datasets[1].data.push(apiTime);
    
    // Keep only last 20 data points
    if (chartData.labels.length > 20) {
        chartData.labels.shift();
        chartData.datasets[0].data.shift();
        chartData.datasets[1].data.shift();
    }
    
    performanceChart.update('none'); // No animation for performance
}

function addIssue(message, type = 'warning') {
    const container = document.getElementById('issues-container');
    
    // Clear "monitoring not started" message
    if (container.querySelector('.bg-yellow-50')) {
        container.innerHTML = '';
    }
    
    const colors = {
        error: 'bg-red-50 border-red-200 text-red-600',
        warning: 'bg-yellow-50 border-yellow-200 text-yellow-600',
        info: 'bg-blue-50 border-blue-200 text-blue-600'
    };
    
    const div = document.createElement('div');
    div.className = `flex items-start gap-3 p-3 ${colors[type]} border rounded-lg`;
    div.innerHTML = `
        <i data-lucide="alert-triangle" class="w-5 h-5 mt-0.5"></i>
        <div>
            <p class="font-bold text-gray-900 text-sm">${type.toUpperCase()}</p>
            <p class="text-sm text-gray-600">${message}</p>
            <p class="text-xs text-gray-500 mt-1">${new Date().toLocaleTimeString()}</p>
        </div>
    `;
    
    container.insertBefore(div, container.firstChild);
    lucide.createIcons();
    
    // Keep only last 10 issues
    while (container.children.length > 10) {
        container.removeChild(container.lastChild);
    }
}

function startMonitoring() {
    monitoring = true;
    document.getElementById('startBtn').classList.add('hidden');
    document.getElementById('stopBtn').classList.remove('hidden');
    
    addIssue('Monitoring started - tracking all API calls and performance metrics', 'info');
    updateMemoryUsage();
}

function stopMonitoring() {
    monitoring = false;
    document.getElementById('startBtn').classList.remove('hidden');
    document.getElementById('stopBtn').classList.add('hidden');
    
    addIssue('Monitoring stopped', 'info');
}

function clearApiLogs() {
    document.getElementById('api-logs').innerHTML = `
        <tr>
            <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                API logs cleared. New calls will appear here.
            </td>
        </tr>
    `;
    apiCallCount = 0;
    failedApiCalls = 0;
    totalApiTime = 0;
}

async function testDbQueries() {
    const container = document.getElementById('slow-queries-container');
    container.innerHTML = '<p class="text-gray-500 text-sm">Testing database queries...</p>';
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/test-db-performance.php`);
        const data = await response.json();
        
        if (data.success) {
            container.innerHTML = '';
            data.queries.forEach(query => {
                const div = document.createElement('div');
                const colorClass = query.duration > 500 ? 'bg-red-50 border-red-200' : query.duration > 100 ? 'bg-yellow-50 border-yellow-200' : 'bg-green-50 border-green-200';
                
                div.className = `p-3 ${colorClass} border rounded-lg`;
                div.innerHTML = `
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-bold text-sm">${query.name}</span>
                        <span class="font-black ${query.duration > 500 ? 'text-red-600' : query.duration > 100 ? 'text-yellow-600' : 'text-green-600'}">${query.duration}ms</span>
                    </div>
                    <pre class="text-xs font-mono bg-white p-2 rounded overflow-x-auto">${query.query}</pre>
                `;
                container.appendChild(div);
            });
            
            document.getElementById('db-query-time').textContent = data.totalTime + 'ms';
            document.getElementById('db-query-count').textContent = data.queries.length + ' queries';
        }
    } catch (error) {
        container.innerHTML = `<p class="text-red-600 text-sm">Error testing queries: ${error.message}</p>`;
    }
}

// Detect long tasks
if (window.PerformanceObserver) {
    try {
        const observer = new PerformanceObserver((list) => {
            for (const entry of list.getEntries()) {
                if (entry.duration > 50 && monitoring) {
                    addIssue(`Long task detected: ${entry.name} took ${Math.round(entry.duration)}ms (can cause freezing)`, 'error');
                    document.getElementById('js-execution-time').textContent = Math.round(entry.duration) + 'ms';
                }
            }
        });
        observer.observe({ entryTypes: ['longtask'] });
    } catch (e) {
        // Long task API not supported
    }
}
</script>

</body>
</html>
