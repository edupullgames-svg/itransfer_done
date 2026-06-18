<?php require 'partials/header.php'; ?>

<div class="bg-gray-50 py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-900 mb-4">Contact Us</h1>
            <p class="text-xl text-gray-600 max-w-2xl mx-auto">Have questions? We're here to help you with your transfer journey.</p>
        </div>

        <div class="grid md:grid-cols-2 gap-12">
            <!-- Contact Form -->
            <div class="bg-white p-8 rounded-2xl shadow-lg border border-gray-100">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">Send us a Message</h2>
                
                <!-- Success/error message containers -->
                <div id="formSuccess" class="hidden mb-6 p-4 bg-green-50 border border-green-200 rounded-xl">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <p class="text-green-700 font-medium" id="successMessage"></p>
                    </div>
                </div>
                
                <div id="formError" class="hidden mb-6 p-4 bg-red-50 border border-red-200 rounded-xl">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-red-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                        <p class="text-red-700 font-medium" id="errorMessage"></p>
                    </div>
                </div>
                
                <form id="contactForm" class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                        <input type="text" name="name" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                        <input type="email" name="email" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                        <input type="text" name="subject" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Message</label>
                        <textarea name="message" rows="5" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    
                    <!-- Add reCAPTCHA for bot prevention -->
                    <div class="captcha-container">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Security Check</label>
                        <div class="flex items-center gap-4 p-4 bg-gray-50 rounded-xl border border-gray-200">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    <span id="captcha-num1" class="text-2xl font-bold text-blue-600"></span>
                                    <span class="text-xl text-gray-500">+</span>
                                    <span id="captcha-num2" class="text-2xl font-bold text-blue-600"></span>
                                    <span class="text-xl text-gray-500">=</span>
                                    <input type="number" id="captcha-answer" name="captcha_answer" required 
                                           class="w-20 px-3 py-2 border border-gray-300 rounded-lg text-center text-lg font-bold focus:ring-blue-500 focus:border-blue-500"
                                           placeholder="?">
                                </div>
                                <p class="text-xs text-gray-500">Please solve this simple math problem</p>
                            </div>
                            <button type="button" onclick="refreshCaptcha()" class="p-2 text-gray-400 hover:text-blue-600 transition">
                                <i data-lucide="refresh-cw" class="w-5 h-5"></i>
                            </button>
                        </div>
                        <input type="hidden" id="captcha-expected" name="captcha_expected">
                    </div>
                    
                    <button type="submit" id="submitBtn" class="w-full bg-blue-900 text-white px-6 py-3 rounded-xl font-bold hover:bg-blue-800 transition shadow-lg flex items-center justify-center">
                        <span id="btnText">Send Message</span>
                        <svg id="btnSpinner" class="hidden animate-spin ml-2 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </button>
                </form>
            </div>

            <!-- Contact Information -->
            <div class="space-y-8">
                <div class="bg-white p-8 rounded-2xl shadow-lg border border-gray-100">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Get in Touch</h2>
                    <div class="space-y-6">
                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                    <i data-lucide="map-pin" class="w-6 h-6 text-blue-900"></i>
                                </div>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-900">Office Address</h3>
                                <p class="text-gray-600 mt-1">Erf 1298, Ekuku<br>Omuve Street, Oshakati<br>Namibia</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                    <i data-lucide="mail" class="w-6 h-6 text-blue-900"></i>
                                </div>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-900">Email</h3>
                                <p class="text-gray-600 mt-1">info@itransfernamibia.com</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                    <i data-lucide="phone" class="w-6 h-6 text-blue-900"></i>
                                </div>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-900">Phone</h3>
                                <p class="text-gray-600 mt-1">+264 81 457 4899</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-blue-50 p-8 rounded-2xl border border-blue-100">
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Office Hours</h3>
                    <div class="space-y-2 text-gray-700">
                        <p><span class="font-semibold">Monday - Friday:</span> 8:00 AM - 5:00 PM</p>
                        <p><span class="font-semibold">Saturday:</span> 9:00 AM - 1:00 PM</p>
                        <p><span class="font-semibold">Sunday:</span> Closed</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
    
    let captchaAnswer = 0;
    
    function refreshCaptcha() {
        const num1 = Math.floor(Math.random() * 10) + 1;
        const num2 = Math.floor(Math.random() * 10) + 1;
        captchaAnswer = num1 + num2;
        
        document.getElementById('captcha-num1').textContent = num1;
        document.getElementById('captcha-num2').textContent = num2;
        document.getElementById('captcha-expected').value = captchaAnswer;
        document.getElementById('captcha-answer').value = '';
    }
    
    // Initialize captcha on page load
    refreshCaptcha();
    
    document.getElementById('contactForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        
        const btn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const btnSpinner = document.getElementById('btnSpinner');
        const successDiv = document.getElementById('formSuccess');
        const errorDiv = document.getElementById('formError');
        const successMsg = document.getElementById('successMessage');
        const errorMsg = document.getElementById('errorMessage');
        
        // Hide any previous messages
        successDiv.classList.add('hidden');
        errorDiv.classList.add('hidden');
        
        const userAnswer = parseInt(document.getElementById('captcha-answer').value);
        if (userAnswer !== captchaAnswer) {
            errorMsg.textContent = 'Incorrect answer to the security question. Please try again.';
            errorDiv.classList.remove('hidden');
            refreshCaptcha();
            return;
        }
        
        // Show loading state
        btnText.textContent = 'Sending...';
        btnSpinner.classList.remove('hidden');
        btn.disabled = true;

        try {
            const response = await fetch('<?php echo BASE_PATH; ?>/api/contact.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Show success message
                successMsg.textContent = result.message;
                successDiv.classList.remove('hidden');
                form.reset();
                refreshCaptcha();
                
                // Scroll to success message
                successDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                // Show error message
                errorMsg.textContent = result.message || 'An error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
                refreshCaptcha();
            }
        } catch (error) {
            console.error('Contact form error:', error);
            errorMsg.textContent = 'An error occurred. Please try again or email us directly at info@itransfernamibia.com';
            errorDiv.classList.remove('hidden');
            refreshCaptcha();
        } finally {
            // Reset button state
            btnText.textContent = 'Send Message';
            btnSpinner.classList.add('hidden');
            btn.disabled = false;
        }
    });
</script>

<?php require 'partials/footer.php'; ?>
