<?php 
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
$user = getCurrentUser();

// Fetch active requests with coordinates (mock data for now if DB columns empty)
$stmt = $pdo->prepare("
    SELECT tr.*, u.name as user_name, u.role as user_role, r.name as region_name, s.name as school_name,
           tr.latitude, tr.longitude
    FROM transfer_requests tr
    JOIN users u ON tr.user_id = u.id
    LEFT JOIN regions r ON tr.current_region_id = r.id
    LEFT JOIN schools s ON tr.current_school_id = s.id
    WHERE tr.status = 'active'
");
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/mobile-nav.php';
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>

<div class="min-h-screen bg-gray-50 pt-8 pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Transfer Map</h1>
                <p class="text-gray-600 mt-1">Explore transfer opportunities across Namibia geographically.</p>
            </div>
            <div class="flex gap-2">
                <a href="<?= BASE_PATH ?>/dashboard/browse" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 font-medium transition shadow-sm flex items-center gap-2">
                    <i data-lucide="list" class="w-4 h-4"></i>
                    List View
                </a>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-xl border border-gray-200 overflow-hidden h-[600px] relative z-0">
            <div id="map" class="w-full h-full z-0"></div>
            
            <!-- Map Controls Overlay -->
            <div class="absolute top-4 right-4 z-[400] bg-white p-2 rounded-lg shadow-lg border border-gray-200 flex flex-col gap-2">
                <button onclick="map.setView([-22.5609, 17.0658], 6)" class="p-2 hover:bg-gray-100 rounded-md" title="Reset View">
                    <i data-lucide="home" class="w-5 h-5 text-gray-600"></i>
                </button>
                <button onclick="locateUser()" class="p-2 hover:bg-gray-100 rounded-md" title="My Location">
                    <i data-lucide="crosshair" class="w-5 h-5 text-gray-600"></i>
                </button>
            </div>
        </div>
    </div>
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
        html: `<div class="w-8 h-8 bg-blue-600 rounded-full border-2 border-white shadow-lg flex items-center justify-center text-white">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
               </div>`,
        iconSize: [32, 32],
        iconAnchor: [16, 32],
        popupAnchor: [0, -32]
    });

    // Add Markers
    const requests = <?= json_encode($requests) ?>;
    
    // Fallback coordinates for regions if specific lat/long is missing
    const regionCoords = {
        'Khomas': [-22.5609, 17.0658],
        'Erongo': [-22.9584, 14.5053],
        'Oshana': [-17.7850, 15.6875],
        'Omusati': [-18.4000, 14.8000],
        'Ohangwena': [-17.6000, 16.0000],
        'Oshikoto': [-18.5000, 17.0000],
        'Zambezi': [-17.5000, 24.2500],
        'Kavango East': [-18.0000, 20.0000],
        'Kavango West': [-18.0000, 18.5000],
        'Kunene': [-19.0000, 13.5000],
        'Otjozondjupa': [-20.5000, 17.5000],
        'Omaheke': [-22.0000, 19.5000],
        'Hardap': [-24.5000, 17.5000],
        'Karas': [-27.0000, 18.0000]
    };

    requests.forEach(req => {
        let lat = req.latitude;
        let lng = req.longitude;

        // Use region fallback if no specific coords
        if ((!lat || !lng) && req.region_name && regionCoords[req.region_name]) {
            // Add slight random jitter so markers don't stack perfectly
            lat = regionCoords[req.region_name][0] + (Math.random() - 0.5) * 0.1;
            lng = regionCoords[req.region_name][1] + (Math.random() - 0.5) * 0.1;
        }

        if (lat && lng) {
            const marker = L.marker([lat, lng], { icon: teacherIcon }).addTo(map);
            
            const popupContent = `
                <div class="p-2 min-w-[200px]">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 font-bold text-xs">
                            ${req.user_name.charAt(0)}
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900 text-sm">${req.user_name}</h3>
                            <p class="text-xs text-gray-500 capitalize">${req.user_role}</p>
                        </div>
                    </div>
                    <div class="mb-2">
                        <p class="text-xs font-bold text-gray-700">Current:</p>
                        <p class="text-sm text-gray-600">${req.school_name || req.region_name}</p>
                    </div>
                    <div class="mb-3">
                        <p class="text-xs font-bold text-gray-700">Wants:</p>
                        <p class="text-sm text-green-600 font-medium">${req.preferred_regions}</p>
                    </div>
                    <a href="<?= BASE_PATH ?>/dashboard/request-detail?id=${req.id}" class="block w-full py-1.5 bg-blue-600 text-white text-center text-xs font-bold rounded hover:bg-blue-700 transition">
                        View Details
                    </a>
                </div>
            `;
            
            marker.bindPopup(popupContent);
        }
    });

    function locateUser() {
        if ("geolocation" in navigator) {
            navigator.geolocation.getCurrentPosition(position => {
                const { latitude, longitude } = position.coords;
                map.setView([latitude, longitude], 10);
                L.marker([latitude, longitude]).addTo(map)
                    .bindPopup("You are here").openPopup();
            });
        } else {
            alert("Geolocation is not supported by your browser");
        }
    }

    lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
