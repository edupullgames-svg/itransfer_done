<?php
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../config.php';

if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$user = Auth::user();
$pageTitle = 'Analytics Dashboard';
$pageSubtitle = 'Real-time platform performance and user insights';

ob_start();
?>

<!-- Date Range Filter -->
<div class="mb-6 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <div class="flex gap-4 items-end flex-wrap">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Start Date</label>
            <input type="date" id="startDate" class="border-2 border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" value="<?= date('Y-m-d', strtotime('-30 days')) ?>">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">End Date</label>
            <input type="date" id="endDate" class="border-2 border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" value="<?= date('Y-m-d') ?>">
        </div>
        <button onclick="loadAnalytics()" class="bg-blue-600 text-white px-6 py-2.5 rounded-xl font-semibold hover:bg-blue-700 transition flex items-center gap-2">
            <i data-lucide="refresh-cw" class="w-4 h-4"></i> Load Data
        </button>
    </div>
</div>

<!-- Charts Grid -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- User Activity Chart -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold mb-4">User Activity</h3>
        <canvas id="activityChart"></canvas>
    </div>

    <!-- Page Views Chart -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold mb-4">Page Views</h3>
        <canvas id="pageViewsChart"></canvas>
    </div>

    <!-- Conversion Funnel -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold mb-4">Registration Funnel</h3>
        <canvas id="funnelChart"></canvas>
    </div>

    <!-- Top Searches -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold mb-4">Top Searches</h3>
        <div id="topSearches" class="space-y-2">
            <div class="text-center text-gray-500 py-4">Loading...</div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
    let activityChart, pageViewsChart, funnelChart;

    async function loadAnalytics() {
        const startDate = document.getElementById('startDate').value;
        const endDate = document.getElementById('endDate').value;
        
        try {
            const response = await fetch(`<?= BASE_PATH ?>/api/analytics/dashboard.php?start_date=${startDate}&end_date=${endDate}`);
            const result = await response.json();
            
            if (result.success) {
                renderCharts(result.data);
            } else {
                document.getElementById('topSearches').innerHTML = '<div class="text-center text-red-500 py-4">Failed to load analytics data</div>';
            }
        } catch (error) {
            console.error('[v0] Failed to load analytics:', error);
            document.getElementById('topSearches').innerHTML = '<div class="text-center text-red-500 py-4">Error loading analytics</div>';
        }
    }

    function renderCharts(data) {
        // User Activity Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        if (activityChart) activityChart.destroy();
        activityChart = new Chart(activityCtx, {
            type: 'line',
            data: {
                labels: data.user_activity?.map(d => d.date) || [],
                datasets: [{
                    label: 'Active Users',
                    data: data.user_activity?.map(d => d.active_users) || [],
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4
                }]
            },
            options: { responsive: true, maintainAspectRatio: true }
        });

        // Page Views Chart
        const pageViewsCtx = document.getElementById('pageViewsChart').getContext('2d');
        if (pageViewsChart) pageViewsChart.destroy();
        pageViewsChart = new Chart(pageViewsCtx, {
            type: 'bar',
            data: {
                labels: data.page_views?.map(d => d.event_type.replace('page_view_', '')) || [],
                datasets: [{
                    label: 'Views',
                    data: data.page_views?.map(d => d.count) || [],
                    backgroundColor: '#3b82f6'
                }]
            },
            options: { responsive: true, maintainAspectRatio: true }
        });

        // Conversion Funnel
        const funnelCtx = document.getElementById('funnelChart').getContext('2d');
        if (funnelChart) funnelChart.destroy();
        funnelChart = new Chart(funnelCtx, {
            type: 'bar',
            data: {
                labels: ['Visits', 'Started', 'Completed'],
                datasets: [{
                    label: 'Users',
                    data: [
                        data.conversion_funnel?.visits || 0,
                        data.conversion_funnel?.started || 0,
                        data.conversion_funnel?.completed || 0
                    ],
                    backgroundColor: ['#3b82f6', '#8b5cf6', '#ec4899']
                }]
            },
            options: { responsive: true, maintainAspectRatio: true }
        });

        // Top Searches
        const searchesContainer = document.getElementById('topSearches');
        if (data.top_searches && data.top_searches.length > 0) {
            searchesContainer.innerHTML = data.top_searches.map(search => `
                <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                    <span class="font-medium">${search.search_query}</span>
                    <span class="text-sm text-gray-600">${search.count} searches</span>
                </div>
            `).join('');
        } else {
            searchesContainer.innerHTML = '<div class="text-center text-gray-500 py-4">No search data available</div>';
        }
    }

    loadAnalytics();
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_new.php';
?>
