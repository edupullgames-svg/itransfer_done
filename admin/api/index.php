<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('API Documentation')
       ->setPageDescription('Admin API endpoints and integration guide')
       ->setSidebarActive('api');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- API Overview -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">Admin API Overview</h2>
        <p class="text-gray-600 mb-4">
            The iTransfer Admin API provides programmatic access to manage users, payments, escrow transactions, transfers, and generate reports. 
            All endpoints require admin authentication and return standardized JSON responses.
        </p>
        
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
            <p class="text-blue-900 font-semibold mb-2"><i data-lucide="info" class="w-5 h-5 inline mr-2"></i>Base URL</p>
            <p class="text-blue-800 font-mono"><?= BASE_URL ?>/api/admin</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-sm font-semibold text-gray-700 mb-2"><i data-lucide="lock" class="w-4 h-4 inline mr-2"></i>Authentication</p>
                <p class="text-sm text-gray-600">Session-based with admin role required</p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-sm font-semibold text-gray-700 mb-2"><i data-lucide="code" class="w-4 h-4 inline mr-2"></i>Format</p>
                <p class="text-sm text-gray-600">JSON request/response</p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-sm font-semibold text-gray-700 mb-2"><i data-lucide="activity" class="w-4 h-4 inline mr-2"></i>Logging</p>
                <p class="text-sm text-gray-600">All actions logged for audit</p>
            </div>
        </div>
    </div>

    <!-- Endpoint Categories -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- User Management -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="users" class="w-6 h-6 text-blue-600"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900">User Management</h3>
            </div>
            <div class="space-y-3">
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-mono text-sm text-gray-700">GET</span>
                    <span class="text-gray-900 font-semibold text-sm">/users/list</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-mono text-sm text-gray-700">POST</span>
                    <span class="text-gray-900 font-semibold text-sm">/users/approve</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-mono text-sm text-gray-700">POST</span>
                    <span class="text-gray-900 font-semibold text-sm">/users/ban</span>
                </div>
            </div>
        </div>

        <!-- Payment Management -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="credit-card" class="w-6 h-6 text-orange-600"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900">Payment Management</h3>
            </div>
            <div class="space-y-3">
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-mono text-sm text-gray-700">GET</span>
                    <span class="text-gray-900 font-semibold text-sm">/payments/list</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-mono text-sm text-gray-700">POST</span>
                    <span class="text-gray-900 font-semibold text-sm">/payments/approve</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-mono text-sm text-gray-700">POST</span>
                    <span class="text-gray-900 font-semibold text-sm">/payments/refund</span>
                </div>
            </div>
        </div>

        <!-- Escrow Management -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="shield" class="w-6 h-6 text-purple-600"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900">Escrow Management</h3>
            </div>
            <div class="space-y-3">
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-mono text-sm text-gray-700">GET</span>
                    <span class="text-gray-900 font-semibold text-sm">/escrow/list</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-mono text-sm text-gray-700">POST</span>
                    <span class="text-gray-900 font-semibold text-sm">/escrow/release</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-mono text-sm text-gray-700">POST</span>
                    <span class="text-gray-900 font-semibold text-sm">/escrow/dispute</span>
                </div>
            </div>
        </div>

        <!-- Transfer Management -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="repeat" class="w-6 h-6 text-emerald-600"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900">Transfer Management</h3>
            </div>
            <div class="space-y-3">
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-mono text-sm text-gray-700">GET</span>
                    <span class="text-gray-900 font-semibold text-sm">/transfers/list</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-mono text-sm text-gray-700">POST</span>
                    <span class="text-gray-900 font-semibold text-sm">/transfers/approve</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-mono text-sm text-gray-700">POST</span>
                    <span class="text-gray-900 font-semibold text-sm">/transfers/complete</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Response Format -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Standard Response Format</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <p class="text-sm font-semibold text-gray-700 mb-2">Success Response (200)</p>
                <pre class="bg-gray-900 text-gray-100 p-4 rounded-lg text-xs overflow-x-auto"><code>{
  "success": true,
  "message": "Operation successful",
  "data": { ... },
  "timestamp": "2024-12-10 14:30:00"
}</code></pre>
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-700 mb-2">Error Response (400)</p>
                <pre class="bg-gray-900 text-gray-100 p-4 rounded-lg text-xs overflow-x-auto"><code>{
  "success": false,
  "message": "Operation failed",
  "errors": { ... },
  "timestamp": "2024-12-10 14:30:00"
}</code></pre>
            </div>
        </div>
    </div>

    <!-- Documentation Link -->
    <div class="bg-gradient-to-r from-red-50 to-orange-50 rounded-xl shadow-sm border border-red-200 p-6">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center flex-shrink-0">
                <i data-lucide="file-text" class="w-6 h-6 text-red-600"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Full Documentation</h3>
                <p class="text-gray-600 mb-4">
                    For complete API documentation with request/response examples, error codes, and integration guides, 
                    refer to the <code class="bg-white px-2 py-1 rounded">API_DOCUMENTATION.md</code> file.
                </p>
                <a href="<?= BASE_PATH ?>/API_DOCUMENTATION.md" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors">
                    <i data-lucide="external-link" class="w-4 h-4"></i> View Full Documentation
                </a>
            </div>
        </div>
    </div>
</div>

<?php $layout->renderFooter(); ?>
