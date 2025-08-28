<?php
session_start();
require_once 'config/database.php';
require_once 'config/permissions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Check if user has GPS admin permission
requireModuleAccess('gps_admin', 'dashboard.php');

$currentPage = 'gps_admin';
$message = '';
$error = '';

// Get all users with their latest locations
$stmt = $pdo->query("
    SELECT 
        ul.user_id as id,
        ul.username,
        ul.latitude,
        ul.longitude,
        ul.accuracy,
        ul.timestamp
    FROM user_locations ul
    INNER JOIN (
        SELECT user_id, MAX(timestamp) as max_timestamp
        FROM user_locations
        GROUP BY user_id
    ) latest ON ul.user_id = latest.user_id AND ul.timestamp = latest.max_timestamp
    WHERE ul.latitude IS NOT NULL AND ul.longitude IS NOT NULL
    ORDER BY ul.timestamp DESC
");

$latestLocations = $stmt->fetchAll();

// Debug: Log the locations data
error_log("GPS Admin - Found " . count($latestLocations) . " latest locations");
if (!empty($latestLocations)) {
    error_log("GPS Admin - Sample location: " . json_encode($latestLocations[0]));
}

// Get GPS statistics for KPI cards
$stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as total_users FROM user_locations");
$totalUsers = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) as total_locations FROM user_locations");
$totalLocations = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as active_users FROM user_locations WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
$activeUsers = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) as today_locations FROM user_locations WHERE DATE(timestamp) = CURDATE()");
$todayLocations = $stmt->fetchColumn() ?: 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GPS Admin - Transport System</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="assets/css/dark-blue-theme.css">
    <script src="assets/js/compat.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="assets/js/sidebar.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #0f172a 50%, #0f172a 100%);
            min-height: 100vh;
        }
        .glass-card {
            background: rgba(30, 58, 138, 0.25);
            border: 1px solid rgba(59, 130, 246, 0.5);
        }
        .stat-card {
            background: rgba(30, 58, 138, 0.2);
            border: 1px solid rgba(59, 130, 246, 0.4);
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            background: rgba(30, 58, 138, 0.3);
            border-color: rgba(59, 130, 246, 0.6);
            transform: translateY(-2px);
        }
        #map {
            height: 500px;
            width: 100%;
            border-radius: 0.5rem;
        }
        .fullscreen-map {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            z-index: 100 !important;
            border-radius: 0 !important;
        }
        .fullscreen-controls {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 101;
            display: none;
        }
        .fullscreen-controls.show {
            display: block;
        }
        
        /* Mobile responsive styles */
        @media (max-width: 768px) {
            #map {
                height: 400px;
            }
            .ml-64 {
                margin-left: 0 !important;
                padding: 1rem !important;
            }
            .admin-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }
            .admin-header-actions {
                width: 100%;
                display: flex;
                gap: 0.5rem;
            }
            .admin-header-actions > button {
                flex: 1 1 0;
            }
        }
        
        @media (max-width: 480px) {
            #map {
                height: 300px;
            }
        }
        
        /* Mobile action bar */
        .mobile-action-bar {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 102;
            display: none;
            background: rgba(15, 23, 42, 0.9);
            border-top: 1px solid rgba(59, 130, 246, 0.4);
            backdrop-filter: blur(6px);
        }
        @media (max-width: 768px) {
            .mobile-action-bar { display: block; }
            body { padding-bottom: 70px; }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center admin-header">
                <div>
                    <h1 class="text-3xl font-bold text-white">GPS Admin Dashboard</h1>
                    <p class="text-gray-200">Monitor all users' locations in real-time</p>
                </div>
                <div class="flex space-x-2 admin-header-actions">
                    <button id="fullscreenBtn" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-expand mr-2"></i>Full Screen
                    </button>
                    <button onclick="refreshLocations()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-sync-alt mr-2"></i>Refresh
                    </button>
                </div>
            </div>
        </header>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="mx-6 mb-6 bg-green-500 bg-opacity-20 border border-green-400 text-green-200 px-4 py-3 rounded">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="mx-6 mb-6 bg-red-500 bg-opacity-20 border border-red-400 text-red-200 px-4 py-3 rounded">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Debug Information (remove in production) -->
        <?php if (isset($_GET['debug'])): ?>
            <div class="mx-6 mb-6 bg-yellow-500 bg-opacity-20 border border-yellow-500 border-opacity-30 p-4 rounded-lg">
                <h3 class="text-white font-semibold mb-2">Debug Information:</h3>
                <p class="text-gray-200 text-sm">Total Users with GPS: <?php echo $totalUsers; ?></p>
                <p class="text-gray-200 text-sm">Active Users (24h): <?php echo $activeUsers; ?></p>
                <p class="text-gray-200 text-sm">Total Locations: <?php echo $totalLocations; ?></p>
                <p class="text-gray-200 text-sm">Today's Locations: <?php echo $todayLocations; ?></p>
                <p class="text-gray-200 text-sm">Latest Locations Found: <?php echo count($latestLocations); ?></p>
                <?php if (!empty($latestLocations)): ?>
                    <div class="mt-2">
                        <p class="text-gray-200 text-sm font-semibold">Latest Locations:</p>
                        <ul class="text-gray-200 text-xs">
                            <?php foreach (array_slice($latestLocations, 0, 3) as $location): ?>
                                <li><?php echo $location['username']; ?>: <?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?> (<?php echo $location['timestamp']; ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- KPI Cards -->
        <div class="mx-6 mb-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Total Users -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Total Users</p>
                        <p class="text-2xl font-bold text-white"><?php echo $totalUsers; ?></p>
                        <p class="text-gray-300 text-xs mt-2">With GPS tracking</p>
                    </div>
                    <div class="text-blue-400 text-3xl">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>

            <!-- Active Users -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Active Users</p>
                        <p class="text-2xl font-bold text-white"><?php echo $activeUsers; ?></p>
                        <p class="text-gray-300 text-xs mt-2">Last 24 hours</p>
                    </div>
                    <div class="text-green-400 text-3xl">
                        <i class="fas fa-user-check"></i>
                    </div>
                </div>
            </div>

            <!-- Total Locations -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Total Locations</p>
                        <p class="text-2xl font-bold text-white"><?php echo $totalLocations; ?></p>
                        <p class="text-gray-300 text-xs mt-2">All time records</p>
                    </div>
                    <div class="text-purple-400 text-3xl">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                </div>
            </div>

            <!-- Today's Locations -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Today's Locations</p>
                        <p class="text-2xl font-bold text-white"><?php echo $todayLocations; ?></p>
                        <p class="text-gray-300 text-xs mt-2">Today's updates</p>
                    </div>
                    <div class="text-yellow-400 text-3xl">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Map -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-lg lg:text-xl font-semibold text-white mb-4">
                    <i class="fas fa-map mr-2"></i>All Users Location Map
                </h2>
                <div id="map"></div>
                <?php if (empty($latestLocations)): ?>
                    <div class="mt-4 p-4 bg-yellow-500 bg-opacity-20 border border-yellow-500 border-opacity-30 rounded-lg">
                        <p class="text-yellow-200 text-center">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            No active GPS locations found. The map will show when users start sharing their locations.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Users List -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-lg lg:text-xl font-semibold text-white mb-4">
                    <i class="fas fa-list mr-2"></i>Active Users
                </h2>
                
                <!-- Mobile Card View -->
                <div class="lg:hidden space-y-4">
                    <?php if (empty($latestLocations)): ?>
                        <div class="text-center py-8 text-gray-400">No active users found</div>
                    <?php else: ?>
                        <?php foreach ($latestLocations as $location): ?>
                            <div class="bg-white bg-opacity-5 rounded-lg p-4 space-y-2">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-2">
                                            <span class="text-white font-medium"><?php echo htmlspecialchars($location['username']); ?></span>
                                            <span class="text-gray-400 text-sm"><?php echo date('d/m/Y H:i', strtotime($location['timestamp'])); ?></span>
                                        </div>
                                        <div class="text-sm text-gray-300 mb-1">
                                            <strong>Location:</strong> <?php echo number_format($location['latitude'], 6); ?>, <?php echo number_format($location['longitude'], 6); ?>
                                        </div>
                                        <?php if ($location['accuracy']): ?>
                                            <div class="text-sm text-gray-300">
                                                <strong>Accuracy:</strong> <?php echo $location['accuracy']; ?>m
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <button onclick="centerOnUser(<?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?>)" 
                                            class="text-blue-400 hover:text-blue-300 p-1">
                                        <i class="fas fa-crosshairs"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Desktop Table View -->
                <div class="hidden lg:block">
                    <table class="w-full text-sm text-left min-w-full">
                        <thead class="text-xs uppercase bg-white bg-opacity-10">
                            <tr>
                                <th class="px-6 py-3 text-gray-300">Username</th>
                                <th class="px-6 py-3 text-gray-300">Last Update</th>
                                <th class="px-6 py-3 text-gray-300">Latitude</th>
                                <th class="px-6 py-3 text-gray-300">Longitude</th>
                                <th class="px-6 py-3 text-gray-300">Accuracy</th>
                                <th class="px-6 py-3 text-gray-300">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($latestLocations)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-gray-400">No active users found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($latestLocations as $location): ?>
                                    <tr class="border-b border-gray-700 hover:bg-white hover:bg-opacity-5">
                                        <td class="px-6 py-4 text-white"><?php echo htmlspecialchars($location['username']); ?></td>
                                        <td class="px-6 py-4 text-white"><?php echo date('d/m/Y H:i', strtotime($location['timestamp'])); ?></td>
                                        <td class="px-6 py-4 text-white"><?php echo number_format($location['latitude'], 6); ?></td>
                                        <td class="px-6 py-4 text-white"><?php echo number_format($location['longitude'], 6); ?></td>
                                        <td class="px-6 py-4 text-white"><?php echo $location['accuracy'] ? $location['accuracy'] . 'm' : 'N/A'; ?></td>
                                        <td class="px-6 py-4">
                                            <button onclick="centerOnUser(<?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?>)" 
                                                    class="text-blue-400 hover:text-blue-300 p-1">
                                                <i class="fas fa-crosshairs"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Fullscreen Controls -->
    <div id="fullscreenControls" class="fullscreen-controls">
        <button onclick="exitFullscreen()" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-lg transition-colors text-white">
            <i class="fas fa-times mr-2"></i>Exit Fullscreen
        </button>
    </div>

    <!-- Mobile Action Bar -->
    <div class="mobile-action-bar">
        <div class="max-w-screen-lg mx-auto px-4 py-3 flex gap-2">
            <button onclick="toggleFullscreen()" class="flex-1 bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg transition-colors">
                <i class="fas fa-expand mr-2"></i>Full Screen
            </button>
            <button onclick="refreshLocations()" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
                <i class="fas fa-sync-alt mr-2"></i>Refresh
            </button>
        </div>
    </div>

    <script>
        let map;
        let markers = [];
        let isFullscreen = false;
        
        // Initialize map
        function initMap() {
            console.log('Initializing map...');
            
            // Set default view to Maldives (since that's where the data seems to be from)
            const defaultLat = -0.61000000;
            const defaultLng = 73.23000000;
            
            console.log('Creating map with default view:', defaultLat, defaultLng);
            map = L.map('map').setView([defaultLat, defaultLng], 10);
            
            // Add satellite map tiles (Esri World Imagery)
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                attribution: 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community'
            }).addTo(map);
            
            // Add markers for all users
            addUserMarkers();
        }
        
        // Add markers for all users
        function addUserMarkers() {
            console.log('Adding user markers...');
            
            // Clear existing markers
            markers.forEach(marker => map.removeLayer(marker));
            markers = [];
            
            // Add new markers using JSON data to avoid variable redeclaration
            <?php $locationsJson = json_encode($latestLocations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
            let latestLocations = <?php echo $locationsJson ?: '[]'; ?>;
            latestLocations.forEach(loc => {
                const marker = L.marker([parseFloat(loc.latitude), parseFloat(loc.longitude)])
                    .addTo(map)
                    .bindPopup(`
                        <div class="text-center">
                            <h3 class="font-bold text-blue-600">${loc.username}</h3>
                            <p class="text-xs text-gray-500">${new Date(loc.timestamp).toLocaleString()}</p>
                            <p class="text-xs text-gray-500">Accuracy: ${loc.accuracy ? (loc.accuracy + 'm') : 'N/A'}</p>
                        </div>
                    `);
                markers.push(marker);
            });
            
            // Fit map to show all markers
            if (markers.length > 0) {
                console.log('Fitting map to show', markers.length, 'markers');
                const group = new L.featureGroup(markers);
                map.fitBounds(group.getBounds().pad(0.1));
            } else {
                console.log('No markers to fit map to');
            }
        }
        
        // Center map on specific user
        function centerOnUser(lat, lng) {
            map.setView([lat, lng], 15);
        }
        
        // Toggle fullscreen
        function toggleFullscreen() {
            const mapDiv = document.getElementById('map');
            const controls = document.getElementById('fullscreenControls');
            const fullscreenBtn = document.getElementById('fullscreenBtn');
            
            if (!isFullscreen) {
                mapDiv.classList.add('fullscreen-map');
                controls.classList.add('show');
                fullscreenBtn.innerHTML = '<i class="fas fa-compress mr-2"></i>Exit Fullscreen';
                isFullscreen = true;
            } else {
                exitFullscreen();
            }
        }
        
        // Exit fullscreen
        function exitFullscreen() {
            const mapDiv = document.getElementById('map');
            const controls = document.getElementById('fullscreenControls');
            const fullscreenBtn = document.getElementById('fullscreenBtn');
            
            mapDiv.classList.remove('fullscreen-map');
            controls.classList.remove('show');
            fullscreenBtn.innerHTML = '<i class="fas fa-expand mr-2"></i>Full Screen';
            isFullscreen = false;
            
            // Refresh map to fix display issues
            setTimeout(() => {
                map.invalidateSize();
            }, 100);
        }
        
        // Refresh locations
        function refreshLocations() {
            location.reload();
        }
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            console.log('=== GPS ADMIN PAGE LOADED ===');
            console.log('Latest locations count:', <?php echo count($latestLocations); ?>);
            <?php if (!empty($latestLocations)): ?>
            console.log('Sample location:', <?php echo json_encode($latestLocations[0]); ?>);
            <?php endif; ?>
            
            // Check if Leaflet is loaded
            if (typeof L === 'undefined') {
                console.error('❌ Leaflet library not loaded!');
                alert('Map library not loaded. Please refresh the page.');
                return;
            } else {
                console.log('✅ Leaflet library loaded successfully');
            }
            
            // COMPLETE SOLUTION: Remove all module headers from the DOM
            function removeAllModuleHeaders() {
                const allHeaders = document.querySelectorAll('.sidebar-group-header');
                allHeaders.forEach(header => {
                    if (header && header.parentNode) {
                        console.log('Removing module header:', header.textContent.trim());
                        header.parentNode.removeChild(header);
                    }
                });
                
                // Also ensure all content is hidden
                const allModuleContents = document.querySelectorAll('.sidebar-group-content');
                allModuleContents.forEach(content => {
                    if (content && content.classList) {
                        content.classList.add('hidden');
                    }
                });
                
                console.log('All module headers removed from DOM');
            }
            
            // Remove headers immediately
            removeAllModuleHeaders();
            
            // Also run it a few more times to be sure
            setTimeout(removeAllModuleHeaders, 100);
            setTimeout(removeAllModuleHeaders, 500);
            setTimeout(removeAllModuleHeaders, 1000);
            
            // Initialize map
            initMap();
            
            // Add event listeners
            document.getElementById('fullscreenBtn').addEventListener('click', toggleFullscreen);
            
            // Mobile-specific optimizations
            if (window.innerWidth <= 768) {
                // Adjust map for mobile
                setTimeout(() => {
                    if (map) {
                        map.invalidateSize();
                    }
                }, 100);
                
                console.log('Mobile optimizations applied');
            }
            
            // Handle orientation change
            window.addEventListener('orientationchange', function() {
                setTimeout(() => {
                    if (map) {
                        map.invalidateSize();
                    }
                }, 500);
            });
        });
    </script>
</body>
</html>
