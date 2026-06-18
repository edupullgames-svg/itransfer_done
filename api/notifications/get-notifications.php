<?php
/**
 * Get Notifications API
 * Returns paginated notifications for the current user
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

function formatTimeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M j', $time);
}

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'Authentication required'
    ]);
    exit;
}

$userId = Auth::id();
$limit = (int)($_GET['limit'] ?? 20);
$offset = (int)($_GET['offset'] ?? 0);
$unreadOnly = isset($_GET['unread']) && $_GET['unread'] === 'true';

try {
    $tableCheckStmt = $pdo->prepare("SHOW TABLES LIKE 'notifications'");
    $tableCheckStmt->execute();
    $tableExists = $tableCheckStmt->rowCount() > 0;
    
    if (!$tableExists) {
        // Table doesn't exist, return empty response gracefully
        echo json_encode([
            'success' => true,
            'data' => [],
            'unread_count' => 0,
            'has_more' => false
        ]);
        exit;
    }
    
    $whereClause = "user_id = ?";
    $params = [$userId];
    
    if ($unreadOnly) {
        $whereClause .= " AND is_read = 0";
    }
    
    // Get total unread count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $countStmt->execute([$userId]);
    $unreadCount = $countStmt->fetchColumn();
    
    // Get notifications
    $stmt = $pdo->prepare("
        SELECT 
            n.id,
            n.type,
            n.title,
            n.message,
            n.data,
            n.is_read,
            n.created_at,
            n.action_url,
            u.name as actor_name,
            u.profile_picture_url as actor_avatar,
            u.gender as actor_gender
        FROM notifications n
        LEFT JOIN users u ON n.actor_id = u.id
        WHERE $whereClause
        ORDER BY n.created_at DESC
        LIMIT ? OFFSET ?
    ");
    
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format notifications
    $formatted = array_map(function($n) use ($userId) {
        // Parse JSON data if exists
        if ($n['data']) {
            $n['data'] = json_decode($n['data'], true);
        }
        
        if (empty($n['actor_avatar'])) {
            $gender = strtolower($n['actor_gender'] ?? 'male');
            $n['actor_avatar'] = APP_URL . '/assets/images/avatars/' . ($gender === 'female' ? 'female.webp' : 'male.webp');
        } elseif (substr($n['actor_avatar'], 0, 4) !== 'http') {
            $n['actor_avatar'] = APP_URL . '/' . ltrim($n['actor_avatar'], '/');
        }
        
        // Time ago
        $n['time_ago'] = formatTimeAgo($n['created_at']);
        
        // Generate action based on type
        if (!$n['action_url']) {
            switch ($n['type']) {
                case 'new_match':
                    $matchUserId = $n['data']['match_user_id'] ?? null;
                    $n['action_url'] = $matchUserId ? "javascript:openMatchFromNotification($matchUserId)" : null;
                    break;
                case 'new_message':
                    $senderId = $n['data']['sender_id'] ?? null;
                    $n['action_url'] = $senderId ? BASE_PATH . "/dashboard/chat?user_id=$senderId" : null;
                    break;
                default:
                    $n['action_url'] = null;
            }
        }
        
        return $n;
    }, $notifications);
    
    echo json_encode([
        'success' => true,
        'data' => $formatted,
        'unread_count' => $unreadCount,
        'has_more' => count($notifications) === $limit
    ]);
    
} catch (PDOException $e) {
    error_log("Get notifications error: " . $e->getMessage());
    echo json_encode([
        'success' => true,
        'data' => [],
        'unread_count' => 0,
        'has_more' => false,
        'error_logged' => true
    ]);
}
