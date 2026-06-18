<?php
/**
 * Phase Assignment Tool
 * Automatically organizes users into education phases based on grades they teach
 * Supports multi-phase teaching (e.g., Upper Primary + Junior Secondary)
 * Admin-only access with audit logging
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';

requireLogin();
$adminUser = requireAdminAccess();

global $pdo;

$pageTitle = "Phase Assignment Tool";
$currentPage = "phase-assignment";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - iTransfer Namibia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .header h1 {
            color: #2d3748;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .header p {
            color: #718096;
            font-size: 16px;
        }

        .info-box {
            background: #ebf8ff;
            border-left: 4px solid #3182ce;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .info-box h3 {
            color: #2c5282;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .info-box ul {
            color: #2d3748;
            margin-left: 20px;
        }

        .info-box li {
            margin: 5px 0;
        }

        .action-panel {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .action-panel h2 {
            color: #2d3748;
            margin-bottom: 20px;
            font-size: 22px;
        }

        .button-group {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(72, 187, 120, 0.4);
        }

        .btn-warning {
            background: linear-gradient(135deg, #ed8936 0%, #dd6b20 100%);
            color: white;
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(237, 137, 54, 0.4);
        }

        .results-panel {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            display: none;
        }

        .results-panel.active {
            display: block;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }

        .stat-card h3 {
            font-size: 32px;
            margin-bottom: 5px;
        }

        .stat-card p {
            font-size: 14px;
            opacity: 0.9;
        }

        .user-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .user-table th {
            background: #f7fafc;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #2d3748;
            border-bottom: 2px solid #e2e8f0;
        }

        .user-table td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            color: #4a5568;
        }

        .user-table tr:hover {
            background: #f7fafc;
        }

        .phase-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            margin: 2px;
        }

        .phase-junior-primary {
            background: #fef5e7;
            color: #d68910;
        }

        .phase-upper-primary {
            background: #e8f8f5;
            color: #1abc9c;
        }

        .phase-junior-secondary {
            background: #ebf5fb;
            color: #3498db;
        }

        .phase-senior-secondary {
            background: #f4ecf7;
            color: #8e44ad;
        }

        .grade-list {
            color: #718096;
            font-size: 13px;
        }

        .loading {
            display: none;
            text-align: center;
            padding: 40px;
        }

        .loading.active {
            display: block;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }

        .alert.active {
            display: block;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-graduation-cap"></i> Phase Assignment Tool</h1>
            <p>Automatically organize users into education phases based on grades they teach</p>
        </div>

        <div class="info-box">
            <h3><i class="fas fa-info-circle"></i> Phase Assignment Rules</h3>
            <ul>
                <li><strong>Grades 1-3</strong> → Junior Primary</li>
                <li><strong>Grades 4-7</strong> → Upper Primary</li>
                <li><strong>Grades 8-9</strong> → Junior Secondary</li>
                <li><strong>Grades 10-12</strong> → Senior Secondary</li>
                <li><strong>Multi-phase teaching</strong> is supported (e.g., teaching grades 4 & 8 = Upper Primary + Junior Secondary)</li>
            </ul>
        </div>

        <div class="action-panel">
            <h2>Actions</h2>
            <div class="button-group">
                <button class="btn btn-primary" onclick="runAnalysis()">
                    <i class="fas fa-search"></i> Analyze Current Data
                </button>
                <button class="btn btn-warning" onclick="previewAssignment()">
                    <i class="fas fa-eye"></i> Preview Phase Assignment
                </button>
                <button class="btn btn-success" onclick="confirmAssignment()" id="assignBtn" disabled>
                    <i class="fas fa-check-circle"></i> Confirm & Assign Phases
                </button>
            </div>
        </div>

        <div class="alert" id="alertBox"></div>

        <div class="loading" id="loadingBox">
            <div class="spinner"></div>
            <p>Processing...</p>
        </div>

        <div class="results-panel" id="resultsPanel">
            <h2>Analysis Results</h2>
            <div class="stats-grid" id="statsGrid"></div>
            <div id="userTableContainer"></div>
        </div>
    </div>

    <script>
        let previewData = null;

        function showAlert(message, type = 'success') {
            const alertBox = document.getElementById('alertBox');
            alertBox.className = `alert alert-${type} active`;
            alertBox.textContent = message;
            setTimeout(() => alertBox.classList.remove('active'), 5000);
        }

        function showLoading(show = true) {
            document.getElementById('loadingBox').classList.toggle('active', show);
        }

        async function runAnalysis() {
            showLoading(true);
            try {
                const response = await fetch('/api/admin/phase-assignment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'analyze' })
                });

                const data = await response.json();
                if (data.success) {
                    displayAnalysis(data.data);
                    document.getElementById('assignBtn').disabled = false;
                } else {
                    showAlert(data.message || 'Analysis failed', 'error');
                }
            } catch (error) {
                showAlert('Network error: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        async function previewAssignment() {
            showLoading(true);
            try {
                const response = await fetch('/api/admin/phase-assignment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'preview' })
                });

                const data = await response.json();
                if (data.success) {
                    previewData = data.data;
                    displayPreview(data.data);
                    document.getElementById('assignBtn').disabled = false;
                    showAlert('Preview generated successfully. Review and click "Confirm & Assign Phases" to apply.', 'success');
                } else {
                    showAlert(data.message || 'Preview failed', 'error');
                }
            } catch (error) {
                showAlert('Network error: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        async function confirmAssignment() {
            if (!confirm('Are you sure you want to assign phases to all users? This will update the database.')) {
                return;
            }

            showLoading(true);
            try {
                const response = await fetch('/api/admin/phase-assignment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'assign' })
                });

                const data = await response.json();
                if (data.success) {
                    showAlert(`Phase assignment completed! ${data.data.totalAssigned} users assigned to phases.`, 'success');
                    displayAssignmentResults(data.data);
                } else {
                    showAlert(data.message || 'Assignment failed', 'error');
                }
            } catch (error) {
                showAlert('Network error: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        function displayAnalysis(data) {
            const statsHTML = `
                <div class="stat-card">
                    <h3>${data.totalUsers}</h3>
                    <p>Total Users</p>
                </div>
                <div class="stat-card">
                    <h3>${data.usersWithGrades}</h3>
                    <p>Have Grade Data</p>
                </div>
                <div class="stat-card">
                    <h3>${data.missingGrades}</h3>
                    <p>Missing Grades</p>
                </div>
                <div class="stat-card">
                    <h3>${data.multiPhaseUsers}</h3>
                    <p>Multi-Phase Teachers</p>
                </div>
            `;
            document.getElementById('statsGrid').innerHTML = statsHTML;
            document.getElementById('resultsPanel').classList.add('active');
        }

        function displayPreview(data) {
            const statsHTML = `
                <div class="stat-card">
                    <h3>${data.users.length}</h3>
                    <p>Users to Process</p>
                </div>
                <div class="stat-card">
                    <h3>${data.singlePhaseCount}</h3>
                    <p>Single Phase</p>
                </div>
                <div class="stat-card">
                    <h3>${data.multiPhaseCount}</h3>
                    <p>Multi-Phase</p>
                </div>
                <div class="stat-card">
                    <h3>${data.missingGradesCount}</h3>
                    <p>Missing Grades</p>
                </div>
            `;

            let tableHTML = `
                <table class="user-table">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Grades Taught</th>
                            <th>Calculated Phases</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.users.forEach(user => {
                const phaseBadges = user.phases.map(phase => {
                    const className = phase.replace(/\s+/g, '-').toLowerCase();
                    return `<span class="phase-badge phase-${className}">${phase}</span>`;
                }).join('');

                tableHTML += `
                    <tr>
                        <td>${user.id}</td>
                        <td>${user.name}</td>
                        <td>${user.role}</td>
                        <td class="grade-list">${user.grades.join(', ') || '<em>No grades</em>'}</td>
                        <td>${phaseBadges || '<em>No phases</em>'}</td>
                    </tr>
                `;
            });

            tableHTML += `</tbody></table>`;

            document.getElementById('statsGrid').innerHTML = statsHTML;
            document.getElementById('userTableContainer').innerHTML = tableHTML;
            document.getElementById('resultsPanel').classList.add('active');
        }

        function displayAssignmentResults(data) {
            const statsHTML = `
                <div class="stat-card">
                    <h3>${data.totalAssigned}</h3>
                    <p>Users Assigned</p>
                </div>
                <div class="stat-card">
                    <h3>${data.phasesCreated}</h3>
                    <p>Phase Records Created</p>
                </div>
                <div class="stat-card">
                    <h3>${data.multiPhaseUsers}</h3>
                    <p>Multi-Phase Teachers</p>
                </div>
                <div class="stat-card">
                    <h3>${data.skipped}</h3>
                    <p>Skipped (No Grades)</p>
                </div>
            `;
            document.getElementById('statsGrid').innerHTML = statsHTML;
            document.getElementById('resultsPanel').classList.add('active');
        }
    </script>
</body>
</html>
