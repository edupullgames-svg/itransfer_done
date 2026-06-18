<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$paymentId = (int)($_GET['id'] ?? 0);

if ($paymentId === 0) {
    redirect('/admin/payments/index.php');
}

$payment = null;
try {
    $stmt = $pdo->prepare("
        SELECT p.*, u.name, u.email, u.phone, u.id as user_id
        FROM payments p 
        LEFT JOIN users u ON p.user_id = u.id 
        WHERE p.id = ?
    ");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();
} catch (Exception $e) {
    error_log("Payment detail error: " . $e->getMessage());
    redirect('/admin/payments/index.php');
}

if (!$payment) {
    redirect('/admin/payments/index.php');
}

// Get refund history
$refunds = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM payment_refunds 
        WHERE payment_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$paymentId]);
    $refunds = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Refund history error: " . $e->getMessage());
}

$auditLogs = [];
try {
    $stmt = $pdo->prepare("
        SELECT al.*, u.name as admin_name 
        FROM audit_logs al 
        LEFT JOIN users u ON al.user_id = u.id
        WHERE al.entity_type = 'payment' AND al.entity_id = ?
        ORDER BY al.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$paymentId]);
    $auditLogs = $stmt->fetchAll();
} catch (Exception $e) {
    // Table might not exist
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Payment Details')
       ->setPageDescription('Review and manage payment details')
       ->setSidebarActive('payments')
       ->addBreadcrumb('Payments', BASE_PATH . '/admin/payments/index.php')
       ->addBreadcrumb('Payment #' . $paymentId);

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Payment Overview -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <!-- Main Payment Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-6 pb-6 border-b border-gray-200">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900"><?= htmlspecialchars($payment['reference'] ?? 'N/A') ?></h1>
                        <p class="text-gray-600 mt-1">Payment ID: <?= $paymentId ?></p>
                    </div>
                    <span class="px-4 py-2 rounded-full text-lg font-bold
                        <?= $payment['status'] === 'approved' ? 'bg-green-100 text-green-800' : ($payment['status'] === 'rejected' ? 'bg-red-100 text-red-800' : ($payment['status'] === 'refunded' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800')) ?>">
                        <?= ucfirst($payment['status']) ?>
                    </span>
                </div>

                <!-- Payment Details -->
                <div class="space-y-6">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 mb-4">Payment Information</h2>
                        <div class="grid grid-cols-2 gap-6">
                            <div>
                                <p class="text-sm text-gray-600 font-semibold mb-1">Amount</p>
                                <p class="text-3xl font-bold text-gray-900">N$ <?= number_format($payment['amount'], 2) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600 font-semibold mb-1">Plan Type</p>
                                <!-- Show proper plan badge -->
                                <?php 
                                $planType = $payment['plan_type'] ?? 'standard';
                                $planColors = [
                                    'standard' => 'bg-blue-100 text-blue-700',
                                    'premium' => 'bg-amber-100 text-amber-700'
                                ];
                                ?>
                                <span class="inline-block px-3 py-1 rounded-full text-sm font-bold <?= $planColors[$planType] ?? 'bg-gray-100 text-gray-700' ?>">
                                    <?= ucfirst($planType) ?>
                                </span>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600 font-semibold mb-1">Created</p>
                                <p class="text-gray-900"><?= date('F j, Y g:i A', strtotime($payment['created_at'])) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600 font-semibold mb-1">Transaction ID</p>
                                <p class="text-gray-900 font-mono"><?= htmlspecialchars($payment['transaction_id'] ?? 'N/A') ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- User Information -->
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 mb-4">User Information</h2>
                        <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-gray-600 font-semibold">Name:</span>
                                <a href="<?= BASE_PATH ?>/admin/users/detail.php?id=<?= $payment['user_id'] ?>" class="text-red-600 hover:text-red-700 font-semibold">
                                    <?= htmlspecialchars($payment['name'] ?? 'Unknown') ?>
                                </a>
                            </div>
                            <div class="flex items-center justify-between border-t border-gray-200 pt-3">
                                <span class="text-gray-600 font-semibold">Email:</span>
                                <span class="text-gray-900"><?= htmlspecialchars($payment['email'] ?? '') ?></span>
                            </div>
                            <div class="flex items-center justify-between border-t border-gray-200 pt-3">
                                <span class="text-gray-600 font-semibold">Phone:</span>
                                <span class="text-gray-900"><?= htmlspecialchars($payment['phone'] ?? '') ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Details -->
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 mb-4">Additional Details</h2>
                        <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                            <div>
                                <p class="text-sm text-gray-600 font-semibold mb-1">Description</p>
                                <p class="text-gray-900"><?= htmlspecialchars($payment['description'] ?? 'No description provided') ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600 font-semibold mb-1">Notes</p>
                                <p class="text-gray-900 whitespace-pre-line"><?= htmlspecialchars($payment['admin_notes'] ?? 'No notes') ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Proof of Payment Section -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i data-lucide="file-image" class="w-5 h-5 text-gray-600"></i>
                    Proof of Payment (POP)
                </h2>
                
                <?php 
                $popUrl = $payment['proof_of_payment'] ?? $payment['proof_url'] ?? $payment['proof_filepath'] ?? '';
                if (!empty($popUrl) && $popUrl !== 'whatsapp_pending'):
                    // Fix relative URLs
                    if (!str_starts_with($popUrl, '/') && !str_starts_with($popUrl, 'http')) {
                        $popUrl = '/' . $popUrl;
                    }
                ?>
                <div class="space-y-4">
                    <div class="bg-gray-100 rounded-xl p-4 flex items-center justify-center min-h-[300px]">
                        <?php 
                        $ext = strtolower(pathinfo($popUrl, PATHINFO_EXTENSION));
                        
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])): 
                        ?>
                        <img src="<?= htmlspecialchars($popUrl) ?>" alt="Proof of Payment" 
                             class="max-w-full max-h-[400px] rounded-lg shadow-lg cursor-pointer hover:opacity-90 transition-opacity"
                             onclick="openImageViewer('<?= htmlspecialchars($popUrl) ?>')">
                        <?php elseif ($ext === 'pdf'): ?>
                        <iframe src="<?= htmlspecialchars($popUrl) ?>" class="w-full h-[400px] rounded-lg" frameborder="0"></iframe>
                        <?php else: ?>
                        <div class="text-center p-8">
                            <i data-lucide="file" class="w-16 h-16 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-600 mb-4">File preview not available</p>
                            <p class="text-sm text-gray-400 mt-1">The user has not uploaded any payment proof</p>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500">
                            File: <?= basename($popUrl) ?>
                        </span>
                        <div class="flex gap-2">
                            <a href="<?= htmlspecialchars($popUrl) ?>" target="_blank" 
                               class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors flex items-center gap-2">
                                <i data-lucide="external-link" class="w-4 h-4"></i> Open
                            </a>
                            <a href="<?= htmlspecialchars($popUrl) ?>" download 
                               class="px-4 py-2 bg-gray-600 text-white font-semibold rounded-lg hover:bg-gray-700 transition-colors flex items-center gap-2">
                                <i data-lucide="download" class="w-4 h-4"></i> Download
                            </a>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="text-center py-12 bg-gray-50 rounded-xl">
                    <i data-lucide="image-off" class="w-16 h-16 text-gray-300 mx-auto mb-4"></i>
                    <p class="text-gray-500 font-medium">No proof of payment uploaded</p>
                    <p class="text-sm text-gray-400 mt-1">The user has not uploaded any payment proof</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar Actions -->
        <div class="space-y-6">
            <!-- Quick Actions -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Actions</h2>
                <div class="space-y-2">
                    <?php if ($payment['status'] === 'pending'): ?>
                    <button onclick="approvePayment(<?= $paymentId ?>)" class="w-full px-4 py-3 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="check-circle" class="w-5 h-5"></i> Approve Payment
                    </button>
                    <button onclick="openRejectModal()" class="w-full px-4 py-3 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="x-circle" class="w-5 h-5"></i> Reject Payment
                    </button>
                    <button onclick="requestClarification(<?= $paymentId ?>)" class="w-full px-4 py-3 bg-orange-600 text-white font-semibold rounded-lg hover:bg-orange-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="message-circle" class="w-5 h-5"></i> Request Clarification
                    </button>
                    <button onclick="flagForReview(<?= $paymentId ?>)" class="w-full px-4 py-3 bg-purple-600 text-white font-semibold rounded-lg hover:bg-purple-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="flag" class="w-5 h-5"></i> Flag for Senior Review
                    </button>
                    <?php endif; ?>
                    
                    <?php if ($payment['status'] === 'approved'): ?>
                    <button onclick="openRefundModal()" class="w-full px-4 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="undo-2" class="w-5 h-5"></i> Process Refund
                    </button>
                    <?php endif; ?>

                    <hr class="my-4">
                    
                    <button onclick="addAdminNote(<?= $paymentId ?>)" class="w-full px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="sticky-note" class="w-4 h-4"></i> Add Note
                    </button>

                    <a href="<?= BASE_PATH ?>/admin/users/detail.php?id=<?= $payment['user_id'] ?>" class="block w-full px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors text-center">
                        View User Profile
                    </a>

                    <a href="<?= BASE_PATH ?>/admin/payments/index.php" class="block w-full px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors text-center">
                        Back to List
                    </a>
                </div>
            </div>

            <!-- Payment Timeline -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Timeline</h2>
                <div class="space-y-4">
                    <div class="flex gap-3">
                        <div class="flex flex-col items-center">
                            <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                            <div class="w-0.5 h-full bg-gray-200"></div>
                        </div>
                        <div class="pb-4">
                            <p class="font-semibold text-gray-900 text-sm">Payment Created</p>
                            <p class="text-xs text-gray-500"><?= date('M j, Y g:i A', strtotime($payment['created_at'])) ?></p>
                        </div>
                    </div>
                    
                    <?php if ($payment['status'] !== 'pending'): ?>
                    <div class="flex gap-3">
                        <div class="flex flex-col items-center">
                            <div class="w-3 h-3 <?= $payment['status'] === 'approved' ? 'bg-green-500' : ($payment['status'] === 'rejected' ? 'bg-red-500' : 'bg-blue-500') ?> rounded-full"></div>
                            <div class="w-0.5 h-full bg-gray-200"></div>
                        </div>
                        <div class="pb-4">
                            <p class="font-semibold text-gray-900 text-sm">Payment <?= ucfirst($payment['status']) ?></p>
                            <p class="text-xs text-gray-500"><?= $payment['updated_at'] ? date('M j, Y g:i A', strtotime($payment['updated_at'])) : 'N/A' ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php foreach ($auditLogs as $log): ?>
                    <div class="flex gap-3">
                        <div class="flex flex-col items-center">
                            <div class="w-3 h-3 bg-gray-300 rounded-full"></div>
                            <div class="w-0.5 h-full bg-gray-200"></div>
                        </div>
                        <div class="pb-4">
                            <p class="font-semibold text-gray-900 text-sm"><?= ucfirst(str_replace('_', ' ', $log['action'])) ?></p>
                            <p class="text-xs text-gray-500"><?= date('M j, Y g:i A', strtotime($log['created_at'])) ?></p>
                            <p class="text-xs text-gray-400">by <?= htmlspecialchars($log['admin_name'] ?? 'System') ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Refund History -->
    <?php if (!empty($refunds)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4">Refund History</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-200">
                    <tr>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Refund ID</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Amount</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Reason</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Status</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($refunds as $refund): ?>
                    <tr class="border-b border-gray-100">
                        <td class="py-3 px-4 font-semibold">#<?= $refund['id'] ?></td>
                        <td class="py-3 px-4 font-bold">N$ <?= number_format($refund['refund_amount'], 2) ?></td>
                        <td class="py-3 px-4"><?= htmlspecialchars($refund['reason'] ?? 'N/A') ?></td>
                        <td class="py-3 px-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                <?= ucfirst($refund['status'] ?? 'processed') ?>
                            </span>
                        </td>
                        <td class="py-3 px-4"><?= date('M j, Y', strtotime($refund['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Rejection Modal -->
<div id="reject-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden items-center justify-center z-50" onclick="if(event.target === this) closeRejectModal()">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full mx-4">
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                        <i data-lucide="x-circle" class="w-6 h-6 text-red-600"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Reject Payment</h3>
                        <p class="text-sm text-gray-600">Payment #<?= $paymentId ?></p>
                    </div>
                </div>
                <button onclick="closeRejectModal()" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                    <i data-lucide="x" class="w-5 h-5 text-gray-600"></i>
                </button>
            </div>
        </div>
        
        <form id="reject-form" class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Rejection Reason</label>
                <select id="reject-reason" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                    <option value="">Select a reason...</option>
                    <option value="Invalid proof of payment">Invalid proof of payment</option>
                    <option value="Payment proof does not match amount">Payment proof does not match amount</option>
                    <option value="Duplicate payment">Duplicate payment</option>
                    <option value="Incomplete payment information">Incomplete payment information</option>
                    <option value="Payment not received">Payment not received</option>
                    <option value="Wrong account details">Wrong account details</option>
                    <option value="Fraudulent transaction">Fraudulent transaction</option>
                    <option value="custom">Other (custom reason)</option>
                </select>
            </div>
            
            <div id="custom-reason-container" class="hidden">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Custom Reason</label>
                <textarea id="reject-custom-reason" rows="3" 
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent"
                          placeholder="Enter custom rejection reason..."></textarea>
            </div>
            
            <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                <div class="flex items-start gap-3">
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5"></i>
                    <div class="text-sm text-red-800">
                        <p class="font-semibold mb-1">User will be notified</p>
                        <p>An email will be sent to the user with the rejection reason. This action cannot be undone.</p>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center gap-2">
                <input type="checkbox" id="reject-send-email" checked class="w-4 h-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                <label for="reject-send-email" class="text-sm text-gray-700">Send email notification to user</label>
            </div>
            
            <div class="flex gap-3 pt-4">
                <button type="button" onclick="closeRejectModal()"
                        class="flex-1 px-6 py-3 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                    Cancel
                </button>
                <button type="submit"
                        class="flex-1 px-6 py-3 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                    <i data-lucide="x-circle" class="w-5 h-5"></i>
                    Reject Payment
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Refund Modal -->
<div id="refund-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden items-center justify-center z-50" onclick="if(event.target === this) closeRefundModal()">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full mx-4">
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <i data-lucide="rotate-ccw" class="w-6 h-6 text-blue-600"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Process Refund</h3>
                        <p class="text-sm text-gray-600">Payment #<?= $paymentId ?> - N$ <?= number_format($payment['amount'], 2) ?></p>
                    </div>
                </div>
                <button onclick="closeRefundModal()" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                    <i data-lucide="x" class="w-5 h-5 text-gray-600"></i>
                </button>
            </div>
        </div>
        
        <form id="refund-form" class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">Refund Type</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="relative flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:border-blue-500 transition-colors">
                        <input type="radio" name="refund-type" value="full" checked onchange="updateRefundAmount(this.value)"
                               class="w-4 h-4 text-blue-600 focus:ring-blue-500">
                        <div class="ml-3">
                            <p class="text-sm font-semibold text-gray-900">Full Refund</p>
                            <p class="text-xs text-gray-500">N$ <?= number_format($payment['amount'], 2) ?></p>
                        </div>
                    </label>
                    <label class="relative flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:border-blue-500 transition-colors">
                        <input type="radio" name="refund-type" value="partial" onchange="updateRefundAmount(this.value)"
                               class="w-4 h-4 text-blue-600 focus:ring-blue-500">
                        <div class="ml-3">
                            <p class="text-sm font-semibold text-gray-900">Partial Refund</p>
                            <p class="text-xs text-gray-500">Custom amount</p>
                        </div>
                    </label>
                </div>
            </div>
            
            <div id="refund-amount-container">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Refund Amount (N$)</label>
                <input type="number" id="refund-amount" step="0.01" min="0.01" max="<?= $payment['amount'] ?>" 
                       value="<?= $payment['amount'] ?>" readonly
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent font-bold text-lg">
                <p class="text-xs text-gray-500 mt-1">Original payment: N$ <?= number_format($payment['amount'], 2) ?></p>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Refund Reason</label>
                <select id="refund-reason" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">Select a reason...</option>
                    <option value="Duplicate payment">Duplicate payment</option>
                    <option value="Service not rendered">Service not rendered</option>
                    <option value="Customer request">Customer request</option>
                    <option value="Account cancellation">Account cancellation</option>
                    <option value="Technical error">Technical error</option>
                    <option value="Overcharged">Overcharged</option>
                    <option value="custom">Other (custom reason)</option>
                </select>
            </div>
            
            <div id="custom-refund-reason-container" class="hidden">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Custom Reason</label>
                <textarea id="refund-custom-reason" rows="2"
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                          placeholder="Enter custom refund reason..."></textarea>
            </div>
            
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <div class="flex items-start gap-3">
                    <i data-lucide="info" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                    <div class="text-sm text-blue-800">
                        <p class="font-semibold mb-1">Refund Summary</p>
                        <p id="refund-summary">A full refund of N$ <?= number_format($payment['amount'], 2) ?> will be processed.</p>
                    </div>
                </div>
            </div>
            
            <div class="flex gap-3 pt-4">
                <button type="button" onclick="closeRefundModal()"
                        class="flex-1 px-6 py-3 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                    Cancel
                </button>
                <button type="submit"
                        class="flex-1 px-6 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center gap-2">
                    <i data-lucide="rotate-ccw" class="w-5 h-5"></i>
                    Process Refund
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Enhanced Image Viewer Modal -->
<div id="image-viewer" class="fixed inset-0 bg-black/95 hidden items-center justify-center z-50">
    <div class="relative w-full h-full flex items-center justify-center p-4">
        <!-- Controls Bar -->
        <div class="absolute top-4 right-4 flex items-center gap-2">
            <button onclick="zoomIn()" class="p-3 bg-white/10 hover:bg-white/20 text-white rounded-lg transition-colors backdrop-blur-sm" title="Zoom In">
                <i data-lucide="zoom-in" class="w-5 h-5"></i>
            </button>
            <button onclick="zoomOut()" class="p-3 bg-white/10 hover:bg-white/20 text-white rounded-lg transition-colors backdrop-blur-sm" title="Zoom Out">
                <i data-lucide="zoom-out" class="w-5 h-5"></i>
            </button>
            <button onclick="rotateImage()" class="p-3 bg-white/10 hover:bg-white/20 text-white rounded-lg transition-colors backdrop-blur-sm" title="Rotate">
                <i data-lucide="rotate-cw" class="w-5 h-5"></i>
            </button>
            <button onclick="downloadImage()" class="p-3 bg-white/10 hover:bg-white/20 text-white rounded-lg transition-colors backdrop-blur-sm" title="Download">
                <i data-lucide="download" class="w-5 h-5"></i>
            </button>
            <button onclick="closeImageViewer()" class="p-3 bg-white/10 hover:bg-white/20 text-white rounded-lg transition-colors backdrop-blur-sm" title="Close">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        
        <!-- Zoom Level Indicator -->
        <div class="absolute top-4 left-4 px-4 py-2 bg-white/10 text-white text-sm font-semibold rounded-lg backdrop-blur-sm">
            <span id="zoom-level">100%</span>
        </div>
        
        <!-- Image Container -->
        <div id="image-container" class="overflow-hidden max-w-full max-h-full cursor-move">
            <img id="viewer-image" src="/placeholder.svg" alt="Full size" class="transition-transform duration-200" style="transform-origin: center center;">
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const PAYMENT_AMOUNT = <?= $payment['amount'] ?>;

function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 text-white font-medium ${type === 'success' ? 'bg-green-600' : type === 'error' ? 'bg-red-600' : 'bg-blue-600'}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 4000);
}

function openRejectModal() {
    document.getElementById('reject-modal').classList.remove('hidden');
    document.getElementById('reject-modal').classList.add('flex');
    
    // Reset form
    document.getElementById('reject-reason').value = '';
    document.getElementById('reject-custom-reason').value = '';
    document.getElementById('custom-reason-container').classList.add('hidden');
    document.getElementById('reject-send-email').checked = true;
}

function closeRejectModal() {
    document.getElementById('reject-modal').classList.add('hidden');
    document.getElementById('reject-modal').classList.remove('flex');
}

// Handle rejection form submission
document.getElementById('reject-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const reasonSelect = document.getElementById('reject-reason');
    let reason = reasonSelect.value;
    
    if (reason === 'custom') {
        reason = document.getElementById('reject-custom-reason').value.trim();
    }
    
    if (!reason) {
        showToast('Please select or enter a rejection reason', 'error');
        return;
    }
    
    const sendEmail = document.getElementById('reject-send-email').checked;
    
    fetch(`${BASE_PATH}/api/admin/payments/reject.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            payment_id: <?= $paymentId ?>, 
            reason: reason,
            send_email: sendEmail
        })
    })
    .then(r => r.json())
    .then(d => {
        showToast(d.message, d.success ? 'success' : 'error');
        if (d.success) {
            closeRejectModal();
            setTimeout(() => location.reload(), 1500);
        }
    })
    .catch(e => showToast('Error rejecting payment', 'error'));
});

// Show/hide custom reason field
document.getElementById('reject-reason').addEventListener('change', function() {
    const customContainer = document.getElementById('custom-reason-container');
    if (this.value === 'custom') {
        customContainer.classList.remove('hidden');
    } else {
        customContainer.classList.add('hidden');
    }
});

function openRefundModal() {
    document.getElementById('refund-modal').classList.remove('hidden');
    document.getElementById('refund-modal').classList.add('flex');
    
    // Reset form
    document.querySelector('input[name="refund-type"][value="full"]').checked = true;
    document.getElementById('refund-amount').value = PAYMENT_AMOUNT;
    document.getElementById('refund-amount').readOnly = true;
    document.getElementById('refund-reason').value = '';
    document.getElementById('refund-custom-reason').value = '';
    document.getElementById('custom-refund-reason-container').classList.add('hidden');
}

function closeRefundModal() {
    document.getElementById('refund-modal').classList.add('hidden');
    document.getElementById('refund-modal').classList.remove('flex');
}

function updateRefundAmount(type) {
    const amountInput = document.getElementById('refund-amount');
    const summary = document.getElementById('refund-summary');
    
    if (type === 'full') {
        amountInput.value = PAYMENT_AMOUNT;
        amountInput.readOnly = true;
        summary.textContent = `A full refund of N$ ${PAYMENT_AMOUNT.toFixed(2)} will be processed.`;
    } else {
        amountInput.readOnly = false;
        amountInput.focus();
        summary.textContent = `A partial refund will be processed. Enter the amount below.`;
    }
}

// Handle refund form submission
document.getElementById('refund-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const amount = parseFloat(document.getElementById('refund-amount').value);
    
    if (amount <= 0 || amount > PAYMENT_AMOUNT) {
        showToast('Invalid refund amount', 'error');
        return;
    }
    
    const reasonSelect = document.getElementById('refund-reason');
    let reason = reasonSelect.value;
    
    if (reason === 'custom') {
        reason = document.getElementById('refund-custom-reason').value.trim();
    }
    
    if (!reason) {
        showToast('Please select or enter a refund reason', 'error');
        return;
    }
    
    console.log('[v0] Refund request payload:', { 
        payment_id: <?= $paymentId ?>, 
        refund_amount: amount,
        reason: reason
    });
    
    // Show loading state
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i data-lucide="loader" class="w-5 h-5 animate-spin"></i> Processing...';
    lucide.createIcons();
    
    fetch(`${BASE_PATH}/api/admin/payments/refund.php`, {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ 
            payment_id: <?= $paymentId ?>, 
            refund_amount: amount,
            reason: reason
        })
    })
    .then(response => {
        console.log('[v0] Response status:', response.status);
        console.log('[v0] Response headers:', response.headers);
        
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            return response.text().then(text => {
                console.error('[v0] Non-JSON response:', text);
                throw new Error('Server returned non-JSON response: ' + text.substring(0, 200));
            });
        }
        
        return response.json();
    })
    .then(data => {
        console.log('[v0] Refund response:', data);
        
        if (data.success) {
            showToast(data.message || 'Refund processed successfully', 'success');
            closeRefundModal();
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('Refund failed: ' + (data.message || 'Unknown error'), 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
            lucide.createIcons();
        }
    })
    .catch(error => {
        console.error('[v0] Refund error:', error);
        
        // Show detailed error message
        const errorMessage = error.message || error.toString() || 'Unknown error occurred';
        showToast('Refund Error: ' + errorMessage, 'error');
        
        // Also log to console for debugging
        console.error('[v0] Full error details:', {
            error: error,
            stack: error.stack,
            payment_id: <?= $paymentId ?>,
            amount: amount,
            reason: reason
        });
        
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
        lucide.createIcons();
    });
});

// Show/hide custom refund reason field
document.getElementById('refund-reason').addEventListener('change', function() {
    const customContainer = document.getElementById('custom-refund-reason-container');
    if (this.value === 'custom') {
        customContainer.classList.remove('hidden');
    } else {
        customContainer.classList.add('hidden');
    }
});

let currentZoom = 1;
let currentRotation = 0;
let isDragging = false;
let startX, startY, translateX = 0, translateY = 0;

function openImageViewer(url) {
    const modal = document.getElementById('image-viewer');
    const image = document.getElementById('viewer-image');
    
    image.src = url;
    currentZoom = 1;
    currentRotation = 0;
    translateX = 0;
    translateY = 0;
    updateImageTransform();
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeImageViewer() {
    document.getElementById('image-viewer').classList.add('hidden');
    document.getElementById('image-viewer').classList.remove('flex');
}

function zoomIn() {
    currentZoom = Math.min(currentZoom + 0.25, 5);
    updateImageTransform();
}

function zoomOut() {
    currentZoom = Math.max(currentZoom - 0.25, 0.5);
    updateImageTransform();
}

function rotateImage() {
    currentRotation = (currentRotation + 90) % 360;
    updateImageTransform();
}

function updateImageTransform() {
    const image = document.getElementById('viewer-image');
    image.style.transform = `scale(${currentZoom}) rotate(${currentRotation}deg) translate(${translateX}px, ${translateY}px)`;
    document.getElementById('zoom-level').textContent = `${Math.round(currentZoom * 100)}%`;
}

function downloadImage() {
    const image = document.getElementById('viewer-image');
    const link = document.createElement('a');
    link.href = image.src;
    link.download = 'proof-of-payment-<?= $paymentId ?>.jpg';
    link.click();
}

// Image dragging for panning
const imageContainer = document.getElementById('image-container');
const viewerImage = document.getElementById('viewer-image');

viewerImage.addEventListener('mousedown', (e) => {
    if (currentZoom > 1) {
        isDragging = true;
        startX = e.clientX - translateX;
        startY = e.clientY - translateY;
        viewerImage.style.cursor = 'grabbing';
    }
});

document.addEventListener('mousemove', (e) => {
    if (isDragging) {
        translateX = e.clientX - startX;
        translateY = e.clientY - startY;
        updateImageTransform();
    }
});

document.addEventListener('mouseup', () => {
    isDragging = false;
    viewerImage.style.cursor = 'move';
});

// Initialize Lucide icons
document.addEventListener('DOMContentLoaded', () => {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});

async function approvePayment(paymentId) {
    if (!confirm('Are you sure you want to approve this payment?')) {
        return;
    }
    
    console.log('[v0] Starting payment approval for ID:', paymentId);
    
    try {
        const url = '<?= BASE_PATH ?>/api/admin/payments/approve.php';
        console.log('[v0] Calling API:', url);
        
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                payment_id: paymentId
            })
        });
        
        console.log('[v0] Response status:', response.status);
        console.log('[v0] Response headers:', response.headers);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        console.log('[v0] API result:', result);
        
        if (result.success) {
            showToast('Payment approved successfully! ' + (result.message || ''), 'success');
            console.log('[v0] Approval successful, reloading page...');
            setTimeout(() => window.location.reload(), 1500);
        } else {
            const errorMsg = result.message || 'Failed to approve payment';
            const errorCode = result.error_code || 'UNKNOWN';
            console.error('[v0] Approval failed:', errorCode, errorMsg);
            showToast('Error: ' + errorMsg + ' (Code: ' + errorCode + ')', 'error');
        }
    } catch (error) {
        console.error('[v0] Approve payment exception:', error);
        showToast('Network error: ' + error.message + '. Check console for details.', 'error');
    }
}

function requestClarification(paymentId) {
    fetch(`${BASE_PATH}/api/admin/payments/request_clarification.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ payment_id: paymentId })
    })
    .then(r => r.json())
    .then(d => {
        showToast(d.message, d.success ? 'success' : 'error');
        if (d.success) {
            setTimeout(() => location.reload(), 1500);
        }
    })
    .catch(e => showToast('Error requesting clarification', 'error'));
}

function flagForReview(paymentId) {
    fetch(`${BASE_PATH}/api/admin/payments/flag_for_review.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ payment_id: paymentId })
    })
    .then(r => r.json())
    .then(d => {
        showToast(d.message, d.success ? 'success' : 'error');
        if (d.success) {
            setTimeout(() => location.reload(), 1500);
        }
    })
    .catch(e => showToast('Error flagging for review', 'error'));
}
</script>

<?php $layout->renderFooter(); ?>
