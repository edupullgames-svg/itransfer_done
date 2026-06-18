<?php
/**
 * PlanHelper - Unified subscription plan detection
 * Single source of truth for user plan status across the platform
 * 
 * STRICT ENFORCEMENT:
 * - Free users: 1 transfer request EVER (not monthly, not after expiry)
 * - Standard users: Up to 5 active requests, 30-day duration
 * - Premium users: Unlimited requests, 90-day duration
 * - Real-time downgrade support
 */

class PlanHelper {
    private static $planHierarchy = [
        'free' => 0,
        'standard' => 1,
        'premium' => 2,
        'ultimate' => 3
    ];

    private static $planLimits = [
        'free' => [
            'transfer_views' => 5,
            'requests_per_month' => 1,
            'requests_lifetime' => 1,  // STRICT: Only 1 ever
            'active_requests' => 1,    // Max 1 active at a time
            'request_duration_days' => 14,
            'messages_per_day' => 5,
            'saved_searches' => 1,
            'can_use_escrow' => false,
            'can_make_offers' => false,
            'priority_matching' => false
        ],
        'standard' => [
            'transfer_views' => -1,
            'requests_per_month' => -1,
            'requests_lifetime' => -1,
            'active_requests' => 5,    // Up to 5 active
            'request_duration_days' => 30,
            'messages_per_day' => -1,
            'saved_searches' => 10,
            'can_use_escrow' => false,
            'can_make_offers' => false,
            'priority_matching' => true
        ],
        'premium' => [
            'transfer_views' => -1,
            'requests_per_month' => -1,
            'requests_lifetime' => -1,
            'active_requests' => -1,   // Unlimited
            'request_duration_days' => 90,
            'messages_per_day' => -1,
            'saved_searches' => -1,
            'can_use_escrow' => true,
            'can_make_offers' => true,
            'priority_matching' => true
        ],
        'ultimate' => [
            'transfer_views' => -1,
            'requests_per_month' => -1,
            'requests_lifetime' => -1,
            'active_requests' => -1,
            'request_duration_days' => 90,
            'messages_per_day' => -1,
            'saved_searches' => -1,
            'can_use_escrow' => true,
            'can_make_offers' => true,
            'priority_matching' => true
        ]
    ];

    private static $planPricing = [
        'free' => 0,
        'standard' => 100,
        'premium' => 200,
        'ultimate' => 500
    ];

    /**
     * Get user's EFFECTIVE plan (what they can actually use)
     * This checks for approved payment before granting paid plan access
     */
    public static function getUserPlan($pdo, $userId) {
        $plan = 'free';
        
        try {
            // First check active subscriptions table
            $stmt = $pdo->prepare("
                SELECT plan_type, plan, end_date FROM subscriptions 
                WHERE user_id = ? AND status = 'active' 
                AND (end_date IS NULL OR end_date > NOW())
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmt->execute([$userId]);
            $subscription = $stmt->fetch();
            
            if ($subscription && !empty($subscription['plan_type'] ?? $subscription['plan'])) {
                $plan = strtolower($subscription['plan_type'] ?? $subscription['plan']);
            } else {
                // Check for approved payment
                $stmt = $pdo->prepare("
                    SELECT plan_type FROM payments 
                    WHERE user_id = ? AND status = 'approved' 
                    AND plan_type IN ('standard', 'premium', 'ultimate')
                    ORDER BY created_at DESC LIMIT 1
                ");
                $stmt->execute([$userId]);
                $approvedPayment = $stmt->fetch();
                
                if ($approvedPayment && !empty($approvedPayment['plan_type'])) {
                    $plan = strtolower($approvedPayment['plan_type']);
                } else {
                    // Fallback to user table - but only if payment is approved/exempt
                    $stmt = $pdo->prepare("
                        SELECT subscription_plan, selected_package, payment_status 
                        FROM users WHERE id = ?
                    ");
                    $stmt->execute([$userId]);
                    $userData = $stmt->fetch();
                    
                    if ($userData) {
                        $userPlan = strtolower($userData['subscription_plan'] ?? $userData['selected_package'] ?? 'free');
                        $paymentStatus = $userData['payment_status'] ?? '';
                        
                        // Only grant paid plan if payment is approved
                        if ($userPlan !== 'free' && in_array($paymentStatus, ['approved', 'exempt', 'verified', 'paid'])) {
                            $plan = $userPlan;
                        } elseif ($userPlan === 'free') {
                            $plan = 'free';
                        }
                    }
                }
            }
        } catch (Exception $e) {
            error_log("PlanHelper::getUserPlan error: " . $e->getMessage());
        }
        
        return self::normalizePlan($plan);
    }

    /**
     * Get user's SELECTED plan (for dashboard theming/aspiration)
     */
    public static function getSelectedPlan($pdo, $userId) {
        try {
            $stmt = $pdo->prepare("
                SELECT selected_package, subscription_plan 
                FROM users WHERE id = ?
            ");
            $stmt->execute([$userId]);
            $userData = $stmt->fetch();
            
            if ($userData) {
                $selectedPlan = $userData['selected_package'] ?? $userData['subscription_plan'] ?? 'free';
                return self::normalizePlan($selectedPlan);
            }
        } catch (Exception $e) {
            error_log("PlanHelper::getSelectedPlan error: " . $e->getMessage());
        }
        
        return 'free';
    }

    /**
     * Get dashboard theme based on SELECTED plan
     */
    public static function getDashboardTheme($pdo, $userId) {
        $selectedPlan = self::getSelectedPlan($pdo, $userId);
        
        if (in_array($selectedPlan, ['premium', 'ultimate'])) {
            return 'premium';
        } elseif ($selectedPlan === 'standard') {
            return 'standard';
        }
        return 'free';
    }

    /**
     * Normalize plan name to standard format
     */
    public static function normalizePlan($plan) {
        $plan = strtolower(trim($plan ?? 'free'));
        
        $planMappings = [
            'free' => 'free',
            'basic' => 'free',
            'standard' => 'standard',
            'std' => 'standard',
            'premium' => 'premium',
            'pro' => 'premium',
            'ultimate' => 'ultimate',
            'enterprise' => 'ultimate'
        ];
        
        return $planMappings[$plan] ?? 'free';
    }

    /**
     * Check if user has exactly standard plan
     */
    public static function isStandard($planOrUserId) {
        if (is_numeric($planOrUserId) && isset($GLOBALS['pdo'])) {
            $plan = self::getUserPlan($GLOBALS['pdo'], $planOrUserId);
        } else {
            $plan = $planOrUserId;
        }
        
        return self::normalizePlan($plan) === 'standard';
    }

    /**
     * Check if user has free plan
     */
    public static function isFree($planOrUserId) {
        if (is_numeric($planOrUserId) && isset($GLOBALS['pdo'])) {
            $plan = self::getUserPlan($GLOBALS['pdo'], $planOrUserId);
        } else {
            $plan = $planOrUserId;
        }
        
        return self::normalizePlan($plan) === 'free';
    }

    /**
     * Check if user has premium access (premium or ultimate)
     */
    public static function isPremium($planOrUserId) {
        if (is_numeric($planOrUserId) && isset($GLOBALS['pdo'])) {
            $plan = self::getUserPlan($GLOBALS['pdo'], $planOrUserId);
        } else {
            $plan = $planOrUserId;
        }
        
        return in_array(self::normalizePlan($plan), ['premium', 'ultimate']);
    }

    /**
     * Check if user has standard or higher access
     */
    public static function isStandardOrHigher($plan) {
        $normalized = self::normalizePlan($plan);
        return in_array($normalized, ['standard', 'premium', 'ultimate']);
    }

    /**
     * Get the transfer view limit for a plan
     */
    public static function getTransferViewLimit($plan) {
        $normalized = self::normalizePlan($plan);
        return self::$planLimits[$normalized]['transfer_views'] ?? 5;
    }

    /**
     * Check if user has unlimited transfer views
     */
    public static function hasUnlimitedTransferViews($plan) {
        return self::getTransferViewLimit($plan) === -1;
    }

    /**
     * Get a specific limit for a plan
     */
    public static function getPlanLimit($plan, $limitType) {
        $normalized = self::normalizePlan($plan);
        return self::$planLimits[$normalized][$limitType] ?? 0;
    }

    /**
     * Get request duration in days for a plan
     */
    public static function getRequestDurationDays($plan) {
        $normalized = self::normalizePlan($plan);
        return self::$planLimits[$normalized]['request_duration_days'] ?? 14;
    }

    /**
     * Get max active requests for a plan
     */
    public static function getMaxActiveRequests($plan) {
        $normalized = self::normalizePlan($plan);
        return self::$planLimits[$normalized]['active_requests'] ?? 1;
    }

    /**
     * Check if user has access to a specific feature
     */
    public static function hasFeatureAccess($plan, $feature) {
        $normalized = self::normalizePlan($plan);
        
        $featureAccess = [
            'escrow' => ['premium', 'ultimate'],
            'offers' => ['premium', 'ultimate'],
            'advanced_matching' => ['premium', 'ultimate'],
            'priority_support' => ['premium', 'ultimate'],
            'campaigns' => ['standard', 'premium', 'ultimate'],
            'saved_searches' => ['standard', 'premium', 'ultimate'],
            'unlimited_transfers' => ['standard', 'premium', 'ultimate'],
            'map_view' => ['free', 'standard', 'premium', 'ultimate'],
            'notifications' => ['free', 'standard', 'premium', 'ultimate'],
            'messaging' => ['free', 'standard', 'premium', 'ultimate'],
            'create_requests' => ['free', 'standard', 'premium', 'ultimate'],
            'view_full_matches' => ['standard', 'premium', 'ultimate']
        ];
        
        if (!isset($featureAccess[$feature])) {
            return true;
        }
        
        return in_array($normalized, $featureAccess[$feature]);
    }

    /**
     * Check if user has free plan
     */
    public static function checkPaymentStatus($pdo, $userId) {
        $result = [
            'paid' => false,
            'status' => 'unpaid',
            'plan' => 'free',
            'selected_plan' => 'free',
            'effective_plan' => 'free',
            'message' => '',
            'requires_payment' => false,
            'amount_due' => 0,
            'has_pending_payment' => false
        ];
        
        try {
            $stmt = $pdo->prepare("
                SELECT selected_package, subscription_plan, payment_status, approval_status 
                FROM users WHERE id = ?
            ");
            $stmt->execute([$userId]);
            $userData = $stmt->fetch();
            
            $selectedPlan = strtolower($userData['selected_package'] ?? $userData['subscription_plan'] ?? 'free');
            $result['selected_plan'] = self::normalizePlan($selectedPlan);
            $result['effective_plan'] = self::getUserPlan($pdo, $userId);
            $paymentStatus = $userData['payment_status'] ?? '';
            
            // Free plan doesn't require payment
            if ($result['selected_plan'] === 'free') {
                $result['paid'] = true;
                $result['status'] = 'free';
                $result['plan'] = 'free';
                $result['message'] = 'Free plan - no payment required';
                return $result;
            }
            
            // Check user-level payment status
            if (in_array($paymentStatus, ['approved', 'exempt', 'verified', 'paid'])) {
                $result['paid'] = true;
                $result['status'] = 'approved';
                $result['plan'] = $result['selected_plan'];
                $result['message'] = 'Payment approved';
                return $result;
            }
            
            // Check for active subscription
            $stmt = $pdo->prepare("
                SELECT id, plan_type, plan, status, end_date 
                FROM subscriptions 
                WHERE user_id = ? AND status = 'active' AND (end_date IS NULL OR end_date > NOW())
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmt->execute([$userId]);
            $subscription = $stmt->fetch();
            
            if ($subscription) {
                $result['paid'] = true;
                $result['status'] = 'active';
                $result['plan'] = self::normalizePlan($subscription['plan_type'] ?? $subscription['plan']);
                $result['message'] = 'Active subscription';
                return $result;
            }
            
            // Check for payment records
            $stmt = $pdo->prepare("
                SELECT id, plan_type, status, amount, created_at 
                FROM payments 
                WHERE user_id = ? AND plan_type IS NOT NULL
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmt->execute([$userId]);
            $payment = $stmt->fetch();
            
            if ($payment) {
                if ($payment['status'] === 'approved' || $payment['status'] === 'verified') {
                    $result['paid'] = true;
                    $result['status'] = 'approved';
                    $result['plan'] = self::normalizePlan($payment['plan_type']);
                    $result['message'] = 'Payment approved';
                    return $result;
                } elseif (in_array($payment['status'], ['pending', 'pending_verification'])) {
                    $result['paid'] = false;
                    $result['status'] = 'pending';
                    $result['plan'] = 'free';
                    $result['has_pending_payment'] = true;
                    $result['message'] = 'Payment verification pending (24-48 hours)';
                    return $result;
                }
            }
            
            // No payment found - requires payment
            $result['requires_payment'] = true;
            $result['amount_due'] = self::$planPricing[$result['selected_plan']] ?? 0;
            $result['message'] = 'Payment required for ' . ucfirst($result['selected_plan']) . ' plan (N$' . $result['amount_due'] . ')';
            
        } catch (Exception $e) {
            error_log("PlanHelper::checkPaymentStatus error: " . $e->getMessage());
            $result['message'] = 'Error checking payment status';
        }
        
        return $result;
    }

    /**
     * STRICT: Check if user can create/post transfer requests
     * FREE users: 1 request EVER (not monthly, not after expiry)
     * STANDARD users: Up to 5 active requests
     * PREMIUM users: Unlimited
     */
    public static function canCreateRequest($pdo, $userId) {
        $result = [
            'can_post' => false,
            'reason' => '',
            'action' => '',
            'redirect' => '',
            'posts_made' => 0,
            'posts_limit' => 1,
            'active_count' => 0,
            'show_upgrade_modal' => false
        ];
        
        try {
            // Check user status first
            $stmt = $pdo->prepare("
                SELECT approval_status, status, onboarding_completed, selected_package, subscription_plan 
                FROM users WHERE id = ?
            ");
            $stmt->execute([$userId]);
            $userStatus = $stmt->fetch();
            
            if (!$userStatus) {
                $result['reason'] = 'User not found.';
                $result['action'] = 'error';
                return $result;
            }
            
            // Check if account is banned
            if ($userStatus['status'] === 'banned') {
                $result['reason'] = 'Your account has been suspended. Please contact support.';
                $result['action'] = 'banned';
                $result['redirect'] = '/dashboard';
                return $result;
            }
            
            // Check if account is pending admin approval
            if ($userStatus['approval_status'] === 'pending') {
                $result['reason'] = 'Your account is pending admin approval. You can create transfer requests once approved.';
                $result['action'] = 'wait';
                $result['redirect'] = '/dashboard';
                return $result;
            }
            
            // Check if onboarding is completed
            if (!$userStatus['onboarding_completed']) {
                $result['reason'] = 'Please complete your profile setup first.';
                $result['action'] = 'onboarding';
                $result['redirect'] = '/onboarding';
                return $result;
            }
            
        } catch (Exception $e) {
            error_log("canCreateRequest user status check error: " . $e->getMessage());
        }
        
        // Get EFFECTIVE plan (not selected plan)
        $effectivePlan = self::getUserPlan($pdo, $userId);
        $paymentStatus = self::checkPaymentStatus($pdo, $userId);
        
        // Count ALL transfer requests EVER made by this user
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM transfer_requests WHERE user_id = ?");
        $stmt->execute([$userId]);
        $totalCount = $stmt->fetch();
        $totalPosts = (int)($totalCount['total'] ?? 0);
        $result['posts_made'] = $totalPosts;
        
        // Count ACTIVE transfer requests
        $stmt = $pdo->prepare("SELECT COUNT(*) as active FROM transfer_requests WHERE user_id = ? AND status = 'active'");
        $stmt->execute([$userId]);
        $activeCount = $stmt->fetch();
        $activeRequests = (int)($activeCount['active'] ?? 0);
        $result['active_count'] = $activeRequests;
        
        // FREE PLAN LOGIC - STRICT ENFORCEMENT
        if ($effectivePlan === 'free') {
            // Free users can ONLY post 1 request EVER
            if ($totalPosts >= 1) {
                $result['reason'] = 'Free plan allows only 1 transfer request ever. Upgrade to Standard (N$100/month) or Premium (N$200/month) to post more requests.';
                $result['action'] = 'upgrade';
                $result['redirect'] = '/dashboard/subscription';
                $result['show_upgrade_modal'] = true;
                $result['posts_limit'] = 1;
                return $result;
            }
            
            // Free user hasn't posted yet - allow one post
            $result['can_post'] = true;
            $result['reason'] = 'You can post 1 free transfer request (14-day duration). After posting, you will need to upgrade to post more.';
            $result['posts_limit'] = 1;
            return $result;
        }
        
        // STANDARD PLAN LOGIC
        if ($effectivePlan === 'standard') {
            // Check if payment is pending
            if ($paymentStatus['has_pending_payment'] || $paymentStatus['status'] === 'pending') {
                $result['reason'] = 'Your payment is being verified. You can create requests once approved.';
                $result['action'] = 'wait';
                $result['redirect'] = '/dashboard/subscription';
                return $result;
            }
            
            // Check if payment is required
            if ($paymentStatus['requires_payment']) {
                $result['reason'] = 'Please complete payment for Standard plan (N$100) to create transfer requests.';
                $result['action'] = 'pay';
                $result['redirect'] = '/dashboard/subscription/checkout?plan=standard';
                return $result;
            }
            
            // Standard can have up to 5 active requests
            $maxActive = self::getMaxActiveRequests('standard');
            if ($activeRequests >= $maxActive) {
                $result['reason'] = "Standard plan allows up to {$maxActive} active transfer requests. Wait for existing requests to expire or upgrade to Premium for unlimited requests.";
                $result['action'] = 'upgrade';
                $result['redirect'] = '/dashboard/subscription';
                $result['show_upgrade_modal'] = true;
                return $result;
            }
            
            $result['can_post'] = true;
            $result['reason'] = 'Active Standard subscription';
            $result['posts_limit'] = $maxActive;
            return $result;
        }
        
        // PREMIUM/ULTIMATE PLAN LOGIC
        if (in_array($effectivePlan, ['premium', 'ultimate'])) {
            // Check if payment is pending
            if ($paymentStatus['has_pending_payment'] || $paymentStatus['status'] === 'pending') {
                $result['reason'] = 'Your payment is being verified. You can create requests once approved.';
                $result['action'] = 'wait';
                $result['redirect'] = '/dashboard/subscription';
                return $result;
            }
            
            // Check if payment is required
            if ($paymentStatus['requires_payment']) {
                $result['reason'] = 'Please complete payment for Premium plan (N$200) to create transfer requests.';
                $result['action'] = 'pay';
                $result['redirect'] = '/dashboard/subscription/checkout?plan=premium';
                return $result;
            }
            
            // Premium has unlimited
            $result['can_post'] = true;
            $result['reason'] = 'Active Premium subscription - unlimited requests';
            $result['posts_limit'] = -1;
            return $result;
        }
        
        // Default fallback - treat as free
        $result['reason'] = 'Subscription required to post transfer requests.';
        $result['action'] = 'upgrade';
        $result['redirect'] = '/dashboard/subscription';
        
        return $result;
    }

    /**
     * Get pricing for a plan
     */
    public static function getPlanPrice($plan) {
        $normalized = self::normalizePlan($plan);
        return self::$planPricing[$normalized] ?? 0;
    }

    /**
     * Get display name for a plan
     */
    public static function getDisplayName($plan) {
        $names = [
            'free' => 'Free',
            'standard' => 'Standard',
            'premium' => 'Premium',
            'ultimate' => 'Ultimate'
        ];
        return $names[self::normalizePlan($plan)] ?? 'Free';
    }

    /**
     * Get all plan limits for display
     */
    public static function getAllPlanLimits() {
        return self::$planLimits;
    }

    /**
     * Get all plan pricing for display
     */
    public static function getAllPlanPricing() {
        return self::$planPricing;
    }

    /**
     * REAL-TIME DOWNGRADE: Downgrade user to free plan
     * Called when subscription expires or is cancelled
     */
    public static function downgradeToFree($pdo, $userId, $reason = 'Subscription expired') {
        try {
            $pdo->beginTransaction();
            
            // Get current user data for logging
            $stmt = $pdo->prepare("SELECT name, email, subscription_plan FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!$user) {
                throw new Exception('User not found');
            }
            
            $previousPlan = $user['subscription_plan'];
            
            // Update user to free plan
            $stmt = $pdo->prepare("
                UPDATE users SET 
                    subscription_plan = 'free',
                    selected_package = 'free',
                    is_premium = 0,
                    premium_expires_at = NULL,
                    payment_status = 'pending',
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$userId]);
            
            // Cancel all active subscriptions
            $stmt = $pdo->prepare("
                UPDATE subscriptions SET 
                    status = 'cancelled',
                    cancelled_at = NOW(),
                    cancellation_reason = ?
                WHERE user_id = ? AND status = 'active'
            ");
            $stmt->execute([$reason, $userId]);
            
            // Cancel transfer requests beyond free limit (keep only the oldest one)
            // First, get all active requests ordered by creation date
            $stmt = $pdo->prepare("
                SELECT id FROM transfer_requests 
                WHERE user_id = ? AND status = 'active' 
                ORDER BY created_at ASC
            ");
            $stmt->execute([$userId]);
            $activeRequests = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Cancel all except the first one (if any)
            if (count($activeRequests) > 1) {
                $requestsToCancel = array_slice($activeRequests, 1);
                $placeholders = implode(',', array_fill(0, count($requestsToCancel), '?'));
                $stmt = $pdo->prepare("
                    UPDATE transfer_requests SET 
                        status = 'cancelled',
                        notes = CONCAT(COALESCE(notes, ''), ' [Cancelled due to subscription downgrade]'),
                        updated_at = NOW()
                    WHERE id IN ($placeholders)
                ");
                $stmt->execute($requestsToCancel);
            }
            
            // Log the downgrade
            $stmt = $pdo->prepare("
                INSERT INTO activity_logs (user_id, action, details, ip_address, created_at)
                VALUES (?, 'subscription_downgrade', ?, 'system', NOW())
            ");
            $stmt->execute([
                $userId,
                json_encode([
                    'previous_plan' => $previousPlan,
                    'new_plan' => 'free',
                    'reason' => $reason,
                    'requests_cancelled' => count($activeRequests) > 1 ? count($activeRequests) - 1 : 0
                ])
            ]);
            
            // Create notification
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, created_at)
                VALUES (?, 'Subscription Downgraded', ?, 'subscription', NOW())
            ");
            $notificationMessage = "Your subscription has been downgraded to Free plan. Reason: {$reason}. ";
            if (count($activeRequests) > 1) {
                $notificationMessage .= (count($activeRequests) - 1) . " transfer request(s) have been cancelled.";
            }
            $stmt->execute([$userId, $notificationMessage]);
            
            $pdo->commit();
            
            return [
                'success' => true,
                'message' => 'User downgraded to free plan',
                'previous_plan' => $previousPlan,
                'requests_cancelled' => count($activeRequests) > 1 ? count($activeRequests) - 1 : 0
            ];
            
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("PlanHelper::downgradeToFree error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * REAL-TIME UPGRADE: Upgrade user plan after payment approval
     */
    public static function upgradePlan($pdo, $userId, $newPlan, $duration = 30) {
        try {
            $pdo->beginTransaction();
            
            $normalizedPlan = self::normalizePlan($newPlan);
            $endDate = date('Y-m-d H:i:s', strtotime("+{$duration} days"));
            $isPremium = in_array($normalizedPlan, ['premium', 'ultimate']) ? 1 : 0;
            
            // Update user
            $stmt = $pdo->prepare("
                UPDATE users SET 
                    subscription_plan = ?,
                    selected_package = ?,
                    is_premium = ?,
                    premium_expires_at = ?,
                    payment_status = 'approved',
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$normalizedPlan, $normalizedPlan, $isPremium, $endDate, $userId]);
            
            // Cancel any existing active subscriptions
            $stmt = $pdo->prepare("
                UPDATE subscriptions SET 
                    status = 'expired',
                    updated_at = NOW()
                WHERE user_id = ? AND status = 'active'
            ");
            $stmt->execute([$userId]);
            
            // Create new subscription record
            $stmt = $pdo->prepare("
                INSERT INTO subscriptions (user_id, plan, plan_type, status, start_date, end_date, created_at)
                VALUES (?, ?, ?, 'active', NOW(), ?, NOW())
            ");
            $stmt->execute([$userId, $normalizedPlan, $normalizedPlan, $endDate]);
            
            // Log the upgrade
            $stmt = $pdo->prepare("
                INSERT INTO activity_logs (user_id, action, details, ip_address, created_at)
                VALUES (?, 'subscription_upgrade', ?, 'system', NOW())
            ");
            $stmt->execute([
                $userId,
                json_encode(['new_plan' => $normalizedPlan, 'end_date' => $endDate])
            ]);
            
            // Create notification
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, created_at)
                VALUES (?, 'Subscription Activated', ?, 'subscription', NOW())
            ");
            $stmt->execute([
                $userId,
                "Your {$normalizedPlan} subscription is now active until " . date('d M Y', strtotime($endDate)) . ". Enjoy your premium features!"
            ]);
            
            $pdo->commit();
            
            return [
                'success' => true,
                'message' => 'Subscription activated',
                'plan' => $normalizedPlan,
                'end_date' => $endDate
            ];
            
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("PlanHelper::upgradePlan error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get posting statistics for a user
     */
    public static function getPostingStats($pdo, $userId) {
        try {
            $permission = self::canCreateRequest($pdo, $userId);
            
            return [
                'can_post' => $permission['can_post'],
                'posts_made' => $permission['posts_made'],
                'posts_limit' => $permission['posts_limit'],
                'active_count' => $permission['active_count'],
                'plan' => self::getUserPlan($pdo, $userId)
            ];
        } catch (Exception $e) {
            error_log("PlanHelper::getPostingStats error: " . $e->getMessage());
            return [
                'can_post' => false,
                'posts_made' => 0,
                'posts_limit' => 1,
                'active_count' => 0,
                'plan' => 'free'
            ];
        }
    }

    /**
     * Get full plan details for subscription page
     */
    public static function getPlanDetails($pdo, $userId) {
        $plan = self::getUserPlan($pdo, $userId);
        $selectedPlan = self::getSelectedPlan($pdo, $userId);
        $paymentStatus = self::checkPaymentStatus($pdo, $userId);
        $postingStats = self::getPostingStats($pdo, $userId);
        
        return [
            'effective_plan' => $plan,
            'selected_plan' => $selectedPlan,
            'display_name' => self::getDisplayName($plan),
            'is_free' => self::isFree($plan),
            'is_standard' => self::isStandard($plan),
            'is_premium' => self::isPremium($plan),
            'payment_status' => $paymentStatus,
            'posting_stats' => $postingStats,
            'limits' => self::$planLimits[self::normalizePlan($plan)],
            'price' => self::getPlanPrice($plan),
            'all_pricing' => self::$planPricing,
            'all_limits' => self::$planLimits
        ];
    }

    /**
     * Check if user can view full match details (names, schools, subjects)
     * Free users can only see teaser information
     * Standard/Premium can view full, Free gets teaser only
     */
    public static function canViewFullMatch($plan) {
        $normalized = self::normalizePlan($plan);
        return in_array($normalized, ['standard', 'premium', 'ultimate']);
    }

    /**
     * Get monthly match view limit for plan
     * Standard: 50 views/month, Premium: unlimited, Free: teaser only
     */
    public static function getMonthlyMatchViewLimit($plan) {
        $normalized = self::normalizePlan($plan);
        $limits = [
            'free' => 0,        // Free users cannot view full matches
            'standard' => 50,   // Standard gets 50 matches per month
            'premium' => -1,    // Premium gets unlimited
            'ultimate' => -1
        ];
        return $limits[$normalized] ?? 0;
    }

    /**
     * Track match view and check if user has views remaining
     * Returns: ['can_view' => bool, 'views_remaining' => int, 'limit' => int]
     */
    public static function trackMatchView($pdo, $userId, $matchId) {
        $plan = self::getUserPlan($pdo, $userId);
        $limit = self::getMonthlyMatchViewLimit($plan);
        
        if ($limit === -1) {
            return ['can_view' => true, 'views_remaining' => -1, 'limit' => -1, 'is_unlimited' => true];
        }
        
        if ($limit === 0) {
            return ['can_view' => false, 'views_remaining' => 0, 'limit' => 0, 'upgrade_required' => true];
        }
        
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as views FROM match_view_tracking
                WHERE user_id = ? 
                AND viewed_at >= DATE_FORMAT(NOW(), '%Y-%m-01 00:00:00')
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            $viewsThisMonth = (int)($result['views'] ?? 0);
            
            $viewsRemaining = $limit - $viewsThisMonth;
            
            if ($viewsThisMonth >= $limit) {
                return [
                    'can_view' => false,
                    'views_remaining' => 0,
                    'limit' => $limit,
                    'views_used' => $viewsThisMonth,
                    'upgrade_required' => true,
                    'message' => "You've reached your monthly limit of $limit match views. Upgrade to Premium for unlimited access."
                ];
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO match_view_tracking (user_id, match_id, viewed_at)
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE viewed_at = NOW()
            ");
            $stmt->execute([$userId, $matchId]);
            
            return [
                'can_view' => true,
                'views_remaining' => $viewsRemaining - 1,
                'limit' => $limit,
                'views_used' => $viewsThisMonth + 1
            ];
            
        } catch (Exception $e) {
            error_log("PlanHelper::trackMatchView error: " . $e->getMessage());
            return ['can_view' => true, 'views_remaining' => $limit, 'limit' => $limit];
        }
    }

    /**
     * Check if user can view a transfer profile
     */
    public static function canViewTransferProfile($pdo, $userId, $transferId) {
        $result = [
            'can_view' => false,
            'reason' => '',
            'views_used' => 0,
            'views_limit' => 5,
            'views_remaining' => 0,
            'upgrade_required' => false,
            'upgrade_url' => '/dashboard/subscription'
        ];
        
        try {
            // Get user's effective plan
            $effectivePlan = self::getUserPlan($pdo, $userId);
            $viewLimit = self::getTransferViewLimit($effectivePlan);
            $result['views_limit'] = $viewLimit;
            
            // Unlimited views for paid plans
            if ($viewLimit === -1) {
                $result['can_view'] = true;
                $result['reason'] = 'Unlimited views with ' . ucfirst($effectivePlan) . ' plan';
                $result['views_remaining'] = -1;
                return $result;
            }
            
            // Check if user is viewing their own transfer
            $stmt = $pdo->prepare("SELECT user_id FROM transfer_requests WHERE id = ?");
            $stmt->execute([$transferId]);
            $transfer = $stmt->fetch();
            
            if ($transfer && $transfer['user_id'] == $userId) {
                $result['can_view'] = true;
                $result['reason'] = 'Viewing own transfer request';
                return $result;
            }
            
            // Count views THIS MONTH for free users
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as view_count 
                FROM profile_views 
                WHERE viewer_id = ? 
                AND MONTH(viewed_at) = MONTH(CURRENT_DATE()) 
                AND YEAR(viewed_at) = YEAR(CURRENT_DATE())
            ");
            $stmt->execute([$userId]);
            $viewData = $stmt->fetch();
            $viewsUsed = (int)($viewData['view_count'] ?? 0);
            $result['views_used'] = $viewsUsed;
            $result['views_remaining'] = max(0, $viewLimit - $viewsUsed);
            
            // Check if already viewed this specific transfer
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as already_viewed 
                FROM profile_views 
                WHERE viewer_id = ? AND viewed_transfer_id = ?
            ");
            $stmt->execute([$userId, $transferId]);
            $alreadyViewed = $stmt->fetch();
            
            // If already viewed, allow (don't count again)
            if ($alreadyViewed && $alreadyViewed['already_viewed'] > 0) {
                $result['can_view'] = true;
                $result['reason'] = 'Already viewed this profile';
                return $result;
            }
            
            if ($viewsUsed >= $viewLimit) {
                $result['can_view'] = false;
                $result['reason'] = "You've used all {$viewLimit} free profile views this month. Upgrade to Standard (N\$100/month) for unlimited views.";
                $result['upgrade_required'] = true;
                return $result;
            }
            
            // User can view - has remaining views
            $result['can_view'] = true;
            $result['reason'] = 'View allowed';
            
        } catch (Exception $e) {
            error_log("PlanHelper::canViewTransferProfile error: " . $e->getMessage());
            $result['can_view'] = false;
            $result['reason'] = 'Error checking view permissions';
        }
        
        return $result;
    }

    /**
     * Track a profile view
     */
    public static function trackProfileView($pdo, $userId, $transferId) {
        try {
            // Don't track if user is viewing their own transfer
            $stmt = $pdo->prepare("SELECT user_id FROM transfer_requests WHERE id = ?");
            $stmt->execute([$transferId]);
            $transfer = $stmt->fetch();
            
            if ($transfer && $transfer['user_id'] == $userId) {
                return true; // Don't track own views
            }
            
            // Check if already viewed
            $stmt = $pdo->prepare("
                SELECT id FROM profile_views 
                WHERE viewer_id = ? AND viewed_transfer_id = ?
            ");
            $stmt->execute([$userId, $transferId]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                return true; // Already tracked
            }
            
            // Track the view
            $stmt = $pdo->prepare("
                INSERT INTO profile_views (viewer_id, viewed_transfer_id, viewed_at, ip_address, user_agent) 
                VALUES (?, ?, NOW(), ?, ?)
            ");
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            $stmt->execute([$userId, $transferId, $ipAddress, $userAgent]);
            
            return true;
        } catch (Exception $e) {
            error_log("PlanHelper::trackProfileView error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if user can send a message (daily limit for free users)
     */
    public static function canSendMessage($pdo, $userId) {
        $result = [
            'can_send' => false,
            'reason' => '',
            'messages_sent_today' => 0,
            'messages_limit' => 5,
            'messages_remaining' => 0,
            'upgrade_required' => false,
            'upgrade_url' => '/dashboard/subscription'
        ];
        
        try {
            // Get user's effective plan
            $effectivePlan = self::getUserPlan($pdo, $userId);
            $messageLimit = self::getPlanLimit($effectivePlan, 'messages_per_day');
            $result['messages_limit'] = $messageLimit;
            
            // Unlimited messages for paid plans
            if ($messageLimit === -1) {
                $result['can_send'] = true;
                $result['reason'] = 'Unlimited messages with ' . ucfirst($effectivePlan) . ' plan';
                $result['messages_remaining'] = -1;
                return $result;
            }
            
            // Count messages sent TODAY
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as message_count 
                FROM messages 
                WHERE sender_id = ? 
                AND DATE(created_at) = CURDATE()
            ");
            $stmt->execute([$userId]);
            $messageData = $stmt->fetch();
            $messagesSent = (int)($messageData['message_count'] ?? 0);
            $result['messages_sent_today'] = $messagesSent;
            $result['messages_remaining'] = max(0, $messageLimit - $messagesSent);
            
            // Check if user has messages remaining
            if ($messagesSent >= $messageLimit) {
                $result['can_send'] = false;
                $result['reason'] = "You've sent all {$messageLimit} free messages today. Upgrade to Standard (N\$100/month) for unlimited messaging.";
                $result['upgrade_required'] = true;
                return $result;
            }
            
            // User can send - has remaining messages
            $result['can_send'] = true;
            $result['reason'] = 'Message allowed';
            
        } catch (Exception $e) {
            error_log("PlanHelper::canSendMessage error: " . $e->getMessage());
            $result['can_send'] = false;
            $result['reason'] = 'Error checking message permissions';
        }
        
        return $result;
    }

    /**
     * Track a message send (update daily counter)
     */
    public static function trackMessageSent($pdo, $userId) {
        try {
            // Use INSERT ... ON DUPLICATE KEY UPDATE for atomic counter increment
            $stmt = $pdo->prepare("
                INSERT INTO daily_message_counts (user_id, message_date, message_count, last_message_at) 
                VALUES (?, CURDATE(), 1, NOW())
                ON DUPLICATE KEY UPDATE 
                    message_count = message_count + 1,
                    last_message_at = NOW()
            ");
            $stmt->execute([$userId]);
            
            return true;
        } catch (Exception $e) {
            error_log("PlanHelper::trackMessageSent error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get user's usage stats for dashboard display
     */
    public static function getUserUsageStats($pdo, $userId) {
        $stats = [
            'views_used_this_month' => 0,
            'views_limit' => 5,
            'views_remaining' => 5,
            'messages_sent_today' => 0,
            'messages_limit' => 5,
            'messages_remaining' => 5,
            'posts_made' => 0,
            'posts_limit' => 1,
            'active_posts' => 0
        ];
        
        try {
            $effectivePlan = self::getUserPlan($pdo, $userId);
            
            // Get view stats
            $viewLimit = self::getTransferViewLimit($effectivePlan);
            $stats['views_limit'] = $viewLimit;
            
            if ($viewLimit !== -1) {
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as view_count 
                    FROM profile_views 
                    WHERE viewer_id = ? 
                    AND MONTH(viewed_at) = MONTH(CURRENT_DATE()) 
                    AND YEAR(viewed_at) = YEAR(CURRENT_DATE())
                ");
                $stmt->execute([$userId]);
                $viewData = $stmt->fetch();
                $stats['views_used_this_month'] = (int)($viewData['view_count'] ?? 0);
                $stats['views_remaining'] = max(0, $viewLimit - $stats['views_used_this_month']);
            } else {
                $stats['views_remaining'] = -1; // Unlimited
            }
            
            // Get message stats
            $messageLimit = self::getPlanLimit($effectivePlan, 'messages_per_day');
            $stats['messages_limit'] = $messageLimit;
            
            if ($messageLimit !== -1) {
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as message_count 
                    FROM messages 
                    WHERE sender_id = ? 
                    AND DATE(created_at) = CURDATE()
                ");
                $stmt->execute([$userId]);
                $messageData = $stmt->fetch();
                $stats['messages_sent_today'] = (int)($messageData['message_count'] ?? 0);
                $stats['messages_remaining'] = max(0, $messageLimit - $stats['messages_sent_today']);
            } else {
                $stats['messages_remaining'] = -1; // Unlimited
            }
            
            // Get post stats
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM transfer_requests WHERE user_id = ?");
            $stmt->execute([$userId]);
            $postData = $stmt->fetch();
            $stats['posts_made'] = (int)($postData['total'] ?? 0);
            
            $stmt = $pdo->prepare("SELECT COUNT(*) as active FROM transfer_requests WHERE user_id = ? AND status = 'active'");
            $stmt->execute([$userId]);
            $activeData = $stmt->fetch();
            $stats['active_posts'] = (int)($activeData['active'] ?? 0);
            
            $stats['posts_limit'] = self::getPlanLimit($effectivePlan, 'requests_lifetime');
            
        } catch (Exception $e) {
            error_log("PlanHelper::getUserUsageStats error: " . $e->getMessage());
        }
        
        return $stats;
    }
}
