<?php
/**
 * Migration Runner - FIXED VERSION
 * Execute all SQL migrations in order
 * Creates migrations table first, then tracks each migration
 */

require_once __DIR__ . '/../config.php';

echo "=== iTransfer Namibia - Database Migrations ===\n\n";
echo "Step 1: Creating migrations tracking table...\n";

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `migrations` (
          `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
          `name` VARCHAR(255) NOT NULL,
          `executed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `unique_migration_name` (`name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ Migrations table ready\n\n";
} catch (PDOException $e) {
    die("✗ Failed to create migrations table: " . $e->getMessage() . "\n");
}

$migrationsDir = __DIR__ . '/migrations';
$migrations = glob($migrationsDir . '/*.sql');
sort($migrations);

echo "Step 2: Running migrations...\n\n";

foreach ($migrations as $migrationFile) {
    $migrationName = basename($migrationFile, '.sql');
    
    $check = $pdo->prepare("SELECT COUNT(*) FROM migrations WHERE name = ?");
    $check->execute([$migrationName]);
    if ($check->fetchColumn() > 0) {
        echo "⊙ Migration $migrationName already applied, skipping\n";
        continue;
    }
    
    echo "Running migration: $migrationName\n";
    
    try {
        $sql = file_get_contents($migrationFile);
        
        // Split statements but handle multi-line properly
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            function($stmt) { 
                $cleaned = trim($stmt);
                return !empty($cleaned) && !preg_match('/^--/', $cleaned); 
            }
        );
        
        $pdo->beginTransaction();
        
        foreach ($statements as $statement) {
            if (empty(trim($statement))) continue;
            $pdo->exec($statement);
        }
        
        $pdo->exec("
            INSERT INTO migrations (name, executed_at) 
            VALUES ('$migrationName', NOW())
        ");
        
        $pdo->commit();
        echo "✓ Migration $migrationName completed successfully\n\n";
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo "✗ Migration $migrationName failed: " . $e->getMessage() . "\n\n";
        echo "SQL State: " . $e->getCode() . "\n";
        echo "Full error: " . print_r($e->errorInfo, true) . "\n\n";
        exit(1);
    }
}

echo "=== All migrations completed successfully ===\n";
echo "\nNext steps:\n";
echo "1. Test edit-phases functionality at /dashboard/edit-phases\n";
echo "2. Test chat typing indicators at /dashboard/chat\n";
echo "3. Verify all admin CRUD operations work correctly\n";
?>
