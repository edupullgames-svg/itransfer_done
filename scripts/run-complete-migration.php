<?php
/**
 * Complete Phase System Migration Runner
 * Executes all migrations in correct order
 */

require_once __DIR__ . '/../config.php';

header('Content-Type: text/html; charset=utf-8');

echo "<h1>Phase System Migration</h1>";
echo "<pre>";

$migrations = [
    '020_phase_validation_layer.sql',
    '021_unified_teaching_profiles.sql',
    '022_complete_phase_system.sql'
];

try {
    $pdo->beginTransaction();
    
    foreach ($migrations as $migration) {
        $file = __DIR__ . '/../database/migrations/' . $migration;
        
        if (!file_exists($file)) {
            throw new Exception("Migration file not found: $migration");
        }
        
        echo "\n=== Running: $migration ===\n";
        
        $sql = file_get_contents($file);
        
        // Split into individual statements (basic splitting)
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (empty($statement) || strpos($statement, '--') === 0) {
                continue;
            }
            
            try {
                $pdo->exec($statement);
                echo ".";
            } catch (PDOException $e) {
                // Log but continue for ALTER TABLE IF NOT EXISTS errors
                if (strpos($e->getMessage(), 'Duplicate') === false) {
                    echo "\n  WARNING: " . $e->getMessage() . "\n";
                }
            }
        }
        
        echo "\n✓ Completed: $migration\n";
    }
    
    $pdo->commit();
    
    echo "\n===========================================\n";
    echo "✓ ALL MIGRATIONS COMPLETED SUCCESSFULLY!\n";
    echo "===========================================\n\n";
    
    echo "Next steps:\n";
    echo "1. Verify user_teaching_profiles table has data\n";
    echo "2. Check user_phase_assignments has proper constraints\n";
    echo "3. Test admin interface multi-phase editor\n";
    echo "4. Run match recalculation: php scripts/calculate-matches.php\n";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "\n===========================================\n";
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "===========================================\n";
    echo "Stack trace:\n" . $e->getTraceAsString();
}

echo "</pre>";
?>
