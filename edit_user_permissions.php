<?php
session_start();
require_once 'config/database.php';
require_once 'config/permissions.php';

// Check if user is logged in and is manager
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: dashboard.php');
    exit();
}

$message = '';
$error = '';
$user = null;
$userPermissions = [];

// Define available modules
$availableModules = [
    'operator' => [
        'name' => 'Operator Module',
        'modules' => [
            'call_log' => 'Call Log',
            'call_report' => 'Call Report Log'
        ]
    ],
    'reading' => [
        'name' => 'Reading Module',
        'modules' => [
            'buggy_readings' => 'Buggy Readings',
            'speedboat_readings' => 'Speed Boat Readings',
            'dhoni_readings' => 'Dhoni Readings'
        ]
    ],
    'report' => [
        'name' => 'Report Module',
        'modules' => [
            'buggy_reports' => 'Buggy Reports',
            'speedboat_reports' => 'Speed Boat Reports',
            'dhoni_reports' => 'Dhoni Reports'
        ]
    ],
    'admin' => [
        'name' => 'Admin Module',
        'modules' => [
            'users' => 'User List',
            'vehicles' => 'Vehicle Management',
            'add_user' => 'Add User',
            'user_rights' => 'User Rights'
        ]
    ]
];

// Get user ID from URL
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($userId <= 0) {
    header('Location: users.php');
    exit();
}

// Get user information
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: users.php');
    exit();
}

// Get user's current permissions
$stmt = $pdo->prepare("SELECT module_name, can_access FROM user_module_permissions WHERE user_id = ?");
$stmt->execute([$userId]);
$permissions = $stmt->fetchAll();

foreach ($permissions as $permission) {
    $userPermissions[$permission['module_name']] = $permission['can_access'] == 1;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Get selected modules from form
        $selectedModules = $_POST['modules'] ?? [];
        
        // Debug: Log the received data
        error_log("POST data received: " . print_r($_POST, true));
        error_log("Selected modules: " . print_r($selectedModules, true));
        
        // First, delete all existing permissions for this user
        $deleteStmt = $pdo->prepare("DELETE FROM user_module_permissions WHERE user_id = ?");
        $deleteStmt->execute([$userId]);
        
        // Then insert new permissions
        $insertStmt = $pdo->prepare("INSERT INTO user_module_permissions (user_id, module_name, can_access) VALUES (?, ?, ?)");
        
        // Insert permissions for all modules
        foreach ($availableModules as $category => $categoryData) {
            foreach ($categoryData['modules'] as $moduleKey => $moduleName) {
                $canAccess = in_array($moduleKey, $selectedModules) ? 1 : 0;
                $insertStmt->execute([$userId, $moduleKey, $canAccess]);
            }
        }
        
        $pdo->commit();
        
        // Log the update for debugging
        error_log("Permissions updated for user ID $userId. Selected modules: " . implode(', ', $selectedModules));
        
        $message = 'User permissions updated successfully!';
        
        // Refresh user permissions
        $stmt = $pdo->prepare("SELECT module_name, can_access FROM user_module_permissions WHERE user_id = ?");
        $stmt->execute([$userId]);
        $permissions = $stmt->fetchAll();
        
        $userPermissions = [];
        foreach ($permissions as $permission) {
            $userPermissions[$permission['module_name']] = $permission['can_access'] == 1;
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Error updating user permissions: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fuel Scan Buddy - Edit User Permissions</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dark-blue-theme.css" rel="stylesheet">
</head>
<body>
    <?php $currentPage = 'edit_permissions'; include 'sidebar.php'; ?>
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">Edit User Permissions</h1>
                    <p class="text-gray-200">Manage module access for <?php echo htmlspecialchars($user['username']); ?></p>
                </div>
                <a href="users.php" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Users
                </a>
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
        
        <!-- Debug Information (remove in production) -->
        <?php if (isset($_GET['debug'])): ?>
            <div class="mx-6 mb-6 bg-yellow-500 bg-opacity-20 border border-yellow-500 border-opacity-30 p-4 rounded-lg">
                <h3 class="text-white font-semibold mb-2">Debug Information:</h3>
                <p class="text-gray-200 text-sm">User ID: <?php echo $userId; ?></p>
                <p class="text-gray-200 text-sm">Current Permissions: <?php echo count($userPermissions); ?> modules</p>
                <p class="text-gray-200 text-sm">Available Modules: <?php echo count($availableModules); ?> categories</p>
                <div class="mt-2">
                    <p class="text-gray-200 text-sm font-semibold">Current Permissions:</p>
                    <ul class="text-gray-200 text-xs">
                        <?php foreach ($userPermissions as $module => $hasAccess): ?>
                            <li><?php echo $module; ?>: <?php echo $hasAccess ? 'Yes' : 'No'; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <!-- User Information -->
        <div class="mx-6 mb-6">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">User Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Username</label>
                        <p class="text-white"><?php echo htmlspecialchars($user['username']); ?></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Email</label>
                        <p class="text-white"><?php echo htmlspecialchars($user['email'] ?: 'Not provided'); ?></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Role</label>
                        <span class="inline-block px-2 py-1 text-xs font-semibold rounded-full 
                            <?php 
                            if ($user['role'] === 'manager') echo 'bg-red-500 text-white';
                            elseif ($user['role'] === 'supervisor') echo 'bg-orange-500 text-white';
                            else echo 'bg-blue-500 text-white';
                            ?>">
                            <?php echo ucfirst(htmlspecialchars($user['role'])); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Permissions Form -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-6">Module Access Permissions</h2>
                
                <form method="POST" class="space-y-6">
                    <div class="bg-blue-500 bg-opacity-20 border border-blue-500 border-opacity-30 rounded-lg p-4">
                        <h3 class="text-white font-semibold mb-4">
                            <i class="fas fa-key mr-2"></i>Select Modules for Access
                        </h3>
                        <p class="text-gray-200 text-sm mb-4">Check the modules this user should have access to:</p>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <?php foreach ($availableModules as $category => $categoryData): ?>
                                <div class="bg-white bg-opacity-10 rounded-lg p-4">
                                    <h4 class="text-white font-medium mb-3 flex items-center">
                                        <i class="fas fa-folder mr-2"></i><?php echo htmlspecialchars($categoryData['name']); ?>
                                    </h4>
                                    <div class="space-y-2">
                                        <?php foreach ($categoryData['modules'] as $moduleKey => $moduleName): ?>
                                            <label class="flex items-center text-gray-200 hover:text-white cursor-pointer">
                                                <input type="checkbox" name="modules[]" value="<?php echo htmlspecialchars($moduleKey); ?>"
                                                       <?php echo (isset($userPermissions[$moduleKey]) && $userPermissions[$moduleKey]) ? 'checked' : ''; ?>
                                                       class="mr-3 rounded border-white border-opacity-30 bg-white bg-opacity-20 text-blue-500 focus:ring-blue-500">
                                                <span class="text-sm"><?php echo htmlspecialchars($moduleName); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Quick Selection Buttons -->
                        <div class="mt-4 flex flex-wrap gap-2">
                            <button type="button" onclick="selectAllModules()" class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-sm transition-colors">
                                <i class="fas fa-check-double mr-1"></i>Select All
                            </button>
                            <button type="button" onclick="deselectAllModules()" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm transition-colors">
                                <i class="fas fa-times mr-1"></i>Deselect All
                            </button>
                            <button type="button" onclick="selectByRole()" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm transition-colors">
                                <i class="fas fa-user-shield mr-1"></i>Select by Role
                            </button>
                        </div>
                    </div>
                    
                    <div class="bg-yellow-500 bg-opacity-20 border border-yellow-500 border-opacity-30 rounded-lg p-4">
                        <h3 class="text-white font-semibold mb-2">Role Permissions:</h3>
                        <ul class="text-gray-200 text-sm space-y-1">
                            <li><strong>Manager:</strong> Full access - can add, edit, delete users and access all features</li>
                            <li><strong>Supervisor:</strong> Can edit and delete records, view reports, manage users and vehicles</li>
                            <li><strong>User:</strong> Can enter data, no edit or delete permissions, limited module access</li>
                        </ul>
                    </div>
                    
                    <div class="flex space-x-4">
                        <button type="submit" 
                                class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg transition-colors">
                            <i class="fas fa-save mr-2"></i>Update Permissions
                        </button>
                        <a href="users.php" 
                           class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg transition-colors">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="assets/js/sidebar.js"></script>
    <script>
        function selectAllModules() {
            const checkboxes = document.querySelectorAll('input[name="modules[]"]');
            checkboxes.forEach(checkbox => checkbox.checked = true);
        }
        
        function deselectAllModules() {
            const checkboxes = document.querySelectorAll('input[name="modules[]"]');
            checkboxes.forEach(checkbox => checkbox.checked = false);
        }
        
        function selectByRole() {
            const userRole = '<?php echo $user['role']; ?>';
            
            // Deselect all first
            deselectAllModules();
            
            // Select modules based on role
            const checkboxes = document.querySelectorAll('input[name="modules[]"]');
            checkboxes.forEach(checkbox => {
                const moduleName = checkbox.value;
                
                if (userRole === 'manager') {
                    // Manager gets access to everything
                    checkbox.checked = true;
                } else if (userRole === 'supervisor') {
                    // Supervisor gets access to most modules except add_user and user_rights
                    if (!['add_user', 'user_rights'].includes(moduleName)) {
                        checkbox.checked = true;
                    }
                } else if (userRole === 'user') {
                    // User gets access to reading modules only
                    if (['call_log', 'call_report', 'buggy_readings', 'speedboat_readings', 'dhoni_readings'].includes(moduleName)) {
                        checkbox.checked = true;
                    }
                }
            });
        }
    </script>
</body>
</html>
