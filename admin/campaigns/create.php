<?php
/**
 * Admin Create Campaign Page - Enhanced with Rich Text Editor
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Create Email Campaign')
       ->setPageDescription('Create a new email marketing campaign')
       ->setSidebarActive('campaigns')
       ->addBreadcrumb('Email Campaigns', BASE_PATH . '/admin/campaigns/index.php')
       ->addBreadcrumb('Create Campaign');

// Handle form submission
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $name = trim($_POST['name'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $bodyHtml = trim($_POST['body_html'] ?? '');
        $campaignType = $_POST['campaign_type'] ?? 'promotional';
        $targetSegment = $_POST['target_segment'] ?? 'all';
        
        if (empty($name) || empty($subject) || empty($bodyHtml)) {
            throw new Exception('Name, subject, and body are required');
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO email_campaigns (name, subject, body_html, campaign_type, target_segment, created_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$name, $subject, $bodyHtml, $campaignType, $targetSegment, $adminUser['id']]);
        
        $message = 'Campaign created successfully';
        $messageType = 'success';
        
        // Redirect to campaigns list
        header('Location: ' . BASE_PATH . '/admin/campaigns/index.php?created=1');
        exit;
        
    } catch (Exception $e) {
        error_log("Create campaign error: " . $e->getMessage());
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<style>
    :root {
        --brand-blue: #005596;
        --brand-orange: #F39C12;
        --brand-dark: #003D6B;
    }
    
    .brand-btn-primary {
        background: linear-gradient(135deg, var(--brand-blue) 0%, var(--brand-dark) 100%);
    }
    
    .brand-btn-primary:hover {
        background: linear-gradient(135deg, var(--brand-dark) 0%, #002447 100%);
    }
    
    .brand-accent {
        color: var(--brand-orange);
    }
</style>

<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">

<div class="max-w-4xl">
    <?php if ($message): ?>
    <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
        <div class="flex items-center gap-2">
            <i data-lucide="<?= $messageType === 'success' ? 'check-circle' : 'alert-circle' ?>" class="w-5 h-5"></i>
            <span class="font-semibold"><?= htmlspecialchars($message) ?></span>
        </div>
    </div>
    <?php endif; ?>

    <form method="POST" id="campaignForm" class="space-y-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-6">Campaign Details</h3>
            
            <div class="space-y-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Campaign Name *</label>
                    <input type="text" name="name" required placeholder="e.g., Monthly Newsletter" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email Subject *</label>
                    <input type="text" name="subject" required placeholder="e.g., Your Monthly Update from iTransfer" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Campaign Type</label>
                        <select name="campaign_type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="promotional">Promotional</option>
                            <option value="newsletter">Newsletter</option>
                            <option value="announcement">Announcement</option>
                            <option value="transactional">Transactional</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Target Segment</label>
                        <select name="target_segment" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="all">All Users</option>
                            <option value="teachers">Teachers Only</option>
                            <option value="premium">Premium Users</option>
                            <option value="free">Free Users</option>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email Body *</label>
                    <p class="text-xs text-gray-500 mb-2">Use {{name}} and {{email}} for personalization. Format your email with bold, italic, lists, and more.</p>
                    
                    <div id="editor-container" class="bg-white border border-gray-300 rounded-lg" style="min-height: 400px;">
                        <div id="toolbar" class="border-b border-gray-200">
                            <span class="ql-formats">
                                <select class="ql-header">
                                    <option value="1">Heading 1</option>
                                    <option value="2">Heading 2</option>
                                    <option value="3">Heading 3</option>
                                    <option selected>Normal</option>
                                </select>
                            </span>
                            <span class="ql-formats">
                                <button class="ql-bold"></button>
                                <button class="ql-italic"></button>
                                <button class="ql-underline"></button>
                                <button class="ql-strike"></button>
                            </span>
                            <span class="ql-formats">
                                <select class="ql-color"></select>
                                <select class="ql-background"></select>
                            </span>
                            <span class="ql-formats">
                                <button class="ql-list" value="ordered"></button>
                                <button class="ql-list" value="bullet"></button>
                                <select class="ql-align"></select>
                            </span>
                            <span class="ql-formats">
                                <button class="ql-link"></button>
                                <button class="ql-image"></button>
                            </span>
                            <span class="ql-formats">
                                <button class="ql-clean"></button>
                            </span>
                            <span class="ql-formats">
                                <button type="button" onclick="insertEmoji()" title="Insert Emoji">😊</button>
                            </span>
                        </div>
                        <div id="editor" style="min-height: 350px; max-height: 500px; overflow-y: auto;">
                            <h1>Hello {{name}},</h1>
                            <p><br></p>
                            <p>Welcome to iTransfer Namibia! We're excited to have you on board.</p>
                            <p><br></p>
                            <p>Best regards,</p>
                            <p><strong>The iTransfer Team</strong></p>
                        </div>
                    </div>
                    
                    <textarea name="body_html" id="body_html" style="display:none;" required></textarea>
                </div>
            </div>
        </div>
        
        <div class="flex justify-end gap-4">
            <a href="<?= BASE_PATH ?>/admin/campaigns/index.php" class="px-6 py-3 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-8 py-3 brand-btn-primary text-white font-bold rounded-lg transition-all flex items-center gap-2 shadow-md hover:shadow-lg">
                <i data-lucide="plus" class="w-5 h-5"></i>
                Create Campaign
            </button>
        </div>
    </form>
</div>

<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
<script>
    let quill = new Quill('#editor', {
        theme: 'snow',
        modules: {
            toolbar: '#toolbar'
        },
        placeholder: 'Write your email content here...'
    });

    // Sync Quill content to hidden textarea before form submission
    document.getElementById('campaignForm').addEventListener('submit', function(e) {
        const html = quill.root.innerHTML;
        document.getElementById('body_html').value = html;
    });

    // Emoji picker functionality
    function insertEmoji() {
        const emojis = ['😊', '👍', '🎉', '📧', '🚀', '💼', '📚', '✅', '❤️', '🌟', '💡', '🎓', '👨‍🏫', '👩‍🏫', '📝', '🏫', '📊', '🎯', '🔔', '⭐'];
        
        const emojiMenu = document.createElement('div');
        emojiMenu.className = 'absolute bg-white border border-gray-300 rounded-lg shadow-lg p-2 grid grid-cols-10 gap-1 z-50';
        emojiMenu.style.top = '50%';
        emojiMenu.style.left = '50%';
        emojiMenu.style.transform = 'translate(-50%, -50%)';
        emojiMenu.style.maxWidth = '350px';
        
        emojis.forEach(emoji => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = emoji;
            btn.className = 'text-2xl hover:bg-gray-100 rounded p-1 cursor-pointer';
            btn.onclick = () => {
                const range = quill.getSelection(true);
                quill.insertText(range.index, emoji);
                quill.setSelection(range.index + emoji.length);
                document.body.removeChild(emojiMenu);
            };
            emojiMenu.appendChild(btn);
        });
        
        // Close on click outside
        const overlay = document.createElement('div');
        overlay.className = 'fixed inset-0 z-40';
        overlay.onclick = () => {
            document.body.removeChild(emojiMenu);
            document.body.removeChild(overlay);
        };
        
        document.body.appendChild(overlay);
        document.body.appendChild(emojiMenu);
    }
</script>

<?php $layout->renderFooter(); ?>
