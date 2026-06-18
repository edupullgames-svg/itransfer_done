<?php 
require_once __DIR__ . '/../../config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - iTransfer Namibia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3 { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 h-screen flex overflow-hidden">
    <!-- Left Side - Image & Stats -->
    <div class="hidden lg:flex w-1/2 bg-gradient-to-br from-blue-900 via-blue-800 to-purple-900 relative items-center justify-center overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br from-blue-900/95 via-blue-800/90 to-purple-900/95 z-10"></div>
        <img src="<?= BASE_PATH ?>/public/placeholder.jpg" class="absolute inset-0 w-full h-full object-cover" alt="Background">
        
        <div class="relative z-20 text-white p-12 max-w-xl">
            <div class="flex items-center gap-3 mb-8">
                <img class="h-14 w-auto" src="<?= BASE_PATH ?>/public/icon.svg" alt="Logo">
                <div>
                    <div class="font-bold text-2xl">iTransfer</div>
                    <div class="text-xs text-yellow-400 font-semibold tracking-wide">NAMIBIA</div>
                </div>
            </div>
            <h1 class="text-4xl font-bold mb-6 leading-tight">Welcome Back, Educator</h1>
            <p class="text-blue-100 text-lg mb-12 leading-relaxed">Access your dashboard to manage transfer requests, view matches, and update your profile.</p>
            
            <!-- Real-time stats from database -->
            <div class="grid grid-cols-2 gap-8">
                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-5">
                    <div class="text-3xl font-bold mb-1" id="active-users">...</div>
                    <div class="text-blue-200 text-sm">Active Users</div>
                </div>
                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-5">
                    <div class="text-3xl font-bold mb-1" id="matches-made">...</div>
                    <div class="text-blue-200 text-sm">Matches Made</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Side - Login Form -->
    <div class="w-full lg:w-1/2 flex items-center justify-center p-8 bg-gradient-to-br from-white to-gray-50">
        <div class="max-w-md w-full bg-white p-10 rounded-3xl shadow-2xl border border-gray-100">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold text-gray-900">Sign In</h2>
                <p class="text-gray-500 mt-2">Enter your credentials to access your account</p>
            </div>

            <!-- Enhanced success message display for after registration with toast -->
            <div id="success-message" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 py-4 rounded-xl mb-6">
                <div class="flex items-start gap-3">
                    <div class="shrink-0 mt-0.5">
                        <i data-lucide="check-circle" class="w-5 h-5 text-green-500"></i>
                    </div>
                    <div>
                        <p class="font-semibold">Registration Successful!</p>
                        <p class="text-sm mt-1">Please check your email for a welcome message, then login below.</p>
                    </div>
                </div>
            </div>

            <!-- Error message display -->
            <div id="error-message" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-4 rounded-xl mb-6">
                <div class="flex items-start gap-3">
                    <div class="shrink-0 mt-0.5">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-red-500"></i>
                    </div>
                    <div>
                        <p id="error-text" class="font-medium">Login failed</p>
                    </div>
                </div>
            </div>

            <form id="loginForm" class="space-y-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email Address</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="mail" class="h-5 w-5 text-gray-400"></i>
                        </div>
                        <input type="email" name="email" required class="block w-full pl-12 pr-4 py-3.5 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" placeholder="you@example.com">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="lock" class="h-5 w-5 text-gray-400"></i>
                        </div>
                        <input type="password" name="password" required class="block w-full pl-12 pr-4 py-3.5 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" placeholder="••••••••">
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <label class="ml-2 block text-sm text-gray-700">Remember me</label>
                    </div>
                    <a href="<?= BASE_PATH ?>/forgot-password" class="text-sm font-semibold text-blue-600 hover:text-blue-500 transition-colors">Forgot password?</a>
                </div>

                <button type="submit" id="submitBtn" class="w-full flex justify-center items-center gap-2 py-4 px-4 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-gradient-to-r from-blue-900 to-blue-800 hover:from-blue-800 hover:to-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all transform hover:-translate-y-1 hover:shadow-xl">
                    <span>Sign In</span>
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-sm text-gray-600">
                    Don't have an account? 
                    <a href="<?= BASE_PATH ?>/register" class="font-semibold text-blue-600 hover:text-blue-500 transition-colors">Create one now</a>
                </p>
            </div>
        </div>
    </div>

    <!-- Added toast notification container -->
    <div id="toast-container" class="fixed top-4 right-4 z-50"></div>

    <script>
        lucide.createIcons();

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('registered') === 'true') {
            const successBox = document.getElementById('success-message');
            successBox.classList.remove('hidden');
            successBox.classList.add('animate-pulse');
            
            // Show toast notification
            showToast('Registration complete! Please login to continue.', 'success');
            
            // Remove the query parameter from URL without reload
            window.history.replaceState({}, document.title, window.location.pathname);
        }

        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            const bgColor = type === 'success' ? 'bg-green-500' : 'bg-red-500';
            const icon = type === 'success' ? 'check-circle' : 'alert-circle';
            
            toast.className = `${bgColor} text-white px-6 py-4 rounded-xl shadow-2xl flex items-center gap-3 transform translate-x-full transition-transform duration-300 mb-2`;
            toast.innerHTML = `
                <i data-lucide="${icon}" class="w-5 h-5"></i>
                <span class="font-medium">${message}</span>
            `;
            
            container.appendChild(toast);
            lucide.createIcons();
            
            // Animate in
            setTimeout(() => toast.classList.remove('translate-x-full'), 10);
            
            // Remove after 5 seconds
            setTimeout(() => {
                toast.classList.add('translate-x-full');
                setTimeout(() => toast.remove(), 300);
            }, 5000);
        }

        async function loadLoginStats() {
            try {
                const response = await fetch('<?= BASE_PATH ?>/api/login/stats.php');
                const data = await response.json();
                if (data.success) {
                    animateCounter(document.getElementById('active-users'), data.data.active_users);
                    animateCounter(document.getElementById('matches-made'), data.data.matches_made);
                }
            } catch (error) {
                console.error('Error loading stats:', error);
                document.getElementById('active-users').textContent = '500+';
                document.getElementById('matches-made').textContent = '200+';
            }
        }

        function animateCounter(element, target) {
            const duration = 2000;
            const step = target / (duration / 16);
            let current = 0;
            
            const timer = setInterval(() => {
                current += step;
                if (current >= target) {
                    element.textContent = target;
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current);
                }
            }, 16);
        }

        loadLoginStats();

        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            const btn = document.getElementById('submitBtn');
            const originalHTML = btn.innerHTML;
            const errorBox = document.getElementById('error-message');

            // Hide any previous error
            errorBox.classList.add('hidden');

            try {
                btn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i><span>Signing in...</span>';
                btn.disabled = true;
                lucide.createIcons();

                const response = await fetch('<?= BASE_PATH ?>/api/auth/login.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    showToast('Login successful! Redirecting...', 'success');
                    
                    if (result.redirect) {
                        window.location.href = result.redirect;
                    } else {
                        window.location.href = '<?= BASE_PATH ?>/dashboard';
                    }
                } else {
                    errorBox.classList.remove('hidden');
                    document.getElementById('error-text').textContent = result.message || 'Invalid email or password. Please try again.';
                    showToast(result.message || 'Login failed', 'error');
                    
                    btn.innerHTML = originalHTML;
                    btn.disabled = false;
                }
            } catch (error) {
                console.error('Error:', error);
                errorBox.classList.remove('hidden');
                document.getElementById('error-text').textContent = 'Connection error. Please check your internet and try again.';
                showToast('Connection error', 'error');
                
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            }
        });
    </script>
</body>
</html>
