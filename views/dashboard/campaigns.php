<?php 
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';

requireLogin();

$user = Auth::user();
$userId = $user['id'];
$plan = PlanHelper::getUserPlan($pdo, $userId);
$isPremium = ($plan === 'premium');

require_once __DIR__ . '/../partials/header.php'; 
?>

<!-- Enhanced campaigns page with better loading states and empty state -->
<div class="min-h-screen <?= $isPremium ? 'bg-gray-950' : 'bg-gray-50' ?> pb-20 lg:pb-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col lg:flex-row gap-8">
            
            <!-- Sidebar -->
            <div class="hidden lg:block w-64 shrink-0 sticky top-24 self-start">
                <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>
            </div>

            <!-- Main Content -->
            <div class="flex-1 min-w-0 w-full lg:pl-4">
                <!-- Header -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                    <div>
                        <h1 class="text-2xl font-bold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>">My Campaigns</h1>
                        <p class="<?= $isPremium ? 'text-gray-400' : 'text-gray-500' ?> text-sm mt-1">Manage your advertisement campaigns</p>
                    </div>
                    <a href="<?php echo BASE_PATH; ?>/dashboard/create-ad" 
                       class="inline-flex items-center px-5 py-3 border border-transparent text-sm font-bold rounded-xl shadow-lg text-white <?= $isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400' : 'bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500' ?> transition-all">
                        <i data-lucide="plus-circle" class="w-5 h-5 mr-2"></i>
                        New Campaign
                    </a>
                </div>

                <!-- Campaigns Grid -->
                <div id="campaignsList" class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <!-- Loading State -->
                    <div class="col-span-full text-center py-12">
                        <div class="inline-block animate-spin rounded-full h-10 w-10 border-4 <?= $isPremium ? 'border-amber-500' : 'border-blue-600' ?> border-t-transparent"></div>
                        <p class="mt-4 <?= $isPremium ? 'text-gray-400' : 'text-gray-500' ?>">Loading campaigns...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?php echo BASE_PATH; ?>';
const isPremium = <?= $isPremium ? 'true' : 'false' ?>;

document.addEventListener('DOMContentLoaded', loadCampaigns);

function loadCampaigns() {
    fetch(`${BASE_PATH}/api/campaigns/list.php`)
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('campaignsList');
            container.innerHTML = '';
            
            if (!data.success) {
                container.innerHTML = `
                    <div class="col-span-full text-center py-12 ${isPremium ? 'bg-gray-900' : 'bg-white'} rounded-2xl border ${isPremium ? 'border-gray-800' : 'border-gray-200'}">
                        <i data-lucide="alert-circle" class="w-12 h-12 mx-auto ${isPremium ? 'text-red-400' : 'text-red-500'} mb-3"></i>
                        <p class="${isPremium ? 'text-red-400' : 'text-red-500'}">${data.error || 'Failed to load campaigns'}</p>
                        <button onclick="loadCampaigns()" class="mt-4 px-4 py-2 ${isPremium ? 'bg-amber-500 text-black' : 'bg-blue-600 text-white'} rounded-xl font-bold">Retry</button>
                    </div>
                `;
                lucide.createIcons();
                return;
            }
            
            if (!data.campaigns || data.campaigns.length === 0) {
                container.innerHTML = `
                    <div class="col-span-full text-center py-16 ${isPremium ? 'bg-gray-900 border-gray-800' : 'bg-white border-gray-200'} rounded-2xl border">
                        <div class="w-20 h-20 ${isPremium ? 'bg-gray-800' : 'bg-gray-100'} rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="megaphone" class="w-10 h-10 ${isPremium ? 'text-gray-600' : 'text-gray-400'}"></i>
                        </div>
                        <h3 class="text-lg font-bold ${isPremium ? 'text-white' : 'text-gray-900'} mb-2">No Campaigns Yet</h3>
                        <p class="${isPremium ? 'text-gray-400' : 'text-gray-500'} mb-6 max-w-sm mx-auto">Get started by creating your first advertisement campaign to promote your services.</p>
                        <a href="${BASE_PATH}/dashboard/create-ad" class="inline-flex items-center px-6 py-3 ${isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-black' : 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white'} rounded-xl font-bold shadow-lg hover:shadow-xl transition-all">
                            <i data-lucide="plus" class="w-5 h-5 mr-2"></i>
                            Create Campaign
                        </a>
                    </div>
                `;
                lucide.createIcons();
                return;
            }
            
            data.campaigns.forEach(campaign => {
                const statusConfig = {
                    'active': { bg: isPremium ? 'bg-green-500/20' : 'bg-green-100', text: isPremium ? 'text-green-400' : 'text-green-700', label: 'Active' },
                    'pending_payment': { bg: isPremium ? 'bg-amber-500/20' : 'bg-amber-100', text: isPremium ? 'text-amber-400' : 'text-amber-700', label: 'Pending Payment' },
                    'expired': { bg: isPremium ? 'bg-red-500/20' : 'bg-red-100', text: isPremium ? 'text-red-400' : 'text-red-700', label: 'Expired' },
                    'paused': { bg: isPremium ? 'bg-gray-500/20' : 'bg-gray-100', text: isPremium ? 'text-gray-400' : 'text-gray-700', label: 'Paused' }
                };
                
                const status = statusConfig[campaign.status] || statusConfig['paused'];
                
                const card = document.createElement('div');
                card.className = `${isPremium ? 'bg-gray-900 border-gray-800 hover:border-amber-500/50' : 'bg-white border-gray-200 hover:border-blue-300'} overflow-hidden shadow-lg rounded-2xl border hover:shadow-xl transition-all duration-300 flex flex-col`;
                card.innerHTML = `
                    <div class="h-48 w-full relative ${isPremium ? 'bg-gray-800' : 'bg-gray-100'}">
                        <img src="${campaign.image_url || '/placeholder.svg?height=200&width=400'}" 
                             alt="${campaign.title}" 
                             class="w-full h-full object-cover"
                             onerror="this.src='/placeholder.svg?height=200&width=400'">
                        <span class="absolute top-3 right-3 px-3 py-1 text-xs font-bold rounded-full ${status.bg} ${status.text}">
                            ${status.label}
                        </span>
                    </div>
                    <div class="p-5 flex-1 flex flex-col">
                        <h3 class="text-lg font-bold ${isPremium ? 'text-white' : 'text-gray-900'} truncate mb-1">${campaign.title}</h3>
                        <p class="${isPremium ? 'text-gray-400' : 'text-gray-500'} text-sm mb-4">${campaign.company_name || 'My Company'}</p>
                        
                        <div class="space-y-2 text-sm ${isPremium ? 'text-gray-400' : 'text-gray-600'} flex-1">
                            <div class="flex justify-between">
                                <span>Placement:</span>
                                <span class="font-medium ${isPremium ? 'text-white' : 'text-gray-900'}">${(campaign.placement || 'sidebar').replace('_', ' ')}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Ends:</span>
                                <span class="font-medium ${isPremium ? 'text-white' : 'text-gray-900'}">${campaign.end_date ? new Date(campaign.end_date).toLocaleDateString() : 'N/A'}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Impressions:</span>
                                <span class="font-medium ${isPremium ? 'text-white' : 'text-gray-900'}">${(campaign.impressions || 0).toLocaleString()}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>CTR:</span>
                                <span class="font-medium ${isPremium ? 'text-white' : 'text-gray-900'}">${campaign.ctr || 0}%</span>
                            </div>
                        </div>
                        
                        <div class="mt-5 pt-4 border-t ${isPremium ? 'border-gray-800' : 'border-gray-100'}">
                            <a href="${BASE_PATH}/dashboard/campaign-details?id=${campaign.id}" 
                               class="w-full flex justify-center items-center px-4 py-3 ${isPremium ? 'bg-gray-800 hover:bg-gray-700 text-white border-gray-700' : 'bg-gray-50 hover:bg-gray-100 text-gray-700 border-gray-200'} border rounded-xl font-bold text-sm transition-all">
                                <i data-lucide="settings" class="w-4 h-4 mr-2"></i>
                                Manage Campaign
                            </a>
                        </div>
                    </div>
                `;
                container.appendChild(card);
            });
            
            lucide.createIcons();
        })
        .catch(error => {
            console.error('Error:', error);
            const container = document.getElementById('campaignsList');
            container.innerHTML = `
                <div class="col-span-full text-center py-12 ${isPremium ? 'bg-gray-900' : 'bg-white'} rounded-2xl border ${isPremium ? 'border-gray-800' : 'border-gray-200'}">
                    <i data-lucide="wifi-off" class="w-12 h-12 mx-auto ${isPremium ? 'text-gray-600' : 'text-gray-400'} mb-3"></i>
                    <p class="${isPremium ? 'text-red-400' : 'text-red-500'}">Network error. Please check your connection.</p>
                    <button onclick="loadCampaigns()" class="mt-4 px-4 py-2 ${isPremium ? 'bg-amber-500 text-black' : 'bg-blue-600 text-white'} rounded-xl font-bold">Retry</button>
                </div>
            `;
            lucide.createIcons();
        });
}
</script>

<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>
