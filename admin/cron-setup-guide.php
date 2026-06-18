<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth_check.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: /login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cron Job Setup Guide</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-8 max-w-4xl">
        <h1 class="text-3xl font-bold mb-6">Cron Job Setup Guide</h1>
        
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4">📋 Required Cron Jobs</h2>
            <p class="text-gray-600 mb-4">Add these cron jobs in your cPanel or hosting control panel:</p>
            
            <div class="space-y-6">
                <div class="border-l-4 border-blue-500 pl-4">
                    <h3 class="font-semibold text-lg">1. Email Queue Processor</h3>
                    <p class="text-sm text-gray-600 mb-2">Runs every 5 minutes to send queued emails</p>
                    <code class="block bg-gray-100 p-3 rounded text-sm">*/5 * * * * /usr/bin/php <?php echo realpath(__DIR__ . '/../scripts/cron_email_queue.php'); ?></code>
                </div>
                
                <div class="border-l-4 border-green-500 pl-4">
                    <h3 class="font-semibold text-lg">2. Expire Requests</h3>
                    <p class="text-sm text-gray-600 mb-2">Runs every hour to expire old requests</p>
                    <code class="block bg-gray-100 p-3 rounded text-sm">0 * * * * /usr/bin/php <?php echo realpath(__DIR__ . '/../scripts/cron_expire_requests.php'); ?></code>
                </div>
                
                <div class="border-l-4 border-purple-500 pl-4">
                    <h3 class="font-semibold text-lg">3. Daily Cleanup</h3>
                    <p class="text-sm text-gray-600 mb-2">Runs once daily at midnight</p>
                    <code class="block bg-gray-100 p-3 rounded text-sm">0 0 * * * /usr/bin/php <?php echo realpath(__DIR__ . '/../scripts/cron_daily.php'); ?></code>
                </div>
                
                <div class="border-l-4 border-orange-500 pl-4">
                    <h3 class="font-semibold text-lg">4. Scheduled Broadcasts</h3>
                    <p class="text-sm text-gray-600 mb-2">Runs every 15 minutes to send scheduled broadcasts</p>
                    <code class="block bg-gray-100 p-3 rounded text-sm">*/15 * * * * /usr/bin/php <?php echo realpath(__DIR__ . '/../scripts/cron_send_scheduled_broadcasts.php'); ?></code>
                </div>
            </div>
        </div>
        
        <div class="bg-yellow-50 border-l-4 border-yellow-500 p-6 mb-6">
            <h3 class="font-semibold mb-2">⚠️ Important Notes</h3>
            <ul class="list-disc list-inside space-y-1 text-sm text-gray-700">
                <li>Replace <code>/usr/bin/php</code> with your PHP path (use <code>which php</code> to find it)</li>
                <li>Make sure all script files have executable permissions</li>
                <li>Test each cron job manually before setting up automatic execution</li>
                <li>Check the logs folder for execution logs</li>
            </ul>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-semibold mb-4">🧪 Test Cron Jobs Manually</h2>
            <p class="text-gray-600 mb-4">Click these links to test each cron job:</p>
            <div class="space-y-2">
                <a href="/scripts/cron_email_queue.php?cron_key=itransfer_email_cron_2025" target="_blank" class="block bg-blue-100 hover:bg-blue-200 p-3 rounded">Test Email Queue</a>
                <a href="/scripts/cron_expire_requests.php?cron_key=itransfer_cron_2025" target="_blank" class="block bg-green-100 hover:bg-green-200 p-3 rounded">Test Expire Requests</a>
            </div>
        </div>
    </div>
</body>
</html>
