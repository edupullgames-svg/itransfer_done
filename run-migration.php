<?php
/**
 * Database Migration Runner
 * Safely executes the user location and status columns migration
 */

require_once 'config.php';

// Only allow admin access
if (!isset($_SESSION['user_id'])) {
    die('Access denied: Please log in first');
}

$user = getCurrentUser();
if (!$user || !in_array($user['role'], ['admin', 'super_admin'])) {
    die('Access denied: Admin access required');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Migration Runner</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 p-8">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-4">Database Migration Runner</h1>
            
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <p class="text-sm text-blue-800">
                    <strong>Database:</strong> <?php echo htmlspecialchars(DB_NAME); ?><br>
                    <strong>Host:</strong> <?php echo htmlspecialchars(DB_HOST); ?><br>
                    <strong>User:</strong> <?php echo htmlspecialchars(DB_USER); ?>
                </p>
            </div>

            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_migration'])) {
                $migrationFile = __DIR__ . '/database/migrations/001_add_user_location_and_status_columns.sql';

                if (!file_exists($migrationFile)) {
                    echo '<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">';
                    echo '<p class="text-red-800">ERROR: Migration file not found at: ' . htmlspecialchars($migrationFile) . '</p>';
                    echo '</div>';
                } else {
                    echo '<h2 class="text-2xl font-bold text-gray-900 mb-4">Running Migration...</h2>';
                    echo '<div class="bg-gray-50 rounded-lg p-4 mb-6 font-mono text-sm overflow-auto max-h-96">';

                    $sql = file_get_contents($migrationFile);
                    
                    // Execute the entire SQL file
                    try {
                        $pdo->exec($sql);
                        echo '<p class="text-green-600">✓ Migration executed successfully!</p>';
                        
                        // Verify columns were added
                        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'current_region_id'");
                        if ($stmt->rowCount() > 0) {
                            echo '<p class="text-green-600">✓ Column current_region_id verified</p>';
                        }
                        
                        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'approval_status'");
                        if ($stmt->rowCount() > 0) {
                            echo '<p class="text-green-600">✓ Column approval_status verified</p>';
                        }
                        
                        echo '</div>';
                        echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">';
                        echo '<p class="text-green-800 font-bold">✓ MIGRATION COMPLETED SUCCESSFULLY!</p>';
                        echo '<p class="text-green-700 text-sm mt-2">You can now test the diagnostic pages.</p>';
                        echo '</div>';
                        
                    } catch (PDOException $e) {
                        echo '<p class="text-red-600">✗ Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
                        echo '</div>';
                        echo '<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">';
                        echo '<p class="text-red-800 font-bold">Migration encountered errors</p>';
                        echo '<p class="text-red-700 text-sm mt-2">Some errors are expected if columns already exist.</p>';
                        echo '</div>';
                    }
                }
                
                echo '<div class="flex gap-4">';
                echo '<a href="/admin/system-diagnostics.php" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Test System Diagnostics</a>';
                echo '<a href="/admin/match-diagnostics.php" class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700">Test Match Diagnostics</a>';
                echo '</div>';
                
            } else {
                ?>
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                    <h3 class="font-bold text-yellow-900 mb-2">⚠️ Warning</h3>
                    <p class="text-yellow-800 text-sm">
                        This will modify your database by adding new columns to the users table.
                        Make sure you have a backup before proceeding.
                    </p>
                </div>

                <div class="bg-gray-50 rounded-lg p-4 mb-6">
                    <h3 class="font-bold text-gray-900 mb-2">This migration will:</h3>
                    <ul class="list-disc list-inside text-sm text-gray-700 space-y-1">
                        <li>Add current_region_id, current_circuit_id, current_school_id columns</li>
                        <li>Add primary_teaching_phase, approval_status, subscription_plan columns</li>
                        <li>Add approved_at and approved_by columns</li>
                        <li>Create foreign key constraints for data integrity</li>
                        <li>Add indexes for query performance</li>
                        <li>Migrate existing location data from profiles table</li>
                        <li>Set existing active users to approved status</li>
                    </ul>
                </div>

                <form method="POST" onsubmit="return confirm('Are you sure you want to run this migration? Make sure you have a database backup!');">
                    <input type="hidden" name="confirm_migration" value="1">
                    <button type="submit" class="px-6 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">
                        Run Migration
                    </button>
                    <a href="/admin" class="ml-4 px-6 py-3 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition inline-block">
                        Cancel
                    </a>
                </form>
                <?php
            }
            ?>
        </div>
    </div>
</body>
</html>
