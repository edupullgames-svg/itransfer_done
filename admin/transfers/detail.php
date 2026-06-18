<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$transferId = (int)($_GET['id'] ?? 0);

if ($transferId === 0) {
    redirect('/admin/transfers');
}

$transfer = null;
$destinations = [];
try {
    $stmt = $pdo->prepare("
        SELECT tr.*, 
               u.name as user_name, u.email as user_email, u.phone as user_phone, u.role as user_role,
               cs.name as current_school_name,
               cr.name as current_region_name
        FROM transfer_requests tr
        LEFT JOIN users u ON tr.user_id = u.id
        LEFT JOIN schools cs ON tr.current_school_id = cs.id
        LEFT JOIN circuits cc ON cs.circuit_id = cc.id
        LEFT JOIN regions cr ON cc.region_id = cr.id
        WHERE tr.id = ?
    ");
    $stmt->execute([$transferId]);
    $transfer = $stmt->fetch();
    
    if ($transfer) {
        $destStmt = $pdo->prepare("
            SELECT trd.*,
                   s.name as school_name,
                   c.name as circuit_name,
                   r.name as region_name
            FROM transfer_request_destinations trd
            LEFT JOIN schools s ON trd.school_id = s.id
            LEFT JOIN circuits c ON trd.circuit_id = c.id
            LEFT JOIN regions r ON trd.region_id = r.id
            WHERE trd.request_id = ?
        ");
        $destStmt->execute([$transferId]);
        $destinations = $destStmt->fetchAll();
    }
} catch (Exception $e) {
    error_log("Transfer detail error: " . $e->getMessage());
    redirect('/admin/transfers');
}

if (!$transfer) {
    redirect('/admin/transfers');
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Transfer Details')
       ->setPageDescription('Review and manage transfer request')
       ->setSidebarActive('transfers')
       ->addBreadcrumb('Transfers', '/admin/transfers')
       ->addBreadcrumb('Transfer #' . $transferId);

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Transfer Overview -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-6 pb-6 border-b border-gray-200">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Transfer Request #<?= $transferId ?></h1>
                    <p class="text-gray-600 mt-1">Created <?= date('M j, Y', strtotime($transfer['created_at'])) ?></p>
                </div>
                <?php
                $statusColors = [
                    'open' => 'bg-blue-100 text-blue-800',
                    'active' => 'bg-green-100 text-green-800',
                    'matched' => 'bg-purple-100 text-purple-800',
                    'completed' => 'bg-gray-100 text-gray-800',
                    'cancelled' => 'bg-red-100 text-red-800',
                    'pending' => 'bg-yellow-100 text-yellow-800'
                ];
                $statusClass = $statusColors[$transfer['status']] ?? 'bg-gray-100 text-gray-800';
                ?>
                <span class="px-4 py-2 rounded-full text-sm font-bold <?= $statusClass ?>">
                    <?= ucfirst($transfer['status']) ?>
                </span>
            </div>

            <!-- Transfer Details -->
            <div class="space-y-6">
                <!-- User Information -->
                <div>
                    <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="user" class="w-5 h-5 text-blue-600"></i>
                        User Information
                    </h2>
                    <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600 font-medium">Name:</span>
                            <span class="text-gray-900 font-semibold"><?= htmlspecialchars($transfer['user_name'] ?? 'Unknown') ?></span>
                        </div>
                        <div class="flex items-center justify-between border-t border-gray-200 pt-3">
                            <span class="text-gray-600 font-medium">Email:</span>
                            <a href="mailto:<?= htmlspecialchars($transfer['user_email']) ?>" class="text-blue-600 hover:underline"><?= htmlspecialchars($transfer['user_email'] ?? '') ?></a>
                        </div>
                        <div class="flex items-center justify-between border-t border-gray-200 pt-3">
                            <span class="text-gray-600 font-medium">Phone:</span>
                            <span class="text-gray-900"><?= htmlspecialchars($transfer['user_phone'] ?? 'N/A') ?></span>
                        </div>
                        <div class="flex items-center justify-between border-t border-gray-200 pt-3">
                            <span class="text-gray-600 font-medium">Role:</span>
                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs font-semibold"><?= ucfirst($transfer['user_role']) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Current Position -->
                <div class="border-t border-gray-200 pt-6">
                    <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="map-pin" class="w-5 h-5 text-red-600"></i>
                        Current Position
                    </h2>
                    <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                        <div>
                            <p class="text-sm text-gray-600 font-medium mb-1">School</p>
                            <p class="text-gray-900 font-semibold"><?= htmlspecialchars($transfer['current_school_name'] ?? 'Not specified') ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600 font-medium mb-1">Region</p>
                            <p class="text-gray-900 font-semibold"><?= htmlspecialchars($transfer['current_region_name'] ?? 'Not specified') ?></p>
                        </div>
                    </div>
                </div>

                <!-- Added destinations display section -->
                <?php if (!empty($destinations)): ?>
                <div class="border-t border-gray-200 pt-6">
                    <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="target" class="w-5 h-5 text-green-600"></i>
                        Desired Destinations
                    </h2>
                    <div class="space-y-3">
                        <?php foreach ($destinations as $dest): ?>
                        <div class="bg-green-50 rounded-lg p-4 border border-green-200">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($dest['school_name'] ?? 'Any School') ?></div>
                            <div class="text-sm text-gray-600 mt-1">
                                <?= htmlspecialchars($dest['circuit_name'] ?? 'Any Circuit') ?>, 
                                <?= htmlspecialchars($dest['region_name'] ?? 'Any Region') ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Additional Details -->
                <div class="border-t border-gray-200 pt-6">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">Additional Information</h2>
                    <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                        <?php if (!empty($transfer['notes'])): ?>
                        <div>
                            <p class="text-sm text-gray-600 font-medium mb-1">User Notes</p>
                            <p class="text-gray-900"><?= nl2br(htmlspecialchars($transfer['notes'])) ?></p>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($transfer['admin_notes'])): ?>
                        <div class="border-t border-gray-200 pt-3">
                            <p class="text-sm text-gray-600 font-medium mb-1">Admin Notes</p>
                            <p class="text-gray-900 bg-yellow-50 p-3 rounded border border-yellow-200"><?= nl2br(htmlspecialchars($transfer['admin_notes'])) ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="space-y-4">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Quick Actions</h2>
                <div class="space-y-2">
                    <!-- Added edit button to open modal -->
                    <button onclick="openEditModal()" class="w-full px-4 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="edit" class="w-4 h-4"></i>
                        Edit Transfer
                    </button>
                    
                    <button onclick="deleteTransfer(<?= $transferId ?>)" class="w-full px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        Delete Transfer
                    </button>

                    <a href="<?= BASE_PATH ?>/admin/user-detail?id=<?= $transfer['user_id'] ?>" class="block w-full px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors text-center">
                        View User Profile
                    </a>

                    <a href="<?= BASE_PATH ?>/admin/transfers" class="block w-full px-4 py-2 bg-gray-100 text-gray-700 font-semibold rounded-lg hover:bg-gray-200 transition-colors text-center">
                        Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Added comprehensive edit modal -->
<div id="editModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-xl font-bold text-gray-900">Edit Transfer Request</h3>
        </div>
        <form id="editForm" class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                <select id="editStatus" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="open">Open</option>
                    <option value="active">Active</option>
                    <option value="matched">Matched</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="pending">Pending</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Admin Notes</label>
                <textarea id="editNotes" rows="4" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Internal notes for admin team..."></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg font-semibold">Cancel</button>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
const transferData = <?= json_encode($transfer) ?>;

function openEditModal() {
    document.getElementById('editStatus').value = transferData.status;
    document.getElementById('editNotes').value = transferData.admin_notes || '';
    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('editModal').classList.add('flex');
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
    document.getElementById('editModal').classList.remove('flex');
}

document.getElementById('editForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const status = document.getElementById('editStatus').value;
    const notes = document.getElementById('editNotes').value;
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/transfers/update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                id: <?= $transferId ?>,
                status: status,
                admin_notes: notes
            })
        });

        const result = await response.json();
        
        if (result.success) {
            showToast('Transfer updated successfully', 'success');
            closeEditModal();
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(result.message || 'Update failed', 'error');
        }
    } catch (error) {
        console.error('Error updating transfer:', error);
        showToast('Connection error', 'error');
    }
});

async function deleteTransfer(transferId) {
    if (!confirm('Are you sure you want to delete this transfer request? This action cannot be undone.')) return;
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/transfers/delete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ request_id: transferId })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Transfer deleted successfully', 'success');
            setTimeout(() => window.location.href = '<?= BASE_PATH ?>/admin/transfers', 1000);
        } else {
            showToast(result.message || 'Delete failed', 'error');
        }
    } catch (error) {
        console.error('Error deleting transfer:', error);
        showToast('Connection error', 'error');
    }
}

if (typeof lucide !== 'undefined') lucide.createIcons();
</script>

<?php $layout->renderFooter(); ?>
