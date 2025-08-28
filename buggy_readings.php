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
        $start_km = $_POST['start_km'];
        $end_km = $_POST['end_km'] ?: null;
        $remarks = $_POST['remarks'] ?? '';
        
        // Get current user's name
        $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user_name = $stmt->fetchColumn();
        
        // Calculate total KM only if end_km is provided
        $total_km = 0;
        if ($end_km !== null && $end_km > 0) {
            $total_km = $end_km - $start_km;
            if ($total_km < 0) $total_km = 0;
        }
        
        $stmt = $pdo->prepare("INSERT INTO buggy_readings (vehicle_id, reading_date, porter, start_km, end_km, total_km, remarks, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$vehicle_id, $reading_date, $user_name, $start_km, $end_km, $total_km, $remarks, $_SESSION['user_id']])) {
            $message = 'Buggy reading added successfully!';
        } else {
            $error = 'Error adding buggy reading';
        }
    } elseif ($_POST['action'] == 'edit') {
        $reading_id = $_POST['reading_id'];
        $vehicle_id = $_POST['vehicle_id'];
        $reading_date = $_POST['reading_date'];
        $start_km = $_POST['start_km'];
        $end_km = $_POST['end_km'] ?: null;
        $remarks = $_POST['remarks'] ?? '';
        
        // Get current user's name
        $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user_name = $stmt->fetchColumn();
        
        // Calculate total KM only if end_km is provided
        $total_km = 0;
        if ($end_km !== null && $end_km > 0) {
            $total_km = $end_km - $start_km;
            if ($total_km < 0) $total_km = 0;
        }
        
        $stmt = $pdo->prepare("UPDATE buggy_readings SET vehicle_id = ?, reading_date = ?, porter = ?, start_km = ?, end_km = ?, total_km = ?, remarks = ? WHERE id = ?");
        if ($stmt->execute([$vehicle_id, $reading_date, $user_name, $start_km, $end_km, $total_km, $remarks, $reading_id])) {
            $message = 'Buggy reading updated successfully!';
        } else {
            $error = 'Error updating buggy reading';
        }
    }
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $reading_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM buggy_readings WHERE id = ?");
    if ($stmt->execute([$reading_id])) {
        $message = 'Buggy reading deleted successfully!';
    } else {
        $error = 'Error deleting buggy reading';
    }
}

// Get reading for edit (if edit action)
$editReading = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $reading_id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM buggy_readings WHERE id = ?");
    $stmt->execute([$reading_id]);
    $editReading = $stmt->fetch();
}

// Get only buggy vehicles for dropdown
$stmt = $pdo->query("SELECT id, vehicle_name, vehicle_type FROM vehicles WHERE status = 'active' AND vehicle_type = 'buggy' ORDER BY vehicle_name");
$vehicles = $stmt->fetchAll();

// Get buggy statistics for KPI cards
$stmt = $pdo->query("SELECT COUNT(*) as total_buggies FROM vehicles WHERE status = 'active' AND vehicle_type = 'buggy'");
$totalBuggies = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) as total_readings FROM buggy_readings br JOIN vehicles v ON br.vehicle_id = v.id WHERE v.vehicle_type = 'buggy'");
$totalReadings = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT SUM(total_km) as total_distance FROM buggy_readings br JOIN vehicles v ON br.vehicle_id = v.id WHERE v.vehicle_type = 'buggy'");
$totalDistance = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) as this_month FROM buggy_readings br JOIN vehicles v ON br.vehicle_id = v.id WHERE v.vehicle_type = 'buggy' AND MONTH(br.reading_date) = MONTH(CURRENT_DATE()) AND YEAR(br.reading_date) = YEAR(CURRENT_DATE())");
$thisMonth = $stmt->fetchColumn() ?: 0;

// Get buggy readings with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$stmt = $pdo->query("SELECT COUNT(*) FROM buggy_readings br JOIN vehicles v ON br.vehicle_id = v.id WHERE v.vehicle_type = 'buggy'");
$totalRecords = $stmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

$stmt = $pdo->prepare("
    SELECT br.*, v.vehicle_name, v.vehicle_type, u.username 
    FROM buggy_readings br 
    JOIN vehicles v ON br.vehicle_id = v.id 
    JOIN users u ON br.user_id = u.id 
    WHERE v.vehicle_type = 'buggy'
    ORDER BY br.reading_date DESC, br.id DESC 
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
    <title>Fuel Scan Buddy - Buggy Readings</title>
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
    <?php $currentPage = 'buggy_readings'; include 'sidebar.php'; ?>
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">Buggy Readings</h1>
                    <p class="text-gray-200">Monitor and manage buggy fuel consumption</p>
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
            <!-- Total Buggies -->
            <div class="stat-card p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-sm">Total Buggies</p>
                        <p class="text-2xl font-bold text-white"><?php echo $totalBuggies; ?></p>
                        <p class="text-gray-300 text-xs mt-2">Active vehicles</p>
                    </div>
                    <div class="text-blue-400 text-3xl">
                        <i class="fas fa-car"></i>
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
                        <p class="text-2xl font-bold text-white"><?php echo number_format($totalDistance, 0); ?> KM</p>
                        <p class="text-gray-300 text-xs mt-2">Cumulative distance</p>
                    </div>
                    <div class="text-purple-400 text-3xl">
                        <i class="fas fa-road"></i>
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

        <!-- Buggy Readings Table -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Buggy Readings</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-white">
                        <thead>
                            <tr class="border-b border-white border-opacity-20">
                                <th class="text-left p-2">Date</th>
                                <th class="text-left p-2">Buggy Name</th>
                                <th class="text-left p-2">User Name</th>
                                <th class="text-left p-2">Start KM</th>
                                <th class="text-left p-2">End KM</th>
                                <th class="text-left p-2">Total KM</th>
                                <th class="text-left p-2">Remarks</th>
                                <th class="text-left p-2">Actions</th>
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
                                        <td class="p-2"><?php echo date('M j, Y', strtotime($reading['reading_date'])); ?></td>
                                        <td class="p-2"><?php echo htmlspecialchars($reading['vehicle_name']); ?></td>
                                        <td class="p-2"><?php echo htmlspecialchars($reading['username']); ?></td>
                                        <td class="p-2"><?php echo number_format($reading['start_km'], 0); ?> KM</td>
                                        <td class="p-2"><?php echo $reading['end_km'] ? number_format($reading['end_km'], 0) . ' KM' : '-'; ?></td>
                                        <td class="p-2">
                                            <?php if ($reading['total_km'] > 0): ?>
                                                <span class="px-2 py-1 rounded-full text-xs bg-blue-500">
                                                    <?php echo number_format($reading['total_km'], 0); ?> KM
                                                </span>
                                            <?php else: ?>
                                                <span class="px-2 py-1 rounded-full text-xs bg-gray-500">
                                                    -
                                                </span>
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
        <div class="glass-card rounded-2xl p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-white">Add Buggy Reading</h3>
                <button onclick="document.getElementById('addReadingModal').classList.add('hidden')" 
                        class="text-gray-300 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add">
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Buggy</label>
                    <select name="vehicle_id" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                        <option value="">Select Buggy</option>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <option value="<?php echo $vehicle['id']; ?>">
                                <?php echo htmlspecialchars($vehicle['vehicle_name']); ?>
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
                    <label class="block text-sm font-medium text-white mb-2">Start KM</label>
                    <input type="number" name="start_km" step="0.01" required
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter start kilometer">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">End KM</label>
                    <input type="number" name="end_km" step="0.01"
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter end kilometer">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Remarks</label>
                    <textarea name="remarks" rows="3" 
                              class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                              placeholder="Optional remarks"></textarea>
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

    <!-- Edit Reading Modal -->
    <div id="editReadingModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
        <div class="glass-card rounded-2xl p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-white">Edit Buggy Reading</h3>
                <button onclick="document.getElementById('editReadingModal').classList.add('hidden')" 
                        class="text-gray-300 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="reading_id" id="edit_reading_id">
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Buggy</label>
                    <select name="vehicle_id" id="edit_vehicle_id" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                        <option value="">Select Buggy</option>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <option value="<?php echo $vehicle['id']; ?>">
                                <?php echo htmlspecialchars($vehicle['vehicle_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Date</label>
                    <input type="date" name="reading_date" id="edit_reading_date" required
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                </div>
                

                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Start KM</label>
                    <input type="number" name="start_km" id="edit_start_km" step="0.01" required
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter start kilometer">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">End KM</label>
                    <input type="number" name="end_km" id="edit_end_km" step="0.01"
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter end kilometer">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Remarks</label>
                    <textarea name="remarks" id="edit_remarks" rows="3" 
                              class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                              placeholder="Optional remarks"></textarea>
                </div>
                
                <div class="flex space-x-3">
                    <button type="submit" 
                            class="flex-1 bg-blue-500 hover:bg-blue-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Update Reading
                    </button>
                    <button type="button" onclick="document.getElementById('editReadingModal').classList.add('hidden')"
                            class="flex-1 bg-gray-500 hover:bg-gray-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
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

        // Edit reading function
        function editReading(readingId) {
            // Fetch reading data and populate edit modal
            fetch(`get_reading.php?id=${readingId}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('edit_reading_id').value = data.id;
                    document.getElementById('edit_vehicle_id').value = data.vehicle_id;
                    document.getElementById('edit_reading_date').value = data.reading_date;

                    document.getElementById('edit_start_km').value = data.start_km;
                    document.getElementById('edit_end_km').value = data.end_km;
                    document.getElementById('edit_remarks').value = data.remarks;
                    document.getElementById('editReadingModal').classList.remove('hidden');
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
    </script>
    <script src="assets/js/sidebar.js"></script>
</body>
</html>
