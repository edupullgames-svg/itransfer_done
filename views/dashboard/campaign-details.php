<?php 
include_once __DIR__ . '/../partials/header.php'; 
$campaignId = $_GET['id'] ?? 0;
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6">
        <a href="<?php echo BASE_PATH; ?>/dashboard/campaigns" class="text-indigo-600 hover:text-indigo-900 flex items-center">
            <svg class="h-5 w-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back to Campaigns
        </a>
    </div>

    <div id="campaignDetails" class="hidden">
        <div class="bg-white shadow overflow-hidden sm:rounded-lg mb-6">
            <div class="px-4 py-5 sm:px-6 flex justify-between items-center">
                <div>
                    <h3 class="text-lg leading-6 font-medium text-gray-900" id="campaignTitle">Campaign Details</h3>
                    <p class="mt-1 max-w-2xl text-sm text-gray-500" id="campaignCompany"></p>
                </div>
                <span id="campaignStatus" class="px-3 py-1 rounded-full text-sm font-semibold"></span>
            </div>
            
            <div class="border-t border-gray-200 px-4 py-5 sm:p-0">
                <dl class="sm:divide-y sm:divide-gray-200">
                    <!-- Image Preview Section -->
                    <div class="py-4 sm:py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm font-medium text-gray-500">Campaign Creative</dt>
                        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">
                            <div class="relative group max-w-md">
                                <img id="campaignImage" src="/placeholder.svg" alt="Campaign Image" class="rounded-lg shadow-sm w-full object-cover max-h-64">
                                <button onclick="document.getElementById('imageInput').click()" class="absolute inset-0 bg-black bg-opacity-50 flex items-center justify-center text-white opacity-0 group-hover:opacity-100 transition-opacity rounded-lg cursor-pointer">
                                    <svg class="h-8 w-8 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span class="ml-2">Change Image</span>
                                </button>
                                <input type="file" id="imageInput" class="hidden" accept="image/*" onchange="updateImage(this)">
                            </div>
                        </dd>
                    </div>

                    <div class="py-4 sm:py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm font-medium text-gray-500">Duration</dt>
                        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">
                            <span id="startDate"></span> to <span id="endDate"></span> 
                            (<span id="daysRemaining" class="font-semibold"></span>)
                        </dd>
                    </div>

                    <div class="py-4 sm:py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm font-medium text-gray-500">Performance</dt>
                        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 flex gap-6">
                            <div>
                                <span class="block text-2xl font-bold text-indigo-600" id="impressionsCount">0</span>
                                <span class="text-gray-500 text-xs uppercase tracking-wide">Impressions</span>
                            </div>
                            <div>
                                <span class="block text-2xl font-bold text-indigo-600" id="clicksCount">0</span>
                                <span class="text-gray-500 text-xs uppercase tracking-wide">Clicks</span>
                            </div>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Renewal Section -->
        <div class="bg-white shadow sm:rounded-lg p-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Extend Campaign</h3>
            <div class="max-w-xl">
                <label for="duration" class="block text-sm font-medium text-gray-700">Select Duration</label>
                <select id="renewDuration" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                    <option value="7">7 Days - Weekly Package</option>
                    <option value="14">14 Days - Bi-Weekly Package</option>
                    <option value="30">30 Days - Monthly Package</option>
                    <option value="180">180 Days - 6-Month Package</option>
                    <option value="365">365 Days - Yearly Package</option>
                </select>
                <button onclick="renewCampaign()" class="mt-4 w-full inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Renew / Extend Campaign
                </button>
            </div>
        </div>
    </div>
    
    <div id="loader" class="text-center py-12">
        <svg class="animate-spin h-8 w-8 mx-auto text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
    </div>
</div>

<script>
const campaignId = <?php echo $campaignId; ?>;

document.addEventListener('DOMContentLoaded', () => {
    if(campaignId) loadCampaignDetails();
});

function loadCampaignDetails() {
    fetch(`<?php echo BASE_PATH; ?>/api/campaigns/details.php?id=${campaignId}`)
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                const c = data.campaign;
                document.getElementById('campaignTitle').textContent = c.title;
                document.getElementById('campaignCompany').textContent = c.company_name;
                document.getElementById('campaignImage').src = c.image_url;
                
                const statusEl = document.getElementById('campaignStatus');
                statusEl.textContent = c.status.replace('_', ' ').toUpperCase();
                statusEl.className = `px-3 py-1 rounded-full text-sm font-semibold ${
                    c.status === 'active' ? 'bg-green-100 text-green-800' : 
                    c.status === 'pending_payment' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'
                }`;
                
                document.getElementById('startDate').textContent = new Date(c.start_date).toLocaleDateString();
                document.getElementById('endDate').textContent = new Date(c.end_date).toLocaleDateString();
                
                const daysLeft = Math.ceil((new Date(c.end_date) - new Date()) / (1000 * 60 * 60 * 24));
                document.getElementById('daysRemaining').textContent = daysLeft > 0 ? `${daysLeft} days remaining` : 'Expired';
                
                document.getElementById('impressionsCount').textContent = c.impressions || 0;
                document.getElementById('clicksCount').textContent = c.clicks || 0;
                
                document.getElementById('loader').classList.add('hidden');
                document.getElementById('campaignDetails').classList.remove('hidden');
            }
        });
}

function updateImage(input) {
    if (input.files && input.files[0]) {
        const formData = new FormData();
        formData.append('image_file', input.files[0]);
        formData.append('id', campaignId);

        // Show temp preview
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('campaignImage').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);

        fetch('<?php echo BASE_PATH; ?>/api/campaigns/update_image.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                alert('Campaign image updated successfully!');
            } else {
                alert('Error updating image: ' + data.error);
                loadCampaignDetails(); // Revert on error
            }
        });
    }
}

function renewCampaign() {
    const duration = document.getElementById('renewDuration').value;
    
    if(!confirm('Are you sure you want to extend this campaign? This will generate a new invoice.')) return;

    fetch('<?php echo BASE_PATH; ?>/api/campaigns/renew.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: campaignId, duration_days: duration })
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            alert('Campaign renewal initiated! Please pay the generated invoice to activate the extension.');
            window.location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    });
}
</script>

<?php include_once __DIR__ . '/../partials/footer.php'; ?>
