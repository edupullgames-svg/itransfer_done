<?php
// Quick script runner for SQL files
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';

header('Content-Type: application/json');

// Only super_admin can run SQL scripts
if (!Auth::check() || Auth::user()['role'] !== 'super_admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$scriptName = $_GET['script'] ?? '';
$scriptPath = __DIR__ . '/' . basename($scriptName);

if (!file_exists($scriptPath)) {
    echo json_encode(['success' => false, 'message' => 'Script not found: ' . $scriptName]);
    exit;
}

try {
    $sql = file_get_contents($scriptPath);
    
    // Execute the SQL
    $pdo->exec($sql);
    
    echo json_encode([
        'success' => true,
        'message' => 'Script executed successfully',
        'script' => $scriptName
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'SQL Error: ' . $e->getMessage(),
        'script' => $scriptName
    ]);
}
