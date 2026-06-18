<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

ini_set('display_errors', 0);
error_reporting(E_ALL);

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, 'Pricing Management', 'adverts', $adminUser);
$layout->setPageDescription('Manage advertisement pricing tiers and packages')
       ->addBreadcrumb('Adverts', BASE_PATH . '/admin/adverts')
       ->addBreadcrumb('Pricing');

// Get all pricing (paid and sponsored)
$pricing = [];
try {
    $stmt = $pdo->query("
        SELECT * FROM advert_pricing 
        ORDER BY advert_type, display_order ASC
    ");
    $pricing = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Pricing list error: " . $e->getMessage());
    $pricing = [];
}

// Separate by type
$paidPricing = array_filter($pricing, fn($p) => $p['advert_type'] === 'paid');
$sponsoredPricing = array_filter($pricing, fn($p) => $p['advert_type'] === 'sponsored');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Page Header -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Pricing Management</h1>
                <p class="text-sm text-gray-600 mt-1">Configure advertisement pricing tiers</p>
            </div>
            <button onclick="openCreatePricingModal()" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i> Add Pricing Tier
            </button>
        </div>
    </div>

    <!-- Paid Adverts Pricing -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-red-50 to-red-100">
            <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <i data-lucide="credit-card" class="w-5 h-5 text-red-600"></i>
                Paid Advertisement Pricing
            </h2>
            <p class="text-sm text-gray-600 mt-1">Commercial advertising packages</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left font-semibold text-gray-700">Duration</th>
                        <th class="px-6 py-3 text-left font-semibold text-gray-700">Price (NAD)</th>
                        <th class="px-6 py-3 text-left font-semibold text-gray-700">Description</th>
                        <th class="px-6 py-3 text-left font-semibold text-gray-700">Status</th>
                        <th class="px-6 py-3 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paidPricing as $price): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-6 py-4 font-semibold text-gray-900"><?= htmlspecialchars($price['label']) ?></td>
                        <td class="px-6 py-4 text-gray-900">N$<?= number_format($price['price'], 2) ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($price['description'] ?? '') ?></td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $price['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' ?>">
                                <?= $price['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <button onclick='editPricing(<?= json_encode($price, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="px-3 py-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Edit">
                                <i data-lucide="pencil" class="w-4 h-4"></i>
                            </button>
                            <button onclick="togglePricingStatus(<?= $price['id'] ?>, <?= $price['is_active'] ? 0 : 1 ?>)" class="px-3 py-2 text-<?= $price['is_active'] ? 'yellow' : 'green' ?>-600 hover:bg-<?= $price['is_active'] ? 'yellow' : 'green' ?>-50 rounded-lg transition-colors" title="<?= $price['is_active'] ? 'Deactivate' : 'Activate' ?>">
                                <i data-lucide="<?= $price['is_active'] ? 'toggle-right' : 'toggle-left' ?>" class="w-4 h-4"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Sponsored Adverts Pricing -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-emerald-50 to-emerald-100">
            <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <i data-lucide="gift" class="w-5 h-5 text-emerald-600"></i>
                Sponsored Advertisement Pricing
            </h2>
            <p class="text-sm text-gray-600 mt-1">Free promotional placements</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left font-semibold text-gray-700">Duration</th>
                        <th class="px-6 py-3 text-left font-semibold text-gray-700">Price</th>
                        <th class="px-6 py-3 text-left font-semibold text-gray-700">Description</th>
                        <th class="px-6 py-3 text-left font-semibold text-gray-700">Status</th>
                        <th class="px-6 py-3 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sponsoredPricing as $price): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-6 py-4 font-semibold text-gray-900"><?= htmlspecialchars($price['label']) ?></td>
                        <td class="px-6 py-4 text-emerald-600 font-semibold">FREE</td>
                        <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($price['description'] ?? '') ?></td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $price['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' ?>">
                                <?= $price['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <button onclick='editPricing(<?= json_encode($price, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="px-3 py-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Edit">
                                <i data-lucide="pencil" class="w-4 h-4"></i>
                            </button>
                            <button onclick="togglePricingStatus(<?= $price['id'] ?>, <?= $price['is_active'] ? 0 : 1 ?>)" class="px-3 py-2 text-<?= $price['is_active'] ? 'yellow' : 'green' ?>-600 hover:bg-<?= $price['is_active'] ? 'yellow' : 'green' ?>-50 rounded-lg transition-colors" title="<?= $price['is_active'] ? 'Deactivate' : 'Activate' ?>">
                                <i data-lucide="<?= $price['is_active'] ? 'toggle-right' : 'toggle-left' ?>" class="w-4 h-4"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Pricing Modal -->
<div id="pricingModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl w-full max-w-2xl shadow-2xl">
        <div class="sticky top-0 bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-4 flex items-center justify-between rounded-t-2xl">
            <div>
                <h3 class="text-xl font-bold" id="pricingModalTitle">Add Pricing Tier</h3>
                <p class="text-xs text-blue-100">Configure pricing details</p>
            </div>
            <button onclick="closePricingModal()" class="text-white/80 hover:text-white p-2 rounded-lg">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>

        <form id="pricingForm" class="p-6 space-y-4">
            <input type="hidden" id="pricingId" name="pricing_id">

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Advert Type</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="advert_type" value="paid" class="peer sr-only" checked>
                        <div class="p-3 border-2 border-gray-200 rounded-lg peer-checked:border-red-500 peer-checked:bg-red-50">
                            <p class="font-semibold text-gray-900">Paid</p>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="advert_type" value="sponsored" class="peer sr-only">
                        <div class="p-3 border-2 border-gray-200 rounded-lg peer-checked:border-emerald-500 peer-checked:bg-emerald-50">
                            <p class="font-semibold text-gray-900">Sponsored</p>
                        </div>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Duration (Days)</label>
                    <input type="number" name="duration_days" id="durationDaysInput" required min="1" max="9999"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Price (NAD)</label>
                    <input type="number" name="price" id="priceInput" required min="0" step="0.01"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Label</label>
                <input type="text" name="label" id="labelInput" required maxlength="100"
                       placeholder="e.g., 1 Week, 1 Month, etc."
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Description</label>
                <textarea name="description" id="descriptionInput" rows="3"
                          placeholder="Optional description..."
                          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Display Order</label>
                <input type="number" name="display_order" id="displayOrderInput" min="0" value="0"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
        </form>

        <div class="px-6 py-4 bg-gray-50 flex items-center justify-between rounded-b-2xl">
            <button onclick="closePricingModal()" class="px-5 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300">
                Cancel
            </button>
            <button onclick="submitPricingForm()" class="px-5 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 flex items-center gap-2">
                <i data-lucide="check" class="w-4 h-4"></i>
                <span id="pricingSubmitText">Save Pricing</span>
            </button>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="loading-overlay" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[60] hidden items-center justify-center">
    <div class="bg-white rounded-xl p-6 flex items-center gap-4 shadow-2xl">
        <div class="w-8 h-8 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
        <p class="font-semibold text-gray-700">Processing...</p>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';

function openCreatePricingModal() {
    document.getElementById('pricingModalTitle').textContent = 'Add Pricing Tier';
    document.getElementById('pricingSubmitText').textContent = 'Save Pricing';
    document.getElementById('pricingForm').reset();
    document.getElementById('pricingId').value = '';
    document.getElementById('pricingModal').classList.remove('hidden');
    document.getElementById('pricingModal').classList.add('flex');
    lucide.createIcons();
}

function editPricing(pricing) {
    document.getElementById('pricingModalTitle').textContent = 'Edit Pricing Tier';
    document.getElementById('pricingSubmitText').textContent = 'Update Pricing';
    document.getElementById('pricingId').value = pricing.id;
    document.querySelector(`input[name="advert_type"][value="${pricing.advert_type}"]`).checked = true;
    document.getElementById('durationDaysInput').value = pricing.duration_days;
    document.getElementById('priceInput').value = pricing.price;
    document.getElementById('labelInput').value = pricing.label;
    document.getElementById('descriptionInput').value = pricing.description || '';
    document.getElementById('displayOrderInput').value = pricing.display_order || 0;
    document.getElementById('pricingModal').classList.remove('hidden');
    document.getElementById('pricingModal').classList.add('flex');
    lucide.createIcons();
}

function closePricingModal() {
    document.getElementById('pricingModal').classList.add('hidden');
    document.getElementById('pricingModal').classList.remove('flex');
}

async function submitPricingForm() {
    const form = document.getElementById('pricingForm');
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    const formData = new FormData(form);
    const isEdit = !!document.getElementById('pricingId').value;

    document.getElementById('loading-overlay').classList.remove('hidden');
    document.getElementById('loading-overlay').classList.add('flex');

    try {
        const response = await fetch(`${BASE_PATH}/api/admin/adverts/pricing/${isEdit ? 'update' : 'create'}.php`, {
            method: 'POST',
            body: formData
        });

        const data = await response.json();
        
        if (data.success) {
            showToast(data.message, 'success');
            closePricingModal();
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(data.message || 'Operation failed', 'error');
        }
    } catch (error) {
        showToast('Network error', 'error');
    } finally {
        document.getElementById('loading-overlay').classList.add('hidden');
    }
}

async function togglePricingStatus(pricingId, newStatus) {
    if (!confirm(`${newStatus ? 'Activate' : 'Deactivate'} this pricing tier?`)) return;

    document.getElementById('loading-overlay').classList.remove('hidden');
    document.getElementById('loading-overlay').classList.add('flex');

    try {
        const response = await fetch(`${BASE_PATH}/api/admin/adverts/pricing/toggle.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pricing_id: pricingId, is_active: newStatus })
        });

        const data = await response.json();
        
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(data.message || 'Operation failed', 'error');
        }
    } catch (error) {
        showToast('Network error', 'error');
    } finally {
        document.getElementById('loading-overlay').classList.add('hidden');
    }
}

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 px-6 py-4 rounded-xl shadow-2xl z-[70] flex items-center gap-3 transform transition-all ${
        type === 'success' ? 'bg-green-600' : type === 'error' ? 'bg-red-600' : 'bg-yellow-600'
    } text-white font-semibold`;
    toast.innerHTML = `<i data-lucide="${type === 'success' ? 'check-circle' : type === 'error' ? 'x-circle' : 'alert-circle'}" class="w-5 h-5"></i> ${message}`;
    document.body.appendChild(toast);
    lucide.createIcons();
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

lucide.createIcons();
</script>

<?php
$layout->renderFooter();
?>
