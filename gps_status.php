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
if (!currentUserHasAccess('gps_tracking')) {
    header('Location: dashboard.php');
    exit();
}

// Get user's latest location
$stmt = $pdo->prepare("
    SELECT * FROM user_locations 
    WHERE user_id = ? 
    ORDER BY timestamp DESC 
    LIMIT 1
");
$stmt->execute([$_SESSION['user_id']]);
$latestLocation = $stmt->fetch();

// Get total location records for this user
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total_records 
    FROM user_locations 
    WHERE user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$totalRecords = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GPS Status - Transport System</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #1e40af 100%);
            min-height: 100vh;
        }
        .status-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
    </style>
</head>
<body class="text-white min-h-screen p-6">
    <div class="max-w-4xl mx-auto">
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold mb-4">
                <i class="fas fa-map-marker-alt text-blue-400 mr-3"></i>
                GPS Tracking Status
            </h1>
            <p class="text-gray-300">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <!-- Current Status -->
            <div class="status-card p-6 rounded-lg">
                <div class="flex items-center mb-4">
                    <div class="p-3 rounded-full bg-blue-500 bg-opacity-20">
                        <i class="fas fa-signal text-blue-400 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold">Current Status</h3>
                        <p class="text-sm text-gray-400">GPS Tracking</p>
                    </div>
                </div>
                <div class="text-center">
                    <p class="text-2xl font-bold text-green-400">
                        <?php echo $latestLocation ? 'Active' : 'Inactive'; ?>
                    </p>
                    <p class="text-sm text-gray-400 mt-2">
                        <?php echo $latestLocation ? 'Last update: ' . date('M j, g:i A', strtotime($latestLocation['timestamp'])) : 'No location data'; ?>
                    </p>
                </div>
            </div>

            <!-- Total Records -->
            <div class="status-card p-6 rounded-lg">
                <div class="flex items-center mb-4">
                    <div class="p-3 rounded-full bg-green-500 bg-opacity-20">
                        <i class="fas fa-database text-green-400 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold">Total Records</h3>
                        <p class="text-sm text-gray-400">Location History</p>
                    </div>
                </div>
                <div class="text-center">
                    <p class="text-2xl font-bold text-green-400"><?php echo $totalRecords; ?></p>
                    <p class="text-sm text-gray-400 mt-2">Location entries</p>
                </div>
            </div>

            <!-- Permissions -->
            <div class="status-card p-6 rounded-lg">
                <div class="flex items-center mb-4">
                    <div class="p-3 rounded-full bg-purple-500 bg-opacity-20">
                        <i class="fas fa-user-shield text-purple-400 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold">Permissions</h3>
                        <p class="text-sm text-gray-400">Access Level</p>
                    </div>
                </div>
                <div class="text-center">
                    <p class="text-2xl font-bold text-purple-400"><?php echo ucfirst($_SESSION['role']); ?></p>
                    <p class="text-sm text-gray-400 mt-2">GPS tracking enabled</p>
                </div>
            </div>
        </div>

        <!-- Latest Location Details -->
        <?php if ($latestLocation): ?>
        <div class="status-card p-6 rounded-lg mb-8">
            <h3 class="text-xl font-semibold mb-4">
                <i class="fas fa-map-marker-alt mr-2"></i>Latest Location
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <p class="text-gray-400 text-sm">Latitude</p>
                    <p class="text-lg font-semibold"><?php echo number_format($latestLocation['latitude'], 6); ?></p>
                </div>
                <div>
                    <p class="text-gray-400 text-sm">Longitude</p>
                    <p class="text-lg font-semibold"><?php echo number_format($latestLocation['longitude'], 6); ?></p>
                </div>
                <div>
                    <p class="text-gray-400 text-sm">Accuracy</p>
                    <p class="text-lg font-semibold"><?php echo $latestLocation['accuracy'] ? $latestLocation['accuracy'] . 'm' : 'N/A'; ?></p>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-gray-600">
                <p class="text-gray-400 text-sm">Timestamp</p>
                <p class="text-lg font-semibold"><?php echo date('F j, Y g:i:s A', strtotime($latestLocation['timestamp'])); ?></p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="status-card p-6 rounded-lg">
            <h3 class="text-xl font-semibold mb-4">
                <i class="fas fa-cogs mr-2"></i>Quick Actions
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="gps_tracking.php" class="bg-blue-600 hover:bg-blue-700 p-4 rounded-lg text-center transition-colors">
                    <i class="fas fa-map text-2xl mb-2"></i>
                    <p class="font-semibold">View Map</p>
                    <p class="text-sm text-gray-300">Interactive tracking</p>
                </a>
                <a href="dashboard.php" class="bg-green-600 hover:bg-green-700 p-4 rounded-lg text-center transition-colors">
                    <i class="fas fa-tachometer-alt text-2xl mb-2"></i>
                    <p class="font-semibold">Dashboard</p>
                    <p class="text-sm text-gray-300">Main dashboard</p>
                </a>
                <button onclick="testGPS()" class="bg-purple-600 hover:bg-purple-700 p-4 rounded-lg text-center transition-colors">
                    <i class="fas fa-satellite text-2xl mb-2"></i>
                    <p class="font-semibold">Test GPS</p>
                    <p class="text-sm text-gray-300">Get current location</p>
                </button>
            </div>
        </div>
    </div>

    <script>
        function testGPS() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        // Send location to server
                        fetch('update_location.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                latitude: position.coords.latitude,
                                longitude: position.coords.longitude,
                                accuracy: position.coords.accuracy
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert('GPS test successful! Location updated.');
                                location.reload();
                            } else {
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(error => {
                            alert('Error sending location: ' + error.message);
                        });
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
        }
    </script>
</body>
</html>
