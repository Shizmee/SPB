<?php
session_start();
require_once 'config/database.php';
require_once 'config/permissions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Check if user has GPS tracking permission
requireModuleAccess('gps_tracking', 'dashboard.php');

$currentPage = 'gps_tracking';
$message = '';
$error = '';

// Get user's latest location
$stmt = $pdo->prepare("
    SELECT * FROM user_locations 
    WHERE user_id = ? 
    ORDER BY timestamp DESC 
    LIMIT 1
");
$stmt->execute([$_SESSION['user_id']]);
$latestLocation = $stmt->fetch();

// Get user's location history (last 10 entries)
$stmt = $pdo->prepare("
    SELECT * FROM user_locations 
    WHERE user_id = ? 
    ORDER BY timestamp DESC 
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$locationHistory = $stmt->fetchAll();

// Get GPS statistics for KPI cards
$stmt = $pdo->prepare("SELECT COUNT(*) as total_locations FROM user_locations WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$totalLocations = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->prepare("SELECT COUNT(*) as today_locations FROM user_locations WHERE user_id = ? AND DATE(timestamp) = CURDATE()");
$stmt->execute([$_SESSION['user_id']]);
$todayLocations = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->prepare("SELECT COUNT(*) as this_month FROM user_locations WHERE user_id = ? AND MONTH(timestamp) = MONTH(CURRENT_DATE()) AND YEAR(timestamp) = YEAR(CURRENT_DATE())");
$stmt->execute([$_SESSION['user_id']]);
$thisMonth = $stmt->fetchColumn() ?: 0;

// Get all users with GPS tracking (for admin view)
$stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as active_users FROM user_locations WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
$activeUsers = $stmt->fetchColumn() ?: 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GPS Tracking - Transport System</title>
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
            height: 400px;
            width: 100%;
            border-radius: 0.5rem;
        }
        .tracking-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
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
                height: 300px;
            }
            .ml-64 {
                margin-left: 0 !important;
                padding: 1rem !important;
            }
        }
        
        @media (max-width: 480px) {
            #map {
                height: 250px;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">GPS Tracking</h1>
                    <p class="text-gray-200">Monitor and track your location in real-time</p>
                </div>
                <div class="flex space-x-2">
                    <button id="toggleTracking" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-play mr-2"></i>Start Tracking
                    </button>
                    <button id="fullscreenBtn" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-expand mr-2"></i>Full Screen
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

        <!-- KPI Cards -->
        <div class="mx-6 mb-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Tracking Status -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Tracking Status</p>
                        <p class="text-2xl font-bold text-white" id="trackingStatus">Inactive</p>
                        <p class="text-gray-300 text-xs mt-2">Real-time status</p>
                    </div>
                    <div class="text-blue-400 text-3xl">
                        <i class="fas fa-signal"></i>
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
                    <div class="text-green-400 text-3xl">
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
                    <div class="text-purple-400 text-3xl">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                </div>
            </div>

            <!-- This Month -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">This Month</p>
                        <p class="text-2xl font-bold text-white"><?php echo $thisMonth; ?></p>
                        <p class="text-gray-300 text-xs mt-2">Current month</p>
                    </div>
                    <div class="text-yellow-400 text-3xl">
                        <i class="fas fa-calendar"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Map and Controls -->
        <div class="mx-6 mb-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Map -->
            <div class="glass-card p-6">
                <h2 class="text-lg lg:text-xl font-semibold text-white mb-4">
                    <i class="fas fa-map mr-2"></i>My Location Map
                </h2>
                <div id="map"></div>
            </div>
            
            <!-- Location History -->
            <div class="glass-card p-6">
                <h2 class="text-lg lg:text-xl font-semibold text-white mb-4">
                    <i class="fas fa-history mr-2"></i>Location History
                </h2>
                <div id="locationHistory" class="space-y-3 max-h-96 overflow-y-auto">
                    <?php if (empty($locationHistory)): ?>
                        <div class="text-center py-8 text-gray-400">No location history available</div>
                    <?php else: ?>
                        <?php foreach ($locationHistory as $location): ?>
                            <div class="tracking-card p-3 rounded-lg">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                    <div class="text-center sm:text-left">
                                        <p class="font-semibold text-blue-400 text-sm">
                                            <?php echo date('M j, Y g:i A', strtotime($location['timestamp'])); ?>
                                        </p>
                                        <p class="text-xs text-gray-400 break-all">
                                            <?php echo number_format($location['latitude'], 6); ?>, <?php echo number_format($location['longitude'], 6); ?>
                                        </p>
                                        <?php if ($location['accuracy']): ?>
                                            <p class="text-xs text-gray-500">Accuracy: <?php echo $location['accuracy']; ?>m</p>
                                        <?php endif; ?>
                                    </div>
                                    <button onclick="centerOnLocation(<?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?>)" 
                                            class="bg-blue-600 hover:bg-blue-700 px-3 py-2 rounded text-xs transition-colors self-center sm:self-auto">
                                        <i class="fas fa-crosshairs mr-1"></i>Center
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Current Location Details -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-lg lg:text-xl font-semibold text-white mb-4">
                    <i class="fas fa-info-circle mr-2"></i>Current Location Details
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="tracking-card p-4 rounded-lg">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-500 bg-opacity-20">
                                <i class="fas fa-clock text-green-400 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-400 text-sm">Last Update</p>
                                <p class="text-lg font-semibold text-white" id="lastUpdate">
                                    <?php echo $latestLocation ? date('M j, Y g:i A', strtotime($latestLocation['timestamp'])) : 'Never'; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="tracking-card p-4 rounded-lg">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-purple-500 bg-opacity-20">
                                <i class="fas fa-map-marker-alt text-purple-400 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-400 text-sm">Current Location</p>
                                <p class="text-lg font-semibold text-white break-all" id="currentLocation">
                                    <?php echo $latestLocation ? number_format($latestLocation['latitude'], 6) . ', ' . number_format($latestLocation['longitude'], 6) : 'Unknown'; ?>
                                </p>
                            </div>
                        </div>
                    </div>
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

    <script>
        let map;
        let currentMarker;
        let trackingInterval;
        let isTracking = false;
        let isFullscreen = false;
        
        // Initialize map
        function initMap() {
            map = L.map('map').setView([0, 0], 2);
            
            // Add satellite map tiles (Esri World Imagery)
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                attribution: 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community'
            }).addTo(map);
            
            // Add current location if available
            <?php if ($latestLocation): ?>
            const currentLat = <?php echo $latestLocation['latitude']; ?>;
            const currentLng = <?php echo $latestLocation['longitude']; ?>;
            
            currentMarker = L.marker([currentLat, currentLng])
                .addTo(map)
                .bindPopup(`
                    <div class="text-center">
                        <h3 class="font-bold text-blue-600">Your Location</h3>
                        <p class="text-xs text-gray-500">${new Date('<?php echo $latestLocation['timestamp']; ?>').toLocaleString()}</p>
                        <p class="text-xs text-gray-500">Accuracy: <?php echo $latestLocation['accuracy'] ? $latestLocation['accuracy'] . 'm' : 'N/A'; ?></p>
                    </div>
                `);
            
            map.setView([currentLat, currentLng], 15);
            <?php endif; ?>
        }
        
        // Center map on specific location
        function centerOnLocation(lat, lng) {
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
        
        // Start tracking automatically
        function startAutoTracking() {
            console.log('GPS Tracking Page: Attempting to start auto tracking...');
            
            if (navigator.geolocation) {
                console.log('GPS Tracking Page: Geolocation is supported, requesting permission...');
                
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        console.log('GPS Tracking Page: GPS permission granted, starting tracking...');
                        isTracking = true;
                        document.getElementById('trackingStatus').textContent = 'Active';
                        
                        // Update button
                        const button = document.getElementById('toggleTracking');
                        button.innerHTML = '<i class="fas fa-stop mr-2"></i>Stop Tracking';
                        button.className = 'bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition-colors';
                        
                        // Start periodic tracking - every 2 minutes (120000ms)
                        trackingInterval = setInterval(updateLocation, 120000);
                        
                        // Send initial location
                        sendLocation(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
                        
                        console.log('GPS Tracking Page: Auto GPS tracking started - updates every 2 minutes');
                        console.log('GPS Tracking Page: Initial location:', position.coords.latitude, position.coords.longitude);
                    },
                    function(error) {
                        console.error('GPS Tracking Page: Error starting auto tracking:', error);
                        console.error('GPS Tracking Page: Error code:', error.code);
                        console.error('GPS Tracking Page: Error message:', error.message);
                        
                        // Show user-friendly error message
                        let errorMsg = 'GPS tracking failed: ';
                        switch(error.code) {
                            case error.PERMISSION_DENIED:
                                errorMsg += 'Location permission denied. Please allow location access.';
                                break;
                            case error.POSITION_UNAVAILABLE:
                                errorMsg += 'Location information unavailable.';
                                break;
                            case error.TIMEOUT:
                                errorMsg += 'Location request timed out.';
                                break;
                            default:
                                errorMsg += error.message;
                        }
                        console.error(errorMsg);
                        
                        // Update UI to show error
                        document.getElementById('trackingStatus').textContent = 'Error';
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 15000, // Increased timeout to 15 seconds
                        maximumAge: 120000 // 2 minutes
                    }
                );
            } else {
                console.error('GPS Tracking Page: Geolocation is not supported by this browser');
                document.getElementById('trackingStatus').textContent = 'Not Supported';
            }
        }
        
        // Toggle tracking manually
        function toggleTracking() {
            const button = document.getElementById('toggleTracking');
            const status = document.getElementById('trackingStatus');
            
            if (!isTracking) {
                // Start tracking
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        function(position) {
                            isTracking = true;
                            button.innerHTML = '<i class="fas fa-stop mr-2"></i>Stop Tracking';
                            button.className = 'bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition-colors';
                            status.textContent = 'Active';
                            
                            // Start periodic tracking - every 2 minutes
                            trackingInterval = setInterval(updateLocation, 120000);
                            
                            // Send initial location
                            sendLocation(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
                        },
                        function(error) {
                            alert('Error getting location: ' + error.message);
                        },
                        {
                            enableHighAccuracy: true,
                            timeout: 10000,
                            maximumAge: 120000 // 2 minutes
                        }
                    );
                } else {
                    alert('Geolocation is not supported by this browser.');
                }
            } else {
                // Stop tracking
                isTracking = false;
                button.innerHTML = '<i class="fas fa-play mr-2"></i>Start Tracking';
                button.className = 'bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors';
                status.textContent = 'Inactive';
                
                if (trackingInterval) {
                    clearInterval(trackingInterval);
                }
            }
        }
        
        // Update location
        function updateLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        sendLocation(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
                    },
                    function(error) {
                        console.error('Error updating location:', error);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 120000 // 2 minutes
                    }
                );
            }
        }
        
        // Send location to server
        function sendLocation(latitude, longitude, accuracy) {
            fetch('update_location.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    latitude: latitude,
                    longitude: longitude,
                    accuracy: accuracy
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update UI
                    document.getElementById('lastUpdate').textContent = new Date().toLocaleString();
                    document.getElementById('currentLocation').textContent = 
                        parseFloat(latitude).toFixed(6) + ', ' + parseFloat(longitude).toFixed(6);
                    
                    // Update map marker
                    if (currentMarker) {
                        map.removeLayer(currentMarker);
                    }
                    
                    currentMarker = L.marker([latitude, longitude])
                        .addTo(map)
                        .bindPopup(`
                            <div class="text-center">
                                <h3 class="font-bold text-blue-600">Your Location</h3>
                                <p class="text-xs text-gray-500">${new Date().toLocaleString()}</p>
                                <p class="text-xs text-gray-500">Accuracy: ${accuracy ? accuracy + 'm' : 'N/A'}</p>
                            </div>
                        `);
                    
                    // Center map on new location
                    map.setView([latitude, longitude], 15);
                    
                    // Add to history
                    addToHistory(latitude, longitude, accuracy);
                } else {
                    console.error('Error updating location:', data.message);
                }
            })
            .catch(error => {
                console.error('Error sending location:', error);
            });
        }
        
        // Add location to history
        function addToHistory(latitude, longitude, accuracy) {
            const historyDiv = document.getElementById('locationHistory');
            const historyItem = document.createElement('div');
            historyItem.className = 'tracking-card p-3 rounded-lg';
            historyItem.innerHTML = `
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div class="text-center sm:text-left">
                        <p class="font-semibold text-blue-400 text-sm">${new Date().toLocaleString()}</p>
                        <p class="text-xs text-gray-400 break-all">${parseFloat(latitude).toFixed(6)}, ${parseFloat(longitude).toFixed(6)}</p>
                        ${accuracy ? `<p class="text-xs text-gray-500">Accuracy: ${accuracy}m</p>` : ''}
                    </div>
                    <button onclick="centerOnLocation(${latitude}, ${longitude})" 
                            class="bg-blue-600 hover:bg-blue-700 px-3 py-2 rounded text-xs transition-colors self-center sm:self-auto">
                        <i class="fas fa-crosshairs mr-1"></i>Center
                    </button>
                </div>
            `;
            
            // Insert at the top
            historyDiv.insertBefore(historyItem, historyDiv.firstChild);
            
            // Keep only last 10 entries
            const items = historyDiv.children;
            if (items.length > 10) {
                historyDiv.removeChild(items[items.length - 1]);
            }
        }
        
        // Handle page visibility changes (background tracking)
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden && isTracking) {
                // Page became visible again, update location immediately
                updateLocation();
            }
        });
        
        // Handle page focus/blur (for mobile apps)
        window.addEventListener('focus', function() {
            if (isTracking) {
                updateLocation();
            }
        });
        
        // Register service worker for background tracking
        if ('serviceWorker' in navigator) {
            // Try the simplified service worker first
            navigator.serviceWorker.register('./gps-sw-simple.js')
                .then(registration => {
                    console.log('GPS Service Worker (simple) registered:', registration);
                })
                .catch(error => {
                    console.warn('Simple Service Worker failed, trying original:', error);
                    // Fallback to original service worker
                    return navigator.serviceWorker.register('./gps-sw.js')
                        .then(registration => {
                            console.log('GPS Service Worker (original) registered:', registration);
                        })
                        .catch(error2 => {
                            console.warn('Both Service Workers failed:', error2);
                        });
                });
        }
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            console.log('=== GPS PAGE LOADED ===');
            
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
            
            // Initialize GPS functionality
            initMap();
            document.getElementById('toggleTracking').addEventListener('click', toggleTracking);
            document.getElementById('fullscreenBtn').addEventListener('click', toggleFullscreen);
            
            // Start tracking automatically immediately when page loads
            startAutoTracking();
            
            // Mobile-specific optimizations
            if (window.innerWidth <= 768) {
                // Adjust map for mobile
                setTimeout(() => {
                    if (map) {
                        map.invalidateSize();
                    }
                }, 100);
                
                // Add touch-friendly interactions
                const buttons = document.querySelectorAll('button');
                buttons.forEach(button => {
                    button.addEventListener('touchstart', function() {
                        this.style.transform = 'scale(0.95)';
                    });
                    button.addEventListener('touchend', function() {
                        this.style.transform = 'scale(1)';
                    });
                });
                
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
