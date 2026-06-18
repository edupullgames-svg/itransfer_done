<?php
/**
 * Admin Create/Edit Advertisement Page
 * Full CRUD functionality for managing platform advertisements
 * Supports both Paid and Sponsored (Free) adverts
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';
require_once __DIR__ . '/../../includes/CSRF.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);

// Check if editing existing advert
$isEdit = isset($_GET['id']) && is_numeric($_GET['id']);
$advert = [];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM adverts WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $advert = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$advert) {
        header("Location: " . BASE_PATH . "/admin/adverts/index.php?error=notfound");
        exit;
    }
    
    $layout->setPageTitle('Edit Advertisement')
           ->setPageDescription('Modify existing advertisement details')
           ->addBreadcrumb('Adverts', BASE_PATH . '/admin/adverts/index.php')
           ->addBreadcrumb('Edit');
} else {
    $layout->setPageTitle('Create Advertisement')
           ->setPageDescription('Add a new advertisement to the platform')
           ->addBreadcrumb('Adverts', BASE_PATH . '/admin/adverts/index.php')
           ->addBreadcrumb('Create');
}

$layout->setSidebarActive('adverts');

// Paid advert pricing table
$paidPricingTable = [
    7 => ['price' => 1200, 'label' => '1 Week'],
    14 => ['price' => 2000, 'label' => '2 Weeks'],
    30 => ['price' => 3500, 'label' => '1 Month'],
    90 => ['price' => 9000, 'label' => '3 Months'],
    180 => ['price' => 18000, 'label' => '6 Months'],
    365 => ['price' => 30000, 'label' => '1 Year']
];

// Sponsored (Free) advert duration options
$sponsoredDurations = [
    1 => ['price' => 0, 'label' => '1 Day'],
    7 => ['price' => 0, 'label' => '1 Week'],
    30 => ['price' => 0, 'label' => '1 Month'],
    365 => ['price' => 0, 'label' => '1 Year']
];

// Placement options
$placements = [
    'hero' => 'Hero Banner',
    'sidebar' => 'Sidebar',
    'footer' => 'Footer',
    'popup' => 'Popup',
    'dashboard_top' => 'Dashboard Top',
    'feed' => 'In-Feed',
    'browse' => 'Browse Page',
    'all' => 'All Placements'
];

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="max-w-5xl">
    <!-- Auto-save indicator -->
    <div id="autosave-indicator" class="hidden fixed top-20 right-8 bg-green-500 text-white px-4 py-2 rounded-lg shadow-lg z-50 flex items-center gap-2 animate-fade-in">
        <i data-lucide="check-circle" class="w-4 h-4"></i>
        <span>Draft auto-saved</span>
    </div>

    <form id="advertForm" method="POST" action="<?= BASE_PATH ?>/api/admin/adverts/<?= $isEdit ? 'edit' : 'create' ?>.php" enctype="multipart/form-data" class="space-y-6">
        <?php if ($isEdit): ?>
        <input type="hidden" name="advert_id" value="<?= $advert['id'] ?>">
        <?php endif; ?>

        <?= CSRF::input() ?>

        <!-- Added Advert Type Selection (Paid vs Sponsored) -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-6 border-b border-gray-200 bg-gray-50">
                <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i data-lucide="tag" class="w-5 h-5 text-gray-600"></i>
                    Advert Type
                </h2>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-2 gap-4">
                    <label class="relative cursor-pointer">
                        <input type="radio" name="is_sponsored" value="0" class="peer sr-only" 
                               <?= !($advert['is_sponsored'] ?? false) ? 'checked' : '' ?>>
                        <div class="p-5 border-2 border-gray-200 rounded-xl peer-checked:border-red-500 peer-checked:bg-red-50 transition-all">
                            <div class="flex items-center gap-3 mb-3">
                                <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                                    <i data-lucide="credit-card" class="w-5 h-5 text-red-600"></i>
                                </div>
                                <div>
                                    <p class="font-bold text-gray-900">Paid Advert</p>
                                    <p class="text-xs text-gray-500">Client pays for advertising</p>
                                </div>
                            </div>
                            <ul class="text-xs text-gray-600 space-y-1">
                                <li class="flex items-center gap-1"><i data-lucide="check" class="w-3 h-3 text-green-500"></i> Invoice generated</li>
                                <li class="flex items-center gap-1"><i data-lucide="check" class="w-3 h-3 text-green-500"></i> Payment tracking</li>
                                <li class="flex items-center gap-1"><i data-lucide="check" class="w-3 h-3 text-green-500"></i> Revenue reporting</li>
                            </ul>
                        </div>
                    </label>
                    <label class="relative cursor-pointer">
                        <input type="radio" name="is_sponsored" value="1" class="peer sr-only"
                               <?= ($advert['is_sponsored'] ?? false) ? 'checked' : '' ?>>
                        <div class="p-5 border-2 border-gray-200 rounded-xl peer-checked:border-emerald-500 peer-checked:bg-emerald-50 transition-all">
                            <div class="flex items-center gap-3 mb-3">
                                <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center">
                                    <i data-lucide="gift" class="w-5 h-5 text-emerald-600"></i>
                                </div>
                                <div>
                                    <p class="font-bold text-gray-900">Sponsored Advert</p>
                                    <p class="text-xs text-gray-500">Free promotional placement</p>
                                </div>
                            </div>
                            <ul class="text-xs text-gray-600 space-y-1">
                                <li class="flex items-center gap-1"><i data-lucide="check" class="w-3 h-3 text-green-500"></i> No payment required</li>
                                <li class="flex items-center gap-1"><i data-lucide="check" class="w-3 h-3 text-green-500"></i> Immediate activation</li>
                                <li class="flex items-center gap-1"><i data-lucide="check" class="w-3 h-3 text-green-500"></i> Partner promotions</li>
                            </ul>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        <!-- Company Information -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-6 border-b border-gray-200 bg-gray-50">
                <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i data-lucide="building-2" class="w-5 h-5 text-gray-600"></i>
                    Advertiser Information
                </h2>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Company Name <span class="text-red-500">*</span></label>
                    <input type="text" name="company_name" required
                           value="<?= htmlspecialchars($advert['company_name'] ?? '') ?>"
                           placeholder="e.g., Acme Corporation"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Contact Email <span class="text-red-500">*</span></label>
                    <input type="email" name="contact_email" required
                           value="<?= htmlspecialchars($advert['contact_email'] ?? '') ?>"
                           placeholder="e.g., ads@company.com"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
            </div>
        </div>

        <!-- Advertisement Details -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-6 border-b border-gray-200 bg-gray-50">
                <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i data-lucide="megaphone" class="w-5 h-5 text-gray-600"></i>
                    Advertisement Details
                </h2>
            </div>
            <div class="p-6 space-y-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Ad Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" required
                           value="<?= htmlspecialchars($advert['title'] ?? '') ?>"
                           placeholder="e.g., Summer Sale - 50% Off"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Target URL</label>
                    <input type="url" name="target_url"
                           value="<?= htmlspecialchars($advert['target_url'] ?? '') ?>"
                           placeholder="https://www.example.com/landing-page"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                    <p class="text-xs text-gray-500 mt-1">URL where users will be redirected when clicking the ad</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Placement <span class="text-red-500">*</span></label>
                        <select name="placement" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                            <?php foreach ($placements as $value => $label): ?>
                            <option value="<?= $value ?>" <?= ($advert['placement'] ?? '') === $value ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Duration <span class="text-red-500">*</span></label>
                        <!-- Added separate duration selects for paid and sponsored -->
                        <!-- Paid Duration Select -->
                        <select name="duration_days_paid" id="paidDurationSelect" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                            <?php foreach ($paidPricingTable as $days => $info): ?>
                            <option value="<?= $days ?>" data-price="<?= $info['price'] ?>" <?= ($advert['duration_days'] ?? 30) == $days ? 'selected' : '' ?>>
                                <?= $info['label'] ?> - N$<?= number_format($info['price']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <!-- Sponsored Duration Select (hidden by default) -->
                        <select name="duration_days_sponsored" id="sponsoredDurationSelect" class="hidden w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
                            <?php foreach ($sponsoredDurations as $days => $info): ?>
                            <option value="<?= $days ?>" data-price="0" <?= ($advert['duration_days'] ?? 30) == $days ? 'selected' : '' ?>>
                                <?= $info['label'] ?> - FREE
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <!-- Hidden input to store actual duration_days value -->
                        <input type="hidden" name="duration_days" id="durationDaysInput" value="<?= $advert['duration_days'] ?? 30 ?>">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Start Date <span class="text-red-500">*</span></label>
                        <input type="date" name="start_date" required
                               value="<?= $advert['start_date'] ?? date('Y-m-d') ?>"
                               min="<?= date('Y-m-d') ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">End Date</label>
                        <input type="date" name="end_date" id="endDateInput" readonly
                               value="<?= $advert['end_date'] ?? '' ?>"
                               class="w-full px-4 py-3 border border-gray-200 rounded-lg bg-gray-50 text-gray-600">
                        <p class="text-xs text-gray-500 mt-1">Auto-calculated based on duration</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Image Upload with Drag & Drop + Preview -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-6 border-b border-gray-200 bg-gray-50">
                <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i data-lucide="image" class="w-5 h-5 text-gray-600"></i>
                    Advertisement Image
                </h2>
                <p class="text-sm text-gray-500 mt-1">Upload or drag and drop your advertisement image</p>
            </div>
            <div class="p-6">
                <?php if ($isEdit && !empty($advert['image_url'])): ?>
                <div class="mb-6">
                    <p class="text-sm font-medium text-gray-700 mb-3">Current Image:</p>
                    <div class="relative inline-block group">
                        <img src="<?= htmlspecialchars($advert['image_url']) ?>" alt="Current Ad" 
                             class="max-w-md rounded-xl border-2 border-gray-200 shadow-md transition-transform group-hover:scale-[1.02]">
                        <span class="absolute top-3 right-3 bg-green-500 text-white text-xs font-bold px-3 py-1 rounded-full shadow-lg">Active</span>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Enhanced drag-and-drop with live preview and cropping indicator -->
                <div id="dropZone" class="border-2 border-dashed border-gray-300 rounded-xl p-12 text-center hover:border-red-400 hover:bg-red-50/50 transition-all cursor-pointer relative">
                    <input type="file" name="image_file" id="imageFile" accept=".jpg,.jpeg,.png,.webp,.gif" class="hidden" onchange="handleFileSelect(event)">
                    
                    <div id="uploadPlaceholder" class="space-y-4">
                        <i data-lucide="upload-cloud" class="w-16 h-16 text-gray-400 mx-auto"></i>
                        <div>
                            <p class="text-gray-700 font-semibold text-lg mb-1">
                                <?= $isEdit ? 'Upload new image to replace' : 'Drop your image here or click to browse' ?>
                            </p>
                            <p class="text-sm text-gray-500">Supports JPG, PNG, WEBP, GIF (max 5MB)</p>
                            <p class="text-xs text-gray-400 mt-2">Recommended size: 1200x628px for optimal display</p>
                        </div>
                    </div>
                    
                    <div id="uploadPreview" class="hidden space-y-4">
                        <div class="relative inline-block">
                            <img id="previewImage" src="/placeholder.svg" alt="Preview" class="max-w-md max-h-64 rounded-lg border-2 border-green-500 shadow-lg mx-auto">
                            <button type="button" onclick="clearImagePreview()" class="absolute -top-3 -right-3 bg-red-500 text-white rounded-full w-8 h-8 flex items-center justify-center hover:bg-red-600 transition-colors shadow-lg">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>
                        <div class="flex items-center justify-center gap-3 text-green-600">
                            <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                            <p class="font-semibold" id="fileName"></p>
                            <span id="fileSize" class="text-sm text-gray-500"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status & Options -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-6 border-b border-gray-200 bg-gray-50">
                <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i data-lucide="settings" class="w-5 h-5 text-gray-600"></i>
                    Status & Options
                </h2>
            </div>
            <div class="p-6 space-y-4">
                <?php if ($isEdit): ?>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="pending_payment" <?= ($advert['status'] ?? '') === 'pending_payment' ? 'selected' : '' ?>>Pending Payment</option>
                        <option value="active" <?= ($advert['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="paused" <?= ($advert['status'] ?? '') === 'paused' ? 'selected' : '' ?>>Paused</option>
                        <option value="expired" <?= ($advert['status'] ?? '') === 'expired' ? 'selected' : '' ?>>Expired</option>
                        <option value="rejected" <?= ($advert['status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                    </select>
                </div>
                <?php else: ?>
                <!-- Show activate immediately only for paid adverts -->
                <div id="activateImmediatelyOption">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="activate_immediately" class="w-5 h-5 rounded border-gray-300 text-red-600 focus:ring-red-500">
                        <div>
                            <span class="font-medium text-gray-900">Activate Immediately</span>
                            <p class="text-xs text-gray-500">Skip payment verification and set status to Active</p>
                        </div>
                    </label>
                </div>
                <!-- Sponsored adverts are always activated immediately -->
                <div id="sponsoredAutoActiveNotice" class="hidden">
                    <div class="flex items-center gap-3 p-4 bg-emerald-50 border-2 border-emerald-200 rounded-lg">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600"></i>
                        <div>
                            <span class="font-medium text-emerald-900">Sponsored adverts are activated immediately</span>
                            <p class="text-xs text-emerald-700">No payment required - advert will go live as soon as you create it</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pricing summary card (paid adverts only) -->
        <div id="pricingSummaryCard" class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl shadow-sm border-2 border-gray-200 overflow-hidden">
            <div class="p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i data-lucide="calculator" class="w-5 h-5 text-gray-600"></i>
                    Pricing Summary
                </h3>
                <div class="space-y-3">
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-gray-600">Duration:</span>
                        <span class="font-semibold text-gray-900" id="summaryDuration">1 Month</span>
                    </div>
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-gray-600">Placement:</span>
                        <span class="font-semibold text-gray-900" id="summaryPlacement">Hero Banner</span>
                    </div>
                    <div class="border-t-2 border-gray-300 pt-3 flex justify-between items-center">
                        <span class="text-lg font-bold text-gray-900">Total:</span>
                        <span class="text-2xl font-black text-red-600" id="summaryPrice">N$3,500</span>
                    </div>
                    <p class="text-xs text-gray-500 italic">
                        <i data-lucide="info" class="w-3 h-3 inline"></i>
                        Estimated reach: <span id="summaryReach">~5,000 views</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- Submit Button Section -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-6">
                <div class="flex gap-4 justify-end">
                    <a href="<?= BASE_PATH ?>/admin/adverts/index.php" 
                       class="px-6 py-3 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors inline-flex items-center gap-2">
                        <i data-lucide="x" class="w-5 h-5"></i>
                        <span>Cancel</span>
                    </a>
                    <button type="submit" id="submitBtn"
                            class="px-6 py-3 bg-gradient-to-r from-red-600 to-red-700 text-white font-semibold rounded-lg hover:from-red-700 hover:to-red-800 transition-all shadow-md hover:shadow-lg flex items-center gap-2">
                        <i data-lucide="save" class="w-5 h-5"></i>
                        <span id="submitBtnText"><?= $isEdit ? 'Update' : 'Create' ?> Advertisement</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const isEdit = <?= $isEdit ? 'true' : 'false' ?>;

function updateCSRFToken(newToken) {
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    if (csrfInput && newToken) {
        csrfInput.value = newToken;
    }
}

function updateAdvertType() {
    const isSponsored = document.querySelector('input[name="is_sponsored"]:checked').value === '1';
    
    const paidDuration = document.getElementById('paidDurationSelect');
    const sponsoredDuration = document.getElementById('sponsoredDurationSelect');
    const activateOption = document.getElementById('activateImmediatelyOption');
    const sponsoredAutoActivateNotice = document.getElementById('sponsoredAutoActiveNotice');
    
    if (isSponsored) {
        paidDuration.classList.add('hidden');
        paidDuration.name = '';
        sponsoredDuration.classList.remove('hidden');
        sponsoredDuration.name = 'duration_days_sponsored';
        if (activateOption) activateOption.classList.add('hidden');
        if (sponsoredAutoActivateNotice) sponsoredAutoActivateNotice.classList.remove('hidden');
    } else {
        paidDuration.classList.remove('hidden');
        paidDuration.name = 'duration_days_paid';
        sponsoredDuration.classList.add('hidden');
        sponsoredDuration.name = '';
        if (activateOption) activateOption.classList.remove('hidden');
        if (sponsoredAutoActivateNotice) sponsoredAutoActivateNotice.classList.add('hidden');
    }
    
    calculateEndDate();
    updatePricingSummary();
    lucide.createIcons();
}

// Listen for advert type changes
document.querySelectorAll('input[name="is_sponsored"]').forEach(radio => {
    radio.addEventListener('change', updateAdvertType);
});

// Calculate end date based on start date and duration
function calculateEndDate() {
    const startDate = document.querySelector('input[name="start_date"]').value;
    const isSponsored = document.querySelector('input[name="is_sponsored"]:checked').value === '1';
    const durationSelect = isSponsored 
        ? document.getElementById('sponsoredDurationSelect')
        : document.getElementById('paidDurationSelect');
    const duration = durationSelect.value;
    
    // Update hidden input
    document.getElementById('durationDaysInput').value = duration;
    
    if (startDate && duration) {
        const start = new Date(startDate);
        start.setDate(start.getDate() + parseInt(duration));
        document.getElementById('endDateInput').value = start.toISOString().split('T')[0];
    }
}

// Update pricing summary dynamically
function updatePricingSummary() {
    const isPaid = document.querySelector('input[name="is_sponsored"]:checked').value === '0';
    const durationSelect = isPaid ? document.getElementById('paidDurationSelect') : document.getElementById('sponsoredDurationSelect');
    const placement = document.querySelector('select[name="placement"]');
    
    const selectedOption = durationSelect.options[durationSelect.selectedIndex];
    const price = selectedOption.dataset.price;
    const durationLabel = selectedOption.textContent;
    
    document.getElementById('summaryDuration').textContent = durationLabel.split(' - ')[0];
    document.getElementById('summaryPlacement').textContent = placement.options[placement.selectedIndex].textContent;
    document.getElementById('summaryPrice').textContent = isPaid ? `N$${parseInt(price).toLocaleString()}` : 'FREE';
    
    // Show/hide pricing card
    document.getElementById('pricingSummaryCard').style.display = isPaid ? 'block' : 'none';
    
    updateReachEstimate();
}

// Update reach estimate dynamically
function updateReachEstimate() {
    const placement = document.querySelector('select[name="placement"]').value;
    const duration = parseInt(document.getElementById('durationDaysInput').value);
    
    const reachMap = {
        'hero': 150,
        'sidebar': 80,
        'footer': 50,
        'popup': 200,
        'dashboard_top': 120,
        'feed': 100,
        'browse': 90,
        'all': 180
    };
    
    const dailyViews = reachMap[placement] || 100;
    const totalReach = Math.floor(dailyViews * duration);
    
    document.getElementById('summaryReach').textContent = `~${totalReach.toLocaleString()} views`;
}

document.getElementById('advertForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const submitBtn = document.getElementById('submitBtn');
    const originalText = document.getElementById('submitBtnText').textContent;
    
    console.log('[v0] Form submission started. isEdit:', isEdit);
    
    // Disable button during submission
    submitBtn.disabled = true;
    document.getElementById('submitBtnText').innerHTML = '<i data-lucide="loader" class="w-5 h-5 animate-spin"></i> Saving...';
    lucide.createIcons();
    
    const formData = new FormData(e.target);
    
    // Get the active duration select (paid or sponsored)
    const isPaid = document.querySelector('input[name="is_sponsored"]:checked').value === '0';
    const durationSelect = isPaid ? document.getElementById('paidDurationSelect') : document.getElementById('sponsoredDurationSelect');
    formData.set('duration_days', durationSelect.value);
    
   const endpoint = isEdit
        ? '/api/admin/adverts/edit.php'
        : '/api/admin/adverts/create.php';

    
    console.log('[v0] Submitting to:', endpoint);
    console.log('[v0] FormData entries:', Array.from(formData.entries()));
    
    try {
        const response = await fetch(endpoint, {
            method: 'POST',
            body: formData
        });
        
        console.log('[v0] Response status:', response.status);
        
        const result = await response.json();
        console.log('[v0] Response data:', result);
        
        if (result.success) {
            if (result.csrf_token) {
                const csrfInput = document.querySelector('input[name="csrf_token"]');
                if (csrfInput) {
                    csrfInput.value = result.csrf_token;
                    console.log('[v0] Updated CSRF token for next save');
                }
            }
            
            showToast(result.message || (isEdit ? "Advertisement updated successfully!" : "Advertisement created successfully!"), 'success');
            
            // Redirect after short delay
            setTimeout(() => {
                window.location.href = `${BASE_PATH}/admin/adverts/index.php`;
            }, 1500);
        } else {
            console.error('[v0] Server returned error:', result.message);
            showToast(result.message || 'Failed to save advertisement', 'error');
            
            submitBtn.disabled = false;
            document.getElementById('submitBtnText').textContent = originalText;
        }
    } catch (error) {
        console.error('[v0] Network error details:', error);
        console.error('[v0] Error name:', error.name);
        console.error('[v0] Error message:', error.message);
        
        let errorMessage = 'Network error. ';
        if (error.message.includes('Failed to fetch')) {
            errorMessage += 'Cannot connect to server. Check if server is running.';
        } else if (error.message.includes('JSON')) {
            errorMessage += 'Server returned invalid response. Check PHP errors.';
        } else {
            errorMessage += error.message;
        }
        
        showToast(errorMessage, 'error');
        submitBtn.disabled = false;
        document.getElementById('submitBtnText').textContent = originalText;
    }
});

// File upload preview
document.getElementById('imageFile').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        document.getElementById('uploadPlaceholder').classList.add('hidden');
        document.getElementById('uploadPreview').classList.remove('hidden');
        document.getElementById('fileName').textContent = file.name;
        document.getElementById('fileSize').textContent = `(${(file.size / 1024).toFixed(1)} KB)`;
        lucide.createIcons();
    }
});

function showToast(message, type = 'info') {
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        warning: 'bg-yellow-500',
        info: 'bg-blue-500'
    };
    
    const icons = {
        success: 'check-circle',
        error: 'x-circle',
        warning: 'alert-circle',
        info: 'info'
    };
    
    const toast = document.createElement('div');
    toast.className = `fixed top-20 right-8 ${colors[type]} text-white px-6 py-4 rounded-lg shadow-2xl z-50 flex items-center gap-3 animate-fade-in`;
    toast.innerHTML = `
        <i data-lucide="${icons[type]}" class="w-5 h-5"></i>
        <span class="font-medium">${message}</span>
    `;
    
    document.body.appendChild(toast);
    lucide.createIcons();
    
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s';
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

// Event listeners for dynamic updates
document.querySelectorAll('select[name="placement"], #paidDurationSelect, #sponsoredDurationSelect').forEach(el => {
    el.addEventListener('change', updatePricingSummary);
});

document.querySelectorAll('input[name="is_sponsored"]').forEach(radio => {
    radio.addEventListener('change', updatePricingSummary);
});

// Initialize on page load
updatePricingSummary();

// Drag and drop handlers
const dropZone = document.getElementById('dropZone');
const fileInput = document.getElementById('imageFile');

['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
    dropZone.addEventListener(eventName, preventDefaults, false);
});

function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
}

['dragenter', 'dragover'].forEach(eventName => {
    dropZone.addEventListener(eventName, () => {
        dropZone.classList.add('border-red-500', 'bg-red-50');
    }, false);
});

['dragleave', 'drop'].forEach(eventName => {
    dropZone.addEventListener(eventName, () => {
        dropZone.classList.remove('border-red-500', 'bg-red-50');
    }, false);
});

dropZone.addEventListener('drop', (e) => {
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        fileInput.files = files;
        handleFileSelect({ target: fileInput });
    }
}, false);

dropZone.addEventListener('click', () => {
    fileInput.click();
});

function handleFileSelect(event) {
    const file = event.target.files[0];
    if (!file) return;
    
    // Validate file
    const validTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!validTypes.includes(file.type)) {
        alert('Please select a valid image file (JPG, PNG, WEBP, or GIF)');
        return;
    }
    
    const maxSize = 5 * 1024 * 1024; // 5MB
    if (file.size > maxSize) {
        alert('File size must be less than 5MB');
        return;
    }
    
    // Show preview
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('previewImage').src = e.target.result;
        document.getElementById('fileName').textContent = file.name;
        document.getElementById('fileSize').textContent = `(${(file.size / 1024).toFixed(1)} KB)`;
        document.getElementById('uploadPlaceholder').classList.add('hidden');
        document.getElementById('uploadPreview').classList.remove('hidden');
        lucide.createIcons();
    };
    reader.readAsDataURL(file);
}

function clearImagePreview() {
    fileInput.value = '';
    document.getElementById('uploadPlaceholder').classList.remove('hidden');
    document.getElementById('uploadPreview').classList.add('hidden');
    lucide.createIcons();
}

lucide.createIcons();
</script>

<style>
@keyframes fade-in {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.animate-fade-in {
    animation: fade-in 0.3s ease-out;
}

#dropZone {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

#dropZone:hover {
    transform: scale(1.01);
}

.badge-pill {
    @apply px-3 py-1 rounded-full text-xs font-semibold inline-block;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
}
</style>

<?php $layout->renderFooter(); ?>
