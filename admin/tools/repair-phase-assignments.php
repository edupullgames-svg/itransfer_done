<?php
/**
 * Phase Assignment Repair & Recalculation Tool (browser + CLI)
 * ----------------------------------------------------------------------------
 * Rebuilds the normalized matching tables (user_phase_assignments, user_subjects,
 * user_grades) from the authoritative profiles.teaching_phases JSON for every
 * affected educator, using the single canonical PhaseSyncService. It then (optionally)
 * recalculates all match scores with the phase-aware UnifiedMatchingEngine.
 *
 * This is the "MASS SYNCHRONISATION" repair for the 324 educators who had
 * teaching_phases JSON but no user_phase_assignments records.
 *
 * ── Browser ──────────────────────────────────────────────────────────────────
 *   /admin/tools/repair-phase-assignments.php                (enterprise UI)
 *   ?action=scan                                             (JSON: how many affected)
 *   ?action=repair&mode=missing&batch=50                     (JSON: repair next batch)
 *   ?action=repair&mode=all&offset=0&batch=50                (JSON: rebuild ALL users)
 *   ?action=recalc&offset=0&batch=25                         (JSON: recalc match batch)
 *
 * ── CLI ──────────────────────────────────────────────────────────────────────
 *   php admin/tools/repair-phase-assignments.php --repair            (repair missing)
 *   php admin/tools/repair-phase-assignments.php --repair --all      (rebuild everyone)
 *   php admin/tools/repair-phase-assignments.php --repair --recalc   (repair + recalc)
 *   php admin/tools/repair-phase-assignments.php --recalc            (recalc only)
 */

$IS_CLI = (PHP_SAPI === 'cli');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/PhaseSyncService.php';
require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';

@set_time_limit($IS_CLI ? 0 : 120);
@ini_set('memory_limit', '512M');

/* ───────────────────────────── shared helpers ───────────────────────────── */

/**
 * IDs of educators who have teaching_phases JSON but NO user_phase_assignments.
 * This is the self-draining "needs repair" set - once repaired a user drops out.
 */
function repair_affected_ids(PDO $pdo, $limit = null)
{
    $sql = "
        SELECT p.user_id
        FROM profiles p
        LEFT JOIN (SELECT DISTINCT user_id FROM user_phase_assignments) upa
               ON upa.user_id = p.user_id
        WHERE p.teaching_phases IS NOT NULL
          AND TRIM(p.teaching_phases) <> ''
          AND TRIM(p.teaching_phases) <> 'null'
          AND TRIM(p.teaching_phases) <> '[]'
          AND TRIM(p.teaching_phases) <> '{}'
          AND upa.user_id IS NULL
        ORDER BY p.user_id ASC
    ";
    if ($limit !== null) {
        $sql .= " LIMIT " . (int) $limit;
    }
    return $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
}

/** Count of educators still needing repair. */
function repair_affected_count(PDO $pdo)
{
    $sql = "
        SELECT COUNT(*)
        FROM profiles p
        LEFT JOIN (SELECT DISTINCT user_id FROM user_phase_assignments) upa
               ON upa.user_id = p.user_id
        WHERE p.teaching_phases IS NOT NULL
          AND TRIM(p.teaching_phases) <> ''
          AND TRIM(p.teaching_phases) <> 'null'
          AND TRIM(p.teaching_phases) <> '[]'
          AND TRIM(p.teaching_phases) <> '{}'
          AND upa.user_id IS NULL
    ";
    return (int) $pdo->query($sql)->fetchColumn();
}

/** A page of ALL educators with teaching_phases JSON (used by mode=all rebuilds). */
function repair_all_ids(PDO $pdo, $offset, $limit)
{
    $stmt = $pdo->prepare("
        SELECT p.user_id
        FROM profiles p
        WHERE p.teaching_phases IS NOT NULL
          AND TRIM(p.teaching_phases) <> ''
          AND TRIM(p.teaching_phases) <> 'null'
          AND TRIM(p.teaching_phases) <> '[]'
          AND TRIM(p.teaching_phases) <> '{}'
        ORDER BY p.user_id ASC
        LIMIT ? OFFSET ?
    ");
    $stmt->bindValue(1, (int) $limit, PDO::PARAM_INT);
    $stmt->bindValue(2, (int) $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function repair_all_count(PDO $pdo)
{
    $sql = "
        SELECT COUNT(*)
        FROM profiles p
        WHERE p.teaching_phases IS NOT NULL
          AND TRIM(p.teaching_phases) <> ''
          AND TRIM(p.teaching_phases) <> 'null'
          AND TRIM(p.teaching_phases) <> '[]'
          AND TRIM(p.teaching_phases) <> '{}'
    ";
    return (int) $pdo->query($sql)->fetchColumn();
}

/** Run PhaseSyncService for a list of user IDs and aggregate the results. */
function repair_run(PDO $pdo, array $userIds)
{
    $svc = new PhaseSyncService($pdo);
    $stats = [
        'processed'   => 0,
        'rebuilt'     => 0,
        'no_data'     => 0,
        'errors'      => 0,
        'assignments' => 0,
        'subjects'    => 0,
        'grades'      => 0,
        'unmatched'   => [],
        'error_samples' => [],
    ];

    foreach ($userIds as $uid) {
        $stats['processed']++;
        try {
            // syncUser manages its own transaction per user.
            $r = $svc->syncUser((int) $uid);
            if (($r['status'] ?? '') === 'ok' && ($r['phase_assignments'] ?? 0) > 0) {
                $stats['rebuilt']++;
                $stats['assignments'] += (int) $r['phase_assignments'];
                $stats['subjects']    += (int) $r['subjects'];
                $stats['grades']      += (int) $r['grades'];
            } else {
                $stats['no_data']++;
            }
            foreach (($r['unmatched_subjects'] ?? []) as $s) {
                $stats['unmatched'][strtolower($s)] = $s;
            }
        } catch (Throwable $e) {
            $stats['errors']++;
            if (count($stats['error_samples']) < 10) {
                $stats['error_samples'][] = "user {$uid}: " . $e->getMessage();
            }
            error_log("[repair-phase-assignments] user {$uid} failed: " . $e->getMessage());
        }
    }

    $stats['unmatched'] = array_values($stats['unmatched']);
    return $stats;
}

/** Recalculate matches for one page of users that have active transfer requests. */
function recalc_user_page(PDO $pdo, $offset, $limit)
{
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id
        FROM users u
        INNER JOIN transfer_requests tr ON tr.user_id = u.id AND tr.status = 'active'
        WHERE u.status = 'active' AND u.approval_status = 'approved'
        ORDER BY u.id ASC
        LIMIT ? OFFSET ?
    ");
    $stmt->bindValue(1, (int) $limit, PDO::PARAM_INT);
    $stmt->bindValue(2, (int) $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function recalc_total_users(PDO $pdo)
{
    return (int) $pdo->query("
        SELECT COUNT(DISTINCT u.id)
        FROM users u
        INNER JOIN transfer_requests tr ON tr.user_id = u.id AND tr.status = 'active'
        WHERE u.status = 'active' AND u.approval_status = 'approved'
    ")->fetchColumn();
}

function recalc_run(PDO $pdo, array $userIds)
{
    $engine = new UnifiedMatchingEngine($pdo);
    $stats = ['processed' => 0, 'matches' => 0, 'errors' => 0, 'error_samples' => []];
    foreach ($userIds as $uid) {
        $stats['processed']++;
        try {
            $matches = $engine->calculateMatchesForUser((int) $uid, 500);
            $stats['matches'] += is_array($matches) ? count($matches) : 0;
        } catch (Throwable $e) {
            $stats['errors']++;
            if (count($stats['error_samples']) < 10) {
                $stats['error_samples'][] = "user {$uid}: " . $e->getMessage();
            }
            error_log("[repair-phase-assignments] recalc user {$uid} failed: " . $e->getMessage());
        }
    }
    return $stats;
}

/* ─────────────────────────────────── CLI ─────────────────────────────────── */

if ($IS_CLI) {
    $args = array_slice($argv, 1);
    $doRepair = in_array('--repair', $args, true);
    $doRecalc = in_array('--recalc', $args, true);
    $allMode  = in_array('--all', $args, true);

    if (!$doRepair && !$doRecalc) {
        fwrite(STDERR, "Usage: php repair-phase-assignments.php [--repair] [--all] [--recalc]\n");
        exit(1);
    }

    $line = function ($m) { echo $m . "\n"; };

    if ($doRepair) {
        $line("== Phase Assignment Repair (" . ($allMode ? 'ALL users' : 'missing only') . ") ==");
        $total = $allMode ? repair_all_count($pdo) : repair_affected_count($pdo);
        $line("Educators to process: {$total}");

        $batch = 100;
        $offset = 0;
        $agg = ['processed' => 0, 'rebuilt' => 0, 'no_data' => 0, 'errors' => 0, 'assignments' => 0, 'subjects' => 0, 'grades' => 0, 'unmatched' => []];

        while (true) {
            $ids = $allMode ? repair_all_ids($pdo, $offset, $batch) : repair_affected_ids($pdo, $batch);
            if (empty($ids)) {
                break;
            }
            $r = repair_run($pdo, $ids);
            foreach (['processed', 'rebuilt', 'no_data', 'errors', 'assignments', 'subjects', 'grades'] as $k) {
                $agg[$k] += $r[$k];
            }
            foreach ($r['unmatched'] as $s) {
                $agg['unmatched'][strtolower($s)] = $s;
            }
            $line("  processed {$agg['processed']}/{$total} (rebuilt {$agg['rebuilt']}, no-data {$agg['no_data']}, errors {$agg['errors']})");

            if ($allMode) {
                $offset += $batch;
                if ($offset >= $total) {
                    break;
                }
            }
            // In 'missing' mode the query self-drains, so we loop until it returns nothing.
        }

        $line("Done. assignments={$agg['assignments']} subjects={$agg['subjects']} grades={$agg['grades']}");
        if (!empty($agg['unmatched'])) {
            $line("Unmatched subjects (need adding to `subjects` table): " . implode(', ', array_values($agg['unmatched'])));
        }
    }

    if ($doRecalc) {
        $line("== Match Recalculation (phase-aware UnifiedMatchingEngine v" . UnifiedMatchingEngine::FORMULA_VERSION . ") ==");
        $total = recalc_total_users($pdo);
        $line("Users with active requests: {$total}");
        $batch = 50;
        $offset = 0;
        $done = 0;
        $matches = 0;
        $errors = 0;
        while ($offset < $total) {
            $ids = recalc_user_page($pdo, $offset, $batch);
            if (empty($ids)) {
                break;
            }
            $r = recalc_run($pdo, $ids);
            $done += $r['processed'];
            $matches += $r['matches'];
            $errors += $r['errors'];
            $line("  recalculated {$done}/{$total} users ({$matches} matches, {$errors} errors)");
            $offset += $batch;
        }
        $line("Recalculation complete. {$matches} match rows written, {$errors} errors.");
    }

    exit(0);
}

/* ───────────────────────────── web: auth gate ───────────────────────────── */

require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check() || !Auth::isAdminLevel()) {
    header('Location: ' . BASE_PATH . '/login.php');
    exit;
}

$action = $_GET['action'] ?? null;

/* ──────────────────────────── web: JSON actions ──────────────────────────── */

if ($action !== null) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    try {
        if ($action === 'scan') {
            echo json_encode([
                'success'         => true,
                'affected'        => repair_affected_count($pdo),
                'total_with_json' => repair_all_count($pdo),
                'recalc_users'    => recalc_total_users($pdo),
            ]);
            exit;
        }

        if ($action === 'repair') {
            $mode  = ($_GET['mode'] ?? 'missing') === 'all' ? 'all' : 'missing';
            $batch = max(1, min(200, (int) ($_GET['batch'] ?? 50)));
            $offset = max(0, (int) ($_GET['offset'] ?? 0));

            $ids = ($mode === 'all')
                ? repair_all_ids($pdo, $offset, $batch)
                : repair_affected_ids($pdo, $batch);

            $result = repair_run($pdo, $ids);

            $total = ($mode === 'all') ? repair_all_count($pdo) : null;
            $remaining = ($mode === 'all') ? null : repair_affected_count($pdo);

            echo json_encode([
                'success'    => true,
                'mode'       => $mode,
                'batch'      => $result,
                'next_offset' => ($mode === 'all') ? $offset + $batch : 0,
                'total'      => $total,
                'remaining'  => $remaining,
                'done'       => ($mode === 'all') ? (($offset + $batch) >= ($total ?? 0)) : ($remaining === 0),
            ]);
            exit;
        }

        if ($action === 'recalc') {
            $batch = max(1, min(100, (int) ($_GET['batch'] ?? 25)));
            $offset = max(0, (int) ($_GET['offset'] ?? 0));
            $total = recalc_total_users($pdo);
            $ids = recalc_user_page($pdo, $offset, $batch);
            $result = recalc_run($pdo, $ids);
            $nextOffset = $offset + $batch;
            echo json_encode([
                'success'     => true,
                'batch'       => $result,
                'offset'      => $offset,
                'next_offset' => $nextOffset,
                'total_users' => $total,
                'progress'    => $total > 0 ? min(100, round($nextOffset / $total * 100)) : 100,
                'done'        => $nextOffset >= $total || empty($ids),
            ]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
        exit;
    } catch (Throwable $e) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

/* ──────────────────────────────── web: UI ────────────────────────────────── */

require_once __DIR__ . '/../../includes/AdminLayout.php';

$adminUser = Auth::user();
$layout = new AdminLayout($pdo, 'Repair Phase Assignments', 'tools', $adminUser);
$layout->renderHeader();
$layout->renderNavigation();
?>
<style>
    .repair-log {
        font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
        font-size: 12px; line-height: 1.5;
        background: #0f172a; color: #e2e8f0;
        padding: 16px; border-radius: 8px;
        max-height: 360px; overflow-y: auto; white-space: pre-wrap;
    }
    .repair-log .ok { color: #4ade80; }
    .repair-log .warn { color: #fbbf24; }
    .repair-log .err { color: #f87171; }
    .repair-log .info { color: #60a5fa; }
</style>

<div class="max-w-5xl mx-auto p-6">
    <div class="mb-8">
        <a href="<?= BASE_PATH ?>/admin/tools/" class="text-blue-600 hover:text-blue-800 inline-flex items-center mb-4">
            <i class="fas fa-arrow-left mr-2"></i> Back to Admin Tools
        </a>
        <h1 class="text-3xl font-bold text-gray-900">Repair Phase Assignments</h1>
        <p class="text-gray-600 mt-2">
            Rebuild <code>user_phase_assignments</code>, <code>user_subjects</code> and <code>user_grades</code>
            from each educator's <code>teaching_phases</code> JSON using the canonical PhaseSyncService,
            then recalculate matches with the phase-aware engine (v<?= htmlspecialchars(UnifiedMatchingEngine::FORMULA_VERSION) ?>).
        </p>
    </div>

    <!-- Scan summary -->
    <div class="grid sm:grid-cols-3 gap-4 mb-8">
        <div class="bg-white rounded-xl shadow p-5 text-center">
            <div class="text-3xl font-bold text-amber-600" id="stat-affected">–</div>
            <div class="text-sm text-gray-600 mt-1">Need repair (JSON, no assignments)</div>
        </div>
        <div class="bg-white rounded-xl shadow p-5 text-center">
            <div class="text-3xl font-bold text-sky-600" id="stat-total">–</div>
            <div class="text-sm text-gray-600 mt-1">Educators with teaching JSON</div>
        </div>
        <div class="bg-white rounded-xl shadow p-5 text-center">
            <div class="text-3xl font-bold text-emerald-600" id="stat-recalc">–</div>
            <div class="text-sm text-gray-600 mt-1">Users with active requests</div>
        </div>
    </div>

    <!-- Actions -->
    <div class="bg-white rounded-xl shadow p-6 mb-6">
        <h3 class="font-bold text-gray-800 mb-4">Actions</h3>
        <div class="flex flex-col sm:flex-row flex-wrap gap-3">
            <button id="btn-repair" onclick="runRepair('missing')"
                class="px-4 py-3 bg-gradient-to-r from-amber-500 to-orange-500 text-white rounded-lg font-semibold hover:opacity-90 transition flex items-center justify-center gap-2">
                <i class="fas fa-wrench"></i> Repair Missing
            </button>
            <button id="btn-repair-all" onclick="runRepair('all')"
                class="px-4 py-3 bg-slate-700 text-white rounded-lg font-semibold hover:bg-slate-800 transition flex items-center justify-center gap-2">
                <i class="fas fa-rotate"></i> Rebuild ALL
            </button>
            <button id="btn-recalc" onclick="runRecalc()"
                class="px-4 py-3 bg-gradient-to-r from-green-600 to-emerald-600 text-white rounded-lg font-semibold hover:opacity-90 transition flex items-center justify-center gap-2">
                <i class="fas fa-calculator"></i> Recalculate Matches
            </button>
            <button id="btn-full" onclick="runFull()"
                class="px-4 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition flex items-center justify-center gap-2">
                <i class="fas fa-bolt"></i> Repair + Recalculate
            </button>
        </div>
        <p class="text-xs text-gray-500 mt-3">
            <i class="fas fa-info-circle"></i> Runs in small batches so the request never times out. You can also run it from the
            command line: <code>php admin/tools/repair-phase-assignments.php --repair --recalc</code>
        </p>
    </div>

    <!-- Progress -->
    <div id="progress-wrap" class="bg-white rounded-xl shadow p-6 mb-6 hidden">
        <div class="flex items-center justify-between mb-2">
            <span class="font-semibold text-gray-700" id="progress-label">Working…</span>
            <span class="text-sm text-gray-500" id="progress-pct">0%</span>
        </div>
        <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden">
            <div id="progress-bar" class="bg-blue-600 h-3 rounded-full transition-all" style="width:0%"></div>
        </div>
    </div>

    <!-- Log -->
    <div class="bg-white rounded-xl shadow p-6">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-bold text-gray-800"><i class="fas fa-terminal text-gray-500 mr-2"></i>Log</h3>
            <button onclick="document.getElementById('log').textContent=''" class="text-sm text-gray-500 hover:text-gray-700">
                <i class="fas fa-trash"></i> Clear
            </button>
        </div>
        <div class="repair-log" id="log"></div>
    </div>
</div>

<script>
const BASE = '<?= BASE_PATH ?>/admin/tools/repair-phase-assignments.php';

function log(msg, cls = 'info') {
    const el = document.getElementById('log');
    el.innerHTML += `<span class="${cls}">${msg}</span>\n`;
    el.scrollTop = el.scrollHeight;
}
function setProgress(label, pct) {
    document.getElementById('progress-wrap').classList.remove('hidden');
    document.getElementById('progress-label').textContent = label;
    document.getElementById('progress-pct').textContent = pct + '%';
    document.getElementById('progress-bar').style.width = pct + '%';
}
function setButtons(disabled) {
    ['btn-repair', 'btn-repair-all', 'btn-recalc', 'btn-full'].forEach(id => {
        document.getElementById(id).disabled = disabled;
        document.getElementById(id).classList.toggle('opacity-50', disabled);
    });
}
async function callJson(params) {
    const res = await fetch(`${BASE}?${new URLSearchParams(params)}`);
    const text = await res.text();
    if (!text.trim()) throw new Error(`Empty response (HTTP ${res.status})`);
    try { return JSON.parse(text); }
    catch (e) { throw new Error(`Invalid JSON (HTTP ${res.status}): ${text.slice(0, 200)}`); }
}

async function loadScan() {
    try {
        const d = await callJson({ action: 'scan' });
        document.getElementById('stat-affected').textContent = d.affected;
        document.getElementById('stat-total').textContent = d.total_with_json;
        document.getElementById('stat-recalc').textContent = d.recalc_users;
    } catch (e) { log('Scan failed: ' + e.message, 'err'); }
}
document.addEventListener('DOMContentLoaded', loadScan);

async function runRepair(mode) {
    setButtons(true);
    log(`Starting repair (${mode})…`, 'info');
    let offset = 0, totals = { rebuilt: 0, no_data: 0, errors: 0, assignments: 0 }, unmatched = new Set();
    try {
        while (true) {
            const d = await callJson({ action: 'repair', mode, offset, batch: 50 });
            const b = d.batch;
            totals.rebuilt += b.rebuilt; totals.no_data += b.no_data;
            totals.errors += b.errors; totals.assignments += b.assignments;
            (b.unmatched || []).forEach(s => unmatched.add(s));

            if (mode === 'all') {
                const pct = d.total ? Math.min(100, Math.round(d.next_offset / d.total * 100)) : 100;
                setProgress('Rebuilding all educators…', pct);
                log(`  batch @${offset}: rebuilt ${b.rebuilt}, no-data ${b.no_data}, errors ${b.errors}`, b.errors ? 'warn' : 'ok');
                offset = d.next_offset;
            } else {
                setProgress('Repairing affected educators…', d.remaining === 0 ? 100 : 50);
                log(`  rebuilt ${b.rebuilt}, no-data ${b.no_data}, errors ${b.errors} (remaining ${d.remaining})`, b.errors ? 'warn' : 'ok');
            }
            (b.error_samples || []).forEach(m => log('  ⚠ ' + m, 'err'));
            if (d.done) break;
        }
        log(`Repair complete. rebuilt=${totals.rebuilt}, no-data=${totals.no_data}, errors=${totals.errors}, assignments=${totals.assignments}`, 'ok');
        if (unmatched.size) log('Unmatched subjects (add to subjects table): ' + [...unmatched].join(', '), 'warn');
        await loadScan();
    } catch (e) {
        log('Repair failed: ' + e.message, 'err');
    } finally {
        setButtons(false);
    }
}

async function runRecalc() {
    setButtons(true);
    log('Starting match recalculation (phase-aware)…', 'info');
    let offset = 0, totalMatches = 0, totalErrors = 0;
    try {
        while (true) {
            const d = await callJson({ action: 'recalc', offset, batch: 25 });
            totalMatches += d.batch.matches; totalErrors += d.batch.errors;
            setProgress('Recalculating matches…', d.progress);
            log(`  users ${d.next_offset}/${d.total_users}: ${d.batch.matches} matches, ${d.batch.errors} errors`, d.batch.errors ? 'warn' : 'ok');
            (d.batch.error_samples || []).forEach(m => log('  ⚠ ' + m, 'err'));
            offset = d.next_offset;
            if (d.done) break;
        }
        log(`Recalculation complete. ${totalMatches} match rows written, ${totalErrors} errors.`, 'ok');
    } catch (e) {
        log('Recalculation failed: ' + e.message, 'err');
    } finally {
        setButtons(false);
    }
}

async function runFull() {
    await runRepair('missing');
    await runRecalc();
}
</script>

<?php $layout->renderFooter(); ?>
