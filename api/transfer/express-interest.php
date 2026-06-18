<?php
try {
    // Set JSON header first
    header('Content-Type: application/json');
    
    require_once __DIR__ . '/../../config.php';
    
    if (!function_exists('requireLogin')) {
        throw new Exception('Auth functions not loaded');
    }
    requireLogin();

    $input = file_get_contents('php://input');
    if (empty($input)) {
        echo json_encode(['success' => false, 'message' => 'No input data received']);
        exit;
    }

    $data = json_decode($input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo json_encode(['success' => false, 'message' => 'Invalid JSON: ' . json_last_error_msg()]);
        exit;
    }

    $request_id = $data['request_id'] ?? null;
    $message = $data['message'] ?? '';
    $interest_type = $data['interest_type'] ?? 'like';
    
    if (!$request_id) {
        echo json_encode(['success' => false, 'message' => 'Request ID required']);
        exit;
    }
    
    $user = getCurrentUser();
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not authenticated']);
        exit;
    }
    
    // Check if interest already expressed
    $stmt = $pdo->prepare("
        SELECT id FROM transfer_interests 
        WHERE request_id = ? AND interested_user_id = ?
    ");
    $stmt->execute([$request_id, $user['id']]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You have already expressed interest in this request']);
        exit;
    }
    
    // Get request details
    $stmt = $pdo->prepare("SELECT user_id FROM transfer_requests WHERE id = ?");
    $stmt->execute([$request_id]);
    $request = $stmt->fetch();
    
    if (!$request) {
        echo json_encode(['success' => false, 'message' => 'Transfer request not found']);
        exit;
    }
    
    // Don't allow users to express interest in their own requests
    if ($request['user_id'] == $user['id']) {
        echo json_encode(['success' => false, 'message' => 'You cannot express interest in your own request']);
        exit;
    }
    
    // Insert interest
    $stmt = $pdo->prepare("
        INSERT INTO transfer_interests (request_id, interested_user_id, message, created_at)
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$request_id, $user['id'], $message]);
    
    $isMutualMatch = false;
    try {
        // Record in match_interactions table for the matching algorithm
        $stmt = $pdo->prepare("
            INSERT INTO match_interactions (user_id, target_user_id, interaction_type, created_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE interaction_type = VALUES(interaction_type), created_at = NOW()
        ");
        $stmt->execute([$user['id'], $request['user_id'], $interest_type]);
    } catch (Exception $e) {
        error_log("Match interaction recording failed: " . $e->getMessage());
    }
    
    try {
        if (file_exists(__DIR__ . '/../../includes/RealTimeNotificationService.php')) {
            require_once __DIR__ . '/../../includes/RealTimeNotificationService.php';
            $realTimeService = new RealTimeNotificationService($pdo);
            
            // This sends immediate notification and checks for mutual match
            $isMutualMatch = $realTimeService->notifyMatchInterest(
                $user['id'], 
                $request['user_id'], 
                $interest_type
            );
        } else {
            // Fallback to original email service
            if (file_exists(__DIR__ . '/../../includes/EmailService.php')) {
                require_once __DIR__ . '/../../includes/EmailService.php';
                $emailService = new EmailService();
                
                // Get request owner details
                $stmt = $pdo->prepare("
                    SELECT u.email, u.name 
                    FROM users u 
                    WHERE u.id = ?
                ");
                $stmt->execute([$request['user_id']]);
                $owner = $stmt->fetch();
                
                if ($owner) {
                    $emailService->sendMatchNotification(
                        $owner['email'],
                        $owner['name'],
                        $user['name'],
                        $message
                    );
                }
            }
            
            // Create notification (fallback)
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                VALUES (?, ?, ?, 'transfer_request', 0, NOW())
            ");
            $notifMessage = "{$user['name']} expressed interest in your transfer request.";
            $stmt->execute([$request['user_id'], "New Interest Received", $notifMessage]);
        }
    } catch (Exception $e) {
        // Log error but don't fail the request
        error_log("Real-time notification failed: " . $e->getMessage());
        
        // Fallback: Create basic notification
        try {
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                VALUES (?, ?, ?, 'transfer_request', 0, NOW())
            ");
            $notifMessage = "{$user['name']} expressed interest in your transfer request.";
            $stmt->execute([$request['user_id'], "New Interest Received", $notifMessage]);
        } catch (Exception $e2) {
            error_log("Fallback notification creation failed: " . $e2->getMessage());
        }
    }
    
    $responseMessage = 'Your interest has been sent successfully! The educator will be notified and can view your profile.';
    if ($isMutualMatch) {
        $responseMessage = "It's a Match! You and the other teacher both want to connect. Start chatting now!";
    }
    
    echo json_encode([
        'success' => true, 
        'message' => $responseMessage,
        'is_mutual_match' => $isMutualMatch,
        'interest_type' => $interest_type
    ]);

} catch (Exception $e) {
    error_log("Express interest error: " . $e->getMessage());
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
?>
