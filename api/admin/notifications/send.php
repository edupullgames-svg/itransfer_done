<?php
/**
 * Admin Broadcast Notification API
 * FIXED: Real-time notification and email delivery with proper error handling
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

header('Content-Type: application/json');

// Check admin access
if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$title = '';
$message = '';
$targetRole = 'all';
$sendEmail = false;

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($contentType, 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true);
    $title = trim($input['title'] ?? '');
    $message = trim($input['message'] ?? '');
    $targetRole = $input['target_role'] ?? 'all';
    $sendEmail = !empty($input['send_email']);
} else {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $targetRole = $_POST['target_role'] ?? 'all';
    $sendEmail = isset($_POST['send_email']) && ($_POST['send_email'] === '1' || $_POST['send_email'] === 'true' || $_POST['send_email'] === true);
}

if (empty($title) || empty($message)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Title and message are required']);
    exit;
}

try {
    $notificationService = new NotificationService($pdo);
    $emailService = new EmailService($pdo);
    
    $query = "SELECT id, name, email, email_notifications FROM users WHERE status = 'active'";
    $params = [];
    
    switch ($targetRole) {
        case 'teacher':
            $query .= " AND LOWER(role) = 'teacher'";
            break;
        case 'hod':
            $query .= " AND LOWER(role) = 'hod'";
            break;
        case 'principal':
            $query .= " AND LOWER(role) = 'principal'";
            break;
        case 'secretary':
            $query .= " AND LOWER(role) = 'secretary'";
            break;
        case 'pending':
            $query .= " AND approval_status = 'pending'";
            break;
        case 'premium':
            $query .= " AND (subscription_plan = 'premium' OR id IN (SELECT user_id FROM subscriptions WHERE status = 'active' AND plan_type = 'premium'))";
            break;
        case 'standard':
            $query .= " AND (subscription_plan = 'standard' OR id IN (SELECT user_id FROM subscriptions WHERE status = 'active' AND plan_type = 'standard'))";
            break;
        case 'free':
            $query .= " AND subscription_plan = 'free' AND id NOT IN (SELECT user_id FROM subscriptions WHERE status = 'active' AND plan_type IN ('standard', 'premium'))";
            break;
        default:
            // 'all' - get all users except admin
            $query .= " AND LOWER(role) NOT IN ('admin', 'super_admin')";
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
    $notificationCount = 0;
    $emailCount = 0;
    $emailErrors = [];
    
    $pdo->beginTransaction();
    
    try {
        foreach ($users as $user) {
            // Create in-app notification
            $result = $notificationService->createUserNotification(
                $user['id'],
                $title,
                $message,
                'broadcast',
                null
            );
            
            if ($result) {
                $notificationCount++;
            }
            
            // Send email if requested and user has email notifications enabled
            if ($sendEmail && !empty($user['email']) && ($user['email_notifications'] ?? 1)) {
                try {
                    $emailResult = $emailService->sendBroadcastEmail(
                        $user['email'],
                        $user['name'],
                        $title,
                        $message
                    );
                    if ($emailResult) {
                        $emailCount++;
                    }
                } catch (Exception $e) {
                    $emailErrors[] = $user['email'];
                    error_log("Failed to send broadcast email to {$user['email']}: " . $e->getMessage());
                }
            }
        }
        
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
    // Log the broadcast
    try {
        $stmt = $pdo->prepare("
            INSERT INTO admin_activity_log (admin_id, action, details, created_at)
            VALUES (?, 'broadcast', ?, NOW())
        ");
        $stmt->execute([
            Auth::id(),
            json_encode([
                'title' => $title,
                'target' => $targetRole,
                'notifications_sent' => $notificationCount,
                'emails_sent' => $emailCount,
                'email_errors' => count($emailErrors)
            ])
        ]);
    } catch (Exception $e) {
        error_log("Failed to log broadcast: " . $e->getMessage());
    }
    
    try {
        $notificationService->createAdminNotification(
            'Broadcast Sent Successfully',
            "Broadcast '{$title}' was sent to {$notificationCount} users" . ($sendEmail ? " ({$emailCount} emails)" : ""),
            'system',
            null,
            null
        );
    } catch (Exception $e) {
        // Ignore
    }
    
    $response = [
        'success' => true,
        'message' => "Broadcast sent successfully to {$notificationCount} users" . ($sendEmail ? " ({$emailCount} emails sent)" : ""),
        'notifications_sent' => $notificationCount,
        'emails_sent' => $emailCount,
        'total_users' => count($users)
    ];
    
    if (!empty($emailErrors)) {
        $response['email_errors'] = count($emailErrors);
        $response['warning'] = count($emailErrors) . " emails failed to send";
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Broadcast error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to send broadcast: ' . $e->getMessage()]);
}
