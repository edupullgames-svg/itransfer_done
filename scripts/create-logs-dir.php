<?php
/**
 * Create required directories for iTransfer Namibia
 * Run this script once after deployment
 */

$directories = [
    __DIR__ . '/../logs',
    __DIR__ . '/../assets/uploads',
    __DIR__ . '/../assets/uploads/profiles',
    __DIR__ . '/../assets/uploads/documents',
    __DIR__ . '/../assets/uploads/payments'
];

echo "Creating required directories...\n\n";

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "✓ Created: $dir\n";
        } else {
            echo "✗ Failed to create: $dir\n";
        }
    } else {
        echo "• Already exists: $dir\n";
    }
    
    // Check if writable
    if (is_dir($dir) && is_writable($dir)) {
        echo "  └─ Writable: Yes\n";
    } else {
        echo "  └─ Writable: No (run: chmod 755 $dir)\n";
    }
}

// Create .gitkeep files to preserve directories in git
foreach ($directories as $dir) {
    $gitkeep = $dir . '/.gitkeep';
    if (!file_exists($gitkeep)) {
        file_put_contents($gitkeep, '');
    }
}

echo "\nDone!\n";
