<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check() || Auth::user()['role'] !== 'sales_admin') {
    header('Location: ' . BASE_PATH . '/sales/login');
    exit;
}

$pageTitle = "Email Campaigns";
ob_start();
?>

<div class="bg-white rounded-xl shadow-sm border border-slate-200 p-8 text-center">
    <div class="w-16 h-16 bg-blue-50 rounded-full flex items-center justify-center mx-auto mb-4 text-blue-600">
        <i data-lucide="mail" class="w-8 h-8"></i>
    </div>
    <h2 class="text-xl font-bold text-slate-900 mb-2">Email Campaigns</h2>
    <p class="text-slate-500 max-w-md mx-auto mb-6">
        Automated email marketing campaigns and newsletters feature coming soon. Manage your subscriber lists and blast corporate offers.
    </p>
    <button class="px-4 py-2 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 transition-colors font-medium">
        Coming Soon
    </button>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/sales.php';
?>
