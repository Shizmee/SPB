<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$message = '';
$error = '';

// Handle form submission for new reading
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'add') {
        $boat_name = $_POST['boat_name'];
        $total_pax = $_POST['total_pax'] ?: 0;
        $reading_date = $_POST['reading_date'];
        $start_meter = $_POST['start_meter'];
        $trip_details = $_POST['trip_details'] ?? '';
        $end_meter = $_POST['end_meter'] ?: null;
        $engine1_fuel = $_POST['engine1_fuel'] ?: null;
        $engine2_fuel = $_POST['engine2_fuel'] ?: null;
        $refueled = $_POST['refueled'] ?: 0;
        $remarks = $_POST['remarks'] ?? '';
        
        // If refueled amount is provided, get current fuel levels and add refueled amount
        if ($refueled > 0) {
            // Validate fuel amount (reasonable range: 0.1 to 1000 liters)
            if ($refueled < 0.1 || $refueled > 1000) {
                $error = 'Fuel amount must be between 0.1 and 1000 liters';
            } else {
                // Get the latest fuel levels for this boat
                $stmt = $pdo->prepare("SELECT engine1_fuel, engine2_fuel FROM speedboat_readings WHERE boat_name = ? ORDER BY reading_date DESC, id DESC LIMIT 1");
                $stmt->execute([$boat_name]);
                $latest_fuel = $stmt->fetch();
                
                // Get current fuel levels (default to 0 if no previous reading)
                $current_engine1_fuel = $latest_fuel ? ($latest_fuel['engine1_fuel'] ?: 0) : 0;
                $current_engine2_fuel = $latest_fuel ? ($latest_fuel['engine2_fuel'] ?: 0) : 0;
                
                // Calculate new fuel levels by adding refueled amount (divided by 2) to each engine
                $fuel_per_engine = $refueled / 2;
                $engine1_fuel = $current_engine1_fuel + $fuel_per_engine;
                $engine2_fuel = $current_engine2_fuel + $fuel_per_engine;
            }
        }
        
        // Only proceed if no validation errors
        if (empty($error)) {
            // Get current user's name
            $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user_name = $stmt->fetchColumn();
            
            // Calculate total meter only if end_meter is provided
            $total_meter = 0;
            if ($end_meter !== null && $end_meter > 0) {
                $total_meter = $end_meter - $start_meter;
                if ($total_meter < 0) $total_meter = 0;
            }
            
            $stmt = $pdo->prepare("INSERT INTO speedboat_readings (boat_name, total_pax, reading_date, captain, trip_details, start_meter, end_meter, total_meter, engine1_fuel, engine2_fuel, refueled, remarks, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$boat_name, $total_pax, $reading_date, $user_name, $trip_details, $start_meter, $end_meter, $total_meter, $engine1_fuel, $engine2_fuel, $refueled, $remarks, $_SESSION['user_id']])) {
                $message = 'Speedboat reading added successfully!';
            } else {
                $error = 'Error adding speedboat reading';
            }
        }
    } elseif ($_POST['action'] == 'edit') {
        $reading_id = $_POST['reading_id'];
        $boat_name = $_POST['boat_name'];
        $total_pax = $_POST['total_pax'] ?: 0;
        $reading_date = $_POST['reading_date'];
        $start_meter = $_POST['start_meter'];
        $trip_details = $_POST['trip_details'] ?? '';
        $end_meter = $_POST['end_meter'] ?: null;
        $engine1_fuel = $_POST['engine1_fuel'] ?: null;
        $engine2_fuel = $_POST['engine2_fuel'] ?: null;
        $refueled = $_POST['refueled'] ?: 0;
        $remarks = $_POST['remarks'] ?? '';
        
        // If refueled amount is provided, get current fuel levels and add refueled amount
        if ($refueled > 0) {
            // Validate fuel amount (reasonable range: 0.1 to 1000 liters)
            if ($refueled < 0.1 || $refueled > 1000) {
                $error = 'Fuel amount must be between 0.1 and 1000 liters';
            } else {
                // Get the latest fuel levels for this boat (excluding current record being edited)
                $stmt = $pdo->prepare("SELECT engine1_fuel, engine2_fuel FROM speedboat_readings WHERE boat_name = ? AND id != ? ORDER BY reading_date DESC, id DESC LIMIT 1");
                $stmt->execute([$boat_name, $reading_id]);
                $latest_fuel = $stmt->fetch();
                
                // Get current fuel levels (default to 0 if no previous reading)
                $current_engine1_fuel = $latest_fuel ? ($latest_fuel['engine1_fuel'] ?: 0) : 0;
                $current_engine2_fuel = $latest_fuel ? ($latest_fuel['engine2_fuel'] ?: 0) : 0;
                
                // Calculate new fuel levels by adding refueled amount (divided by 2) to each engine
                $fuel_per_engine = $refueled / 2;
                $engine1_fuel = $current_engine1_fuel + $fuel_per_engine;
                $engine2_fuel = $current_engine2_fuel + $fuel_per_engine;
            }
        }
        
        // Only proceed if no validation errors
        if (empty($error)) {
            // Get current user's name
            $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user_name = $stmt->fetchColumn();
            
            // Calculate total meter only if end_meter is provided
            $total_meter = 0;
            if ($end_meter !== null && $end_meter > 0) {
                $total_meter = $end_meter - $start_meter;
                if ($total_meter < 0) $total_meter = 0;
            }
            
            $stmt = $pdo->prepare("UPDATE speedboat_readings SET boat_name = ?, total_pax = ?, reading_date = ?, captain = ?, trip_details = ?, start_meter = ?, end_meter = ?, total_meter = ?, engine1_fuel = ?, engine2_fuel = ?, refueled = ?, remarks = ? WHERE id = ?");
            if ($stmt->execute([$boat_name, $total_pax, $reading_date, $user_name, $trip_details, $start_meter, $end_meter, $total_meter, $engine1_fuel, $engine2_fuel, $refueled, $remarks, $reading_id])) {
                $message = 'Speedboat reading updated successfully!';
            } else {
                $error = 'Error updating speedboat reading';
            }
        }
    }
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $reading_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM speedboat_readings WHERE id = ?");
    if ($stmt->execute([$reading_id])) {
        $message = 'Speedboat reading deleted successfully!';
    } else {
        $error = 'Error deleting speedboat reading';
    }
}

// Get reading for edit (if edit action)
$editReading = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $reading_id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM speedboat_readings WHERE id = ?");
    $stmt->execute([$reading_id]);
    $editReading = $stmt->fetch();
}

// Define specific speedboat names
$speedboatNames = [
    ['id' => 'skipper', 'name' => 'Skipper'],
    ['id' => 'snapper', 'name' => 'Snapper'],
    ['id' => 'grouper', 'name' => 'Grouper'],
    ['id' => 'reef_runner', 'name' => 'Reef Runner'],
    ['id' => 'sea_bass', 'name' => 'Sea Bass'],
    ['id' => 'sweet_lips', 'name' => 'Sweet Lips']
];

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

// Get speedboat statistics for KPI cards
$totalSpeedboats = count($speedboatNames);

$stmt = $pdo->query("SELECT COUNT(*) as total_readings FROM speedboat_readings");
$totalReadings = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT SUM(total_meter) as total_distance FROM speedboat_readings");
$totalDistance = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) as this_month FROM speedboat_readings WHERE MONTH(reading_date) = MONTH(CURRENT_DATE()) AND YEAR(reading_date) = YEAR(CURRENT_DATE())");
$thisMonth = $stmt->fetchColumn() ?: 0;

// Get speedboat readings with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$stmt = $pdo->query("SELECT COUNT(*) FROM speedboat_readings");
$totalRecords = $stmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

$stmt = $pdo->prepare("
    SELECT sr.*, u.username 
    FROM speedboat_readings sr 
    JOIN users u ON sr.user_id = u.id 
    ORDER BY sr.reading_date DESC, sr.id DESC 
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$readings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fuel Scan Buddy - Speedboat Readings</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dark-blue-theme.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #0f172a 50%, #0f172a 100%);
            min-height: 100vh;
        }
        .form-card {
            background: rgba(30, 58, 138, 0.25);
            border: 1px solid rgba(59, 130, 246, 0.5);
        }
        .table-card {
            background: rgba(30, 58, 138, 0.2);
            border: 1px solid rgba(59, 130, 246, 0.4);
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
    </style>
</head>
<body>
    <?php $currentPage = 'speedboat_readings'; include 'sidebar.php'; ?>
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">Speedboat Readings</h1>
                    <p class="text-gray-200">Monitor and manage speedboat meter readings</p>
                </div>
                <button onclick="document.getElementById('addReadingModal').classList.remove('hidden')" 
                        class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        </header>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="mx-6 mb-6 bg-green-500 text-white p-3 rounded-lg text-center">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="mx-6 mb-6 bg-red-500 text-white p-3 rounded-lg text-center">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- KPI Cards -->
        <div class="mx-6 mb-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Total Speedboats -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Total Speedboats</p>
                        <p class="text-2xl font-bold text-white"><?php echo $totalSpeedboats; ?></p>
                        <p class="text-gray-300 text-xs mt-2">Active vessels</p>
                    </div>
                    <div class="text-blue-400 text-3xl">
                        <i class="fas fa-water"></i>
                    </div>
                </div>
            </div>

            <!-- Total Readings -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Total Readings</p>
                        <p class="text-2xl font-bold text-white"><?php echo $totalReadings; ?></p>
                        <p class="text-gray-300 text-xs mt-2">All time records</p>
                    </div>
                    <div class="text-green-400 text-3xl">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                </div>
            </div>

            <!-- Total Distance -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Total Distance</p>
                        <p class="text-2xl font-bold text-white"><?php echo number_format($totalDistance, 0); ?> M</p>
                        <p class="text-gray-300 text-xs mt-2">Cumulative distance</p>
                    </div>
                    <div class="text-purple-400 text-3xl">
                        <i class="fas fa-route"></i>
                    </div>
                </div>
            </div>

            <!-- This Month -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">This Month</p>
                        <p class="text-2xl font-bold text-white"><?php echo $thisMonth; ?></p>
                        <p class="text-gray-300 text-xs mt-2">Current month readings</p>
                    </div>
                    <div class="text-yellow-400 text-3xl">
                        <i class="fas fa-calendar"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Speedboat Readings Table -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Speedboat Readings</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-white">
                        <thead>
                            <tr class="border-b border-white border-opacity-20">
                                <th class="text-left p-2">Date</th>
                                <th class="text-left p-2">Boat Name</th>
                                <th class="text-left p-2">Total Pax</th>
                                <th class="text-left p-2">Captain Name</th>
                                <th class="text-left p-2">Trip Details</th>
                                <th class="text-left p-2">Start Meter</th>
                                <th class="text-left p-2">End Meter</th>
                                <th class="text-left p-2">Total Meter</th>
                                <th class="text-left p-2">Engine 1 Fuel</th>
                                <th class="text-left p-2">Engine 2 Fuel</th>
                                <th class="text-left p-2">Refueled</th>
                                <th class="text-left p-2">Remarks</th>
                                <th class="text-left p-2">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($readings)): ?>
                                <tr>
                                    <td colspan="13" class="text-center p-4 text-gray-300">No readings found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($readings as $reading): ?>
                                    <tr class="border-b border-white border-opacity-10 hover:bg-white hover:bg-opacity-10">
                                        <td class="p-2"><?php echo date('M j, Y', strtotime($reading['reading_date'])); ?></td>
                                        <td class="p-2"><?php echo htmlspecialchars($reading['boat_name']); ?></td>
                                        <td class="p-2"><?php echo $reading['total_pax'] ? $reading['total_pax'] : '-'; ?></td>
                                        <td class="p-2"><?php echo htmlspecialchars($reading['username']); ?></td>
                                        <td class="p-2"><?php echo htmlspecialchars($reading['trip_details'] ?? ''); ?></td>
                                        <td class="p-2"><?php echo number_format($reading['start_meter'], 0); ?> M</td>
                                        <td class="p-2"><?php echo $reading['end_meter'] ? number_format($reading['end_meter'], 0) . ' M' : '-'; ?></td>
                                        <td class="p-2">
                                            <?php if ($reading['total_meter'] > 0): ?>
                                                <span class="px-2 py-1 rounded-full text-xs bg-blue-500">
                                                    <?php echo number_format($reading['total_meter'], 0); ?> M
                                                </span>
                                            <?php else: ?>
                                                <span class="px-2 py-1 rounded-full text-xs bg-gray-500">
                                                    -
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="p-2"><?php echo $reading['engine1_fuel'] ? number_format($reading['engine1_fuel'], 1) . 'L' : '-'; ?></td>
                                        <td class="p-2"><?php echo $reading['engine2_fuel'] ? number_format($reading['engine2_fuel'], 1) . 'L' : '-'; ?></td>
                                        <td class="p-2">
                                            <?php if ($reading['refueled'] > 0): ?>
                                                <span class="px-2 py-1 rounded-full text-xs bg-green-500">
                                                    <?php echo number_format($reading['refueled'], 1); ?>L
                                                </span>
                                            <?php else: ?>
                                                <span class="px-2 py-1 rounded-full text-xs bg-gray-500">No</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="p-2"><?php echo htmlspecialchars($reading['remarks']); ?></td>
                                        <td class="p-2">
                                            <div class="flex space-x-2">
                                                <button onclick="editReading(<?php echo $reading['id']; ?>)" 
                                                        class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-xs transition-colors">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button onclick="deleteReading(<?php echo $reading['id']; ?>)" 
                                                        class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-xs transition-colors">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="mt-6 flex justify-center space-x-2">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>" 
                               class="px-3 py-2 rounded-lg <?php echo $i == $page ? 'bg-white bg-opacity-30 text-white' : 'bg-white bg-opacity-10 text-gray-300 hover:bg-opacity-20'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Reading Modal -->
    <div id="addReadingModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
        <div class="glass-card rounded-2xl p-6 w-full max-w-6xl max-h-[95vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-white">Add Speedboat Reading</h3>
                <button onclick="document.getElementById('addReadingModal').classList.add('hidden')" 
                        class="text-gray-300 hover:text-white text-xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="add">
                
                <!-- First Row -->
                <div class="grid grid-cols-4 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Boat Name</label>
                        <select name="boat_name" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                            <option value="">Select Boat</option>
                            <?php foreach ($speedboatNames as $boat): ?>
                                <option value="<?php echo htmlspecialchars($boat['name']); ?>">
                                    <?php echo htmlspecialchars($boat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Total Pax</label>
                        <input type="number" name="total_pax" min="0" max="50"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                               placeholder="Enter total number of passengers">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Date</label>
                        <input type="date" name="reading_date" required value="<?php echo date('Y-m-d'); ?>"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Trip Details</label>
                        <select name="trip_details" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                            <option value="">Select Trip Code</option>
                            <?php foreach ($tripCodes as $code => $description): ?>
                                <option value="<?php echo htmlspecialchars($code); ?>">
                                    <?php echo htmlspecialchars($code); ?> - <?php echo htmlspecialchars($description); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Second Row -->
                <div class="grid grid-cols-4 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Start Meter</label>
                        <input type="number" name="start_meter" step="0.01" required
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                               placeholder="Enter start meter">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">End Meter</label>
                        <input type="number" name="end_meter" step="0.01"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                               placeholder="Enter end meter">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Engine 1 Current Fuel (L)</label>
                        <input type="number" name="engine1_fuel" step="0.01"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                               placeholder="Enter current engine 1 fuel level">
                        <p class="text-xs text-gray-300 mt-1">Enter the current fuel level before refueling</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Engine 2 Current Fuel (L)</label>
                        <input type="number" name="engine2_fuel" step="0.01"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                               placeholder="Enter current engine 2 fuel level">
                        <p class="text-xs text-gray-300 mt-1">Enter the current fuel level before refueling</p>
                    </div>
                </div>
                
                <!-- Third Row -->
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Fuel Refueled (L)</label>
                        <input type="number" name="refueled" step="0.01" min="0"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                               placeholder="Enter total fuel amount refueled">
                        <p class="text-xs text-gray-300 mt-1">This will be added to current fuel levels (divided equally between engines)</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Remarks</label>
                        <textarea name="remarks" rows="3" 
                                  class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                                  placeholder="Optional remarks"></textarea>
                    </div>
                </div>
                
                <div class="flex space-x-4 pt-4">
                    <button type="submit" 
                            class="flex-1 bg-green-500 hover:bg-green-600 text-white py-3 px-6 rounded-lg transition-colors font-medium flex items-center justify-center">
                        <i class="fas fa-plus mr-2"></i>
                    </button>
                    <button type="button" onclick="document.getElementById('addReadingModal').classList.add('hidden')"
                            class="flex-1 bg-gray-500 hover:bg-gray-600 text-white py-3 px-6 rounded-lg transition-colors font-medium flex items-center justify-center">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Reading Modal -->
    <div id="editReadingModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
        <div class="glass-card rounded-2xl p-6 w-full max-w-6xl max-h-[95vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-white">Edit Speedboat Reading</h3>
                <button onclick="document.getElementById('editReadingModal').classList.add('hidden')" 
                        class="text-gray-300 hover:text-white text-xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="reading_id" id="edit_reading_id">
                
                <!-- First Row -->
                <div class="grid grid-cols-4 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Boat Name</label>
                        <select name="boat_name" id="edit_boat_name" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                            <option value="">Select Boat</option>
                            <?php foreach ($speedboatNames as $boat): ?>
                                <option value="<?php echo htmlspecialchars($boat['name']); ?>">
                                    <?php echo htmlspecialchars($boat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Total Pax</label>
                        <input type="number" name="total_pax" id="edit_total_pax" min="0" max="50"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                               placeholder="Enter total number of passengers">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Date</label>
                        <input type="date" name="reading_date" id="edit_reading_date" required
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Trip Details</label>
                        <select name="trip_details" id="edit_trip_details" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                            <option value="">Select Trip Code</option>
                            <?php foreach ($tripCodes as $code => $description): ?>
                                <option value="<?php echo htmlspecialchars($code); ?>">
                                    <?php echo htmlspecialchars($code); ?> - <?php echo htmlspecialchars($description); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Second Row -->
                <div class="grid grid-cols-4 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Start Meter</label>
                        <input type="number" name="start_meter" id="edit_start_meter" step="0.01" required
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                               placeholder="Enter start meter">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">End Meter</label>
                        <input type="number" name="end_meter" id="edit_end_meter" step="0.01"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                               placeholder="Enter end meter">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Engine 1 Current Fuel (L)</label>
                        <input type="number" name="engine1_fuel" id="edit_engine1_fuel" step="0.01"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                               placeholder="Enter current engine 1 fuel level">
                        <p class="text-xs text-gray-300 mt-1">Enter the current fuel level before refueling</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Engine 2 Current Fuel (L)</label>
                        <input type="number" name="engine2_fuel" id="edit_engine2_fuel" step="0.01"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                               placeholder="Enter current engine 2 fuel level">
                        <p class="text-xs text-gray-300 mt-1">Enter the current fuel level before refueling</p>
                    </div>
                </div>
                
                <!-- Third Row -->
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Fuel Refueled (L)</label>
                        <input type="number" name="refueled" id="edit_refueled" step="0.01" min="0"
                               class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                               placeholder="Enter total fuel amount refueled">
                        <p class="text-xs text-gray-300 mt-1">This will be added to current fuel levels (divided equally between engines)</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Remarks</label>
                        <textarea name="remarks" id="edit_remarks" rows="3" 
                                  class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                                  placeholder="Optional remarks"></textarea>
                    </div>
                </div>
                
                <div class="flex space-x-4 pt-4">
                    <button type="submit" 
                            class="flex-1 bg-blue-500 hover:bg-blue-600 text-white py-3 px-6 rounded-lg transition-colors font-medium flex items-center justify-center">
                        <i class="fas fa-save mr-2"></i>
                    </button>
                    <button type="button" onclick="document.getElementById('editReadingModal').classList.add('hidden')"
                            class="flex-1 bg-gray-500 hover:bg-gray-600 text-white py-3 px-6 rounded-lg transition-colors font-medium flex items-center justify-center">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Trip codes and their descriptions
        const tripCodes = {
            'CRM-HITH': 'Resort to hithadhoo',
            'HITH-CRM': 'Hitahdhoo to Resort',
            'GAN-CRM': 'Gan to Resort',
            'CRM-GAN': 'Resort to Gan',
            'CRM-MAR': 'Resort to Maradhoo',
            'MAR-CRM': 'Maradhoo to Resort',
            'CRM-FEYD': 'Resort to Feydhoo',
            'FEYD-CRM': 'Feydhoo to Resort',
            'CRM-STHP': 'Resort to South Palm',
            'STHP-CRM': 'South Palm to Resort',
            'CRM-MARF': 'Resort to Maradhoo Feydhoo',
            'MARF-CRM': 'Maradhoo Feydhoo to Resort',
            'CRM-FVM': 'Resort to Fuvahmula',
            'FVM-CRM': 'Fuvahmula to Resort',
            'CRM-HITH-CRM': 'Resort to hithadhoo',
            'CRM-GAN-CRM': 'Resort to Gan',
            'CRM-FEYD-CRM': 'Resort to Feydhoo',
            'CRM-MAR-CRM': 'Resort to Maradhoo',
            'CRM-MARF-CRM': 'Resort to Maradhoo Feydhoo',
            'CRM-STHP-CRM': 'Resort to South Palm',
            'CRM-FVM-CRM': 'Resort to Fuvahmula'
            
        };

        // Function to update remarks when trip code is selected
        function updateRemarks(tripDetailsSelect, remarksField) {
            const selectedCode = tripDetailsSelect.value;
            if (selectedCode && tripCodes[selectedCode]) {
                remarksField.value = tripCodes[selectedCode];
            } else {
                remarksField.value = '';
            }
        }

        // Close modals when clicking outside
        document.getElementById('addReadingModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });

        document.getElementById('editReadingModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });

        // Add event listeners for trip details selection
        document.addEventListener('DOMContentLoaded', function() {
            const addTripDetails = document.querySelector('select[name="trip_details"]');
            const addRemarks = document.querySelector('textarea[name="remarks"]');
            
            if (addTripDetails && addRemarks) {
                addTripDetails.addEventListener('change', function() {
                    updateRemarks(this, addRemarks);
                });
            }
        });

        // Edit reading function
        function editReading(readingId) {
            // Fetch reading data and populate edit modal
            fetch(`get_reading.php?id=${readingId}&type=speedboat`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('edit_reading_id').value = data.id;
                    document.getElementById('edit_boat_name').value = data.boat_name;
                    document.getElementById('edit_total_pax').value = data.total_pax || '';
                    document.getElementById('edit_reading_date').value = data.reading_date;
                    document.getElementById('edit_trip_details').value = data.trip_details || '';
                    document.getElementById('edit_start_meter').value = data.start_meter;
                    document.getElementById('edit_end_meter').value = data.end_meter;
                    document.getElementById('edit_engine1_fuel').value = data.engine1_fuel;
                    document.getElementById('edit_engine2_fuel').value = data.engine2_fuel;
                    document.getElementById('edit_refueled').value = data.refueled;
                    document.getElementById('edit_remarks').value = data.remarks;
                    document.getElementById('editReadingModal').classList.remove('hidden');
                    
                    // Add event listener for edit modal trip details
                    const editTripDetails = document.getElementById('edit_trip_details');
                    const editRemarks = document.getElementById('edit_remarks');
                    if (editTripDetails && editRemarks) {
                        editTripDetails.addEventListener('change', function() {
                            updateRemarks(this, editRemarks);
                        });
                    }
                    
                    // Add event listener for edit modal fuel distribution
                    const editRefueledInput = document.getElementById('edit_refueled');
                    const editEngine1Input = document.getElementById('edit_engine1_fuel');
                    const editEngine2Input = document.getElementById('edit_engine2_fuel');
                    const editBoatSelect = document.getElementById('edit_boat_name');
                    
                    if (editRefueledInput && editEngine1Input && editEngine2Input) {
                        editRefueledInput.addEventListener('input', function() {
                            distributeFuel(this, editEngine1Input, editEngine2Input);
                        });
                    }
                    
                    // Auto-populate fuel levels when boat is selected in edit modal
                    if (editBoatSelect && editEngine1Input && editEngine2Input) {
                        editBoatSelect.addEventListener('change', function() {
                            getCurrentFuelLevels(this.value, editEngine1Input, editEngine2Input);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading reading data');
                });
        }

        // Delete reading function
        function deleteReading(readingId) {
            if (confirm('Are you sure you want to delete this reading?')) {
                window.location.href = `?delete=${readingId}`;
            }
        }

        // Function to automatically distribute fuel between engines
        function distributeFuel(refueledInput, engine1Input, engine2Input) {
            const refueledAmount = parseFloat(refueledInput.value) || 0;
            if (refueledAmount > 0) {
                // Get current fuel levels from the input fields (if they exist)
                const currentEngine1 = parseFloat(engine1Input.value) || 0;
                const currentEngine2 = parseFloat(engine2Input.value) || 0;
                
                const fuelPerEngine = refueledAmount / 2;
                const newEngine1Fuel = currentEngine1 + fuelPerEngine;
                const newEngine2Fuel = currentEngine2 + fuelPerEngine;
                
                engine1Input.value = newEngine1Fuel.toFixed(2);
                engine2Input.value = newEngine2Fuel.toFixed(2);
                
                // Show a brief notification with calculation details
                const notification = document.createElement('div');
                notification.className = 'fixed top-4 right-4 bg-green-500 text-white px-4 py-2 rounded-lg z-50';
                notification.innerHTML = `
                    <div class="font-bold">Fuel Calculation:</div>
                    <div>Refueled: ${refueledAmount.toFixed(2)}L</div>
                    <div>Per Engine: ${fuelPerEngine.toFixed(2)}L</div>
                    <div>Engine 1: ${currentEngine1.toFixed(2)}L + ${fuelPerEngine.toFixed(2)}L = ${newEngine1Fuel.toFixed(2)}L</div>
                    <div>Engine 2: ${currentEngine2.toFixed(2)}L + ${fuelPerEngine.toFixed(2)}L = ${newEngine2Fuel.toFixed(2)}L</div>
                `;
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.remove();
                }, 4000);
            }
        }

        // Function to get current fuel levels for a boat
        function getCurrentFuelLevels(boatName, engine1Input, engine2Input) {
            if (boatName) {
                fetch(`get_reading.php?boat=${encodeURIComponent(boatName)}&type=speedboat_fuel`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            engine1Input.value = data.engine1_fuel || 0;
                            engine2Input.value = data.engine2_fuel || 0;
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching fuel levels:', error);
                    });
            }
        }

        // Add event listeners for fuel distribution
        document.addEventListener('DOMContentLoaded', function() {
            // Add modal fuel distribution
            const addRefueledInput = document.querySelector('input[name="refueled"]');
            const addEngine1Input = document.querySelector('input[name="engine1_fuel"]');
            const addEngine2Input = document.querySelector('input[name="engine2_fuel"]');
            const addBoatSelect = document.querySelector('select[name="boat_name"]');
            
            if (addRefueledInput && addEngine1Input && addEngine2Input) {
                addRefueledInput.addEventListener('input', function() {
                    distributeFuel(this, addEngine1Input, addEngine2Input);
                });
            }
            
            // Auto-populate fuel levels when boat is selected
            if (addBoatSelect && addEngine1Input && addEngine2Input) {
                addBoatSelect.addEventListener('change', function() {
                    getCurrentFuelLevels(this.value, addEngine1Input, addEngine2Input);
                });
            }
        });
    </script>
    <script src="assets/js/sidebar.js"></script>
</body>
</html>
