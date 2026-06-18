<?php
/**
 * Admin Adverts Management Page
 * Completely remodeled with modern command-center design
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdvertService.php';

// Admin check
requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    header("Location: " . BASE_PATH . "/dashboard");
    exit;
}

$advertService = new AdvertService($pdo);
$stats = $advertService->getStats();

// Get all adverts
$stmt = $pdo->query("SELECT a.*, i.invoice_number, i.amount, i.status as invoice_status FROM adverts a LEFT JOIN invoices i ON a.id = i.advert_id ORDER BY a.created_at DESC");
$adverts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Advertisement Management";
require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mb-8">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl flex items-center justify-center shadow-lg shadow-purple-500/25">
                    <i data-lucide="megaphone" class="w-6 h-6 text-white"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-white">Advertisement Management</h1>
                    <p class="text-slate-400 text-sm">Create, manage, and track all advertisements</p>
                </div>
            </div>
            <div class="flex gap-3">
                <a href="<?= BASE_PATH ?>/admin/dashboard" class="px-4 py-2 text-slate-400 hover:text-white font-medium transition-colors">
                    <i data-lucide="arrow-left" class="w-4 h-4 inline mr-1"></i>
                    Dashboard
                </a>
                <button onclick="openCreateModal()" class="px-5 py-2 bg-gradient-to-r from-purple-500 to-purple-600 text-white font-bold rounded-xl hover:from-purple-600 hover:to-purple-700 transition flex items-center gap-2 shadow-lg shadow-purple-500/25">
                    <i data-lucide="plus" class="w-5 h-5"></i>
                    Create Advert
                </button>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-slate-800/50 backdrop-blur border border-slate-700 p-5 rounded-2xl">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-10 h-10 bg-green-500/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="check-circle" class="w-5 h-5 text-green-400"></i>
                    </div>
                </div>
                <h3 class="text-3xl font-bold text-white"><?= $stats['active_adverts'] ?></h3>
                <p class="text-sm text-slate-400">Active Adverts</p>
            </div>
            <div class="bg-slate-800/50 backdrop-blur border border-slate-700 p-5 rounded-2xl">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-10 h-10 bg-yellow-500/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="clock" class="w-5 h-5 text-yellow-400"></i>
                    </div>
                </div>
                <h3 class="text-3xl font-bold text-white"><?= $stats['pending_invoices'] ?></h3>
                <p class="text-sm text-slate-400">Pending Invoices</p>
            </div>
            <div class="bg-slate-800/50 backdrop-blur border border-slate-700 p-5 rounded-2xl">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-10 h-10 bg-blue-500/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="eye" class="w-5 h-5 text-blue-400"></i>
                    </div>
                </div>
                <h3 class="text-3xl font-bold text-white"><?= number_format($stats['total_impressions']) ?></h3>
                <p class="text-sm text-slate-400">Total Impressions</p>
            </div>
            <div class="bg-slate-800/50 backdrop-blur border border-slate-700 p-5 rounded-2xl">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-10 h-10 bg-emerald-500/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="banknote" class="w-5 h-5 text-emerald-400"></i>
                    </div>
                </div>
                <h3 class="text-3xl font-bold text-white">N$<?= number_format($stats['total_revenue']) ?></h3>
                <p class="text-sm text-slate-400">Total Revenue</p>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="flex gap-2 mb-6 overflow-x-auto pb-2">
            <button onclick="filterAdverts('all')" class="filter-tab active px-4 py-2 rounded-lg text-sm font-medium transition-all whitespace-nowrap" data-filter="all">
                All Adverts
            </button>
            <button onclick="filterAdverts('active')" class="filter-tab px-4 py-2 rounded-lg text-sm font-medium transition-all whitespace-nowrap" data-filter="active">
                Active
            </button>
            <button onclick="filterAdverts('pending_payment')" class="filter-tab px-4 py-2 rounded-lg text-sm font-medium transition-all whitespace-nowrap" data-filter="pending_payment">
                Pending Payment
            </button>
            <button onclick="filterAdverts('expired')" class="filter-tab px-4 py-2 rounded-lg text-sm font-medium transition-all whitespace-nowrap" data-filter="expired">
                Expired
            </button>
        </div>

        <!-- Adverts Grid -->
        <div id="adverts-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if (empty($adverts)): ?>
            <div class="col-span-full bg-slate-800/50 rounded-2xl border border-slate-700 p-12 text-center">
                <div class="w-20 h-20 bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="image" class="w-10 h-10 text-slate-500"></i>
                </div>
                <h3 class="text-xl font-bold text-white mb-2">No Advertisements Yet</h3>
                <p class="text-slate-400 mb-6">Create your first advertisement to start reaching users.</p>
                <button onclick="openCreateModal()" class="px-6 py-3 bg-purple-500 text-white font-bold rounded-xl hover:bg-purple-600 transition">
                    Create First Advert
                </button>
            </div>
            <?php else: ?>
            <?php foreach ($adverts as $ad): 
                $imageUrl = $ad['image_url'] ?? '';
                if (!empty($imageUrl) && strpos($imageUrl, 'http') !== 0 && strpos($imageUrl, BASE_PATH) !== 0) {
                    $imageUrl = BASE_PATH . $imageUrl;
                }
                
                $statusConfig = [
                    'active' => ['bg' => 'bg-green-500/20 border-green-500/30', 'text' => 'text-green-400', 'dot' => 'bg-green-400'],
                    'pending_payment' => ['bg' => 'bg-yellow-500/20 border-yellow-500/30', 'text' => 'text-yellow-400', 'dot' => 'bg-yellow-400'],
                    'pending_approval' => ['bg' => 'bg-orange-500/20 border-orange-500/30', 'text' => 'text-orange-400', 'dot' => 'bg-orange-400'],
                    'expired' => ['bg' => 'bg-slate-500/20 border-slate-500/30', 'text' => 'text-slate-400', 'dot' => 'bg-slate-400'],
                    'rejected' => ['bg' => 'bg-red-500/20 border-red-500/30', 'text' => 'text-red-400', 'dot' => 'bg-red-400']
                ];
                $sc = $statusConfig[$ad['status']] ?? $statusConfig['pending_payment'];
            ?>
            <div class="advert-card bg-slate-800/50 backdrop-blur rounded-2xl border border-slate-700 overflow-hidden hover:border-purple-500/50 transition-all group" data-status="<?= $ad['status'] ?>">
                <!-- Image Preview -->
                <div class="relative h-40 bg-slate-900 overflow-hidden cursor-pointer" onclick="viewImage('<?= htmlspecialchars($imageUrl) ?>')">
                    <img src="<?= htmlspecialchars($imageUrl) ?>" alt="<?= htmlspecialchars($ad['title']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" onerror="this.src='<?= BASE_PATH ?>/placeholder.svg?height=160&width=320&query=advertisement'">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-900/80 to-transparent"></div>
                    <div class="absolute bottom-3 left-3">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 <?= $sc['bg'] ?> <?= $sc['text'] ?> border rounded-full text-xs font-bold">
                            <span class="w-1.5 h-1.5 rounded-full <?= $sc['dot'] ?> <?= $ad['status'] === 'active' ? 'animate-pulse' : '' ?>"></span>
                            <?= ucwords(str_replace('_', ' ', $ad['status'])) ?>
                        </span>
                    </div>
                </div>
                
                <!-- Content -->
                <div class="p-4">
                    <h3 class="font-bold text-white truncate mb-1"><?= htmlspecialchars($ad['title']) ?></h3>
                    <p class="text-sm text-slate-400 truncate"><?= htmlspecialchars($ad['company_name']) ?></p>
                    
                    <!-- Stats -->
                    <div class="flex items-center gap-4 mt-4 text-sm">
                        <div class="flex items-center gap-1.5 text-slate-400">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                            <span><?= number_format($ad['impressions'] ?? 0) ?></span>
                        </div>
                        <div class="flex items-center gap-1.5 text-slate-400">
                            <i data-lucide="mouse-pointer-click" class="w-4 h-4"></i>
                            <span><?= number_format($ad['clicks'] ?? 0) ?></span>
                        </div>
                        <div class="flex items-center gap-1.5 text-slate-400">
                            <i data-lucide="calendar" class="w-4 h-4"></i>
                            <span><?= $ad['duration_days'] ?>d</span>
                        </div>
                    </div>
                    
                    <!-- Duration -->
                    <div class="mt-3 pt-3 border-t border-slate-700">
                        <p class="text-xs text-slate-500">
                            <?= date('M j', strtotime($ad['start_date'])) ?> - <?= date('M j, Y', strtotime($ad['end_date'])) ?>
                        </p>
                    </div>
                    
                    <!-- Actions -->
                    <div class="flex gap-2 mt-4">
                        <?php if ($ad['status'] !== 'active'): ?>
                        <button onclick="activateAdvert(<?= $ad['id'] ?>)" class="flex-1 flex items-center justify-center gap-1.5 px-3 py-2 bg-green-500/20 text-green-400 rounded-lg hover:bg-green-500/30 transition text-sm font-medium">
                            <i data-lucide="play" class="w-4 h-4"></i>
                            Activate
                        </button>
                        <?php else: ?>
                        <button onclick="deactivateAdvert(<?= $ad['id'] ?>)" class="flex-1 flex items-center justify-center gap-1.5 px-3 py-2 bg-orange-500/20 text-orange-400 rounded-lg hover:bg-orange-500/30 transition text-sm font-medium">
                            <i data-lucide="pause" class="w-4 h-4"></i>
                            Pause
                        </button>
                        <?php endif; ?>
                        <button onclick="deleteAdvert(<?= $ad['id'] ?>)" class="flex items-center justify-center gap-1.5 px-3 py-2 bg-red-500/20 text-red-400 rounded-lg hover:bg-red-500/30 transition text-sm font-medium">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Create Advert Modal -->
<div id="create-modal" class="fixed inset-0 z-50 hidden">
    <div class="flex items-center justify-center min-h-screen px-4 py-8">
        <div class="fixed inset-0 bg-black/70 backdrop-blur-sm" onclick="closeCreateModal()"></div>
        <div class="relative bg-slate-800 border border-slate-700 rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b border-slate-700 flex items-center justify-between">
                <div>
                    <h3 class="text-xl font-bold text-white">Create New Advertisement</h3>
                    <p class="text-slate-400 text-sm mt-1">Fill in the details to create a new ad campaign</p>
                </div>
                <button onclick="closeCreateModal()" class="p-2 hover:bg-slate-700 rounded-lg transition">
                    <i data-lucide="x" class="w-5 h-5 text-slate-400"></i>
                </button>
            </div>
            
            <form id="create-advert-form" enctype="multipart/form-data" class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">Company Name *</label>
                        <input type="text" name="company_name" required class="w-full px-4 py-3 bg-slate-900 border border-slate-600 text-white rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">Contact Email *</label>
                        <input type="email" name="contact_email" required class="w-full px-4 py-3 bg-slate-900 border border-slate-600 text-white rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-slate-300 mb-2">Ad Title *</label>
                        <input type="text" name="title" required class="w-full px-4 py-3 bg-slate-900 border border-slate-600 text-white rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">Placement *</label>
                        <select name="placement" required class="w-full px-4 py-3 bg-slate-900 border border-slate-600 text-white rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                            <option value="feed">Feed Ads (Recommended)</option>
                            <option value="dashboard_top">Dashboard Top Banner</option>
                            <option value="sidebar">Sidebar</option>
                            <option value="browse">Browse Page</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">Target URL</label>
                        <input type="url" name="target_url" placeholder="https://..." class="w-full px-4 py-3 bg-slate-900 border border-slate-600 text-white rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none placeholder-slate-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">Duration *</label>
                        <select name="duration_days" required class="w-full px-4 py-3 bg-slate-900 border border-slate-600 text-white rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                            <option value="7">7 Days - N$1,200</option>
                            <option value="14">14 Days - N$2,000</option>
                            <option value="30">30 Days - N$3,500</option>
                            <option value="180">6 Months - N$18,000</option>
                            <option value="365">1 Year - N$30,000</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">Start Date *</label>
                        <input type="date" name="start_date" required min="<?= date('Y-m-d') ?>" class="w-full px-4 py-3 bg-slate-900 border border-slate-600 text-white rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-slate-300 mb-2">Banner Image *</label>
                        <div id="drop-zone" class="border-2 border-dashed border-slate-600 rounded-xl p-8 text-center hover:border-purple-500 transition-colors cursor-pointer" onclick="document.getElementById('image_file').click()">
                            <input type="file" name="image_file" id="image_file" accept="image/*" class="hidden" onchange="previewImage(this)">
                            <div id="image-preview" class="hidden mb-4">
                                <img id="preview-img" src="/placeholder.svg" alt="Preview" class="max-h-40 mx-auto rounded-lg">
                            </div>
                            <div id="upload-placeholder">
                                <i data-lucide="upload-cloud" class="w-12 h-12 text-slate-500 mx-auto mb-4"></i>
                                <p class="text-slate-400">Click to upload or drag and drop</p>
                                <p class="text-sm text-slate-500 mt-1">PNG, JPG, WEBP up to 5MB</p>
                            </div>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="flex items-center gap-3 cursor-pointer p-4 bg-slate-900/50 rounded-xl border border-slate-600 hover:border-purple-500/50 transition">
                            <input type="checkbox" name="activate_immediately" id="activate_immediately" class="w-5 h-5 rounded border-slate-500 text-purple-500 focus:ring-purple-500 bg-slate-800">
                            <div>
                                <span class="text-sm font-medium text-white">Activate Immediately</span>
                                <p class="text-xs text-slate-400 mt-0.5">Skip payment verification and go live now</p>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div class="flex gap-3 mt-8">
                    <button type="button" onclick="closeCreateModal()" class="flex-1 py-3 border border-slate-600 rounded-xl font-bold text-slate-300 hover:bg-slate-700 transition">Cancel</button>
                    <button type="submit" id="submit-btn" class="flex-1 py-3 bg-gradient-to-r from-purple-500 to-purple-600 text-white rounded-xl font-bold hover:from-purple-600 hover:to-purple-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="plus" class="w-5 h-5"></i>
                        Create Advert
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Image View Modal -->
<div id="image-modal" class="fixed inset-0 z-50 hidden bg-black/90 items-center justify-center p-4">
    <button class="absolute top-4 right-4 text-white hover:text-gray-300 z-10" onclick="closeImageModal()">
        <i data-lucide="x" class="w-8 h-8"></i>
    </button>
    <img id="modal-image" src="/placeholder.svg" alt="Advert" class="max-w-full max-h-[90vh] rounded-lg" onclick="event.stopPropagation()">
</div>

<style>
.filter-tab {
    background: rgba(51, 65, 85, 0.5);
    color: #94a3b8;
    border: 1px solid transparent;
}
.filter-tab:hover {
    background: rgba(51, 65, 85, 0.8);
    color: #e2e8f0;
}
.filter-tab.active {
    background: linear-gradient(to right, rgb(168 85 247), rgb(147 51 234));
    color: white;
    border-color: transparent;
}
</style>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
lucide.createIcons();

const BASE_PATH = '<?= BASE_PATH ?>';

function openCreateModal() {
    document.getElementById('create-modal').classList.remove('hidden');
}

function closeCreateModal() {
    document.getElementById('create-modal').classList.add('hidden');
    document.getElementById('create-advert-form').reset();
    document.getElementById('image-preview').classList.add('hidden');
    document.getElementById('upload-placeholder').classList.remove('hidden');
}

function viewImage(url) {
    document.getElementById('modal-image').src = url;
    document.getElementById('image-modal').classList.remove('hidden');
    document.getElementById('image-modal').classList.add('flex');
}

function closeImageModal() {
    document.getElementById('image-modal').classList.add('hidden');
    document.getElementById('image-modal').classList.remove('flex');
}

function previewImage(input) {
    const file = input.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview-img').src = e.target.result;
            document.getElementById('image-preview').classList.remove('hidden');
            document.getElementById('upload-placeholder').classList.add('hidden');
        };
        reader.readAsDataURL(file);
    }
}

function filterAdverts(status) {
    // Update active tab
    document.querySelectorAll('.filter-tab').forEach(tab => {
        tab.classList.remove('active');
        if (tab.dataset.filter === status) {
            tab.classList.add('active');
        }
    });
    
    // Filter cards
    document.querySelectorAll('.advert-card').forEach(card => {
        if (status === 'all' || card.dataset.status === status) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

async function activateAdvert(id) {
    if (!confirm('Activate this advert? It will be visible to all users.')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/adverts/activate.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ advert_id: id, action: 'activate' })
        });
        
        const result = await response.json();
        if (result.success) {
            showToast('Advert activated successfully!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showToast(error.message || 'Failed to activate advert', 'error');
    }
}

async function deactivateAdvert(id) {
    if (!confirm('Pause this advert? It will no longer be visible to users.')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/adverts/activate.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ advert_id: id, action: 'deactivate' })
        });
        
        const result = await response.json();
        if (result.success) {
            showToast('Advert paused successfully!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showToast(error.message || 'Failed to pause advert', 'error');
    }
}

async function deleteAdvert(id) {
    if (!confirm('Delete this advert? This action cannot be undone.')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/adverts/delete.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ advert_id: id })
        });
        
        const result = await response.json();
        if (result.success) {
            showToast('Advert deleted successfully!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showToast(error.message || 'Failed to delete advert', 'error');
    }
}

// Form submission
document.getElementById('create-advert-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const btn = document.getElementById('submit-btn');
    const originalText = btn.innerHTML;
    
    btn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i> Creating...';
    btn.disabled = true;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/adverts/create.php`, {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Advertisement created successfully!', 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            throw new Error(result.message || 'Failed to create advert');
        }
    } catch (error) {
        showToast(error.message, 'error');
        btn.innerHTML = originalText;
        btn.disabled = false;
        lucide.createIcons();
    }
});

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-5 right-5 px-6 py-4 rounded-xl shadow-2xl z-50 flex items-center gap-3 transition-all duration-300 ${type === 'success' ? 'bg-green-500' : 'bg-red-500'} text-white`;
    toast.innerHTML = `
        <i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-5 h-5"></i>
        <span class="font-medium">${message}</span>
    `;
    document.body.appendChild(toast);
    lucide.createIcons();
    
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Close modals on escape
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeCreateModal();
        closeImageModal();
    }
});

// Image modal click outside to close
document.getElementById('image-modal').addEventListener('click', closeImageModal);
</script>
</body>
</html>
