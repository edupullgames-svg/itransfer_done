<?php 
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Ensure admin access
if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

// Fetch active requests with coordinates directly
try {
    // Use the same logic as the API for consistency
    $stmt = $pdo->prepare("
        SELECT 
            tr.id,
            tr.latitude,
            tr.longitude,
            tr.status,
            tr.notes,
            u.id as user_id,
            u.name as user_name,
            u.role as user_role,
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
        AND tr.latitude IS NOT NULL 
        AND tr.longitude IS NOT NULL
    ");
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $requests = [];
    $error = "Database error: " . $e->getMessage();
}

$pageTitle = "Transfer Map Overview";
$pageSubtitle = "Geographic distribution of all active transfer requests";
$pageActions = '
    <div class="flex gap-2">
        <button onclick="map.setView([-22.5609, 17.0658], 6)" class="px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 font-medium transition shadow-sm">
            <i data-lucide="home" class="w-4 h-4"></i>
        </button>
        <a href="' . BASE_PATH . '/admin/transfers" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 font-medium transition shadow-sm flex items-center gap-2">
            <i data-lucide="list" class="w-4 h-4"></i>
            List View
        </a>
    </div>
';

ob_start();
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>

<div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden relative z-0" style="height: 600px;">
    <?php if (empty($requests)): ?>
    <div class="absolute inset-0 flex items-center justify-center bg-gray-50 z-10">
        <div class="text-center p-6">
            <div class="w-16 h-16 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="map-pin-off" class="w-8 h-8"></i>
            </div>
            <h3 class="text-lg font-bold text-gray-900">No Mapped Requests Found</h3>
            <p class="text-gray-500 mt-2 mb-4">There are no active transfer requests with location data yet.</p>
            <p class="text-xs text-gray-400">Please run <code>database/fix_map_and_lists.sql</code> to populate coordinates.</p>
        </div>
    </div>
    <?php endif; ?>
    <div id="map" class="w-full h-full z-0"></div>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<script>
    // Initialize Map centered on Namibia
    const map = L.map('map').setView([-22.5609, 17.0658], 6);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Custom Icons
    const teacherIcon = L.divIcon({
        className: 'custom-div-icon',
        html: `<div class="w-8 h-8 bg-blue-600 rounded-full border-2 border-white shadow-lg flex items-center justify-center text-white transform hover:scale-110 transition-transform duration-200">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
               </div>`,
        iconSize: [32, 32],
        iconAnchor: [16, 32],
        popupAnchor: [0, -32]
    });
    
    const secretaryIcon = L.divIcon({
        className: 'custom-div-icon',
        html: `<div class="w-8 h-8 bg-purple-600 rounded-full border-2 border-white shadow-lg flex items-center justify-center text-white transform hover:scale-110 transition-transform duration-200">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/></svg>
               </div>`,
        iconSize: [32, 32],
        iconAnchor: [16, 32],
        popupAnchor: [0, -32]
    });

    // Add Markers
    const requests = <?= json_encode($requests) ?>;
    console.log("Loading map with requests:", requests.length);

    const markers = [];

    requests.forEach(req => {
        if (req.latitude && req.longitude) {
            const icon = (req.user_role === 'secretary' || req.user_role === 'admin_officer') ? secretaryIcon : teacherIcon;
            
            const marker = L.marker([req.latitude, req.longitude], { icon: icon }).addTo(map);
            markers.push(marker);
            
            const popupContent = `
                <div class="p-3 min-w-[220px]">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 font-bold text-sm">
                            ${req.user_name ? req.user_name.charAt(0).toUpperCase() : '?'}
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900 text-sm">${req.user_name || 'Unknown User'}</h3>
                            <span class="inline-block px-2 py-0.5 bg-gray-100 text-gray-600 text-[10px] font-medium rounded-full uppercase tracking-wide">${req.user_role || 'Teacher'}</span>
                        </div>
                    </div>
                    <div class="space-y-2 mb-3">
                        <div>
                            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Current Location</p>
                            <p class="text-xs text-gray-800 font-medium truncate">${req.current_school_name || req.current_region_name || 'Unknown Location'}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Desired Regions</p>
                            <p class="text-xs text-green-600 font-bold truncate">${req.preferred_regions || 'Any'}</p>
                        </div>
                    </div>
                    <a href="<?= BASE_PATH ?>/admin/transfers?id=${req.id}" class="block w-full py-2 bg-blue-600 text-white text-center text-xs font-bold rounded-md hover:bg-blue-700 transition shadow-sm">
                        View Full Profile
                    </a>
                </div>
            `;
            
            marker.bindPopup(popupContent);
        }
    });
    
    // Fit bounds if we have markers
    if (markers.length > 0) {
        const group = new L.featureGroup(markers);
        map.fitBounds(group.getBounds().pad(0.1));
    }
</script>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_new.php';
?>
