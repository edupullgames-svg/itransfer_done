<?php 
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';

if (!Auth::check()) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$user = Auth::user();
$userId = $user['id'];
$plan = PlanHelper::getUserPlan($pdo, $userId);
$theme = DashboardTheme::getTheme($plan);
$isPremium = ($plan === 'premium');
$isStandard = ($plan === 'standard');

require __DIR__ . '/../partials/header.php'; 
require_once __DIR__ . '/../partials/mobile-nav.php'; 
?>

<!-- Complete mobile-first redesign with WhatsApp/Telegram style -->
<div class="chat-page-container">
    <!-- Conversations Sidebar -->
    <div id="chat-sidebar" class="chat-sidebar">
        <div class="chat-sidebar-header">
            <h1 class="chat-sidebar-title">Messages</h1>
            <button class="chat-header-btn" title="Search">
                <i data-lucide="search" class="w-5 h-5"></i>
            </button>
        </div>
        
        <div class="chat-search-container">
            <i data-lucide="search" class="chat-search-icon"></i>
            <input 
                type="text" 
                id="search-conversations" 
                class="chat-search-input" 
                placeholder="Search conversations..." 
            />
        </div>

        <div id="conversations-list" class="conversations-list">
            <!-- Loading state -->
            <div class="conversations-loading">
                <div class="loading-skeleton"></div>
                <div class="loading-skeleton"></div>
                <div class="loading-skeleton"></div>
            </div>
        </div>
    </div>

    <!-- Chat Window -->
    <div id="chat-window" class="chat-window">
        <!-- Empty State -->
        <div id="chat-empty-state" class="chat-empty-state">
            <div class="empty-state-icon">
                <i data-lucide="message-circle" class="w-16 h-16"></i>
            </div>
            <h3 class="empty-state-title">Select a conversation</h3>
            <p class="empty-state-text">Choose a chat from the list to start messaging</p>
        </div>

        <!-- Active Chat -->
        <div id="chat-active" class="chat-active hidden">
            <!-- Chat Header -->
            <div class="chat-header">
                <button class="chat-back-btn" onclick="window.chatInterface.closeMobileChat()">
                    <i data-lucide="arrow-left" class="w-6 h-6"></i>
                </button>
                
                <div class="chat-header-user">
                    <div class="chat-header-avatar-wrapper">
                        <img id="chat-header-avatar" src="/placeholder.svg" alt="" class="chat-header-avatar" />
                        <span class="chat-header-status"></span>
                    </div>
                    <div>
                        <h3 id="chat-header-name" class="chat-header-name">User Name</h3>
                        <p id="chat-header-subtitle" class="chat-header-subtitle">Online</p>
                    </div>
                </div>

                <div class="chat-header-actions">
                    <?php if ($isPremium || $isStandard): ?>
                    <button id="btn-make-offer" class="chat-offer-btn hidden" onclick="window.chatInterface.openMakeOfferModal()">
                        <i data-lucide="gift" class="w-4 h-4"></i>
                        <span class="hidden sm:inline">Offer</span>
                    </button>
                    <?php endif; ?>
                    <button class="chat-header-btn" title="More options">
                        <i data-lucide="more-vertical" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <!-- Messages Container -->
            <div id="messages-container" class="messages-container" data-current-user-id="<?= $userId ?>">
                <!-- Messages will be loaded here -->
            </div>

            <!-- Chat Input -->
            <div class="chat-input-container">
                <form id="message-form" class="chat-input-form">
                    <button type="button" class="chat-attach-btn" title="Attach file">
                        <i data-lucide="paperclip" class="w-5 h-5"></i>
                    </button>
                    
                    <div class="chat-input-wrapper">
                        <textarea 
                            id="message-input" 
                            class="chat-input" 
                            placeholder="Type a message..."
                            rows="1"
                        ></textarea>
                    </div>
                    
                    <button type="submit" class="chat-send-btn">
                        <i data-lucide="send" class="w-5 h-5"></i>
                    </button>
                </form>
            </div>

            <!-- Scroll to Bottom Button -->
            <button id="scroll-to-bottom" class="scroll-to-bottom-btn hidden" onclick="window.chatInterface.scrollToBottom()">
                <i data-lucide="arrow-down" class="w-5 h-5"></i>
            </button>
        </div>
    </div>
</div>

<!-- Make Offer Modal -->
<?php if ($isPremium || $isStandard): ?>
<div id="make-offer-modal" class="modal-overlay hidden">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Make an Offer</h3>
            <button class="modal-close-btn" onclick="window.chatInterface.closeMakeOfferModal()">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="offer-form" class="modal-body">
            <input type="hidden" name="payee_id" id="offer-payee-id">
            <input type="hidden" name="conversation_id" id="offer-conversation-id">
            
            <div class="form-group">
                <label class="form-label">Offer Amount (N$)</label>
                <input 
                    type="number" 
                    name="amount" 
                    id="offer-amount" 
                    class="form-input" 
                    min="100" 
                    step="100" 
                    placeholder="10,000" 
                    required 
                />
                <p class="form-help">Minimum offer: N$ 100</p>
            </div>
            
            <div class="form-group">
                <label class="form-label">Message / Terms</label>
                <textarea 
                    name="notes" 
                    id="offer-notes" 
                    class="form-textarea" 
                    rows="3" 
                    placeholder="Explain your offer terms..."
                ></textarea>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="window.chatInterface.closeMakeOfferModal()">
                    Cancel
                </button>
                <button type="submit" class="btn-primary">
                    <i data-lucide="send" class="w-4 h-4"></i>
                    Send Offer
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<style>
/* Modern mobile-first chat design inspired by WhatsApp/Telegram */

.chat-page-container {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: #f0f2f5;
    display: flex;
    overflow: hidden;
}

/* Conversations Sidebar */
.chat-sidebar {
    width: 100%;
    background: white;
    display: flex;
    flex-direction: column;
    border-right: 1px solid #e5e7eb;
}

@media (min-width: 768px) {
    .chat-sidebar {
        width: 380px;
        flex-shrink: 0;
    }
    .chat-sidebar.mobile-hidden {
        display: flex;
    }
}

.chat-sidebar-header {
    padding: 16px 20px;
    background: white;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.chat-sidebar-title {
    font-size: 20px;
    font-weight: 700;
    color: #111827;
}

.chat-header-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6b7280;
    transition: all 0.2s;
}

.chat-header-btn:hover {
    background: #f3f4f6;
    color: #2563eb;
}

.chat-search-container {
    padding: 8px 16px;
    background: white;
    border-bottom: 1px solid #e5e7eb;
    position: relative;
}

.chat-search-icon {
    position: absolute;
    left: 28px;
    top: 50%;
    transform: translateY(-50%);
    width: 16px;
    height: 16px;
    color: #9ca3af;
}

.chat-search-input {
    width: 100%;
    padding: 10px 12px 10px 36px;
    background: #f3f4f6;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.2s;
}

.chat-search-input:focus {
    outline: none;
    background: #e5e7eb;
}

.conversations-list {
    flex: 1;
    overflow-y: auto;
    overscroll-behavior: contain;
}

.conversations-loading {
    padding: 16px;
}

.loading-skeleton {
    height: 72px;
    background: linear-gradient(90deg, #f3f4f6 25%, #e5e7eb 50%, #f3f4f6 75%);
    background-size: 200% 100%;
    animation: shimmer 1.5s infinite;
    border-radius: 8px;
    margin-bottom: 8px;
}

@keyframes shimmer {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

.conversation-item {
    padding: 12px 16px;
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
    transition: background 0.2s;
    border-bottom: 1px solid #f3f4f6;
}

.conversation-item:hover {
    background: #f9fafb;
}

.conversation-item.active {
    background: #eff6ff;
}

.conversation-avatar-wrapper {
    position: relative;
    flex-shrink: 0;
}

.conversation-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
}

.conversation-status {
    position: absolute;
    bottom: 0;
    right: 0;
    width: 12px;
    height: 12px;
    background: #10b981;
    border: 2px solid white;
    border-radius: 50%;
}

.conversation-content {
    flex: 1;
    min-width: 0;
}

.conversation-header {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin-bottom: 4px;
}

.conversation-name {
    font-weight: 600;
    color: #111827;
    font-size: 15px;
}

.conversation-time {
    font-size: 12px;
    color: #9ca3af;
}

.conversation-preview {
    font-size: 14px;
    color: #6b7280;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.conversation-unread {
    background: #2563eb;
    color: white;
    font-size: 12px;
    font-weight: 600;
    padding: 2px 6px;
    border-radius: 10px;
    min-width: 20px;
    text-align: center;
}

/* Chat Window */
.chat-window {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: #f0f2f5;
    position: relative;
}

@media (max-width: 767px) {
    .chat-window {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        transform: translateX(100%);
        transition: transform 0.3s ease;
        z-index: 10;
    }
    .chat-window.mobile-active {
        transform: translateX(0);
    }
}

.chat-empty-state {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 32px;
    text-align: center;
}

.empty-state-icon {
    width: 120px;
    height: 120px;
    background: linear-gradient(135deg, #dbeafe 0%, #e0e7ff 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 24px;
    color: #2563eb;
}

.empty-state-title {
    font-size: 24px;
    font-weight: 700;
    color: #111827;
    margin-bottom: 8px;
}

.empty-state-text {
    font-size: 16px;
    color: #6b7280;
}

.chat-active {
    display: flex;
    flex-direction: column;
    height: 100%;
}

/* Chat Header */
.chat-header {
    background: white;
    padding: 12px 16px;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    align-items: center;
    gap: 12px;
}

.chat-back-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6b7280;
    transition: all 0.2s;
}

.chat-back-btn:hover {
    background: #f3f4f6;
}

@media (min-width: 768px) {
    .chat-back-btn {
        display: none;
    }
}

.chat-header-user {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 12px;
}

.chat-header-avatar-wrapper {
    position: relative;
}

.chat-header-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
}

.chat-header-status {
    position: absolute;
    bottom: 0;
    right: 0;
    width: 10px;
    height: 10px;
    background: #10b981;
    border: 2px solid white;
    border-radius: 50%;
}

.chat-header-name {
    font-weight: 600;
    font-size: 16px;
    color: #111827;
}

.chat-header-subtitle {
    font-size: 13px;
    color: #10b981;
}

.chat-header-actions {
    display: flex;
    align-items: center;
    gap: 4px;
}

.chat-offer-btn {
    padding: 8px 12px;
    background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
    color: white;
    border-radius: 20px;
    font-size: 14px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s;
}

.chat-offer-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(251, 191, 36, 0.4);
}

/* Messages Container */
.messages-container {
    flex: 1;
    overflow-y: auto;
    padding: 16px;
    background: #efeae2;
    background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23d1d5db' fill-opacity='0.1'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    overscroll-behavior: contain;
}

.message-group {
    margin-bottom: 12px;
}

.message-group.sent {
    display: flex;
    justify-content: flex-end;
}

.message-bubble {
    max-width: 65%;
    padding: 8px 12px;
    border-radius: 8px;
    font-size: 14px;
    line-height: 1.5;
    word-wrap: break-word;
    position: relative;
    animation: messageSlideIn 0.3s ease;
}

@keyframes messageSlideIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.message-group.received .message-bubble {
    background: white;
    border-radius: 0 8px 8px 8px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
}

.message-group.sent .message-bubble {
    background: #dcf8c6;
    border-radius: 8px 0 8px 8px;
}

.message-time {
    font-size: 11px;
    color: #667781;
    margin-top: 4px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 4px;
}

.message-checkmarks {
    color: #53bdeb;
}

.typing-indicator {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 12px 16px;
    background: white;
    border-radius: 18px;
    width: fit-content;
}

.typing-dot {
    width: 8px;
    height: 8px;
    background: #90949c;
    border-radius: 50%;
    animation: typingAnimation 1.4s infinite;
}

.typing-dot:nth-child(2) {
    animation-delay: 0.2s;
}

.typing-dot:nth-child(3) {
    animation-delay: 0.4s;
}

@keyframes typingAnimation {
    0%, 60%, 100% {
        transform: translateY(0);
    }
    30% {
        transform: translateY(-10px);
    }
}

/* Chat Input */
.chat-input-container {
    background: white;
    padding: 8px 16px;
    border-top: 1px solid #e5e7eb;
}

.chat-input-form {
    display: flex;
    align-items: flex-end;
    gap: 8px;
}

.chat-attach-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6b7280;
    transition: all 0.2s;
    flex-shrink: 0;
}

.chat-attach-btn:hover {
    background: #f3f4f6;
    color: #2563eb;
}

.chat-input-wrapper {
    flex: 1;
    background: #f3f4f6;
    border-radius: 20px;
    padding: 8px 16px;
}

.chat-input {
    width: 100%;
    background: transparent;
    border: none;
    outline: none;
    font-size: 15px;
    color: #111827;
    resize: none;
    max-height: 120px;
}

.chat-input::placeholder {
    color: #9ca3af;
}

.chat-send-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #2563eb;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
    flex-shrink: 0;
}

.chat-send-btn:hover {
    background: #1d4ed8;
    transform: scale(1.05);
}

.chat-send-btn:active {
    transform: scale(0.95);
}

/* Scroll to Bottom Button */
.scroll-to-bottom-btn {
    position: absolute;
    bottom: 80px;
    right: 24px;
    width: 44px;
    height: 44px;
    background: white;
    border-radius: 50%;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6b7280;
    transition: all 0.2s;
    z-index: 5;
}

.scroll-to-bottom-btn:hover {
    background: #f3f4f6;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

/* Modal Styles */
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 50;
    padding: 16px;
}

.modal-content {
    background: white;
    border-radius: 16px;
    max-width: 500px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
}

.modal-header {
    padding: 20px 24px;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.modal-title {
    font-size: 20px;
    font-weight: 700;
    color: #111827;
}

.modal-close-btn {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6b7280;
    transition: all 0.2s;
}

.modal-close-btn:hover {
    background: #f3f4f6;
}

.modal-body {
    padding: 24px;
}

.form-group {
    margin-bottom: 20px;
}

.form-label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 8px;
}

.form-input,
.form-textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 15px;
    transition: all 0.2s;
}

.form-input:focus,
.form-textarea:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.form-help {
    font-size: 13px;
    color: #6b7280;
    margin-top: 6px;
}

.modal-footer {
    display: flex;
    gap: 12px;
    padding-top: 20px;
}

.btn-secondary,
.btn-primary {
    flex: 1;
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 15px;
    font-weight: 600;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.btn-secondary {
    background: #f3f4f6;
    color: #374151;
}

.btn-secondary:hover {
    background: #e5e7eb;
}

.btn-primary {
    background: #2563eb;
    color: white;
}

.btn-primary:hover {
    background: #1d4ed8;
}

/* Utility Classes */
.hidden {
    display: none !important;
}

/* Custom Scrollbar */
.conversations-list::-webkit-scrollbar,
.messages-container::-webkit-scrollbar,
.modal-content::-webkit-scrollbar {
    width: 6px;
}

.conversations-list::-webkit-scrollbar-track,
.messages-container::-webkit-scrollbar-track,
.modal-content::-webkit-scrollbar-track {
    background: transparent;
}

.conversations-list::-webkit-scrollbar-thumb,
.messages-container::-webkit-scrollbar-thumb,
.modal-content::-webkit-scrollbar-thumb {
    background: rgba(0, 0, 0, 0.2);
    border-radius: 3px;
}

.conversations-list::-webkit-scrollbar-thumb:hover,
.messages-container::-webkit-scrollbar-thumb:hover,
.modal-content::-webkit-scrollbar-thumb:hover {
    background: rgba(0, 0, 0, 0.3);
}
</style>

<script src="<?= BASE_PATH ?>/assets/js/chat-interface.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.chatInterface = new ChatInterface({
        userId: <?= $userId ?>,
        isPremium: <?= $isPremium ? 'true' : 'false' ?>,
        isStandard: <?= $isStandard ? 'true' : 'false' ?>
    });
    lucide.createIcons();
});
</script>

<?php require __DIR__ . '/../partials/footer.php'; ?>
