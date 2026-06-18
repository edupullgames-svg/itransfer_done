<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Ensure user is logged in and has permission
if (!Auth::check() || Auth::user()['role'] !== 'sales_admin') {
    header('Location: ' . BASE_PATH . '/sales/login');
    exit;
}

// Fetch all invoices
try {
    $stmt = $pdo->query("SELECT i.*, a.company_name, a.contact_email 
                         FROM invoices i 
                         JOIN adverts a ON i.advert_id = a.id 
                         ORDER BY i.created_at DESC");
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $invoices = [];
}

$pageTitle = "Invoices";
ob_start();
?>

<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="p-6 border-b border-slate-100">
        <h2 class="text-lg font-bold text-slate-800">Invoice History</h2>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600">
            <thead class="bg-slate-50 text-slate-900 font-medium">
                <tr>
                    <th class="px-6 py-3">Invoice #</th>
                    <th class="px-6 py-3">Client</th>
                    <th class="px-6 py-3">Amount</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3">Date</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($invoices as $inv): ?>
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-6 py-4 font-mono text-slate-500">
                        <?= htmlspecialchars($inv['invoice_number']) ?>
                    </td>
                    <td class="px-6 py-4">
                        <div class="font-medium text-slate-900"><?= htmlspecialchars($inv['company_name']) ?></div>
                        <div class="text-xs text-slate-500"><?= htmlspecialchars($inv['contact_email']) ?></div>
                    </td>
                    <td class="px-6 py-4 font-bold text-slate-900">
                        N$ <?= number_format($inv['amount'], 2) ?>
                    </td>
                    <td class="px-6 py-4">
                         <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                            <?= $inv['status'] === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                            <?= strtoupper($inv['status']) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-slate-500">
                        <?= date('M d, Y', strtotime($inv['created_at'])) ?>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <button class="text-blue-600 hover:text-blue-800 font-medium text-xs">
                            Resend Email
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($invoices)): ?>
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-slate-500">
                        No invoices found.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/sales.php';
?>
