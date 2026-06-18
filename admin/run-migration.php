<?php
/**
 * Migration Runner
 * Executes SQL migration files safely
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';

// Admin check
if (!Auth::check() || !Auth::isAdminLevel()) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$migrationFile = $_GET['file'] ?? null;
$execute = isset($_POST['execute']);

$isPremium = false;
$theme = [
    'bg' => 'bg-slate-50',
    'card' => 'bg-white',
    'text' => 'text-slate-900',
    'textMuted' => 'text-slate-500',
    'buttonPrimary' => 'bg-blue-600 hover:bg-blue-700 text-white',
    'buttonDanger' => 'bg-red-600 hover:bg-red-700 text-white'
];

require_once __DIR__ . '/../views/partials/header.php';
?>

<div class="min-h-screen <?= $theme['bg'] ?> py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center gap-4 mb-2">
                <div class="p-3 bg-gradient-to-br from-blue-600 to-indigo-600 rounded-xl shadow-lg">
                    <i data-lucide="database" class="w-6 h-6 text-white"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold <?= $theme['text'] ?>">Database Migration Runner</h1>
                    <p class="<?= $theme['textMuted'] ?>">Execute SQL migrations safely</p>
                </div>
            </div>
        </div>

        <?php if ($execute && $migrationFile): ?>
            <?php
            // Execute migration
            $migrationPath = __DIR__ . '/../database/migrations/' . basename($migrationFile);
            
            if (!file_exists($migrationPath)) {
                echo '<div class="bg-red-50 border-2 border-red-500 rounded-xl p-6 mb-6">
                    <p class="text-red-700 font-medium">Migration file not found: ' . htmlspecialchars($migrationFile) . '</p>
                </div>';
            } else {
                $sql = file_get_contents($migrationPath);
                
                try {
                    // Split SQL by semicolons and execute each statement
                    $statements = array_filter(array_map('trim', explode(';', $sql)));
                    $results = [];
                    
                    foreach ($statements as $statement) {
                        if (empty($statement) || strpos($statement, '--') === 0) continue;
                        
                        try {
                            $stmt = $pdo->query($statement);
                            if ($stmt) {
                                $results[] = [
                                    'success' => true,
                                    'query' => substr($statement, 0, 100) . (strlen($statement) > 100 ? '...' : ''),
                                    'affected_rows' => $stmt->rowCount()
                                ];
                            }
                        } catch (PDOException $e) {
                            $results[] = [
                                'success' => false,
                                'query' => substr($statement, 0, 100) . (strlen($statement) > 100 ? '...' : ''),
                                'error' => $e->getMessage()
                            ];
                        }
                    }
                    
                    echo '<div class="bg-green-50 border-2 border-green-500 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-bold text-green-900 mb-4">Migration Executed</h3>
                        <div class="space-y-2">';
                    
                    foreach ($results as $result) {
                        if ($result['success']) {
                            echo '<div class="flex items-start gap-2 text-green-700">
                                <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
                                <div>
                                    <p class="font-mono text-sm">' . htmlspecialchars($result['query']) . '</p>
                                    <p class="text-xs text-green-600">Rows affected: ' . $result['affected_rows'] . '</p>
                                </div>
                            </div>';
                        } else {
                            echo '<div class="flex items-start gap-2 text-red-700">
                                <i data-lucide="x-circle" class="w-5 h-5 flex-shrink-0"></i>
                                <div>
                                    <p class="font-mono text-sm">' . htmlspecialchars($result['query']) . '</p>
                                    <p class="text-xs text-red-600">' . htmlspecialchars($result['error']) . '</p>
                                </div>
                            </div>';
                        }
                    }
                    
                    echo '</div></div>';
                    
                } catch (Exception $e) {
                    echo '<div class="bg-red-50 border-2 border-red-500 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-bold text-red-900 mb-2">Migration Failed</h3>
                        <p class="text-red-700">' . htmlspecialchars($e->getMessage()) . '</p>
                    </div>';
                }
            }
            ?>
        <?php endif; ?>

        <!-- Available Migrations -->
        <div class="<?= $theme['card'] ?> rounded-xl border p-6 shadow-lg">
            <h3 class="text-xl font-bold <?= $theme['text'] ?> mb-4">Available Migrations</h3>
            
            <div class="space-y-4">
                <?php
                $migrationsDir = __DIR__ . '/../database/migrations/';
                if (is_dir($migrationsDir)) {
                    $migrations = glob($migrationsDir . '*.sql');
                    
                    foreach ($migrations as $migration) {
                        $filename = basename($migration);
                        $content = file_get_contents($migration);
                        
                        // Extract description from comments
                        preg_match('/-- Migration[:\s]+(.+)/i', $content, $matches);
                        $description = $matches[1] ?? 'No description';
                        
                        echo '<div class="border-2 border-slate-200 rounded-lg p-4">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex-1">
                                    <h4 class="font-bold text-slate-900">' . htmlspecialchars($filename) . '</h4>
                                    <p class="text-sm text-slate-600 mt-1">' . htmlspecialchars($description) . '</p>
                                </div>
                                <form method="POST" onsubmit="return confirm(\'Are you sure you want to run this migration?\')">
                                    <input type="hidden" name="execute" value="1">
                                    <a href="?file=' . urlencode($filename) . '" class="inline-block px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg font-medium transition mr-2">
                                        Preview
                                    </a>
                                    <button type="submit" formaction="?file=' . urlencode($filename) . '" class="px-4 py-2 ' . $theme['buttonPrimary'] . ' rounded-lg font-medium transition">
                                        Run Migration
                                    </button>
                                </form>
                            </div>
                        </div>';
                    }
                } else {
                    echo '<p class="text-slate-500">No migrations directory found.</p>';
                }
                ?>
            </div>
        </div>

        <?php if ($migrationFile && !$execute): ?>
            <!-- Preview Migration -->
            <div class="<?= $theme['card'] ?> rounded-xl border p-6 shadow-lg mt-6">
                <h3 class="text-xl font-bold <?= $theme['text'] ?> mb-4">Preview: <?= htmlspecialchars($migrationFile) ?></h3>
                
                <?php
                $migrationPath = __DIR__ . '/../database/migrations/' . basename($migrationFile);
                if (file_exists($migrationPath)) {
                    $content = file_get_contents($migrationPath);
                    echo '<pre class="bg-slate-900 text-slate-100 p-4 rounded-lg overflow-auto text-sm font-mono">' . htmlspecialchars($content) . '</pre>';
                    
                    echo '<form method="POST" class="mt-4" onsubmit="return confirm(\'This will execute the SQL statements above. Are you absolutely sure?\')">
                        <input type="hidden" name="execute" value="1">
                        <button type="submit" class="px-6 py-3 ' . $theme['buttonDanger'] . ' rounded-lg font-bold text-lg">
                            Execute Migration Now
                        </button>
                    </form>';
                }
                ?>
            </div>
        <?php endif; ?>

    </div>
</div>

<script>
if (typeof lucide !== 'undefined') lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../views/partials/footer.php'; ?>
