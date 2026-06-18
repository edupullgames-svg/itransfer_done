<?php
/**
 * TransferRequired Middleware
 * Ensures users create at least one transfer request after completing onboarding
 * This is a mandatory step that cannot be bypassed
 */
class TransferRequiredMiddleware {
    
    /**
     * Check if user must create a transfer request
     * Returns true if user has completed onboarding but has no transfer requests
     * 
     * @param PDO $pdo Database connection
     * @param int $userId User ID to check
     * @return bool True if user must create a transfer request
     */
    public static function check(PDO $pdo, int $userId): bool {
        try {
            $stmt = $pdo->prepare("
                SELECT 
                    u.onboarding_completed,
                    (SELECT COUNT(*) FROM transfer_requests WHERE user_id = ?) as request_count
                FROM users u 
                WHERE u.id = ?
            ");
            $stmt->execute([$userId, $userId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$result) {
                return false;
            }
            
            // If onboarding is completed but no transfer requests exist, redirect is required
            $onboardingCompleted = (bool)($result['onboarding_completed'] ?? false);
            $requestCount = (int)($result['request_count'] ?? 0);
            
            return $onboardingCompleted && $requestCount === 0;
        } catch (Exception $e) {
            error_log("TransferRequiredMiddleware::check error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enforce the transfer requirement - redirect if needed
     * Should be called at the top of dashboard pages
     * 
     * @param PDO $pdo Database connection
     * @param int $userId User ID to check
     * @param string $basePath Base path for redirect URL
     * @return void
     */
    public static function enforce(PDO $pdo, int $userId, string $basePath = ''): void {
        // Skip check if we're already on the create-request page
        $currentPath = $_SERVER['REQUEST_URI'] ?? '';
        if (strpos($currentPath, 'create-request') !== false) {
            return;
        }
        
        if (self::check($pdo, $userId)) {
            header('Location: ' . $basePath . '/dashboard/create-request?required=1');
            exit;
        }
    }
    
    /**
     * Get transfer requirement status for a user (useful for API responses)
     * 
     * @param PDO $pdo Database connection
     * @param int $userId User ID to check
     * @return array Status info including whether transfer is required
     */
    public static function getStatus(PDO $pdo, int $userId): array {
        try {
            $stmt = $pdo->prepare("
                SELECT 
                    u.onboarding_completed,
                    u.created_at as user_created_at,
                    (SELECT COUNT(*) FROM transfer_requests WHERE user_id = ?) as request_count,
                    (SELECT MIN(created_at) FROM transfer_requests WHERE user_id = ?) as first_request_date
                FROM users u 
                WHERE u.id = ?
            ");
            $stmt->execute([$userId, $userId, $userId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$result) {
                return [
                    'user_exists' => false,
                    'transfer_required' => false,
                    'onboarding_completed' => false,
                    'request_count' => 0
                ];
            }
            
            $onboardingCompleted = (bool)($result['onboarding_completed'] ?? false);
            $requestCount = (int)($result['request_count'] ?? 0);
            
            return [
                'user_exists' => true,
                'transfer_required' => $onboardingCompleted && $requestCount === 0,
                'onboarding_completed' => $onboardingCompleted,
                'request_count' => $requestCount,
                'first_request_date' => $result['first_request_date'] ?? null,
                'user_created_at' => $result['user_created_at'] ?? null
            ];
        } catch (Exception $e) {
            error_log("TransferRequiredMiddleware::getStatus error: " . $e->getMessage());
            return [
                'user_exists' => false,
                'transfer_required' => false,
                'error' => 'Failed to check status'
            ];
        }
    }
}
