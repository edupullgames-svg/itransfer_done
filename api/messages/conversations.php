<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/MessageService.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $userId = Auth::id();
    $messageService = new MessageService($pdo);
    $conversations = $messageService->getConversations($userId);
    
    // Add profile pictures to each conversation
    foreach ($conversations as &$conv) {
        $stmt = $pdo->prepare("
            SELECT 
                u.profile_picture_url,
                u.avatar_url,
                u.gender
            FROM users u
            WHERE u.id = ?
        ");
        $stmt->execute([$conv['other_user_id']]);
        $profile = $stmt->fetch();
        
        if ($profile && (!empty($profile['profile_picture_url']) || !empty($profile['avatar_url']))) {
            $conv['other_user_avatar'] = $profile['avatar_url'] ?: $profile['profile_picture_url'];
        } else {
            $gender = strtolower($profile['gender'] ?? 'male');
            $conv['other_user_avatar'] = BASE_PATH . '/assets/images/avatars/' . $gender . '.webp';
        }
    }
    
    echo json_encode(['success' => true, 'conversations' => $conversations]);
    
} catch (Exception $e) {
    error_log("Conversations API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error loading conversations']);
}
?>
