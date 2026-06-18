<?php
/**
 * User Payments History Page
 * Shows all payment submissions and their status
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();

$user = getCurrentUser();
$userId = $user['id'];

// Get user's payments
$stmt = $pdo->prepare("
    SELECT p.*, 
           CASE 
               WHEN p.status = 'approved' THEN 'Approved'
               WHEN p.status = 'rejected' THEN 'Rejected'
               ELSE 'Pending Verification'
           END as status_label
    FROM payments p
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$userId]);
$payments = $stmt->fetchAll();

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-12">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>

            <div class="flex-1">
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                    <!-- Header -->
                    <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-6 text-white">
                        <h1 class="text-2xl font-bold">Payment History</h1>
                        <p class="text-blue-100 text-sm mt-1">Track your subscription payments</p>
                    </div>

                    <div class="p-6">
                        <?php if (empty($payments)): ?>
                        <!-- Empty State -->
                        <div class="text-center py-12">
                            <div class="bg-gray-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i data-lucide="credit-card" class="w-8 h-8 text-gray-400"></i>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">No payments yet</h3>
                            <p class="text-gray-500 mb-6">You haven't made any subscription payments.</p>
                            <a href="<?= BASE_PATH ?>/dashboard/subscription" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                                <i data-lucide="zap" class="w-4 h-4 mr-2"></i>
                                View Plans
                            </a>
                        </div>
                        <?php else: ?>
                        <!-- Payments List -->
                        <div class="space-y-4">
                            <?php foreach ($payments as $payment): ?>
                            <div class="border border-gray-200 rounded-xl p-4 hover:border-gray-300 transition">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-start gap-4">
                                        <!-- Icon -->
                                        <div class="<?= $payment['status'] === 'approved' ? 'bg-green-100' : ($payment['status'] === 'rejected' ? 'bg-red-100' : 'bg-yellow-100') ?> p-3 rounded-lg">
                                            <?php if ($payment['status'] === 'approved'): ?>
                                            <i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>
                                            <?php elseif ($payment['status'] === 'rejected'): ?>
                                            <i data-lucide="x-circle" class="w-5 h-5 text-red-600"></i>
                                            <?php else: ?>
                                            <i data-lucide="clock" class="w-5 h-5 text-yellow-600"></i>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Details -->
                                        <div>
                                            <h4 class="font-bold text-gray-900 capitalize"><?= htmlspecialchars($payment['plan_type'] ?? 'Subscription') ?> Plan</h4>
                                            <p class="text-sm text-gray-500 mt-1">
                                                <?= $payment['payment_method'] ?? 'Bank Transfer' ?>
                                                <?php if ($payment['reference']): ?>
                                                &bull; Ref: <span class="font-mono"><?= htmlspecialchars($payment['reference']) ?></span>
                                                <?php endif; ?>
                                            </p>
                                            <p class="text-xs text-gray-400 mt-1">
                                                Submitted: <?= date('M d, Y H:i', strtotime($payment['created_at'])) ?>
                                            </p>
                                            
                                            <?php if ($payment['status'] === 'rejected' && $payment['admin_notes']): ?>
                                            <div class="mt-2 p-2 bg-red-50 border border-red-200 rounded-lg">
                                                <p class="text-xs text-red-700">
                                                    <strong>Reason:</strong> <?= htmlspecialchars($payment['admin_notes']) ?>
                                                </p>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Right Side -->
                                    <div class="text-right">
                                        <p class="text-lg font-bold text-gray-900">N$<?= number_format($payment['amount'] ?? 0) ?></p>
                                        <span class="inline-block mt-1 px-2 py-0.5 text-xs font-semibold rounded-full <?= $payment['status'] === 'approved' ? 'bg-green-100 text-green-700' : ($payment['status'] === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700') ?>">
                                            <?= $payment['status_label'] ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>
