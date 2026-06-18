<?php
class MessageService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getOrCreateConversation($user1Id, $user2Id) {
        // Ensure user1Id is smaller than user2Id to maintain uniqueness
        if ($user1Id > $user2Id) {
            $temp = $user1Id;
            $user1Id = $user2Id;
            $user2Id = $temp;
        }

        // Check if conversation exists
        $stmt = $this->pdo->prepare("
            SELECT id FROM conversations 
            WHERE user_1_id = ? AND user_2_id = ?
        ");
        $stmt->execute([$user1Id, $user2Id]);
        $conversation = $stmt->fetch();

        if ($conversation) {
            return $conversation['id'];
        }

        // Create new conversation
        $stmt = $this->pdo->prepare("
            INSERT INTO conversations (user_1_id, user_2_id) 
            VALUES (?, ?)
        ");
        $stmt->execute([$user1Id, $user2Id]);
        
        return $this->pdo->lastInsertId();
    }

    public function sendMessage($senderId, $receiverId, $content) {
        try {
            $this->pdo->beginTransaction();

            $conversationId = $this->getOrCreateConversation($senderId, $receiverId);

            $stmt = $this->pdo->prepare("
                INSERT INTO messages (conversation_id, sender_id, content) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$conversationId, $senderId, $content]);
            $messageId = $this->pdo->lastInsertId();

            // Update last_message_at
            $stmt = $this->pdo->prepare("
                UPDATE conversations 
                SET last_message_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmt->execute([$conversationId]);

            $this->pdo->commit();
            return ['success' => true, 'message_id' => $messageId, 'conversation_id' => $conversationId];
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function getConversations($userId) {
        $stmt = $this->pdo->prepare("
            SELECT 
                c.id as conversation_id,
                c.last_message_at,
                CASE 
                    WHEN c.user_1_id = ? THEN c.user_2_id 
                    ELSE c.user_1_id 
                END as other_user_id,
                u.name as other_user_name,
                (SELECT content FROM messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) as last_message,
                (SELECT COUNT(*) FROM messages WHERE conversation_id = c.id AND is_read = 0 AND sender_id != ?) as unread_count
            FROM conversations c
            JOIN users u ON (CASE WHEN c.user_1_id = ? THEN c.user_2_id ELSE c.user_1_id END) = u.id
            WHERE c.user_1_id = ? OR c.user_2_id = ?
            ORDER BY c.last_message_at DESC
        ");
        $stmt->execute([$userId, $userId, $userId, $userId, $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMessages($conversationId, $userId) {
        // Verify user is part of conversation
        $stmt = $this->pdo->prepare("
            SELECT id FROM conversations 
            WHERE id = ? AND (user_1_id = ? OR user_2_id = ?)
        ");
        $stmt->execute([$conversationId, $userId, $userId]);
        if (!$stmt->fetch()) {
            return [];
        }

        $stmt = $this->pdo->prepare("
            SELECT 
                m.*,
                u.name as sender_name
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.conversation_id = ?
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([$conversationId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markAsRead($conversationId, $userId) {
        $stmt = $this->pdo->prepare("
            UPDATE messages 
            SET is_read = 1 
            WHERE conversation_id = ? AND sender_id != ?
        ");
        return $stmt->execute([$conversationId, $userId]);
    }

    public function getUnreadCount($userId) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) 
            FROM messages m
            JOIN conversations c ON m.conversation_id = c.id
            WHERE (c.user_1_id = ? OR c.user_2_id = ?) 
            AND m.sender_id != ? 
            AND m.is_read = 0
        ");
        $stmt->execute([$userId, $userId, $userId]);
        return $stmt->fetchColumn();
    }

    public function userExists($userId) {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return (bool) $stmt->fetch();
    }
}
?>
