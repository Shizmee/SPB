<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Get date filters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get buggy trip data for the date range
$stmt = $pdo->prepare("
    SELECT 
        br.id,
        br.reading_date,
        v.vehicle_name as buggy_name,
        br.total_km as kilometers,
        br.remarks,
        br.porter,
        br.start_km,
        br.end_km,
        u.username as user_name
    FROM buggy_readings br 
    JOIN vehicles v ON br.vehicle_id = v.id
    JOIN users u ON br.user_id = u.id
    WHERE br.reading_date BETWEEN ? AND ?
    AND br.total_km > 0
    ORDER BY v.vehicle_name, br.reading_date ASC, br.id ASC
");
$stmt->execute([$start_date, $end_date]);
$tripData = $stmt->fetchAll();

// Reverse the array to show most recent trips first
$tripData = array_reverse($tripData);

// Get buggy statistics for KPI cards
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT br.id) as total_trips,
        SUM(br.total_km) as total_kilometers,
        AVG(br.total_km) as avg_kilometers_per_trip,
        COUNT(DISTINCT br.vehicle_id) as vehicles_used
    FROM buggy_readings br 
    WHERE br.reading_date BETWEEN ? AND ?
    AND br.total_km > 0
");
$stmt->execute([$start_date, $end_date]);
$stats = $stmt->fetch();

// Get daily kilometers data for chart
$dailyKilometersData = [];
if (!empty($tripData)) {
    foreach ($tripData as $trip) {
        $date = $trip['reading_date'];
        if (!isset($dailyKilometersData[$date])) {
            $dailyKilometersData[$date] = [
                'kilometers' => 0
            ];
        }
        $dailyKilometersData[$date]['kilometers'] += $trip['kilometers'];
    }
}

// Sort daily data by date
ksort($dailyKilometersData);

// Prepare chart data
$chartLabels = [];
$chartKilometersData = [];
if (!empty($dailyKilometersData)) {
    foreach ($dailyKilometersData as $date => $data) {
        $chartLabels[] = date('M j', strtotime($date));
        $chartKilometersData[] = $data['kilometers'];
    }
}

// Get kilometers by vehicle
$vehicleKilometersData = [];
if (!empty($tripData)) {
    foreach ($tripData as $trip) {
        $buggyName = $trip['buggy_name'];
        if (!isset($vehicleKilometersData[$buggyName])) {
            $vehicleKilometersData[$buggyName] = [
                'trips_count' => 0,
                'total_kilometers' => 0
            ];
        }
        $vehicleKilometersData[$buggyName]['trips_count']++;
        $vehicleKilometersData[$buggyName]['total_kilometers'] += $trip['kilometers'];
    }
}

// Convert to array and sort by kilometers
$vehicleData = [];
if (!empty($vehicleKilometersData)) {
    foreach ($vehicleKilometersData as $buggyName => $data) {
        $data['buggy_name'] = $buggyName;
        $data['avg_kilometers_per_trip'] = $data['trips_count'] > 0 ? $data['total_kilometers'] / $data['trips_count'] : 0;
        $vehicleData[] = $data;
    }
    usort($vehicleData, function($a, $b) {
        return $b['total_kilometers'] <=> $a['total_kilometers'];
    });
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fuel Scan Buddy - Buggy Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="assets/css/dark-blue-theme.css" rel="stylesheet">
</head>
<body>
    <?php $currentPage = 'buggy_reports'; include 'sidebar.php'; ?>
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">Buggy Reports</h1>
                    <p class="text-gray-200">Trip details and battery-powered vehicle analytics</p>
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-white">Total Kilometers</div>
                    <div class="text-3xl font-bold text-green-400"><?php echo number_format($stats['total_kilometers'] ?: 0, 0); ?></div>
                </div>
            </div>
        </header>

        <!-- Date Filter -->
        <div class="mx-6 mb-6">
            <div class="glass-card p-6">
                <form method="GET" class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Start Date</label>
                        <input type="date" name="start_date" value="<?php echo $start_date; ?>" 
                               class="px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">End Date</label>
                        <input type="date" name="end_date" value="<?php echo $end_date; ?>" 
                               class="px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                    </div>
                    <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </form>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="mx-6 mb-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Total Trips -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Total Trips</p>
                        <p class="text-2xl font-bold text-white"><?php echo $stats['total_trips'] ?: 0; ?></p>
                        <p class="text-gray-300 text-xs mt-2">In date range</p>
                    </div>
                    <div class="text-blue-400 text-3xl">
                        <i class="fas fa-route"></i>
                    </div>
                </div>
            </div>

            <!-- Total Kilometers -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Total Kilometers</p>
                        <p class="text-2xl font-bold text-white"><?php echo number_format($stats['total_kilometers'] ?: 0, 0); ?></p>
                        <p class="text-gray-300 text-xs mt-2">Distance covered</p>
                    </div>
                    <div class="text-green-400 text-3xl">
                        <i class="fas fa-road"></i>
                    </div>
                </div>
            </div>

            <!-- Average Kilometers per Trip -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Avg Km/Trip</p>
                        <p class="text-2xl font-bold text-white"><?php echo number_format($stats['avg_kilometers_per_trip'] ?: 0, 0); ?></p>
                        <p class="text-gray-300 text-xs mt-2">Per trip average</p>
                    </div>
                    <div class="text-purple-400 text-3xl">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                </div>
            </div>

            <!-- Vehicles Used -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Vehicles Used</p>
                        <p class="text-2xl font-bold text-white"><?php echo $stats['vehicles_used'] ?: 0; ?></p>
                        <p class="text-gray-300 text-xs mt-2">Active buggies</p>
                    </div>
                    <div class="text-yellow-400 text-3xl">
                        <i class="fas fa-car"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="mx-6 mb-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Daily Kilometers Chart -->
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Daily Kilometers Covered</h2>
                <div class="chart-container">
                    <canvas id="dailyKilometersChart"></canvas>
                </div>
            </div>

            <!-- Vehicle Performance Chart -->
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Vehicle Performance Overview</h2>
                <div class="chart-container">
                    <canvas id="vehicleChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Trip Details Table -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-bold text-white">Buggy Trip Details</h2>
                    <div class="flex items-center gap-4">
                        <button onclick="exportToExcel()" class="bg-green-500 hover:bg-green-600 text-white p-3 rounded-lg transition-colors" title="Export to Excel">
                            <i class="fas fa-file-excel text-xl"></i>
                        </button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-white border-collapse" id="tripTable">
                        <thead>
                            <tr class="border-b-2 border-white border-opacity-30">
                                <th class="text-left p-3 font-semibold">Date</th>
                                <th class="text-left p-3 font-semibold">Buggy Name</th>
                                <th class="text-left p-3 font-semibold">Driver</th>
                                <th class="text-left p-3 font-semibold">Start KM</th>
                                <th class="text-left p-3 font-semibold">End KM</th>
                                <th class="text-left p-3 font-semibold">Total KM</th>
                                <th class="text-left p-3 font-semibold">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($tripData)): ?>
                                <tr>
                                    <td colspan="7" class="text-center p-4 text-gray-300">No trip data found for the selected date range</td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                $grandTotalKilometers = 0;
                                
                                // Group trips by buggy name
                                $groupedTrips = [];
                                foreach ($tripData as $trip) {
                                    $buggyName = $trip['buggy_name'];
                                    if (!isset($groupedTrips[$buggyName])) {
                                        $groupedTrips[$buggyName] = [];
                                    }
                                    $groupedTrips[$buggyName][] = $trip;
                                }
                                
                                // Display grouped data
                                foreach ($groupedTrips as $buggyName => $buggyTrips):
                                    $buggyTotalKilometers = 0;
                                    $tripCount = 0;
                                ?>
                                    <!-- Buggy Header Row -->
                                    <tr class="bg-blue-500 bg-opacity-20 font-bold">
                                        <td class="p-3" colspan="7"><?php echo htmlspecialchars($buggyName); ?></td>
                                    </tr>
                                    
                                    <?php foreach ($buggyTrips as $trip): 
                                        $tripKilometers = floatval($trip['kilometers'] ?: 0);
                                        $buggyTotalKilometers += $tripKilometers;
                                        $tripCount++;
                                        
                                        $grandTotalKilometers += $tripKilometers;
                                    ?>
                                        <tr class="border-b border-white border-opacity-10 hover:bg-white hover:bg-opacity-10">
                                            <td class="p-3"><?php echo date('M j, Y', strtotime($trip['reading_date'])); ?></td>
                                            <td class="p-3 font-medium"><?php echo htmlspecialchars($trip['buggy_name']); ?></td>
                                            <td class="p-3"><?php echo htmlspecialchars($trip['porter']); ?></td>
                                            <td class="p-3"><?php echo number_format($trip['start_km'], 0); ?></td>
                                            <td class="p-3"><?php echo $trip['end_km'] ? number_format($trip['end_km'], 0) : '-'; ?></td>
                                            <td class="p-3"><?php echo number_format(floatval($trip['kilometers'] ?: 0), 0); ?></td>
                                            <td class="p-3"><?php echo htmlspecialchars($trip['remarks'] ?? ''); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <!-- Buggy Subtotal Row -->
                                    <tr class="border-t border-white border-opacity-20 bg-white bg-opacity-5 font-semibold">
                                        <td class="p-3 text-sm" colspan="2"><?php echo htmlspecialchars($buggyName); ?> - SUBTOTAL (<?php echo $tripCount; ?> trips)</td>
                                        <td class="p-3 text-sm">-</td>
                                        <td class="p-3 text-sm">-</td>
                                        <td class="p-3 text-sm">-</td>
                                        <td class="p-3 text-sm"><?php echo number_format($buggyTotalKilometers, 0); ?></td>
                                        <td class="p-3"></td>
                                    </tr>
                                    
                                    <!-- Spacer row -->
                                    <tr class="h-4">
                                        <td colspan="7"></td>
                                    </tr>
                                    
                                <?php endforeach; ?>
                                
                                <!-- Grand Total Row -->
                                <tr class="border-t-2 border-white border-opacity-30 bg-white bg-opacity-10 font-bold">
                                    <td class="p-3 text-lg" colspan="2">GRAND TOTAL</td>
                                    <td class="p-3 text-lg">-</td>
                                    <td class="p-3 text-lg">-</td>
                                    <td class="p-3 text-lg">-</td>
                                    <td class="p-3 text-lg"><?php echo number_format($grandTotalKilometers, 0); ?></td>
                                    <td class="p-3"></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Excel export function
        function exportToExcel() {
            const table = document.getElementById('tripTable');
            const rows = table.querySelectorAll('tr');
            let csvContent = "data:text/csv;charset=utf-8,";
            
            // Add headers
            const headers = [];
            const headerRow = rows[0];
            headerRow.querySelectorAll('th').forEach(th => {
                headers.push('"' + th.textContent.trim() + '"');
            });
            csvContent += headers.join(',') + '\r\n';
            
            // Add data rows (skip header row)
            for (let i = 1; i < rows.length; i++) {
                const row = rows[i];
                const cells = row.querySelectorAll('td');
                const rowData = [];
                
                cells.forEach(cell => {
                    // Clean the text content and wrap in quotes
                    let cellText = cell.textContent.trim();
                    rowData.push('"' + cellText + '"');
                });
                
                csvContent += rowData.join(',') + '\r\n';
            }
            
            // Create download link
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "buggy_trips_" + new Date().toISOString().split('T')[0] + ".csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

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

        // Daily Kilometers Chart
        const dailyKilometersCtx = document.getElementById('dailyKilometersChart').getContext('2d');
        new Chart(dailyKilometersCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    label: 'Daily Kilometers (Km)',
                    data: <?php echo json_encode($chartKilometersData); ?>,
                    backgroundColor: 'rgba(59, 130, 246, 0.8)',
                    borderColor: 'rgb(59, 130, 246)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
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
                            color: 'white'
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
                        }
                    }
                }
            }
        });

        // Vehicle Performance Chart
        const vehicleCtx = document.getElementById('vehicleChart').getContext('2d');
        new Chart(vehicleCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($vehicleData ?: [], 'buggy_name')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($vehicleData ?: [], 'total_kilometers')); ?>,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.8)',
                        'rgba(54, 162, 235, 0.8)',
                        'rgba(255, 206, 86, 0.8)',
                        'rgba(75, 192, 192, 0.8)',
                        'rgba(153, 102, 255, 0.8)',
                        'rgba(255, 159, 64, 0.8)'
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 206, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)',
                        'rgba(255, 159, 64, 1)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: 'white',
                            padding: 20
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.parsed.toFixed(0) + ' km';
                            }
                        }
                    }
                }
            }
        });
    </script>
    <script src="assets/js/sidebar.js"></script>
</body>
</html>