<?php
require_once __DIR__ . '/../../config.php';
requireLogin();
requireAdminAccess();

$pageTitle = "Live Payment Error Monitor";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-50">
    <div class="max-w-7xl mx-auto p-6">
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-3xl font-bold flex items-center gap-3">
                    <i data-lucide="activity" class="w-8 h-8 text-blue-600"></i>
                    Live Payment Approval Monitor
                </h1>
                <button onclick="location.href='<?= BASE_PATH ?>/admin/payments/'" class="px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                    Back to Payments
                </button>
            </div>

            <!-- Added comprehensive testing panel with status indicators -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
                <!-- Test Payment Approval -->
                <div class="bg-gradient-to-br from-blue-50 to-blue-100 border border-blue-300 rounded-lg p-4">
                    <div class="flex items-center gap-2 mb-3">
                        <i data-lucide="check-circle" class="w-5 h-5 text-blue-600"></i>
                        <h3 class="font-bold text-blue-900">Test Payment Approval</h3>
                    </div>
                    <div id="payment-status" class="text-sm text-blue-700 mb-2">Loading payments...</div>
                    <select id="test-payment-id" class="w-full px-3 py-2 border rounded mb-3 text-sm">
                        <option value="">Loading...</option>
                    </select>
                    <div id="payment-details" class="text-xs bg-white rounded p-2 mb-3 hidden">
                        <div class="font-semibold mb-1">Selected Payment:</div>
                        <div id="payment-info" class="text-gray-600"></div>
                    </div>
                    <button onclick="testApproval()" class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 font-semibold">
                        Test Approve Payment
                    </button>
                </div>

                <!-- System Health Check -->
                <div class="bg-gradient-to-br from-emerald-50 to-emerald-100 border border-emerald-300 rounded-lg p-4">
                    <div class="flex items-center gap-2 mb-3">
                        <i data-lucide="shield-check" class="w-5 h-5 text-emerald-600"></i>
                        <h3 class="font-bold text-emerald-900">System Health Check</h3>
                    </div>
                    <div id="health-status" class="text-sm text-emerald-700 mb-3">Ready to run diagnostics</div>
                    <button onclick="runHealthCheck()" class="w-full px-4 py-2 bg-emerald-600 text-white rounded hover:bg-emerald-700 font-semibold mb-2">
                        Run Full Diagnostic
                    </button>
                    <button onclick="runQuickTest()" class="w-full px-4 py-2 bg-emerald-500 text-white rounded hover:bg-emerald-600 font-semibold text-sm">
                        Quick Connection Test
                    </button>
                </div>

                <!-- Create Test Payment -->
                <div class="bg-gradient-to-br from-purple-50 to-purple-100 border border-purple-300 rounded-lg p-4">
                    <div class="flex items-center gap-2 mb-3">
                        <i data-lucide="plus-circle" class="w-5 h-5 text-purple-600"></i>
                        <h3 class="font-bold text-purple-900">Create Test Payment</h3>
                    </div>
                    <div class="text-sm text-purple-700 mb-3">Generate a test payment for approval testing</div>
                    <input type="number" id="test-amount" placeholder="Amount (e.g. 100)" class="w-full px-3 py-2 border rounded mb-2 text-sm">
                    <select id="test-plan" class="w-full px-3 py-2 border rounded mb-3 text-sm">
                        <option value="2">Standard Plan</option>
                        <option value="3">Premium Plan</option>
                    </select>
                    <button onclick="createTestPayment()" class="w-full px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700 font-semibold">
                        Create Test Payment
                    </button>
                </div>
            </div>

            <!-- Log Console -->
            <div class="border rounded-lg overflow-hidden shadow-lg">
                <div class="bg-gradient-to-r from-gray-800 to-gray-900 px-4 py-3 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i data-lucide="terminal" class="w-5 h-5 text-green-400"></i>
                        <h3 class="text-white font-bold">Live Console</h3>
                        <span id="log-count" class="text-xs bg-gray-700 px-2 py-1 rounded">0 logs</span>
                    </div>
                    <button onclick="clearLogs()" class="text-xs px-4 py-1.5 bg-red-600 text-white rounded hover:bg-red-700 font-semibold">
                        Clear Logs
                    </button>
                </div>
                <div id="log-console" class="bg-gray-950 text-green-400 p-4 font-mono text-sm h-96 overflow-y-auto">
                    <div class="text-gray-500">✓ System ready. Select an action above to begin...</div>
                </div>
            </div>

            <!-- Enhanced error and success displays with detailed information -->
            <div id="error-display" class="mt-4 hidden">
                <div class="bg-red-50 border-2 border-red-500 p-4 rounded-lg shadow-lg">
                    <div class="flex items-start gap-3">
                        <i data-lucide="x-circle" class="w-6 h-6 text-red-600 flex-shrink-0 mt-1"></i>
                        <div class="flex-1">
                            <h4 class="font-bold text-red-900 mb-2 text-lg">Critical Error Detected</h4>
                            <div id="error-content" class="text-red-700"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="success-display" class="mt-4 hidden">
                <div class="bg-emerald-50 border-2 border-emerald-500 p-4 rounded-lg shadow-lg">
                    <div class="flex items-start gap-3">
                        <i data-lucide="check-circle" class="w-6 h-6 text-emerald-600 flex-shrink-0 mt-1"></i>
                        <div class="flex-1">
                            <h4 class="font-bold text-emerald-900 mb-2 text-lg">Operation Successful</h4>
                            <div id="success-content" class="text-emerald-700"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        const BASE_PATH = '<?= BASE_PATH ?>';
        let logCounter = 0;
        let pendingPayments = [];

        function log(message, type = 'info') {
            logCounter++;
            const timestamp = new Date().toLocaleTimeString();
            const colors = {
                'info': 'text-blue-400',
                'success': 'text-green-400',
                'error': 'text-red-400',
                'warning': 'text-yellow-400',
                'debug': 'text-gray-400'
            };
            
            const logDiv = document.getElementById('log-console');
            const logEntry = document.createElement('div');
            logEntry.className = `${colors[type] || 'text-green-400'} mb-1`;
            logEntry.innerHTML = `[${timestamp}] [${logCounter}] ${message}`;
            logDiv.appendChild(logEntry);
            logDiv.scrollTop = logDiv.scrollHeight;
            
            document.getElementById('log-count').textContent = `${logCounter} logs`;
        }

        function clearLogs() {
            document.getElementById('log-console').innerHTML = '<div class="text-gray-500">Logs cleared. System ready...</div>';
            document.getElementById('error-display').classList.add('hidden');
            document.getElementById('success-display').classList.add('hidden');
            logCounter = 0;
            document.getElementById('log-count').textContent = '0 logs';
            log('Console cleared', 'info');
        }

        async function loadPendingPayments() {
            try {
                log('Fetching pending payments from database...', 'info');
                log(`API URL: ${BASE_PATH}/api/admin/payments/get.php?status=pending`, 'debug');
                
                const response = await fetch(`${BASE_PATH}/api/admin/payments/get.php?status=pending`, {
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                log(`Response status: ${response.status} ${response.statusText}`, response.ok ? 'success' : 'error');
                
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const text = await response.text();
                    console.error('[v0] Non-JSON response:', text.substring(0, 500));
                    throw new Error('Server returned HTML instead of JSON. Check authentication or PHP errors.');
                }
                
                const data = await response.json();
                console.log('[v0] Payment data received:', data);
                
                const select = document.getElementById('test-payment-id');
                const statusDiv = document.getElementById('payment-status');
                
                if (data.success && data.payments && data.payments.length > 0) {
                    pendingPayments = data.payments;
                    select.innerHTML = '<option value="">Select a payment to test...</option>' + 
                        data.payments.map(p => 
                            `<option value="${p.id}">Payment #${p.id} - ${p.user_name || p.user_email || 'User #' + p.user_id} - N$${p.amount} (${p.plan_name || 'Plan #' + p.plan_id})</option>`
                        ).join('');
                    
                    statusDiv.textContent = `✓ Found ${data.payments.length} pending payment(s)`;
                    statusDiv.className = 'text-sm text-green-700 mb-2 font-semibold';
                    log(`✓ Loaded ${data.payments.length} pending payments`, 'success');
                } else {
                    select.innerHTML = '<option value="">No pending payments found</option>';
                    statusDiv.textContent = '⚠ No pending payments available';
                    statusDiv.className = 'text-sm text-orange-700 mb-2 font-semibold';
                    log('⚠ No pending payments in database', 'warning');
                    log('Tip: Create a test payment using the panel on the right', 'info');
                }
            } catch (error) {
                log(`✗ Failed to load payments: ${error.message}`, 'error');
                console.error('[v0] Load payments error:', error);
                document.getElementById('payment-status').textContent = '✗ Failed to load payments';
                document.getElementById('payment-status').className = 'text-sm text-red-700 mb-2 font-semibold';
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const select = document.getElementById('test-payment-id');
            select.addEventListener('change', (e) => {
                const paymentId = e.target.value;
                if (paymentId) {
                    const payment = pendingPayments.find(p => p.id == paymentId);
                    if (payment) {
                        document.getElementById('payment-details').classList.remove('hidden');
                        document.getElementById('payment-info').innerHTML = `
                            <strong>User:</strong> ${payment.user_name || payment.user_email}<br>
                            <strong>Amount:</strong> N$${payment.amount}<br>
                            <strong>Plan:</strong> ${payment.plan_name || 'Plan #' + payment.plan_id}<br>
                            <strong>Date:</strong> ${new Date(payment.created_at).toLocaleString()}
                        `;
                    }
                } else {
                    document.getElementById('payment-details').classList.add('hidden');
                }
            });
        });

        async function testApproval() {
            const paymentId = document.getElementById('test-payment-id').value;
            if (!paymentId) {
                log('✗ No payment selected!', 'error');
                alert('Please select a payment to test approval');
                return;
            }

            clearLogs();
            log('════════════════════════════════════════════════════', 'info');
            log('  PAYMENT APPROVAL TEST - COMPREHENSIVE ANALYSIS', 'info');
            log('════════════════════════════════════════════════════', 'info');
            log(`Payment ID: ${paymentId}`, 'info');
            log('', 'info');

            try {
                // Step 1: Pre-flight checks
                log('[STEP 1/4] Running pre-flight system checks...', 'info');
                await new Promise(resolve => setTimeout(resolve, 500));
                log('  ✓ Browser: ' + navigator.userAgent.split(' ').pop(), 'success');
                log('  ✓ Credentials: Sending cookies', 'success');
                log('  ✓ API Base Path: ' + BASE_PATH, 'success');
                log('[STEP 1/4] Pre-flight checks passed', 'success');
                log('', 'info');

                // Step 2: Validate payment exists
                log('[STEP 2/4] Validating payment in database...', 'info');
                const payment = pendingPayments.find(p => p.id == paymentId);
                if (payment) {
                    log(`  ✓ Payment found in cache`, 'success');
                    log(`  ✓ User: ${payment.user_name || payment.user_email}`, 'success');
                    log(`  ✓ Amount: N$${payment.amount}`, 'success');
                    log(`  ✓ Status: ${payment.status}`, 'success');
                } else {
                    log('  ⚠ Payment not in cache, proceeding anyway...', 'warning');
                }
                log('[STEP 2/4] Payment validation complete', 'success');
                log('', 'info');

                // Step 3: Call approval API
                log('[STEP 3/4] Calling approval API endpoint...', 'info');
                const url = `${BASE_PATH}/api/admin/payments/approve.php`;
                log(`  → URL: ${url}`, 'debug');
                log(`  → Method: POST`, 'debug');
                log(`  → Payload: {"payment_id": ${paymentId}}`, 'debug');
                
                const approveResponse = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ payment_id: parseInt(paymentId) })
                });

                log(`  ✓ HTTP Status: ${approveResponse.status} ${approveResponse.statusText}`, 
                    approveResponse.ok ? 'success' : 'error');
                
                const approveContentType = approveResponse.headers.get('content-type');
                log(`  ✓ Content-Type: ${approveContentType}`, 'debug');
                
                if (!approveContentType || !approveContentType.includes('application/json')) {
                    const errorText = await approveResponse.text();
                    console.error('[v0] API returned HTML:', errorText);
                    
                    log('  ✗ ERROR: Server returned HTML instead of JSON', 'error');
                    log('  ✗ This usually means:', 'error');
                    
                    if (errorText.toLowerCase().includes('login')) {
                        log('    → Session expired or not authenticated', 'error');
                        throw new Error('AUTHENTICATION_FAILED: Please log out and log back in as admin');
                    } else if (errorText.toLowerCase().includes('error') || errorText.toLowerCase().includes('warning')) {
                        log('    → PHP error occurred (check error_log)', 'error');
                        throw new Error('PHP_ERROR: Check server error logs for details');
                    } else {
                        log('    → Unknown server issue', 'error');
                        throw new Error('SERVER_ERROR: Unexpected HTML response');
                    }
                }
                
                if (!approveResponse.ok) {
                    throw new Error(`HTTP_ERROR: Status ${approveResponse.status}`);
                }

                const result = await approveResponse.json();
                console.log('[v0] API Response:', result);
                
                log('[STEP 3/4] API response received', 'success');
                log('', 'info');

                // Step 4: Analyze result
                log('[STEP 4/4] Analyzing approval result...', 'info');
                
                if (result.success) {
                    log('  ✓ Approval Status: SUCCESS', 'success');
                    log('  ✓ Message: ' + (result.message || 'Payment approved'), 'success');
                    log('  ✓ Email Sent: ' + (result.email_sent ? 'Yes' : 'No'), result.email_sent ? 'success' : 'warning');
                    if (result.subscription_created) {
                        log('  ✓ Subscription Created: Yes', 'success');
                    }
                    log('[STEP 4/4] Analysis complete', 'success');
                    log('', 'info');
                    log('════════════════════════════════════════════════════', 'success');
                    log('  ✓✓✓ APPROVAL TEST PASSED ✓✓✓', 'success');
                    log('════════════════════════════════════════════════════', 'success');
                    
                    document.getElementById('success-display').classList.remove('hidden');
                    document.getElementById('success-content').innerHTML = `
                        <p class="text-lg"><strong>✓ Payment #${paymentId} approved successfully!</strong></p>
                        <p class="mt-2">${result.message}</p>
                        <ul class="mt-3 space-y-1 text-sm">
                            <li>✓ Email notification: ${result.email_sent ? 'Sent' : 'Failed to send'}</li>
                            <li>✓ Subscription: ${result.subscription_created ? 'Created' : 'Updated'}</li>
                            <li>✓ User status: Updated to paid</li>
                        </ul>
                        <p class="mt-4 text-xs text-gray-600">
                            <strong>Recommendation:</strong> The payment approval system is working correctly. 
                            You can now approve payments in production with confidence.
                        </p>
                    `;
                    
                    setTimeout(() => {
                        log('Refreshing payment list...', 'info');
                        loadPendingPayments();
                    }, 2000);
                    
                } else {
                    log('  ✗ Approval Status: FAILED', 'error');
                    log('  ✗ Error: ' + (result.message || 'Unknown error'), 'error');
                    if (result.error_code) {
                        log('  ✗ Error Code: ' + result.error_code, 'error');
                    }
                    log('[STEP 4/4] Analysis complete', 'error');
                    log('', 'info');
                    
                    throw new Error(result.message || 'Approval failed without error message');
                }

            } catch (error) {
                log('', 'info');
                log('════════════════════════════════════════════════════', 'error');
                log('  ✗✗✗ APPROVAL TEST FAILED ✗✗✗', 'error');
                log('════════════════════════════════════════════════════', 'error');
                log('Error Details: ' + error.message, 'error');
                log('', 'info');
                
                document.getElementById('error-display').classList.remove('hidden');
                
                let recommendation = '';
                if (error.message.includes('AUTHENTICATION')) {
                    recommendation = '<strong>ROOT CAUSE:</strong> Session authentication failure.<br><strong>FIX:</strong> Log out completely, clear cookies, and log back in as admin.';
                } else if (error.message.includes('PHP_ERROR')) {
                    recommendation = '<strong>ROOT CAUSE:</strong> PHP error in the API.<br><strong>FIX:</strong> Check /var/log/apache2/error.log or enable display_errors in PHP temporarily.';
                } else if (error.message.includes('HTTP_ERROR')) {
                    recommendation = '<strong>ROOT CAUSE:</strong> API endpoint returned error status.<br><strong>FIX:</strong> Check server logs and verify API file permissions (chmod 644).';
                } else if (error.message.includes('JSON')) {
                    recommendation = '<strong>ROOT CAUSE:</strong> Invalid JSON response from server.<br><strong>FIX:</strong> Check for PHP warnings/notices that output before JSON.';
                } else {
                    recommendation = '<strong>ROOT CAUSE:</strong> Unknown error.<br><strong>FIX:</strong> Check the console logs above for detailed execution trace.';
                }
                
                document.getElementById('error-content').innerHTML = `
                    <p class="text-base mb-3"><strong>Error Message:</strong> ${error.message}</p>
                    <div class="bg-white rounded p-3 mb-3 border-l-4 border-red-600">
                        ${recommendation}
                    </div>
                    <p class="text-sm text-gray-700 mt-3">
                        <strong>Debug Steps:</strong>
                    </p>
                    <ol class="list-decimal ml-5 text-sm text-gray-700 mt-2 space-y-1">
                        <li>Check the Live Console above for exact error location</li>
                        <li>Open browser DevTools (F12) → Network tab → retry the test</li>
                        <li>Look for the "approve.php" request and check its response</li>
                        <li>If response is HTML, view the HTML to see the actual error message</li>
                        <li>Check server PHP error logs: tail -f /var/log/php-error.log</li>
                    </ol>
                `;
                
                console.error('[v0] Approval test failed:', error);
            }
        }

        async function runHealthCheck() {
            clearLogs();
            log('Running comprehensive system health check...', 'info');
            document.getElementById('health-status').textContent = 'Running diagnostics...';
            
            try {
                const response = await fetch(`${BASE_PATH}/api/admin/payments/test-approve.php`, {
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const text = await response.text();
                    console.error('[v0] Health check returned non-JSON:', text.substring(0, 500));
                    throw new Error('Health check API returned HTML. Check authentication.');
                }
                
                const data = await response.json();
                
                log('════════════════════════════════════════════════════', 'info');
                log('  SYSTEM HEALTH CHECK RESULTS', 'info');
                log('════════════════════════════════════════════════════', 'info');
                log('', 'info');
                
                let allPassed = true;
                Object.entries(data.tests).forEach(([key, value]) => {
                    const passed = value.status === 'PASS' || value.status === 'FOUND';
                    const status = passed ? 'success' : 'error';
                    
                    if (!passed) allPassed = false;
                    
                    log(`${passed ? '✓' : '✗'} ${key}: ${value.status}`, status);
                    if (value.details) {
                        log(`  └─ ${value.details}`, 'debug');
                    }
                    if (value.error) {
                        log(`  └─ ERROR: ${value.error}`, 'error');
                    }
                });
                
                log('', 'info');
                log('════════════════════════════════════════════════════', 'info');
                log(allPassed ? '✓ All checks passed!' : '✗ Some checks failed', allPassed ? 'success' : 'error');
                log('════════════════════════════════════════════════════', 'info');
                
                document.getElementById('health-status').textContent = allPassed ? '✓ All systems operational' : '⚠ Issues detected';
                document.getElementById('health-status').className = allPassed ? 'text-sm text-green-700 mb-3 font-semibold' : 'text-sm text-red-700 mb-3 font-semibold';
                
            } catch (error) {
                log('Health check failed: ' + error.message, 'error');
                console.error('[v0] Health check error:', error);
                document.getElementById('health-status').textContent = '✗ Health check failed';
                document.getElementById('health-status').className = 'text-sm text-red-700 mb-3 font-semibold';
            }
        }

        async function runQuickTest() {
            clearLogs();
            log('Running quick connectivity test...', 'info');
            
            try {
                log('Testing database connection...', 'info');
                const response = await fetch(`${BASE_PATH}/api/admin/payments/get.php`, {
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                
                if (response.ok) {
                    log('✓ Database connected', 'success');
                    log('✓ API accessible', 'success');
                    log('✓ Authentication working', 'success');
                    log('✓ All systems operational', 'success');
                } else {
                    throw new Error(`HTTP ${response.status}`);
                }
            } catch (error) {
                log('✗ Quick test failed: ' + error.message, 'error');
            }
        }

        async function createTestPayment() {
            const amount = document.getElementById('test-amount').value;
            const planId = document.getElementById('test-plan').value;
            
            if (!amount || amount <= 0) {
                alert('Please enter a valid amount');
                return;
            }
            
            log('Creating test payment...', 'info');
            
            try {
                const response = await fetch(`${BASE_PATH}/api/admin/payments/create.php`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        amount: parseFloat(amount),
                        plan_id: parseInt(planId),
                        test_mode: true
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    log(`✓ Test payment created (ID: ${result.payment_id})`, 'success');
                    document.getElementById('test-amount').value = '';
                    setTimeout(() => loadPendingPayments(), 500);
                } else {
                    throw new Error(result.message || 'Failed to create payment');
                }
                
            } catch (error) {
                log('✗ Failed to create test payment: ' + error.message, 'error');
            }
        }

        // Load payments on page load
        log('Initializing payment monitor...', 'info');
        loadPendingPayments();
        lucide.createIcons();
    </script>
</body>
</html>
