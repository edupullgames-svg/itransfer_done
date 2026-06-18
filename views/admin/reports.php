<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'super_admin'])) {
    header("Location: " . BASE_PATH . "/dashboard");
    exit;
}

$pageTitle = "Reports & Analytics";
require_once __DIR__ . '/partials/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/partials/sidebar.php'; ?>
    
    <div class="flex-1 ml-64 min-h-screen bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Header -->
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-900">Reports & Analytics</h1>
                <p class="text-gray-500 mt-1">Generate and export comprehensive system reports</p>
            </div>

            <!-- Report Categories -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- User Reports -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                            <i data-lucide="users" class="w-6 h-6 text-blue-600"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900">User Reports</h3>
                            <p class="text-xs text-gray-500">Registration & activity</p>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <button onclick="generateReport('user_registrations')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            User Registrations
                        </button>
                        <button onclick="generateReport('user_activity')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            User Activity Log
                        </button>
                        <button onclick="generateReport('user_subscriptions')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            Subscription Overview
                        </button>
                    </div>
                </div>

                <!-- Financial Reports -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                            <i data-lucide="dollar-sign" class="w-6 h-6 text-green-600"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900">Financial Reports</h3>
                            <p class="text-xs text-gray-500">Revenue & payments</p>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <button onclick="generateReport('revenue_summary')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            Revenue Summary
                        </button>
                        <button onclick="generateReport('payment_transactions')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            Payment Transactions
                        </button>
                        <button onclick="generateReport('subscription_revenue')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            Subscription Revenue
                        </button>
                    </div>
                </div>

                <!-- Transfer Reports -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                            <i data-lucide="arrow-left-right" class="w-6 h-6 text-purple-600"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900">Transfer Reports</h3>
                            <p class="text-xs text-gray-500">Transfer activity</p>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <button onclick="generateReport('transfer_summary')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            Transfer Summary
                        </button>
                        <button onclick="generateReport('completed_transfers')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            Completed Transfers
                        </button>
                        <button onclick="generateReport('transfer_by_region')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            Transfers by Region
                        </button>
                    </div>
                </div>

                <!-- Campaign Reports -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                            <i data-lucide="megaphone" class="w-6 h-6 text-amber-600"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900">Campaign Reports</h3>
                            <p class="text-xs text-gray-500">Ad performance</p>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <button onclick="generateReport('campaign_performance')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            Campaign Performance
                        </button>
                        <button onclick="generateReport('ad_impressions')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            Ad Impressions & Clicks
                        </button>
                        <button onclick="generateReport('campaign_revenue')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            Campaign Revenue
                        </button>
                    </div>
                </div>

                <!-- System Reports -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center">
                            <i data-lucide="activity" class="w-6 h-6 text-red-600"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900">System Reports</h3>
                            <p class="text-xs text-gray-500">Performance & logs</p>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <button onclick="generateReport('system_health')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            System Health
                        </button>
                        <button onclick="generateReport('error_logs')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            Error Logs
                        </button>
                        <button onclick="generateReport('audit_trail')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            Admin Audit Trail
                        </button>
                    </div>
                </div>

                <!-- Custom Report -->
                <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl p-6 shadow-sm border border-blue-100 hover:shadow-md transition-shadow">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 bg-blue-600 rounded-xl flex items-center justify-center">
                            <i data-lucide="file-text" class="w-6 h-6 text-white"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900">Custom Report</h3>
                            <p class="text-xs text-gray-600">Build your own</p>
                        </div>
                    </div>
                    <button onclick="openCustomReportBuilder()" class="w-full px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium">
                        Build Custom Report
                    </button>
                </div>
            </div>

            <!-- Recent Reports -->
            <div class="mt-12">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Recent Reports</h2>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-100">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Report Name</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Generated By</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                    <i data-lucide="inbox" class="w-10 h-10 mx-auto mb-2 text-gray-300"></i>
                                    <p>No reports generated yet</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
lucide.createIcons();

const BASE_PATH = '<?= BASE_PATH ?>';

async function generateReport(reportType) {
    if (!confirm(`Generate ${reportType.replace(/_/g, ' ')} report?`)) return;
    
    const exportFormat = prompt('Export format (csv/pdf):', 'csv');
    if (!exportFormat) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/reports/generate.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ report_type: reportType, format: exportFormat })
        });
        
        if (response.ok && exportFormat === 'csv') {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${reportType}_${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            a.remove();
            alert('Report downloaded successfully!');
        } else {
            const result = await response.json();
            alert(result.message || 'Report generated successfully!');
        }
    } catch (error) {
        alert('Error generating report: ' + error.message);
    }
}

function openCustomReportBuilder() {
    alert('Custom report builder coming soon!');
}
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
