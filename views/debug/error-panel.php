<?php if (!isset($report)) return; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error Tracker - Debug Panel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
        }
        .debug-container {
            max-width: 1400px;
            margin: 0 auto;
        }
        .debug-header {
            background: white;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        .debug-header h1 {
            font-size: 28px;
            color: #1e293b;
            margin-bottom: 10px;
        }
        .debug-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        .stat-card.error { background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%); }
        .stat-card.warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }
        .stat-card.success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .stat-card.info { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
        .stat-label {
            font-size: 12px;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }
        .stat-value {
            font-size: 32px;
            font-weight: bold;
        }
        .section {
            background: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        .section-title {
            font-size: 20px;
            font-weight: bold;
            color: #1e293b;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
        .error-item {
            background: #fef2f2;
            border-left: 4px solid #dc2626;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 8px;
        }
        .warning-item {
            background: #fffbeb;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 8px;
        }
        .notice-item {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 8px;
        }
        .error-type {
            font-weight: bold;
            color: #dc2626;
            font-size: 14px;
            margin-bottom: 5px;
        }
        .error-message {
            color: #374151;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .error-location {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            color: #6b7280;
            background: white;
            padding: 8px;
            border-radius: 4px;
            margin-top: 8px;
        }
        .backtrace {
            margin-top: 10px;
            font-family: 'Courier New', monospace;
            font-size: 11px;
            background: #f9fafb;
            padding: 10px;
            border-radius: 4px;
            max-height: 200px;
            overflow-y: auto;
        }
        .query-item {
            background: #f9fafb;
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
        }
        .query-text {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            color: #374151;
            word-break: break-all;
        }
        .query-time {
            display: inline-block;
            background: #10b981;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            margin-top: 5px;
        }
        .query-time.slow {
            background: #dc2626;
        }
        .no-issues {
            text-align: center;
            padding: 40px;
            color: #10b981;
            font-size: 18px;
        }
        .toggle-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            margin-top: 10px;
        }
        .toggle-btn:hover {
            background: #5568d3;
        }
        .hidden { display: none; }
    </style>
</head>
<body>
    <div class="debug-container">
        <div class="debug-header">
            <h1>🔍 Error Tracker - Advanced Debug Panel</h1>
            <p style="color: #64748b; margin-top: 5px;">Real-time application monitoring and error tracking</p>
            
            <div class="debug-stats">
                <div class="stat-card error">
                    <div class="stat-label">Errors</div>
                    <div class="stat-value"><?= $report['total_errors'] ?></div>
                </div>
                <div class="stat-card warning">
                    <div class="stat-label">Warnings</div>
                    <div class="stat-value"><?= $report['total_warnings'] ?></div>
                </div>
                <div class="stat-card info">
                    <div class="stat-label">Notices</div>
                    <div class="stat-value"><?= $report['total_notices'] ?></div>
                </div>
                <div class="stat-card success">
                    <div class="stat-label">Queries</div>
                    <div class="stat-value"><?= $report['total_queries'] ?></div>
                </div>
                <div class="stat-card info">
                    <div class="stat-label">Exec Time</div>
                    <div class="stat-value"><?= number_format($report['execution_time'], 3) ?>s</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Memory Used</div>
                    <div class="stat-value"><?= round($report['memory_used'] / 1024 / 1024, 2) ?>MB</div>
                </div>
            </div>
        </div>
        
        <?php if (!empty($report['errors'])): ?>
        <div class="section">
            <div class="section-title">❌ Critical Errors (<?= count($report['errors']) ?>)</div>
            <?php foreach ($report['errors'] as $error): ?>
                <div class="error-item">
                    <div class="error-type"><?= htmlspecialchars($error['type']) ?></div>
                    <div class="error-message"><?= htmlspecialchars($error['message']) ?></div>
                    <div class="error-location">
                        📁 <?= htmlspecialchars($error['file']) ?><br>
                        📍 Line <?= $error['line'] ?><br>
                        🕐 <?= $error['timestamp'] ?>
                    </div>
                    <?php if (!empty($error['backtrace'])): ?>
                        <button class="toggle-btn" onclick="this.nextElementSibling.classList.toggle('hidden')">
                            Show Stack Trace
                        </button>
                        <div class="backtrace hidden">
                            <?php foreach ($error['backtrace'] as $i => $trace): ?>
                                #<?= $i ?> <?= htmlspecialchars($trace['file'] ?? 'unknown') ?>(<?= $trace['line'] ?? 0 ?>): <?= htmlspecialchars($trace['function'] ?? 'unknown') ?>()<br>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($report['warnings'])): ?>
        <div class="section">
            <div class="section-title">⚠️ Warnings (<?= count($report['warnings']) ?>)</div>
            <?php foreach ($report['warnings'] as $warning): ?>
                <div class="warning-item">
                    <div class="error-type" style="color: #f59e0b;"><?= htmlspecialchars($warning['type']) ?></div>
                    <div class="error-message"><?= htmlspecialchars($warning['message']) ?></div>
                    <div class="error-location">
                        📁 <?= htmlspecialchars($warning['file']) ?> | Line <?= $warning['line'] ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($report['queries'])): ?>
        <div class="section">
            <div class="section-title">🗄️ Database Queries (<?= count($report['queries']) ?>)</div>
            <?php foreach ($report['queries'] as $query): ?>
                <div class="query-item">
                    <div class="query-text"><?= htmlspecialchars($query['query']) ?></div>
                    <span class="query-time <?= $query['execution_time'] > 0.1 ? 'slow' : '' ?>">
                        ⚡ <?= number_format($query['execution_time'] * 1000, 2) ?>ms
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <?php if (empty($report['errors']) && empty($report['warnings']) && empty($report['notices'])): ?>
        <div class="section">
            <div class="no-issues">✅ No errors detected! Your application is running smoothly.</div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
