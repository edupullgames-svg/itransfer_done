<?php
/**
 * Recalculate Matches Admin Tool v3
 * Uses corrected formula: Subject (40), Phase (25), Location (20), Grade (15)
 * With enforced role matching
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

// Admin authentication check
if (!Auth::check() || !Auth::isAdminLevel()) {
    header('Location: /login.php');
    exit;
}

$adminUser = Auth::user();
$layout = new AdminLayout($pdo, 'Recalculate Matches', 'tools', $adminUser);
$layout->renderHeader();
$layout->renderNavigation();
?>

<style>
    .formula-card {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        border: 1px solid #0ea5e9;
    }
    .stat-ring {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: conic-gradient(
            var(--perfect-color, #10b981) 0deg calc(var(--perfect-pct, 0) * 3.6deg),
            var(--excellent-color, #3b82f6) calc(var(--perfect-pct, 0) * 3.6deg) calc((var(--perfect-pct, 0) + var(--excellent-pct, 0)) * 3.6deg),
            var(--good-color, #f59e0b) calc((var(--perfect-pct, 0) + var(--excellent-pct, 0)) * 3.6deg) calc((var(--perfect-pct, 0) + var(--excellent-pct, 0) + var(--good-pct, 0)) * 3.6deg),
            var(--fair-color, #ef4444) calc((var(--perfect-pct, 0) + var(--excellent-pct, 0) + var(--good-pct, 0)) * 3.6deg) 360deg
        );
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .stat-ring-inner {
        width: 90px;
        height: 90px;
        border-radius: 50%;
        background: white;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .log-container {
        font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
        font-size: 12px;
        line-height: 1.4;
        background: #1e293b;
        color: #e2e8f0;
        padding: 16px;
        border-radius: 8px;
        max-height: 400px;
        overflow-y: auto;
    }
    .log-success { color: #4ade80; }
    .log-error { color: #f87171; }
    .log-info { color: #60a5fa; }
    .log-warning { color: #fbbf24; }
</style>

<div class="max-w-6xl mx-auto p-6">
    <!-- Header -->
    <div class="mb-8">
        <a href="/admin/tools/" class="text-blue-600 hover:text-blue-800 inline-flex items-center mb-4">
            <i class="fas fa-arrow-left mr-2"></i> Back to Admin Tools
        </a>
        <h1 class="text-3xl font-bold text-gray-900">Recalculate All Matches</h1>
        <p class="text-gray-600 mt-2">Update match scores using the standardized formula (v3.2.0) with enforced role matching</p>
    </div>

    <!-- Formula Card -->
    <div class="formula-card rounded-xl p-6 mb-8">
        <h2 class="text-lg font-bold text-sky-800 mb-4 flex items-center gap-2">
            <i class="fas fa-calculator"></i> Standardized Matching Formula (v3.2.0)
        </h2>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <div class="bg-white rounded-lg p-4 text-center shadow-sm">
                <div class="text-3xl font-bold text-emerald-600">40</div>
                <div class="text-sm text-gray-600 font-medium">Subject</div>
                <div class="text-xs text-gray-500 mt-1">Exact subject match</div>
            </div>
            <div class="bg-white rounded-lg p-4 text-center shadow-sm">
                <div class="text-3xl font-bold text-purple-600">25</div>
                <div class="text-sm text-gray-600 font-medium">Phase</div>
                <div class="text-xs text-gray-500 mt-1">Same teaching phase</div>
            </div>
            <div class="bg-white rounded-lg p-4 text-center shadow-sm">
                <div class="text-3xl font-bold text-sky-600">20</div>
                <div class="text-sm text-gray-600 font-medium">Location</div>
                <div class="text-xs text-gray-500 mt-1">Mutual region swap</div>
            </div>
            <div class="bg-white rounded-lg p-4 text-center shadow-sm">
                <div class="text-3xl font-bold text-amber-600">15</div>
                <div class="text-sm text-gray-600 font-medium">Grade</div>
                <div class="text-xs text-gray-500 mt-1">Grade overlap %</div>
            </div>
            <div class="bg-white rounded-lg p-4 text-center shadow-sm border-2 border-red-200">
                <div class="text-2xl font-bold text-red-600"><i class="fas fa-shield-alt"></i></div>
                <div class="text-sm text-gray-600 font-medium">Role Match</div>
                <div class="text-xs text-red-500 mt-1">ENFORCED</div>
            </div>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid md:grid-cols-3 gap-6 mb-8">
        <!-- Current Stats -->
        <div class="bg-white rounded-xl shadow-lg p-6 col-span-2">
            <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fas fa-chart-pie text-blue-600"></i> Current Match Statistics
            </h3>
            <div id="stats-loading" class="text-center py-8">
                <i class="fas fa-spinner fa-spin text-3xl text-blue-600"></i>
                <p class="text-gray-500 mt-2">Loading statistics...</p>
            </div>
            <div id="stats-content" class="hidden">
                <div class="flex items-center gap-8">
                    <div class="stat-ring" id="stat-ring">
                        <div class="stat-ring-inner">
                            <div class="text-2xl font-bold text-gray-800" id="total-matches">0</div>
                            <div class="text-xs text-gray-500">Total</div>
                        </div>
                    </div>
                    <div class="flex-1 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                                Perfect (85%+)
                            </span>
                            <span class="font-bold text-emerald-600" id="perfect-count">0</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full bg-blue-500"></span>
                                Excellent (70-84%)
                            </span>
                            <span class="font-bold text-blue-600" id="excellent-count">0</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                                Good (55-69%)
                            </span>
                            <span class="font-bold text-amber-600" id="good-count">0</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full bg-red-500"></span>
                                Fair/Low (&lt;55%)
                            </span>
                            <span class="font-bold text-red-600" id="fair-count">0</span>
                        </div>
                    </div>
                </div>
                <div class="mt-4 pt-4 border-t grid grid-cols-3 gap-4 text-center">
                    <div>
                        <div class="text-lg font-bold text-gray-800" id="avg-score">0</div>
                        <div class="text-xs text-gray-500">Avg Score</div>
                    </div>
                    <div>
                        <div class="text-lg font-bold text-gray-800" id="users-count">0</div>
                        <div class="text-xs text-gray-500">Active Users</div>
                    </div>
                    <div>
                        <div class="text-lg font-bold text-gray-800" id="last-calc">-</div>
                        <div class="text-xs text-gray-500">Last Calculated</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Panel -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fas fa-play-circle text-green-600"></i> Actions
            </h3>
            
            <div class="space-y-4">
                <button 
                    id="btn-preview" 
                    onclick="previewChanges()"
                    class="w-full px-4 py-3 bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100 transition font-semibold flex items-center justify-center gap-2"
                >
                    <i class="fas fa-eye"></i> Preview Changes
                </button>
                
                <button 
                    id="btn-recalculate" 
                    onclick="startRecalculation()"
                    class="w-full px-4 py-3 bg-gradient-to-r from-green-600 to-emerald-600 text-white rounded-lg hover:from-green-700 hover:to-emerald-700 transition font-semibold flex items-center justify-center gap-2 shadow-lg"
                >
                    <i class="fas fa-sync-alt"></i> Recalculate All Matches
                </button>
                
                <div id="running-indicator" class="hidden bg-yellow-50 border border-yellow-200 rounded-lg p-4 text-center">
                    <i class="fas fa-spinner fa-spin text-2xl text-yellow-600"></i>
                    <p class="font-semibold text-yellow-800 mt-2">Recalculation in progress...</p>
                    <p class="text-sm text-yellow-600" id="progress-text">Starting...</p>
                </div>
            </div>
            
            <div class="mt-4 pt-4 border-t">
                <p class="text-xs text-gray-500">
                    <i class="fas fa-info-circle"></i> 
                    This will update ALL match scores using the corrected formula. 
                    Only users with the same role will be matched.
                </p>
            </div>
        </div>
    </div>

    <!-- Preview Results -->
    <div id="preview-section" class="hidden bg-white rounded-xl shadow-lg p-6 mb-8">
        <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fas fa-search text-purple-600"></i> Preview: Sample Score Changes
        </h3>
        <div id="preview-content"></div>
    </div>

    <!-- Log Output -->
    <div id="log-section" class="hidden bg-white rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-gray-800 flex items-center gap-2">
                <i class="fas fa-terminal text-gray-600"></i> Recalculation Log
            </h3>
            <button onclick="clearLog()" class="text-sm text-gray-500 hover:text-gray-700">
                <i class="fas fa-trash"></i> Clear
            </button>
        </div>
        <div class="log-container" id="log-output"></div>
    </div>

    <!-- Test Specific Users -->
    <div class="bg-white rounded-xl shadow-lg p-6 mt-8">
        <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fas fa-user-friends text-indigo-600"></i> Test Specific User Pair
        </h3>
        <div class="flex gap-4 items-end">
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">User A ID</label>
                <input type="number" id="test-user-a" placeholder="e.g., 676" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">User B ID</label>
                <input type="number" id="test-user-b" placeholder="e.g., 639" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
            <button onclick="testUserPair()" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 font-semibold">
                <i class="fas fa-vial mr-2"></i> Test Match
            </button>
        </div>
        <div id="test-result" class="mt-4 hidden"></div>
    </div>
</div>

<script>
const API_BASE = '/api/admin';

// Load stats on page load
document.addEventListener('DOMContentLoaded', loadStats);

async function loadStats() {
    try {
        const res = await fetch(`${API_BASE}/recalculate-all-matches.php?action=status`);
        const data = await res.json();
        
        if (data.success) {
            document.getElementById('stats-loading').classList.add('hidden');
            document.getElementById('stats-content').classList.remove('hidden');
            
            const stats = data.statistics;
            document.getElementById('total-matches').textContent = stats.total_matches.toLocaleString();
            document.getElementById('avg-score').textContent = stats.avg_score + '%';
            document.getElementById('users-count').textContent = data.users_with_requests;
            document.getElementById('last-calc').textContent = data.last_calculated ? 
                new Date(data.last_calculated).toLocaleDateString() : 'Never';
            
            const dist = stats.distribution;
            document.getElementById('perfect-count').textContent = dist.perfect;
            document.getElementById('excellent-count').textContent = dist.excellent;
            document.getElementById('good-count').textContent = dist.good;
            document.getElementById('fair-count').textContent = (dist.fair + dist.low);
            
            // Update ring chart
            const total = stats.total_matches || 1;
            const ring = document.getElementById('stat-ring');
            ring.style.setProperty('--perfect-pct', (dist.perfect / total) * 100);
            ring.style.setProperty('--excellent-pct', (dist.excellent / total) * 100);
            ring.style.setProperty('--good-pct', (dist.good / total) * 100);
            
            if (data.is_running) {
                document.getElementById('running-indicator').classList.remove('hidden');
                document.getElementById('btn-recalculate').disabled = true;
            }
        }
    } catch (err) {
        console.error('Failed to load stats:', err);
    }
}

async function previewChanges() {
    const btn = document.getElementById('btn-preview');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
    btn.disabled = true;
    
    try {
        const res = await fetch(`${API_BASE}/recalculate-all-matches.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'preview' })
        });
        const data = await res.json();
        
        if (data.success) {
            document.getElementById('preview-section').classList.remove('hidden');
            
            let html = '<div class="space-y-4">';
            data.previews.forEach(preview => {
                html += `
                    <div class="border rounded-lg p-4">
                        <div class="font-semibold text-gray-800 mb-2">
                            ${preview.name} (#${preview.user_id}) - ${preview.role}
                        </div>
                        <div class="space-y-2">
                `;
                preview.matches.forEach(m => {
                    const changeClass = m.change > 0 ? 'text-green-600' : m.change < 0 ? 'text-red-600' : 'text-gray-600';
                    const changeIcon = m.change > 0 ? '↑' : m.change < 0 ? '↓' : '→';
                    html += `
                        <div class="flex items-center justify-between bg-gray-50 rounded p-2 text-sm">
                            <span>${m.match_name} (#${m.match_user_id})</span>
                            <span class="flex items-center gap-2">
                                <span class="text-gray-500">${m.old_score ?? 'N/A'}%</span>
                                <span class="${changeClass} font-bold">${changeIcon} ${m.new_score}%</span>
                                <span class="text-xs text-gray-400">
                                    (S:${m.breakdown.subject} P:${m.breakdown.phase} L:${m.breakdown.location} G:${m.breakdown.grade})
                                </span>
                            </span>
                        </div>
                    `;
                });
                html += '</div></div>';
            });
            html += '</div>';
            
            document.getElementById('preview-content').innerHTML = html;
        }
    } catch (err) {
        alert('Failed to load preview: ' + err.message);
    } finally {
        btn.innerHTML = '<i class="fas fa-eye"></i> Preview Changes';
        btn.disabled = false;
    }
}

// Robust fetch that always surfaces a useful error instead of a raw
// "Unexpected end of JSON input" when the server returns an empty body.
async function postJson(action, extra = {}) {
    const res = await fetch(`${API_BASE}/recalculate-all-matches.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(Object.assign({ action }, extra))
    });
    const text = await res.text();
    if (!text || !text.trim()) {
        throw new Error(`Server returned an empty response (HTTP ${res.status}). The batch may have timed out.`);
    }
    try {
        return JSON.parse(text);
    } catch (e) {
        throw new Error(`Invalid JSON from server (HTTP ${res.status}): ${text.slice(0, 300)}`);
    }
}

async function startRecalculation() {
    if (!confirm('This will recalculate ALL matches in the system using the new formula. Continue?')) {
        return;
    }
    
    const btn = document.getElementById('btn-recalculate');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Starting...';
    
    document.getElementById('running-indicator').classList.remove('hidden');
    document.getElementById('log-section').classList.remove('hidden');
    const progressText = document.getElementById('progress-text');
    
    addLog('Starting match recalculation (batched)...', 'info');
    addLog('Formula v3.2.0: Subject (40), Phase (25), Location (20), Grade (15)', 'info');
    addLog('Role matching: ENFORCED (same role only)', 'warning');
    
    // v3.2.0: Drive the recalculation in small batches so no single request can
    // exceed the server/proxy timeout. Each request returns valid JSON quickly,
    // which permanently fixes the "Unexpected end of JSON input" error.
    const BATCH_SIZE = 25;
    let offset = 0;
    let totalProcessed = 0;
    let totalErrors = 0;

    try {
        while (true) {
            const data = await postJson('batch', { offset, batch_size: BATCH_SIZE });

            if (!data.success) {
                addLog('✗ Recalculation failed: ' + (data.message || 'unknown error'), 'error');
                break;
            }

            totalProcessed += data.batch_processed || 0;
            totalErrors += data.batch_errors || 0;

            const pct = data.progress_percent ?? 0;
            if (progressText) {
                progressText.textContent = `Processed ${totalProcessed}/${data.total_users} users (${pct}%)`;
            }
            addLog(`Batch @${data.offset}: ${data.batch_processed} users, ${data.batch_matches_created} matches, ${pct}% done`, 'info');

            if (Array.isArray(data.error_samples) && data.error_samples.length) {
                data.error_samples.forEach(msg => addLog('⚠ ' + msg, 'warning'));
            }

            if (data.done) {
                addLog('✓ Recalculation completed successfully!', 'success');
                addLog(`Users processed: ${totalProcessed} (${totalErrors} errors)`, totalErrors ? 'warning' : 'success');
                if (data.final_stats) {
                    addLog(`Total stored matches: ${data.final_stats.total_matches}`, 'success');
                    addLog(`Average score: ${data.final_stats.avg_score}%`, 'info');
                    addLog(`Perfect (85%+): ${data.final_stats.perfect_matches} | Excellent (70-84%): ${data.final_stats.excellent_matches}`, 'info');
                    addLog(`Good (55-69%): ${data.final_stats.good_matches} | Fair/Low (<55%): ${data.final_stats.fair_low_matches}`, 'info');
                }
                loadStats();
                break;
            }

            offset = data.next_offset;
        }
    } catch (err) {
        addLog('✗ Error: ' + err.message, 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-sync-alt"></i> Recalculate All Matches';
        document.getElementById('running-indicator').classList.add('hidden');
    }
}

async function testUserPair() {
    const userA = document.getElementById('test-user-a').value;
    const userB = document.getElementById('test-user-b').value;
    
    if (!userA || !userB) {
        alert('Please enter both user IDs');
        return;
    }
    
    const resultDiv = document.getElementById('test-result');
    resultDiv.classList.remove('hidden');
    resultDiv.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-2xl text-blue-600"></i></div>';
    
    try {
        const res = await fetch(`${API_BASE}/tools/debug-match-pair.php?user_a=${userA}&user_b=${userB}`);
        
        const text = await res.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch (parseErr) {
            resultDiv.innerHTML = `<div class="text-red-600 p-4 bg-red-50 rounded-lg">
                <strong>Server Error:</strong> The API returned invalid JSON.<br>
                <pre class="mt-2 text-xs overflow-auto max-h-32">${text.substring(0, 500)}</pre>
            </div>`;
            return;
        }
        
        if (data.success) {
            const score = data.calculated_score;
            const userAName = data.user_a?.name || 'Unknown';
            const userARole = data.user_a?.role || 'N/A';
            const userBName = data.user_b?.name || 'Unknown';
            const userBRole = data.user_b?.role || 'N/A';
            
            resultDiv.innerHTML = `
                <div class="border rounded-lg p-4 bg-gray-50">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <div class="font-bold">${userAName} (#${userA})</div>
                            <div class="text-sm text-gray-500">${userARole}</div>
                        </div>
                        <div class="text-center">
                            <div class="text-3xl font-bold ${score.total >= 85 ? 'text-emerald-600' : score.total >= 70 ? 'text-blue-600' : 'text-amber-600'}">${score.total}%</div>
                            <div class="text-xs text-gray-500">Match Score</div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold">${userBName} (#${userB})</div>
                            <div class="text-sm text-gray-500">${userBRole}</div>
                        </div>
                    </div>
                    <div class="grid grid-cols-4 gap-2 text-center text-sm">
                        <div class="bg-white rounded p-2">
                            <div class="font-bold text-emerald-600">${score.subject}/40</div>
                            <div class="text-xs text-gray-500">Subject</div>
                        </div>
                        <div class="bg-white rounded p-2">
                            <div class="font-bold text-purple-600">${score.phase}/25</div>
                            <div class="text-xs text-gray-500">Phase</div>
                        </div>
                        <div class="bg-white rounded p-2">
                            <div class="font-bold text-sky-600">${score.location}/20</div>
                            <div class="text-xs text-gray-500">Location</div>
                        </div>
                        <div class="bg-white rounded p-2">
                            <div class="font-bold text-amber-600">${score.grade}/15</div>
                            <div class="text-xs text-gray-500">Grade</div>
                        </div>
                    </div>
                    <div class="mt-2 text-xs text-gray-500">
                        ${data.score_explanation || ''}
                    </div>
                </div>
            `;
        } else {
            resultDiv.innerHTML = `<div class="text-red-600 p-4 bg-red-50 rounded-lg"><strong>Error:</strong> ${data.message || 'Unknown error'}</div>`;
        }
    } catch (err) {
        resultDiv.innerHTML = `<div class="text-red-600 p-4 bg-red-50 rounded-lg"><strong>Request Failed:</strong> ${err.message}</div>`;
    }
}

function addLog(message, type = 'info') {
    const log = document.getElementById('log-output');
    const timestamp = new Date().toLocaleTimeString();
    const className = `log-${type}`;
    log.innerHTML += `<div class="${className}">[${timestamp}] ${message}</div>`;
    log.scrollTop = log.scrollHeight;
}

function clearLog() {
    document.getElementById('log-output').innerHTML = '';
}
</script>

<?php $layout->renderFooter(); ?>
