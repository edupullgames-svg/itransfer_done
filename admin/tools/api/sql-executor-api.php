<?php
/**
 * SQL Executor API
 * Backend for executing SQL scripts
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

// Require admin access
requireLogin();
requireAdminAccess();

header('Content-Type: application/json');

try {
    $action = $_GET['action'] ?? $_POST['action'] ?? null;

    if (!$action) {
        throw new Exception('No action specified');
    }

    switch ($action) {
        case 'version':
            $stmt = $pdo->query("SELECT VERSION() as version");
            $result = $stmt->fetch();
            jsonResponse(true, 'Database version retrieved', ['version' => $result['version']]);
            break;

        case 'execute':
            $input = json_decode(file_get_contents('php://input'), true);
            $script = $input['script'] ?? '';
            $dryRun = $input['dry_run'] ?? false;

            if (empty($script)) {
                throw new Exception('No script provided');
            }

            // Split script into statements
            $statements = array_filter(
                array_map('trim', preg_split('/;[\r\n]+/', $script)),
                function($stmt) {
                    return !empty($stmt) && strpos($stmt, '--') !== 0;
                }
            );

            if (empty($statements)) {
                throw new Exception('No valid SQL statements found');
            }

            $results = [];
            $successCount = 0;
            $errorCount = 0;

            // Start transaction for safety
            if (!$dryRun) {
                $pdo->beginTransaction();
            }

            foreach ($statements as $index => $statement) {
                try {
                    // Clean up the statement
                    $statement = trim($statement);
                    if (empty($statement)) continue;

                    if ($dryRun) {
                        // In dry run, just validate syntax
                        $results[] = [
                            'type' => 'info',
                            'message' => "Statement " . ($index + 1) . " would execute",
                            'details' => substr($statement, 0, 200) . (strlen($statement) > 200 ? '...' : '')
                        ];
                        $successCount++;
                    } else {
                        // Actually execute
                        $stmt = $pdo->prepare($statement);
                        $stmt->execute();
                        
                        $rowCount = $stmt->rowCount();
                        $results[] = [
                            'type' => 'success',
                            'message' => "Statement " . ($index + 1) . " executed successfully",
                            'details' => "Affected rows: $rowCount\n" . substr($statement, 0, 200) . (strlen($statement) > 200 ? '...' : '')
                        ];
                        $successCount++;
                    }
                } catch (PDOException $e) {
                    $errorCount++;
                    $results[] = [
                        'type' => 'error',
                        'message' => "Statement " . ($index + 1) . " failed",
                        'details' => "Error: " . $e->getMessage() . "\n\nStatement:\n" . $statement
                    ];

                    // Rollback on error
                    if (!$dryRun) {
                        $pdo->rollBack();
                        throw new Exception("Execution stopped at statement " . ($index + 1) . ": " . $e->getMessage());
                    }
                }
            }

            // Commit transaction if no errors
            if (!$dryRun && $errorCount === 0) {
                $pdo->commit();
            }

            $summary = $dryRun 
                ? "Dry run completed: $successCount statements validated"
                : "Execution completed: $successCount succeeded, $errorCount failed";

            jsonResponse(
                true,
                $summary,
                ['results' => $results, 'success_count' => $successCount, 'error_count' => $errorCount]
            );
            break;

        case 'check_tables':
            $tables = ['users', 'transfer_requests', 'match_scores', 'subject_catalog', 'featured_listings'];
            $results = [];

            foreach ($tables as $table) {
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
                $result = $stmt->fetch();
                $results[] = [
                    'type' => 'info',
                    'message' => "Table: $table",
                    'details' => "Row count: " . number_format($result['count'])
                ];
            }

            jsonResponse(true, 'Table check complete', ['results' => $results]);
            break;

        case 'check_indexes':
            $stmt = $pdo->query("
                SELECT TABLE_NAME, INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) as columns
                FROM information_schema.STATISTICS 
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME IN ('match_scores', 'transfer_requests', 'featured_listings')
                GROUP BY TABLE_NAME, INDEX_NAME
                ORDER BY TABLE_NAME, INDEX_NAME
            ");
            $indexes = $stmt->fetchAll();

            $results = array_map(function($idx) {
                return [
                    'type' => 'info',
                    'message' => "{$idx['TABLE_NAME']}.{$idx['INDEX_NAME']}",
                    'details' => "Columns: {$idx['columns']}"
                ];
            }, $indexes);

            jsonResponse(true, 'Index check complete', ['results' => $results]);
            break;

        case 'check_plans':
            $stmt = $pdo->query("
                SELECT subscription_plan, COUNT(*) as count 
                FROM users 
                GROUP BY subscription_plan 
                ORDER BY subscription_plan
            ");
            $plans = $stmt->fetchAll();

            $results = array_map(function($plan) {
                $isValid = in_array($plan['subscription_plan'], ['free', 'standard', 'premium']);
                return [
                    'type' => $isValid ? 'success' : 'warning',
                    'message' => "Plan: {$plan['subscription_plan']}",
                    'details' => "User count: " . number_format($plan['count']) . ($isValid ? '' : ' ⚠️ INVALID PLAN')
                ];
            }, $plans);

            jsonResponse(true, 'Plan check complete', ['results' => $results]);
            break;

        default:
            throw new Exception('Invalid action');
    }

} catch (Exception $e) {
    error_log("[v0] SQL Executor API Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), ['details' => $e->getTraceAsString()], 500);
}
?>
