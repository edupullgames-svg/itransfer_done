<?php
/**
 * Messages Page - Conversation List & Chat
 * Plan-aware with message limits for Free users
 */

// Get user data
$user = $auth->user();
$userId = $user['id'];
$userRole = $user['role'] ?? 'Teacher';
$userPlan = PlanHelper::getCurrentPlan($user);

// Plan colors
$planColors = [
    'Free' => ['gradient' => 'from-gray-500 to-gray-600'],
    'Standard' => ['gradient' => 'from-blue-500 to-blue-600'],
    'Premium' => ['gradient' => 'from-amber-500 to-yellow-500']
];
$planColor = $planColors[$userPlan] ?? $planColors['Free'];

// Get message limits for Free plan
$isFree = $userPlan === 'Free';
$messageLimit = 5;
$messagesUsed = 0;

if ($isFree) {
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) FROM messages 
        WHERE sender_id = ? 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $countStmt->execute([$userId]);
    $messagesUsed = (int)$countStmt->fetchColumn();
}

$messagesRemaining = max(0, $messageLimit - $messagesUsed);
$canSendMessages = !$isFree || $messagesRemaining > 0;

// Get conversations
$conversationsStmt = $pdo->prepare("
    SELECT 
        c.*,
        u.id as other_user_id,
        u.name as other_user_name,
        u.avatar as other_user_avatar,
        u.role as other_user_role,
        (SELECT content FROM messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) as last_message_time,
        (SELECT COUNT(*) FROM messages WHERE conversation_id = c.id AND sender_id != ? AND is_read = 0) as unread_count
    FROM conversations c
    JOIN users u ON (c.user1_id = u.id OR c.user2_id = u.id) AND u.id != ?
    WHERE c.user1_id = ? OR c.user2_id = ?
    ORDER BY last_message_time DESC
");
$conversationsStmt->execute([$userId, $userId, $userId, $userId]);
$conversations = $conversationsStmt->fetchAll(PDO::FETCH_ASSOC);

// Role colors (including new staff roles)
$roleColors = [
    'Teacher' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-700'],
    'HOD' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-700'],
    'Principal' => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-700'],
    'Deputy_Principal' => ['bg' => 'bg-cyan-100', 'text' => 'text-cyan-700'],
    'Secretary' => ['bg' => 'bg-rose-100', 'text' => 'text-rose-700'],
    'Catering_Matron' => ['bg' => 'bg-amber-100', 'text' => 'text-amber-700'],
    'Chief_Matron' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-700'],
    'Household_Matron' => ['bg' => 'bg-teal-100', 'text' => 'text-teal-700'],
    'Childcare_Matron' => ['bg' => 'bg-pink-100', 'text' => 'text-pink-700'],
    'Cleaner' => ['bg' => 'bg-green-100', 'text' => 'text-green-700'],
    'Clerk' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700']
];

// Get selected conversation if any
$selectedConversationId = $_GET['id'] ?? null;
$selectedConversation = null;
$messages = [];

if ($selectedConversationId) {
    // Verify user is part of conversation
    $convStmt = $pdo->prepare("
        SELECT c.*, 
            u.id as other_user_id, u.name as other_user_name, u.avatar as other_user_avatar, u.role as other_user_role
        FROM conversations c
        JOIN users u ON (c.user1_id = u.id OR c.user2_id = u.id) AND u.id != ?
        WHERE c.id = ? AND (c.user1_id = ? OR c.user2_id = ?)
    ");
    $convStmt->execute([$userId, $selectedConversationId, $userId, $userId]);
    $selectedConversation = $convStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($selectedConversation) {
        // Get messages
        $msgStmt = $pdo->prepare("
            SELECT m.*, u.name as sender_name, u.avatar as sender_avatar
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.conversation_id = ?
            ORDER BY m.created_at ASC
        ");
        $msgStmt->execute([$selectedConversationId]);
        $messages = $msgStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Mark as read
        $updateStmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id != ?");
        $updateStmt->execute([$selectedConversationId, $userId]);
    }
}
?>

<div class="dashboard-messages h-[calc(100vh-8rem)]">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 h-full flex overflow-hidden">
        <!-- Conversations Sidebar -->
        <div class="w-full sm:w-80 border-r border-gray-100 flex flex-col <?= $selectedConversation ? 'hidden sm:flex' : '' ?>">
            <!-- Header -->
            <div class="px-4 py-3 border-b border-gray-100">
                <div class="flex items-center justify-between">
                    <h1 class="text-lg font-semibold text-gray-900">Messages</h1>
                    <?php if ($isFree): ?>
                        <span class="text-xs text-gray-500"><?= $messagesRemaining ?>/<?= $messageLimit ?> left</span>
                    <?php endif; ?>
                </div>
                
                <!-- Search -->
                <div class="mt-3 relative">
                    <input type="text" id="search-conversations" placeholder="Search conversations..."
                        class="w-full pl-9 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>
            
            <!-- Conversations List -->
            <div class="flex-1 overflow-y-auto">
                <?php if (empty($conversations)): ?>
                    <div class="p-8 text-center">
                        <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                            </svg>
                        </div>
                        <p class="text-sm text-gray-500">No conversations yet</p>
                        <p class="text-xs text-gray-400 mt-1">Start by messaging someone from the browse page</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($conversations as $conv): 
                        $isSelected = $selectedConversationId == $conv['id'];
                        $otherRoleColor = $roleColors[$conv['other_user_role']] ?? $roleColors['Teacher'];
                    ?>
                        <a href="<?= BASE_PATH ?>/dashboard/chat?id=<?= $conv['id'] ?>" 
                            class="flex items-center gap-3 p-4 hover:bg-gray-50 transition-colors <?= $isSelected ? 'bg-blue-50 border-l-2 border-blue-500' : '' ?>">
                            <div class="relative flex-shrink-0">
                                <div class="w-12 h-12 rounded-full overflow-hidden bg-gray-100">
                                    <?php if (!empty($conv['other_user_avatar'])): ?>
                                        <img src="<?= htmlspecialchars($conv['other_user_avatar']) ?>" alt="" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-blue-500 to-blue-600 text-white font-bold">
                                            <?= strtoupper(substr($conv['other_user_name'] ?? 'U', 0, 1)) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php if ($conv['unread_count'] > 0): ?>
                                    <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center">
                                        <?= min($conv['unread_count'], 9) ?><?= $conv['unread_count'] > 9 ? '+' : '' ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-1">
                                    <h3 class="font-medium text-gray-900 truncate"><?= htmlspecialchars($conv['other_user_name']) ?></h3>
                                    <span class="text-xs text-gray-400"><?= $conv['last_message_time'] ? date('M j', strtotime($conv['last_message_time'])) : '' ?></span>
                                </div>
                                <p class="text-sm text-gray-500 truncate"><?= htmlspecialchars($conv['last_message'] ?? 'No messages yet') ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Chat Area -->
        <div class="flex-1 flex flex-col <?= !$selectedConversation ? 'hidden sm:flex' : '' ?>">
            <?php if ($selectedConversation): ?>
                <!-- Chat Header -->
                <div class="px-4 py-3 border-b border-gray-100 flex items-center gap-3">
                    <a href="<?= BASE_PATH ?>/dashboard/chat" class="sm:hidden text-gray-500 hover:text-gray-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </a>
                    <div class="w-10 h-10 rounded-full overflow-hidden bg-gray-100 flex-shrink-0">
                        <?php if (!empty($selectedConversation['other_user_avatar'])): ?>
                            <img src="<?= htmlspecialchars($selectedConversation['other_user_avatar']) ?>" alt="" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-blue-500 to-blue-600 text-white font-bold">
                                <?= strtoupper(substr($selectedConversation['other_user_name'] ?? 'U', 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1">
                        <h2 class="font-medium text-gray-900"><?= htmlspecialchars($selectedConversation['other_user_name']) ?></h2>
                        <span class="text-xs <?= $roleColors[$selectedConversation['other_user_role']]['text'] ?? 'text-gray-500' ?>">
                            <?= $selectedConversation['other_user_role'] ?>
                        </span>
                    </div>
                    <a href="<?= BASE_PATH ?>/dashboard/profile-view?user_id=<?= $selectedConversation['other_user_id'] ?>" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </a>
                </div>
                
                <!-- Messages -->
                <div class="flex-1 overflow-y-auto p-4 space-y-4" id="messages-container">
                    <?php foreach ($messages as $msg): 
                        $isOwn = $msg['sender_id'] == $userId;
                    ?>
                        <div class="flex <?= $isOwn ? 'justify-end' : 'justify-start' ?>">
                            <div class="max-w-[75%] <?= $isOwn ? 'order-2' : '' ?>">
                                <div class="<?= $isOwn ? 'bg-blue-500 text-white' : 'bg-gray-100 text-gray-900' ?> rounded-2xl px-4 py-2">
                                    <p class="text-sm whitespace-pre-wrap"><?= nl2br(htmlspecialchars($msg['content'])) ?></p>
                                </div>
                                <p class="text-xs text-gray-400 mt-1 <?= $isOwn ? 'text-right' : '' ?>">
                                    <?= date('M j, g:i A', strtotime($msg['created_at'])) ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Message Input -->
                <div class="px-4 py-3 border-t border-gray-100">
                    <?php if (!$canSendMessages): ?>
                        <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-center">
                            <p class="text-sm text-amber-800 mb-2">You've reached your monthly message limit</p>
                            <a href="/pricing" class="inline-flex items-center px-4 py-1.5 bg-amber-500 text-white text-sm font-medium rounded-lg hover:bg-amber-600 transition-colors">
                                Upgrade for Unlimited
                            </a>
                        </div>
                    <?php else: ?>
                        <form id="message-form" class="flex items-end gap-2">
                            <input type="hidden" name="conversation_id" value="<?= $selectedConversationId ?>">
                            <input type="hidden" name="recipient_id" value="<?= $selectedConversation['other_user_id'] ?>">
                            <div class="flex-1">
                                <textarea name="content" rows="1" placeholder="Type a message..." required
                                    class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors resize-none"
                                    id="message-input"></textarea>
                            </div>
                            <button type="submit" class="p-2.5 bg-blue-500 text-white rounded-xl hover:bg-blue-600 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                </svg>
                            </button>
                        </form>
                        <?php if ($isFree): ?>
                            <p class="text-xs text-gray-400 mt-2 text-center"><?= $messagesRemaining ?> messages remaining this month</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Empty State -->
                <div class="flex-1 flex items-center justify-center p-8">
                    <div class="text-center">
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                            </svg>
                        </div>
                        <h3 class="font-medium text-gray-900 mb-1">Select a conversation</h3>
                        <p class="text-sm text-gray-500">Choose from your existing conversations or start a new one</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const messagesContainer = document.getElementById('messages-container');
    const messageForm = document.getElementById('message-form');
    const messageInput = document.getElementById('message-input');
    
    // Scroll to bottom
    if (messagesContainer) {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }
    
    // Auto-resize textarea
    messageInput?.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    });
    
    // Send message
    messageForm?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const content = formData.get('content').trim();
        
        if (!content) return;
        
        // Optimistic UI update
        const tempMsg = document.createElement('div');
        tempMsg.className = 'flex justify-end';
        tempMsg.innerHTML = `
            <div class="max-w-[75%] order-2">
                <div class="bg-blue-500 text-white rounded-2xl px-4 py-2">
                    <p class="text-sm whitespace-pre-wrap">${content.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</p>
                </div>
                <p class="text-xs text-gray-400 mt-1 text-right">Sending...</p>
            </div>
        `;
        messagesContainer?.appendChild(tempMsg);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
        
        messageInput.value = '';
        messageInput.style.height = 'auto';
        
        try {
            const response = await fetch('/api/messages/send', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            
            if (data.success) {
                tempMsg.querySelector('.text-gray-400').textContent = 'Just now';
            } else {
                tempMsg.remove();
                showToast(data.error || 'Failed to send message', 'error');
            }
        } catch (err) {
            tempMsg.remove();
            showToast('Failed to send message', 'error');
        }
    });
    
    // Search conversations
    const searchInput = document.getElementById('search-conversations');
    searchInput?.addEventListener('input', function() {
        const query = this.value.toLowerCase();
        document.querySelectorAll('[href^="<?= BASE_PATH ?>/dashboard/chat?id="]').forEach(conv => {
            const name = conv.querySelector('h3')?.textContent.toLowerCase() || '';
            conv.style.display = name.includes(query) ? '' : 'none';
        });
    });
});
</script>
