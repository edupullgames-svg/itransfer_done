<?php
/**
 * Database Migration Runner API
 * Allows running SQL migration scripts from the admin interface
 */

ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

@ob_end_clean();
ob_start();

header('Content-Type: application/json; charset=utf-8');

try {
    if (!Auth::check() || !Auth::isAdminLevel()) {
        throw new Exception('Unauthorized - Admin access required');
    }

    $pdo = $GLOBALS['pdo'];
    
    if (!$pdo) {
        throw new Exception('Database connection not available');
    }

    // Get migration file from request
    $input = json_decode(file_get_contents('php://input'), true);
    $migrationFile = $input['migration'] ?? null;

    if (!$migrationFile) {
        throw new Exception('Migration file not specified');
    }

    // Security: Only allow specific migration files
    $allowedMigrations = [
        '001_create_match_scores_table.sql',
        '002_create_notification_preferences_table.sql',
        '003_add_missing_notification_columns.sql',
        '004_init_notification_preferences.sql',
        '005_create_notification_sent_log.sql'
    ];

    if (!in_array($migrationFile, $allowedMigrations)) {
        throw new Exception('Invalid migration file');
    }

    $migrationPath = __DIR__ . '/../../scripts/migrations/' . $migrationFile;

    if (!file_exists($migrationPath)) {
        throw new Exception('Migration file not found: ' . $migrationFile);
    }

    // Read and execute SQL
    $sql = file_get_contents($migrationPath);
    
    // Split by semicolon and execute each statement
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            return !empty($stmt) && 
                   !preg_match('/^--/', $stmt) && 
                   !preg_match('/^\/\*/', $stmt);
        }
    );

    $executed = 0;
    $errors = [];

    foreach ($statements as $statement) {
        try {
            $pdo->exec($statement);
            $executed++;
        } catch (PDOException $e) {
            // Log but continue for idempotent statements
            $errors[] = [
                'statement' => substr($statement, 0, 100) . '...',
                'error' => $e->getMessage()
            ];
        }
    }

    echo json_encode([
        'success' => true,
        'message' => "Migration executed successfully",
        'migration' => $migrationFile,
        'statements_executed' => $executed,
        'errors' => $errors,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    @ob_end_clean();
    
    error_log("[Migration Error] " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}

ob_end_flush();
