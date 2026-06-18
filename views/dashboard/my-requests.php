<?php
/**
 * My Requests Page - User's own transfer requests
 * With status tracking and quick actions
 */

$user = $auth->user();
$userId = $user['id'];
$userRole = $user['role'] ?? 'Teacher';
$userPlan = PlanHelper::getCurrentPlan($user);

// Plan colors
$planColors = [
    'Free' => ['gradient' => 'from-gray-500 to-gray-600'],
    'Standard' => ['gradient' => 'from-blue-500 to-blue-600'],
    'Premium' => ['gradient' => 'from-amber-500 to-yellow-500']
];
$planColor = $planColors[$userPlan] ?? $planColors['Free'];

// Get user's requests with pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM transfer_requests WHERE user_id = ?");
$countStmt->execute([$userId]);
$totalRequests = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalRequests / $perPage);

$requestsStmt = $pdo->prepare("
    SELECT tr.*, 
        s.name as current_school_name, s.district as current_district, s.province as current_province,
        (SELECT COUNT(*) FROM matches WHERE request_id = tr.id) as match_count,
        (SELECT COUNT(*) FROM messages m 
            JOIN conversations c ON m.conversation_id = c.id 
            WHERE (c.user1_id = tr.user_id OR c.user2_id = tr.user_id) 
            AND m.is_read = 0 AND m.sender_id != tr.user_id) as unread_messages
    FROM transfer_requests tr
    LEFT JOIN schools s ON tr.current_school_id = s.id
    WHERE tr.user_id = ?
    ORDER BY tr.created_at DESC
    LIMIT ? OFFSET ?
");
$requestsStmt->execute([$userId, $perPage, $offset]);
$requests = $requestsStmt->fetchAll(PDO::FETCH_ASSOC);

// Status colors
$statusColors = [
    'active' => ['bg' => 'bg-green-100', 'text' => 'text-green-700', 'dot' => 'bg-green-500'],
    'pending' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-700', 'dot' => 'bg-yellow-500'],
    'matched' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-700', 'dot' => 'bg-blue-500'],
    'completed' => ['bg' => 'bg-gray-100', 'text' => 'text-gray-700', 'dot' => 'bg-gray-500'],
    'cancelled' => ['bg' => 'bg-red-100', 'text' => 'text-red-700', 'dot' => 'bg-red-500']
];
?>

<div class="dashboard-my-requests">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">My Requests</h1>
            <p class="text-gray-600 mt-1"><?= $totalRequests ?> transfer request<?= $totalRequests !== 1 ? 's' : '' ?></p>
        </div>
        <a href="/dashboard/create-request" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-gradient-to-r <?= $planColor['gradient'] ?> text-white font-semibold rounded-lg hover:opacity-90 transition-opacity">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            New Request
        </a>
    </div>
    
    <!-- Requests List -->
    <?php if (empty($requests)): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <h3 class="font-semibold text-gray-900 mb-1">No requests yet</h3>
            <p class="text-sm text-gray-500 mb-4">Create your first transfer request to get started</p>
            <a href="/dashboard/create-request" class="inline-flex items-center px-4 py-2 bg-gradient-to-r <?= $planColor['gradient'] ?> text-white font-medium rounded-lg hover:opacity-90 transition-opacity">
                Create Request
            </a>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($requests as $request): 
                $status = $request['status'] ?? 'active';
                $statusColor = $statusColors[$status] ?? $statusColors['active'];
            ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
                    <div class="p-5">
                        <div class="flex items-start justify-between gap-4">
                            <!-- Status & Title -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 <?= $statusColor['bg'] ?> <?= $statusColor['text'] ?> text-xs font-medium rounded-full">
                                        <span class="w-1.5 h-1.5 <?= $statusColor['dot'] ?> rounded-full"></span>
                                        <?= ucfirst($status) ?>
                                    </span>
                                    <?php if ($request['match_count'] > 0): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-blue-50 text-blue-700 text-xs font-medium rounded-full">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                            </svg>
                                            <?= $request['match_count'] ?> match<?= $request['match_count'] > 1 ? 'es' : '' ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($request['unread_messages'] > 0): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-red-50 text-red-700 text-xs font-medium rounded-full">
                                            <?= $request['unread_messages'] ?> new message<?= $request['unread_messages'] > 1 ? 's' : '' ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <h3 class="font-semibold text-gray-900 mb-1">
                                    <?= htmlspecialchars($request['current_school_name'] ?? 'Current School') ?>
                                    <span class="text-gray-400 font-normal mx-2">→</span>
                                    <?= htmlspecialchars($request['desired_province'] ?? 'Any Province') ?>
                                </h3>
                                
                                <p class="text-sm text-gray-500">
                                    <?= htmlspecialchars($request['current_district'] ?? '') ?>, <?= htmlspecialchars($request['current_province'] ?? '') ?>
                                    <?php if (!empty($request['desired_district'])): ?>
                                        → <?= htmlspecialchars($request['desired_district']) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            
                            <!-- Date -->
                            <div class="text-right flex-shrink-0">
                                <p class="text-sm text-gray-500"><?= date('M j, Y', strtotime($request['created_at'])) ?></p>
                                <p class="text-xs text-gray-400">Created</p>
                            </div>
                        </div>
                        
                        <!-- Subjects/Grades (if not Secretary) -->
                        <?php if ($userRole !== 'Secretary' && !empty($request['subjects'])): ?>
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                <?php foreach (array_slice(explode(',', $request['subjects']), 0, 4) as $subject): ?>
                                    <span class="px-2 py-0.5 bg-gray-100 text-gray-600 text-xs rounded-full"><?= htmlspecialchars(trim($subject)) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Notes preview -->
                        <?php if (!empty($request['notes'])): ?>
                            <p class="mt-3 text-sm text-gray-600 line-clamp-2"><?= htmlspecialchars($request['notes']) ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Actions -->
                    <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex items-center gap-2">
                        <a href="/dashboard/request-detail?id=<?= $request['id'] ?>" class="flex-1 py-2 text-center text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">
                            View Details
                        </a>
                        <a href="/dashboard/edit-request?id=<?= $request['id'] ?>" class="flex-1 py-2 text-center text-sm font-medium text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                            Edit
                        </a>
                        <button type="button" class="py-2 px-4 text-sm font-medium text-red-600 hover:bg-red-50 rounded-lg transition-colors" data-delete-request="<?= $request['id'] ?>">
                            Delete
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="mt-6 flex items-center justify-center gap-2">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>" class="px-4 py-2 bg-white border border-gray-200 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Previous
                    </a>
                <?php endif; ?>
                
                <span class="px-4 py-2 text-sm text-gray-600">
                    Page <?= $page ?> of <?= $totalPages ?>
                </span>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?>" class="px-4 py-2 bg-white border border-gray-200 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Next
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Delete Confirmation Modal -->
<div id="delete-modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" data-close-modal></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 text-center mb-2">Delete Request?</h3>
            <p class="text-sm text-gray-500 text-center mb-6">This action cannot be undone. All matches and conversations related to this request will be removed.</p>
            <div class="flex gap-3">
                <button type="button" class="flex-1 py-2.5 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200 transition-colors" data-close-modal>
                    Cancel
                </button>
                <button type="button" id="confirm-delete" class="flex-1 py-2.5 bg-red-500 text-white font-medium rounded-lg hover:bg-red-600 transition-colors">
                    Delete
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const deleteModal = document.getElementById('delete-modal');
    const confirmDelete = document.getElementById('confirm-delete');
    let deleteId = null;
    
    // Open delete modal
    document.querySelectorAll('[data-delete-request]').forEach(btn => {
        btn.addEventListener('click', function() {
            deleteId = this.dataset.deleteRequest;
            deleteModal.classList.remove('hidden');
        });
    });
    
    // Close modal
    deleteModal?.querySelectorAll('[data-close-modal]').forEach(btn => {
        btn.addEventListener('click', () => {
            deleteModal.classList.add('hidden');
            deleteId = null;
        });
    });
    
    // Confirm delete
    confirmDelete?.addEventListener('click', async function() {
        if (!deleteId) return;
        
        try {
            const response = await fetch(`/api/requests/${deleteId}/delete`, {
                method: 'POST'
            });
            const data = await response.json();
            
            if (data.success) {
                showToast('Request deleted successfully', 'success');
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showToast(data.error || 'Failed to delete request', 'error');
            }
        } catch (err) {
            showToast('Failed to delete request', 'error');
        }
        
        deleteModal.classList.add('hidden');
        deleteId = null;
    });
});
</script>
