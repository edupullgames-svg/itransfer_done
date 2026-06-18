<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check() || Auth::user()['role'] !== 'sales_admin') {
    header('Location: ' . BASE_PATH . '/sales/login');
    exit;
}

$pageTitle = "Sales Settings";
ob_start();

$stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
$stmt->execute(['invoice_bank_details']);
$bankDetails = $stmt->fetchColumn();

if (!$bankDetails) {
    $bankDetails = "POPYA ASSISTANCE FOUNDATION\nBank: Bank Windhoek\nAccount Number: CHK-8045950486\nBranch Code: 483-373\nSWIFT Code: BWLINANX\nAccount Type: BUSINESS CHEQUE ACCOUNT\nRef: Invoice Number";
}
?>

<div class="max-w-2xl">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden mb-6">
        <div class="p-6 border-b border-slate-100">
            <h2 class="text-lg font-bold text-slate-800">Pricing Configuration</h2>
            <p class="text-sm text-slate-500">Update standard rates for advertising packages.</p>
        </div>
        <div class="p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">1 Week Rate (N$)</label>
                    <input type="number" value="1200" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">1 Month Rate (N$)</label>
                    <input type="number" value="3500" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
            </div>
            <div class="flex justify-end">
                <button class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
                    Save Changes
                </button>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-6 border-b border-slate-100">
            <h2 class="text-lg font-bold text-slate-800">Invoice Settings</h2>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Bank Details (appears on invoice)</label>
                <!-- Use dynamic value and added ID/name for saving -->
                <textarea id="bankDetailsInput" rows="5" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none font-mono text-sm"><?= htmlspecialchars($bankDetails) ?></textarea>
            </div>
            <div class="flex justify-end">
                <!-- Added onclick handler -->
                <button onclick="saveBankDetails()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
                    Update Invoice Details
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Added script to save settings -->
<script>
async function saveBankDetails() {
    const details = document.getElementById('bankDetailsInput').value;
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/sales/update_bank_details.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ bank_details: details })
        });
        const result = await response.json();
        if (result.success) {
            alert('Bank details updated successfully');
        } else {
            alert('Error: ' + result.error);
        }
    } catch (e) {
        alert('Failed to save details');
    }
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/sales.php';
?>
