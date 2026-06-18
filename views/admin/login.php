<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';

$logoUrl = AvatarHelper::getLogoUrl();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - iTransfer Namibia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3 { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-900 via-blue-900 to-gray-900 h-screen flex items-center justify-center overflow-hidden">
    <!-- Background Pattern -->
    <div class="absolute inset-0 opacity-10">
        <div class="absolute inset-0" style="background-image: url('data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'%23ffffff\' fill-opacity=\'0.4\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
    </div>

    <div class="relative z-10 w-full max-w-md px-6">
        <div class="bg-white/10 backdrop-blur-xl rounded-3xl shadow-2xl border border-white/20 overflow-hidden">
            <div class="p-8 text-center border-b border-white/20 bg-gradient-to-b from-white/5 to-transparent">
                <div class="flex items-center justify-center gap-3 mb-4">
                    <!-- Fixed logo path to use AvatarHelper -->
                    <img class="h-14 w-auto rounded-lg shadow-lg" src="<?= $logoUrl ?>" alt="Logo" onerror="this.onerror=null; this.src='<?= BASE_PATH ?>/assets/logo.png';">
                </div>
                <h1 class="text-3xl font-bold text-white mb-2">Admin Portal</h1>
                <p class="text-blue-100">System Administration Access</p>
            </div>

            <form id="adminLoginForm" class="p-8 space-y-6">
                <div>
                    <label class="block text-sm font-semibold text-white mb-2">Admin Email</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="shield-check" class="h-5 w-5 text-blue-300"></i>
                        </div>
                        <input type="email" name="email" required value="admin@itransfernamibia.com" class="block w-full pl-12 pr-4 py-3.5 bg-white/10 border-2 border-white/20 rounded-xl text-white placeholder-white/50 focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition-all backdrop-blur-sm" placeholder="admin@itransfernamibia.com">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-white mb-2">Admin Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="lock" class="h-5 w-5 text-blue-300"></i>
                        </div>
                        <input type="password" name="password" required class="block w-full pl-12 pr-4 py-3.5 bg-white/10 border-2 border-white/20 rounded-xl text-white placeholder-white/50 focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition-all backdrop-blur-sm" placeholder="••••••••">
                    </div>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <div class="flex items-center">
                        <input type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-white/30 rounded bg-white/10">
                        <label class="ml-2 block text-white/80">Remember me</label>
                    </div>
                </div>

                <button type="submit" class="w-full flex justify-center items-center gap-2 py-4 px-4 border border-transparent rounded-xl shadow-lg text-sm font-bold text-blue-900 bg-gradient-to-r from-yellow-400 to-yellow-500 hover:from-yellow-300 hover:to-yellow-400 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500 transition-all transform hover:-translate-y-1 hover:shadow-2xl">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                    <span>Access Admin Panel</span>
                </button>
            </form>

            <div class="px-8 pb-8 text-center">
                <p class="text-sm text-blue-200">
                    Not an admin? 
                    <a href="<?= BASE_PATH ?>/login" class="font-semibold text-yellow-400 hover:text-yellow-300 transition-colors">User Login</a>
                </p>
            </div>
        </div>

        <div class="mt-8 text-center text-sm text-white/60">
            <p>Protected by enterprise-grade security</p>
        </div>
    </div>

    <script>
        lucide.createIcons();

        document.getElementById('adminLoginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            const btn = e.target.querySelector('button');
            const originalHTML = btn.innerHTML;

            try {
                btn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i> <span>Authenticating...</span>';
                btn.disabled = true;
                lucide.createIcons();

                const response = await fetch('<?= BASE_PATH ?>/api/auth/login.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    const checkResponse = await fetch('<?= BASE_PATH ?>/api/user/type.php');
                    const checkResult = await checkResponse.json();
                    
                    if (checkResult.success && checkResult.data.role === 'admin') {
                        window.location.href = '<?= BASE_PATH ?>/admin/dashboard';
                    } else {
                        alert('Access denied. Admin credentials required.');
                        await fetch('<?= BASE_PATH ?>/api/auth/logout.php', { method: 'POST' });
                    }
                } else {
                    alert(result.message || 'Login failed');
                }
            } catch (error) {
                console.error('[v0] Error:', error);
                alert('An error occurred. Please try again.');
            } finally {
                btn.innerHTML = originalHTML;
                btn.disabled = false;
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>
