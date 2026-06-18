<?php
$toast = Toast::get();
if ($toast):
?>
<div id="toast-notification" class="fixed top-6 right-6 z-[9999] transform transition-all duration-500 ease-out" style="animation: slideInRight 0.5s ease-out; max-width: 420px;">
    <div class="bg-white rounded-2xl shadow-2xl border-2 <?= $toast['type'] === 'success' ? 'border-green-500' : ($toast['type'] === 'error' ? 'border-red-500' : ($toast['type'] === 'warning' ? 'border-yellow-500' : 'border-blue-500')) ?> p-5 flex items-start gap-4">
        <div class="flex-shrink-0">
            <?php if ($toast['type'] === 'success'): ?>
                <div class="h-12 w-12 rounded-full bg-gradient-to-br from-green-400 to-green-600 flex items-center justify-center shadow-lg">
                    <i data-lucide="check-circle" class="w-6 h-6 text-white"></i>
                </div>
            <?php elseif ($toast['type'] === 'error'): ?>
                <div class="h-12 w-12 rounded-full bg-gradient-to-br from-red-400 to-red-600 flex items-center justify-center shadow-lg">
                    <i data-lucide="x-circle" class="w-6 h-6 text-white"></i>
                </div>
            <?php elseif ($toast['type'] === 'warning'): ?>
                <div class="h-12 w-12 rounded-full bg-gradient-to-br from-yellow-400 to-yellow-600 flex items-center justify-center shadow-lg">
                    <i data-lucide="alert-triangle" class="w-6 h-6 text-white"></i>
                </div>
            <?php else: ?>
                <div class="h-12 w-12 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center shadow-lg">
                    <i data-lucide="info" class="w-6 h-6 text-white"></i>
                </div>
            <?php endif; ?>
        </div>
        <div class="flex-1 pt-1">
            <h4 class="font-bold text-gray-900 mb-1 text-lg">
                <?= $toast['type'] === 'success' ? '🎉 Success!' : ($toast['type'] === 'error' ? '❌ Error!' : ($toast['type'] === 'warning' ? '⚠️ Warning!' : '💡 Info')) ?>
            </h4>
            <p class="text-sm text-gray-600 leading-relaxed"><?= htmlspecialchars($toast['message']) ?></p>
        </div>
        <button onclick="closeToast()" class="flex-shrink-0 text-gray-400 hover:text-gray-600 transition-colors p-1 rounded-lg hover:bg-gray-100">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>
</div>

<style>
@keyframes slideInRight {
    from {
        transform: translateX(450px);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}
@keyframes slideOutRight {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(450px);
        opacity: 0;
    }
}
</style>

<script>
// Show toast with animation
setTimeout(() => {
    const toast = document.getElementById('toast-notification');
    if (toast) {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        // Auto hide after 6 seconds for better readability
        setTimeout(() => {
            closeToast();
        }, 6000);
    }
}, 100);

function closeToast() {
    const toast = document.getElementById('toast-notification');
    if (toast) {
        toast.style.animation = 'slideOutRight 0.5s ease-in';
        setTimeout(() => toast.remove(), 500);
    }
}
</script>
<?php endif; ?>
