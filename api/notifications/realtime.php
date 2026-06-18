<?php
/**
 * Real-time Notification API
 * Returns unread notifications, messages, and NEW MATCHES for live updates
 * Enhanced with proper match detection and notification grouping
 */
session_start();
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/ErrorHandler.php';

ErrorHandler::setCorsHeaders();
// </CHANGE>

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$lastNotificationId = isset($_GET['last_notification_id']) ? (int)$_GET['last_notification_id'] : 0;
$lastMatchCheck = isset($_GET['last_match_check']) ? (int)$_GET['last_match_check'] : 0;
$lastMessageId = isset($_GET['last_message_id']) ? (int)$_GET['last_message_id'] : 0;

try {
    $response = [
        'success' => true,
        'data' => [
            'notifications' => [],
            'new_matches' => [],
            'new_messages' => [],
            'counts' => [
                'unread_notifications' => 0,
                'unread_messages' => 0,
                'total_matches' => 0,
                'new_matches_count' => 0
            ]
        ],
        'timestamps' => [
            'server_time' => time(),
            'last_notification_id' => $lastNotificationId,
            'last_match_check' => time(),
            'last_message_id' => $lastMessageId
        ]
    ];

    // 1. Get NEW notifications since last check
    if ($lastNotificationId > 0) {
        $stmt = $pdo->prepare("
            SELECT id, title, message, type, action_url, created_at, is_read
            FROM notifications 
            WHERE user_id = ? AND id > ?
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $stmt->execute([$userId, $lastNotificationId]);
    } else {
        $stmt = $pdo->prepare("
            SELECT id, title, message, type, action_url, created_at, is_read
            FROM notifications 
            WHERE user_id = ? AND is_read = 0
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $stmt->execute([$userId]);
    }
    $response['data']['notifications'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Update max notification ID
    if (!empty($response['data']['notifications'])) {
        $response['timestamps']['last_notification_id'] = max(array_column($response['data']['notifications'], 'id'));
    }

    // 2. Get unread notification count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    $response['data']['counts']['unread_notifications'] = (int)$stmt->fetchColumn();

    // 3. Get NEW messages since last check
    if ($lastMessageId > 0) {
        $stmt = $pdo->prepare("
            SELECT m.id, m.sender_id, m.content, m.created_at,
                   u.name as sender_name, u.profile_picture_url as sender_avatar
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.receiver_id = ? AND m.id > ?
            ORDER BY m.created_at DESC
            LIMIT 5
        ");
        $stmt->execute([$userId, $lastMessageId]);
        $response['data']['new_messages'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($response['data']['new_messages'])) {
            $response['timestamps']['last_message_id'] = max(array_column($response['data']['new_messages'], 'id'));
        }
    }

    // 4. Get unread messages count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    $response['data']['counts']['unread_messages'] = (int)$stmt->fetchColumn();

    // 5. Get NEW MATCHES - users who match this user's preferences
    // Check if user has an active transfer request
    $stmt = $pdo->prepare("
        SELECT tr.id, tr.current_region_id, tr.desired_region_id,
               GROUP_CONCAT(DISTINCT trd.region_id) as desired_regions
        FROM transfer_requests tr
        LEFT JOIN transfer_request_destinations trd ON tr.id = trd.request_id
        WHERE tr.user_id = ? AND tr.status = 'active'
        GROUP BY tr.id
        ORDER BY tr.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $userRequest = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($userRequest) {
        $desiredRegions = $userRequest['desired_regions'] ? explode(',', $userRequest['desired_regions']) : [];
        $currentRegionId = $userRequest['current_region_id'];
        
        if (!empty($desiredRegions)) {
            $placeholders = implode(',', array_fill(0, count($desiredRegions), '?'));
            
            // Find matches: users in my desired regions who want my current region
            $matchSql = "
                SELECT DISTINCT 
                    u.id as user_id,
                    u.name as user_name,
                    u.profile_picture_url,
                    u.gender,
                    u.role as user_role,
                    tr.id as request_id,
                    tr.created_at as request_date,
                    s.name as current_school_name,
                    r.name as current_region_name,
                    c.name as current_circuit_name,
                    CASE 
                        WHEN tr.current_region_id IN ($placeholders) 
                        AND EXISTS (
                            SELECT 1 FROM transfer_request_destinations trd2 
                            WHERE trd2.request_id = tr.id AND trd2.region_id = ?
                        )
                        THEN 1 ELSE 0 
                    END as is_perfect_match
                FROM transfer_requests tr
                JOIN users u ON tr.user_id = u.id
                LEFT JOIN profiles p ON u.id = p.user_id
                LEFT JOIN schools s ON p.current_school_id = s.id
                LEFT JOIN circuits c ON s.circuit_id = c.id
                LEFT JOIN regions r ON c.region_id = r.id
                WHERE tr.user_id != ?
                  AND tr.status = 'active'
                  AND (tr.expires_at IS NULL OR tr.expires_at > NOW())
                  AND tr.current_region_id IN ($placeholders)
            ";
            
            // Only get matches created/updated since last check if we have a timestamp
            if ($lastMatchCheck > 0) {
                $matchSql .= " AND tr.created_at > FROM_UNIXTIME(?)";
            }
            
            $matchSql .= " ORDER BY is_perfect_match DESC, tr.created_at DESC LIMIT 5";
            
            $params = array_merge(
                $desiredRegions, // for IN clause in CASE
                [$currentRegionId], // for EXISTS subquery
                [$userId], // exclude self
                $desiredRegions // for WHERE IN clause
            );
            
            if ($lastMatchCheck > 0) {
                $params[] = $lastMatchCheck;
            }
            
            $stmt = $pdo->prepare($matchSql);
            $stmt->execute($params);
            $response['data']['new_matches'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['data']['counts']['new_matches_count'] = count($response['data']['new_matches']);
        }
        
        // Get total match count for badge - v2.4.1: Use match_scores table with correct thresholds
        // Get user's plan to determine threshold
        require_once __DIR__ . '/../../includes/PlanHelper.php';
        $userPlan = PlanHelper::getUserPlan($pdo, $userId);
        $isPremium = PlanHelper::isPremium($userPlan);
        $isStandard = PlanHelper::isStandard($userPlan);
        // Premium: 65%, Standard: 50%, Free: 40% - aligned with /api/transfer/matches.php
        $minScore = $isPremium ? 65 : ($isStandard ? 50 : 40);
        
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT ms.id) as count 
            FROM match_scores ms
            INNER JOIN users ua ON ms.user_a_id = ua.id
            INNER JOIN users ub ON ms.user_b_id = ub.id
            INNER JOIN transfer_requests tra ON ms.request_a_id = tra.id
            INNER JOIN transfer_requests trb ON ms.request_b_id = trb.id
            WHERE (ms.user_a_id = ? OR ms.user_b_id = ?) 
            AND ms.user_a_id != ms.user_b_id
            AND ua.approval_status = 'approved'
            AND ub.approval_status = 'approved'
            AND tra.status = 'active'
            AND trb.status = 'active'
            AND UPPER(TRIM(ua.role)) = UPPER(TRIM(ub.role))
            AND ms.total_score >= ?
        ");
        $stmt->execute([$userId, $userId, $minScore]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $response['data']['counts']['total_matches'] = (int)($result['count'] ?? 0);
    }

    // 6. Get user's subscription for escrow badge
    $stmt = $pdo->prepare("SELECT selected_package FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $package = $stmt->fetchColumn();
    
    if (in_array($package, ['premium', 'ultimate'])) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM escrow_offers 
            WHERE (payer_id = ? OR payee_id = ?) 
            AND status IN ('pending', 'sent', 'accepted', 'payment_uploaded')
        ");
        $stmt->execute([$userId, $userId]);
        $response['data']['counts']['pending_escrow'] = (int)$stmt->fetchColumn();
    }

    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Realtime notifications error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error', 'error' => $e->getMessage()]);
}
