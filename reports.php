<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Get filter parameters
$vehicle_type = $_GET['vehicle_type'] ?? '';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$report_type = $_GET['report_type'] ?? 'daily';

// Build WHERE clause for filters
$where_conditions = [];
$params = [];

if ($vehicle_type) {
    $where_conditions[] = "v.vehicle_type = ?";
    $params[] = $vehicle_type;
}

if ($start_date && $end_date) {
    $where_conditions[] = "fr.reading_date BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get summary statistics
$summary_query = "
    SELECT 
        COUNT(DISTINCT v.id) as total_vehicles,
        COUNT(fr.id) as total_readings,
        SUM(fr.fuel_consumed) as total_consumed,
        AVG(fr.fuel_consumed) as avg_consumed
    FROM vehicles v
    LEFT JOIN fuel_readings fr ON v.id = fr.vehicle_id $where_clause
";

$stmt = $pdo->prepare($summary_query);
$stmt->execute($params);
$summary = $stmt->fetch();

// Get daily consumption data
$daily_query = "
    SELECT 
        fr.reading_date,
        SUM(fr.fuel_consumed) as daily_consumed,
        COUNT(fr.id) as readings_count
    FROM fuel_readings fr
    JOIN vehicles v ON fr.vehicle_id = v.id
    $where_clause
    GROUP BY fr.reading_date
    ORDER BY fr.reading_date DESC
    LIMIT 30
";

$stmt = $pdo->prepare($daily_query);
$stmt->execute($params);
$daily_data = $stmt->fetchAll();

// Get vehicle type breakdown
$vehicle_breakdown_query = "
    SELECT 
        v.vehicle_type,
        COUNT(DISTINCT v.id) as vehicle_count,
        SUM(fr.fuel_consumed) as total_consumed,
        AVG(fr.fuel_consumed) as avg_consumed
    FROM vehicles v
    LEFT JOIN fuel_readings fr ON v.id = fr.vehicle_id $where_clause
    GROUP BY v.vehicle_type
    ORDER BY total_consumed DESC
";

$stmt = $pdo->prepare($vehicle_breakdown_query);
$stmt->execute($params);
$vehicle_breakdown = $stmt->fetchAll();

// Get top consuming vehicles
$top_vehicles_query = "
    SELECT 
        v.vehicle_name,
        v.vehicle_type,
        SUM(fr.fuel_consumed) as total_consumed,
        COUNT(fr.id) as readings_count
    FROM vehicles v
    LEFT JOIN fuel_readings fr ON v.id = fr.vehicle_id $where_clause
    GROUP BY v.id, v.vehicle_name, v.vehicle_type
    HAVING total_consumed > 0
    ORDER BY total_consumed DESC
    LIMIT 10
";

$stmt = $pdo->prepare($top_vehicles_query);
$stmt->execute($params);
$top_vehicles = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fuel Scan Buddy - Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #1e40af 100%);
            min-height: 100vh;
        }
        .glass-card {
            background: rgba(30, 58, 138, 0.15);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(59, 130, 246, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }
        .glass-card:hover {
            border-color: rgba(59, 130, 246, 0.5);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.4);
        }
        .sidebar {
            transition: transform 0.3s ease;
        }
        .report-card {
            background: rgba(30, 58, 138, 0.2);
            border: 1px solid rgba(59, 130, 246, 0.4);
            transition: all 0.3s ease;
        }
        .report-card:hover {
            background: rgba(30, 58, 138, 0.3);
            border-color: rgba(59, 130, 246, 0.6);
            transform: translateY(-2px);
        }
        .filter-card {
            background: rgba(30, 58, 138, 0.25);
            border: 1px solid rgba(59, 130, 246, 0.5);
        }
        
        /* Chart Container Styles */
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        .chart-container canvas {
            max-height: 100%;
            max-width: 100%;
        }
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.open {
                transform: translateX(0);
            }
        }
    </style>
</head>
<body>
    <?php $currentPage = 'reports'; include 'sidebar.php'; ?>
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">Reports & Analytics</h1>
                    <p class="text-gray-200">Fuel consumption insights and statistics</p>
                </div>
            </div>
        </header>

        <!-- Filters -->
        <div class="mx-6 mb-6">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Filters</h2>
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Vehicle Type</label>
                        <select name="vehicle_type" class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                            <option value="">All Types</option>
                            <option value="buggy" <?php echo $vehicle_type == 'buggy' ? 'selected' : ''; ?>>Buggy</option>
                            <option value="dhoni" <?php echo $vehicle_type == 'dhoni' ? 'selected' : ''; ?>>Dhoni</option>
                            <option value="speedboat" <?php echo $vehicle_type == 'speedboat' ? 'selected' : ''; ?>>Speedboat</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Start Date</label>
                        <input type="date" name="start_date" value="<?php echo $start_date; ?>"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">End Date</label>
                        <input type="date" name="end_date" value="<?php echo $end_date; ?>"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" class="w-full bg-blue-500 hover:bg-blue-600 text-white py-2 px-4 rounded-lg transition-colors">
                            <i class="fas fa-filter mr-2"></i>Apply Filters
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reports Navigation -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Vehicle-Specific Reports</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a href="buggy_reports.php" class="p-4 bg-white bg-opacity-10 rounded-lg hover:bg-opacity-20 transition-colors text-center">
                        <i class="fas fa-car text-3xl text-blue-400 mb-2"></i>
                        <h3 class="text-white font-semibold">Buggy Reports</h3>
                        <p class="text-gray-300 text-sm">Detailed analytics for buggy vehicles</p>
                    </a>
                    <a href="dhoni_reports.php" class="p-4 bg-white bg-opacity-10 rounded-lg hover:bg-opacity-20 transition-colors text-center">
                        <i class="fas fa-ship text-3xl text-green-400 mb-2"></i>
                        <h3 class="text-white font-semibold">Dhoni Reports</h3>
                        <p class="text-gray-300 text-sm">Detailed analytics for dhoni vessels</p>
                    </a>
                    <a href="speedboat_reports.php" class="p-4 bg-white bg-opacity-10 rounded-lg hover:bg-opacity-20 transition-colors text-center">
                        <i class="fas fa-water text-3xl text-purple-400 mb-2"></i>
                        <h3 class="text-white font-semibold">Speedboat Reports</h3>
                        <p class="text-gray-300 text-sm">Detailed analytics for speedboat vessels</p>
                    </a>
                </div>
            </div>
        </div>

        <!-- Summary Statistics -->
        <div class="mx-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div class="glass-card p-6 text-center">
                    <i class="fas fa-car text-3xl text-blue-300 mb-3"></i>
                    <h3 class="text-2xl font-bold text-white"><?php echo $summary['total_vehicles']; ?></h3>
                    <p class="text-gray-200">Total Vehicles</p>
                </div>
                
                <div class="glass-card p-6 text-center">
                    <i class="fas fa-gas-pump text-3xl text-green-300 mb-3"></i>
                    <h3 class="text-2xl font-bold text-white"><?php echo $summary['total_readings']; ?></h3>
                    <p class="text-gray-200">Total Readings</p>
                </div>
                
                <div class="glass-card p-6 text-center">
                    <i class="fas fa-tint text-3xl text-red-300 mb-3"></i>
                    <h3 class="text-2xl font-bold text-white"><?php echo number_format($summary['total_consumed'] ?? 0, 2); ?></h3>
                    <p class="text-gray-200">Total Consumed (L)</p>
                </div>
                
                <div class="glass-card p-6 text-center">
                    <i class="fas fa-chart-line text-3xl text-yellow-300 mb-3"></i>
                    <h3 class="text-2xl font-bold text-white"><?php echo number_format($summary['avg_consumed'] ?? 0, 2); ?></h3>
                    <p class="text-gray-200">Avg per Reading (L)</p>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="mx-6 mb-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Daily Consumption Chart -->
                <div class="glass-card p-6">
                    <h3 class="text-xl font-bold text-white mb-4">Daily Fuel Consumption</h3>
                    <div class="chart-container">
                        <canvas id="dailyChart"></canvas>
                    </div>
                </div>
                
                <!-- Vehicle Type Breakdown -->
                <div class="glass-card p-6">
                    <h3 class="text-xl font-bold text-white mb-4">Consumption by Vehicle Type</h3>
                    <div class="chart-container">
                        <canvas id="vehicleTypeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Tables Row -->
        <div class="mx-6 mb-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Vehicle Type Breakdown Table -->
                <div class="glass-card p-6">
                    <h3 class="text-xl font-bold text-white mb-4">Vehicle Type Breakdown</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-white">
                            <thead>
                                <tr class="border-b border-white border-opacity-20">
                                    <th class="text-left p-2">Type</th>
                                    <th class="text-left p-2">Count</th>
                                    <th class="text-left p-2">Total Consumed</th>
                                    <th class="text-left p-2">Average</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehicle_breakdown as $breakdown): ?>
                                    <tr class="border-b border-white border-opacity-10">
                                        <td class="p-2">
                                            <span class="px-2 py-1 rounded-full text-xs 
                                                <?php echo $breakdown['vehicle_type'] == 'buggy' ? 'bg-blue-500' : 
                                                      ($breakdown['vehicle_type'] == 'dhoni' ? 'bg-green-500' : 'bg-purple-500'); ?>">
                                                <?php echo ucfirst($breakdown['vehicle_type']); ?>
                                            </span>
                                        </td>
                                        <td class="p-2"><?php echo $breakdown['vehicle_count']; ?></td>
                                        <td class="p-2"><?php echo number_format($breakdown['total_consumed'] ?? 0, 2); ?>L</td>
                                        <td class="p-2"><?php echo number_format($breakdown['avg_consumed'] ?? 0, 2); ?>L</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Top Consuming Vehicles -->
                <div class="glass-card p-6">
                    <h3 class="text-xl font-bold text-white mb-4">Top Consuming Vehicles</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-white">
                            <thead>
                                <tr class="border-b border-white border-opacity-20">
                                    <th class="text-left p-2">Vehicle</th>
                                    <th class="text-left p-2">Type</th>
                                    <th class="text-left p-2">Total Consumed</th>
                                    <th class="text-left p-2">Readings</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_vehicles as $vehicle): ?>
                                    <tr class="border-b border-white border-opacity-10">
                                        <td class="p-2"><?php echo htmlspecialchars($vehicle['vehicle_name']); ?></td>
                                        <td class="p-2">
                                            <span class="px-2 py-1 rounded-full text-xs 
                                                <?php echo $vehicle['vehicle_type'] == 'buggy' ? 'bg-blue-500' : 
                                                      ($vehicle['vehicle_type'] == 'dhoni' ? 'bg-green-500' : 'bg-purple-500'); ?>">
                                                <?php echo ucfirst($vehicle['vehicle_type']); ?>
                                            </span>
                                        </td>
                                        <td class="p-2"><?php echo number_format($vehicle['total_consumed'], 2); ?>L</td>
                                        <td class="p-2"><?php echo $vehicle['readings_count']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        document.getElementById('mobileMenuBtn').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('open');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                const sidebar = document.getElementById('sidebar');
                const mobileBtn = document.getElementById('mobileMenuBtn');
                if (!sidebar.contains(e.target) && !mobileBtn.contains(e.target)) {
                    sidebar.classList.remove('open');
                }
            }
        });

        // Daily Consumption Chart
        const dailyCtx = document.getElementById('dailyChart').getContext('2d');
        new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column(array_reverse($daily_data), 'reading_date')); ?>,
                datasets: [{
                    label: 'Fuel Consumed (L)',
                    data: <?php echo json_encode(array_column(array_reverse($daily_data), 'daily_consumed')); ?>,
                    borderColor: 'rgba(59, 130, 246, 1)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        top: 10,
                        right: 10,
                        bottom: 10,
                        left: 10
                    }
                },
                plugins: {
                    legend: {
                        labels: {
                            color: 'white'
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            color: 'white',
                            maxRotation: 45,
                            minRotation: 0
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        }
                    },
                    y: {
                        ticks: {
                            color: 'white'
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        beginAtZero: true
                    }
                }
            }
        });

        // Vehicle Type Chart
        const vehicleTypeCtx = document.getElementById('vehicleTypeChart').getContext('2d');
        new Chart(vehicleTypeCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_map('ucfirst', array_column($vehicle_breakdown, 'vehicle_type'))); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($vehicle_breakdown, 'total_consumed')); ?>,
                    backgroundColor: [
                        'rgba(59, 130, 246, 0.8)',
                        'rgba(34, 197, 94, 0.8)',
                        'rgba(147, 51, 234, 0.8)'
                    ],
                    borderColor: [
                        'rgba(59, 130, 246, 1)',
                        'rgba(34, 197, 94, 1)',
                        'rgba(147, 51, 234, 1)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        top: 10,
                        right: 10,
                        bottom: 10,
                        left: 10
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: 'white',
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
            }
        });
    </script>
    <script src="assets/js/sidebar.js"></script>
</body>
</html>
