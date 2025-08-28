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
        $vehicle_id = $_POST['vehicle_id'];
        $reading_date = $_POST['reading_date'];
        $reading_time = $_POST['reading_time'];
        $fuel_level = $_POST['fuel_level'];
        $notes = $_POST['notes'] ?? '';
        
        // Calculate fuel consumed (get previous reading)
        $stmt = $pdo->prepare("SELECT fuel_level FROM fuel_readings WHERE vehicle_id = ? ORDER BY reading_date DESC, reading_time DESC LIMIT 1");
        $stmt->execute([$vehicle_id]);
        $prevReading = $stmt->fetch();
        
        $fuel_consumed = 0;
        if ($prevReading) {
            $fuel_consumed = $prevReading['fuel_level'] - $fuel_level;
            if ($fuel_consumed < 0) $fuel_consumed = 0;
        }
        
        $stmt = $pdo->prepare("INSERT INTO fuel_readings (vehicle_id, reading_date, reading_time, fuel_level, fuel_consumed, notes, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$vehicle_id, $reading_date, $reading_time, $fuel_level, $fuel_consumed, $notes, $_SESSION['user_id']])) {
            $message = 'Fuel reading added successfully!';
        } else {
            $error = 'Error adding fuel reading';
        }
    }
}

// Get vehicles for dropdown
$stmt = $pdo->query("SELECT id, vehicle_name, vehicle_type FROM vehicles WHERE status = 'active' ORDER BY vehicle_type, vehicle_name");
$vehicles = $stmt->fetchAll();

// Get fuel readings with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$stmt = $pdo->query("SELECT COUNT(*) FROM fuel_readings");
$totalReadings = $stmt->fetchColumn();
$totalPages = ceil($totalReadings / $limit);

$stmt = $pdo->prepare("
    SELECT fr.*, v.vehicle_name, v.vehicle_type, u.username 
    FROM fuel_readings fr 
    JOIN vehicles v ON fr.vehicle_id = v.id 
    JOIN users u ON fr.user_id = u.id 
    ORDER BY fr.reading_date DESC, fr.reading_time DESC 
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
    <title>Fuel Scan Buddy - Fuel Readings</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dark-blue-theme.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #1e40af 100%);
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
    </style>
</head>
<body>
    <?php $currentPage = 'fuel_readings'; include 'sidebar.php'; ?>
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">Fuel Readings</h1>
                    <p class="text-gray-200">Manage fuel consumption readings</p>
                </div>
                <button onclick="document.getElementById('addReadingModal').classList.remove('hidden')" 
                        class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors">
                    <i class="fas fa-plus mr-2"></i>Add Reading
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

        <!-- Fuel Readings Table -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">All Fuel Readings</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-white">
                        <thead>
                            <tr class="border-b border-white border-opacity-20">
                                <th class="text-left p-2">Vehicle</th>
                                <th class="text-left p-2">Type</th>
                                <th class="text-left p-2">Date</th>
                                <th class="text-left p-2">Time</th>
                                <th class="text-left p-2">Fuel Level</th>
                                <th class="text-left p-2">Consumed</th>
                                <th class="text-left p-2">User</th>
                                <th class="text-left p-2">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($readings)): ?>
                                <tr>
                                    <td colspan="8" class="text-center p-4 text-gray-300">No readings found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($readings as $reading): ?>
                                    <tr class="border-b border-white border-opacity-10 hover:bg-white hover:bg-opacity-10">
                                        <td class="p-2"><?php echo htmlspecialchars($reading['vehicle_name']); ?></td>
                                        <td class="p-2">
                                            <span class="px-2 py-1 rounded-full text-xs 
                                                <?php echo $reading['vehicle_type'] == 'buggy' ? 'bg-blue-500' : 
                                                      ($reading['vehicle_type'] == 'dhoni' ? 'bg-green-500' : 'bg-purple-500'); ?>">
                                                <?php echo ucfirst($reading['vehicle_type']); ?>
                                            </span>
                                        </td>
                                        <td class="p-2"><?php echo date('M j, Y', strtotime($reading['reading_date'])); ?></td>
                                        <td class="p-2"><?php echo date('H:i', strtotime($reading['reading_time'])); ?></td>
                                        <td class="p-2"><?php echo $reading['fuel_level']; ?>L</td>
                                        <td class="p-2"><?php echo $reading['fuel_consumed']; ?>L</td>
                                        <td class="p-2"><?php echo htmlspecialchars($reading['username']); ?></td>
                                        <td class="p-2"><?php echo htmlspecialchars($reading['notes']); ?></td>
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
        <div class="glass-card rounded-2xl p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-white">Add Fuel Reading</h3>
                <button onclick="document.getElementById('addReadingModal').classList.add('hidden')" 
                        class="text-gray-300 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add">
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Vehicle</label>
                    <select name="vehicle_id" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                        <option value="">Select Vehicle</option>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <option value="<?php echo $vehicle['id']; ?>">
                                <?php echo htmlspecialchars($vehicle['vehicle_name']); ?> (<?php echo ucfirst($vehicle['vehicle_type']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Date</label>
                    <input type="date" name="reading_date" required value="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Time</label>
                    <input type="time" name="reading_time" required value="<?php echo date('H:i'); ?>"
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Fuel Level (L)</label>
                    <input type="number" name="fuel_level" step="0.01" required
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter fuel level">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Notes</label>
                    <textarea name="notes" rows="3" 
                              class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                              placeholder="Optional notes"></textarea>
                </div>
                
                <div class="flex space-x-3">
                    <button type="submit" 
                            class="flex-1 bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Add Reading
                    </button>
                    <button type="button" onclick="document.getElementById('addReadingModal').classList.add('hidden')"
                            class="flex-1 bg-gray-500 hover:bg-gray-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Close modal when clicking outside
        document.getElementById('addReadingModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });
    </script>
    <script src="assets/js/sidebar.js"></script>
</body>
</html>
