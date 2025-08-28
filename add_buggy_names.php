<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in and has appropriate permissions
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['manager', 'supervisor'])) {
    header('Location: index.php');
    exit();
}

$message = '';
$error = '';

// Define the buggy names to add
$buggyNames = [
    'Delta', 'Echo', 'Fox', 'Mike', 'Oscar', 'Romeo', 'Sierra', 'Victor', 
    'Whisky', 'X-Ray', 'Yankee', 'Zooloo', 'Golf', 'Lima', 'Ferrari', 
    'Cindrella', 'Uniform', 'Tango', 'Papa', 'Kilo', 'November', 'Car', 
    'Pickup', 'Juliet'
];

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_buggies'])) {
    try {
        $pdo->beginTransaction();
        
        $addedCount = 0;
        $updatedCount = 0;
        
        foreach ($buggyNames as $index => $buggyName) {
            $registrationNumber = 'BG-' . strtoupper($buggyName) . '-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT);
            
            // Check if buggy already exists
            $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE vehicle_name = ? AND vehicle_type = 'buggy'");
            $stmt->execute([$buggyName]);
            $existingVehicle = $stmt->fetch();
            
            if ($existingVehicle) {
                // Update existing buggy
                $stmt = $pdo->prepare("UPDATE vehicles SET 
                    registration_number = ?, 
                    capacity = 6, 
                    status = 'active', 
                    description = ? 
                    WHERE id = ?");
                $stmt->execute([
                    $registrationNumber,
                    "Electric buggy for transport services",
                    $existingVehicle['id']
                ]);
                $updatedCount++;
            } else {
                // Insert new buggy
                $stmt = $pdo->prepare("INSERT INTO vehicles (vehicle_name, vehicle_type, registration_number, capacity, status, description, user_id) VALUES (?, 'buggy', ?, 6, 'active', ?, ?)");
                $stmt->execute([
                    $buggyName,
                    $registrationNumber,
                    "Electric buggy for transport services",
                    $_SESSION['user_id']
                ]);
                $addedCount++;
            }
        }
        
        $pdo->commit();
        
        if ($addedCount > 0 && $updatedCount > 0) {
            $message = "Successfully added $addedCount new buggies and updated $updatedCount existing buggies!";
        } elseif ($addedCount > 0) {
            $message = "Successfully added $addedCount new buggies!";
        } elseif ($updatedCount > 0) {
            $message = "Successfully updated $updatedCount existing buggies!";
        } else {
            $message = "All buggies are already up to date!";
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// Get current buggies for display
$stmt = $pdo->prepare("SELECT vehicle_name, registration_number, status FROM vehicles WHERE vehicle_type = 'buggy' ORDER BY vehicle_name");
$stmt->execute();
$currentBuggies = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Buggy Names - Transport System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dark-blue-theme.css">
</head>
<body class="bg-gradient-to-br from-blue-900 via-blue-800 to-blue-900 min-h-screen">
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">Add Buggy Names</h1>
                    <p class="text-gray-200">Add the specified buggy names to the system</p>
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-white">Total Buggies</div>
                    <div class="text-3xl font-bold text-green-400"><?php echo count($currentBuggies); ?></div>
                </div>
            </div>
        </header>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="mx-6 mb-6">
                <div class="bg-green-500 bg-opacity-20 border border-green-500 text-green-300 px-4 py-3 rounded-lg">
                    <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($message); ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mx-6 mb-6">
                <div class="bg-red-500 bg-opacity-20 border border-red-500 text-red-300 px-4 py-3 rounded-lg">
                    <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($error); ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Buggy Names to Add -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Buggy Names to Add</h2>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4 mb-6">
                    <?php foreach ($buggyNames as $buggyName): ?>
                        <div class="bg-white bg-opacity-10 rounded-lg p-3 text-center">
                            <span class="text-white font-semibold"><?php echo htmlspecialchars($buggyName); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <form method="POST" class="text-center">
                    <button type="submit" name="add_buggies" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-lg transition-colors">
                        <i class="fas fa-plus mr-2"></i>Add All Buggy Names
                    </button>
                </form>
            </div>
        </div>

        <!-- Current Buggies -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Current Buggies in System</h2>
                <?php if (empty($currentBuggies)): ?>
                    <div class="text-center p-4 text-gray-300">No buggies found in the system</div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                        <?php foreach ($currentBuggies as $buggy): ?>
                            <div class="bg-white bg-opacity-10 rounded-lg p-4">
                                <div class="flex justify-between items-start mb-2">
                                    <h3 class="text-white font-semibold"><?php echo htmlspecialchars($buggy['vehicle_name']); ?></h3>
                                    <span class="px-2 py-1 rounded-full text-xs <?php echo $buggy['status'] === 'active' ? 'bg-green-500' : 'bg-yellow-500'; ?>">
                                        <?php echo ucfirst($buggy['status']); ?>
                                    </span>
                                </div>
                                <p class="text-gray-300 text-sm"><?php echo htmlspecialchars($buggy['registration_number']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Navigation -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <div class="flex flex-wrap gap-4">
                    <a href="vehicles.php" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-car mr-2"></i>Manage Vehicles
                    </a>
                    <a href="buggy_reports.php" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-chart-bar mr-2"></i>Buggy Reports
                    </a>
                    <a href="dashboard.php" class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/sidebar.js"></script>
</body>
</html>
