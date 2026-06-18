<?php
/**
 * Admin Map Overview - Professional Dashboard
 * Uses new AdminLayout system
 * Enhanced error handling with user-friendly messages
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Transfer Map Overview')
       ->setPageDescription('Geographic distribution of all active transfer requests')
       ->setSidebarActive('map')
       ->addBreadcrumb('Map');

$requests = [];
$errorMessage = '';
try {
    $stmt = $pdo->prepare("
        SELECT 
            tr.id, tr.latitude, tr.longitude, tr.status, tr.notes,
            u.id as user_id, u.name as user_name, u.role as user_role,
            COALESCE(cs.name, u.current_school, 'Unknown School') as current_school_name,
            COALESCE(cr.name, 'Unknown Region') as current_region_name,
            (SELECT GROUP_CONCAT(r.name SEPARATOR ', ') 
                FROM transfer_request_destinations trd 
                JOIN regions r ON trd.region_id = r.id 
                WHERE trd.request_id = tr.id) as preferred_regions
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN schools cs ON tr.current_school_id = cs.id
        LEFT JOIN regions cr ON tr.current_region_id = cr.id
        WHERE tr.status IN ('active', 'open', 'matched') 
        AND tr.latitude IS NOT NULL AND tr.longitude IS NOT NULL
    ");
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Map error: " . $e->getMessage());
    $errorMessage = "Unable to load map data at this time. Please try again later or contact support if the issue persists.";
}
/* </CHANGE> */

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Added error message display for better UX -->
    <?php if ($errorMessage): ?>
    <div class="bg-red-50 border border-red-200 text-red-800 px-6 py-4 rounded-xl flex items-center gap-3">
        <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
        <div>
            <p class="font-semibold">Error Loading Map</p>
            <p class="text-sm mt-1"><?= htmlspecialchars($errorMessage) ?></p>
        </div>
        <button onclick="location.reload()" class="ml-auto px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors text-sm font-semibold">
            Retry
        </button>
    </div>
    <?php endif; ?>
    <!-- </CHANGE> -->

    <!-- Header Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-sm text-gray-500"><?= count($requests) ?> active transfer requests with location data</p>
        </div>
        <div class="flex gap-3">
            <button onclick="map.setView([-22.5609, 17.0658], 6)" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 font-semibold rounded-lg hover:bg-gray-50 transition-colors flex items-center gap-2">
                <i data-lucide="home" class="icon-sm"></i> Reset View
            </button>
            <a href="<?= BASE_PATH ?>/admin/transfers" class="px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                <i data-lucide="list" class="icon-sm"></i> List View
            </a>
        </div>
    </div>

    <!-- Map Container -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden relative" style="height: 600px;">
        <?php if (empty($requests) && !$errorMessage): ?>
        <div class="absolute inset-0 flex items-center justify-center bg-gray-50 z-10">
            <div class="text-center p-6">
                <div class="w-16 h-16 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="map-pin-off" class="w-8 h-8"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900">No Mapped Requests Found</h3>
                <p class="text-gray-500 mt-2">There are no active transfer requests with location data yet.</p>
                <a href="<?= BASE_PATH ?>/admin/transfers" class="mt-4 inline-block px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                    View All Transfers
                </a>
            </div>
        </div>
        <?php endif; ?>
        <div id="map" class="w-full h-full z-0"></div>
    </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
const map = L.map('map').setView([-22.5609, 17.0658], 6);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

const teacherIcon = L.divIcon({
    className: 'custom-div-icon',
    html: `<div class="w-8 h-8 bg-red-600 rounded-full border-2 border-white shadow-lg flex items-center justify-center text-white">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
           </div>`,
    iconSize: [32, 32],
    iconAnchor: [16, 32],
    popupAnchor: [0, -32]
});

const requests = <?= json_encode($requests) ?>;
const markers = [];

requests.forEach(req => {
    if (req.latitude && req.longitude) {
        const marker = L.marker([req.latitude, req.longitude], { icon: teacherIcon }).addTo(map);
        markers.push(marker);
        
        const popupContent = `
            <div class="p-3 min-w-[220px]">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center text-red-600 font-bold text-sm">
                        ${req.user_name ? req.user_name.charAt(0).toUpperCase() : '?'}
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900 text-sm">${req.user_name || 'Unknown User'}</h3>
                        <span class="inline-block px-2 py-0.5 bg-gray-100 text-gray-600 text-[10px] font-medium rounded-full uppercase">${req.user_role || 'Teacher'}</span>
                    </div>
                </div>
                <div class="space-y-2 mb-3">
                    <div>
                        <p class="text-[10px] font-bold text-gray-500 uppercase">Current Location</p>
                        <p class="text-xs text-gray-800 font-medium">${req.current_school_name || req.current_region_name}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-500 uppercase">Desired Regions</p>
                        <p class="text-xs text-green-600 font-bold">${req.preferred_regions || 'Any'}</p>
                    </div>
                </div>
                <a href="<?= BASE_PATH ?>/admin/transfers?id=${req.id}" class="block w-full py-2 bg-red-600 text-white text-center text-xs font-bold rounded-md hover:bg-red-700 transition">
                    View Full Profile
                </a>
            </div>
        `;
        
        marker.bindPopup(popupContent);
    }
});

if (markers.length > 0) {
    const group = new L.featureGroup(markers);
    map.fitBounds(group.getBounds().pad(0.1));
}
</script>

<?php $layout->renderFooter(); ?>
