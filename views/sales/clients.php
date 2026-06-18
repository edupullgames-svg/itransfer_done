<?php
/**
 * Sales Admin Clients Management Page
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Ensure sales admin access
if (!Auth::check() || !in_array(Auth::user()['role'], ['sales_admin', 'admin', 'super_admin'])) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

// Fetch clients (advertisers)
try {
    $stmt = $pdo->query("
        SELECT DISTINCT 
            a.company_name,
            a.contact_email,
            a.contact_phone,
            COUNT(a.id) as total_campaigns,
            SUM(a.price) as total_spent,
            SUM(a.impressions) as total_impressions,
            SUM(a.clicks) as total_clicks,
            MAX(a.created_at) as last_campaign,
            MIN(a.created_at) as first_campaign
        FROM adverts a
        GROUP BY a.contact_email, a.company_name
        ORDER BY total_spent DESC
    ");
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $clients = [];
}

$pageTitle = "Clients Management";
ob_start();
?>

<div class="mb-8">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Clients</h1>
            <p class="text-slate-500">Manage advertising clients and their campaigns</p>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="exportClients()" class="flex items-center gap-2 px-4 py-2 border border-slate-200 text-slate-700 rounded-lg hover:bg-slate-50 transition-colors text-sm font-medium">
                <i data-lucide="download" class="w-4 h-4"></i>
                Export CSV
            </button>
            <button onclick="openAddClientModal()" class="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Add Client
            </button>
        </div>
    </div>
</div>

<!-- Stats Overview -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100">
        <div class="flex items-center gap-3">
            <div class="bg-blue-100 p-2.5 rounded-lg">
                <i data-lucide="users" class="w-5 h-5 text-blue-600"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-900"><?= count($clients) ?></p>
                <p class="text-sm text-slate-500">Total Clients</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-100 p-2.5 rounded-lg">
                <i data-lucide="dollar-sign" class="w-5 h-5 text-emerald-600"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-900">N$<?= number_format(array_sum(array_column($clients, 'total_spent')), 0) ?></p>
                <p class="text-sm text-slate-500">Total Revenue</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100">
        <div class="flex items-center gap-3">
            <div class="bg-purple-100 p-2.5 rounded-lg">
                <i data-lucide="megaphone" class="w-5 h-5 text-purple-600"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-900"><?= number_format(array_sum(array_column($clients, 'total_campaigns'))) ?></p>
                <p class="text-sm text-slate-500">Total Campaigns</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100">
        <div class="flex items-center gap-3">
            <div class="bg-amber-100 p-2.5 rounded-lg">
                <i data-lucide="eye" class="w-5 h-5 text-amber-600"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-900"><?= number_format(array_sum(array_column($clients, 'total_impressions'))) ?></p>
                <p class="text-sm text-slate-500">Total Impressions</p>
            </div>
        </div>
    </div>
</div>

<!-- Clients Table -->
<div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
        <h2 class="font-bold text-slate-900">All Clients</h2>
        <div class="relative">
            <input type="text" id="searchClients" placeholder="Search clients..." 
                   class="pl-10 pr-4 py-2 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none w-64">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">
                <tr>
                    <th class="px-6 py-3">Company</th>
                    <th class="px-6 py-3">Contact</th>
                    <th class="px-6 py-3">Campaigns</th>
                    <th class="px-6 py-3">Total Spent</th>
                    <th class="px-6 py-3">Performance</th>
                    <th class="px-6 py-3">Last Campaign</th>
                    <th class="px-6 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100" id="clientsTable">
                <?php if (!empty($clients)): foreach ($clients as $client): ?>
                <tr class="hover:bg-slate-50 client-row" data-search="<?= strtolower($client['company_name'] . ' ' . $client['contact_email']) ?>">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white font-bold text-sm">
                                <?= strtoupper(substr($client['company_name'], 0, 2)) ?>
                            </div>
                            <div>
                                <p class="font-semibold text-slate-900"><?= htmlspecialchars($client['company_name']) ?></p>
                                <p class="text-xs text-slate-500">Since <?= date('M Y', strtotime($client['first_campaign'])) ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <p class="text-sm text-slate-900"><?= htmlspecialchars($client['contact_email']) ?></p>
                        <?php if ($client['contact_phone']): ?>
                        <p class="text-xs text-slate-500"><?= htmlspecialchars($client['contact_phone']) ?></p>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                            <?= $client['total_campaigns'] ?> campaigns
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="font-bold text-slate-900">N$<?= number_format($client['total_spent'], 0) ?></span>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3 text-sm">
                            <span class="flex items-center gap-1 text-slate-600" title="Impressions">
                                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                <?= number_format($client['total_impressions']) ?>
                            </span>
                            <span class="flex items-center gap-1 text-slate-600" title="Clicks">
                                <i data-lucide="mouse-pointer" class="w-3.5 h-3.5"></i>
                                <?= number_format($client['total_clicks']) ?>
                            </span>
                            <?php 
                            $ctr = $client['total_impressions'] > 0 
                                ? round(($client['total_clicks'] / $client['total_impressions']) * 100, 2) 
                                : 0;
                            ?>
                            <span class="px-1.5 py-0.5 rounded text-xs font-medium <?= $ctr >= 2 ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600' ?>" title="CTR">
                                <?= $ctr ?>%
                            </span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-500">
                        <?= date('M j, Y', strtotime($client['last_campaign'])) ?>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-2">
                            <button onclick="sendQuoteToClient('<?= htmlspecialchars($client['company_name']) ?>', '<?= htmlspecialchars($client['contact_email']) ?>')" 
                                    class="text-blue-600 hover:text-blue-800 p-1.5 rounded-lg hover:bg-blue-50 transition-colors" title="Send Quote">
                                <i data-lucide="send" class="w-4 h-4"></i>
                            </button>
                            <button onclick="viewClientHistory('<?= htmlspecialchars($client['contact_email']) ?>')" 
                                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition-colors" title="View History">
                                <i data-lucide="history" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                        <i data-lucide="users" class="w-12 h-12 mx-auto text-slate-300 mb-3"></i>
                        <p class="font-medium">No clients yet</p>
                        <p class="text-sm">Create your first advertising campaign to get started</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Client Modal -->
<div id="addClientModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-lg font-bold text-slate-900">Add New Client</h3>
            <button onclick="closeModal('addClientModal')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form action="<?= BASE_PATH ?>/api/sales/add_client.php" method="POST" class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Company Name *</label>
                <input type="text" name="company_name" required 
                       class="w-full rounded-lg border-slate-200 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Contact Email *</label>
                <input type="email" name="contact_email" required 
                       class="w-full rounded-lg border-slate-200 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Contact Phone</label>
                <input type="tel" name="contact_phone" 
                       class="w-full rounded-lg border-slate-200 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Notes</label>
                <textarea name="notes" rows="3" 
                          class="w-full rounded-lg border-slate-200 focus:ring-blue-500 focus:border-blue-500"></textarea>
            </div>
            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2.5 rounded-lg hover:bg-blue-700 transition-colors">
                Add Client
            </button>
        </form>
    </div>
</div>

<!-- Quote Modal -->
<div id="quoteModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-lg font-bold text-slate-900">Send Quote</h3>
            <button onclick="closeModal('quoteModal')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form action="<?= BASE_PATH ?>/api/sales/send_quote.php" method="POST" class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Client Name</label>
                <input type="text" name="name" id="quoteName" readonly 
                       class="w-full rounded-lg border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input type="email" name="email" id="quoteEmail" readonly 
                       class="w-full rounded-lg border-slate-200 bg-slate-50">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Duration</label>
                    <select name="duration" class="w-full rounded-lg border-slate-200">
                        <option value="7">1 Week</option>
                        <option value="14">2 Weeks</option>
                        <option value="30" selected>1 Month</option>
                        <option value="90">3 Months</option>
                        <option value="180">6 Months</option>
                        <option value="365">1 Year</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Placement</label>
                    <select name="placement" class="w-full rounded-lg border-slate-200">
                        <option value="dashboard_top">Dashboard Top</option>
                        <option value="sidebar_bottom">Sidebar</option>
                        <option value="feed_interstitial">Feed Inline</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2.5 rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center gap-2">
                <i data-lucide="send" class="w-4 h-4"></i>
                Send Quote
            </button>
        </form>
    </div>
</div>

<script>
// Search functionality
document.getElementById('searchClients').addEventListener('input', function(e) {
    const query = e.target.value.toLowerCase();
    document.querySelectorAll('.client-row').forEach(row => {
        const searchText = row.dataset.search;
        row.style.display = searchText.includes(query) ? '' : 'none';
    });
});

function openAddClientModal() {
    document.getElementById('addClientModal').classList.remove('hidden');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
}

function sendQuoteToClient(name, email) {
    document.getElementById('quoteName').value = name;
    document.getElementById('quoteEmail').value = email;
    document.getElementById('quoteModal').classList.remove('hidden');
}

function viewClientHistory(email) {
    window.location.href = '<?= BASE_PATH ?>/sales/adverts?client=' + encodeURIComponent(email);
}

function exportClients() {
    // Simple CSV export
    const rows = document.querySelectorAll('.client-row');
    let csv = 'Company,Email,Campaigns,Total Spent,Impressions,Clicks\n';
    
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        const company = cells[0].querySelector('.font-semibold').textContent;
        const email = cells[1].querySelector('.text-sm').textContent;
        const campaigns = cells[2].textContent.trim().replace(' campaigns', '');
        const spent = cells[3].textContent.trim().replace('N$', '').replace(',', '');
        const impressions = cells[4].querySelectorAll('span')[0].textContent.trim();
        const clicks = cells[4].querySelectorAll('span')[1].textContent.trim();
        
        csv += `"${company}","${email}",${campaigns},${spent},${impressions},${clicks}\n`;
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'clients_export_' + new Date().toISOString().split('T')[0] + '.csv';
    a.click();
}

// Initialize Lucide icons
lucide.createIcons();
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/sales.php';
?>
