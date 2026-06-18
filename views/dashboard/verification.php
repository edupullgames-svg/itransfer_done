<?php 
require_once __DIR__ . '/../partials/header.php';

// Check if user has verification status
$verificationStatus = $_SESSION['user']['verification_status'] ?? 'pending';
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <a href="<?= BASE_PATH ?>/dashboard" class="text-gray-500 hover:text-gray-700 flex items-center gap-2 mb-4">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Back to Dashboard
            </a>
            <h1 class="text-3xl font-bold text-gray-900">Document Verification</h1>
            <p class="text-gray-600 mt-2">Upload and manage your professional documents for verification.</p>
        </div>

        <!-- Verification Status -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <?php if ($verificationStatus === 'approved'): ?>
                        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                            <i data-lucide="check-circle" class="w-8 h-8 text-green-600"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-900">Verified</h3>
                            <p class="text-gray-600">Your documents have been approved</p>
                        </div>
                    <?php elseif ($verificationStatus === 'rejected'): ?>
                        <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                            <i data-lucide="x-circle" class="w-8 h-8 text-red-600"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-900">Verification Failed</h3>
                            <p class="text-gray-600">Please resubmit your documents</p>
                        </div>
                    <?php else: ?>
                        <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center">
                            <i data-lucide="clock" class="w-8 h-8 text-yellow-600"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-900">Pending Verification</h3>
                            <p class="text-gray-600">Your documents are under review</p>
                        </div>
                    <?php endif; ?>
                </div>
                <span class="px-4 py-2 rounded-full text-sm font-semibold capitalize
                    <?= $verificationStatus === 'approved' ? 'bg-green-100 text-green-700' : '' ?>
                    <?= $verificationStatus === 'rejected' ? 'bg-red-100 text-red-700' : '' ?>
                    <?= $verificationStatus === 'pending' ? 'bg-yellow-100 text-yellow-700' : '' ?>
                ">
                    <?= $verificationStatus ?>
                </span>
            </div>
        </div>

        <!-- Document Upload -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Required Documents</h2>
            
            <form id="verificationForm" class="space-y-6">
                <!-- CV Upload -->
                <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 hover:border-blue-500 transition">
                    <div class="flex items-center gap-4 mb-3">
                        <i data-lucide="file-text" class="w-6 h-6 text-gray-400"></i>
                        <div class="flex-grow">
                            <h3 class="font-bold text-gray-900">Curriculum Vitae (CV)</h3>
                            <p class="text-sm text-gray-500">PDF format, max 5MB</p>
                        </div>
                        <span class="text-red-600">*</span>
                    </div>
                    <input type="file" name="cv" accept=".pdf" class="hidden" id="cv-upload">
                    <button type="button" onclick="document.getElementById('cv-upload').click()" class="w-full py-3 bg-gray-50 text-gray-700 rounded-lg hover:bg-gray-100 transition font-medium">
                        Choose File
                    </button>
                    <div id="cv-preview" class="mt-3 text-sm text-green-600 hidden"></div>
                </div>

                <!-- Teaching Certificate -->
                <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 hover:border-blue-500 transition">
                    <div class="flex items-center gap-4 mb-3">
                        <i data-lucide="award" class="w-6 h-6 text-gray-400"></i>
                        <div class="flex-grow">
                            <h3 class="font-bold text-gray-900">Teaching Certificate</h3>
                            <p class="text-sm text-gray-500">PDF or JPG format, max 5MB</p>
                        </div>
                        <span class="text-red-600">*</span>
                    </div>
                    <input type="file" name="certificate" accept=".pdf,.jpg,.jpeg,.png" class="hidden" id="cert-upload">
                    <button type="button" onclick="document.getElementById('cert-upload').click()" class="w-full py-3 bg-gray-50 text-gray-700 rounded-lg hover:bg-gray-100 transition font-medium">
                        Choose File
                    </button>
                    <div id="cert-preview" class="mt-3 text-sm text-green-600 hidden"></div>
                </div>

                <!-- Confirmation of Employment -->
                <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 hover:border-blue-500 transition">
                    <div class="flex items-center gap-4 mb-3">
                        <i data-lucide="briefcase" class="w-6 h-6 text-gray-400"></i>
                        <div class="flex-grow">
                            <h3 class="font-bold text-gray-900">Confirmation of Employment</h3>
                            <p class="text-sm text-gray-500">PDF format from current school, max 5MB</p>
                        </div>
                        <span class="text-red-600">*</span>
                    </div>
                    <input type="file" name="employment" accept=".pdf" class="hidden" id="employment-upload">
                    <button type="button" onclick="document.getElementById('employment-upload').click()" class="w-full py-3 bg-gray-50 text-gray-700 rounded-lg hover:bg-gray-100 transition font-medium">
                        Choose File
                    </button>
                    <div id="employment-preview" class="mt-3 text-sm text-green-600 hidden"></div>
                </div>

                <!-- ID Document (Optional) -->
                <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 hover:border-blue-500 transition">
                    <div class="flex items-center gap-4 mb-3">
                        <i data-lucide="credit-card" class="w-6 h-6 text-gray-400"></i>
                        <div class="flex-grow">
                            <h3 class="font-bold text-gray-900">ID Document (Optional)</h3>
                            <p class="text-sm text-gray-500">PDF or JPG format, max 5MB</p>
                        </div>
                    </div>
                    <input type="file" name="id_document" accept=".pdf,.jpg,.jpeg,.png" class="hidden" id="id-upload">
                    <button type="button" onclick="document.getElementById('id-upload').click()" class="w-full py-3 bg-gray-50 text-gray-700 rounded-lg hover:bg-gray-100 transition font-medium">
                        Choose File
                    </button>
                    <div id="id-preview" class="mt-3 text-sm text-green-600 hidden"></div>
                </div>

                <div class="pt-6 border-t border-gray-100">
                    <button type="submit" class="w-full bg-blue-900 text-white font-bold py-4 rounded-xl hover:bg-blue-800 transition shadow-lg">
                        Submit for Verification
                    </button>
                    <p class="text-sm text-gray-500 text-center mt-3">
                        Verification typically takes 24-48 hours
                    </p>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // File preview handlers
    ['cv', 'cert', 'employment', 'id'].forEach(type => {
        document.getElementById(`${type}-upload`).addEventListener('change', (e) => {
            const file = e.target.files[0];
            const preview = document.getElementById(`${type}-preview`);
            if (file) {
                preview.textContent = `✓ ${file.name} selected`;
                preview.classList.remove('hidden');
            }
        });
    });

    document.getElementById('verificationForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        
        // Check required fields
        if (!formData.get('cv') || !formData.get('certificate') || !formData.get('employment')) {
            alert('Please upload all required documents');
            return;
        }

        try {
            const response = await fetch('<?= BASE_PATH ?>/api/verification/upload', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert('Documents submitted successfully! Verification pending.');
                window.location.reload();
            } else {
                alert(result.message || 'Upload failed');
            }
        } catch (error) {
            console.error('[v0] Upload error:', error);
            alert('An error occurred during upload');
        }
    });

    lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>
