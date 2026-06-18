</main>
    
    <footer class="bg-gray-900 text-white pt-16 pb-8 <?php echo (function_exists('isLoggedIn') && isLoggedIn()) ? 'hidden lg:block' : ''; ?>">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-4 gap-12 mb-12">
                <div>
                    <div class="flex items-center gap-2 mb-6">
                        <!-- Fixed logo path to use /assets/ folder -->
                        <?php 
                        $footerLogoUrl = class_exists('AvatarHelper') ? AvatarHelper::getLogoUrl() : (BASE_PATH . '/assets/logo.svg');
                        ?>
                        <img class="h-12 w-auto" src="<?= $footerLogoUrl ?>" alt="iTransfer Namibia" onerror="this.onerror=null; this.src='<?= BASE_PATH ?>/assets/logo.png';">
                        <span class="font-bold text-xl">iTransfer</span>
                    </div>
                    <p class="text-gray-400 leading-relaxed">
                        Empowering Namibian educators with seamless, transparent, and efficient transfer solutions.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-lg mb-6">Quick Links</h4>
                    <ul class="space-y-3 text-gray-400">
                        <li><a href="<?= BASE_PATH ?>/" class="hover:text-white transition">Home</a></li>
                        <li><a href="<?= BASE_PATH ?>/about" class="hover:text-white transition">About Us</a></li>
                        <li><a href="<?= BASE_PATH ?>/contact" class="hover:text-white transition">Contact</a></li>
                        <li><a href="<?= BASE_PATH ?>/faq" class="hover:text-white transition">FAQ</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-lg mb-6">Legal</h4>
                    <ul class="space-y-3 text-gray-400">
                        <li><a href="<?= BASE_PATH ?>/privacy" class="hover:text-white transition">Privacy Policy</a></li>
                        <li><a href="<?= BASE_PATH ?>/terms" class="hover:text-white transition">Terms of Service</a></li>
                        <li><a href="<?= BASE_PATH ?>/disclaimer" class="hover:text-white transition">Disclaimer</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-lg mb-6">Contact Us</h4>
                    <ul class="space-y-3 text-gray-400">
                        <li class="flex items-start">
                            <i data-lucide="map-pin" class="w-5 h-5 mr-3 mt-1 flex-shrink-0"></i>
                            <span>Erf 1298, Ekuku,<br>Omuve Street, Oshakati</span>
                        </li>
                        <li class="flex items-center">
                            <i data-lucide="mail" class="w-5 h-5 mr-3 flex-shrink-0"></i>
                            <a href="mailto:info@itransfernamibia.com" class="hover:text-white">info@itransfernamibia.com</a>
                        </li>
                        <li class="flex items-center">
                            <i data-lucide="phone" class="w-5 h-5 mr-3 flex-shrink-0"></i>
                            <span>+264 81 457 4899</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800 pt-8 text-center text-gray-500">
                <p>&copy; <?php echo date('Y'); ?> iTransfer Namibia. All rights reserved.</p>
                <p class="mt-2 text-sm">Powered by <a href="https://www.popya.org" target="_blank" rel="noopener noreferrer" class="text-blue-400 hover:text-blue-300 transition-colors">Popya Assistance Foundation</a></p>
            </div>
        </div>
    </footer>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
