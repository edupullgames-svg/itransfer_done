<?php
/**
 * Admin Escrow Detail Page - Complete Implementation
 * Full management capabilities for escrow transactions
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';
require_once __DIR__ . '/../../includes/EscrowStatusHelper.php';

requireLogin();
$adminUser = requireAdminAccess();

$escrowId = (int)($_GET['id'] ?? 0);

if ($escrowId === 0) {
    redirect('/admin/escrow/index.php');
}

$escrow = null;
try {
    $stmt = $pdo->prepare("
        SELECT eo.*, 
               payer.name as payer_name, payer.email as payer_email, payer.phone as payer_phone, payer.avatar as payer_avatar,
               payee.name as payee_name, payee.email as payee_email, payee.phone as payee_phone, payee.avatar as payee_avatar,
               ubd.bank_name as payee_bank_name, ubd.account_number as payee_account_number, 
               ubd.account_holder_name as payee_account_holder, ubd.branch_code as payee_branch_code
        FROM escrow_offers eo
        LEFT JOIN users payer ON eo.payer_id = payer.id
        LEFT JOIN users payee ON eo.payee_id = payee.id
        LEFT JOIN user_bank_details ubd ON eo.payee_id = ubd.user_id
        WHERE eo.id = ?
    ");
    $stmt->execute([$escrowId]);
    $escrow = $stmt->fetch();
} catch (Exception $e) {
    error_log("Escrow detail error: " . $e->getMessage());
    redirect('/admin/escrow/index.php');
}

if (!$escrow) {
    redirect('/admin/escrow/index.php');
}

// Get attached documents from both tables
$documents = [];
try {
    // First try escrow_documents
    $stmt = $pdo->prepare("
        SELECT ed.*, u.name as uploader_name 
        FROM escrow_documents ed
        LEFT JOIN users u ON ed.user_id = u.id
        WHERE ed.escrow_id = ? 
        ORDER BY ed.created_at DESC
    ");
    $stmt->execute([$escrowId]);
    $documents = $stmt->fetchAll();
} catch (Exception $e) {
    // Table might not exist
}

// Also check transfer_documents
try {
    $stmt = $pdo->prepare("
        SELECT td.*, u.name as uploader_name 
        FROM transfer_documents td
        LEFT JOIN users u ON td.user_id = u.id
        WHERE td.escrow_offer_id = ? 
        ORDER BY td.created_at DESC
    ");
    $stmt->execute([$escrowId]);
    $transferDocs = $stmt->fetchAll();
    $documents = array_merge($documents, $transferDocs);
} catch (Exception $e) {
    // Table might not exist
}

// Get activity log
$activityLog = [];
try {
    $stmt = $pdo->prepare("
        SELECT el.*, u.name as user_name 
        FROM escrow_logs el
        LEFT JOIN users u ON el.user_id = u.id
        WHERE el.escrow_offer_id = ? 
        ORDER BY el.created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$escrowId]);
    $activityLog = $stmt->fetchAll();
} catch (Exception $e) {
    // Fallback
}

// Get disputes
$disputes = [];
try {
    $stmt = $pdo->prepare("
        SELECT ed.*, u.name as raised_by_name, r.name as resolved_by_name
        FROM escrow_disputes ed
        LEFT JOIN users u ON ed.raised_by = u.id
        LEFT JOIN users r ON ed.resolved_by = r.id
        WHERE ed.escrow_id = ? 
        ORDER BY ed.created_at DESC
    ");
    $stmt->execute([$escrowId]);
    $disputes = $stmt->fetchAll();
} catch (Exception $e) {
    // Table might not exist
}

// Get payout records
$payouts = [];
try {
    $stmt = $pdo->prepare("
        SELECT ep.*, u.name as initiated_by_name
        FROM escrow_payouts ep
        LEFT JOIN users u ON ep.initiated_by = u.id
        WHERE ep.escrow_offer_id = ? 
        ORDER BY ep.created_at DESC
    ");
    $stmt->execute([$escrowId]);
    $payouts = $stmt->fetchAll();
} catch (Exception $e) {
    // Table might not exist
}

$status = $escrow['status'];
$statusLabel = EscrowStatusHelper::getLabel($status);
$statusClasses = EscrowStatusHelper::getAdminBadgeClasses($status);
$adminActions = EscrowStatusHelper::getAdminActions($status);
$isFinal = EscrowStatusHelper::isFinal($status);
$reference = $escrow['offer_reference'] ?? 'ESC-' . str_pad($escrowId, 6, '0', STR_PAD_LEFT);

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Escrow Details - ' . $reference)
       ->setPageDescription('Review and manage escrow transaction')
       ->setSidebarActive('escrow')
       ->addBreadcrumb('Escrow', '/admin/escrow/index.php')
       ->addBreadcrumb($reference);

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Header with status and quick stats -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($reference) ?></h1>
                    <span class="px-3 py-1 rounded-full text-sm font-bold <?= $statusClasses ?>">
                        <?= $statusLabel ?>
                    </span>
                </div>
                <p class="text-gray-600">Created <?= date('F j, Y \a\t g:i A', strtotime($escrow['created_at'])) ?></p>
            </div>
            <div class="flex flex-wrap gap-2">
                <?php if (!empty($escrow['pop_url'])): ?>
                <button onclick="viewPOP()" class="px-4 py-2 bg-amber-100 text-amber-700 rounded-lg font-medium hover:bg-amber-200 transition flex items-center gap-2">
                    <i data-lucide="receipt" class="w-4 h-4"></i>
                    View Payment Proof
                </button>
                <?php endif; ?>
                <a href="<?= BASE_PATH ?>/admin/escrow/index.php" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200 transition">
                    Back to List
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Amount and Transaction Details -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Transaction Details</h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600 mb-1">Total Amount</p>
                        <p class="text-2xl font-bold text-gray-900">N$ <?= number_format($escrow['amount'], 2) ?></p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600 mb-1">Platform Fee</p>
                        <p class="text-xl font-bold text-amber-600">N$ <?= number_format($escrow['platform_fee'] ?? 0, 2) ?></p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600 mb-1">Net to Payee</p>
                        <p class="text-xl font-bold text-green-600">N$ <?= number_format($escrow['net_amount'] ?? ($escrow['amount'] - ($escrow['platform_fee'] ?? 0)), 2) ?></p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600 mb-1">Type</p>
                        <p class="text-lg font-bold text-gray-900"><?= ucfirst(str_replace('_', ' ', $escrow['escrow_type'] ?? 'Standard')) ?></p>
                    </div>
                </div>
                
                <?php if (!empty($escrow['notes']) || !empty($escrow['description'])): ?>
                <div class="border-t border-gray-200 pt-4">
                    <p class="text-sm text-gray-600 font-semibold mb-2">Description/Notes</p>
                    <p class="text-gray-900"><?= nl2br(htmlspecialchars($escrow['notes'] ?? $escrow['description'] ?? 'N/A')) ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Parties Information -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Payer -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i data-lucide="send" class="w-4 h-4 text-blue-600"></i>
                        </div>
                        <h3 class="font-bold text-gray-900">Payer (Sender)</h3>
                    </div>
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-14 h-14 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 font-bold text-xl">
                            <?= strtoupper(substr($escrow['payer_name'] ?? 'U', 0, 1)) ?>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-900"><?= htmlspecialchars($escrow['payer_name'] ?? 'Unknown') ?></p>
                            <p class="text-sm text-gray-600"><?= htmlspecialchars($escrow['payer_email'] ?? '') ?></p>
                            <?php if (!empty($escrow['payer_phone'])): ?>
                            <p class="text-sm text-gray-600"><?= htmlspecialchars($escrow['payer_phone']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (!empty($escrow['sender_bank'])): ?>
                    <div class="bg-gray-50 rounded-lg p-3 text-sm">
                        <p class="text-gray-600">Payment From: <?= htmlspecialchars($escrow['sender_bank']) ?></p>
                        <?php if (!empty($escrow['transaction_reference'])): ?>
                        <p class="text-gray-600">Ref: <?= htmlspecialchars($escrow['transaction_reference']) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Payee -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center">
                            <i data-lucide="download" class="w-4 h-4 text-green-600"></i>
                        </div>
                        <h3 class="font-bold text-gray-900">Payee (Receiver)</h3>
                    </div>
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-14 h-14 bg-green-100 rounded-full flex items-center justify-center text-green-600 font-bold text-xl">
                            <?= strtoupper(substr($escrow['payee_name'] ?? 'U', 0, 1)) ?>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-900"><?= htmlspecialchars($escrow['payee_name'] ?? 'Unknown') ?></p>
                            <p class="text-sm text-gray-600"><?= htmlspecialchars($escrow['payee_email'] ?? '') ?></p>
                            <?php if (!empty($escrow['payee_phone'])): ?>
                            <p class="text-sm text-gray-600"><?= htmlspecialchars($escrow['payee_phone']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (!empty($escrow['payee_bank_name'])): ?>
                    <div class="bg-gray-50 rounded-lg p-3 text-sm">
                        <p class="text-gray-600"><strong>Bank:</strong> <?= htmlspecialchars($escrow['payee_bank_name']) ?></p>
                        <p class="text-gray-600"><strong>Account:</strong> <?= htmlspecialchars($escrow['payee_account_number']) ?></p>
                        <p class="text-gray-600"><strong>Holder:</strong> <?= htmlspecialchars($escrow['payee_account_holder']) ?></p>
                    </div>
                    <?php else: ?>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 text-sm text-yellow-800">
                        <i data-lucide="alert-triangle" class="w-4 h-4 inline mr-1"></i>
                        No bank details on file for payout
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Documents Section -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-gray-900">Documents</h2>
                </div>
                
                <?php if (!empty($escrow['pop_url'])): ?>
                <div class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center">
                                <i data-lucide="receipt" class="w-5 h-5 text-amber-600"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900">Proof of Payment</p>
                                <p class="text-xs text-gray-600">
                                    Uploaded <?= !empty($escrow['pop_uploaded_at']) ? date('M j, Y g:i A', strtotime($escrow['pop_uploaded_at'])) : 'N/A' ?>
                                    <?php if (!empty($escrow['pop_verified_at'])): ?>
                                    | Verified <?= date('M j, Y', strtotime($escrow['pop_verified_at'])) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <button onclick="viewPOP()" class="px-3 py-1.5 bg-amber-100 text-amber-700 rounded-lg text-sm font-medium hover:bg-amber-200 transition">
                                View
                            </button>
                            <?php if ($status === 'payment_uploaded'): ?>
                            <button onclick="verifyPayment(true)" class="px-3 py-1.5 bg-green-600 text-white rounded-lg text-sm font-medium hover:bg-green-700 transition">
                                Approve
                            </button>
                            <button onclick="verifyPayment(false)" class="px-3 py-1.5 bg-red-100 text-red-700 rounded-lg text-sm font-medium hover:bg-red-200 transition">
                                Reject
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($documents)): ?>
                <div class="space-y-3">
                    <?php foreach ($documents as $doc): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center gap-3">
                            <i data-lucide="file" class="w-5 h-5 text-gray-500"></i>
                            <div>
                                <p class="font-medium text-gray-900"><?= htmlspecialchars($doc['file_name'] ?? $doc['document_type'] ?? 'Document') ?></p>
                                <p class="text-xs text-gray-500">
                                    <?= htmlspecialchars($doc['uploader_name'] ?? 'Unknown') ?> - <?= date('M j, Y', strtotime($doc['created_at'])) ?>
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <?php if (isset($doc['is_verified']) && $doc['is_verified']): ?>
                            <span class="text-xs text-green-600 font-medium">Verified</span>
                            <?php elseif (isset($doc['is_verified'])): ?>
                            <button onclick="verifyDocument(<?= $doc['id'] ?>)" class="px-2 py-1 text-xs bg-green-100 text-green-700 rounded font-medium hover:bg-green-200">
                                Verify
                            </button>
                            <?php endif; ?>
                            <a href="<?= htmlspecialchars($doc['file_url'] ?? $doc['document_url'] ?? '#') ?>" target="_blank" class="px-2 py-1 text-xs bg-blue-100 text-blue-700 rounded font-medium hover:bg-blue-200">
                                View
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php elseif (empty($escrow['pop_url'])): ?>
                <p class="text-gray-500 text-center py-4">No documents uploaded yet</p>
                <?php endif; ?>
            </div>

            <!-- Activity Log -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Activity Log</h2>
                <?php if (!empty($activityLog)): ?>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach ($activityLog as $log): ?>
                    <div class="flex gap-3 p-3 bg-gray-50 rounded-lg">
                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i data-lucide="activity" class="w-4 h-4 text-blue-600"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900"><?= ucwords(str_replace('_', ' ', $log['action'])) ?></p>
                            <p class="text-xs text-gray-600 truncate"><?= htmlspecialchars($log['description'] ?? '') ?></p>
                            <p class="text-xs text-gray-500 mt-1">
                                <?= htmlspecialchars($log['user_name'] ?? 'System') ?> - <?= date('M j, Y g:i A', strtotime($log['created_at'])) ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-500 text-center py-4">No activity recorded yet</p>
                <?php endif; ?>
            </div>

            <!-- Disputes Section -->
            <?php if (!empty($disputes)): ?>
            <div class="bg-white rounded-xl shadow-sm border border-red-200 p-6">
                <h2 class="text-lg font-bold text-red-900 mb-4">Disputes</h2>
                <div class="space-y-3">
                    <?php foreach ($disputes as $dispute): ?>
                    <div class="p-4 bg-red-50 rounded-lg">
                        <div class="flex items-center justify-between mb-2">
                            <span class="px-2 py-1 text-xs rounded-full font-bold <?= $dispute['status'] === 'resolved' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                <?= ucfirst($dispute['status']) ?>
                            </span>
                            <span class="text-xs text-gray-500"><?= date('M j, Y g:i A', strtotime($dispute['created_at'])) ?></span>
                        </div>
                        <p class="text-gray-900 mb-2"><?= htmlspecialchars($dispute['reason']) ?></p>
                        <p class="text-xs text-gray-600">Raised by: <?= htmlspecialchars($dispute['raised_by_name'] ?? 'Unknown') ?></p>
                        <?php if (!empty($dispute['resolution'])): ?>
                        <div class="mt-2 pt-2 border-t border-red-200">
                            <p class="text-sm text-gray-900"><strong>Resolution:</strong> <?= htmlspecialchars($dispute['resolution']) ?></p>
                            <p class="text-xs text-gray-600">Resolved by: <?= htmlspecialchars($dispute['resolved_by_name'] ?? 'Unknown') ?></p>
                        </div>
                        <?php elseif ($dispute['status'] !== 'resolved'): ?>
                        <button onclick="openResolveDisputeModal(<?= $dispute['id'] ?>)" class="mt-2 px-3 py-1.5 bg-green-600 text-white rounded text-sm font-medium hover:bg-green-700 transition">
                            Resolve Dispute
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar - Actions -->
        <div class="space-y-6">
            <!-- Quick Actions Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Actions</h2>
                <div class="space-y-2">
                    <?php if ($status === 'payment_uploaded'): ?>
                    <button onclick="verifyPayment(true)" class="w-full px-4 py-3 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                        Verify Payment
                    </button>
                    <button onclick="verifyPayment(false)" class="w-full px-4 py-3 bg-yellow-100 text-yellow-700 font-semibold rounded-lg hover:bg-yellow-200 transition flex items-center justify-center gap-2">
                        <i data-lucide="x-circle" class="w-5 h-5"></i>
                        Reject Payment
                    </button>
                    <?php endif; ?>
                    
                    <?php if (in_array($status, ['payment_verified', 'payment_confirmed', 'documents_pending', 'documents_uploaded', 'documents_verified'])): ?>
                    <button onclick="completeTransfer()" class="w-full px-4 py-3 bg-teal-600 text-white font-semibold rounded-lg hover:bg-teal-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="check" class="w-5 h-5"></i>
                        Mark Transfer Complete
                    </button>
                    <?php endif; ?>
                    
                    <?php if ($status === 'transfer_complete'): ?>
                    <button onclick="openPayoutModal()" class="w-full px-4 py-3 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="banknote" class="w-5 h-5"></i>
                        Initiate Payout
                    </button>
                    <?php endif; ?>
                    
                    <?php if ($status === 'payout_initiated'): ?>
                    <button onclick="completePayout()" class="w-full px-4 py-3 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                        Complete Payout
                    </button>
                    <?php endif; ?>
                    
                    <?php if ($status === 'disputed'): ?>
                    <button onclick="openResolveDisputeModal()" class="w-full px-4 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="scale" class="w-5 h-5"></i>
                        Resolve Dispute
                    </button>
                    <button onclick="openRefundModal()" class="w-full px-4 py-3 bg-orange-600 text-white font-semibold rounded-lg hover:bg-orange-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="undo" class="w-5 h-5"></i>
                        Issue Refund
                    </button>
                    <?php endif; ?>
                    
                    <?php if (!$isFinal && !in_array($status, ['disputed'])): ?>
                    <button onclick="openDisputeModal()" class="w-full px-4 py-3 bg-red-100 text-red-700 font-semibold rounded-lg hover:bg-red-200 transition flex items-center justify-center gap-2">
                        <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                        Create Dispute
                    </button>
                    <?php endif; ?>
                    
                    <?php if (!$isFinal && !in_array($status, ['payment_verified', 'payment_confirmed', 'transfer_complete', 'payout_initiated', 'disputed'])): ?>
                    <button onclick="cancelEscrow()" class="w-full px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-lg hover:bg-gray-200 transition flex items-center justify-center gap-2">
                        <i data-lucide="x" class="w-5 h-5"></i>
                        Cancel Escrow
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Timeline Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Timeline</h2>
                <div class="space-y-4">
                    <div class="flex gap-3">
                        <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i data-lucide="plus" class="w-4 h-4 text-green-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">Created</p>
                            <p class="text-xs text-gray-500"><?= date('M j, Y g:i A', strtotime($escrow['created_at'])) ?></p>
                        </div>
                    </div>
                    
                    <?php if (!empty($escrow['accepted_at'])): ?>
                    <div class="flex gap-3">
                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i data-lucide="check" class="w-4 h-4 text-blue-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">Accepted</p>
                            <p class="text-xs text-gray-500"><?= date('M j, Y g:i A', strtotime($escrow['accepted_at'])) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($escrow['pop_uploaded_at'])): ?>
                    <div class="flex gap-3">
                        <div class="w-8 h-8 bg-amber-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i data-lucide="upload" class="w-4 h-4 text-amber-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">Payment Uploaded</p>
                            <p class="text-xs text-gray-500"><?= date('M j, Y g:i A', strtotime($escrow['pop_uploaded_at'])) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($escrow['pop_verified_at'])): ?>
                    <div class="flex gap-3">
                        <div class="w-8 h-8 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i data-lucide="shield-check" class="w-4 h-4 text-indigo-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">Payment Verified</p>
                            <p class="text-xs text-gray-500"><?= date('M j, Y g:i A', strtotime($escrow['pop_verified_at'])) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($escrow['transfer_completed_at'])): ?>
                    <div class="flex gap-3">
                        <div class="w-8 h-8 bg-teal-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i data-lucide="send" class="w-4 h-4 text-teal-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">Transfer Complete</p>
                            <p class="text-xs text-gray-500"><?= date('M j, Y g:i A', strtotime($escrow['transfer_completed_at'])) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($escrow['payout_completed_at'])): ?>
                    <div class="flex gap-3">
                        <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i data-lucide="check-circle" class="w-4 h-4 text-green-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">Completed</p>
                            <p class="text-xs text-gray-500"><?= date('M j, Y g:i A', strtotime($escrow['payout_completed_at'])) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Payee Bank Details Card -->
            <?php if (!empty($escrow['payee_bank_name'])): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Payout Details</h2>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Bank</span>
                        <span class="font-medium text-gray-900"><?= htmlspecialchars($escrow['payee_bank_name']) ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Account</span>
                        <span class="font-mono text-gray-900"><?= htmlspecialchars($escrow['payee_account_number']) ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Holder</span>
                        <span class="font-medium text-gray-900"><?= htmlspecialchars($escrow['payee_account_holder']) ?></span>
                    </div>
                    <?php if (!empty($escrow['payee_branch_code'])): ?>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Branch</span>
                        <span class="font-mono text-gray-900"><?= htmlspecialchars($escrow['payee_branch_code']) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="pt-2 border-t border-gray-200">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Amount</span>
                            <span class="font-bold text-green-600">N$ <?= number_format($escrow['net_amount'] ?? $escrow['amount'], 2) ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Admin Notes -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Admin Notes</h2>
                <div class="space-y-3">
                    <?php if (!empty($escrow['admin_notes'])): ?>
                    <div class="text-sm text-gray-700 whitespace-pre-wrap bg-gray-50 p-3 rounded-lg max-h-48 overflow-y-auto">
                        <?= htmlspecialchars($escrow['admin_notes']) ?>
                    </div>
                    <?php endif; ?>
                    <textarea id="adminNotes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Add a note..."></textarea>
                    <button onclick="addAdminNote()" class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition">
                        Add Note
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- POP Viewer Modal -->
<div id="popViewerModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
        <div class="flex items-center justify-between p-4 border-b border-gray-200">
            <h3 class="text-lg font-bold text-gray-900">Proof of Payment</h3>
            <button onclick="closePOPViewer()" class="p-2 hover:bg-gray-100 rounded-lg transition">
                <i data-lucide="x" class="w-5 h-5 text-gray-500"></i>
            </button>
        </div>
        <div class="p-4 overflow-auto max-h-[calc(90vh-80px)]">
            <iframe id="popFrame" src="" class="w-full h-[70vh] rounded-lg bg-gray-100"></iframe>
        </div>
    </div>
</div>

<!-- Payout Modal -->
<div id="payoutModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold text-gray-900">Initiate Payout</h3>
            <button onclick="closePayoutModal()" class="p-2 hover:bg-gray-100 rounded-lg transition">
                <i data-lucide="x" class="w-5 h-5 text-gray-500"></i>
            </button>
        </div>
        <div class="space-y-4">
            <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                <p class="text-green-800 font-medium">Payout Amount: N$ <?= number_format($escrow['net_amount'] ?? $escrow['amount'], 2) ?></p>
                <?php if (!empty($escrow['payee_bank_name'])): ?>
                <p class="text-green-700 text-sm mt-1">To: <?= htmlspecialchars($escrow['payee_account_holder']) ?> - <?= htmlspecialchars($escrow['payee_bank_name']) ?></p>
                <?php endif; ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Payout Reference</label>
                <input type="text" id="payoutReference" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Bank transfer reference...">
            </div>
            <div class="flex gap-3">
                <button onclick="closePayoutModal()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 rounded-lg font-bold hover:bg-gray-200 transition">Cancel</button>
                <button onclick="initiatePayout()" class="flex-1 px-4 py-3 bg-green-600 text-white rounded-lg font-bold hover:bg-green-700 transition">Initiate Payout</button>
            </div>
        </div>
    </div>
</div>

<!-- Dispute Modal -->
<div id="disputeModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold text-gray-900">Create Dispute</h3>
            <button onclick="closeDisputeModal()" class="p-2 hover:bg-gray-100 rounded-lg transition">
                <i data-lucide="x" class="w-5 h-5 text-gray-500"></i>
            </button>
        </div>
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Dispute Reason</label>
                <textarea id="disputeReason" rows="4" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Describe the issue..."></textarea>
            </div>
            <div class="flex gap-3">
                <button onclick="closeDisputeModal()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 rounded-lg font-bold hover:bg-gray-200 transition">Cancel</button>
                <button onclick="createDispute()" class="flex-1 px-4 py-3 bg-red-600 text-white rounded-lg font-bold hover:bg-red-700 transition">Create Dispute</button>
            </div>
        </div>
    </div>
</div>

<!-- Resolve Dispute Modal -->
<div id="resolveDisputeModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold text-gray-900">Resolve Dispute</h3>
            <button onclick="closeResolveDisputeModal()" class="p-2 hover:bg-gray-100 rounded-lg transition">
                <i data-lucide="x" class="w-5 h-5 text-gray-500"></i>
            </button>
        </div>
        <input type="hidden" id="resolveDisputeId" value="">
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Resolution</label>
                <textarea id="disputeResolution" rows="4" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="How was this resolved?"></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Outcome</label>
                <select id="disputeOutcome" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="complete">Complete Escrow (Release to Payee)</option>
                    <option value="refund">Refund to Payer</option>
                    <option value="partial">Partial Resolution</option>
                </select>
            </div>
            <div class="flex gap-3">
                <button onclick="closeResolveDisputeModal()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 rounded-lg font-bold hover:bg-gray-200 transition">Cancel</button>
                <button onclick="resolveDispute()" class="flex-1 px-4 py-3 bg-green-600 text-white rounded-lg font-bold hover:bg-green-700 transition">Resolve</button>
            </div>
        </div>
    </div>
</div>

<!-- Refund Modal -->
<div id="refundModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold text-gray-900">Issue Refund</h3>
            <button onclick="closeRefundModal()" class="p-2 hover:bg-gray-100 rounded-lg transition">
                <i data-lucide="x" class="w-5 h-5 text-gray-500"></i>
            </button>
        </div>
        <div class="space-y-4">
            <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                <p class="text-orange-800 font-medium">Refund Amount: N$ <?= number_format($escrow['amount'], 2) ?></p>
                <p class="text-orange-700 text-sm mt-1">This will refund the full amount to the payer.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Refund Reason</label>
                <textarea id="refundReason" rows="3" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Reason for refund..."></textarea>
            </div>
            <div class="flex gap-3">
                <button onclick="closeRefundModal()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 rounded-lg font-bold hover:bg-gray-200 transition">Cancel</button>
                <button onclick="processRefund()" class="flex-1 px-4 py-3 bg-orange-600 text-white rounded-lg font-bold hover:bg-orange-700 transition">Process Refund</button>
            </div>
        </div>
    </div>
</div>

<script>
lucide.createIcons();

const BASE_PATH = '<?= BASE_PATH ?>';
const escrowId = <?= $escrowId ?>;
const popUrl = '<?= htmlspecialchars($escrow['pop_url'] ?? '') ?>';

// Toast notification
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 ${type === 'success' ? 'bg-green-600' : 'bg-red-600'} text-white font-medium`;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

// POP Viewer
function viewPOP() {
    if (!popUrl) {
        showToast('No payment proof available', 'error');
        return;
    }
    document.getElementById('popFrame').src = popUrl;
    document.getElementById('popViewerModal').classList.remove('hidden');
    document.getElementById('popViewerModal').classList.add('flex');
}

function closePOPViewer() {
    document.getElementById('popViewerModal').classList.add('hidden');
    document.getElementById('popViewerModal').classList.remove('flex');
    document.getElementById('popFrame').src = '';
}

// Verify Payment
async function verifyPayment(approve) {
    const action = approve ? 'approve' : 'reject';
    let reason = '';
    
    if (!approve) {
        reason = prompt('Reason for rejection:');
        if (reason === null) return;
    }
    
    if (!confirm(`${approve ? 'Approve' : 'Reject'} this payment?`)) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/escrow/verify-payment.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ offer_id: escrowId, action, reason })
        });
        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');
        if (result.success) setTimeout(() => location.reload(), 1500);
    } catch (e) {
        showToast('Error processing request', 'error');
    }
}

// Complete Transfer
async function completeTransfer() {
    if (!confirm('Mark this transfer as complete?')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/escrow/complete-transfer.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ escrow_id: escrowId })
        });
        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');
        if (result.success) setTimeout(() => location.reload(), 1500);
    } catch (e) {
        showToast('Error processing request', 'error');
    }
}

// Payout Modal
function openPayoutModal() {
    document.getElementById('payoutModal').classList.remove('hidden');
    document.getElementById('payoutModal').classList.add('flex');
}

function closePayoutModal() {
    document.getElementById('payoutModal').classList.add('hidden');
    document.getElementById('payoutModal').classList.remove('flex');
}

async function initiatePayout() {
    const reference = document.getElementById('payoutReference').value.trim();
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/escrow/initiate-payout.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ escrow_id: escrowId, payout_reference: reference })
        });
        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');
        if (result.success) {
            closePayoutModal();
            setTimeout(() => location.reload(), 1500);
        }
    } catch (e) {
        showToast('Error processing request', 'error');
    }
}

async function completePayout() {
    if (!confirm('Mark payout as completed?')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/escrow/complete-payout.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ escrow_id: escrowId })
        });
        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');
        if (result.success) setTimeout(() => location.reload(), 1500);
    } catch (e) {
        showToast('Error processing request', 'error');
    }
}

// Dispute Modal
function openDisputeModal() {
    document.getElementById('disputeModal').classList.remove('hidden');
    document.getElementById('disputeModal').classList.add('flex');
}

function closeDisputeModal() {
    document.getElementById('disputeModal').classList.add('hidden');
    document.getElementById('disputeModal').classList.remove('flex');
}

async function createDispute() {
    const reason = document.getElementById('disputeReason').value.trim();
    if (!reason) {
        showToast('Please enter a reason', 'error');
        return;
    }
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/escrow/dispute.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ escrow_id: escrowId, reason })
        });
        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');
        if (result.success) {
            closeDisputeModal();
            setTimeout(() => location.reload(), 1500);
        }
    } catch (e) {
        showToast('Error processing request', 'error');
    }
}

// Resolve Dispute Modal
function openResolveDisputeModal(disputeId = null) {
    if (disputeId) document.getElementById('resolveDisputeId').value = disputeId;
    document.getElementById('resolveDisputeModal').classList.remove('hidden');
    document.getElementById('resolveDisputeModal').classList.add('flex');
}

function closeResolveDisputeModal() {
    document.getElementById('resolveDisputeModal').classList.add('hidden');
    document.getElementById('resolveDisputeModal').classList.remove('flex');
}

async function resolveDispute() {
    const disputeId = document.getElementById('resolveDisputeId').value;
    const resolution = document.getElementById('disputeResolution').value.trim();
    const outcome = document.getElementById('disputeOutcome').value;
    
    if (!resolution) {
        showToast('Please enter resolution details', 'error');
        return;
    }
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/escrow/resolve-dispute.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ escrow_id: escrowId, dispute_id: disputeId, resolution, outcome })
        });
        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');
        if (result.success) {
            closeResolveDisputeModal();
            setTimeout(() => location.reload(), 1500);
        }
    } catch (e) {
        showToast('Error processing request', 'error');
    }
}

// Refund Modal
function openRefundModal() {
    document.getElementById('refundModal').classList.remove('hidden');
    document.getElementById('refundModal').classList.add('flex');
}

function closeRefundModal() {
    document.getElementById('refundModal').classList.add('hidden');
    document.getElementById('refundModal').classList.remove('flex');
}

async function processRefund() {
    const reason = document.getElementById('refundReason').value.trim();
    
    if (!confirm('Are you sure you want to process this refund?')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/escrow/refund.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ escrow_id: escrowId, reason })
        });
        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');
        if (result.success) {
            closeRefundModal();
            setTimeout(() => location.reload(), 1500);
        }
    } catch (e) {
        showToast('Error processing request', 'error');
    }
}

// Cancel Escrow
async function cancelEscrow() {
    const reason = prompt('Reason for cancellation:');
    if (reason === null) return;
    
    if (!confirm('Cancel this escrow? This action cannot be undone.')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/escrow/cancel.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ escrow_id: escrowId, reason })
        });
        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');
        if (result.success) setTimeout(() => location.reload(), 1500);
    } catch (e) {
        showToast('Error processing request', 'error');
    }
}

// Verify Document
async function verifyDocument(documentId) {
    if (!confirm('Mark this document as verified?')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/escrow/verify-document.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ document_id: documentId })
        });
        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');
        if (result.success) setTimeout(() => location.reload(), 1500);
    } catch (e) {
        showToast('Error processing request', 'error');
    }
}

// Add Admin Note
async function addAdminNote() {
    const note = document.getElementById('adminNotes').value.trim();
    if (!note) {
        showToast('Please enter a note', 'error');
        return;
    }
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/escrow/add-note.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ escrow_id: escrowId, note })
        });
        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');
        if (result.success) {
            document.getElementById('adminNotes').value = '';
            setTimeout(() => location.reload(), 1500);
        }
    } catch (e) {
        showToast('Error processing request', 'error');
    }
}
</script>

<?php $layout->renderFooter(); ?>
