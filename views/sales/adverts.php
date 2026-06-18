<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdvertService.php';

// Ensure user is logged in and has permission
if (!Auth::check() || !in_array(Auth::user()['role'], ['sales_admin', 'admin', 'super_admin'])) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$advertService = new AdvertService($pdo);

// Fetch all adverts for management
try {
    $stmt = $pdo->query("SELECT * FROM adverts ORDER BY created_at DESC");
    $allAdverts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $allAdverts = [];
}

$pageTitle = "Adverts Management";
ob_start();
?>

<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="p-6 border-b border-slate-100 flex justify-between items-center">
        <h2 class="text-lg font-bold text-slate-800">All Campaigns</h2>
        <button onclick="openCreateAdvertModal()" class="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium">
            <i data-lucide="plus" class="w-4 h-4"></i>
            New Advert
        </button>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600">
            <thead class="bg-slate-50 text-slate-900 font-medium">
                <tr>
                    <th class="px-6 py-3">Company</th>
                    <th class="px-6 py-3">Placement</th>
                    <th class="px-6 py-3">Duration</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3">Stats</th>
                    <th class="px-6 py-3 text-right">Created</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($allAdverts as $ad): ?>
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="relative group cursor-pointer" onclick="viewImage('<?= htmlspecialchars($ad['image_url']) ?>')">
                                <?php if ($ad['image_url']): ?>
                                    <img src="<?= htmlspecialchars($ad['image_url']) ?>" class="w-10 h-10 rounded object-cover bg-slate-200 group-hover:opacity-75 transition-opacity">
                                    <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-black/10 rounded">
                                        <i data-lucide="zoom-in" class="w-4 h-4 text-white drop-shadow-md"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="w-10 h-10 rounded bg-slate-200 flex items-center justify-center text-slate-400">
                                        <i data-lucide="image" class="w-5 h-5"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="font-medium text-slate-900"><?= htmlspecialchars($ad['company_name']) ?></div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($ad['contact_email']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 capitalize"><?= str_replace('_', ' ', $ad['placement']) ?></td>
                    <td class="px-6 py-4">
                        <div><?= $ad['duration_days'] ?> Days</div>
                        <div class="text-xs text-slate-500">End: <?= date('M d, Y', strtotime($ad['end_date'])) ?></div>
                    </td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                            <?= $ad['status'] === 'active' ? 'bg-green-100 text-green-800' : 
                               ($ad['status'] === 'pending_payment' ? 'bg-yellow-100 text-yellow-800' : 'bg-slate-100 text-slate-800') ?>">
                            <?= ucfirst($ad['status']) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex gap-3 text-xs">
                            <span title="Impressions"><i data-lucide="eye" class="w-3 h-3 inline mr-1"></i><?= number_format($ad['impressions'] ?? 0) ?></span>
                            <span title="Clicks"><i data-lucide="mouse-pointer" class="w-3 h-3 inline mr-1"></i><?= number_format($ad['clicks'] ?? 0) ?></span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-right text-xs text-slate-500">
                        <?= date('M d, Y', strtotime($ad['created_at'])) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($allAdverts)): ?>
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-slate-500">
                        No adverts found. Create one to get started.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Advert Modal -->
<div id="createAdvertModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 backdrop-blur-sm">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-lg mx-4 max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900">New Advertising Campaign</h3>
            <button onclick="closeCreateAdvertModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <!-- Use FormData with file upload support -->
        <form id="createAdvertForm" onsubmit="handleCreateAdvert(event)" enctype="multipart/form-data" class="p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Company Name *</label>
                    <input type="text" name="company_name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Contact Email *</label>
                    <input type="email" name="contact_email" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Campaign Title *</label>
                <input type="text" name="title" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-all" placeholder="e.g. Summer Promotion 2025">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Placement</label>
                <select name="placement" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                    <option value="dashboard_top">Dashboard Top Banner (Premium)</option>
                    <option value="sidebar_bottom">Sidebar Bottom</option>
                    <option value="feed_interstitial">Feed Interstitial</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" required value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Duration</label>
                    <select name="duration_days" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                        <option value="7">1 Week (N$ 1,200)</option>
                        <option value="14">2 Weeks (N$ 2,000)</option>
                        <option value="30" selected>1 Month (N$ 3,500)</option>
                        <option value="180">6 Months (N$ 18,000)</option>
                        <option value="365">1 Year (N$ 30,000)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Target URL (Click destination)</label>
                <input type="url" name="target_url" placeholder="https://example.com" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-all">
            </div>

            <!-- Support both file upload and URL -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Banner Image *</label>
                <div class="space-y-2">
                    <input type="file" name="image_file" accept="image/*" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                    <p class="text-xs text-gray-500">Or enter URL below:</p>
                    <input type="url" name="image_url" placeholder="https://example.com/banner.jpg" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                </div>
                <p class="text-xs text-gray-500 mt-1">Recommended: 1200x200px (Top), 300x250px (Sidebar)</p>
            </div>

            <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-50">
                <button type="button" onclick="closeCreateAdvertModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg font-medium transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 shadow-sm font-medium transition-colors flex items-center gap-2">
                    <span>Create Campaign</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Image View Modal -->
<div id="viewImageModal" class="fixed inset-0 bg-black/90 hidden items-center justify-center z-[100] backdrop-blur-sm" onclick="closeViewImageModal()">
    <div class="relative max-w-5xl w-full p-4 flex flex-col items-center justify-center h-full" onclick="event.stopPropagation()">
        <button onclick="closeViewImageModal()" class="absolute top-4 right-4 bg-white/10 hover:bg-white/20 text-white rounded-full p-2 transition-colors z-10">
            <i data-lucide="x" class="w-6 h-6"></i>
        </button>
        <img id="viewModalImage" src="/placeholder.svg" class="max-w-full max-h-[85vh] object-contain rounded-lg shadow-2xl ring-1 ring-white/10">
        <div class="mt-6 flex gap-3">
            <a id="viewModalDownload" href="" download class="flex items-center gap-2 px-6 py-2.5 bg-white text-gray-900 rounded-xl font-bold hover:bg-gray-100 transition-colors shadow-lg">
                <i data-lucide="download" class="w-4 h-4"></i> Download Image
            </a>
            <button onclick="closeViewImageModal()" class="px-6 py-2.5 bg-white/10 text-white rounded-xl font-bold hover:bg-white/20 transition-colors border border-white/10">
                Close Preview
            </button>
        </div>
    </div>
</div>

<script>
function openCreateAdvertModal() {
    const modal = document.getElementById('createAdvertModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeCreateAdvertModal() {
    const modal = document.getElementById('createAdvertModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

async function handleCreateAdvert(e) {
    e.preventDefault();
    
    const btn = e.target.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<span class="animate-spin mr-2">⏳</span> Creating...';
    btn.disabled = true;

    const formData = new FormData(e.target);
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/create_advert.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Campaign created successfully! An invoice has been emailed to the client.');
            window.location.reload();
        } else {
            throw new Error(result.error || 'Failed to create campaign');
        }
        
    } catch (error) {
        console.error('Error:', error);
        alert(error.message);
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}

// Close modal on outside click
document.getElementById('createAdvertModal').addEventListener('click', function(e) {
    if (e.target === this) closeCreateAdvertModal();
});

function viewImage(url) {
    if (!url) return;
    const modal = document.getElementById('viewImageModal');
    const img = document.getElementById('viewModalImage');
    const download = document.getElementById('viewModalDownload');
    
    img.src = url;
    download.href = url;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function closeViewImageModal() {
    const modal = document.getElementById('viewImageModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.getElementById('viewModalImage').src = '';
    document.body.style.overflow = '';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeViewImageModal();
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/sales.php';
?>
