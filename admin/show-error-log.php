<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
requireAdminAccess();

$currentUser = getCurrentUser();
$layout = new AdminLayout($currentUser, 'System Error Log');
$layout->renderHeader();
?>

<div class="container mx-auto px-4 py-8">
    <div class="bg-white rounded-lg shadow-lg p-6">
        <h1 class="text-2xl font-bold mb-6">Match Calculation Error Log</h1>
        
        <div class="mb-6">
            <button onclick="loadErrorLog()" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                Load Error Details
            </button>
            <button onclick="testScript()" class="bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700 ml-4">
                Test Script Execution
            </button>
        </div>
        
        <div id="error-output" class="bg-gray-900 text-green-400 p-4 rounded font-mono text-sm overflow-auto max-h-96">
            Click "Load Error Details" to see the error log...
        </div>
        
        <div id="test-output" class="mt-6 bg-gray-100 p-4 rounded hidden">
            <h3 class="font-bold mb-2">Script Test Results:</h3>
            <pre id="test-results" class="whitespace-pre-wrap"></pre>
        </div>
    </div>
</div>

<script>
async function loadErrorLog() {
    const output = document.getElementById('error-output');
    output.textContent = 'Loading error log...';
    
    try {
        // Get the last 100 lines of PHP error log
        const response = await fetch('/api/admin/show-match-error.php?action=log');
        const data = await response.json();
        
        if (data.log) {
            output.textContent = data.log;
        } else {
            output.textContent = 'No error log found or unable to read it.';
        }
    } catch (error) {
        output.textContent = 'Error loading log: ' + error.message;
    }
}

async function testScript() {
    const outputDiv = document.getElementById('test-output');
    const results = document.getElementById('test-results');
    
    outputDiv.classList.remove('hidden');
    results.textContent = 'Testing script execution...';
    
    try {
        const response = await fetch('/api/admin/show-match-error.php');
        const data = await response.json();
        
        results.textContent = JSON.stringify(data, null, 2);
    } catch (error) {
        results.textContent = 'Error: ' + error.message;
    }
}
</script>

<?php
$layout->renderFooter();
?>
