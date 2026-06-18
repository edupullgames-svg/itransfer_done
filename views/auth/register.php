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
    <title>Register - iTransfer Namibia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 bg-white p-10 rounded-2xl shadow-lg">
        <div class="text-center">
            <!-- Fixed logo path to use AvatarHelper -->
            <img class="mx-auto h-16 w-auto" src="<?= $logoUrl ?>" alt="iTransfer" onerror="this.onerror=null; this.src='<?= BASE_PATH ?>/assets/logo.png';">
            <h2 class="mt-6 text-3xl font-bold text-gray-900">Create Account</h2>
        </div>

        <div id="message-box" class="hidden rounded-xl p-4 mb-4"></div>

        <form id="registerForm" class="mt-8 space-y-5">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">First Name <span class="text-red-500">*</span></label>
                    <input type="text" name="first_name" id="first_name" required class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    <p id="first_name_error" class="text-red-500 text-xs mt-1 hidden">First name is required</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Last Name <span class="text-red-500">*</span></label>
                    <input type="text" name="last_name" id="last_name" required class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    <p id="last_name_error" class="text-red-500 text-xs mt-1 hidden">Last name is required</p>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Email <span class="text-red-500">*</span></label>
                <input type="email" name="email" id="email" required class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                <p id="email_error" class="text-red-500 text-xs mt-1 hidden">Please enter a valid email address</p>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Phone <span class="text-red-500">*</span></label>
                <input type="tel" name="phone" id="phone" required placeholder="+264 81 123 4567" class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                <p id="phone_error" class="text-red-500 text-xs mt-1 hidden">Phone number is required</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Gender <span class="text-red-500">*</span></label>
                <select name="gender" id="gender" required class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="">Select Gender...</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
                <p id="gender_error" class="text-red-500 text-xs mt-1 hidden">Please select your gender</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Role <span class="text-red-500">*</span></label>
                <select name="role" id="role" required class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="">Select Role...</option>
                    <optgroup label="Teaching Staff">
                        <option value="teacher">Teacher</option>
                        <option value="hod">Head of Department (HOD)</option>
                        <option value="deputy_principal">Deputy Principal</option>
                        <option value="principal">Principal</option>
                    </optgroup>
                    <optgroup label="Support Staff">
                        <option value="secretary">School Secretary</option>
                        <option value="catering_matron">Catering Matron</option>
                        <option value="chief_matron">Chief Matron</option>
                        <option value="household_matron">Household Matron</option>
                        <option value="childcare_matron">Childcare Matron</option>
                        <option value="cleaner">Cleaner</option>
                        <option value="clerk">Clerk</option>
                    </optgroup>
                </select>
                <p id="role_error" class="text-red-500 text-xs mt-1 hidden">Please select your role</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Plan <span class="text-red-500">*</span></label>
                <select name="plan" id="plan" required class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="">Select a Plan...</option>
                    <option value="free">Free Plan (N$0/month)</option>
                    <option value="standard">Standard Plan (N$100/month)</option>
                    <option value="premium">Premium Plan (N$200/month)</option>
                </select>
                <p id="plan_error" class="text-red-500 text-xs mt-1 hidden">Please select a plan</p>
                <p class="text-xs text-gray-500 mt-1">You can upgrade anytime after registration</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Password <span class="text-red-500">*</span></label>
                <input type="password" name="password" id="password" required minlength="6" class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
                <p id="password_error" class="text-red-500 text-xs mt-1 hidden">Password must be at least 6 characters</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Confirm Password <span class="text-red-500">*</span></label>
                <input type="password" name="password_confirm" id="password_confirm" required minlength="6" class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                <p id="password_confirm_error" class="text-red-500 text-xs mt-1 hidden">Passwords do not match</p>
            </div>

            <button type="submit" id="submitBtn" class="w-full py-3 px-4 bg-blue-600 text-white font-bold rounded-lg hover:bg-blue-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                <span>Create Account</span>
            </button>
        </form>
        
        <p class="text-center text-sm text-gray-600">
            Already have an account? <a href="<?= BASE_PATH ?>/login" class="text-blue-600 font-medium">Log in</a>
        </p>
    </div>

    <div id="toast-container" class="fixed top-4 right-4 z-50"></div>

    <script>
    lucide.createIcons();
    
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('password_confirm');
    const confirmError = document.getElementById('password_confirm_error');

    function validatePasswords() {
        if (confirmInput.value && passwordInput.value !== confirmInput.value) {
            confirmError.classList.remove('hidden');
            confirmInput.classList.add('border-red-500');
            return false;
        } else {
            confirmError.classList.add('hidden');
            confirmInput.classList.remove('border-red-500');
            return true;
        }
    }

    confirmInput.addEventListener('input', validatePasswords);
    passwordInput.addEventListener('input', validatePasswords);

    function validateForm() {
        let isValid = true;
        const fields = [
            { id: 'first_name', errorId: 'first_name_error', message: 'First name is required' },
            { id: 'last_name', errorId: 'last_name_error', message: 'Last name is required' },
            { id: 'email', errorId: 'email_error', message: 'Please enter a valid email address', validate: (val) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val) },
            { id: 'phone', errorId: 'phone_error', message: 'Phone number is required' },
            { id: 'gender', errorId: 'gender_error', message: 'Please select your gender' },
            { id: 'role', errorId: 'role_error', message: 'Please select your role' },
            { id: 'plan', errorId: 'plan_error', message: 'Please select a plan' },
            { id: 'password', errorId: 'password_error', message: 'Password must be at least 6 characters', validate: (val) => val.length >= 6 },
        ];

        fields.forEach(field => {
            const input = document.getElementById(field.id);
            const error = document.getElementById(field.errorId);
            const value = input.value.trim();
            
            let fieldValid = true;
            if (!value) {
                fieldValid = false;
            } else if (field.validate && !field.validate(value)) {
                fieldValid = false;
            }
            
            if (!fieldValid) {
                error.textContent = field.message;
                error.classList.remove('hidden');
                input.classList.add('border-red-500');
                isValid = false;
            } else {
                error.classList.add('hidden');
                input.classList.remove('border-red-500');
            }
        });

        if (!validatePasswords()) {
            isValid = false;
        }

        return isValid;
    }

    // Clear errors on input
    document.querySelectorAll('input, select').forEach(input => {
        input.addEventListener('input', function() {
            const errorId = this.id + '_error';
            const error = document.getElementById(errorId);
            if (error) {
                error.classList.add('hidden');
            }
            this.classList.remove('border-red-500');
        });
    });

    function showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        const bgColor = type === 'success' ? 'bg-green-500' : 'bg-red-500';
        const icon = type === 'success' ? 'check-circle' : 'alert-circle';
        
        toast.className = `${bgColor} text-white px-6 py-4 rounded-xl shadow-2xl flex items-center gap-3 transform translate-x-full transition-transform duration-300`;
        toast.innerHTML = `
            <i data-lucide="${icon}" class="w-5 h-5"></i>
            <span class="font-medium">${message}</span>
        `;
        
        container.appendChild(toast);
        lucide.createIcons();
        
        setTimeout(() => toast.classList.remove('translate-x-full'), 10);
        
        setTimeout(() => {
            toast.classList.add('translate-x-full');
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    }

    document.getElementById('registerForm').addEventListener('submit', async (e) => {
        e.preventDefault();

        if (!validateForm()) {
            return;
        }

        const formData = new FormData(e.target);
        
        const data = {
            name: formData.get('first_name').trim() + ' ' + formData.get('last_name').trim(),
            email: formData.get('email').trim(),
            phone: formData.get('phone').trim(),
            gender: formData.get('gender'),
            role: formData.get('role'),
            plan: formData.get('plan') || 'free',
            password: formData.get('password'),
            password_confirm: formData.get('password_confirm')
        };

        const btn = document.getElementById('submitBtn');
        const originalHTML = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i><span>Creating account...</span>';
        btn.disabled = true;
        lucide.createIcons();
        
        const msgBox = document.getElementById('message-box');

        try {
            const response = await fetch('<?= BASE_PATH ?>/api/auth/register.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await response.json();

            if (result.success) {
                showToast('Registration successful! Check your email for confirmation.', 'success');
                
                msgBox.className = 'bg-green-100 text-green-800 p-4 rounded-lg mb-4 text-center border border-green-200';
                msgBox.innerHTML = `
                    <div class="flex items-center justify-center gap-2 mb-2">
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                        <strong>Registration Successful!</strong>
                    </div>
                    <p class="text-sm">A welcome email has been sent to <strong>${data.email}</strong>.</p>
                    <p class="text-sm mt-1">Redirecting to login page...</p>
                `;
                msgBox.classList.remove('hidden');
                lucide.createIcons();
                
                setTimeout(() => {
                    window.location.href = '<?= BASE_PATH ?>/login?registered=true';
                }, 2000);
            } else {
                showToast(result.message || 'Registration failed. Please try again.', 'error');
                
                msgBox.className = 'bg-red-100 text-red-800 p-4 rounded-lg mb-4 text-center border border-red-200';
                msgBox.innerHTML = `
                    <div class="flex items-center justify-center gap-2">
                        <i data-lucide="alert-circle" class="w-5 h-5"></i>
                        <span>${result.message || 'Registration failed. Please try again.'}</span>
                    </div>
                `;
                msgBox.classList.remove('hidden');
                lucide.createIcons();
                
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            }
        } catch (err) {
            console.error('Registration error:', err);
            showToast('Connection error. Please check your internet and try again.', 'error');
            
            msgBox.className = 'bg-red-100 text-red-800 p-4 rounded-lg mb-4 text-center border border-red-200';
            msgBox.innerHTML = `
                <div class="flex items-center justify-center gap-2">
                    <i data-lucide="wifi-off" class="w-5 h-5"></i>
                    <span>Connection error. Please check your internet and try again.</span>
                </div>
            `;
            msgBox.classList.remove('hidden');
            lucide.createIcons();
            
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        }
    });
    </script>
</body>
</html>
