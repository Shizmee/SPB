<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in and is manager
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: dashboard.php');
    exit();
}

$message = '';
$error = '';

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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    if (empty($username) || empty($password)) {
        $error = 'Username and password are required';
    } else {
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Username already exists';
        } else {
            try {
                $pdo->beginTransaction();
                
                // Insert new user
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$username, $email, $hashedPassword, $role])) {
                    $userId = $pdo->lastInsertId();
                    
                    // Insert module permissions
                    $permissionStmt = $pdo->prepare("INSERT INTO user_module_permissions (user_id, module_name, can_access) VALUES (?, ?, ?)");
                    
                    // Get selected modules from form
                    $selectedModules = $_POST['modules'] ?? [];
                    
                    // Insert permissions for all modules
                    foreach ($availableModules as $category => $categoryData) {
                        foreach ($categoryData['modules'] as $moduleKey => $moduleName) {
                            $canAccess = in_array($moduleKey, $selectedModules) ? 1 : 0;
                            $permissionStmt->execute([$userId, $moduleKey, $canAccess]);
                        }
                    }
                    
                    $pdo->commit();
                    $message = 'User added successfully with selected module permissions!';
                    // Clear form data
                    $_POST = array();
                } else {
                    $pdo->rollBack();
                    $error = 'Error adding user';
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Error adding user: ' . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fuel Scan Buddy - Add User</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dark-blue-theme.css" rel="stylesheet">
</head>
<body>
    <?php $currentPage = 'add_user'; include 'sidebar.php'; ?>
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">Add New User</h1>
                    <p class="text-gray-200">Create a new user account with module access</p>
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

        <!-- Add User Form -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-6">User Information</h2>
                
                <form method="POST" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-white mb-2">
                                <i class="fas fa-user mr-2"></i>Username *
                            </label>
                            <input type="text" name="username" required
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                                   class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                                   placeholder="Enter username">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-white mb-2">
                                <i class="fas fa-envelope mr-2"></i>Email
                            </label>
                            <input type="email" name="email"
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                   class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                                   placeholder="Enter email (optional)">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-white mb-2">
                                <i class="fas fa-lock mr-2"></i>Password *
                            </label>
                            <input type="password" name="password" required
                                   class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                                   placeholder="Enter password">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-white mb-2">
                                <i class="fas fa-user-shield mr-2"></i>Role *
                            </label>
                            <select name="role" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                                <option value="">Select Role</option>
                                <option value="user" <?php echo (isset($_POST['role']) && $_POST['role'] === 'user') ? 'selected' : ''; ?>>User</option>
                                <option value="supervisor" <?php echo (isset($_POST['role']) && $_POST['role'] === 'supervisor') ? 'selected' : ''; ?>>Supervisor</option>
                                <option value="manager" <?php echo (isset($_POST['role']) && $_POST['role'] === 'manager') ? 'selected' : ''; ?>>Manager</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Module Access Section -->
                    <div class="bg-blue-500 bg-opacity-20 border border-blue-500 border-opacity-30 rounded-lg p-4">
                        <h3 class="text-white font-semibold mb-4">
                            <i class="fas fa-key mr-2"></i>Module Access Permissions
                        </h3>
                        <p class="text-gray-200 text-sm mb-4">Select which modules this user should have access to:</p>
                        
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
                                                       <?php echo (isset($_POST['modules']) && in_array($moduleKey, $_POST['modules'])) ? 'checked' : ''; ?>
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
                            <i class="fas fa-plus mr-2"></i>Add User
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
            const roleSelect = document.querySelector('select[name="role"]');
            const role = roleSelect.value;
            
            if (!role) {
                alert('Please select a role first');
                return;
            }
            
            // Deselect all first
            deselectAllModules();
            
            // Select modules based on role
            const checkboxes = document.querySelectorAll('input[name="modules[]"]');
            checkboxes.forEach(checkbox => {
                const moduleName = checkbox.value;
                
                if (role === 'manager') {
                    // Manager gets access to everything
                    checkbox.checked = true;
                } else if (role === 'supervisor') {
                    // Supervisor gets access to most modules except add_user and user_rights
                    if (!['add_user', 'user_rights'].includes(moduleName)) {
                        checkbox.checked = true;
                    }
                } else if (role === 'user') {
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
