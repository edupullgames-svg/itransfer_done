<?php
/**
 * Database Index Optimizer
 * Safely adds missing indexes to optimize dashboard performance
 * Automatically checks if tables and columns exist before creating indexes
 */

require_once __DIR__ . '/../config.php';

// Color output for CLI
function success($msg) { echo "\033[32m✓ $msg\033[0m\n"; }
function error($msg) { echo "\033[31m✗ $msg\033[0m\n"; }
function info($msg) { echo "\033[34mℹ $msg\033[0m\n"; }
function warning($msg) { echo "\033[33m⚠ $msg\033[0m\n"; }

echo "\n" . str_repeat("=", 70) . "\n";
echo "DATABASE INDEX OPTIMIZER\n";
echo str_repeat("=", 70) . "\n\n";

// Define indexes to create
$indexes = [
    'users' => [
        ['name' => 'idx_users_role_status', 'columns' => ['role', 'approval_status']],
        ['name' => 'idx_users_created_at', 'columns' => ['created_at']],
        ['name' => 'idx_users_subscription', 'columns' => ['subscription_plan', 'status']],
    ],
    'transfer_requests' => [
        ['name' => 'idx_transfer_status', 'columns' => ['status']],
        ['name' => 'idx_transfer_user_status', 'columns' => ['user_id', 'status']],
        ['name' => 'idx_transfer_created', 'columns' => ['created_at']],
        ['name' => 'idx_transfer_featured', 'columns' => ['is_featured', 'created_at']],
    ],
    'payments' => [
        ['name' => 'idx_payments_status', 'columns' => ['status']],
        ['name' => 'idx_payments_user_status', 'columns' => ['user_id', 'status']],
        ['name' => 'idx_payments_created', 'columns' => ['created_at']],
    ],
    'escrow_offers' => [
        ['name' => 'idx_escrow_status', 'columns' => ['status']],
        ['name' => 'idx_escrow_amount', 'columns' => ['amount', 'status']],
    ],
    'matches' => [
        ['name' => 'idx_matches_users', 'columns' => ['user_a_id', 'user_b_id']],
        ['name' => 'idx_matches_status', 'columns' => ['status']],
    ],
    'messages' => [
        ['name' => 'idx_messages_receiver', 'columns' => ['receiver_id', 'is_read']],
    ],
    'subscriptions' => [
        ['name' => 'idx_subs_user_plan', 'columns' => ['user_id', 'plan', 'status']],
    ],
    'profiles' => [
        ['name' => 'idx_profiles_user', 'columns' => ['user_id']],
    ],
];

$totalIndexes = 0;
$createdIndexes = 0;
$skippedIndexes = 0;
$errorCount = 0;

// Function to check if table exists
function tableExists($conn, $tableName) {
    $result = $conn->query("SHOW TABLES LIKE '$tableName'");
    return $result && $result->num_rows > 0;
}

// Function to check if column exists
function columnExists($conn, $tableName, $columnName) {
    $result = $conn->query("SHOW COLUMNS FROM `$tableName` LIKE '$columnName'");
    return $result && $result->num_rows > 0;
}

// Function to check if index exists
function indexExists($conn, $tableName, $indexName) {
    $result = $conn->query("SHOW INDEX FROM `$tableName` WHERE Key_name = '$indexName'");
    return $result && $result->num_rows > 0;
}

// Process each table
foreach ($indexes as $tableName => $tableIndexes) {
    info("Processing table: $tableName");
    
    // Check if table exists
    if (!tableExists($conn, $tableName)) {
        warning("  Table '$tableName' does not exist - skipping");
        echo "\n";
        continue;
    }
    
    // Process each index for this table
    foreach ($tableIndexes as $indexDef) {
        $totalIndexes++;
        $indexName = $indexDef['name'];
        $columns = $indexDef['columns'];
        
        // Check if index already exists
        if (indexExists($conn, $tableName, $indexName)) {
            echo "  ⊙ Index '$indexName' already exists - skipping\n";
            $skippedIndexes++;
            continue;
        }
        
        // Check if all columns exist
        $allColumnsExist = true;
        $missingColumns = [];
        
        foreach ($columns as $column) {
            if (!columnExists($conn, $tableName, $column)) {
                $allColumnsExist = false;
                $missingColumns[] = $column;
            }
        }
        
        if (!$allColumnsExist) {
            warning("  Column(s) missing: " . implode(', ', $missingColumns) . " - skipping index '$indexName'");
            $skippedIndexes++;
            continue;
        }
        
        // Create the index
        $columnList = implode('`, `', $columns);
        $sql = "CREATE INDEX `$indexName` ON `$tableName` (`$columnList`)";
        
        if ($conn->query($sql)) {
            success("  Created index: $indexName (" . implode(', ', $columns) . ")");
            $createdIndexes++;
        } else {
            error("  Failed to create index '$indexName': " . $conn->error);
            $errorCount++;
        }
    }
    
    echo "\n";
}

// Analyze tables to update statistics
info("Analyzing tables to update query optimizer statistics...");
$tablesToAnalyze = array_keys($indexes);

foreach ($tablesToAnalyze as $table) {
    if (tableExists($conn, $table)) {
        if ($conn->query("ANALYZE TABLE `$table`")) {
            echo "  ✓ Analyzed: $table\n";
        }
    }
}

echo "\n" . str_repeat("=", 70) . "\n";
echo "OPTIMIZATION COMPLETE\n";
echo str_repeat("=", 70) . "\n";
echo "Total indexes processed: $totalIndexes\n";
success("Created: $createdIndexes");
echo "Skipped (already exist): $skippedIndexes\n";

if ($errorCount > 0) {
    error("Errors: $errorCount");
} else {
    success("No errors!");
}

echo "\n";
success("Database indexes optimized successfully!");
info("Your admin and user dashboards should now load much faster.");
echo "\n";

$conn->close();
?>
