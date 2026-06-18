<?php
?>

<?php
/**
 * Escrow Detail Page - Complete Implementation
 * Shows details of a specific escrow offer with full action capabilities
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';
require_once __DIR__ . '/../../includes/EscrowStatusHelper.php';

requireLogin();

$user = getCurrentUser();
$userId = $user['id'];

// Check premium access
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$isPremium = PlanHelper::isPremium($userPlan);
if (!$isPremium) {
    header('Location: ' . BASE_PATH . '/dashboard/subscription?upgrade=premium');
    exit;
}

$theme = DashboardTheme::getTheme(true, false);

// Get escrow ID from query string
$escrowId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$escrowId) {
    header('Location: ' . BASE_PATH . '/dashboard/escrow');
    exit;
}

// Fetch escrow details with all related data
$escrow = null;
try {
    $stmt = $pdo->prepare("
        SELECT e.*, 
               payer.name as payer_name, payer.email as payer_email, payer.avatar as payer_avatar, payer.phone as payer_phone,
               payee.name as payee_name, payee.email as payee_email, payee.avatar as payee_avatar, payee.phone as payee_phone,
               tr.current_region as from_region, tr.current_circuit as from_circuit,
               tr.desired_region as to_region, tr.desired_circuit as to_circuit
        FROM escrow_offers e
        LEFT JOIN users payer ON e.payer_id = payer.id
        LEFT JOIN users payee ON e.payee_id = payee.id
        LEFT JOIN transfer_requests tr ON e.transfer_request_id = tr.id
        WHERE e.id = ? AND (e.payer_id = ? OR e.payee_id = ?)
    ");
    $stmt->execute([$escrowId, $userId, $userId]);
    $escrow = $stmt->fetch();
} catch (Exception $e) {
    error_log("Escrow detail fetch error: " . $e->getMessage());
}

if (!$escrow) {
    header('Location: ' . BASE_PATH . '/dashboard/escrow');
    exit;
}

$isPayee = $escrow['payee_id'] == $userId;
$isPayer = $escrow['payer_id'] == $userId;
$status = $escrow['status'];

// ... existing code for bank details and documents ...

// Get platform bank details
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM escrow_settings");
    $settings = [];
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    $settings = [];
}

$bankDetails = [
    'account_holder' => $settings['bank_account_holder'] ?? 'POPYA ASSISTANCE FOUNDATION',
    'bank_name' => $settings['bank_name'] ?? 'Bank Windhoek',
    'account_number' => $settings['bank_account_number'] ?? 'CHK-8045950486',
    'branch' => $settings['bank_branch_code'] ?? '483-373',
    'swift' => $settings['bank_swift_code'] ?? 'BWLINANX',
    'account_type' => $settings['bank_account_type'] ?? 'Business Cheque Account'
];

// Get uploaded documents
$documents = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM escrow_documents 
        WHERE escrow_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$escrowId]);
    $documents = $stmt->fetchAll();
} catch (Exception $e) {
    // Table might not exist yet
}

// Also check transfer_documents
$transferDocs = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM transfer_documents 
        WHERE offer_id = ? 
        ORDER BY uploaded_at DESC
    ");
    $stmt->execute([$escrowId]);
    $transferDocs = $stmt->fetchAll();
} catch (Exception $e) {
    // Table might not exist
}

// Get status info
$statusInfo = EscrowStatusHelper::getStatusInfo($status);
$reference = $escrow['offer_reference'] ?? 'ESC-' . str_pad($escrow['id'], 6, '0', STR_PAD_LEFT);

// Calculate progress step
$progressStep = match($status) {
    'sent' => 1,
    'rejected', 'cancelled', 'expired' => 0,
    'accepted', 'awaiting_payment' => 2,
    'payment_uploaded' => 3,
    'payment_verified', 'payment_confirmed' => 4,
    'documents_pending' => 5,
    'documents_uploaded' => 6,
    'transfer_complete' => 7,
    'payout_initiated' => 8,
    'completed' => 9,
    default => 1
};

require __DIR__ . '/../partials/header.php';
?>

<!-- Added pb-28 for mobile nav spacing -->
<div class="min-h-screen bg-slate-900 pb-28 md:pb-8">
    <!-- Header with back button -->
    <div class="bg-gradient-to-r from-slate-800 to-slate-900 border-b border-slate-700">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4">
            <div class="flex items-center gap-4">
                <a href="<?= BASE_PATH ?>/dashboard/escrow" class="p-2 hover:bg-slate-700 rounded-lg transition">
                    <i data-lucide="arrow-left" class="w-5 h-5 text-slate-400"></i>
                </a>
                <div class="flex-1">
                    <h1 class="text-xl font-bold text-white"><?= htmlspecialchars($reference) ?></h1>
                    <p class="text-sm text-slate-400">
                        <?= $isPayer ? 'You are paying' : 'You are receiving' ?>
                    </p>
                </div>
                <span class="px-4 py-2 text-sm font-bold rounded-full <?= $statusInfo['bg_class'] ?? 'bg-slate-700' ?> <?= $statusInfo['text_class'] ?? 'text-slate-300' ?>">
                    <?= strtoupper($statusInfo['label'] ?? $status) ?>
                </span>
            </div>
        </div>
    </div>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        
        <!-- Progress Tracker (only show for active escrows) -->
        <?php if (!in_array($status, ['rejected', 'cancelled', 'expired'])): ?>
        <div class="bg-slate-800/50 rounded-2xl border border-slate-700 p-6">
            <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-4">Progress</h3>
            <div class="relative">
                <div class="flex items-center justify-between">
                    <?php 
                    $displaySteps = [1, 3, 4, 7, 9]; // Key milestone steps
                    $stepLabels = [1 => 'Sent', 3 => 'Payment', 4 => 'Verified', 7 => 'Transfer', 9 => 'Complete'];
                    foreach ($displaySteps as $i => $step): 
                        $isActive = $progressStep >= $step;
                        $isCurrent = $progressStep == $step || ($i < count($displaySteps) - 1 && $progressStep > $step && $progressStep < $displaySteps[$i + 1]);
                    ?>
                    <div class="flex flex-col items-center <?= $i < count($displaySteps) - 1 ? 'flex-1' : '' ?>">
                        <div class="relative z-10">
                            <div class="w-10 h-10 rounded-full <?= $isActive ? 'bg-amber-500' : 'bg-slate-700' ?> flex items-center justify-center <?= $isCurrent ? 'ring-4 ring-amber-500/30' : '' ?>">
                                <?php if ($isActive && $progressStep > $step): ?>
                                <i data-lucide="check" class="w-5 h-5 text-white"></i>
                                <?php else: ?>
                                <span class="text-sm font-bold <?= $isActive ? 'text-white' : 'text-slate-500' ?>"><?= $i + 1 ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="text-xs mt-2 <?= $isActive ? 'text-amber-400' : 'text-slate-500' ?> text-center">
                            <?= $stepLabels[$step] ?>
                        </span>
                    </div>
                    <?php if ($i < count($displaySteps) - 1): ?>
                    <div class="flex-1 h-0.5 <?= $progressStep > $step ? 'bg-amber-500' : 'bg-slate-700' ?> mx-2 mt-[-20px]"></div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Amount Card -->
                <div class="bg-gradient-to-br from-amber-500/20 to-amber-600/10 rounded-2xl border border-amber-500/30 p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <p class="text-amber-400 text-sm font-medium mb-1">Escrow Amount</p>
                            <p class="text-3xl font-bold text-white">N$ <?= number_format($escrow['amount'], 2) ?></p>
                        </div>
                        <div>
                            <p class="text-slate-400 text-sm font-medium mb-1">Platform Fee</p>
                            <p class="text-xl font-bold text-white">N$ <?= number_format($escrow['platform_fee'] ?? 0, 2) ?></p>
                        </div>
                        <div>
                            <p class="text-green-400 text-sm font-medium mb-1">Net Amount (Payee Receives)</p>
                            <p class="text-xl font-bold text-green-400">N$ <?= number_format($escrow['net_amount'] ?? ($escrow['amount'] - ($escrow['platform_fee'] ?? 0)), 2) ?></p>
                        </div>
                    </div>
                    <p class="text-slate-400 text-sm mt-4">Reference: <span class="font-mono text-white"><?= htmlspecialchars($reference) ?></span></p>
                </div>

                <!-- Parties -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-slate-800/50 rounded-2xl border border-slate-700 p-5">
                        <div class="flex items-center gap-2 mb-4">
                            <i data-lucide="send" class="w-4 h-4 text-blue-400"></i>
                            <span class="text-xs text-slate-400 uppercase tracking-wider font-bold">Payer (Sender)</span>
                            <?php if ($isPayer): ?>
                            <span class="ml-auto px-2 py-0.5 bg-blue-500/20 text-blue-400 text-xs font-bold rounded">You</span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center text-white font-bold text-lg">
                                <?= strtoupper(substr($escrow['payer_name'] ?? 'U', 0, 1)) ?>
                            </div>
                            <div>
                                <p class="font-semibold text-white"><?= htmlspecialchars($escrow['payer_name'] ?? 'Unknown') ?></p>
                                <p class="text-sm text-slate-400"><?= htmlspecialchars($escrow['payer_email'] ?? '') ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-slate-800/50 rounded-2xl border border-slate-700 p-5">
                        <div class="flex items-center gap-2 mb-4">
                            <i data-lucide="download" class="w-4 h-4 text-green-400"></i>
                            <span class="text-xs text-slate-400 uppercase tracking-wider font-bold">Payee (Receiver)</span>
                            <?php if ($isPayee): ?>
                            <span class="ml-auto px-2 py-0.5 bg-green-500/20 text-green-400 text-xs font-bold rounded">You</span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-green-500 to-green-600 flex items-center justify-center text-white font-bold text-lg">
                                <?= strtoupper(substr($escrow['payee_name'] ?? 'U', 0, 1)) ?>
                            </div>
                            <div>
                                <p class="font-semibold text-white"><?= htmlspecialchars($escrow['payee_name'] ?? 'Unknown') ?></p>
                                <p class="text-sm text-slate-400"><?= htmlspecialchars($escrow['payee_email'] ?? '') ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Description/Notes -->
                <?php if (!empty($escrow['notes']) || !empty($escrow['description'])): ?>
                <div class="bg-slate-800/50 rounded-2xl border border-slate-700 p-6">
                    <h3 class="text-lg font-bold text-white mb-3">Description</h3>
                    <p class="text-slate-300 leading-relaxed"><?= nl2br(htmlspecialchars($escrow['notes'] ?? $escrow['description'] ?? '')) ?></p>
                </div>
                <?php endif; ?>

                <!-- Complete Action Card with all user actions -->
                <div class="bg-slate-800/50 rounded-2xl border border-slate-700 p-6">
                    <h3 class="text-lg font-bold text-white mb-4">Actions</h3>
                    
                    <?php if ($status === 'sent' && $isPayee): ?>
                    <!-- Payee: Accept or Reject Offer -->
                    <div class="space-y-4">
                        <div class="bg-amber-500/10 border border-amber-500/30 rounded-xl p-4">
                            <p class="text-amber-400 text-sm">
                                <i data-lucide="info" class="w-4 h-4 inline mr-1"></i>
                                You have received an escrow offer of <strong>N$ <?= number_format($escrow['amount'], 2) ?></strong>. Please review and respond.
                            </p>
                        </div>
                        <div class="flex gap-3">
                            <button onclick="acceptOffer()" class="flex-1 px-6 py-3 bg-gradient-to-r from-green-500 to-green-600 text-white font-bold rounded-xl hover:from-green-600 hover:to-green-700 transition flex items-center justify-center gap-2">
                                <i data-lucide="check" class="w-5 h-5"></i>
                                Accept Offer
                            </button>
                            <button onclick="openRejectModal()" class="flex-1 px-6 py-3 bg-gradient-to-r from-red-500 to-red-600 text-white font-bold rounded-xl hover:from-red-600 hover:to-red-700 transition flex items-center justify-center gap-2">
                                <i data-lucide="x" class="w-5 h-5"></i>
                                Reject Offer
                            </button>
                        </div>
                    </div>
                    
                    <?php elseif ($status === 'sent' && $isPayer): ?>
                    <!-- Payer: Waiting for payee response -->
                    <div class="text-center py-6">
                        <div class="w-16 h-16 bg-yellow-500/20 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="clock" class="w-8 h-8 text-yellow-400"></i>
                        </div>
                        <p class="text-white font-bold mb-2">Waiting for Response</p>
                        <p class="text-slate-400 text-sm mb-4">Your offer has been sent. Waiting for <?= htmlspecialchars($escrow['payee_name']) ?> to accept or reject.</p>
                        <button onclick="cancelOffer()" class="px-4 py-2 bg-red-500/20 text-red-400 border border-red-500/30 rounded-xl text-sm font-medium hover:bg-red-500/30 transition">
                            Cancel Offer
                        </button>
                    </div>
                    
                    <?php elseif (in_array($status, ['accepted', 'awaiting_payment']) && $isPayer): ?>
                    <!-- Payer: Upload Payment Proof -->
                    <div class="space-y-4">
                        <div class="bg-amber-500/10 border border-amber-500/30 rounded-xl p-4">
                            <p class="text-amber-400 text-sm mb-2">
                                <i data-lucide="info" class="w-4 h-4 inline mr-1"></i>
                                Your offer has been accepted! Please make payment to the platform escrow account and upload your proof of payment.
                            </p>
                        </div>
                        
                        <!-- Bank Details Card -->
                        <div class="bg-slate-700/50 rounded-xl p-4 border border-slate-600">
                            <h4 class="text-amber-400 font-bold mb-3 flex items-center gap-2">
                                <i data-lucide="building-2" class="w-4 h-4"></i>
                                Bank Details for Payment
                            </h4>
                            <div class="grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <p class="text-slate-400">Account Name</p>
                                    <p class="text-white font-medium"><?= htmlspecialchars($bankDetails['account_holder']) ?></p>
                                </div>
                                <div>
                                    <p class="text-slate-400">Bank</p>
                                    <p class="text-white font-medium"><?= htmlspecialchars($bankDetails['bank_name']) ?></p>
                                </div>
                                <div>
                                    <p class="text-slate-400">Account Number</p>
                                    <p class="text-white font-mono font-medium"><?= htmlspecialchars($bankDetails['account_number']) ?></p>
                                </div>
                                <div>
                                    <p class="text-slate-400">Branch Code</p>
                                    <p class="text-white font-medium"><?= htmlspecialchars($bankDetails['branch']) ?></p>
                                </div>
                                <div>
                                    <p class="text-slate-400">Reference</p>
                                    <p class="text-amber-400 font-mono font-bold"><?= htmlspecialchars($reference) ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <form id="popUploadForm" enctype="multipart/form-data" class="space-y-4">
                            <input type="hidden" name="offer_id" value="<?= $escrow['id'] ?>">
                            
                            <div>
                                <label class="block text-sm font-medium text-slate-300 mb-2">Proof of Payment</label>
                                <div id="dropzone" class="border-2 border-dashed border-slate-600 rounded-xl p-6 text-center hover:border-amber-500/50 transition-colors cursor-pointer" onclick="document.getElementById('popFile').click()">
                                    <i data-lucide="upload" class="w-8 h-8 text-slate-500 mx-auto mb-2"></i>
                                    <p class="text-slate-400 text-sm">Click to upload or drag and drop</p>
                                    <p class="text-slate-500 text-xs mt-1">PDF, JPG, PNG (Max 10MB)</p>
                                    <input type="file" id="popFile" name="pop" accept=".pdf,.jpg,.jpeg,.png" class="hidden" required>
                                </div>
                                <p id="selectedFile" class="text-sm text-amber-400 mt-2 hidden"></p>
                            </div>
                            
                            <button type="submit" class="w-full px-6 py-3 bg-gradient-to-r from-amber-500 to-amber-600 text-white font-bold rounded-xl hover:from-amber-600 hover:to-amber-700 transition flex items-center justify-center gap-2">
                                <i data-lucide="upload" class="w-5 h-5"></i>
                                Upload Proof of Payment
                            </button>
                        </form>
                    </div>
                    
                    <?php elseif ($status === 'payment_uploaded'): ?>
                    <!-- Payment uploaded - waiting for verification -->
                    <div class="text-center py-6">
                        <div class="w-16 h-16 bg-blue-500/20 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="clock" class="w-8 h-8 text-blue-400 animate-pulse"></i>
                        </div>
                        <p class="text-white font-bold mb-2">Payment Verification in Progress</p>
                        <p class="text-slate-400 text-sm">Our team is verifying your proof of payment. This usually takes 1-2 business hours.</p>
                    </div>
                    
                    <?php elseif (in_array($status, ['payment_verified', 'payment_confirmed']) && $isPayee): ?>
                    <!-- Payee: Confirm delivery - NEW DELIVERY CONFIRMATION SECTION -->
                    <div class="space-y-4">
                        <div class="bg-green-500/10 border border-green-500/30 rounded-xl p-4">
                            <p class="text-green-400 text-sm">
                                <i data-lucide="check-circle" class="w-4 h-4 inline mr-1"></i>
                                Payment has been verified! Please confirm when the transfer/service is complete.
                            </p>
                        </div>
                        
                        <!-- Optional: Upload transfer documents -->
                        <div class="bg-slate-700/50 rounded-xl p-4 border border-slate-600">
                            <h4 class="text-white font-bold mb-3 flex items-center gap-2">
                                <i data-lucide="file-text" class="w-4 h-4 text-blue-400"></i>
                                Upload Transfer Documents (Optional)
                            </h4>
                            <p class="text-slate-400 text-sm mb-3">Upload your appointment letter or other relevant documents.</p>
                            <form id="documentUploadForm" enctype="multipart/form-data" class="flex gap-2">
                                <input type="hidden" name="escrow_id" value="<?= $escrow['id'] ?>">
                                <input type="hidden" name="document_type" value="appointment_letter">
                                <input type="file" name="document" id="docFile" accept=".pdf,.jpg,.jpeg,.png" class="flex-1 text-sm text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-amber-500 file:text-white hover:file:bg-amber-600">
                                <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-lg font-medium hover:bg-blue-600 transition text-sm">
                                    Upload
                                </button>
                            </form>
                        </div>
                        
                        <button onclick="confirmDelivery()" class="w-full px-6 py-3 bg-gradient-to-r from-green-500 to-green-600 text-white font-bold rounded-xl hover:from-green-600 hover:to-green-700 transition flex items-center justify-center gap-2">
                            <i data-lucide="check" class="w-5 h-5"></i>
                            Confirm Transfer Complete
                        </button>
                        <button onclick="openDisputeModal()" class="w-full px-4 py-2 bg-red-500/20 text-red-400 border border-red-500/30 rounded-xl text-sm font-medium hover:bg-red-500/30 transition">
                            <i data-lucide="alert-triangle" class="w-4 h-4 inline mr-1"></i>
                            Report an Issue / Dispute
                        </button>
                    </div>
                    
                    <?php elseif (in_array($status, ['payment_verified', 'payment_confirmed']) && $isPayer): ?>
                    <!-- Payer: Waiting for payee to confirm -->
                    <div class="text-center py-6">
                        <div class="w-16 h-16 bg-indigo-500/20 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="hourglass" class="w-8 h-8 text-indigo-400"></i>
                        </div>
                        <p class="text-white font-bold mb-2">Payment Verified</p>
                        <p class="text-slate-400 text-sm">Waiting for <?= htmlspecialchars($escrow['payee_name']) ?> to confirm the transfer is complete.</p>
                    </div>
                    
                    <?php elseif ($status === 'transfer_complete'): ?>
                    <!-- Transfer complete - payout pending -->
                    <div class="text-center py-6">
                        <div class="w-16 h-16 bg-teal-500/20 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="banknote" class="w-8 h-8 text-teal-400"></i>
                        </div>
                        <p class="text-white font-bold mb-2">Transfer Complete!</p>
                        <?php if ($isPayee): ?>
                        <p class="text-slate-400 text-sm">Your payout of <strong class="text-green-400">N$ <?= number_format($escrow['net_amount'] ?? $escrow['amount'], 2) ?></strong> is being processed.</p>
                        <?php else: ?>
                        <p class="text-slate-400 text-sm">The transfer has been confirmed complete. Payout is being processed to the payee.</p>
                        <?php endif; ?>
                    </div>
                    
                    <?php elseif ($status === 'completed'): ?>
                    <!-- Completed -->
                    <div class="text-center py-8">
                        <div class="w-20 h-20 bg-green-500/20 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="check-circle" class="w-10 h-10 text-green-400"></i>
                        </div>
                        <p class="text-green-400 font-bold text-xl mb-2">Escrow Completed!</p>
                        <p class="text-slate-400">This escrow has been completed successfully. All funds have been released.</p>
                    </div>
                    
                    <?php elseif ($status === 'rejected'): ?>
                    <!-- Rejected -->
                    <div class="text-center py-8">
                        <div class="w-20 h-20 bg-red-500/20 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="x-circle" class="w-10 h-10 text-red-400"></i>
                        </div>
                        <p class="text-red-400 font-bold text-xl mb-2">Offer Rejected</p>
                        <p class="text-slate-400">This escrow offer was rejected.</p>
                        <?php if (!empty($escrow['rejection_reason'])): ?>
                        <p class="text-slate-500 text-sm mt-2">Reason: <?= htmlspecialchars($escrow['rejection_reason']) ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <?php else: ?>
                    <!-- Default waiting state -->
                    <div class="text-center py-6">
                        <div class="w-16 h-16 bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="hourglass" class="w-8 h-8 text-slate-500"></i>
                        </div>
                        <p class="text-slate-400">Processing... Please wait for the next step.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Timeline -->
                <div class="bg-slate-800/50 rounded-2xl border border-slate-700 p-6">
                    <h3 class="text-lg font-bold text-white mb-4">Timeline</h3>
                    <div class="space-y-4">
                        <div class="flex gap-3">
                            <div class="w-8 h-8 rounded-full bg-blue-500/20 flex items-center justify-center flex-shrink-0">
                                <i data-lucide="plus" class="w-4 h-4 text-blue-400"></i>
                            </div>
                            <div>
                                <p class="text-white text-sm font-medium">Offer Created</p>
                                <p class="text-xs text-slate-400"><?= date('M j, Y g:i A', strtotime($escrow['created_at'])) ?></p>
                            </div>
                        </div>
                        
                        <?php if (!empty($escrow['accepted_at'])): ?>
                        <div class="flex gap-3">
                            <div class="w-8 h-8 rounded-full bg-green-500/20 flex items-center justify-center flex-shrink-0">
                                <i data-lucide="check" class="w-4 h-4 text-green-400"></i>
                            </div>
                            <div>
                                <p class="text-white text-sm font-medium">Offer Accepted</p>
                                <p class="text-xs text-slate-400"><?= date('M j, Y g:i A', strtotime($escrow['accepted_at'])) ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($escrow['pop_uploaded_at'])): ?>
                        <div class="flex gap-3">
                            <div class="w-8 h-8 rounded-full bg-amber-500/20 flex items-center justify-center flex-shrink-0">
                                <i data-lucide="upload" class="w-4 h-4 text-amber-400"></i>
                            </div>
                            <div>
                                <p class="text-white text-sm font-medium">Payment Uploaded</p>
                                <p class="text-xs text-slate-400"><?= date('M j, Y g:i A', strtotime($escrow['pop_uploaded_at'])) ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($escrow['pop_verified_at'])): ?>
                        <div class="flex gap-3">
                            <div class="w-8 h-8 rounded-full bg-green-500/20 flex items-center justify-center flex-shrink-0">
                                <i data-lucide="shield-check" class="w-4 h-4 text-green-400"></i>
                            </div>
                            <div>
                                <p class="text-white text-sm font-medium">Payment Verified</p>
                                <p class="text-xs text-slate-400"><?= date('M j, Y g:i A', strtotime($escrow['pop_verified_at'])) ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($escrow['delivery_confirmed_at'])): ?>
                        <div class="flex gap-3">
                            <div class="w-8 h-8 rounded-full bg-teal-500/20 flex items-center justify-center flex-shrink-0">
                                <i data-lucide="package-check" class="w-4 h-4 text-teal-400"></i>
                            </div>
                            <div>
                                <p class="text-white text-sm font-medium">Transfer Confirmed</p>
                                <p class="text-xs text-slate-400"><?= date('M j, Y g:i A', strtotime($escrow['delivery_confirmed_at'])) ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>

function confirmDelivery() {
    if (!confirm('Are you sure the transfer has been completed? This will release the funds to you.')) {
        return;
    }
    
    const escrowId = <?= $escrowId ?>;
    const notesInput = document.getElementById('delivery-notes');
    const notes = notesInput ? notesInput.value : '';
    
    fetch('<?= BASE_PATH ?>/api/escrow/confirm-delivery.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            offer_id: escrowId,
            notes: notes
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', 'Transfer Confirmed', data.message);
            setTimeout(() => {
                window.location.reload();
            }, 2000);
        } else {
            showToast('error', 'Error', data.message || 'Failed to confirm delivery');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('error', 'Error', 'An error occurred. Please try again.');
    });
}

document.getElementById('documentUploadForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('offer_id', <?= $escrowId ?>);
    
    fetch('<?= BASE_PATH ?>/api/escrow/upload-document.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', 'Document Uploaded', data.message);
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast('error', 'Upload Failed', data.message || 'Failed to upload document');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('error', 'Error', 'An error occurred. Please try again.');
    });
});

</script>

<?php require __DIR__ . '/../partials/footer.php'; ?>
<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>
