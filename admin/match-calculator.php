<?php
/**
 * Match Calculator & Verification Dashboard
 * One-click interface to recalculate matches and verify system health
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';

if (!Auth::check() || !Auth::isAdminLevel()) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$isPremium = false;
$theme = [
    'bg' => 'bg-slate-50',
    'card' => 'bg-white',
    'text' => 'text-slate-900',
    'textMuted' => 'text-slate-500'
];

require_once __DIR__ . '/../views/partials/header.php';
?>

<div class="min-h-screen <?= $theme['bg'] ?> py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="mb-8">
            <div class="flex items-center gap-4 mb-2">
                <div class="p-3 bg-gradient-to-br from-purple-600 to-pink-600 rounded-xl shadow-lg">
                    <i data-lucide="calculator" class="w-6 h-6 text-white"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold <?= $theme['text'] ?>">Match Calculator</h1>
                    <p class="<?= $theme['textMuted'] ?>">Recalculate matches and verify data health</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="<?= $theme['card'] ?> rounded-xl border-2 border-purple-200 shadow-lg p-6">
                <div class="flex items-start gap-4 mb-4">
                    <div class="p-3 bg-purple-100 rounded-lg">
                        <i data-lucide="refresh-cw" class="w-6 h-6 text-purple-600"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-bold <?= $theme['text'] ?> mb-1">Recalculate All Matches</h3>
                        <p class="text-sm <?= $theme['textMuted'] ?> mb-4">
                            This will recalculate match scores for all active users using the latest algorithm
                        </p>
                        <button onclick="recalculateMatches()" 
                                id="recalc-btn"
                                class="w-full bg-purple-600 hover:bg-purple-700 text-white font-bold py-3 px-6 rounded-lg transition flex items-center justify-center gap-2">
                            <i data-lucide="play-circle" class="w-5 h-5"></i>
                            <span>Start Recalculation</span>
                        </button>
                    </div>
                </div>
                <div id="recalc-progress" class="hidden mt-4">
                    <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="animate-spin w-5 h-5 border-2 border-purple-600 border-t-transparent rounded-full"></div>
                            <span class="font-medium text-purple-900">Calculating matches...</span>
                        </div>
                        <div class="space-y-2 text-sm text-purple-700" id="recalc-output"></div>
                    </div>
                </div>
            </div>

            <div class="<?= $theme['card'] ?> rounded-xl border-2 border-blue-200 shadow-lg p-6">
                <div class="flex items-start gap-4 mb-4">
                    <div class="p-3 bg-blue-100 rounded-lg">
                        <i data-lucide="check-circle-2" class="w-6 h-6 text-blue-600"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-bold <?= $theme['text'] ?> mb-1">Verify Data Population</h3>
                        <p class="text-sm <?= $theme['textMuted'] ?> mb-4">
                            Check if user_grades and user_subjects tables have data
                        </p>
                        <button onclick="verifyData()" 
                                id="verify-btn"
                                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg transition flex items-center justify-center gap-2">
                            <i data-lucide="database" class="w-5 h-5"></i>
                            <span>Run Verification</span>
                        </button>
                    </div>
                </div>
                <div id="verify-results" class="hidden mt-4"></div>
            </div>
        </div>

        <div id="results-container" class="<?= $theme['card'] ?> rounded-xl border shadow-lg p-6">
            <h3 class="text-lg font-bold <?= $theme['text'] ?> mb-4">System Status</h3>
            <div id="status-content" class="text-center py-8 <?= $theme['textMuted'] ?>">
                <i data-lucide="info" class="w-12 h-12 mx-auto mb-3 opacity-50"></i>
                <p>Run verification or recalculation to see results</p>
            </div>
        </div>

    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';

async function recalculateMatches() {
    const btn = document.getElementById('recalc-btn');
    const progress = document.getElementById('recalc-progress');
    const output = document.getElementById('recalc-output');
    
    btn.disabled = true;
    btn.innerHTML = '<div class="animate-spin w-5 h-5 border-2 border-white border-t-transparent rounded-full"></div><span>Processing...</span>';
    progress.classList.remove('hidden');
    output.innerHTML = '<p class="text-purple-700">Initializing match calculation...</p>';
    
    const startTime = Date.now();
    let totalCreated = 0;
    let totalSkipped = 0;
    let totalPairsProcessed = 0;
    let deletedObsolete = 0;
    let totalUsers = 0;
    let totalPairs = 0;
    let totalMatches = 0;
    
    try {
        // Step 1: Initialize chunked processing
        const initResponse = await fetch(BASE_PATH + '/api/admin/recalculate-matches-chunked.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'init' })
        });
        
        const initText = await initResponse.text();
        let initData;
        try {
            const jsonMatch = initText.match(/\{[\s\S]*\}$/);
            if (jsonMatch) {
                initData = JSON.parse(jsonMatch[0]);
            } else {
                throw new Error('No JSON found');
            }
        } catch (e) {
            throw new Error('Init failed: ' + initText.substring(0, 200));
        }
        
        if (!initData.success) {
            throw new Error(initData.message || 'Initialization failed');
        }
        
        const sessionId = initData.session_id;
        totalUsers = initData.total_users;
        totalPairs = initData.total_pairs;
        deletedObsolete = initData.deleted_obsolete || 0;
        
        output.innerHTML = `
            <div class="space-y-2">
                <p class="text-purple-700">Processing ${totalUsers} users (${totalPairs} pairs)...</p>
                <div class="w-full bg-slate-200 rounded-full h-2">
                    <div id="progress-bar" class="bg-purple-600 h-2 rounded-full transition-all" style="width: 0%"></div>
                </div>
                <p class="text-xs text-slate-600" id="progress-text">0 / ${totalPairs} pairs processed</p>
            </div>
        `;
        
        // Step 2: Process in batches
        let done = false;
        let currentRole = '';
        let userIndexStart = 0;
        
        while (!done) {
            const batchResponse = await fetch(BASE_PATH + '/api/admin/recalculate-matches-chunked.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'process',
                    session_id: sessionId,
                    current_role: currentRole,
                    user_index_start: userIndexStart
                })
            });
            
            const batchText = await batchResponse.text();
            let batchData;
            try {
                const jsonMatch = batchText.match(/\{[\s\S]*\}$/);
                if (jsonMatch) {
                    batchData = JSON.parse(jsonMatch[0]);
                } else {
                    throw new Error('No JSON found');
                }
            } catch (e) {
                throw new Error('Batch processing failed: ' + batchText.substring(0, 200));
            }
            
            if (!batchData.success) {
                throw new Error(batchData.message || 'Batch processing failed');
            }
            
            // Update stats
            totalCreated += batchData.stats?.created || 0;
            totalSkipped += batchData.stats?.skipped || 0;
            totalPairsProcessed += batchData.stats?.pairs_processed || 0;
            totalMatches = batchData.total_matches || 0;
            
            // Update progress UI
            const progressPercent = totalPairs > 0 ? Math.min(100, (totalPairsProcessed / totalPairs) * 100) : 100;
            const progressBar = document.getElementById('progress-bar');
            const progressText = document.getElementById('progress-text');
            if (progressBar) progressBar.style.width = progressPercent + '%';
            if (progressText) progressText.textContent = `${totalPairsProcessed} / ${totalPairs} pairs processed`;
            
            // Check if done
            done = batchData.done;
            currentRole = batchData.next_role || '';
            userIndexStart = batchData.next_user_index || 0;
            
            // Small delay to prevent overwhelming the server
            if (!done) {
                await new Promise(resolve => setTimeout(resolve, 100));
            }
        }
        
        // Step 3: Show final results
        const duration = ((Date.now() - startTime) / 1000).toFixed(1);
        
        output.innerHTML = `
            <div class="space-y-2">
                <p class="text-green-700 font-medium flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    Recalculation complete!
                </p>
                <p>Total matches in database: <strong>${totalMatches}</strong></p>
                <p>New matches created: <strong>${totalCreated}</strong></p>
                <p>Obsolete matches deleted: <strong>${deletedObsolete}</strong></p>
                <p>Pairs skipped (no match): <strong>${totalSkipped}</strong></p>
                <p>Users processed: <strong>${totalUsers}</strong></p>
                <p>Pairs evaluated: <strong>${totalPairsProcessed}</strong></p>
                <p>Duration: <strong>${duration}s</strong></p>
            </div>
        `;
        
        updateStatusDisplay({
            total_matches: totalMatches,
            new_matches: totalCreated,
            updated_matches: 0,
            deleted_matches: deletedObsolete
        });
        
    } catch (error) {
        console.error('Recalculation error:', error);
        output.innerHTML = `
            <div class="text-red-700">
                <p class="font-medium flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                    Error: ${error.message}
                </p>
                <p class="text-sm mt-2">Try running "Verify Data Population" first to check system status.</p>
            </div>
        `;
    }
    
    btn.disabled = false;
    btn.innerHTML = '<i data-lucide="play-circle" class="w-5 h-5"></i><span>Start Recalculation</span>';
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

async function verifyData() {
    const btn = document.getElementById('verify-btn');
    const results = document.getElementById('verify-results');
    
    btn.disabled = true;
    btn.innerHTML = '<div class="animate-spin w-5 h-5 border-2 border-white border-t-transparent rounded-full"></div><span>Checking...</span>';
    results.classList.remove('hidden');
    results.innerHTML = '<div class="animate-pulse bg-blue-50 rounded p-4">Checking database...</div>';
    
    try {
        const response = await fetch(BASE_PATH + '/api/admin/verify-match-data.php');
        
        const responseText = await response.text();
        let data;
        try {
            const jsonMatch = responseText.match(/\{[\s\S]*\}$/);
            if (jsonMatch) {
                data = JSON.parse(jsonMatch[0]);
            } else {
                throw new Error('No JSON found in response');
            }
        } catch (parseError) {
            throw new Error('Invalid response format: ' + responseText.substring(0, 100));
        }
        
        let html = '';
        if (data.success) {
            html = `
                <div class="bg-green-50 border border-green-200 rounded-lg p-4 space-y-2 text-sm">
                    <p class="text-green-900 font-medium flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4 text-green-600"></i>
                        All verification checks passed
                    </p>
                    <div class="grid grid-cols-2 gap-2 mt-3">
                        <div class="bg-white rounded p-2">
                            <p class="text-xs text-slate-600">user_grades</p>
                            <p class="text-lg font-bold text-green-600">${data.data.user_grades_count}</p>
                        </div>
                        <div class="bg-white rounded p-2">
                            <p class="text-xs text-slate-600">user_subjects</p>
                            <p class="text-lg font-bold text-green-600">${data.data.user_subjects_count}</p>
                        </div>
                    </div>
                </div>
            `;
        } else {
            html = `
                <div class="bg-orange-50 border border-orange-200 rounded-lg p-4 space-y-2 text-sm">
                    <p class="text-orange-900 font-medium">${data.message}</p>
                    ${data.issues ? data.issues.map(issue => `<p class="text-orange-700">• ${issue}</p>`).join('') : ''}
                    ${data.recommendations ? `
                        <div class="mt-3 bg-white rounded p-3">
                            <p class="font-medium text-slate-900 mb-2">Recommendations:</p>
                            ${data.recommendations.map(rec => `<p class="text-sm text-slate-700">→ ${rec}</p>`).join('')}
                        </div>
                    ` : ''}
                </div>
            `;
        }
        
        results.innerHTML = html;
    } catch (error) {
        results.innerHTML = `<div class="bg-red-50 border border-red-200 rounded-lg p-4 text-sm text-red-700">Error: ${error.message}</div>`;
    }
    
    btn.disabled = false;
    btn.innerHTML = '<i data-lucide="database" class="w-5 h-5"></i><span>Run Verification</span>';
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function updateStatusDisplay(stats) {
    document.getElementById('status-content').innerHTML = `
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-left">
            <div class="bg-green-50 rounded-lg p-4 border-2 border-green-200">
                <p class="text-sm text-green-700 mb-1">Total Matches</p>
                <p class="text-3xl font-bold text-green-900">${stats.total_matches}</p>
            </div>
            <div class="bg-blue-50 rounded-lg p-4 border-2 border-blue-200">
                <p class="text-sm text-blue-700 mb-1">New</p>
                <p class="text-3xl font-bold text-blue-900">${stats.new_matches}</p>
            </div>
            <div class="bg-purple-50 rounded-lg p-4 border-2 border-purple-200">
                <p class="text-sm text-purple-700 mb-1">Updated</p>
                <p class="text-3xl font-bold text-purple-900">${stats.updated_matches}</p>
            </div>
            <div class="bg-orange-50 rounded-lg p-4 border-2 border-orange-200">
                <p class="text-sm text-orange-700 mb-1">Deleted</p>
                <p class="text-3xl font-bold text-orange-900">${stats.deleted_matches}</p>
            </div>
        </div>
    `;
}

document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') lucide.createIcons();
});
</script>

<?php require_once __DIR__ . '/../views/partials/footer.php'; ?>
