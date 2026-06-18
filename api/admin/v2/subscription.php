<?php
/**
 * Subscription Management API
 * Get or update user subscription
 * Methods: GET, PATCH
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/SubscriptionService.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $admin = requireAdminAccess();
    
    if (!class_exists('SubscriptionService')) {
        error_log("[Subscription API] SubscriptionService class not found");
        jsonResponse(false, 'SubscriptionService not available', [], 500);
    }
    
    $subscriptionService = new SubscriptionService($pdo);
    
    $method = $_SERVER['REQUEST_METHOD'];
    $userId = $_GET['user_id'] ?? null;
    
    switch ($method) {
        case 'GET':
            if ($userId) {
                // Get specific user subscription
                try {
                    $subscription = $subscriptionService->getSubscription($userId);
                    jsonResponse(true, 'Subscription fetched successfully', ['subscription' => $subscription]);
                } catch (Exception $e) {
                    error_log("[Subscription API] Error getting subscription: " . $e->getMessage());
                    jsonResponse(false, 'Failed to fetch subscription: ' . $e->getMessage(), [], 500);
                }
            } else {
                // Get available plans
                try {
                    $plans = $subscriptionService->getPackages();
                    
                    if (!is_array($plans)) {
                        error_log("[Subscription API] getPackages() did not return an array");
                        $plans = [];
                    }
                    
                    error_log("[Subscription API] Returning " . count($plans) . " subscription plans");
                    
                    jsonResponse(true, 'Plans fetched successfully', [
                        'data' => [
                            'plans' => $plans
                        ]
                    ]);
                } catch (Exception $e) {
                    error_log("[Subscription API] Error getting plans: " . $e->getMessage());
                    jsonResponse(false, 'Failed to fetch plans: ' . $e->getMessage(), [], 500);
                }
            }
            break;
            
        case 'PATCH':
        case 'POST':
            // Update subscription plan
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$userId) {
                $userId = $data['user_id'] ?? null;
            }
            
            $newPlan = $data['plan'] ?? null;
            $reason = $data['reason'] ?? 'Admin upgrade';
            
            if (!$userId || !$newPlan) {
                jsonResponse(false, 'User ID and plan required', [], 400);
            }
            
            error_log("[Subscription API] Plan change requested - User ID: $userId, New Plan: $newPlan, Admin: {$admin['id']}");
            
            try {
                $result = $subscriptionService->changePlan($userId, $newPlan, $reason, $admin['id']);
                
                if ($result['success']) {
                    jsonResponse(true, $result['message']);
                } else {
                    jsonResponse(false, $result['message'] ?? 'Failed to change plan', [], 400);
                }
            } catch (Exception $e) {
                error_log("[Subscription API] Error changing plan: " . $e->getMessage());
                jsonResponse(false, 'Failed to change plan: ' . $e->getMessage(), [], 500);
            }
            break;
            
        default:
            jsonResponse(false, 'Method not allowed', [], 405);
    }
    
} catch (Exception $e) {
    error_log("[Subscription API] Fatal Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    jsonResponse(false, 'Failed to process request: ' . $e->getMessage(), [], 500);
}
