<?php require 'partials/header.php'; ?>

<div class="min-h-screen bg-gradient-to-br from-gray-50 to-blue-50 flex items-center justify-center px-4">
    <div class="max-w-2xl w-full text-center">
        <div class="mb-8">
            <div class="inline-flex items-center justify-center w-32 h-32 bg-blue-100 rounded-full mb-6">
                <i data-lucide="alert-circle" class="w-16 h-16 text-blue-600"></i>
            </div>
            <h1 class="text-6xl font-bold text-blue-900 mb-4">404</h1>
            <h2 class="text-3xl font-bold text-gray-900 mb-4">Oops! Page not found.</h2>
            <p class="text-xl text-gray-600 mb-8">It looks like nothing was found at this location. You can either go back to the last page or go to homepage.</p>
        </div>
        
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <button onclick="history.back()" class="inline-flex items-center justify-center px-8 py-4 bg-gray-200 text-gray-700 font-semibold rounded-xl hover:bg-gray-300 transition-all">
                <i data-lucide="arrow-left" class="w-5 h-5 mr-2"></i>
                Go Back
            </button>
            <a href="<?= BASE_PATH ?>/" class="inline-flex items-center justify-center px-8 py-4 bg-blue-900 text-white font-semibold rounded-xl hover:bg-blue-800 transition-all shadow-lg">
                <i data-lucide="home" class="w-5 h-5 mr-2"></i>
                Go to Homepage
            </a>
        </div>
        
        <div class="mt-12 text-left bg-white rounded-2xl p-8 shadow-lg border border-gray-100">
            <h3 class="text-xl font-bold text-gray-900 mb-4">Quick Links</h3>
            <div class="grid md:grid-cols-2 gap-4">
                <a href="<?= BASE_PATH ?>/" class="text-blue-600 hover:text-blue-800 flex items-center">
                    <i data-lucide="chevron-right" class="w-4 h-4 mr-2"></i>
                    Home
                </a>
                <a href="<?= BASE_PATH ?>/about" class="text-blue-600 hover:text-blue-800 flex items-center">
                    <i data-lucide="chevron-right" class="w-4 h-4 mr-2"></i>
                    About Us
                </a>
                <a href="<?= BASE_PATH ?>/contact" class="text-blue-600 hover:text-blue-800 flex items-center">
                    <i data-lucide="chevron-right" class="w-4 h-4 mr-2"></i>
                    Contact
                </a>
                <a href="<?= BASE_PATH ?>/faq" class="text-blue-600 hover:text-blue-800 flex items-center">
                    <i data-lucide="chevron-right" class="w-4 h-4 mr-2"></i>
                    FAQ
                </a>
                <a href="<?= BASE_PATH ?>/register" class="text-blue-600 hover:text-blue-800 flex items-center">
                    <i data-lucide="chevron-right" class="w-4 h-4 mr-2"></i>
                    Register
                </a>
                <a href="<?= BASE_PATH ?>/login" class="text-blue-600 hover:text-blue-800 flex items-center">
                    <i data-lucide="chevron-right" class="w-4 h-4 mr-2"></i>
                    Login
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
</script>

<?php require 'partials/footer.php'; ?>
