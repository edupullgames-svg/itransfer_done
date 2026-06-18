<?php
/**
 * Documents Management Page
 * Allows users to upload, view, replace and download their documents
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';

// Ensure user is logged in
if (!Auth::check()) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$user = Auth::user();
$userId = Auth::id();
$theme = DashboardTheme::getTheme($userId, $pdo);

// Get plan info
$isPremium = PlanHelper::isPremium($userId, $pdo);
$isStandard = PlanHelper::isStandard($userId, $pdo);
$isFree = !$isPremium && !$isStandard;

// Document types configuration
$documentTypes = [
    'cv' => ['label' => 'Curriculum Vitae', 'icon' => 'file-text', 'required' => true],
    'id_copy' => ['label' => 'ID Copy', 'icon' => 'credit-card', 'required' => true],
    'qualifications' => ['label' => 'Qualifications', 'icon' => 'graduation-cap', 'required' => true],
    'proof_of_employment' => ['label' => 'Proof of Employment', 'icon' => 'briefcase', 'required' => true],
    'transfer_letter' => ['label' => 'Transfer Request Letter', 'icon' => 'file-signature', 'required' => false],
    'other' => ['label' => 'Other Documents', 'icon' => 'folder', 'required' => false]
];

// Page Title
$pageTitle = "My Documents";

include __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen <?= $theme['pageBg'] ?>">
    <div class="flex">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <main class="flex-1 p-4 md:p-6 lg:p-8 pb-24 md:pb-8">
            <!-- Page Header -->
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold <?= $theme['textPrimary'] ?>">My Documents</h1>
                        <p class="text-sm <?= $theme['textMuted'] ?> mt-1">
                            Upload and manage your professional documents
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span id="uploadProgress" class="hidden text-sm <?= $theme['textMuted'] ?>">
                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin inline"></i>
                            Uploading...
                        </span>
                    </div>
                </div>
            </div>

            <!-- Profile Completion Banner -->
            <div id="completionBanner" class="mb-6 <?= $theme['cardBg'] ?> rounded-xl p-4 border <?= $theme['cardBorder'] ?> shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-gradient-to-br <?= $isPremium ? 'from-amber-500 to-amber-600' : ($isStandard ? 'from-blue-500 to-blue-600' : 'from-teal-500 to-teal-600') ?> flex items-center justify-center text-white">
                        <i data-lucide="folder-check" class="w-6 h-6"></i>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium <?= $theme['textPrimary'] ?>">Document Completion</span>
                            <span id="completionPercent" class="text-sm font-bold <?= $isPremium ? 'text-amber-500' : ($isStandard ? 'text-blue-600' : 'text-teal-600') ?>">0%</span>
                        </div>
                        <div class="w-full h-2 bg-gray-200 rounded-full overflow-hidden">
                            <div id="completionBar" class="h-full bg-gradient-to-r <?= $isPremium ? 'from-amber-500 to-amber-400' : ($isStandard ? 'from-blue-600 to-blue-400' : 'from-teal-600 to-teal-400') ?> transition-all duration-500" style="width: 0%"></div>
                        </div>
                        <p id="completionMessage" class="text-xs <?= $theme['textMuted'] ?> mt-1">Loading documents...</p>
                    </div>
                </div>
            </div>

            <!-- Documents Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($documentTypes as $type => $config): ?>
                <div id="doc-<?= $type ?>" class="<?= $theme['cardBg'] ?> rounded-xl border <?= $theme['cardBorder'] ?> shadow-sm overflow-hidden group hover:shadow-md transition-shadow">
                    <!-- Document Header -->
                    <div class="p-4 border-b <?= $theme['cardBorder'] ?> flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg <?= $isPremium ? 'bg-amber-500/20 text-amber-500' : ($isStandard ? 'bg-blue-500/20 text-blue-600' : 'bg-teal-500/20 text-teal-600') ?> flex items-center justify-center">
                            <i data-lucide="<?= $config['icon'] ?>" class="w-5 h-5"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="font-medium <?= $theme['textPrimary'] ?> text-sm"><?= $config['label'] ?></h3>
                            <?php if ($config['required']): ?>
                            <span class="text-xs text-red-500">Required</span>
                            <?php else: ?>
                            <span class="text-xs <?= $theme['textMuted'] ?>">Optional</span>
                            <?php endif; ?>
                        </div>
                        <div id="status-<?= $type ?>" class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center">
                            <i data-lucide="circle" class="w-4 h-4 text-gray-400"></i>
                        </div>
                    </div>

                    <!-- Document Content -->
                    <div id="content-<?= $type ?>" class="p-4">
                        <!-- Empty State (shown when no document) -->
                        <div class="empty-state text-center py-6">
                            <div class="w-16 h-16 rounded-full bg-gray-100 flex items-center justify-center mx-auto mb-3">
                                <i data-lucide="upload" class="w-8 h-8 text-gray-400"></i>
                            </div>
                            <p class="text-sm <?= $theme['textMuted'] ?> mb-4">No document uploaded</p>
                            <label class="inline-flex items-center gap-2 px-4 py-2 <?= $isPremium ? 'bg-amber-500 hover:bg-amber-600' : ($isStandard ? 'bg-blue-600 hover:bg-blue-700' : 'bg-teal-600 hover:bg-teal-700') ?> text-white rounded-lg cursor-pointer transition-colors text-sm font-medium">
                                <i data-lucide="upload" class="w-4 h-4"></i>
                                Upload
                                <input type="file" class="hidden" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp" onchange="uploadDocument('<?= $type ?>', this)">
                            </label>
                        </div>

                        <!-- Document Info (shown when document exists) -->
                        <div class="document-info hidden">
                            <div class="flex items-start gap-3 mb-4">
                                <div class="w-12 h-12 rounded-lg bg-gray-100 flex items-center justify-center flex-shrink-0">
                                    <i data-lucide="file" class="w-6 h-6 text-gray-500"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium <?= $theme['textPrimary'] ?> truncate doc-filename">filename.pdf</p>
                                    <p class="text-xs <?= $theme['textMuted'] ?> doc-meta">Uploaded on Jan 1, 2025</p>
                                    <div class="flex items-center gap-1 mt-1 doc-verified hidden">
                                        <i data-lucide="badge-check" class="w-3 h-3 text-green-500"></i>
                                        <span class="text-xs text-green-600">Verified</span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <button onclick="viewDocument('<?= $type ?>')" class="flex-1 flex items-center justify-center gap-1.5 px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm transition-colors">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                    View
                                </button>
                                <button onclick="downloadDocument('<?= $type ?>')" class="flex-1 flex items-center justify-center gap-1.5 px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm transition-colors">
                                    <i data-lucide="download" class="w-4 h-4"></i>
                                    Download
                                </button>
                                <label class="flex items-center justify-center gap-1.5 px-3 py-2 <?= $isPremium ? 'bg-amber-500 hover:bg-amber-600' : ($isStandard ? 'bg-blue-600 hover:bg-blue-700' : 'bg-teal-600 hover:bg-teal-700') ?> text-white rounded-lg cursor-pointer transition-colors">
                                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                    <input type="file" class="hidden" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp" onchange="uploadDocument('<?= $type ?>', this)">
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Tips Section -->
            <div class="mt-8 <?= $theme['cardBg'] ?> rounded-xl border <?= $theme['cardBorder'] ?> p-6">
                <h3 class="font-semibold <?= $theme['textPrimary'] ?> mb-4 flex items-center gap-2">
                    <i data-lucide="lightbulb" class="w-5 h-5 <?= $isPremium ? 'text-amber-500' : ($isStandard ? 'text-blue-600' : 'text-teal-600') ?>"></i>
                    Document Tips
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm <?= $theme['textMuted'] ?>">
                    <div class="flex items-start gap-3">
                        <i data-lucide="check-circle" class="w-4 h-4 mt-0.5 text-green-500 flex-shrink-0"></i>
                        <span>Accepted formats: PDF, DOC, DOCX, JPG, PNG, WEBP</span>
                    </div>
                    <div class="flex items-start gap-3">
                        <i data-lucide="check-circle" class="w-4 h-4 mt-0.5 text-green-500 flex-shrink-0"></i>
                        <span>Maximum file size: 10MB per document</span>
                    </div>
                    <div class="flex items-start gap-3">
                        <i data-lucide="check-circle" class="w-4 h-4 mt-0.5 text-green-500 flex-shrink-0"></i>
                        <span>Keep documents clear and readable</span>
                    </div>
                    <div class="flex items-start gap-3">
                        <i data-lucide="check-circle" class="w-4 h-4 mt-0.5 text-green-500 flex-shrink-0"></i>
                        <span>Verified documents increase your match rate</span>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Document Viewer Modal -->
<div id="viewerModal" class="fixed inset-0 bg-black/70 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 id="viewerTitle" class="font-semibold text-gray-900">Document Viewer</h3>
            <button onclick="closeViewer()" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                <i data-lucide="x" class="w-5 h-5 text-gray-500"></i>
            </button>
        </div>
        <div id="viewerContent" class="flex-1 overflow-auto p-4 flex items-center justify-center bg-gray-50">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../partials/mobile-nav.php'; ?>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
lucide.createIcons();

// Store documents data
let documentsData = {};
const requiredTypes = ['cv', 'id_copy', 'qualifications', 'proof_of_employment'];

// Load documents on page load
document.addEventListener('DOMContentLoaded', loadDocuments);

async function loadDocuments() {
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/documents/list.php');
        const result = await response.json();
        
        if (result.success && result.documents) {
            result.documents.forEach(doc => {
                documentsData[doc.type] = doc;
                updateDocumentCard(doc.type, doc);
            });
        }
        
        updateCompletionProgress();
    } catch (error) {
        console.error('Error loading documents:', error);
    }
}

function updateDocumentCard(type, doc) {
    const card = document.getElementById(`doc-${type}`);
    if (!card) return;
    
    const emptyState = card.querySelector('.empty-state');
    const docInfo = card.querySelector('.document-info');
    const statusIcon = document.getElementById(`status-${type}`);
    
    if (doc) {
        emptyState.classList.add('hidden');
        docInfo.classList.remove('hidden');
        
        docInfo.querySelector('.doc-filename').textContent = doc.filename;
        docInfo.querySelector('.doc-meta').textContent = `${doc.size_formatted} · ${doc.date}`;
        
        const verifiedBadge = docInfo.querySelector('.doc-verified');
        if (doc.is_verified) {
            verifiedBadge.classList.remove('hidden');
        } else {
            verifiedBadge.classList.add('hidden');
        }
        
        // Update status icon
        statusIcon.innerHTML = doc.is_verified 
            ? '<i data-lucide="check-circle" class="w-4 h-4 text-green-500"></i>'
            : '<i data-lucide="check" class="w-4 h-4 text-blue-500"></i>';
    } else {
        emptyState.classList.remove('hidden');
        docInfo.classList.add('hidden');
        statusIcon.innerHTML = '<i data-lucide="circle" class="w-4 h-4 text-gray-400"></i>';
    }
    
    lucide.createIcons();
}

function updateCompletionProgress() {
    const uploadedRequired = requiredTypes.filter(type => documentsData[type]).length;
    const percent = Math.round((uploadedRequired / requiredTypes.length) * 100);
    
    document.getElementById('completionPercent').textContent = percent + '%';
    document.getElementById('completionBar').style.width = percent + '%';
    
    const remaining = requiredTypes.length - uploadedRequired;
    const message = remaining === 0 
        ? 'All required documents uploaded!' 
        : `${remaining} required document${remaining > 1 ? 's' : ''} remaining`;
    document.getElementById('completionMessage').textContent = message;
}

async function uploadDocument(type, input) {
    const file = input.files[0];
    if (!file) return;
    
    // Validate file size (10MB max)
    if (file.size > 10 * 1024 * 1024) {
        alert('File too large. Maximum size is 10MB.');
        input.value = '';
        return;
    }
    
    const progress = document.getElementById('uploadProgress');
    progress.classList.remove('hidden');
    
    const formData = new FormData();
    formData.append('document', file);
    formData.append('document_type', type);
    formData.append('is_public', '0');
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/documents/upload.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Reload documents to get updated list
            await loadDocuments();
            showToast('Document uploaded successfully!', 'success');
        } else {
            throw new Error(result.message || 'Upload failed');
        }
    } catch (error) {
        console.error('Upload error:', error);
        showToast(error.message || 'Failed to upload document', 'error');
    } finally {
        progress.classList.add('hidden');
        input.value = '';
    }
}

function viewDocument(type) {
    const doc = documentsData[type];
    if (!doc) return;
    
    const modal = document.getElementById('viewerModal');
    const title = document.getElementById('viewerTitle');
    const content = document.getElementById('viewerContent');
    
    title.textContent = doc.filename;
    
    // Check if it's an image
    if (doc.mime_type && doc.mime_type.startsWith('image/')) {
        content.innerHTML = `<img src="${doc.view_url}" alt="${doc.filename}" class="max-w-full max-h-full object-contain">`;
    } else if (doc.mime_type === 'application/pdf') {
        content.innerHTML = `<iframe src="${doc.view_url}" class="w-full h-full min-h-[500px]" frameborder="0"></iframe>`;
    } else {
        content.innerHTML = `
            <div class="text-center p-8">
                <i data-lucide="file" class="w-16 h-16 text-gray-400 mx-auto mb-4"></i>
                <p class="text-gray-600 mb-4">Preview not available for this file type</p>
                <button onclick="downloadDocument('${type}')" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                    Download to View
                </button>
            </div>
        `;
        lucide.createIcons();
    }
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeViewer() {
    const modal = document.getElementById('viewerModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function downloadDocument(type) {
    const doc = documentsData[type];
    if (!doc) return;
    window.open(doc.download_url, '_blank');
}

function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-24 md:bottom-8 left-1/2 -translate-x-1/2 px-4 py-2 rounded-lg text-white text-sm font-medium shadow-lg z-50 transition-all duration-300 ${type === 'success' ? 'bg-green-600' : type === 'error' ? 'bg-red-600' : 'bg-blue-600'}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Close modal on escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeViewer();
});
</script>
</body>
</html>
