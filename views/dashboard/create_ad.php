<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
$user = getCurrentUser();

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-24">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Sidebar -->
            <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="flex-1">
                <div class="bg-white rounded-3xl shadow-xl border border-gray-100 overflow-hidden">
                    <!-- Header -->
                    <div class="bg-gradient-to-r from-purple-900 to-indigo-900 p-8 md:p-10 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-64 h-64 bg-white opacity-5 rounded-full -mr-16 -mt-16 blur-3xl"></div>
                        <div class="relative z-10">
                            <a href="<?= BASE_PATH ?>/dashboard" class="inline-flex items-center text-purple-200 hover:text-white mb-6 transition-colors">
                                <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i> Back to Dashboard
                            </a>
                            <h1 class="text-3xl md:text-4xl font-bold text-white mb-4">Create Advertisement</h1>
                            <p class="text-purple-100 text-lg max-w-2xl">Promote your business or service to thousands of educators across Namibia.</p>
                        </div>
                    </div>

                    <!-- Form -->
                    <div class="p-8 md:p-10">
                        <form id="create-ad-form" onsubmit="submitAd(event)" class="space-y-8">
                            <!-- Basic Info -->
                            <div class="grid md:grid-cols-2 gap-8">
                                <div class="space-y-6">
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Ad Title <span class="text-red-500">*</span></label>
                                        <input type="text" name="title" class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:border-purple-500 focus:ring-4 focus:ring-purple-500/10 outline-none transition-all font-medium" placeholder="e.g., Special Loan for Teachers" required>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Company Name <span class="text-red-500">*</span></label>
                                        <input type="text" name="company_name" class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:border-purple-500 focus:ring-4 focus:ring-purple-500/10 outline-none transition-all font-medium" placeholder="Your Business Name" required>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Target URL <span class="text-red-500">*</span></label>
                                        <div class="relative">
                                            <i data-lucide="link" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                                            <input type="url" name="target_url" class="w-full pl-12 pr-4 py-3 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:border-purple-500 focus:ring-4 focus:ring-purple-500/10 outline-none transition-all font-medium" placeholder="https://yourwebsite.com" required>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Ad Image <span class="text-red-500">*</span></label>
                                    <div class="w-full h-64 border-2 border-dashed border-gray-200 rounded-2xl bg-gray-50 flex flex-col items-center justify-center cursor-pointer hover:border-purple-500 hover:bg-purple-50/50 transition-all group relative overflow-hidden" onclick="document.getElementById('ad-image-input').click()">
                                        <input type="file" id="ad-image-input" name="image" class="hidden" accept="image/*" onchange="previewImage(this)" required>
                                        
                                        <div id="image-placeholder" class="text-center p-6">
                                            <div class="w-16 h-16 bg-white rounded-full shadow-sm flex items-center justify-center mx-auto mb-4 group-hover:scale-110 transition-transform">
                                                <i data-lucide="upload-cloud" class="w-8 h-8 text-purple-500"></i>
                                            </div>
                                            <p class="text-gray-900 font-bold mb-1">Click to upload image</p>
                                            <p class="text-gray-500 text-sm">PNG, JPG up to 5MB</p>
                                        </div>
                                        <img id="image-preview" class="absolute inset-0 w-full h-full object-cover hidden">
                                        <button type="button" id="remove-image" onclick="event.stopPropagation(); removeImage()" class="absolute top-2 right-2 bg-white p-2 rounded-full shadow-md hover:bg-red-50 text-red-500 hidden z-10">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Description <span class="text-red-500">*</span></label>
                                <textarea name="description" rows="4" class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:border-purple-500 focus:ring-4 focus:ring-purple-500/10 outline-none transition-all font-medium resize-none" placeholder="Describe your offer..." required></textarea>
                            </div>

                            <!-- Campaign Settings -->
                            <div class="bg-yellow-50 border border-yellow-100 rounded-2xl p-6">
                                <h3 class="font-bold text-yellow-800 mb-4 flex items-center gap-2">
                                    <i data-lucide="zap" class="w-5 h-5"></i>
                                    Campaign Settings
                                </h3>
                                <div class="grid md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="block text-sm font-bold text-yellow-900/80 mb-2">Duration (Days)</label>
                                        <select name="duration" class="w-full px-4 py-3 rounded-xl border border-yellow-200 bg-white focus:border-yellow-500 outline-none font-medium">
                                            <option value="7">7 Days - N$ 150</option>
                                            <option value="14">14 Days - N$ 280</option>
                                            <option value="30" selected>30 Days - N$ 500</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-bold text-yellow-900/80 mb-2">Start Date</label>
                                        <input type="date" name="start_date" class="w-full px-4 py-3 rounded-xl border border-yellow-200 bg-white focus:border-yellow-500 outline-none font-medium" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-6 border-t border-gray-100 flex justify-end gap-4">
                                <button type="button" onclick="history.back()" class="px-8 py-3 rounded-xl font-bold text-gray-600 hover:bg-gray-100 transition-colors">Cancel</button>
                                <button type="submit" class="px-8 py-3 bg-purple-600 text-white rounded-xl font-bold hover:bg-purple-700 shadow-lg hover:shadow-purple-500/30 transition-all transform hover:-translate-y-1 flex items-center gap-2">
                                    Create Campaign
                                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Success Modal -->
<div id="success-modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/60 backdrop-blur-sm"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-md p-4">
        <div class="bg-white rounded-3xl shadow-2xl p-8 text-center">
            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <i data-lucide="check-circle" class="w-10 h-10 text-green-600"></i>
            </div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">Ad Created Successfully!</h2>
            <p class="text-gray-600 mb-8">Your advertisement has been submitted and is pending review. You can track its status in your dashboard.</p>
            <a href="<?= BASE_PATH ?>/dashboard" class="block w-full py-3.5 bg-gray-900 text-white rounded-xl font-bold hover:bg-gray-800 transition-colors">
                Return to Dashboard
            </a>
        </div>
    </div>
</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('image-preview').src = e.target.result;
            document.getElementById('image-preview').classList.remove('hidden');
            document.getElementById('image-placeholder').classList.add('hidden');
            document.getElementById('remove-image').classList.remove('hidden');
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function removeImage() {
    const input = document.getElementById('ad-image-input');
    input.value = '';
    document.getElementById('image-preview').src = '';
    document.getElementById('image-preview').classList.add('hidden');
    document.getElementById('image-placeholder').classList.remove('hidden');
    document.getElementById('remove-image').classList.add('hidden');
}

async function submitAd(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    
    try {
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin mr-2"></i> Processing...';
        
        const response = await fetch('<?= BASE_PATH ?>/api/sales/create_advert.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            document.getElementById('success-modal').classList.remove('hidden');
        } else {
            alert(result.message || 'Failed to create advertisement');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

// Initialize icons
document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
});
</script>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
