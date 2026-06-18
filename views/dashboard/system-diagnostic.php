<?php
/**
 * System Diagnostic - Edit-Phases Troubleshooting
 * Checks database tables, API endpoint, and provides real-time testing
 * Access: /dashboard/system-diagnostic (requires authentication)
 */

if (!Auth::check()) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$currentUser = Auth::user();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Diagnostic Tool</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <style>
        .pulse-dot { animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .5; } }
    </style>
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/../partials/navbar.php'; ?>

<div class="max-w-6xl mx-auto px-4 py-8">
    
    <!-- Header -->
    <div class="bg-gradient-to-r from-blue-600 to-blue-700 rounded-2xl shadow-xl p-8 mb-8 text-white">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 bg-white/20 backdrop-blur-sm rounded-full flex items-center justify-center">
                <i data-lucide="stethoscope" class="w-8 h-8"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold">System Diagnostic Tool</h1>
                <p class="text-blue-100 mt-1">Edit-Phases Troubleshooting & Health Check</p>
            </div>
        </div>
    </div>

    <!-- Diagnostic Results -->
    <div class="space-y-6">
        
        <!-- Test 1: Authentication -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="user-check" class="w-5 h-5 text-blue-600"></i>
                </div>
                <h2 class="text-xl font-bold text-gray-900">Authentication Status</h2>
            </div>
            
            <?php if (Auth::check()): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-lg">
                    <div class="flex items-start gap-3">
                        <i data-lucide="check-circle" class="w-5 h-5 text-green-600 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="font-semibold text-green-900">Authenticated Successfully</p>
                            <div class="mt-2 text-sm text-green-800 space-y-1">
                                <p><strong>User ID:</strong> <?= htmlspecialchars($currentUser['id']) ?></p>
                                <p><strong>Email:</strong> <?= htmlspecialchars($currentUser['email']) ?></p>
                                <p><strong>Role:</strong> <span class="px-2 py-0.5 bg-green-200 rounded"><?= htmlspecialchars($currentUser['role']) ?></span></p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg">
                    <div class="flex items-start gap-3">
                        <i data-lucide="x-circle" class="w-5 h-5 text-red-600 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="font-semibold text-red-900">Not Authenticated</p>
                            <p class="text-sm text-red-700 mt-1">You must be logged in to use this diagnostic tool.</p>
                            <a href="<?= BASE_PATH ?>/login" class="mt-2 inline-block text-sm text-red-700 underline hover:text-red-900">Login Here</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Test 2: Database Tables -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="database" class="w-5 h-5 text-purple-600"></i>
                </div>
                <h2 class="text-xl font-bold text-gray-900">Database Tables</h2>
            </div>
            
            <?php
            $requiredTables = [
                'user_grades' => 'Stores teaching grade assignments',
                'user_subjects' => 'Stores teaching subject assignments',
                'profiles' => 'User profile information',
                'user_phase_assignments' => 'Phase-based teaching assignments',
                'subjects' => 'Available subjects in the system'
            ];
            
            $missingTables = [];
            $existingTables = [];
            
            foreach ($requiredTables as $table => $description) {
                try {
                    $check = $pdo->query("SHOW TABLES LIKE '$table'");
                    if ($check->rowCount() === 0) {
                        $missingTables[$table] = $description;
                    } else {
                        $countStmt = $pdo->query("SELECT COUNT(*) FROM `$table`");
                        $rowCount = $countStmt->fetchColumn();
                        $existingTables[$table] = [
                            'description' => $description,
                            'rows' => $rowCount
                        ];
                    }
                } catch (Exception $e) {
                    $missingTables[$table] = $description;
                }
            }
            
            if (empty($missingTables)): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-lg">
                    <div class="flex items-start gap-3">
                        <i data-lucide="check-circle" class="w-5 h-5 text-green-600 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="font-semibold text-green-900">All Required Tables Exist</p>
                            <div class="mt-3 space-y-2">
                                <?php foreach ($existingTables as $table => $info): ?>
                                    <div class="flex items-center justify-between bg-white p-3 rounded-lg border border-green-200">
                                        <div>
                                            <p class="font-medium text-gray-900"><?= htmlspecialchars($table) ?></p>
                                            <p class="text-xs text-gray-600"><?= htmlspecialchars($info['description']) ?></p>
                                        </div>
                                        <span class="text-sm font-semibold text-green-700"><?= number_format($info['rows']) ?> rows</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg">
                    <div class="flex items-start gap-3">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-red-600 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="font-semibold text-red-900">Missing Database Tables</p>
                            <p class="text-sm text-red-700 mt-1">The following tables are required but missing:</p>
                            <ul class="mt-3 space-y-2">
                                <?php foreach ($missingTables as $table => $description): ?>
                                    <li class="bg-white p-2 rounded border border-red-200">
                                        <span class="font-mono text-sm text-red-900"><?= htmlspecialchars($table) ?></span>
                                        <span class="text-xs text-red-700 ml-2">- <?= htmlspecialchars($description) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            
                            <div class="mt-4 p-4 bg-yellow-100 rounded-lg border border-yellow-300">
                                <p class="font-semibold text-yellow-900 flex items-center gap-2">
                                    <i data-lucide="wrench" class="w-4 h-4"></i>
                                    Solution Required
                                </p>
                                <p class="text-sm text-yellow-800 mt-2">Run the database migration script to create missing tables.</p>
                                <p class="text-xs text-yellow-700 mt-1 font-mono">Contact your system administrator to run: php scripts/install-migrations.php</p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Test 3: Subjects Data -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="book-open" class="w-5 h-5 text-orange-600"></i>
                </div>
                <h2 class="text-xl font-bold text-gray-900">Subjects Data</h2>
            </div>
            
            <?php
            try {
                $subjectCount = $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
                $sampleSubjects = $pdo->query("SELECT name FROM subjects LIMIT 5")->fetchAll(PDO::FETCH_COLUMN);
            } catch (Exception $e) {
                $subjectCount = 0;
                $sampleSubjects = [];
            }
            
            if ($subjectCount > 0): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-lg">
                    <div class="flex items-start gap-3">
                        <i data-lucide="check-circle" class="w-5 h-5 text-green-600 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="font-semibold text-green-900">Subjects Available</p>
                            <p class="text-sm text-green-700 mt-1">Found <strong><?= number_format($subjectCount) ?></strong> subjects in the database</p>
                            <?php if (!empty($sampleSubjects)): ?>
                                <div class="mt-3">
                                    <p class="text-xs text-green-700 mb-2">Sample subjects:</p>
                                    <div class="flex flex-wrap gap-2">
                                        <?php foreach ($sampleSubjects as $subject): ?>
                                            <span class="px-3 py-1 bg-green-200 text-green-800 rounded-full text-xs font-medium">
                                                <?= htmlspecialchars($subject) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg">
                    <div class="flex items-start gap-3">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-red-600 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="font-semibold text-red-900">No Subjects Found</p>
                            <p class="text-sm text-red-700 mt-1">The subjects table is empty. Phases cannot be saved without subjects.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Test 4: API Endpoint Test -->
        <?php if (Auth::check() && empty($missingTables) && $subjectCount > 0): ?>
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="zap" class="w-5 h-5 text-green-600"></i>
                </div>
                <h2 class="text-xl font-bold text-gray-900">API Endpoint Test</h2>
            </div>
            
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded-lg">
                <div class="flex items-start gap-3">
                    <i data-lucide="info" class="w-5 h-5 text-blue-600 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="font-semibold text-blue-900">Ready to Test</p>
                        <p class="text-sm text-blue-700 mt-1">Click below to test the update-phases API endpoint.</p>
                        
                        <div class="mt-4">
                            <button id="test-api-btn" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium shadow-sm flex items-center gap-2">
                                <i data-lucide="play-circle" class="w-5 h-5"></i>
                                Test API Endpoint
                            </button>
                        </div>
                        
                        <div id="api-result" class="mt-4 hidden"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Summary -->
        <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl shadow-lg p-6 border border-gray-200">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-gray-200 rounded-lg flex items-center justify-center">
                    <i data-lucide="clipboard-check" class="w-5 h-5 text-gray-700"></i>
                </div>
                <h2 class="text-xl font-bold text-gray-900">Diagnostic Summary</h2>
            </div>
            
            <?php
            $allPassed = Auth::check() && empty($missingTables) && $subjectCount > 0;
            
            if ($allPassed): ?>
                <div class="flex items-start gap-3">
                    <i data-lucide="thumbs-up" class="w-6 h-6 text-green-600 mt-0.5"></i>
                    <div>
                        <p class="text-lg font-bold text-green-900">All Checks Passed</p>
                        <p class="text-sm text-gray-700 mt-2">The edit-phases system is properly configured. Test the API above to verify it's working.</p>
                        <a href="<?= BASE_PATH ?>/dashboard/edit-phases" class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors text-sm font-medium">
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            Go to Edit Phases
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-6 h-6 text-red-600 mt-0.5"></i>
                    <div>
                        <p class="text-lg font-bold text-red-900">Issues Detected</p>
                        <p class="text-sm text-gray-700 mt-2">Please resolve the issues above before using the edit-phases feature.</p>
                        
                        <div class="mt-4 p-4 bg-white rounded-lg border border-gray-200">
                            <p class="text-sm font-semibold text-gray-900 mb-2">Need Help?</p>
                            <ul class="text-sm text-gray-700 space-y-1">
                                <?php if (!Auth::check()): ?>
                                    <li>- Log in to access diagnostic features</li>
                                <?php endif; ?>
                                <?php if (!empty($missingTables)): ?>
                                    <li>- Contact system administrator to run database migrations</li>
                                <?php endif; ?>
                                <?php if ($subjectCount === 0): ?>
                                    <li>- Import subjects data into the database</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    lucide.createIcons();
    
    const testBtn = document.getElementById('test-api-btn');
    const resultDiv = document.getElementById('api-result');
    
    if (testBtn) {
        testBtn.addEventListener('click', async function() {
            testBtn.disabled = true;
            testBtn.innerHTML = '<div class="pulse-dot">Testing...</div>';
            
            resultDiv.classList.remove('hidden');
            resultDiv.innerHTML = '<div class="text-center py-4"><div class="pulse-dot">Running diagnostic...</div></div>';
            
            const formData = new FormData();
            formData.append('primary_phase', 'Upper Primary');
            formData.append('teaching_phases', JSON.stringify({
                'Upper Primary': {
                    subjects: ['Mathematics'],
                    grades: ['4', '5', '6', '7']
                }
            }));
            formData.append('grades', JSON.stringify([4, 5, 6, 7]));
            
            console.log('[v0] Sending test data to API');
            
            try {
                const response = await fetch('<?= BASE_PATH ?>/api/user/update-phases.php', {
                    method: 'POST',
                    body: formData
                });
                
                console.log('[v0] Response status:', response.status);
                const responseText = await response.text();
                console.log('[v0] Raw response:', responseText);
                
                let result;
                
                try {
                    result = JSON.parse(responseText);
                    console.log('[v0] Parsed response:', result);
                } catch (e) {
                    console.error('[v0] JSON parse error:', e);
                    result = {
                        success: false,
                        error: 'Invalid JSON response from API',
                        rawResponse: responseText,
                        parseError: e.message
                    };
                }
                
                if (result.success) {
                    resultDiv.innerHTML = `
                        <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-lg">
                            <div class="flex items-start gap-3">
                                <i data-lucide="check-circle" class="w-5 h-5 text-green-600 mt-0.5"></i>
                                <div class="flex-1">
                                    <p class="font-semibold text-green-900">API Test Successful!</p>
                                    <p class="text-sm text-green-700 mt-1">The update-phases endpoint is working correctly.</p>
                                    ${result.data ? `
                                        <div class="mt-3 p-3 bg-white rounded border border-green-200">
                                            <p class="text-xs font-semibold text-gray-900 mb-2">Result Details:</p>
                                            <ul class="text-sm text-gray-700 space-y-1">
                                                <li>✓ Grades saved: ${result.data.grades?.join(', ') || 'N/A'}</li>
                                                <li>✓ Subjects saved: ${result.data.subjects?.join(', ') || 'N/A'}</li>
                                                <li>✓ Primary phase: ${result.data.primary_phase || 'N/A'}</li>
                                                <li>✓ Assignments created: ${result.data.assignments_created || 0}</li>
                                            </ul>
                                        </div>
                                    ` : ''}
                                    <div class="mt-3 p-3 bg-white rounded border border-green-200">
                                        <p class="text-xs font-semibold text-gray-900 mb-1">Full Response:</p>
                                        <pre class="text-xs font-mono text-gray-700 overflow-x-auto">${JSON.stringify(result, null, 2)}</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    resultDiv.innerHTML = `
                        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg">
                            <div class="flex items-start gap-3">
                                <i data-lucide="x-circle" class="w-5 h-5 text-red-600 mt-0.5"></i>
                                <div class="flex-1">
                                    <p class="font-semibold text-red-900">API Test Failed</p>
                                    <p class="text-sm text-red-700 mt-2"><strong>Error:</strong> ${result.message || result.error || 'Unknown error'}</p>
                                    
                                    ${result.debug ? `
                                        <div class="mt-3 p-3 bg-white rounded border border-red-200">
                                            <p class="text-xs font-semibold text-gray-900 mb-1">Debug Info:</p>
                                            <pre class="text-xs font-mono text-gray-700">${JSON.stringify(result.debug, null, 2)}</pre>
                                        </div>
                                    ` : ''}
                                    
                                    ${result.rawResponse ? `
                                        <div class="mt-3 p-3 bg-white rounded border border-red-200">
                                            <p class="text-xs font-semibold text-gray-900 mb-1">Raw Response (first 1000 chars):</p>
                                            <pre class="text-xs font-mono text-gray-700 whitespace-pre-wrap overflow-x-auto">${result.rawResponse.substring(0, 1000)}</pre>
                                        </div>
                                    ` : ''}
                                    
                                    ${result.parseError ? `
                                        <div class="mt-3 p-3 bg-white rounded border border-red-200">
                                            <p class="text-xs font-semibold text-gray-900 mb-1">Parse Error:</p>
                                            <p class="text-xs text-gray-700">${result.parseError}</p>
                                        </div>
                                    ` : ''}
                                    
                                    <div class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded">
                                        <p class="text-xs font-semibold text-yellow-900 mb-2">Troubleshooting Steps:</p>
                                        <ol class="text-xs text-yellow-800 space-y-1 list-decimal list-inside">
                                            <li>Check server PHP error logs for detailed error messages</li>
                                            <li>Verify all database tables exist and have correct structure</li>
                                            <li>Ensure subjects exist in the subjects table</li>
                                            <li>Check browser console (F12) for additional debug info</li>
                                            <li>Try accessing /api/user/update-phases.php directly to see raw output</li>
                                        </ol>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                }
                
                lucide.createIcons();
                
            } catch (error) {
                console.error('[v0] Network error:', error);
                resultDiv.innerHTML = `
                    <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg">
                        <div class="flex items-start gap-3">
                            <i data-lucide="alert-triangle" class="w-5 h-5 text-red-600 mt-0.5"></i>
                            <div class="flex-1">
                                <p class="font-semibold text-red-900">Network Error</p>
                                <p class="text-sm text-red-700 mt-1">${error.message}</p>
                                <div class="mt-3 p-3 bg-white rounded border border-red-200">
                                    <p class="text-xs text-gray-700">This usually means:</p>
                                    <ul class="text-xs text-gray-600 mt-2 space-y-1 list-disc list-inside">
                                        <li>The API endpoint is not accessible</li>
                                        <li>CORS or server configuration issues</li>
                                        <li>PHP fatal error preventing response</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                lucide.createIcons();
            }
            
            testBtn.disabled = false;
            testBtn.innerHTML = '<i data-lucide="play-circle" class="w-5 h-5"></i> Test API Endpoint';
            lucide.createIcons();
        });
    }
});
</script>

</body>
</html>
