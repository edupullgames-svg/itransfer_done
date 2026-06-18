<?php
/**
 * Campaign Management Page
 * Fixed status filtering to use correct database columns
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/Paginator.php';

// Admin check
requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    header("Location: " . BASE_PATH . "/dashboard");
    exit;
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 20;
$filterStatus = $_GET['filter'] ?? 'all';

// Database enum: 'pending_payment','active','paused','expired','rejected'
// Also check moderation_status for approval workflow: 'pending','approved','rejected'

$statusCondition = "";
$statusParams = [];

switch ($filterStatus) {
    case 'pending_approval':
        $statusCondition = "AND a.moderation_status = 'pending'";
        break;
    case 'pending_payment':
        $statusCondition = "AND a.status = 'pending_payment'";
        break;
    case 'active':
        $statusCondition = "AND a.status = 'active'";
        break;
    case 'rejected':
        $statusCondition = "AND (a.status = 'rejected' OR a.moderation_status = 'rejected')";
        break;
    case 'expired':
        $statusCondition = "AND a.status = 'expired'";
        break;
    default:
        // All campaigns - no filter
        $statusCondition = "";
}

// Get total count
$countSql = "SELECT COUNT(*) FROM adverts a WHERE 1=1 {$statusCondition}";
$stmt = $pdo->prepare($countSql);
$stmt->execute();
$totalCampaigns = $stmt->fetchColumn();

// Create paginator
$paginator = new Paginator($totalCampaigns, $perPage, $page);

$stmt = $pdo->prepare("
    SELECT a.*, 
           i.invoice_number, 
           i.amount, 
           i.status as invoice_status,
           u.name as user_name,
           u.email as user_email,
           COALESCE(a.images, JSON_ARRAY(a.image_url)) as all_images
    FROM adverts a 
    LEFT JOIN invoices i ON a.id = i.advert_id 
    LEFT JOIN users u ON a.user_id = u.id OR a.created_by = u.id
    WHERE 1=1 {$statusCondition}
    ORDER BY 
        CASE 
            WHEN a.moderation_status = 'pending' THEN 1
            WHEN a.status = 'pending_payment' THEN 2
            WHEN a.status = 'active' THEN 3
            ELSE 4
        END,
        a.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$paginator->getLimit(), $paginator->getOffset()]);
$campaigns = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Parse images JSON for each campaign
foreach ($campaigns as &$campaign) {
    if (!empty($campaign['all_images'])) {
        $decoded = json_decode($campaign['all_images'], true);
        if (is_array($decoded) && !empty($decoded)) {
            // Handle both array format and object format
            if (isset($decoded['desktop'])) {
                $campaign['images_array'] = array_values($decoded);
            } else {
                $campaign['images_array'] = $decoded;
            }
        } else {
            $campaign['images_array'] = !empty($campaign['image_url']) ? [$campaign['image_url']] : [];
        }
    } else {
        $campaign['images_array'] = !empty($campaign['image_url']) ? [$campaign['image_url']] : [];
    }
    
    // Fix image URLs
    foreach ($campaign['images_array'] as &$imgUrl) {
        if (!empty($imgUrl) && strpos($imgUrl, 'http') !== 0 && strpos($imgUrl, BASE_PATH) !== 0) {
            $imgUrl = BASE_PATH . $imgUrl;
        }
    }
    
    $campaign['display_status'] = $campaign['status'];
    if ($campaign['moderation_status'] === 'pending' && $campaign['status'] !== 'rejected') {
        $campaign['display_status'] = 'pending_approval';
    } elseif ($campaign['moderation_status'] === 'rejected') {
        $campaign['display_status'] = 'rejected';
    }
}

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Campaign Management</h1>
                <p class="text-gray-600 mt-1">View, approve, and manage advertisement campaigns.</p>
            </div>
            <div class="flex gap-3">
                <a href="<?= BASE_PATH ?>/admin/adverts" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition font-medium">
                    <i data-lucide="plus" class="w-4 h-4 inline mr-1"></i> Create Advert
                </a>
                <a href="<?= BASE_PATH ?>/admin/dashboard" class="text-blue-600 font-medium hover:underline">Back to Dashboard</a>
            </div>
        </div>

        <!-- Stats Summary -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
            <?php
            // Get quick stats
            $statsStmt = $pdo->query("SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN moderation_status = 'pending' THEN 1 ELSE 0 END) as pending_approval,
                SUM(CASE WHEN status = 'pending_payment' THEN 1 ELSE 0 END) as pending_payment,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = 'rejected' OR moderation_status = 'rejected' THEN 1 ELSE 0 END) as rejected
                FROM adverts");
            $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
            ?>
            <div class="bg-white rounded-xl p-4 border border-gray-200 text-center">
                <p class="text-2xl font-bold text-gray-900"><?= $stats['total'] ?? 0 ?></p>
                <p class="text-sm text-gray-500">Total</p>
            </div>
            <div class="bg-yellow-50 rounded-xl p-4 border border-yellow-200 text-center">
                <p class="text-2xl font-bold text-yellow-700"><?= $stats['pending_approval'] ?? 0 ?></p>
                <p class="text-sm text-yellow-600">Pending Approval</p>
            </div>
            <div class="bg-orange-50 rounded-xl p-4 border border-orange-200 text-center">
                <p class="text-2xl font-bold text-orange-700"><?= $stats['pending_payment'] ?? 0 ?></p>
                <p class="text-sm text-orange-600">Pending Payment</p>
            </div>
            <div class="bg-green-50 rounded-xl p-4 border border-green-200 text-center">
                <p class="text-2xl font-bold text-green-700"><?= $stats['active'] ?? 0 ?></p>
                <p class="text-sm text-green-600">Active</p>
            </div>
            <div class="bg-red-50 rounded-xl p-4 border border-red-200 text-center">
                <p class="text-2xl font-bold text-red-700"><?= $stats['rejected'] ?? 0 ?></p>
                <p class="text-sm text-red-600">Rejected</p>
            </div>
        </div>

        <!-- Tab Filters - Now uses URL parameters for server-side filtering -->
        <div class="mb-6 border-b border-gray-200">
            <nav class="flex gap-4" aria-label="Tabs">
                <a href="?filter=all" class="campaign-tab <?= $filterStatus === 'all' ? 'border-b-2 border-blue-600 text-blue-600' : 'border-b-2 border-transparent text-gray-500 hover:text-gray-700' ?> py-3 px-4 text-sm font-bold">
                    All Campaigns
                </a>
                <a href="?filter=pending_approval" class="campaign-tab <?= $filterStatus === 'pending_approval' ? 'border-b-2 border-blue-600 text-blue-600' : 'border-b-2 border-transparent text-gray-500 hover:text-gray-700' ?> py-3 px-4 text-sm font-medium">
                    Pending Approval
                </a>
                <a href="?filter=pending_payment" class="campaign-tab <?= $filterStatus === 'pending_payment' ? 'border-b-2 border-blue-600 text-blue-600' : 'border-b-2 border-transparent text-gray-500 hover:text-gray-700' ?> py-3 px-4 text-sm font-medium">
                    Pending Payment
                </a>
                <a href="?filter=active" class="campaign-tab <?= $filterStatus === 'active' ? 'border-b-2 border-blue-600 text-blue-600' : 'border-b-2 border-transparent text-gray-500 hover:text-gray-700' ?> py-3 px-4 text-sm font-medium">
                    Active
                </a>
                <a href="?filter=rejected" class="campaign-tab <?= $filterStatus === 'rejected' ? 'border-b-2 border-blue-600 text-blue-600' : 'border-b-2 border-transparent text-gray-500 hover:text-gray-700' ?> py-3 px-4 text-sm font-medium">
                    Rejected
                </a>
            </nav>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Campaign & Images</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Client</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($campaigns)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                    <div class="flex flex-col items-center">
                                        <i data-lucide="inbox" class="w-12 h-12 text-gray-300 mb-3"></i>
                                        <p class="text-lg font-medium">No campaigns found</p>
                                        <p class="text-sm text-gray-400">Try changing the filter or create a new campaign</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($campaigns as $campaign): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <!-- Image gallery -->
                                            <div class="flex gap-1">
                                                <?php if (!empty($campaign['images_array'])): ?>
                                                    <?php foreach (array_slice($campaign['images_array'], 0, 2) as $index => $imageUrl): ?>
                                                        <div class="h-14 w-14 flex-shrink-0 relative group cursor-pointer" onclick="viewImageGallery(<?= $campaign['id'] ?>, <?= htmlspecialchars(json_encode($campaign['images_array'])) ?>, <?= $index ?>)">
                                                            <img class="h-14 w-14 rounded-lg object-cover group-hover:opacity-75 transition-opacity border-2 border-gray-200 group-hover:border-blue-500" 
                                                                 src="<?= htmlspecialchars($imageUrl) ?>" 
                                                                 alt="<?= htmlspecialchars($campaign['title']) ?>"
                                                                 onerror="this.src='<?= BASE_PATH ?>/placeholder.svg?height=56&width=56&query=ad'">
                                                        </div>
                                                    <?php endforeach; ?>
                                                    <?php if (count($campaign['images_array']) > 2): ?>
                                                        <div class="h-14 w-14 flex-shrink-0 bg-gray-100 rounded-lg flex items-center justify-center text-xs font-bold text-gray-600 cursor-pointer hover:bg-gray-200">
                                                            +<?= count($campaign['images_array']) - 2 ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <div class="h-14 w-14 flex-shrink-0 bg-gray-100 rounded-lg flex items-center justify-center">
                                                        <i data-lucide="image" class="w-6 h-6 text-gray-400"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="ml-2">
                                                <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($campaign['title'] ?? 'Untitled') ?></div>
                                                <div class="text-sm text-gray-500"><?= htmlspecialchars($campaign['company_name'] ?? '-') ?></div>
                                                <div class="text-xs text-gray-400"><?= ucfirst($campaign['placement'] ?? 'sidebar') ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900"><?= htmlspecialchars($campaign['user_name'] ?? 'Unknown') ?></div>
                                        <div class="text-sm text-gray-500"><?= htmlspecialchars($campaign['contact_email'] ?? $campaign['user_email'] ?? '-') ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <div class="font-medium"><?= $campaign['duration_days'] ?? 0 ?> Days</div>
                                        <div class="text-xs">
                                            <?= !empty($campaign['start_date']) ? date('M j', strtotime($campaign['start_date'])) : '-' ?> - 
                                            <?= !empty($campaign['end_date']) ? date('M j, Y', strtotime($campaign['end_date'])) : '-' ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if (!empty($campaign['invoice_number'])): ?>
                                            <div class="text-sm text-gray-900"><?= htmlspecialchars($campaign['invoice_number']) ?></div>
                                            <div class="text-sm font-bold text-gray-900">N$ <?= number_format($campaign['amount'] ?? 0, 2) ?></div>
                                        <?php else: ?>
                                            <span class="text-gray-400 text-sm">No invoice</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $statusColors = [
                                            'pending_approval' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
                                            'pending_payment' => 'bg-orange-100 text-orange-800 border-orange-300',
                                            'active' => 'bg-green-100 text-green-800 border-green-300',
                                            'rejected' => 'bg-red-100 text-red-800 border-red-300',
                                            'expired' => 'bg-gray-100 text-gray-800 border-gray-300',
                                            'paused' => 'bg-blue-100 text-blue-800 border-blue-300'
                                        ];
                                        $displayStatus = $campaign['display_status'] ?? $campaign['status'];
                                        $statusClass = $statusColors[$displayStatus] ?? 'bg-gray-100 text-gray-800 border-gray-300';
                                        ?>
                                        <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full border <?= $statusClass ?>">
                                            <?= ucfirst(str_replace('_', ' ', $displayStatus)) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex justify-end gap-2">
                                            <?php if ($campaign['display_status'] === 'pending_approval' || $campaign['display_status'] === 'pending_payment'): ?>
                                                <button onclick="approveCampaign(<?= $campaign['id'] ?>)" class="text-green-600 hover:text-green-900 font-bold bg-green-50 px-3 py-1.5 rounded-lg border border-green-200 hover:bg-green-100 transition-colors">
                                                    <i data-lucide="check" class="w-4 h-4 inline"></i> Approve
                                                </button>
                                                <button onclick="rejectCampaignPrompt(<?= $campaign['id'] ?>)" class="text-red-600 hover:text-red-900 font-bold bg-red-50 px-3 py-1.5 rounded-lg border border-red-200 hover:bg-red-100 transition-colors">
                                                    <i data-lucide="x" class="w-4 h-4 inline"></i> Reject
                                                </button>
                                            <?php elseif ($campaign['display_status'] === 'active'): ?>
                                                <button onclick="pauseCampaign(<?= $campaign['id'] ?>)" class="text-orange-600 hover:text-orange-900 bg-orange-50 px-3 py-1.5 rounded-lg border border-orange-200 hover:bg-orange-100 transition-colors">
                                                    <i data-lucide="pause" class="w-4 h-4 inline"></i> Pause
                                                </button>
                                            <?php elseif ($campaign['display_status'] === 'paused'): ?>
                                                <button onclick="approveCampaign(<?= $campaign['id'] ?>)" class="text-green-600 hover:text-green-900 bg-green-50 px-3 py-1.5 rounded-lg border border-green-200 hover:bg-green-100 transition-colors">
                                                    <i data-lucide="play" class="w-4 h-4 inline"></i> Resume
                                                </button>
                                            <?php endif; ?>
                                            <button onclick="deleteCampaign(<?= $campaign['id'] ?>)" class="text-gray-400 hover:text-red-600 p-1.5 rounded-lg hover:bg-red-50 transition-colors">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalCampaigns > $perPage): ?>
            <div class="px-6 py-4 border-t border-gray-200 bg-gray-50">
                <?= $paginator->renderLinks(BASE_PATH . '/admin/campaigns?filter=' . urlencode($filterStatus)) ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Image Gallery Modal -->
<div id="imageGalleryModal" class="fixed inset-0 bg-black/95 hidden items-center justify-center z-[100]" onclick="closeImageGallery()">
    <div class="relative max-w-4xl w-full p-4 flex flex-col items-center justify-center h-full" onclick="event.stopPropagation()">
        <button onclick="closeImageGallery()" class="absolute top-4 right-4 bg-white/10 hover:bg-white/20 text-white rounded-full p-3 transition-colors z-10">
            <i data-lucide="x" class="w-6 h-6"></i>
        </button>
        
        <button id="prevImageBtn" onclick="navigateGallery(-1)" class="absolute left-4 top-1/2 -translate-y-1/2 bg-white/10 hover:bg-white/20 text-white rounded-full p-3 transition-colors">
            <i data-lucide="chevron-left" class="w-6 h-6"></i>
        </button>
        <button id="nextImageBtn" onclick="navigateGallery(1)" class="absolute right-4 top-1/2 -translate-y-1/2 bg-white/10 hover:bg-white/20 text-white rounded-full p-3 transition-colors">
            <i data-lucide="chevron-right" class="w-6 h-6"></i>
        </button>

        <img id="galleryImage" src="/placeholder.svg" class="max-w-full max-h-[70vh] object-contain rounded-lg shadow-2xl">
        
        <div class="mt-4 text-center">
            <p id="galleryCounter" class="text-white text-sm mb-3"></p>
            <button onclick="closeImageGallery()" class="px-6 py-2 bg-white/10 text-white rounded-xl font-bold hover:bg-white/20 transition-colors">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Reject Reason Modal -->
<div id="rejectModal" class="fixed inset-0 bg-black/60 hidden items-center justify-center z-[100]">
    <div class="bg-white rounded-2xl p-8 max-w-md w-full mx-4">
        <h3 class="text-xl font-bold text-gray-900 mb-4">Reject Campaign</h3>
        <p class="text-gray-600 mb-4">Please provide a reason for rejecting this campaign:</p>
        <textarea id="rejectReason" rows="4" class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:border-red-500 focus:ring-4 focus:ring-red-500/10 outline-none transition-all resize-none" placeholder="e.g., Images do not meet quality standards..."></textarea>
        <div class="flex gap-3 mt-6">
            <button onclick="confirmReject()" class="flex-1 px-6 py-3 bg-red-600 text-white rounded-xl font-bold hover:bg-red-700 transition-colors">
                Confirm Rejection
            </button>
            <button onclick="closeRejectModal()" class="px-6 py-3 bg-gray-100 text-gray-700 rounded-xl font-bold hover:bg-gray-200 transition-colors">
                Cancel
            </button>
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
let currentGalleryImages = [];
let currentGalleryIndex = 0;
let rejectingCampaignId = null;

function viewImageGallery(campaignId, images, startIndex = 0) {
    currentGalleryImages = Array.isArray(images) ? images : [images];
    currentGalleryIndex = startIndex;
    updateGalleryImage();
    document.getElementById('imageGalleryModal').classList.remove('hidden');
    document.getElementById('imageGalleryModal').classList.add('flex');
}

function closeImageGallery() {
    document.getElementById('imageGalleryModal').classList.add('hidden');
    document.getElementById('imageGalleryModal').classList.remove('flex');
}

function navigateGallery(direction) {
    currentGalleryIndex += direction;
    if (currentGalleryIndex < 0) currentGalleryIndex = currentGalleryImages.length - 1;
    if (currentGalleryIndex >= currentGalleryImages.length) currentGalleryIndex = 0;
    updateGalleryImage();
}

function updateGalleryImage() {
    const img = document.getElementById('galleryImage');
    img.src = currentGalleryImages[currentGalleryIndex] || '/placeholder.svg';
    document.getElementById('galleryCounter').textContent = `${currentGalleryIndex + 1} of ${currentGalleryImages.length}`;
    
    document.getElementById('prevImageBtn').style.display = currentGalleryImages.length > 1 ? 'block' : 'none';
    document.getElementById('nextImageBtn').style.display = currentGalleryImages.length > 1 ? 'block' : 'none';
}

async function approveCampaign(id) {
    if (!confirm('Approve this campaign? It will become active immediately.')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/campaigns/moderate.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ campaign_id: id, action: 'approve' })
        });
        
        const result = await response.json();
        if (result.success) {
            showToast('Campaign approved successfully!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            throw new Error(result.message || 'Failed to approve');
        }
    } catch (error) {
        showToast(error.message, 'error');
    }
}

function rejectCampaignPrompt(id) {
    rejectingCampaignId = id;
    document.getElementById('rejectReason').value = '';
    document.getElementById('rejectModal').classList.remove('hidden');
    document.getElementById('rejectModal').classList.add('flex');
}

function closeRejectModal() {
    document.getElementById('rejectModal').classList.add('hidden');
    document.getElementById('rejectModal').classList.remove('flex');
    rejectingCampaignId = null;
}

async function confirmReject() {
    const reason = document.getElementById('rejectReason').value.trim();
    if (!reason) {
        alert('Please provide a reason for rejection');
        return;
    }
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/campaigns/moderate.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ campaign_id: rejectingCampaignId, action: 'reject', reason: reason })
        });
        
        const result = await response.json();
        if (result.success) {
            showToast('Campaign rejected', 'success');
            closeRejectModal();
            setTimeout(() => location.reload(), 1000);
        } else {
            throw new Error(result.message || 'Failed to reject');
        }
    } catch (error) {
        showToast(error.message, 'error');
    }
}

async function pauseCampaign(id) {
    if (!confirm('Pause this campaign?')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/adverts/activate.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ advert_id: id, action: 'deactivate' })
        });
        
        const result = await response.json();
        if (result.success) {
            showToast('Campaign paused', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            throw new Error(result.message || 'Failed to pause');
        }
    } catch (error) {
        showToast(error.message, 'error');
    }
}

async function deleteCampaign(id) {
    if (!confirm('Delete this campaign? This cannot be undone.')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/adverts/delete.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ advert_id: id })
        });
        
        const result = await response.json();
        if (result.success) {
            showToast('Campaign deleted', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            throw new Error(result.message || 'Failed to delete');
        }
    } catch (error) {
        showToast(error.message, 'error');
    }
}

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-5 right-5 px-6 py-4 rounded-xl shadow-2xl z-[200] flex items-center gap-3 ${type === 'success' ? 'bg-green-500' : 'bg-red-500'} text-white`;
    toast.innerHTML = `<span class="font-medium">${message}</span>`;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Keyboard navigation
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeImageGallery();
        closeRejectModal();
    }
    if (e.key === 'ArrowLeft') navigateGallery(-1);
    if (e.key === 'ArrowRight') navigateGallery(1);
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
