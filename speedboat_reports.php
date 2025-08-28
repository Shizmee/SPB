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

// Get speedboat trip data for the date range with fuel consumption calculation
$stmt = $pdo->prepare("
    SELECT 
        sr.id,
        sr.reading_date,
        sr.boat_name,
        sr.total_pax,
        sr.trip_details,
        sr.total_meter as miles,
        sr.engine1_fuel,
        sr.engine2_fuel,
        sr.refueled,
        sr.remarks,
        sr.captain,
        sr.start_meter,
        sr.end_meter
    FROM speedboat_readings sr 
    WHERE sr.reading_date BETWEEN ? AND ?
    AND sr.total_meter > 0
    ORDER BY sr.boat_name, sr.reading_date ASC, sr.id ASC
");
$stmt->execute([$start_date, $end_date]);
$allTripData = $stmt->fetchAll();

// Define trip codes and their descriptions
$tripCodes = [
    'CRM-HITH' => 'Resort to hithadhoo',
    'HITH-CRM' => 'Hitahdhoo to Resort',
    'GAN-CRM' => 'Gan to Resort',
    'CRM-GAN' => 'Resort to Gan',
    'CRM-MAR' => 'Resort to Maradhoo',
    'MAR-CRM' => 'Maradhoo to Resort',
    'CRM-FEYD' => 'Resort to Feydhoo',
    'FEYD-CRM' => 'Feydhoo to Resort',
    'CRM-STHP' => 'Resort to South Palm',
    'STHP-CRM' => 'South Palm to Resort',
    'CRM-MARF' => 'Resort to Maradhoo Feydhoo',
    'MARF-CRM' => 'Maradhoo Feydhoo to Resort',
    'CRM-FVM' => 'Resort to Fuvahmula',
    'FVM-CRM' => 'Fuvahmula to Resort',
    'CRM-HITH-CRM' => 'Resort to hithadhoo',
    'CRM-GAN-CRM' => 'Resort to Gan',
    'CRM-FEYD-CRM' => 'Resort to Feydhoo',
    'CRM-MAR-CRM' => 'Resort to Maradhoo',
    'CRM-MARF-CRM' => 'Resort to Maradhoo Feydhoo',
    'CRM-STHP-CRM' => 'Resort to South Palm',
    'CRM-FVM-CRM' => 'Resort to Fuvahmula'
];

// Handle petrol price updates
if (isset($_GET['petrol_price']) && is_numeric($_GET['petrol_price'])) {
    $newPrice = floatval($_GET['petrol_price']);
    $today = date('Y-m-d');
    // In a real application, you would save this to a database
    // For now, we'll update the session or use a simple storage method
    $_SESSION['petrol_price_' . $today] = $newPrice;
}

// Petrol price history (date => price)
$petrolPriceHistory = [
    '2024-01-01' => 17.75, // Default price from start of year
    '2024-06-15' => 18.50, // Example: price change on June 15
    '2024-09-01' => 19.25, // Example: price change on September 1
    // Add more price changes as needed
];

// Add any session-based price changes
foreach ($_SESSION as $key => $value) {
    if (strpos($key, 'petrol_price_') === 0) {
        $date = str_replace('petrol_price_', '', $key);
        $petrolPriceHistory[$date] = $value;
    }
}

// Function to get petrol price for a specific date
function getPetrolPriceForDate($date, $priceHistory) {
    $targetDate = strtotime($date);
    $applicablePrice = 17.75; // Default price
    
    foreach ($priceHistory as $changeDate => $price) {
        if (strtotime($changeDate) <= $targetDate) {
            $applicablePrice = $price;
        }
    }
    
    return $applicablePrice;
}

// Calculate fuel consumption for each trip based on consecutive readings
$tripData = [];
$totalPetrolCost = 0;

foreach ($allTripData as $index => $trip) {
    $engine1Consumption = 0;
    $engine2Consumption = 0;
    
    // Find the previous reading for the same boat
    if ($index > 0) {
        $prevTrip = $allTripData[$index - 1];
        if ($prevTrip['boat_name'] === $trip['boat_name']) {
            // Calculate consumption as difference between current and previous readings
            // Account for refueling by subtracting refueled amount from consumption
            if ($prevTrip['engine1_fuel'] !== null && $trip['engine1_fuel'] !== null) {
                $engine1Consumption = $prevTrip['engine1_fuel'] - $trip['engine1_fuel'];
                // If there was refueling, subtract the refueled amount (divided by 2 for each engine)
                if ($trip['refueled'] > 0) {
                    $engine1Consumption += ($trip['refueled'] / 2);
                }
                if ($engine1Consumption < 0) $engine1Consumption = 0; // No negative consumption
            }
            
            if ($prevTrip['engine2_fuel'] !== null && $trip['engine2_fuel'] !== null) {
                $engine2Consumption = $prevTrip['engine2_fuel'] - $trip['engine2_fuel'];
                // If there was refueling, subtract the refueled amount (divided by 2 for each engine)
                if ($trip['refueled'] > 0) {
                    $engine2Consumption += ($trip['refueled'] / 2);
                }
                if ($engine2Consumption < 0) $engine2Consumption = 0; // No negative consumption
            }
        }
    }
    
    // Calculate total fuel cost for this trip using date-based pricing
    $totalFuelConsumption = $engine1Consumption + $engine2Consumption;
    $costPerLiter = getPetrolPriceForDate($trip['reading_date'], $petrolPriceHistory);
    $fuelCost = $totalFuelConsumption * $costPerLiter;
    $totalPetrolCost += $fuelCost;
    
    // Add calculated consumption to trip data
    $trip['engine1_consumption'] = $engine1Consumption;
    $trip['engine2_consumption'] = $engine2Consumption;
    $trip['total_fuel_consumption'] = $totalFuelConsumption;
    $trip['fuel_cost'] = $fuelCost;
    $trip['petrol_price'] = $costPerLiter;
    
    $tripData[] = $trip;
}

// Reverse the array to show most recent trips first
$tripData = array_reverse($tripData);

// Get speedboat statistics for KPI cards
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT sr.id) as total_trips,
        SUM(sr.total_meter) as total_miles,
        AVG(sr.total_meter) as avg_miles_per_trip,
        COUNT(DISTINCT sr.boat_name) as vessels_used,
        SUM(sr.total_pax) as total_passengers,
        AVG(sr.total_pax) as avg_passengers_per_trip
    FROM speedboat_readings sr 
    WHERE sr.reading_date BETWEEN ? AND ?
    AND sr.total_meter > 0
");
$stmt->execute([$start_date, $end_date]);
$stats = $stmt->fetch();

// Get daily consumption data for chart (using calculated consumption)
$dailyConsumptionData = [];
foreach ($tripData as $trip) {
    $date = $trip['reading_date'];
    if (!isset($dailyConsumptionData[$date])) {
        $dailyConsumptionData[$date] = [
            'fuel_consumption' => 0,
            'miles' => 0
        ];
    }
    $dailyConsumptionData[$date]['fuel_consumption'] += $trip['total_fuel_consumption'];
    $dailyConsumptionData[$date]['miles'] += $trip['miles'];
}

// Sort daily data by date
ksort($dailyConsumptionData);

// Prepare chart data
$chartLabels = [];
$chartFuelData = [];
$chartMilesData = [];
foreach ($dailyConsumptionData as $date => $data) {
    $chartLabels[] = date('M j', strtotime($date));
    $chartFuelData[] = $data['fuel_consumption'];
    $chartMilesData[] = $data['miles'];
}

// Get consumption by vessel (using calculated consumption)
$vesselConsumptionData = [];
foreach ($tripData as $trip) {
    $boatName = $trip['boat_name'];
    if (!isset($vesselConsumptionData[$boatName])) {
        $vesselConsumptionData[$boatName] = [
            'trips_count' => 0,
            'total_miles' => 0,
            'total_fuel_consumption' => 0,
            'total_fuel_cost' => 0
        ];
    }
    $vesselConsumptionData[$boatName]['trips_count']++;
    $vesselConsumptionData[$boatName]['total_miles'] += $trip['miles'];
    $vesselConsumptionData[$boatName]['total_fuel_consumption'] += $trip['total_fuel_consumption'];
    $vesselConsumptionData[$boatName]['total_fuel_cost'] += $trip['fuel_cost'];
}

// Convert to array and sort by fuel consumption
$vesselData = [];
foreach ($vesselConsumptionData as $boatName => $data) {
    $data['boat_name'] = $boatName;
    $data['avg_miles_per_trip'] = $data['trips_count'] > 0 ? $data['total_miles'] / $data['trips_count'] : 0;
    $vesselData[] = $data;
}
usort($vesselData, function($a, $b) {
    return $b['total_fuel_consumption'] <=> $a['total_fuel_consumption'];
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fuel Scan Buddy - Speedboat Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="assets/css/dark-blue-theme.css" rel="stylesheet">
</head>
<body>
    <?php $currentPage = 'speedboat_reports'; include 'sidebar.php'; ?>
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">Speedboat Reports</h1>
                    <p class="text-gray-200">Trip details and fuel consumption analytics</p>
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-white">Petrols Cost</div>
                    <div class="text-3xl font-bold text-green-400"><?php echo number_format($totalPetrolCost, 0); ?></div>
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
        <div class="mx-6 mb-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6">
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

            <!-- Total Miles -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Total Miles</p>
                        <p class="text-2xl font-bold text-white"><?php echo number_format($stats['total_miles'] ?: 0, 0); ?></p>
                        <p class="text-gray-300 text-xs mt-2">Distance covered</p>
                    </div>
                    <div class="text-green-400 text-3xl">
                        <i class="fas fa-tachometer-alt"></i>
                    </div>
                </div>
            </div>

            <!-- Average Miles per Trip -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Avg Miles/Trip</p>
                        <p class="text-2xl font-bold text-white"><?php echo number_format($stats['avg_miles_per_trip'] ?: 0, 0); ?></p>
                        <p class="text-gray-300 text-xs mt-2">Per trip average</p>
                    </div>
                    <div class="text-purple-400 text-3xl">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                </div>
            </div>

            <!-- Vessels Used -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Vessels Used</p>
                        <p class="text-2xl font-bold text-white"><?php echo $stats['vessels_used'] ?: 0; ?></p>
                        <p class="text-gray-300 text-xs mt-2">Active speedboats</p>
                    </div>
                    <div class="text-yellow-400 text-3xl">
                        <i class="fas fa-water"></i>
                    </div>
                </div>
            </div>

            <!-- Total Passengers -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Total Passengers</p>
                        <p class="text-2xl font-bold text-white"><?php echo number_format($stats['total_passengers'] ?: 0, 0); ?></p>
                        <p class="text-gray-300 text-xs mt-2">Avg: <?php echo number_format($stats['avg_passengers_per_trip'] ?: 0, 1); ?> per trip</p>
                    </div>
                    <div class="text-orange-400 text-3xl">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="mx-6 mb-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Daily Fuel Consumption Chart -->
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Daily Fuel Consumption</h2>
                <div class="chart-container">
                    <canvas id="dailyFuelChart"></canvas>
                </div>
            </div>

            <!-- Daily Miles Chart -->
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Daily Miles Covered</h2>
                <div class="chart-container">
                    <canvas id="dailyMilesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Vessel Performance Chart -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Vessel Performance Overview</h2>
                <div class="chart-container">
                    <canvas id="vesselChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Trip Details Table -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-bold text-white">Speedboat Trip Details</h2>
                    <div class="flex items-center gap-4">
                        <div class="flex items-center gap-2">
                            <label class="text-white text-sm font-medium">Petrol Price (MRF/L):</label>
                            <input type="number" id="petrolPrice" value="<?php echo end($petrolPriceHistory); ?>" step="0.01" min="0" 
                                   class="px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white w-24 text-center"
                                   onchange="updatePetrolPrice()">
                        </div>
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
                                <th class="text-left p-3 font-semibold">Boat Name</th>
                                <th class="text-left p-3 font-semibold">Total Pax</th>
                                <th class="text-left p-3 font-semibold">Trip Details</th>
                                <th class="text-left p-3 font-semibold">Miles</th>
                                <th class="text-left p-3 font-semibold">Petrol used Engine 1</th>
                                <th class="text-left p-3 font-semibold">Petrol used Engine 2</th>
                                <th class="text-left p-3 font-semibold">Cost fuel two Engine</th>
                                <th class="text-left p-3 font-semibold">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($tripData)): ?>
                                <tr>
                                    <td colspan="9" class="text-center p-4 text-gray-300">No trip data found for the selected date range</td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                $grandTotalMiles = 0;
                                $grandTotalEngine1 = 0;
                                $grandTotalEngine2 = 0;
                                $grandTotalCost = 0;
                                $grandTotalPax = 0;
                                
                                // Group trips by boat name
                                $groupedTrips = [];
                                foreach ($tripData as $trip) {
                                    $boatName = $trip['boat_name'];
                                    if (!isset($groupedTrips[$boatName])) {
                                        $groupedTrips[$boatName] = [];
                                    }
                                    $groupedTrips[$boatName][] = $trip;
                                }
                                
                                // Display grouped data
                                foreach ($groupedTrips as $boatName => $boatTrips):
                                    $boatTotalMiles = 0;
                                    $boatTotalEngine1 = 0;
                                    $boatTotalEngine2 = 0;
                                    $boatTotalCost = 0;
                                    $boatTotalPax = 0;
                                    $tripCount = 0;
                                ?>
                                    <!-- Boat Header Row -->
                                    <tr class="bg-blue-500 bg-opacity-20 font-bold">
                                        <td class="p-3" colspan="9"><?php echo htmlspecialchars($boatName); ?></td>
                                    </tr>
                                    
                                    <?php foreach ($boatTrips as $trip): 
                                        $tripMiles = floatval($trip['miles'] ?: 0);
                                        $boatTotalMiles += $tripMiles;
                                        $boatTotalEngine1 += $trip['engine1_consumption'];
                                        $boatTotalEngine2 += $trip['engine2_consumption'];
                                        $boatTotalCost += $trip['fuel_cost'];
                                        $boatTotalPax += $trip['total_pax'] ?: 0;
                                        $tripCount++;
                                        
                                        $grandTotalMiles += $tripMiles;
                                        $grandTotalEngine1 += $trip['engine1_consumption'];
                                        $grandTotalEngine2 += $trip['engine2_consumption'];
                                        $grandTotalCost += $trip['fuel_cost'];
                                        $grandTotalPax += $trip['total_pax'] ?: 0;
                                        
                                        // Debug: Add comment to show actual miles value for Grouper
                                        if ($boatName == 'Grouper') {
                                            echo "<!-- Trip miles: " . $trip['miles'] . " (floatval: $tripMiles) -->";
                                        }
                                    ?>
                                        <tr class="border-b border-white border-opacity-10 hover:bg-white hover:bg-opacity-10">
                                            <td class="p-3"><?php echo date('M j, Y', strtotime($trip['reading_date'])); ?></td>
                                            <td class="p-3 font-medium"><?php echo htmlspecialchars($trip['boat_name']); ?></td>
                                            <td class="p-3"><?php echo $trip['total_pax'] ? $trip['total_pax'] : '-'; ?></td>
                                            <td class="p-3"><?php 
                                                $tripCode = $trip['trip_details'] ?? '';
                                                echo htmlspecialchars($tripCodes[$tripCode] ?? $tripCode); 
                                            ?></td>
                                            <td class="p-3"><?php echo number_format(floatval($trip['miles'] ?: 0), 0); ?></td>
                                            <td class="p-3"><?php echo $trip['engine1_consumption'] > 0 ? number_format($trip['engine1_consumption'], 0) : '-'; ?></td>
                                            <td class="p-3"><?php echo $trip['engine2_consumption'] > 0 ? number_format($trip['engine2_consumption'], 0) : '-'; ?></td>
                                            <td class="p-3 font-semibold text-green-400"><?php echo number_format($trip['fuel_cost'], 0); ?></td>
                                            <td class="p-3"><?php echo htmlspecialchars($trip['remarks'] ?? ''); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <!-- Boat Subtotal Row -->
                                    <tr class="border-t border-white border-opacity-20 bg-white bg-opacity-5 font-semibold">
                                        <td class="p-3 text-sm" colspan="2"><?php echo htmlspecialchars($boatName); ?> - SUBTOTAL (<?php echo $tripCount; ?> trips)</td>
                                        <td class="p-3 text-sm"><?php echo number_format($boatTotalPax, 0); ?></td>
                                        <td class="p-3 text-sm">-</td>
                                        <td class="p-3 text-sm"><?php echo number_format($boatTotalMiles, 0); ?></td>
                                        <td class="p-3 text-sm"><?php echo number_format($boatTotalEngine1, 0); ?></td>
                                        <td class="p-3 text-sm"><?php echo number_format($boatTotalEngine2, 0); ?></td>
                                        <td class="p-3 text-sm text-green-400">MRF <?php echo number_format($boatTotalCost, 0); ?></td>
                                        <td class="p-3"></td>
                                    </tr>
                                    
                                    <!-- Spacer row -->
                                    <tr class="h-4">
                                        <td colspan="9"></td>
                                    </tr>
                                    
                                <?php endforeach; ?>
                                
                                <!-- Grand Total Row -->
                                <tr class="border-t-2 border-white border-opacity-30 bg-white bg-opacity-10 font-bold">
                                    <td class="p-3 text-lg" colspan="2">GRAND TOTAL</td>
                                    <td class="p-3 text-lg"><?php echo number_format($grandTotalPax, 0); ?></td>
                                    <td class="p-3 text-lg">-</td>
                                    <td class="p-3 text-lg"><?php echo number_format($grandTotalMiles, 0); ?></td>
                                    <td class="p-3 text-lg"><?php echo number_format($grandTotalEngine1, 0); ?></td>
                                    <td class="p-3 text-lg"><?php echo number_format($grandTotalEngine2, 0); ?></td>
                                    <td class="p-3 text-lg text-green-400">MRF <?php echo number_format($grandTotalCost, 0); ?></td>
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
        // Petrol price history (same as PHP)
        const petrolPriceHistory = {
            '2024-01-01': 17.75,
            '2024-06-15': 17.75,
            '2024-09-01': 17.75
        };

        // Function to get petrol price for a specific date
        function getPetrolPriceForDate(date) {
            const targetDate = new Date(date);
            let applicablePrice = 17.75; // Default price
            
            Object.keys(petrolPriceHistory).forEach(changeDate => {
                if (new Date(changeDate) <= targetDate) {
                    applicablePrice = petrolPriceHistory[changeDate];
                }
            });
            
            return applicablePrice;
        }

        // Function to update petrol price and recalculate costs
        function updatePetrolPrice() {
            const newPrice = parseFloat(document.getElementById('petrolPrice').value);
            if (isNaN(newPrice) || newPrice < 0) {
                alert('Please enter a valid petrol price');
                return;
            }
            
            // Update the price history with current date
            const today = new Date().toISOString().split('T')[0];
            petrolPriceHistory[today] = newPrice;
            
            // Reload the page to recalculate all costs
            const currentUrl = new URL(window.location);
            currentUrl.searchParams.set('petrol_price', newPrice);
            window.location.href = currentUrl.toString();
        }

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
                    // Remove currency symbols and extra formatting
                    cellText = cellText.replace(/MRF\s*/g, '').replace(/\s*[ML]$/g, '');
                    rowData.push('"' + cellText + '"');
                });
                
                csvContent += rowData.join(',') + '\r\n';
            }
            
            // Create download link
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "speedboat_trips_" + new Date().toISOString().split('T')[0] + ".csv");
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

        // Daily Fuel Consumption Chart
        const dailyFuelCtx = document.getElementById('dailyFuelChart').getContext('2d');
        new Chart(dailyFuelCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    label: 'Daily Fuel Consumption (L)',
                    data: <?php echo json_encode($chartFuelData); ?>,
                    borderColor: 'rgb(34, 197, 94)',
                    backgroundColor: 'rgba(34, 197, 94, 0.1)',
                    tension: 0.4,
                    fill: true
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

        // Daily Miles Chart
        const dailyMilesCtx = document.getElementById('dailyMilesChart').getContext('2d');
        new Chart(dailyMilesCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    label: 'Daily Miles (M)',
                    data: <?php echo json_encode($chartMilesData); ?>,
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

        // Vessel Performance Chart
        const vesselCtx = document.getElementById('vesselChart').getContext('2d');
        new Chart(vesselCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($vesselData, 'boat_name')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($vesselData, 'total_fuel_consumption')); ?>,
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
                                return context.label + ': ' + context.parsed + 'L';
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
