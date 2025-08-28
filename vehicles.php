<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Check if user has permission (manager or supervisor only)
if (!in_array($_SESSION['role'], ['manager', 'supervisor'])) {
    header('Location: dashboard.php');
    exit();
}

$message = '';
$error = '';

// Handle form submission for new vehicle
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'add') {
        $vehicle_name = $_POST['vehicle_name'];
        $vehicle_type = $_POST['vehicle_type'];
        $registration_number = $_POST['registration_number'];
        $capacity = $_POST['capacity'] ?: null;
        $status = $_POST['status'];
        $description = $_POST['description'] ?? '';
        
        $stmt = $pdo->prepare("INSERT INTO vehicles (vehicle_name, vehicle_type, registration_number, capacity, status, description, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$vehicle_name, $vehicle_type, $registration_number, $capacity, $status, $description, $_SESSION['user_id']])) {
            $message = 'Vehicle added successfully!';
        } else {
            $error = 'Error adding vehicle';
        }
    } elseif ($_POST['action'] == 'edit') {
        $vehicle_id = $_POST['vehicle_id'];
        $vehicle_name = $_POST['vehicle_name'];
        $vehicle_type = $_POST['vehicle_type'];
        $registration_number = $_POST['registration_number'];
        $capacity = $_POST['capacity'] ?: null;
        $status = $_POST['status'];
        $description = $_POST['description'] ?? '';
        
        $stmt = $pdo->prepare("UPDATE vehicles SET vehicle_name = ?, vehicle_type = ?, registration_number = ?, capacity = ?, status = ?, description = ? WHERE id = ?");
        if ($stmt->execute([$vehicle_name, $vehicle_type, $registration_number, $capacity, $status, $description, $vehicle_id])) {
            $message = 'Vehicle updated successfully!';
        } else {
            $error = 'Error updating vehicle';
        }
    }
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $vehicle_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM vehicles WHERE id = ?");
    if ($stmt->execute([$vehicle_id])) {
        $message = 'Vehicle deleted successfully!';
    } else {
        $error = 'Error deleting vehicle';
    }
}

// Get vehicle for edit (if edit action)
$editVehicle = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $vehicle_id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM vehicles WHERE id = ?");
    $stmt->execute([$vehicle_id]);
    $editVehicle = $stmt->fetch();
}

// Define vehicle types
$vehicleTypes = [
    'buggy' => 'Buggy',
    'speedboat' => 'Speedboat',
    'dhoni' => 'Dhoni',
    'other' => 'Other'
];

// Define status options
$statusOptions = [
    'active' => 'Active',
    'maintenance' => 'Maintenance',
    'inactive' => 'Inactive'
];

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Get total count for pagination
$stmt = $pdo->query("SELECT COUNT(*) FROM vehicles");
$totalVehicles = $stmt->fetchColumn();
$totalPages = ceil($totalVehicles / $limit);

// Get vehicles with pagination
$stmt = $pdo->prepare("SELECT v.*, u.username FROM vehicles v LEFT JOIN users u ON v.user_id = u.id ORDER BY v.created_at DESC LIMIT ? OFFSET ?");
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$vehicles = $stmt->fetchAll();

// Get vehicle statistics for KPI cards
$stmt = $pdo->query("SELECT COUNT(*) as total_vehicles FROM vehicles");
$totalVehiclesCount = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) as active_vehicles FROM vehicles WHERE status = 'active'");
$activeVehicles = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) as maintenance_vehicles FROM vehicles WHERE status = 'maintenance'");
$maintenanceVehicles = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) as inactive_vehicles FROM vehicles WHERE status = 'inactive'");
$inactiveVehicles = $stmt->fetchColumn() ?: 0;

$currentPage = 'vehicles';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Management - Transport System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dark-blue-theme.css">
</head>
<body class="bg-gradient-to-br from-dark blue-900 via-blue-800 to-blue-900 min-h-screen">
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <div class="glass-card p-4 lg:p-6 mb-4 lg:mb-6 mx-4 lg:mx-6">
            <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center gap-4">
                <div>
                    <h1 class="text-2xl lg:text-3xl font-bold text-white">Vehicle Management</h1>
                    <p class="text-blue-200 text-sm lg:text-base">Manage all vehicles in the system</p>
                </div>
                <?php if ($_SESSION['role'] === 'manager'): ?>
                <button onclick="document.getElementById('addVehicleModal').classList.remove('hidden')" 
                        class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors self-start lg:self-auto">
                    <i class="fas fa-plus mr-2"></i>
                    <span class="hidden sm:inline">Add Vehicle</span>
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="mx-4 lg:mx-6 mb-4 lg:mb-6 bg-green-500 text-white p-3 rounded-lg text-center">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mx-4 lg:mx-6 mb-4 lg:mb-6 bg-red-500 text-white p-3 rounded-lg text-center">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- KPI Cards -->
        <div class="mx-4 lg:mx-6 mb-6 lg:mb-8 grid grid-cols-2 lg:grid-cols-4 gap-3 lg:gap-6">
            <!-- Total Vehicles -->
            <div class="stat-card p-4 lg:p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-xs lg:text-sm">Total Vehicles</p>
                        <p class="text-xl lg:text-2xl font-bold text-white"><?php echo $totalVehiclesCount; ?></p>
                        <p class="text-gray-300 text-xs mt-1 lg:mt-2">All vehicles</p>
                    </div>
                    <div class="text-blue-400 text-2xl lg:text-3xl">
                        <i class="fas fa-car"></i>
                    </div>
                </div>
            </div>

            <!-- Active Vehicles -->
            <div class="stat-card p-4 lg:p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-xs lg:text-sm">Active Vehicles</p>
                        <p class="text-xl lg:text-2xl font-bold text-white"><?php echo $activeVehicles; ?></p>
                        <p class="text-gray-300 text-xs mt-1 lg:mt-2">In service</p>
                    </div>
                    <div class="text-green-400 text-2xl lg:text-3xl">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>

            <!-- Maintenance -->
            <div class="stat-card p-4 lg:p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-xs lg:text-sm">In Maintenance</p>
                        <p class="text-xl lg:text-2xl font-bold text-white"><?php echo $maintenanceVehicles; ?></p>
                        <p class="text-gray-300 text-xs mt-1 lg:mt-2">Under repair</p>
                    </div>
                    <div class="text-yellow-400 text-2xl lg:text-3xl">
                        <i class="fas fa-tools"></i>
                    </div>
                </div>
            </div>

            <!-- Inactive -->
            <div class="stat-card p-4 lg:p-6 rounded-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-300 text-xs lg:text-sm">Inactive</p>
                        <p class="text-xl lg:text-2xl font-bold text-white"><?php echo $inactiveVehicles; ?></p>
                        <p class="text-gray-300 text-xs mt-1 lg:mt-2">Out of service</p>
                    </div>
                    <div class="text-red-400 text-2xl lg:text-3xl">
                        <i class="fas fa-times-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vehicles Table -->
        <div class="mx-4 lg:mx-6 mb-6 lg:mb-8">
            <div class="glass-card p-4 lg:p-6">
                <h2 class="text-lg lg:text-xl font-bold text-white mb-4">Vehicle List</h2>
                
                <!-- Mobile Card View -->
                <div class="lg:hidden space-y-4">
                    <?php if (empty($vehicles)): ?>
                        <div class="text-center p-4 text-gray-300">No vehicles found</div>
                    <?php else: ?>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <div class="bg-white bg-opacity-5 rounded-lg p-4 border border-white border-opacity-10">
                                <div class="flex justify-between items-start mb-3">
                                    <div>
                                        <h3 class="text-white font-semibold"><?php echo htmlspecialchars($vehicle['vehicle_name']); ?></h3>
                                        <p class="text-gray-300 text-sm"><?php echo htmlspecialchars($vehicle['registration_number']); ?></p>
                                    </div>
                                    <div class="flex space-x-2">
                                        <button onclick="editVehicle(<?php echo $vehicle['id']; ?>)" 
                                                class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-xs transition-colors">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($_SESSION['role'] === 'manager'): ?>
                                        <button onclick="deleteVehicle(<?php echo $vehicle['id']; ?>)" 
                                                class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-xs transition-colors">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-3 text-sm">
                                    <div>
                                        <span class="text-gray-400">Type:</span>
                                        <span class="px-2 py-1 rounded-full text-xs bg-blue-500 ml-1">
                                            <?php echo htmlspecialchars($vehicleTypes[$vehicle['vehicle_type']] ?? $vehicle['vehicle_type']); ?>
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400">Capacity:</span>
                                        <span class="text-white ml-1"><?php echo $vehicle['capacity'] ? $vehicle['capacity'] . ' persons' : '-'; ?></span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400">Status:</span>
                                        <?php 
                                        $statusColor = '';
                                        switch($vehicle['status']) {
                                            case 'active':
                                                $statusColor = 'bg-green-500';
                                                break;
                                            case 'maintenance':
                                                $statusColor = 'bg-yellow-500';
                                                break;
                                            case 'inactive':
                                                $statusColor = 'bg-red-500';
                                                break;
                                            default:
                                                $statusColor = 'bg-gray-500';
                                        }
                                        ?>
                                        <span class="px-2 py-1 rounded-full text-xs <?php echo $statusColor; ?> ml-1">
                                            <?php echo htmlspecialchars($statusOptions[$vehicle['status']] ?? $vehicle['status']); ?>
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400">Added by:</span>
                                        <span class="text-white ml-1"><?php echo htmlspecialchars($vehicle['username']); ?></span>
                                    </div>
                                </div>
                                
                                <?php if (!empty($vehicle['description'])): ?>
                                <div class="mt-3 pt-3 border-t border-white border-opacity-10">
                                    <span class="text-gray-400 text-sm">Description:</span>
                                    <p class="text-white text-sm mt-1"><?php echo htmlspecialchars($vehicle['description']); ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Desktop Table View -->
                <div class="hidden lg:block overflow-x-auto">
                    <table class="w-full text-white">
                        <thead>
                            <tr class="border-b border-white border-opacity-20">
                                <th class="text-left p-2">Vehicle Name</th>
                                <th class="text-left p-2">Type</th>
                                <th class="text-left p-2">Registration</th>
                                <th class="text-left p-2">Capacity</th>
                                <th class="text-left p-2">Status</th>
                                <th class="text-left p-2">Description</th>
                                <th class="text-left p-2">Added By</th>
                                <th class="text-left p-2">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($vehicles)): ?>
                                <tr>
                                    <td colspan="8" class="text-center p-4 text-gray-300">No vehicles found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($vehicles as $vehicle): ?>
                                    <tr class="border-b border-white border-opacity-10 hover:bg-white hover:bg-opacity-10">
                                        <td class="p-2"><?php echo htmlspecialchars($vehicle['vehicle_name']); ?></td>
                                        <td class="p-2">
                                            <span class="px-2 py-1 rounded-full text-xs bg-blue-500">
                                                <?php echo htmlspecialchars($vehicleTypes[$vehicle['vehicle_type']] ?? $vehicle['vehicle_type']); ?>
                                            </span>
                                        </td>
                                        <td class="p-2"><?php echo htmlspecialchars($vehicle['registration_number']); ?></td>
                                        <td class="p-2"><?php echo $vehicle['capacity'] ? $vehicle['capacity'] . ' persons' : '-'; ?></td>
                                        <td class="p-2">
                                            <?php 
                                            $statusColor = '';
                                            switch($vehicle['status']) {
                                                case 'active':
                                                    $statusColor = 'bg-green-500';
                                                    break;
                                                case 'maintenance':
                                                    $statusColor = 'bg-yellow-500';
                                                    break;
                                                case 'inactive':
                                                    $statusColor = 'bg-red-500';
                                                    break;
                                                default:
                                                    $statusColor = 'bg-gray-500';
                                            }
                                            ?>
                                            <span class="px-2 py-1 rounded-full text-xs <?php echo $statusColor; ?>">
                                                <?php echo htmlspecialchars($statusOptions[$vehicle['status']] ?? $vehicle['status']); ?>
                                            </span>
                                        </td>
                                        <td class="p-2"><?php echo htmlspecialchars($vehicle['description']); ?></td>
                                        <td class="p-2"><?php echo htmlspecialchars($vehicle['username']); ?></td>
                                        <td class="p-2">
                                            <div class="flex space-x-2">
                                                <button onclick="editVehicle(<?php echo $vehicle['id']; ?>)" 
                                                        class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-xs transition-colors">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <?php if ($_SESSION['role'] === 'manager'): ?>
                                                <button onclick="deleteVehicle(<?php echo $vehicle['id']; ?>)" 
                                                        class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-xs transition-colors">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                <?php endif; ?>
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

    <!-- Add Vehicle Modal -->
    <div id="addVehicleModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
        <div class="glass-card rounded-2xl p-4 lg:p-6 w-full max-w-md max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg lg:text-xl font-bold text-white">Add Vehicle</h3>
                <button onclick="document.getElementById('addVehicleModal').classList.add('hidden')" 
                        class="text-gray-300 hover:text-white p-2">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add">
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Vehicle Name</label>
                    <input type="text" name="vehicle_name" required
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter vehicle name">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Vehicle Type</label>
                    <select name="vehicle_type" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                        <option value="">Select Type</option>
                        <?php foreach ($vehicleTypes as $key => $value): ?>
                            <option value="<?php echo $key; ?>"><?php echo htmlspecialchars($value); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Registration Number</label>
                    <input type="text" name="registration_number" required
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter registration number">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Capacity (persons)</label>
                    <input type="number" name="capacity" min="1"
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter capacity">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Status</label>
                    <select name="status" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                        <option value="">Select Status</option>
                        <?php foreach ($statusOptions as $key => $value): ?>
                            <option value="<?php echo $key; ?>"><?php echo htmlspecialchars($value); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Description</label>
                    <textarea name="description" rows="3" 
                              class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                              placeholder="Optional description"></textarea>
                </div>
                
                <div class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-3">
                    <button type="submit" 
                            class="flex-1 bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Add Vehicle
                    </button>
                    <button type="button" onclick="document.getElementById('addVehicleModal').classList.add('hidden')"
                            class="flex-1 bg-gray-500 hover:bg-gray-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Vehicle Modal -->
    <div id="editVehicleModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
        <div class="glass-card rounded-2xl p-4 lg:p-6 w-full max-w-md max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg lg:text-xl font-bold text-white">Edit Vehicle</h3>
                <button onclick="document.getElementById('editVehicleModal').classList.add('hidden')" 
                        class="text-gray-300 hover:text-white p-2">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="vehicle_id" id="edit_vehicle_id">
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Vehicle Name</label>
                    <input type="text" name="vehicle_name" id="edit_vehicle_name" required
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter vehicle name">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Vehicle Type</label>
                    <select name="vehicle_type" id="edit_vehicle_type" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                        <option value="">Select Type</option>
                        <?php foreach ($vehicleTypes as $key => $value): ?>
                            <option value="<?php echo $key; ?>"><?php echo htmlspecialchars($value); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Registration Number</label>
                    <input type="text" name="registration_number" id="edit_registration_number" required
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter registration number">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Capacity (persons)</label>
                    <input type="number" name="capacity" id="edit_capacity" min="1"
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter capacity">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Status</label>
                    <select name="status" id="edit_status" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                        <option value="">Select Status</option>
                        <?php foreach ($statusOptions as $key => $value): ?>
                            <option value="<?php echo $key; ?>"><?php echo htmlspecialchars($value); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Description</label>
                    <textarea name="description" id="edit_description" rows="3" 
                              class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                              placeholder="Optional description"></textarea>
                </div>
                
                <div class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-3">
                    <button type="submit" 
                            class="flex-1 bg-blue-500 hover:bg-blue-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Update Vehicle
                    </button>
                    <button type="button" onclick="document.getElementById('editVehicleModal').classList.add('hidden')"
                            class="flex-1 bg-gray-500 hover:bg-gray-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Close modals when clicking outside
        document.getElementById('addVehicleModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });

        document.getElementById('editVehicleModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });

        // Edit vehicle function
        function editVehicle(vehicleId) {
            // Fetch vehicle data and populate edit modal
            fetch(`get_vehicle.php?id=${vehicleId}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('edit_vehicle_id').value = data.id;
                    document.getElementById('edit_vehicle_name').value = data.vehicle_name;
                    document.getElementById('edit_vehicle_type').value = data.vehicle_type;
                    document.getElementById('edit_registration_number').value = data.registration_number;
                    document.getElementById('edit_capacity').value = data.capacity || '';
                    document.getElementById('edit_status').value = data.status;
                    document.getElementById('edit_description').value = data.description || '';
                    document.getElementById('editVehicleModal').classList.remove('hidden');
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading vehicle data');
                });
        }

        // Delete vehicle function
        function deleteVehicle(vehicleId) {
            if (confirm('Are you sure you want to delete this vehicle?')) {
                window.location.href = `?delete=${vehicleId}`;
            }
        }
    </script>
    <script src="assets/js/sidebar.js"></script>
</body>
</html>
