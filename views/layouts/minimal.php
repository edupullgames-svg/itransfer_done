<?php
/**
 * Minimal Layout - For onboarding and simple pages
 * No sidebar, clean interface
 */

if (!defined('BASE_PATH')) {
    require_once __DIR__ . '/../../config.php';
}

require_once __DIR__ . '/../../includes/AvatarHelper.php';
$logoUrl = AvatarHelper::getLogoUrl();
$faviconUrl = AvatarHelper::getFaviconUrl();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? APP_NAME; ?></title>
    <!-- Use favicon from AvatarHelper -->
    <link rel="icon" type="image/svg+xml" href="<?= $faviconUrl ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        .gradient-bg {
            background: linear-gradient(135deg, #1e3a5f 0%, #2d5a87 100%);
        }
        .card-shadow {
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }
        .step-active {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }
        .step-completed {
            background: #10b981;
            color: white;
        }
        .step-pending {
            background: #e5e7eb;
            color: #6b7280;
        }
    </style>
    <?php if (isset($extraStyles)) echo $extraStyles; ?>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Add optional header with logo for branding -->
    <?php if (!isset($hideHeader) || !$hideHeader): ?>
    <header class="bg-white border-b border-gray-200 py-4 px-6">
        <div class="max-w-4xl mx-auto flex items-center justify-between">
            <a href="<?= BASE_PATH ?>/" class="flex items-center gap-2">
                <img src="<?= $logoUrl ?>" alt="<?= APP_NAME ?>" class="h-8 w-8 rounded-lg" onerror="this.src='<?= BASE_PATH ?>/public/icon.svg'">
                <span class="font-bold text-lg text-gray-900"><?= APP_NAME ?></span>
            </a>
        </div>
    </header>
    <?php endif; ?>
    
    <?php if (isset($content)) echo $content; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') lucide.createIcons();
        });
    </script>
    <?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
