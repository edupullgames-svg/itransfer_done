<?php
/**
 * Match Calculator Testing Tool
 * Real-time match calculation and testing using CORRECTED formula
 * Formula v2.0: Role (required) + Location (50) + Phase (20) + Grade (15) + Subject (15) = 100
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

global $pdo;

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Match Calculator Tester')
       ->setPageDescription('Test match calculations in real-time with the CORRECTED formula')
       ->setSidebarActive('tools')
       ->addBreadcrumb('Tools', '/admin/tools')
       ->addBreadcrumb('Match Calculator Tester');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();

// Get all active users with transfer requests
$stmt = $pdo->prepare("
    SELECT DISTINCT
        u.id,
        u.name,
        u.email,
        u.role,
        u.gender,
        u.profile_picture,
        p.primary_teaching_phase,
        p.subjects_taught,
        p.grades_taught,
        tr.current_region,
        tr.current_circuit,
        tr.current_school,
        tr.desired_region,
        tr.desired_circuit,
        tr.desired_school,
        r.name as region_name,
        c.name as circuit_name,
        s.name as school_name,
        dr.name as desired_region_name,
        dc.name as desired_circuit_name,
        ds.name as desired_school_name
    FROM users u
    INNER JOIN transfer_requests tr ON u.id = tr.user_id
    LEFT JOIN profiles p ON u.id = p.user_id
    LEFT JOIN regions r ON tr.current_region = r.id
    LEFT JOIN circuits c ON tr.current_circuit = c.id
    LEFT JOIN schools s ON tr.current_school = s.id
    LEFT JOIN regions dr ON tr.desired_region = dr.id
    LEFT JOIN circuits dc ON tr.desired_circuit = dc.id
    LEFT JOIN schools ds ON tr.desired_school = ds.id
    WHERE tr.status = 'active'
      AND u.approval_status = 'approved'
    ORDER BY u.name
");
$stmt->execute();
$activeUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../includes/AvatarHelper.php';
?>

<style>
:root {
    --primary: #2563eb;
    --emerald: #10b981;
    --amber: #f59e0b;
    --rose: #e11d48;
    --slate-50: #f8fafc;
    --slate-100: #f1f5f9;
    --slate-200: #e2e8f0;
    --slate-600: #475569;
    --slate-700: #334155;
    --slate-900: #0f172a;
}

.tester-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 2rem;
}

.formula-banner {
    background: linear-gradient(135deg, #1e40af, #3b82f6);
    color: white;
    border-radius: 16px;
    padding: 1.5rem 2rem;
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    gap: 2rem;
    flex-wrap: wrap;
}

.formula-banner h3 {
    font-size: 1.25rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.formula-item {
    text-align: center;
    padding: 0.75rem 1.25rem;
    background: rgba(255,255,255,0.15);
    border-radius: 10px;
}

.formula-item .points {
    font-size: 1.5rem;
    font-weight: 900;
}

.formula-item .label {
    font-size: 0.75rem;
    text-transform: uppercase;
    opacity: 0.9;
}

/* Added quick test input for user IDs */
.quick-test-section {
    background: #eff6ff;
    border: 2px solid #bfdbfe;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
}

.quick-test-section h4 {
    font-size: 1rem;
    font-weight: 700;
    color: var(--slate-900);
    margin-bottom: 1rem;
}

.quick-test-form {
    display: flex;
    gap: 1rem;
    align-items: flex-end;
    flex-wrap: wrap;
}

.quick-test-form input {
    width: 120px;
    padding: 0.75rem 1rem;
    border: 2px solid var(--slate-200);
    border-radius: 8px;
    font-size: 1rem;
}

.quick-test-form label {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--slate-700);
    display: block;
    margin-bottom: 0.25rem;
}

.btn-quick-test {
    background: linear-gradient(135deg, #059669, #10b981);
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-quick-test:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
}

.section-card {
    background: white;
    border: 2px solid var(--slate-200);
    border-radius: 16px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
}

.section-title {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--slate-900);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.users-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1rem;
}

.user-select-card {
    border: 3px solid var(--slate-200);
    border-radius: 12px;
    padding: 1.5rem;
    cursor: pointer;
    transition: all 0.2s;
    position: relative;
}

.user-select-card:hover {
    border-color: var(--primary);
    transform: translateY(-4px);
    box-shadow: 0 8px 16px rgba(37, 99, 235, 0.2);
}

.user-select-card.selected {
    border-color: var(--emerald);
    background: linear-gradient(135deg, #f0fdf4, #dcfce7);
}

.user-select-card.selected::before {
    content: '✓';
    position: absolute;
    top: 1rem;
    right: 1rem;
    width: 32px;
    height: 32px;
    background: var(--emerald);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 900;
    font-size: 1.25rem;
}

.user-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.user-avatar {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid white;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.user-info h4 {
    font-size: 1.0625rem;
    font-weight: 700;
    color: var(--slate-900);
    margin-bottom: 0.25rem;
}

.user-details {
    font-size: 0.875rem;
    color: var(--slate-600);
}

.role-badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
}

.role-teacher { background: #dbeafe; color: #1e40af; }
.role-principal { background: #fce7f3; color: #be185d; }
.role-hod { background: #d1fae5; color: #065f46; }
.role-secretary { background: #fef3c7; color: #92400e; }

.detail-row {
    display: flex;
    justify-content: space-between;
    padding: 0.5rem 0;
    border-bottom: 1px solid var(--slate-100);
}

.detail-label {
    font-weight: 600;
    color: var(--slate-700);
}

.btn-calculate {
    background: linear-gradient(135deg, var(--primary), #3b82f6);
    color: white;
    border: none;
    padding: 1rem 2.5rem;
    border-radius: 12px;
    font-size: 1.0625rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
}

.btn-calculate:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.5);
}

.btn-calculate:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.results-grid {
    display: grid;
    gap: 2rem;
}

.match-result-card {
    background: linear-gradient(135deg, var(--slate-50), white);
    border: 3px solid var(--slate-200);
    border-radius: 16px;
    padding: 2rem;
}

.match-result-card.disqualified {
    border-color: var(--rose);
    background: linear-gradient(135deg, #fef2f2, #fee2e2);
}

.match-result-header {
    text-align: center;
    margin-bottom: 2rem;
    padding-bottom: 1.5rem;
    border-bottom: 3px solid var(--slate-200);
}

.score-display {
    font-size: 4rem;
    font-weight: 900;
    color: var(--slate-900);
    margin-bottom: 1rem;
}

.quality-badge-large {
    font-size: 1.125rem;
    font-weight: 800;
    padding: 0.75rem 2rem;
    border-radius: 999px;
    color: white;
    display: inline-block;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

/* Updated score breakdown for new 4-component formula */
.score-breakdown {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
    margin: 2rem 0;
}

@media (max-width: 800px) {
    .score-breakdown {
        grid-template-columns: repeat(2, 1fr);
    }
}

.score-item {
    text-align: center;
    padding: 1.25rem;
    background: white;
    border: 2px solid var(--slate-200);
    border-radius: 12px;
}

.score-label {
    font-size: 0.75rem;
    font-weight: 700;
    color: var(--slate-600);
    text-transform: uppercase;
    margin-bottom: 0.5rem;
}

.score-value {
    font-size: 1.5rem;
    font-weight: 900;
    color: var(--slate-900);
    margin-bottom: 0.75rem;
}

.progress-bar {
    height: 8px;
    background: var(--slate-200);
    border-radius: 999px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    transition: width 0.5s ease;
}

.progress-fill.location { background: linear-gradient(90deg, #2563eb, #3b82f6); }
.progress-fill.phase { background: linear-gradient(90deg, #7c3aed, #8b5cf6); }
.progress-fill.grade { background: linear-gradient(90deg, #059669, #10b981); }
.progress-fill.subject { background: linear-gradient(90deg, #d97706, #f59e0b); }

.explanation {
    background: #eff6ff;
    border: 2px solid #bfdbfe;
    border-radius: 12px;
    padding: 1.5rem;
    margin-top: 1.5rem;
}

.explanation h5 {
    font-size: 1rem;
    font-weight: 700;
    color: var(--slate-900);
    margin-bottom: 0.75rem;
}

.explanation ul {
    list-style: none;
    padding: 0;
}

.explanation li {
    padding: 0.5rem 0;
    font-size: 0.9375rem;
    color: var(--slate-700);
    border-bottom: 1px solid #e0e7ff;
}

.explanation li:last-child {
    border-bottom: none;
}

.btn-save {
    background: linear-gradient(135deg, var(--emerald), #34d399);
    color: white;
    border: none;
    padding: 1rem 2.5rem;
    border-radius: 12px;
    font-size: 1.0625rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(16, 185, 129, 0.5);
}

.alert {
    padding: 1rem 1.5rem;
    border-radius: 12px;
    margin: 1rem 0;
    font-weight: 600;
}

.alert-success {
    background: #d1fae5;
    border: 2px solid var(--emerald);
    color: #065f46;
}

.alert-error {
    background: #fee2e2;
    border: 2px solid var(--rose);
    color: #991b1b;
}

.mutual-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    background: #d1fae5;
    color: #065f46;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.875rem;
    margin-top: 1rem;
}
</style>

<div class="tester-container">
    <!-- Formula Banner -->
    <div class="formula-banner">
        <div>
            <h3>Corrected Matching Formula v2.0</h3>
            <p style="opacity: 0.9; font-size: 0.875rem;">Role matching required. Location is primary factor.</p>
        </div>
        <div class="formula-item">
            <div class="points">50</div>
            <div class="label">Location</div>
        </div>
        <div class="formula-item">
            <div class="points">20</div>
            <div class="label">Phase</div>
        </div>
        <div class="formula-item">
            <div class="points">15</div>
            <div class="label">Grade</div>
        </div>
        <div class="formula-item">
            <div class="points">15</div>
            <div class="label">Subject</div>
        </div>
        <div class="formula-item" style="background: rgba(255,255,255,0.25);">
            <div class="points">100</div>
            <div class="label">Total</div>
        </div>
    </div>

    <!-- Quick Test by ID -->
    <div class="quick-test-section">
        <h4><i class="fas fa-bolt"></i> Quick Test by User ID</h4>
        <div class="quick-test-form">
            <div>
                <label for="quickUserA">User A ID</label>
                <input type="number" id="quickUserA" placeholder="e.g. 676" value="676">
            </div>
            <div>
                <label for="quickUserB">User B ID</label>
                <input type="number" id="quickUserB" placeholder="e.g. 639" value="639">
            </div>
            <button class="btn-quick-test" onclick="quickTestMatch()">
                <i class="fas fa-search"></i> Debug Match
            </button>
            <a href="#" id="debugJsonLink" target="_blank" style="display: none; color: #2563eb; font-weight: 600; text-decoration: underline;">
                View Full JSON Debug
            </a>
        </div>
    </div>

    <div class="section-card">
        <div class="section-title">
            <i class="fas fa-users"></i>
            Select Users to Test (2-4 users)
        </div>
        <div class="users-grid">
            <?php foreach ($activeUsers as $user): 
                $avatarUrl = AvatarHelper::getAvatarUrl($user);
                $roleClass = 'role-' . strtolower($user['role']);
            ?>
                <div class="user-select-card" 
                     data-user-id="<?= $user['id'] ?>"
                     data-user-name="<?= htmlspecialchars($user['name']) ?>"
                     data-user-role="<?= strtoupper($user['role']) ?>"
                     data-current-region="<?= $user['current_region'] ?>"
                     data-desired-region="<?= $user['desired_region'] ?>"
                     onclick="toggleUser(<?= $user['id'] ?>)">
                    <div class="user-header">
                        <img src="<?= htmlspecialchars($avatarUrl) ?>" 
                             alt="<?= htmlspecialchars($user['name']) ?>" 
                             class="user-avatar">
                        <div class="user-info">
                            <h4><?= htmlspecialchars($user['name']) ?> <small style="color: #64748b;">#<?= $user['id'] ?></small></h4>
                            <span class="role-badge <?= $roleClass ?>"><?= strtoupper($user['role']) ?></span>
                        </div>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Phase:</span>
                        <span><?= htmlspecialchars($user['primary_teaching_phase'] ?: 'N/A') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Grades:</span>
                        <span><?= htmlspecialchars($user['grades_taught'] ?: 'N/A') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Subjects:</span>
                        <span><?= htmlspecialchars(substr($user['subjects_taught'] ?: 'N/A', 0, 25)) ?>...</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Current:</span>
                        <span><?= htmlspecialchars($user['region_name'] ?: 'N/A') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Desires:</span>
                        <span><?= htmlspecialchars($user['desired_region_name'] ?: 'N/A') ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div style="text-align: center; margin-top: 2rem;">
            <div style="margin-bottom: 1rem;">
                <strong>Selected:</strong> <span id="selectedCount">0</span> users
            </div>
            <button class="btn-calculate" id="calculateBtn" onclick="calculateMatches()" disabled>
                <i class="fas fa-calculator"></i> Calculate Matches
            </button>
        </div>
    </div>

    <div id="resultsSection" style="display: none;">
        <div class="section-card">
            <div class="section-title">
                <i class="fas fa-chart-bar"></i>
                Match Results
            </div>
            <div id="resultsGrid" class="results-grid"></div>
        </div>
    </div>
</div>

<script>
let selectedUsers = new Set();

function toggleUser(userId) {
    const card = document.querySelector(`.user-select-card[data-user-id="${userId}"]`);
    
    if (selectedUsers.has(userId)) {
        selectedUsers.delete(userId);
        card.classList.remove('selected');
    } else {
        if (selectedUsers.size >= 4) {
            alert('Maximum 4 users can be selected');
            return;
        }
        selectedUsers.add(userId);
        card.classList.add('selected');
    }
    
    updateUI();
}

function updateUI() {
    document.getElementById('selectedCount').textContent = selectedUsers.size;
    document.getElementById('calculateBtn').disabled = selectedUsers.size < 2;
}

async function quickTestMatch() {
    const userA = document.getElementById('quickUserA').value;
    const userB = document.getElementById('quickUserB').value;
    
    if (!userA || !userB) {
        alert('Please enter both user IDs');
        return;
    }
    
    const debugUrl = `/api/admin/tools/debug-match-pair.php?user_a=${userA}&user_b=${userB}`;
    document.getElementById('debugJsonLink').href = debugUrl;
    document.getElementById('debugJsonLink').style.display = 'inline';
    
    try {
        const response = await fetch(debugUrl);
        const data = await response.json();
        
        if (data.success) {
            displayDebugResults(data.debug);
        } else {
            alert('Error: ' + data.message);
        }
    } catch (error) {
        alert('Failed to debug match: ' + error.message);
    }
}

function displayDebugResults(debug) {
    const resultsGrid = document.getElementById('resultsGrid');
    
    const scoring = debug.scoring;
    const userA = debug.user_a;
    const userB = debug.user_b;
    
    // Check if disqualified
    if (!scoring.step_1_role_check.passed) {
        resultsGrid.innerHTML = `
            <div class="match-result-card disqualified">
                <div class="match-result-header">
                    <h3>${userA.name} ⟷ ${userB.name}</h3>
                    <div class="score-display" style="color: #e11d48;">0%</div>
                    <span class="quality-badge-large" style="background: #e11d48;">
                        DISQUALIFIED
                    </span>
                    <p style="margin-top: 1rem; color: #991b1b; font-weight: 600;">
                        ${scoring.step_1_role_check.note}
                    </p>
                </div>
            </div>
        `;
        document.getElementById('resultsSection').style.display = 'block';
        document.getElementById('resultsSection').scrollIntoView({ behavior: 'smooth' });
        return;
    }
    
    const finalResult = scoring.final_result;
    const qualityColor = finalResult.total_score >= 85 ? '#10b981' :
                        finalResult.total_score >= 70 ? '#3b82f6' :
                        finalResult.total_score >= 55 ? '#f59e0b' : '#ef4444';
    
    resultsGrid.innerHTML = `
        <div class="match-result-card">
            <div class="match-result-header">
                <h3>${userA.name} (#${userA.id}) ⟷ ${userB.name} (#${userB.id})</h3>
                <div class="score-display">${finalResult.total_score}%</div>
                <span class="quality-badge-large" style="background: ${qualityColor}">
                    ${finalResult.match_quality} Match
                </span>
                ${finalResult.is_mutual_swap ? '<div class="mutual-badge"><i class="fas fa-exchange-alt"></i> Perfect Mutual Swap</div>' : ''}
            </div>
            
            <div class="score-breakdown">
                <div class="score-item">
                    <div class="score-label">Location</div>
                    <div class="score-value">${finalResult.location_score}/50</div>
                    <div class="progress-bar">
                        <div class="progress-fill location" style="width: ${(finalResult.location_score/50)*100}%"></div>
                    </div>
                </div>
                <div class="score-item">
                    <div class="score-label">Phase</div>
                    <div class="score-value">${finalResult.phase_score}/20</div>
                    <div class="progress-bar">
                        <div class="progress-fill phase" style="width: ${(finalResult.phase_score/20)*100}%"></div>
                    </div>
                </div>
                <div class="score-item">
                    <div class="score-label">Grade</div>
                    <div class="score-value">${finalResult.grade_score}/15</div>
                    <div class="progress-bar">
                        <div class="progress-fill grade" style="width: ${(finalResult.grade_score/15)*100}%"></div>
                    </div>
                </div>
                <div class="score-item">
                    <div class="score-label">Subject</div>
                    <div class="score-value">${finalResult.subject_score}/15</div>
                    <div class="progress-bar">
                        <div class="progress-fill subject" style="width: ${(finalResult.subject_score/15)*100}%"></div>
                    </div>
                </div>
            </div>
            
            <div class="explanation">
                <h5><i class="fas fa-info-circle"></i> Detailed Score Breakdown</h5>
                <ul>
                    <li><strong>Role Check:</strong> ${scoring.step_1_role_check.note}</li>
                    <li><strong>Location (${finalResult.location_score}/50):</strong> ${scoring.step_2_location.explanation}</li>
                    <li><strong>Phase (${finalResult.phase_score}/20):</strong> ${scoring.step_3_phase.explanation} (${userA.phase || 'N/A'} vs ${userB.phase || 'N/A'})</li>
                    <li><strong>Grade (${finalResult.grade_score}/15):</strong> ${scoring.step_4_grades.explanation} - Common: ${scoring.step_4_grades.common_grades.join(', ') || 'None'}</li>
                    <li><strong>Subject (${finalResult.subject_score}/15):</strong> ${scoring.step_5_subjects.explanation} - Common: ${scoring.step_5_subjects.common_subjects.slice(0, 5).join(', ') || 'None'}${scoring.step_5_subjects.common_subjects.length > 5 ? '...' : ''}</li>
                </ul>
            </div>
            
            ${debug.comparison ? `
            <div style="margin-top: 1.5rem; padding: 1rem; background: ${debug.comparison.needs_update ? '#fef3c7' : '#d1fae5'}; border-radius: 8px;">
                <strong>Database Comparison:</strong> 
                Current DB score: ${debug.comparison.db_score} | 
                New calculated: ${debug.comparison.calculated_score} | 
                ${debug.comparison.needs_update ? '<span style="color: #92400e;">NEEDS UPDATE</span>' : '<span style="color: #065f46;">UP TO DATE</span>'}
            </div>
            ` : ''}
        </div>
    `;
    
    document.getElementById('resultsSection').style.display = 'block';
    document.getElementById('resultsSection').scrollIntoView({ behavior: 'smooth' });
}

async function calculateMatches() {
    if (selectedUsers.size < 2) {
        alert('Please select at least 2 users');
        return;
    }
    
    const selectedIds = Array.from(selectedUsers);
    document.getElementById('calculateBtn').disabled = true;
    document.getElementById('calculateBtn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Calculating...';
    
    try {
        const response = await fetch('/api/admin/tools/calculate-test-matches.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_ids: selectedIds })
        });
        
        const data = await response.json();
        
        if (data.success) {
            displayResults(data.matches, data.formula);
        } else {
            alert('Error: ' + data.message);
        }
    } catch (error) {
        alert('Failed to calculate matches: ' + error.message);
    } finally {
        document.getElementById('calculateBtn').disabled = false;
        document.getElementById('calculateBtn').innerHTML = '<i class="fas fa-calculator"></i> Calculate Matches';
    }
}

function displayResults(matches, formula) {
    const resultsGrid = document.getElementById('resultsGrid');
    resultsGrid.innerHTML = '';
    
    if (matches.length === 0) {
        resultsGrid.innerHTML = '<div class="alert alert-error">No matches found between selected users.</div>';
        document.getElementById('resultsSection').style.display = 'block';
        return;
    }
    
    matches.forEach(match => {
        const card = createMatchCard(match, formula);
        resultsGrid.appendChild(card);
    });
    
    document.getElementById('resultsSection').style.display = 'block';
    document.getElementById('resultsSection').scrollIntoView({ behavior: 'smooth' });
}

function createMatchCard(match, formula) {
    const div = document.createElement('div');
    div.className = 'match-result-card' + (match.disqualified ? ' disqualified' : '');
    
    if (match.disqualified) {
        div.innerHTML = `
            <div class="match-result-header">
                <h3>${match.user_a_name} ⟷ ${match.user_b_name}</h3>
                <div class="score-display" style="color: #e11d48;">0%</div>
                <span class="quality-badge-large" style="background: #e11d48;">
                    DISQUALIFIED
                </span>
                <p style="margin-top: 1rem; color: #991b1b; font-weight: 600;">
                    ${match.disqualified_reason}
                </p>
            </div>
        `;
        return div;
    }
    
    const qualityColor = match.total_score >= 85 ? '#10b981' :
                        match.total_score >= 70 ? '#3b82f6' :
                        match.total_score >= 55 ? '#f59e0b' : '#ef4444';
    
    const qualityLabel = match.total_score >= 85 ? 'Perfect Match' :
                        match.total_score >= 70 ? 'Excellent Match' :
                        match.total_score >= 55 ? 'Good Match' : 'Fair Match';
    
    div.innerHTML = `
        <div class="match-result-header">
            <h3>${match.user_a_name} ⟷ ${match.user_b_name}</h3>
            <div class="score-display">${match.total_score}%</div>
            <span class="quality-badge-large" style="background: ${qualityColor}">
                ${qualityLabel}
            </span>
            ${match.is_mutual ? '<div class="mutual-badge"><i class="fas fa-exchange-alt"></i> Perfect Mutual Swap</div>' : ''}
        </div>
        
        <div class="score-breakdown">
            <div class="score-item">
                <div class="score-label">Location</div>
                <div class="score-value">${match.location_score}/${formula.location_max}</div>
                <div class="progress-bar">
                    <div class="progress-fill location" style="width: ${(match.location_score/formula.location_max)*100}%"></div>
                </div>
            </div>
            <div class="score-item">
                <div class="score-label">Phase</div>
                <div class="score-value">${match.phase_score}/${formula.phase_max}</div>
                <div class="progress-bar">
                    <div class="progress-fill phase" style="width: ${(match.phase_score/formula.phase_max)*100}%"></div>
                </div>
            </div>
            <div class="score-item">
                <div class="score-label">Grade</div>
                <div class="score-value">${match.grade_score}/${formula.grade_max}</div>
                <div class="progress-bar">
                    <div class="progress-fill grade" style="width: ${(match.grade_score/formula.grade_max)*100}%"></div>
                </div>
            </div>
            <div class="score-item">
                <div class="score-label">Subject</div>
                <div class="score-value">${match.subject_score}/${formula.subject_max}</div>
                <div class="progress-bar">
                    <div class="progress-fill subject" style="width: ${(match.subject_score/formula.subject_max)*100}%"></div>
                </div>
            </div>
        </div>
        
        <div class="explanation">
            <h5><i class="fas fa-info-circle"></i> Score Breakdown</h5>
            <ul>
                <li><strong>Role Check:</strong> ${match.explanation.role}</li>
                <li><strong>Location (${match.location_score}):</strong> ${match.explanation.location}</li>
                <li><strong>Phase (${match.phase_score}):</strong> ${match.explanation.phase}</li>
                <li><strong>Grade (${match.grade_score}):</strong> ${match.explanation.grade}</li>
                <li><strong>Subject (${match.subject_score}):</strong> ${match.explanation.subject}</li>
            </ul>
        </div>
        
        <div style="text-align: center; margin-top: 2rem;">
            <button class="btn-save" onclick="saveMatch(${match.user_a_id}, ${match.user_b_id}, ${match.total_score})">
                <i class="fas fa-save"></i> Save This Match to Database
            </button>
        </div>
    `;
    
    return div;
}

async function saveMatch(userAId, userBId, score) {
    if (!confirm(`Save this match (score: ${score}) to the database?`)) {
        return;
    }
    
    try {
        const response = await fetch('/api/admin/tools/save-test-match.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_a_id: userAId, user_b_id: userBId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Match saved successfully!');
        } else {
            alert('Error saving match: ' + data.message);
        }
    } catch (error) {
        alert('Failed to save match: ' + error.message);
    }
}
</script>

<?php
$layout->renderFooter();
?>
