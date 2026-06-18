<?php
/**
 * Database Migration Runner v3.2.0
 * 
 * Applies necessary database migrations for the matching engine and admin filters
 * Can be run from admin panel or command line
 * 
 * Usage: 
 *   Browser: /admin/tools/run-migration.php
 *   CLI: php run-migration.php
 */

// Determine if running from CLI or web
$isCli = php_sapi_name() === 'cli';

if (!$isCli) {
    ob_start();
}

require_once __DIR__ . '/../../config.php';

if (!$isCli) {
    require_once __DIR__ . '/../../includes/Auth.php';
    
    if (!Auth::check() || !Auth::isAdminLevel()) {
        header('Location: /login.php');
        exit;
    }
    
    ob_end_clean();
}

$output = [];
$errors = [];

function addOutput($message, $type = 'info') {
    global $output;
    $output[] = [
        'message' => $message,
        'type' => $type,
        'timestamp' => date('H:i:s')
    ];
    if (php_sapi_name() === 'cli') {
        echo "[" . date('H:i:s') . "] " . ($type === 'error' ? 'ERROR: ' : ($type === 'success' ? 'OK: ' : '')) . $message . "\n";
    }
}

function addError($message) {
    global $errors;
    $errors[] = $message;
    addOutput($message, 'error');
}

addOutput("Starting database migration v3.2.0", 'header');

try {
    global $pdo;
    
    if (!$pdo) {
        addError("Database connection not available");
        throw new Exception("No PDO connection");
    }
    
    // Migration 1: Add missing columns to match_scores table
    addOutput("Checking match_scores table columns...");
    
    $existingColumns = [];
    $stmt = $pdo->query("DESCRIBE match_scores");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $existingColumns[] = $row['Field'];
    }
    
    $columnsToAdd = [
        'request_a_id' => 'INT NULL',
        'request_b_id' => 'INT NULL',
        'location_score' => 'DECIMAL(5,2) DEFAULT 0.00',
        'phase_score' => 'DECIMAL(5,2) DEFAULT 0.00',
        'is_mutual_match' => 'TINYINT(1) DEFAULT 0',
        'match_quality' => 'VARCHAR(50) DEFAULT NULL',
        'last_calculated' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
    ];
    
    foreach ($columnsToAdd as $column => $definition) {
        if (!in_array($column, $existingColumns)) {
            try {
                $pdo->exec("ALTER TABLE match_scores ADD COLUMN $column $definition");
                addOutput("Added column: match_scores.$column", 'success');
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate column') === false) {
                    addError("Failed to add column $column: " . $e->getMessage());
                }
            }
        } else {
            addOutput("Column already exists: match_scores.$column", 'info');
        }
    }
    
    // Migration 2: Create subject_catalog table if missing
    addOutput("Checking subject_catalog table...");
    
    try {
        $pdo->query("SELECT 1 FROM subject_catalog LIMIT 1");
        addOutput("Table exists: subject_catalog", 'info');
    } catch (PDOException $e) {
        addOutput("Creating subject_catalog table...");
        $pdo->exec("
            CREATE TABLE subject_catalog (
                id INT PRIMARY KEY AUTO_INCREMENT,
                subject_name VARCHAR(255) NOT NULL,
                phase VARCHAR(100) DEFAULT NULL,
                is_active TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_subject_phase (subject_name, phase),
                KEY idx_active (is_active),
                KEY idx_subject_name (subject_name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        addOutput("Created table: subject_catalog", 'success');
        
        // Populate from subjects table
        $pdo->exec("
            INSERT IGNORE INTO subject_catalog (subject_name, is_active)
            SELECT DISTINCT name, 1 FROM subjects WHERE name IS NOT NULL AND name != ''
        ");
        addOutput("Populated subject_catalog from subjects table", 'success');
    }
    
    // Migration 3: Ensure user_phase_assignments table exists
    addOutput("Checking user_phase_assignments table...");
    
    try {
        $pdo->query("SELECT 1 FROM user_phase_assignments LIMIT 1");
        addOutput("Table exists: user_phase_assignments", 'info');
    } catch (PDOException $e) {
        addOutput("Creating user_phase_assignments table...");
        $pdo->exec("
            CREATE TABLE user_phase_assignments (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                phase VARCHAR(100) NOT NULL,
                subject_id INT NULL,
                is_primary_assignment TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_user_id (user_id),
                KEY idx_phase (phase),
                KEY idx_subject_id (subject_id),
                KEY idx_primary (is_primary_assignment),
                CONSTRAINT fk_upa_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        addOutput("Created table: user_phase_assignments", 'success');
    }
    
    // Migration 4: Ensure user_grades table exists
    addOutput("Checking user_grades table...");
    
    try {
        $pdo->query("SELECT 1 FROM user_grades LIMIT 1");
        addOutput("Table exists: user_grades", 'info');
    } catch (PDOException $e) {
        addOutput("Creating user_grades table...");
        $pdo->exec("
            CREATE TABLE user_grades (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                grade_level VARCHAR(50) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_user_id (user_id),
                KEY idx_grade_level (grade_level),
                UNIQUE KEY unique_user_grade (user_id, grade_level),
                CONSTRAINT fk_ug_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        addOutput("Created table: user_grades", 'success');
    }
    
    // Migration 5: Ensure user_subjects table exists
    addOutput("Checking user_subjects table...");
    
    try {
        $pdo->query("SELECT 1 FROM user_subjects LIMIT 1");
        addOutput("Table exists: user_subjects", 'info');
    } catch (PDOException $e) {
        addOutput("Creating user_subjects table...");
        $pdo->exec("
            CREATE TABLE user_subjects (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                subject_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_user_id (user_id),
                KEY idx_subject_id (subject_id),
                UNIQUE KEY unique_user_subject (user_id, subject_id),
                CONSTRAINT fk_us_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_us_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        addOutput("Created table: user_subjects", 'success');
    }
    
    // Migration 6: Add indexes for performance
    addOutput("Adding performance indexes...");
    
    $indexes = [
        ['match_scores', 'idx_match_quality', 'match_quality'],
        ['match_scores', 'idx_is_mutual', 'is_mutual_match'],
        ['match_scores', 'idx_request_a', 'request_a_id'],
        ['match_scores', 'idx_request_b', 'request_b_id'],
        ['transfer_requests', 'idx_tr_current_region', 'current_region_id'],
        ['transfer_requests', 'idx_tr_desired_region', 'desired_region_id'],
        ['transfer_requests', 'idx_tr_status', 'status']
    ];
    
    foreach ($indexes as $idx) {
        list($table, $indexName, $column) = $idx;
        try {
            // Check if index exists
            $checkStmt = $pdo->prepare("
                SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?
            ");
            $checkStmt->execute([$table, $indexName]);
            if ($checkStmt->fetchColumn() == 0) {
                $pdo->exec("CREATE INDEX $indexName ON $table ($column)");
                addOutput("Added index: $table.$indexName", 'success');
            } else {
                addOutput("Index exists: $table.$indexName", 'info');
            }
        } catch (PDOException $e) {
            // Index might already exist or column doesn't exist
            if (strpos($e->getMessage(), 'Duplicate') === false && strpos($e->getMessage(), 'Unknown column') === false) {
                addError("Index $indexName error: " . $e->getMessage());
            }
        }
    }
    
    // Migration 7: Add unique constraint for match_scores user pairs
    addOutput("Checking unique constraint on match_scores...");
    
    try {
        $checkStmt = $pdo->prepare("
            SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'match_scores' AND INDEX_NAME = 'unique_user_pair'
        ");
        $checkStmt->execute();
        if ($checkStmt->fetchColumn() == 0) {
            // First remove any duplicates
            $pdo->exec("
                DELETE m1 FROM match_scores m1
                INNER JOIN match_scores m2 
                WHERE m1.id > m2.id 
                AND m1.user_a_id = m2.user_a_id 
                AND m1.user_b_id = m2.user_b_id
            ");
            addOutput("Removed duplicate match records", 'info');
            
            $pdo->exec("ALTER TABLE match_scores ADD UNIQUE INDEX unique_user_pair (user_a_id, user_b_id)");
            addOutput("Added unique constraint: match_scores.unique_user_pair", 'success');
        } else {
            addOutput("Constraint exists: match_scores.unique_user_pair", 'info');
        }
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') === false) {
            addError("Unique constraint error: " . $e->getMessage());
        }
    }
    
    addOutput("Migration completed successfully!", 'success');
    
} catch (Exception $e) {
    addError("Migration failed: " . $e->getMessage());
}

// Output results
if ($isCli) {
    echo "\n--- Migration Summary ---\n";
    echo "Total steps: " . count($output) . "\n";
    echo "Errors: " . count($errors) . "\n";
    exit(count($errors) > 0 ? 1 : 0);
}

// HTML output for browser
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Migration v3.2.0</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 min-h-screen p-8">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4">
                <h1 class="text-2xl font-bold text-white">Database Migration v3.2.0</h1>
                <p class="text-blue-100 text-sm">Match Engine & Admin Filter Tables</p>
            </div>
            
            <div class="p-6">
                <?php if (count($errors) > 0): ?>
                <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                    <h3 class="text-red-800 font-bold mb-2">Errors Occurred</h3>
                    <ul class="list-disc list-inside text-red-700 text-sm">
                        <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php else: ?>
                <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
                    <h3 class="text-green-800 font-bold">Migration Successful</h3>
                    <p class="text-green-700 text-sm">All database tables and columns are up to date.</p>
                </div>
                <?php endif; ?>
                
                <h3 class="font-bold text-gray-800 mb-3">Migration Log</h3>
                <div class="bg-gray-900 rounded-lg p-4 text-sm font-mono max-h-96 overflow-y-auto">
                    <?php foreach ($output as $item): ?>
                    <div class="flex items-start gap-2 mb-1">
                        <span class="text-gray-500">[<?= $item['timestamp'] ?>]</span>
                        <?php if ($item['type'] === 'error'): ?>
                        <span class="text-red-400"><?= htmlspecialchars($item['message']) ?></span>
                        <?php elseif ($item['type'] === 'success'): ?>
                        <span class="text-green-400"><?= htmlspecialchars($item['message']) ?></span>
                        <?php elseif ($item['type'] === 'header'): ?>
                        <span class="text-yellow-400 font-bold"><?= htmlspecialchars($item['message']) ?></span>
                        <?php else: ?>
                        <span class="text-gray-300"><?= htmlspecialchars($item['message']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="mt-6 flex gap-4">
                    <a href="/admin/tools/" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                        &larr; Back to Tools
                    </a>
                    <a href="/admin/tools/recalculate-matches.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        Recalculate Matches
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
