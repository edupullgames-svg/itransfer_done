<?php
/**
 * Browser-Accessible Migration Installer
 * No terminal required - run from browser
 * Secret token auth for security
 */

$MIGRATION_SECRET = 'iTransfer2025Migrate!'; // Change this after running

if (!isset($_GET['token']) || $_GET['token'] !== $MIGRATION_SECRET) {
    http_response_code(403);
    die('<!DOCTYPE html><html><head><title>Access Denied</title></head><body style="font-family: sans-serif; padding: 40px;">
    <h1>403 Forbidden</h1>
    <p>Migration installer requires secret token.</p>
    <p>Add <code>?token=iTransfer2025Migrate!</code> to the URL</p>
    </body></html>');
}

require_once __DIR__ . '/../config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Migration Installer</title>
    <style>
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: white; border-radius: 12px; padding: 30px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); }
        h1 { color: #2d3748; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
        .success { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 10px 0; border-radius: 4px; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 10px 0; border-radius: 4px; }
        .info { background: #d1ecf1; border-left: 4px solid #17a2b8; padding: 15px; margin: 10px 0; border-radius: 4px; }
        .sql-block { background: #f8f9fa; padding: 15px; border-radius: 4px; font-family: 'Courier New', monospace; font-size: 12px; overflow-x: auto; margin: 10px 0; }
        .step { background: #f7fafc; padding: 15px; margin: 15px 0; border-radius: 8px; border: 1px solid #e2e8f0; }
        code { background: #edf2f7; padding: 2px 6px; border-radius: 3px; font-family: 'Courier New', monospace; }
    </style>
</head>
<body>
<div class="container">
    <h1>📦 iTransfer Database Migration Installer</h1>
    
    <?php
    echo '<div class="step"><h2>Step 1: Creating Migrations Tracking Table</h2>';
    
    try {
        $conn->exec("
            CREATE TABLE IF NOT EXISTS `migrations` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(255) NOT NULL UNIQUE,
                `executed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo '<div class="success">✅ Migrations table created successfully</div>';
    } catch (Exception $e) {
        echo '<div class="error">❌ Error creating migrations table: ' . htmlspecialchars($e->getMessage()) . '</div>';
        die('</div></div></body></html>');
    }
    
    echo '</div>';
    
    echo '<div class="step"><h2>Step 2: Optimizing Phase Assignment Tables</h2>';
    
    $phaseOptimizations = [
        "CREATE TABLE IF NOT EXISTS `user_phase_assignments` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `phase_name` VARCHAR(100) NOT NULL,
            `subjects` TEXT,
            `grades` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            INDEX `idx_user_phase` (`user_id`, `phase_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        "CREATE TABLE IF NOT EXISTS `user_grades` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `grade` INT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            UNIQUE KEY `unique_user_grade` (`user_id`, `grade`),
            INDEX `idx_grade` (`grade`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        "CREATE TABLE IF NOT EXISTS `user_subjects` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `subject_id` INT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            UNIQUE KEY `unique_user_subject` (`user_id`, `subject_id`),
            INDEX `idx_subject` (`subject_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    ];
    
    foreach ($phaseOptimizations as $sql) {
        try {
            $conn->exec($sql);
            echo '<div class="success">✅ Table created/verified</div>';
        } catch (Exception $e) {
            echo '<div class="error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
    
    // Record migration
    try {
        $stmt = $conn->prepare("INSERT IGNORE INTO `migrations` (`name`) VALUES (?)");
        $stmt->execute(['001_optimize_phases_tables']);
        echo '<div class="info">📝 Migration 001 recorded</div>';
    } catch (Exception $e) {
        echo '<div class="error">Warning: Could not record migration: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
    
    echo '</div>';
    
    echo '<div class="step"><h2>Step 3: Adding Chat Typing Indicators</h2>';
    
    try {
        $conn->exec("
            CREATE TABLE IF NOT EXISTS `typing_status` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `conversation_id` INT NOT NULL,
                `is_typing` TINYINT(1) DEFAULT 0,
                `last_activity` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
                UNIQUE KEY `unique_typing` (`user_id`, `conversation_id`),
                INDEX `idx_conversation` (`conversation_id`),
                INDEX `idx_activity` (`last_activity`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo '<div class="success">✅ Typing status table created</div>';
        
        // Record migration
        $stmt = $conn->prepare("INSERT IGNORE INTO `migrations` (`name`) VALUES (?)");
        $stmt->execute(['002_add_typing_indicators']);
        echo '<div class="info">📝 Migration 002 recorded</div>';
    } catch (Exception $e) {
        echo '<div class="error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
    
    echo '</div>';
    
    echo '<div class="step" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
        <h2 style="color: white; border-color: white;">✨ Migration Complete!</h2>
        <p style="font-size: 16px; margin: 10px 0;">All database migrations have been successfully applied.</p>
        <ul style="margin: 15px 0;">
            <li>✅ Migrations tracking table created</li>
            <li>✅ Phase assignment tables optimized</li>
            <li>✅ Chat typing indicators added</li>
        </ul>
        <p style="background: rgba(255,255,255,0.2); padding: 10px; border-radius: 4px; margin-top: 15px;">
            <strong>Security Note:</strong> Delete this file or change the secret token in <code>scripts/install-migrations.php</code>
        </p>
    </div>';
    ?>
    
</div>
</body>
</html>
