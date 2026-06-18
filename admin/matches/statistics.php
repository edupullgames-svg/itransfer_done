<?php
require_once __DIR__ . '/../../config.php';

// Require admin authentication
$user = requireAdminAccess();

// Page title
$pageTitle = "Match Statistics & Analytics";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap');
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .chart-container {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }
        
        .chart-container:hover {
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .data-table {
            background: white;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .data-table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
        }
        
        .data-table tbody tr {
            transition: background 0.2s ease;
        }
        
        .data-table tbody tr:hover {
            background: #f3f4f6;
        }
        
        .insight-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 1rem;
            padding: 1.5rem;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .insight-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }
    </style>
</head>
<body class="bg-gray-50">
    
    <!-- Navigation -->
    <nav class="gradient-bg shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center gap-4">
                    <a href="<?php echo BASE_PATH; ?>/admin/dashboard" class="text-white font-bold text-xl">
                        <?php echo APP_NAME; ?>
                    </a>
                    <span class="text-white/60">|</span>
                    <span class="text-white font-semibold">Statistics Dashboard</span>
                </div>
                
                <div class="flex items-center gap-4">
                    <a href="<?php echo BASE_PATH; ?>/admin/matches.php" 
                       class="px-4 py-2 bg-white/20 hover:bg-white/30 text-white rounded-lg transition flex items-center gap-2">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        Back to Matches
                    </a>
                    <a href="<?php echo BASE_PATH; ?>/admin/dashboard" 
                       class="px-4 py-2 bg-white/20 hover:bg-white/30 text-white rounded-lg transition">
                        Dashboard
                    </a>
                    <span class="text-white">
                        <i data-lucide="user" class="w-5 h-5 inline"></i>
                        <?php echo htmlspecialchars($user['first_name']); ?>
                    </span>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-4xl font-black text-gray-900 mb-2">Match Intelligence Analytics</h1>
            <p class="text-gray-600">Comprehensive insights into teacher matching performance and trends</p>
        </div>

        <!-- Loading State -->
        <div id="loading" class="text-center py-20">
            <div class="inline-block animate-spin rounded-full h-16 w-16 border-t-4 border-b-4 border-purple-600"></div>
            <p class="mt-4 text-gray-600 font-semibold">Loading analytics data...</p>
        </div>

        <!-- Statistics Content (Hidden initially) -->
        <div id="statistics-content" class="hidden">
            
            <!-- Key Metrics Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8" id="metrics-grid">
                <!-- Metrics will be loaded dynamically -->
            </div>

            <!-- Main Charts Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                
                <!-- Match Success Rate Chart -->
                <div class="chart-container">
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="trending-up" class="w-5 h-5 text-purple-600"></i>
                        Match Success Rate Over Time
                    </h3>
                    <canvas id="successRateChart"></canvas>
                </div>

                <!-- Regional Distribution -->
                <div class="chart-container">
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="map" class="w-5 h-5 text-purple-600"></i>
                        Geographic Distribution
                    </h3>
                    <canvas id="regionalDistributionChart"></canvas>
                </div>

            </div>

            <!-- Phase and Subject Analysis -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                
                <!-- Phase Distribution -->
                <div class="chart-container">
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="layers" class="w-5 h-5 text-purple-600"></i>
                        Phase Distribution Analysis
                    </h3>
                    <canvas id="phaseDistributionChart"></canvas>
                </div>

                <!-- Subject Demand -->
                <div class="chart-container">
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="book-open" class="w-5 h-5 text-purple-600"></i>
                        Top Subject Matches
                    </h3>
                    <canvas id="subjectDemandChart"></canvas>
                </div>

            </div>

            <!-- Insights & Recommendations -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8" id="insights-grid">
                <!-- Insights will be loaded dynamically -->
            </div>

            <!-- Top Performing Matches Table -->
            <div class="data-table mb-8">
                <div class="px-6 py-4 border-b border-gray-200 gradient-bg">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <i data-lucide="star" class="w-5 h-5"></i>
                        Top Performing Matches (90%+ Score)
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr>
                                <th class="px-6 py-3 text-left">Rank</th>
                                <th class="px-6 py-3 text-left">Teacher A</th>
                                <th class="px-6 py-3 text-left">Teacher B</th>
                                <th class="px-6 py-3 text-left">Region</th>
                                <th class="px-6 py-3 text-left">Phase</th>
                                <th class="px-6 py-3 text-left">Score</th>
                                <th class="px-6 py-3 text-left">Status</th>
                            </tr>
                        </thead>
                        <tbody id="top-matches-table">
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                    <div class="inline-block animate-spin rounded-full h-8 w-8 border-t-2 border-b-2 border-purple-600"></div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Export Options -->
            <div class="flex justify-end gap-4">
                <button onclick="exportData('csv')" 
                        class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-xl transition flex items-center gap-2">
                    <i data-lucide="download" class="w-5 h-5"></i>
                    Export CSV
                </button>
                <button onclick="exportData('pdf')" 
                        class="px-6 py-3 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-xl transition flex items-center gap-2">
                    <i data-lucide="file-text" class="w-5 h-5"></i>
                    Export PDF Report
                </button>
            </div>

        </div>

    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        // Global chart instances
        let charts = {};

        // Load statistics data
        async function loadStatistics() {
            try {
                const response = await fetch('<?php echo BASE_PATH; ?>/api/admin/matches-statistics.php');
                const data = await response.json();

                if (data.success) {
                    renderMetrics(data.metrics);
                    renderCharts(data.charts);
                    renderInsights(data.insights);
                    renderTopMatches(data.topMatches);
                    
                    document.getElementById('loading').classList.add('hidden');
                    document.getElementById('statistics-content').classList.remove('hidden');
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                console.error('Error loading statistics:', error);
                document.getElementById('loading').innerHTML = `
                    <div class="text-red-600">
                        <i data-lucide="alert-circle" class="w-16 h-16 mx-auto mb-4"></i>
                        <p class="text-xl font-bold">Failed to load statistics</p>
                        <p class="text-gray-600 mt-2">${error.message}</p>
                        <button onclick="location.reload()" 
                                class="mt-4 px-6 py-3 bg-purple-600 hover:bg-purple-700 text-white rounded-lg">
                            Retry
                        </button>
                    </div>
                `;
                lucide.createIcons();
            }
        }

        function renderMetrics(metrics) {
            const colors = ['purple', 'blue', 'green', 'orange'];
            const icons = ['users', 'star', 'refresh-cw', 'trending-up'];
            
            const html = metrics.map((metric, index) => `
                <div class="stat-card rounded-2xl p-6 text-white" style="background: linear-gradient(135deg, ${getGradient(colors[index])});">
                    <div class="flex justify-between items-start mb-4">
                        <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                            <i data-lucide="${icons[index]}" class="w-6 h-6"></i>
                        </div>
                        <span class="text-xs font-semibold bg-white/20 px-3 py-1 rounded-full">
                            ${metric.change >= 0 ? '+' : ''}${metric.change}%
                        </span>
                    </div>
                    <p class="text-sm font-medium text-white/80 mb-1">${metric.label}</p>
                    <p class="text-4xl font-black">${metric.value}</p>
                </div>
            `).join('');
            
            document.getElementById('metrics-grid').innerHTML = html;
            lucide.createIcons();
        }

        function getGradient(color) {
            const gradients = {
                purple: '#667eea 0%, #764ba2 100%',
                blue: '#4facfe 0%, #00f2fe 100%',
                green: '#43e97b 0%, #38f9d7 100%',
                orange: '#fa709a 0%, #fee140 100%'
            };
            return gradients[color];
        }

        function renderCharts(chartData) {
            // Success Rate Over Time
            if (charts.successRate) charts.successRate.destroy();
            charts.successRate = new Chart(document.getElementById('successRateChart'), {
                type: 'line',
                data: {
                    labels: chartData.successRate.labels,
                    datasets: [{
                        label: 'Match Success Rate',
                        data: chartData.successRate.data,
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: { callback: value => value + '%' }
                        }
                    }
                }
            });

            // Regional Distribution
            if (charts.regional) charts.regional.destroy();
            charts.regional = new Chart(document.getElementById('regionalDistributionChart'), {
                type: 'bar',
                data: {
                    labels: chartData.regional.labels,
                    datasets: [{
                        label: 'Matches by Region',
                        data: chartData.regional.data,
                        backgroundColor: [
                            '#667eea', '#4facfe', '#43e97b', '#fa709a', '#fee140',
                            '#764ba2', '#00f2fe', '#38f9d7', '#ffa07a', '#20b2aa'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });

            // Phase Distribution
            if (charts.phase) charts.phase.destroy();
            charts.phase = new Chart(document.getElementById('phaseDistributionChart'), {
                type: 'doughnut',
                data: {
                    labels: chartData.phase.labels,
                    datasets: [{
                        data: chartData.phase.data,
                        backgroundColor: ['#667eea', '#4facfe', '#43e97b', '#fa709a']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true
                }
            });

            // Subject Demand
            if (charts.subject) charts.subject.destroy();
            charts.subject = new Chart(document.getElementById('subjectDemandChart'), {
                type: 'bar',
                data: {
                    labels: chartData.subjects.labels,
                    datasets: [{
                        label: 'Number of Matches',
                        data: chartData.subjects.data,
                        backgroundColor: '#667eea'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    indexAxis: 'y',
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { beginAtZero: true }
                    }
                }
            });
        }

        function renderInsights(insights) {
            const html = insights.map(insight => `
                <div class="insight-card">
                    <div class="relative z-10">
                        <div class="flex items-center gap-3 mb-3">
                            <i data-lucide="${insight.icon}" class="w-8 h-8"></i>
                            <h4 class="text-lg font-bold">${insight.title}</h4>
                        </div>
                        <p class="text-white/90 text-sm leading-relaxed">${insight.description}</p>
                    </div>
                </div>
            `).join('');
            
            document.getElementById('insights-grid').innerHTML = html;
            lucide.createIcons();
        }

        function renderTopMatches(matches) {
            const html = matches.map((match, index) => `
                <tr>
                    <td class="px-6 py-4 text-gray-900 font-bold">#${index + 1}</td>
                    <td class="px-6 py-4 text-gray-900">${match.teacher_a}</td>
                    <td class="px-6 py-4 text-gray-900">${match.teacher_b}</td>
                    <td class="px-6 py-4 text-gray-700">${match.region}</td>
                    <td class="px-6 py-4 text-gray-700">${match.phase}</td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-2">
                            <div class="w-16 h-2 bg-gray-200 rounded-full overflow-hidden">
                                <div class="h-full bg-green-500" style="width: ${match.score}%"></div>
                            </div>
                            <span class="font-bold text-green-600">${match.score}%</span>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold ${match.is_mutual ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'}">
                            ${match.is_mutual ? 'Mutual' : 'One-way'}
                        </span>
                    </td>
                </tr>
            `).join('');
            
            document.getElementById('top-matches-table').innerHTML = html;
        }

        function exportData(format) {
            const url = `<?php echo BASE_PATH; ?>/api/admin/export-statistics.php?format=${format}`;
            window.open(url, '_blank');
        }

        // Load data on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadStatistics();
        });
    </script>

</body>
</html>
