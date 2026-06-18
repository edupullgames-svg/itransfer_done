<?php
/**
 * Admin Broadcast API - Send notifications and emails to all users
 * CREATED: This file was missing and causing broadcast to fail
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EmailService.php';

header('Content-Type: application/json');

// Admin authorization check
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied. Admin only.']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $subject = trim($input['subject'] ?? '');
    $message = trim($input['message'] ?? '');
    $sendEmail = isset($input['send_email']) && $input['send_email'] === true;
    $sendNotification = isset($input['send_notification']) ? $input['send_notification'] : true;
    $userFilter = $input['user_filter'] ?? 'all'; // all, premium, standard, free, active
    
    if (empty($subject) || empty($message)) {
        throw new Exception('Subject and message are required');
    }
    
    // Build user query based on filter
    $userQuery = "SELECT id, email, name FROM users WHERE status = 'active'";
    
    switch ($userFilter) {
        case 'premium':
            $userQuery .= " AND (subscription_plan = 'premium' OR selected_package = 'premium')";
            break;
        case 'standard':
            $userQuery .= " AND (subscription_plan = 'standard' OR selected_package = 'standard')";
            break;
        case 'free':
            $userQuery .= " AND (subscription_plan = 'free' OR selected_package = 'free' OR subscription_plan IS NULL)";
            break;
        case 'all':
        default:
            // No additional filter
            break;
    }
    
    $stmt = $pdo->query($userQuery);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $sentEmails = 0;
    $sentNotifications = 0;
    $errors = [];
    
    $emailService = new EmailService($pdo);
    
    foreach ($users as $user) {
        // Send notification to database
        if ($sendNotification) {
            try {
                $notifStmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, type, title, message, created_at)
                    VALUES (:user_id, 'admin_broadcast', :title, :message, NOW())
                ");
                $notifStmt->execute([
                    ':user_id' => $user['id'],
                    ':title' => $subject,
                    ':message' => $message
                ]);
                $sentNotifications++;
            } catch (Exception $e) {
                $errors[] = "Notification failed for user {$user['id']}: " . $e->getMessage();
            }
        }
        
        // Send email
        if ($sendEmail && !empty($user['email'])) {
            try {
                $emailService->sendBroadcast(
                    $user['email'],
                    $user['name'],
                    $subject,
                    $message
                );
                $sentEmails++;
            } catch (Exception $e) {
                $errors[] = "Email failed for {$user['email']}: " . $e->getMessage();
            }
        }
    }
    
    // Log broadcast in database
    $logStmt = $pdo->prepare("
        INSERT INTO admin_notifications (
            admin_id, type, title, message, 
            recipients_count, created_at
        ) VALUES (
            :admin_id, 'broadcast', :title, :message,
            :count, NOW()
        )
    ");
    $logStmt->execute([
        ':admin_id' => $currentUser['id'],
        ':title' => $subject,
        ':message' => $message,
        ':count' => count($users)
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Broadcast sent successfully',
        'stats' => [
            'total_users' => count($users),
            'notifications_sent' => $sentNotifications,
            'emails_sent' => $sentEmails,
            'errors' => count($errors)
        ],
        'errors' => $errors
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Broadcast failed: ' . $e->getMessage()
    ]);
}
