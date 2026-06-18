<?php
// Reset password completion page - user arrives here from email link with token
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../partials/header.php';

$token = $_GET['token'] ?? '';

// Validate token exists
if (empty($token)) {
    $error = 'Invalid or missing reset token. Please request a new password reset link.';
}
?>

<div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 bg-white p-8 rounded-xl shadow-lg">
        <div>
            <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">Set New Password</h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Enter your new password below.
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                <?= htmlspecialchars($error) ?>
                <p class="mt-2">
                    <a href="<?= BASE_PATH ?>/forgot-password" class="text-red-600 font-medium hover:underline">Request a new reset link</a>
                </p>
            </div>
        <?php else: ?>
            <div id="message-box" class="hidden rounded-xl p-4 mb-4"></div>

            <form class="mt-8 space-y-6" id="resetPasswordForm">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                    <input id="password" name="password" type="password" required minlength="6" 
                           class="appearance-none rounded-lg relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" 
                           placeholder="Enter new password (min. 6 characters)">
                </div>

                <div>
                    <label for="password_confirm" class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                    <input id="password_confirm" name="password_confirm" type="password" required minlength="6" 
                           class="appearance-none rounded-lg relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" 
                           placeholder="Confirm new password">
                    <p id="password-error" class="text-red-500 text-xs mt-1 hidden">Passwords do not match</p>
                </div>

                <div>
                    <button type="submit" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-bold rounded-lg text-white bg-blue-900 hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition">
                        Reset Password
                    </button>
                </div>
                
                <div class="text-center">
                    <a href="<?= BASE_PATH ?>/login" class="font-medium text-blue-600 hover:text-blue-500">Back to Login</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
const passwordInput = document.getElementById('password');
const confirmInput = document.getElementById('password_confirm');
const passwordError = document.getElementById('password-error');

function validatePasswords() {
    if (confirmInput && confirmInput.value && passwordInput.value !== confirmInput.value) {
        passwordError.classList.remove('hidden');
        confirmInput.classList.add('border-red-500');
        return false;
    } else if (passwordError) {
        passwordError.classList.add('hidden');
        if (confirmInput) confirmInput.classList.remove('border-red-500');
        return true;
    }
    return true;
}

if (confirmInput) {
    confirmInput.addEventListener('input', validatePasswords);
}
if (passwordInput) {
    passwordInput.addEventListener('input', validatePasswords);
}

const form = document.getElementById('resetPasswordForm');
if (form) {
    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        if (!validatePasswords()) {
            alert('Passwords do not match');
            return;
        }

        const formData = new FormData(e.target);
        const data = {
            token: formData.get('token'),
            password: formData.get('password')
        };

        const btn = e.target.querySelector('button');
        const originalText = btn.innerText;
        btn.innerText = 'Resetting...';
        btn.disabled = true;

        const msgBox = document.getElementById('message-box');

        try {
            const response = await fetch('<?= BASE_PATH ?>/api/auth/complete-reset.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await response.json();

            if (result.success) {
                msgBox.className = 'bg-green-100 text-green-800 p-4 rounded-lg mb-4 text-center';
                msgBox.innerText = 'Password reset successful! Redirecting to login...';
                msgBox.classList.remove('hidden');
                setTimeout(() => window.location.href = '<?= BASE_PATH ?>/login', 2000);
            } else {
                msgBox.className = 'bg-red-100 text-red-800 p-4 rounded-lg mb-4 text-center';
                msgBox.innerText = result.message || 'Password reset failed. The link may have expired.';
                msgBox.classList.remove('hidden');
                btn.innerText = originalText;
                btn.disabled = false;
            }
        } catch (err) {
            alert('Connection Error. Please try again.');
            btn.innerText = originalText;
            btn.disabled = false;
        }
    });
}
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
