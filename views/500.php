<?php
/**
 * 500 Internal Server Error Page
 */
http_response_code(500);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Server Error - iTransfer Namibia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full">
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <div class="flex items-start gap-4 mb-6">
                <div class="w-20 h-20 flex-shrink-0 bg-red-100 rounded-full flex items-center justify-center">
                    <svg class="w-10 h-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <div class="flex-1">
                    <!-- Improved error page with more detail -->
                    <h1 class="text-2xl font-bold text-gray-900 mb-2">Internal Server Error</h1>
                    <p class="text-gray-600 mb-4">We're experiencing technical difficulties. The error has been logged and our team will investigate.</p>
                    
                    <?php if (defined('APP_ENV') && APP_ENV === 'development'): ?>
                        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                            <p class="text-sm text-red-800 font-mono">
                                <strong>Development Mode:</strong> Check error logs for details
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="bg-gray-50 rounded-lg p-4 mb-6">
                        <p class="text-sm text-gray-600"><strong>Error Code:</strong> 500</p>
                        <p class="text-sm text-gray-600"><strong>Timestamp:</strong> <?= date('Y-m-d H:i:s') ?></p>
                        <p class="text-sm text-gray-600"><strong>Request ID:</strong> <?= uniqid() ?></p>
                    </div>
                </div>
            </div>
            
            <div class="space-y-3">
                <a href="/" class="block w-full bg-blue-600 hover:bg-blue-700 text-white text-center font-semibold py-3 px-6 rounded-xl transition">
                    Return to Home
                </a>
                <button onclick="location.reload()" class="block w-full bg-gray-100 hover:bg-gray-200 text-gray-700 text-center font-semibold py-3 px-6 rounded-xl transition">
                    Try Again
                </button>
                <a href="mailto:support@itransfernamibia.com?subject=Error%20Report&body=Error%20500%20occurred%20at%20<?= urlencode(date('Y-m-d H:i:s')) ?>" 
                   class="block w-full bg-red-50 hover:bg-red-100 text-red-600 text-center font-semibold py-3 px-6 rounded-xl transition">
                    Contact Support
                </a>
            </div>
        </div>
        <p class="mt-6 text-sm text-gray-500 text-center">
            Need immediate help? Call us or email <a href="mailto:support@itransfernamibia.com" class="text-blue-600 hover:underline">support@itransfernamibia.com</a>
        </p>
    </div>
</body>
</html>
