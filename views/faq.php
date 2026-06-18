<?php require 'partials/header.php'; ?>

<div class="bg-gray-50 py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-900 mb-4">Frequently Asked Questions</h1>
            <p class="text-xl text-gray-600">Find answers to common questions about iTransfer Namibia.</p>
        </div>

        <div class="space-y-4">
            <!-- FAQ Item -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50 transition" onclick="toggleFaq(this)">
                    <span class="font-semibold text-gray-900">How does iTransfer Namibia work?</span>
                    <i data-lucide="chevron-down" class="w-5 h-5 text-gray-500 transition-transform"></i>
                </button>
                <div class="px-6 pb-4 hidden">
                    <p class="text-gray-600">iTransfer Namibia connects educators looking to transfer. You create a profile, post your transfer request with preferred destinations, and our system matches you with other educators seeking similar swaps. Once matched, you can communicate and finalize the transfer.</p>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50 transition" onclick="toggleFaq(this)">
                    <span class="font-semibold text-gray-900">Is iTransfer Namibia free to use?</span>
                    <i data-lucide="chevron-down" class="w-5 h-5 text-gray-500 transition-transform"></i>
                </button>
                <div class="px-6 pb-4 hidden">
                    <p class="text-gray-600">We offer a free Basic plan that allows you to create a profile and browse public requests. Our Premium plan (N$150/year) includes featured listings, instant SMS alerts, and priority matching to help you find transfers faster.</p>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50 transition" onclick="toggleFaq(this)">
                    <span class="font-semibold text-gray-900">Who can use this platform?</span>
                    <i data-lucide="chevron-down" class="w-5 h-5 text-gray-500 transition-transform"></i>
                </button>
                <div class="px-6 pb-4 hidden">
                    <p class="text-gray-600">iTransfer Namibia is designed for Teachers, Heads of Department (HODs), and Principals in Namibia who are seeking transfers to different schools or regions.</p>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50 transition" onclick="toggleFaq(this)">
                    <span class="font-semibold text-gray-900">How long does the transfer process take?</span>
                    <i data-lucide="chevron-down" class="w-5 h-5 text-gray-500 transition-transform"></i>
                </button>
                <div class="px-6 pb-4 hidden">
                    <p class="text-gray-600">The timeline varies depending on finding a suitable match and completing the necessary paperwork. On average, once a match is found, the process can take 2-4 weeks to finalize, subject to approval from relevant authorities.</p>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50 transition" onclick="toggleFaq(this)">
                    <span class="font-semibold text-gray-900">Is my information secure?</span>
                    <i data-lucide="chevron-down" class="w-5 h-5 text-gray-500 transition-transform"></i>
                </button>
                <div class="px-6 pb-4 hidden">
                    <p class="text-gray-600">Yes, we take data security seriously. All personal information is encrypted and stored securely. We never share your information with third parties without your explicit consent.</p>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50 transition" onclick="toggleFaq(this)">
                    <span class="font-semibold text-gray-900">Can I cancel my transfer request?</span>
                    <i data-lucide="chevron-down" class="w-5 h-5 text-gray-500 transition-transform"></i>
                </button>
                <div class="px-6 pb-4 hidden">
                    <p class="text-gray-600">Yes, you can cancel or modify your transfer request at any time from your dashboard before it's been matched and approved by authorities.</p>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50 transition" onclick="toggleFaq(this)">
                    <span class="font-semibold text-gray-900">What if I don't find a match?</span>
                    <i data-lucide="chevron-down" class="w-5 h-5 text-gray-500 transition-transform"></i>
                </button>
                <div class="px-6 pb-4 hidden">
                    <p class="text-gray-600">Your transfer request remains active on the platform. We'll notify you when potential matches become available. Premium members receive priority notifications and featured placement to increase visibility.</p>
                </div>
            </div>
        </div>

        <div class="mt-12 bg-blue-50 p-8 rounded-2xl border border-blue-100 text-center">
            <h3 class="text-xl font-bold text-gray-900 mb-3">Still have questions?</h3>
            <p class="text-gray-600 mb-6">Our support team is here to help you.</p>
            <a href="<?= BASE_PATH ?>/contact" class="inline-block bg-blue-900 text-white px-8 py-3 rounded-xl font-bold hover:bg-blue-800 transition">
                Contact Support
            </a>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
    
    function toggleFaq(button) {
        const content = button.nextElementSibling;
        const icon = button.querySelector('i');
        
        content.classList.toggle('hidden');
        icon.style.transform = content.classList.contains('hidden') ? 'rotate(0deg)' : 'rotate(180deg)';
    }
</script>

<?php require 'partials/footer.php'; ?>
