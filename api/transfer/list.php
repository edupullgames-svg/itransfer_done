<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/TransferService.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';

try {
    $currentUserId = 0;
    $userPlan = 'free';
    
    if (Auth::check()) {
        $currentUserId = Auth::id();
        $userPlan = PlanHelper::getUserPlan($pdo, $currentUserId);
    }

    $service = new TransferService($pdo);
    $requests = $service->getAllRequests();

    $transferViewLimit = PlanHelper::getTransferViewLimit($userPlan);
    $hasUnlimitedViews = PlanHelper::hasUnlimitedTransferViews($userPlan);
    $totalCount = count($requests);
    
    // For free users, limit to 4 transfers max
    if (!$hasUnlimitedViews && $transferViewLimit > 0) {
        $requests = array_slice($requests, 0, $transferViewLimit);
    }

    foreach ($requests as &$request) {
        $userData = [
            'gender' => $request['gender'] ?? 'male',
            'profile_picture' => $request['profile_picture'] ?? null
        ];
        
        // Use AvatarHelper to get proper avatar (uploaded photo or gender-based default)
        $request['avatar_url'] = AvatarHelper::getAvatarUrl($userData);
    }
    unset($request); // Break reference

    echo json_encode([
        'success' => true, 
        'data' => $requests,
        'plan' => $userPlan,
        'limit' => $transferViewLimit,
        'hasMore' => !$hasUnlimitedViews && $totalCount > $transferViewLimit,
        'totalAvailable' => $totalCount
    ]);
} catch (Exception $e) {
    error_log("Transfer List Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode([
        'success' => false, 
        'message' => 'Error fetching transfers',
        'error_details' => $e->getMessage()
    ]);
}
?>
