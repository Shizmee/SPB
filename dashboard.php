<?php
session_start();
require_once 'config/database.php';
require_once 'config/permissions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Get user's accessible modules
$accessibleModules = getUserAccessibleModules($_SESSION['user_id'], $pdo);

// Get statistics for all modules
$moduleStats = [];

// Fuel consumption statistics (for Reading Module)
$stmt = $pdo->query("SELECT SUM(fuel_consumed) as total_consumption FROM fuel_readings WHERE fuel_consumed > 0");
$totalConsumption = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT AVG(fuel_consumed) as avg_per_trip FROM fuel_readings WHERE fuel_consumed > 0");
$avgPerTrip = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) as active_vessels FROM vehicles WHERE status = 'active'");
$activeVessels = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) as this_month FROM fuel_readings WHERE MONTH(reading_date) = MONTH(CURRENT_DATE()) AND YEAR(reading_date) = YEAR(CURRENT_DATE())");
$thisMonth = $stmt->fetchColumn() ?: 0;

// Operator Module Statistics
if (in_array('call_log', $accessibleModules)) {
    $stmt = $pdo->query("SELECT COUNT(*) as total_calls FROM call_logs");
    $moduleStats['call_log'] = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as today_calls FROM call_logs WHERE call_date = CURRENT_DATE()");
    $moduleStats['call_log_today'] = $stmt->fetchColumn() ?: 0;
}

if (in_array('call_report', $accessibleModules)) {
    $stmt = $pdo->query("SELECT COUNT(*) as total_reports FROM call_logs WHERE call_details IS NOT NULL AND call_details != ''");
    $moduleStats['call_report'] = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as today_reports FROM call_logs WHERE call_date = CURRENT_DATE() AND call_details IS NOT NULL AND call_details != ''");
    $moduleStats['call_report_today'] = $stmt->fetchColumn() ?: 0;
}

// Reading Module Statistics
if (in_array('buggy_readings', $accessibleModules)) {
    $stmt = $pdo->query("SELECT COUNT(*) as total_readings FROM buggy_readings");
    $moduleStats['buggy_readings'] = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as today_readings FROM buggy_readings WHERE reading_date = CURRENT_DATE()");
    $moduleStats['buggy_readings_today'] = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT SUM(total_km) as total_km FROM buggy_readings");
    $moduleStats['buggy_total_km'] = $stmt->fetchColumn() ?: 0;
}

if (in_array('speedboat_readings', $accessibleModules)) {
    $stmt = $pdo->query("SELECT COUNT(*) as total_readings FROM speedboat_readings");
    $moduleStats['speedboat_readings'] = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as today_readings FROM speedboat_readings WHERE reading_date = CURRENT_DATE()");
    $moduleStats['speedboat_readings_today'] = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT SUM(total_pax) as total_pax FROM speedboat_readings");
    $moduleStats['speedboat_total_pax'] = $stmt->fetchColumn() ?: 0;
}

if (in_array('dhoni_readings', $accessibleModules)) {
    $stmt = $pdo->query("SELECT COUNT(*) as total_readings FROM dhoni_readings");
    $moduleStats['dhoni_readings'] = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as today_readings FROM dhoni_readings WHERE reading_date = CURRENT_DATE()");
    $moduleStats['dhoni_readings_today'] = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT SUM(total_pax) as total_pax FROM dhoni_readings");
    $moduleStats['dhoni_total_pax'] = $stmt->fetchColumn() ?: 0;
}

// Admin Module Statistics
if (in_array('users', $accessibleModules)) {
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
    $moduleStats['users'] = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as active_users FROM users WHERE status = 'active'");
    $moduleStats['active_users'] = $stmt->fetchColumn() ?: 0;
}

if (in_array('vehicles', $accessibleModules)) {
    $stmt = $pdo->query("SELECT COUNT(*) as total_vehicles FROM vehicles");
    $moduleStats['vehicles'] = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as active_vehicles FROM vehicles WHERE status = 'active'");
    $moduleStats['active_vehicles'] = $stmt->fetchColumn() ?: 0;
}

// Get recent activities for all modules
$recentActivities = [];

// Recent call logs
if (in_array('call_log', $accessibleModules)) {
    $stmt = $pdo->query("
        SELECT cl.*, u.username as operator_name 
        FROM call_logs cl 
        JOIN users u ON cl.operator_id = u.id 
        ORDER BY cl.call_date DESC, cl.call_received_time DESC 
        LIMIT 3
    ");
    $recentActivities['call_logs'] = $stmt->fetchAll();
}

// Recent readings
$stmt = $pdo->query("
    SELECT fr.*, v.vehicle_name, v.vehicle_type 
    FROM fuel_readings fr 
    JOIN vehicles v ON fr.vehicle_id = v.id 
    ORDER BY fr.reading_date DESC, fr.id DESC 
    LIMIT 3
");
$recentReadings = $stmt->fetchAll();

// Recent buggy readings
if (in_array('buggy_readings', $accessibleModules)) {
    $stmt = $pdo->query("
        SELECT br.*, v.vehicle_name 
        FROM buggy_readings br 
        JOIN vehicles v ON br.vehicle_id = v.id 
        ORDER BY br.reading_date DESC, br.id DESC 
        LIMIT 3
    ");
    $recentActivities['buggy_readings'] = $stmt->fetchAll();
}

// Recent speedboat readings
if (in_array('speedboat_readings', $accessibleModules)) {
    $stmt = $pdo->query("
        SELECT sr.*, sr.boat_name as vehicle_name 
        FROM speedboat_readings sr 
        ORDER BY sr.reading_date DESC, sr.id DESC 
        LIMIT 3
    ");
    $recentActivities['speedboat_readings'] = $stmt->fetchAll();
}

// Recent dhoni readings
if (in_array('dhoni_readings', $accessibleModules)) {
    $stmt = $pdo->query("
        SELECT dr.*, dr.boat_name as vehicle_name 
        FROM dhoni_readings dr 
        ORDER BY dr.reading_date DESC, dr.id DESC 
        LIMIT 3
    ");
    $recentActivities['dhoni_readings'] = $stmt->fetchAll();
}

// Get fleet overview
$stmt = $pdo->query("
    SELECT v.vehicle_type, COUNT(*) as count, SUM(fr.fuel_consumed) as total_fuel
    FROM vehicles v 
    LEFT JOIN fuel_readings fr ON v.id = fr.vehicle_id AND fr.fuel_consumed > 0
    WHERE v.status = 'active'
    GROUP BY v.vehicle_type
");
$fleetOverview = $stmt->fetchAll();

// Calculate percentage change (mock data for now)
$lastMonthConsumption = $totalConsumption * 0.88; // Mock calculation
$percentageChange = $lastMonthConsumption > 0 ? (($totalConsumption - $lastMonthConsumption) / $lastMonthConsumption) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fuel Scan Buddy - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dark-blue-theme.css" rel="stylesheet">
    <script src="assets/js/compat.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #0f172a 50%, #0f172a 100%);
            min-height: 100vh;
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
        .module-section {
            background: rgba(30, 58, 138, 0.1);
            border: 1px solid rgba(59, 130, 246, 0.2);
            border-radius: 12px;
            margin-bottom: 24px;
        }
        .module-header {
            background: rgba(59, 130, 246, 0.1);
            border-bottom: 1px solid rgba(59, 130, 246, 0.3);
            padding: 16px 20px;
            border-radius: 12px 12px 0 0;
        }
    </style>
</head>
<body>
    <?php $currentPage = 'dashboard'; include 'sidebar.php'; ?>
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">Dashboard</h1>
                    <p class="text-gray-200">
                        Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>! 
                        <span class="px-2 py-1 rounded-full text-xs ml-2 
                            <?php 
                            switch($_SESSION['role']) {
                                case 'manager': echo 'bg-red-500'; break;
                                case 'supervisor': echo 'bg-orange-500'; break;
                                case 'user': echo 'bg-blue-500'; break;
                                default: echo 'bg-gray-500';
                            }
                            ?>">
                            <?php echo ucfirst($_SESSION['role']); ?>
                        </span>
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-gray-300 text-sm">Last login: <?php echo date('M j, Y g:i A'); ?></p>
                </div>
            </div>
        </header>

        <!-- Overall Statistics Cards -->
        <div class="mx-6 mb-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Total Consumption -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Total Consumption</p>
                        <p class="text-2xl font-bold text-white"><?php echo number_format($totalConsumption, 1); ?>L</p>
                        <div class="flex items-center mt-2">
                            <i class="fas fa-arrow-up text-green-400 text-xs mr-1"></i>
                            <span class="text-green-400 text-xs">+<?php echo number_format($percentageChange, 0); ?>% from last month</span>
                        </div>
                    </div>
                    <div class="text-blue-400 text-3xl">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                </div>
            </div>

            <!-- Average per Trip -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Average per Trip</p>
                        <p class="text-2xl font-bold text-white"><?php echo number_format($avgPerTrip, 1); ?>L</p>
                        <p class="text-gray-300 text-xs mt-2">Across <?php echo $thisMonth; ?> readings</p>
                    </div>
                    <div class="text-green-400 text-3xl">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                </div>
            </div>

            <!-- Active Vessels -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Active Vessels</p>
                        <p class="text-2xl font-bold text-white"><?php echo $activeVessels; ?></p>
                        <p class="text-gray-300 text-xs mt-2">
                            <?php 
                            $boatCount = 0;
                            $buggyCount = 0;
                            foreach ($fleetOverview as $fleet) {
                                if ($fleet['vehicle_type'] == 'speedboat' || $fleet['vehicle_type'] == 'dhoni') {
                                    $boatCount += $fleet['count'];
                                } elseif ($fleet['vehicle_type'] == 'buggy') {
                                    $buggyCount += $fleet['count'];
                                }
                            }
                            echo $boatCount . ' boats, ' . $buggyCount . ' buggy';
                            ?>
                        </p>
                    </div>
                    <div class="text-purple-400 text-3xl">
                        <i class="fas fa-ship"></i>
                    </div>
                </div>
            </div>

            <!-- This Month -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">This Month</p>
                        <p class="text-2xl font-bold text-white"><?php echo $thisMonth; ?></p>
                        <p class="text-gray-300 text-xs mt-2">Total trips recorded</p>
                    </div>
                    <div class="text-yellow-400 text-3xl">
                        <i class="fas fa-calendar"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- GPS Tracking Widget -->
        <?php if (in_array('gps_tracking', $accessibleModules)): ?>
        <div class="mx-6 mb-6">
            <div class="module-section">
                <div class="module-header">
                    <div class="flex items-center">
                        <i class="fas fa-map-marker-alt text-purple-400 mr-3"></i>
                        <h2 class="text-xl font-bold text-white">GPS Tracking</h2>
                    </div>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <?php
                        // Get user's latest location
                        $stmt = $pdo->prepare("SELECT * FROM user_locations WHERE user_id = ? ORDER BY timestamp DESC LIMIT 1");
                        $stmt->execute([$_SESSION['user_id']]);
                        $latestLocation = $stmt->fetch();
                        ?>
                        
                        <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Tracking Status</p>
                                    <p class="text-xl font-bold text-white" id="gpsStatus">
                                        <?php echo $latestLocation ? 'Active' : 'Inactive'; ?>
                                    </p>
                                    <p class="text-gray-300 text-xs mt-1" id="gpsLastUpdate">
                                        <?php echo $latestLocation ? 'Last: ' . date('M j, g:i A', strtotime($latestLocation['timestamp'])) : 'Never tracked'; ?>
                                    </p>
                                </div>
                                <div class="text-purple-400 text-2xl">
                                    <i class="fas fa-location-arrow"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Current Location</p>
                                    <p class="text-lg font-bold text-white" id="gpsLocation">
                                        <?php echo $latestLocation ? number_format($latestLocation['latitude'], 4) . ', ' . number_format($latestLocation['longitude'], 4) : 'Unknown'; ?>
                                    </p>
                                    <p class="text-gray-300 text-xs mt-1">
                                        <?php echo $latestLocation && $latestLocation['accuracy'] ? 'Accuracy: ' . $latestLocation['accuracy'] . 'm' : ''; ?>
                                    </p>
                                </div>
                                <div class="text-green-400 text-2xl">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Quick Actions</p>
                                                                         <div class="flex space-x-2 mt-2">
                                         <button onclick="startGPSTracking()" class="bg-blue-600 hover:bg-blue-700 px-3 py-1 rounded text-xs transition-colors">
                                             <i class="fas fa-play mr-1"></i>Start
                                         </button>
                                         <button onclick="stopGPSTracking()" class="bg-red-600 hover:bg-red-700 px-3 py-1 rounded text-xs transition-colors">
                                             <i class="fas fa-stop mr-1"></i>Stop
                                         </button>
                                         <button onclick="testGPSNow()" class="bg-yellow-600 hover:bg-yellow-700 px-3 py-1 rounded text-xs transition-colors">
                                             <i class="fas fa-satellite mr-1"></i>Test
                                         </button>
                                         <a href="gps_tracking.php" class="bg-purple-600 hover:bg-purple-700 px-3 py-1 rounded text-xs transition-colors inline-block">
                                             <i class="fas fa-map mr-1"></i>View
                                         </a>
                                     </div>
                                </div>
                                <div class="text-yellow-400 text-2xl">
                                    <i class="fas fa-cog"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Module Sections -->
        <div class="mx-6 space-y-6">
            
            <!-- Operator Module -->
            <?php if (in_array('call_log', $accessibleModules) || in_array('call_report', $accessibleModules)): ?>
            <div class="module-section">
                <div class="module-header">
                    <div class="flex items-center">
                        <i class="fas fa-phone text-blue-400 mr-3"></i>
                        <h2 class="text-xl font-bold text-white">Operator Module</h2>
                    </div>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                        <?php if (in_array('call_log', $accessibleModules)): ?>
                        <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Total Calls</p>
                                    <p class="text-xl font-bold text-white"><?php echo $moduleStats['call_log']; ?></p>
                                    <p class="text-gray-300 text-xs mt-1"><?php echo $moduleStats['call_log_today']; ?> today</p>
                                </div>
                                <div class="text-blue-400 text-2xl">
                                    <i class="fas fa-phone"></i>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('call_report', $accessibleModules)): ?>
                        <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Call Reports</p>
                                    <p class="text-xl font-bold text-white"><?php echo $moduleStats['call_report']; ?></p>
                                    <p class="text-gray-300 text-xs mt-1"><?php echo $moduleStats['call_report_today']; ?> today</p>
                                </div>
                                <div class="text-green-400 text-2xl">
                                    <i class="fas fa-file-alt"></i>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (isset($recentActivities['call_logs']) && !empty($recentActivities['call_logs'])): ?>
                    <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                        <h3 class="text-white font-medium mb-3">Recent Call Logs</h3>
                        <div class="space-y-2">
                            <?php foreach (array_slice($recentActivities['call_logs'], 0, 3) as $call): ?>
                            <div class="flex items-center justify-between p-2 bg-white bg-opacity-5 rounded">
                                <div>
                                    <p class="text-white text-sm">Room <?php echo htmlspecialchars($call['room_number']); ?></p>
                                    <p class="text-gray-300 text-xs"><?php echo date('M j, Y', strtotime($call['call_date'])); ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-white text-sm"><?php echo htmlspecialchars($call['operator_name']); ?></p>
                                    <p class="text-gray-300 text-xs"><?php echo $call['call_received_time']; ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Reading Module -->
            <?php if (in_array('buggy_readings', $accessibleModules) || in_array('speedboat_readings', $accessibleModules) || in_array('dhoni_readings', $accessibleModules)): ?>
            <div class="module-section">
                <div class="module-header">
                    <div class="flex items-center">
                        <i class="fas fa-clipboard-list text-green-400 mr-3"></i>
                        <h2 class="text-xl font-bold text-white">Reading Module</h2>
                    </div>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                        <?php if (in_array('buggy_readings', $accessibleModules)): ?>
                        <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Buggy Readings</p>
                                    <p class="text-xl font-bold text-white"><?php echo $moduleStats['buggy_readings']; ?></p>
                                    <p class="text-gray-300 text-xs mt-1"><?php echo $moduleStats['buggy_readings_today']; ?> today</p>
                                    <p class="text-gray-300 text-xs"><?php echo number_format($moduleStats['buggy_total_km'], 1); ?> km total</p>
                                </div>
                                <div class="text-blue-400 text-2xl">
                                    <i class="fas fa-car"></i>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('speedboat_readings', $accessibleModules)): ?>
                        <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Speedboat Readings</p>
                                    <p class="text-xl font-bold text-white"><?php echo $moduleStats['speedboat_readings']; ?></p>
                                    <p class="text-gray-300 text-xs mt-1"><?php echo $moduleStats['speedboat_readings_today']; ?> today</p>
                                    <p class="text-gray-300 text-xs"><?php echo number_format($moduleStats['speedboat_total_pax']); ?> pax total</p>
                                </div>
                                <div class="text-purple-400 text-2xl">
                                    <i class="fas fa-ship"></i>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('dhoni_readings', $accessibleModules)): ?>
                        <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Dhoni Readings</p>
                                    <p class="text-xl font-bold text-white"><?php echo $moduleStats['dhoni_readings']; ?></p>
                                    <p class="text-gray-300 text-xs mt-1"><?php echo $moduleStats['dhoni_readings_today']; ?> today</p>
                                    <p class="text-gray-300 text-xs"><?php echo number_format($moduleStats['dhoni_total_pax']); ?> pax total</p>
                                </div>
                                <div class="text-green-400 text-2xl">
                                    <i class="fas fa-anchor"></i>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Recent Readings -->
                    <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                        <h3 class="text-white font-medium mb-3">Recent Readings</h3>
                        <div class="space-y-2">
                            <?php if (empty($recentReadings)): ?>
                                <p class="text-gray-300 text-center py-4">No recent readings found</p>
                            <?php else: ?>
                                <?php foreach ($recentReadings as $reading): ?>
                                    <div class="flex items-center justify-between p-2 bg-white bg-opacity-5 rounded">
                                        <div class="flex items-center">
                                            <div class="w-3 h-3 rounded-full mr-3 
                                                <?php echo $reading['vehicle_type'] == 'buggy' ? 'bg-blue-500' : 
                                                      ($reading['vehicle_type'] == 'dhoni' ? 'bg-green-500' : 'bg-purple-500'); ?>">
                                            </div>
                                            <div>
                                                <p class="text-white text-sm"><?php echo ucfirst($reading['vehicle_type']); ?></p>
                                                <p class="text-gray-300 text-xs"><?php echo date('M j, Y', strtotime($reading['reading_date'])); ?></p>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <span class="px-2 py-1 rounded-full text-xs 
                                                <?php echo $reading['vehicle_type'] == 'buggy' ? 'bg-orange-500' : 
                                                      ($reading['vehicle_type'] == 'dhoni' ? 'bg-blue-500' : 'bg-orange-500'); ?>">
                                                <?php echo $reading['vehicle_type'] == 'dhoni' ? 'diesel' : 'petrol'; ?>
                                            </span>
                                            <p class="text-white text-sm mt-1"><?php echo number_format($reading['fuel_consumed'], 1); ?>L consumed</p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Report Module -->
            <?php if (in_array('buggy_reports', $accessibleModules) || in_array('speedboat_reports', $accessibleModules) || in_array('dhoni_reports', $accessibleModules)): ?>
            <div class="module-section">
                <div class="module-header">
                    <div class="flex items-center">
                        <i class="fas fa-chart-bar text-orange-400 mr-3"></i>
                        <h2 class="text-xl font-bold text-white">Report Module</h2>
                    </div>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <?php if (in_array('buggy_reports', $accessibleModules)): ?>
                        <a href="buggy_reports.php" class="bg-white bg-opacity-5 p-4 rounded-lg hover:bg-opacity-10 transition-colors">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Buggy Reports</p>
                                    <p class="text-white font-medium">View Reports</p>
                                    <p class="text-gray-300 text-xs mt-1">Fuel consumption & usage</p>
                                </div>
                                <div class="text-blue-400 text-2xl">
                                    <i class="fas fa-car"></i>
                                </div>
                            </div>
                        </a>
                        <?php endif; ?>
                        
                        <?php if (in_array('speedboat_reports', $accessibleModules)): ?>
                        <a href="speedboat_reports.php" class="bg-white bg-opacity-5 p-4 rounded-lg hover:bg-opacity-10 transition-colors">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Speedboat Reports</p>
                                    <p class="text-white font-medium">View Reports</p>
                                    <p class="text-gray-300 text-xs mt-1">Trip details & fuel usage</p>
                                </div>
                                <div class="text-purple-400 text-2xl">
                                    <i class="fas fa-ship"></i>
                                </div>
                            </div>
                        </a>
                        <?php endif; ?>
                        
                        <?php if (in_array('dhoni_reports', $accessibleModules)): ?>
                        <a href="dhoni_reports.php" class="bg-white bg-opacity-5 p-4 rounded-lg hover:bg-opacity-10 transition-colors">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Dhoni Reports</p>
                                    <p class="text-white font-medium">View Reports</p>
                                    <p class="text-gray-300 text-xs mt-1">Passenger & fuel data</p>
                                </div>
                                <div class="text-green-400 text-2xl">
                                    <i class="fas fa-anchor"></i>
                                </div>
                            </div>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Admin Module -->
            <?php if (in_array('users', $accessibleModules) || in_array('vehicles', $accessibleModules) || in_array('add_user', $accessibleModules) || in_array('user_rights', $accessibleModules)): ?>
            <div class="module-section">
                <div class="module-header">
                    <div class="flex items-center">
                        <i class="fas fa-user-cog text-red-400 mr-3"></i>
                        <h2 class="text-xl font-bold text-white">Admin Module</h2>
                    </div>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                        <?php if (in_array('users', $accessibleModules)): ?>
                        <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Total Users</p>
                                    <p class="text-xl font-bold text-white"><?php echo $moduleStats['users']; ?></p>
                                    <p class="text-gray-300 text-xs mt-1"><?php echo $moduleStats['active_users']; ?> active</p>
                                </div>
                                <div class="text-blue-400 text-2xl">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('vehicles', $accessibleModules)): ?>
                        <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Total Vehicles</p>
                                    <p class="text-xl font-bold text-white"><?php echo $moduleStats['vehicles']; ?></p>
                                    <p class="text-gray-300 text-xs mt-1"><?php echo $moduleStats['active_vehicles']; ?> active</p>
                                </div>
                                <div class="text-green-400 text-2xl">
                                    <i class="fas fa-car"></i>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('add_user', $accessibleModules)): ?>
                        <a href="add_user.php" class="bg-white bg-opacity-5 p-4 rounded-lg hover:bg-opacity-10 transition-colors">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">Add User</p>
                                    <p class="text-white font-medium">Create New User</p>
                                    <p class="text-gray-300 text-xs mt-1">With permissions</p>
                                </div>
                                <div class="text-purple-400 text-2xl">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                            </div>
                        </a>
                        <?php endif; ?>
                        
                        <?php if (in_array('user_rights', $accessibleModules)): ?>
                        <a href="user_rights.php" class="bg-white bg-opacity-5 p-4 rounded-lg hover:bg-opacity-10 transition-colors">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-300 text-sm">User Rights</p>
                                    <p class="text-white font-medium">Manage Permissions</p>
                                    <p class="text-gray-300 text-xs mt-1">Module access</p>
                                </div>
                                <div class="text-red-400 text-2xl">
                                    <i class="fas fa-user-shield"></i>
                                </div>
                            </div>
                        </a>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Fleet Overview -->
                    <div class="bg-white bg-opacity-5 p-4 rounded-lg">
                        <h3 class="text-white font-medium mb-3">Fleet Overview</h3>
                        <div class="space-y-2">
                            <?php if (empty($fleetOverview)): ?>
                                <p class="text-gray-300 text-center py-4">No fleet data available</p>
                            <?php else: ?>
                                <?php foreach ($fleetOverview as $fleet): ?>
                                    <div class="flex items-center justify-between p-2 bg-white bg-opacity-5 rounded">
                                        <div class="flex items-center">
                                            <i class="fas fa-ship text-blue-400 mr-3"></i>
                                            <div>
                                                <p class="text-white text-sm">
                                                    <?php 
                                                    if ($fleet['vehicle_type'] == 'speedboat') echo 'Speed Boats';
                                                    elseif ($fleet['vehicle_type'] == 'dhoni') echo 'Dhonis';
                                                    else echo ucfirst($fleet['vehicle_type']) . 's';
                                                    ?>
                                                </p>
                                                <p class="text-gray-300 text-xs"><?php echo $fleet['count']; ?> active vessels</p>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-white text-sm"><?php echo number_format($fleet['total_fuel'] ?: 0, 1); ?>L total fuel</p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions based on Role -->
        <?php if (in_array($_SESSION['role'], ['manager', 'supervisor'])): ?>
        <div class="mx-6 mb-8">
            <div class="glass-card p-6 rounded-xl">
                <div class="flex items-center mb-4">
                    <i class="fas fa-bolt text-yellow-400 mr-3"></i>
                    <h2 class="text-xl font-bold text-white">Quick Actions</h2>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <?php if (in_array('buggy_readings', $accessibleModules)): ?>
                    <a href="buggy_readings.php" class="flex items-center p-4 bg-white bg-opacity-5 rounded-lg hover:bg-opacity-10 transition-colors">
                        <i class="fas fa-car text-blue-400 mr-3"></i>
                        <div>
                            <p class="text-white font-medium">Buggy Readings</p>
                            <p class="text-gray-300 text-sm">Enter new readings</p>
                        </div>
                    </a>
                    <?php endif; ?>
                    
                    <?php if (in_array('speedboat_readings', $accessibleModules)): ?>
                    <a href="speedboat_readings.php" class="flex items-center p-4 bg-white bg-opacity-5 rounded-lg hover:bg-opacity-10 transition-colors">
                        <i class="fas fa-ship text-purple-400 mr-3"></i>
                        <div>
                            <p class="text-white font-medium">Speedboat Readings</p>
                            <p class="text-gray-300 text-sm">Enter new readings</p>
                        </div>
                    </a>
                    <?php endif; ?>
                    
                    <?php if (in_array('dhoni_readings', $accessibleModules)): ?>
                    <a href="dhoni_readings.php" class="flex items-center p-4 bg-white bg-opacity-5 rounded-lg hover:bg-opacity-10 transition-colors">
                        <i class="fas fa-anchor text-green-400 mr-3"></i>
                        <div>
                            <p class="text-white font-medium">Dhoni Readings</p>
                            <p class="text-gray-300 text-sm">Enter new readings</p>
                        </div>
                    </a>
                    <?php endif; ?>
                    
                    <?php if (in_array('call_log', $accessibleModules)): ?>
                    <a href="call_log.php" class="flex items-center p-4 bg-white bg-opacity-5 rounded-lg hover:bg-opacity-10 transition-colors">
                        <i class="fas fa-phone text-blue-400 mr-3"></i>
                        <div>
                            <p class="text-white font-medium">Call Log</p>
                            <p class="text-gray-300 text-sm">Log new calls</p>
                        </div>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="assets/js/sidebar.js"></script>
    
    <!-- GPS Tracking JavaScript -->
    <?php if (in_array('gps_tracking', $accessibleModules)): ?>
    <script>
        let gpsTrackingInterval;
        let isGPSTracking = false;
        
        // Start GPS tracking automatically
        function startAutoGPSTracking() {
            console.log('Attempting to start auto GPS tracking...');
            
            if (navigator.geolocation) {
                console.log('Geolocation is supported, requesting permission...');
                
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        console.log('GPS permission granted, starting tracking...');
                        isGPSTracking = true;
                        document.getElementById('gpsStatus').textContent = 'Active';
                        document.getElementById('gpsStatus').className = 'text-xl font-bold text-green-400';
                        
                        // Start periodic tracking - every 2 minutes (120000ms)
                        gpsTrackingInterval = setInterval(updateGPSLocation, 120000);
                        
                        // Send initial location
                        sendGPSLocation(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
                        
                        console.log('Dashboard GPS tracking started - updates every 2 minutes');
                        console.log('Initial location:', position.coords.latitude, position.coords.longitude);
                    },
                    function(error) {
                        console.error('Error starting auto GPS tracking:', error);
                        console.error('Error code:', error.code);
                        console.error('Error message:', error.message);
                        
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
                        document.getElementById('gpsStatus').textContent = 'Error';
                        document.getElementById('gpsStatus').className = 'text-xl font-bold text-red-400';
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 15000, // Increased timeout to 15 seconds
                        maximumAge: 120000 // 2 minutes
                    }
                );
            } else {
                console.error('Geolocation is not supported by this browser');
                document.getElementById('gpsStatus').textContent = 'Not Supported';
                document.getElementById('gpsStatus').className = 'text-xl font-bold text-red-400';
            }
        }
        
        // Start GPS tracking manually
        function startGPSTracking() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        isGPSTracking = true;
                        document.getElementById('gpsStatus').textContent = 'Active';
                        document.getElementById('gpsStatus').className = 'text-xl font-bold text-green-400';
                        
                        // Start periodic tracking - every 2 minutes
                        gpsTrackingInterval = setInterval(updateGPSLocation, 120000);
                        
                        // Send initial location
                        sendGPSLocation(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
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
        
        // Stop GPS tracking
        function stopGPSTracking() {
            isGPSTracking = false;
            document.getElementById('gpsStatus').textContent = 'Inactive';
            document.getElementById('gpsStatus').className = 'text-xl font-bold text-red-400';
            
            if (gpsTrackingInterval) {
                clearInterval(gpsTrackingInterval);
            }
        }
        
        // Update GPS location
        function updateGPSLocation() {
            console.log('Updating GPS location...');
            
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        console.log('New location received:', position.coords.latitude, position.coords.longitude);
                        sendGPSLocation(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
                    },
                    function(error) {
                        console.error('Error updating GPS location:', error);
                        console.error('Error code:', error.code);
                        console.error('Error message:', error.message);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 15000, // Increased timeout
                        maximumAge: 120000 // 2 minutes
                    }
                );
            }
        }
        
        // Send GPS location to server
        function sendGPSLocation(latitude, longitude, accuracy) {
            console.log('Sending location to server:', latitude, longitude, accuracy);
            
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
                    console.log('Location successfully sent to server');
                    // Update UI
                    document.getElementById('gpsLastUpdate').textContent = 'Last: ' + new Date().toLocaleString();
                    document.getElementById('gpsLocation').textContent = 
                        parseFloat(latitude).toFixed(4) + ', ' + parseFloat(longitude).toFixed(4);
                } else {
                    console.error('Server error updating GPS location:', data.message);
                }
            })
            .catch(error => {
                console.error('Network error sending GPS location:', error);
            });
        }
        
        // Handle page visibility changes (background tracking)
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden && isGPSTracking) {
                // Page became visible again, update location immediately
                updateGPSLocation();
            }
        });
        
        // Handle page focus/blur (for mobile apps)
        window.addEventListener('focus', function() {
            if (isGPSTracking) {
                updateGPSLocation();
            }
        });
        
        // Test GPS function
        function testGPSNow() {
            console.log('Manual GPS test triggered...');
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        console.log('Test location received:', position.coords.latitude, position.coords.longitude);
                        sendGPSLocation(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
                        alert('GPS Test successful! Location: ' + position.coords.latitude + ', ' + position.coords.longitude);
                    },
                    function(error) {
                        console.error('GPS test failed:', error);
                        alert('GPS Test failed: ' + error.message);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 0 // Force fresh location
                    }
                );
            } else {
                alert('Geolocation is not supported by this browser.');
            }
        }
        
        // Start auto tracking when page loads
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded, starting auto GPS tracking...');
            // Start tracking automatically immediately when page loads
            startAutoGPSTracking();
        });
    </script>
    <?php endif; ?>
</body>
</html>
