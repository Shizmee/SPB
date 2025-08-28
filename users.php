<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in and has appropriate role
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['manager', 'supervisor'])) {
    header('Location: dashboard.php');
    exit();
}

$message = '';
$error = '';

// Define available modules (same structure as edit_user_permissions.php)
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add') {
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $password = $_POST['password'];
            $role = $_POST['role'];
            $selectedModules = $_POST['modules'] ?? [];
            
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
                        
                        // Insert user
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
                        if ($stmt->execute([$username, $email, $hashedPassword, $role])) {
                            $userId = $pdo->lastInsertId();
                            
                            // Insert module permissions
                            $permissionStmt = $pdo->prepare("INSERT INTO user_module_permissions (user_id, module_name, can_access) VALUES (?, ?, ?)");
                            
                            // Insert permissions for all modules
                            foreach ($availableModules as $category => $categoryData) {
                                foreach ($categoryData['modules'] as $moduleKey => $moduleName) {
                                    $canAccess = in_array($moduleKey, $selectedModules) ? 1 : 0;
                                    $permissionStmt->execute([$userId, $moduleKey, $canAccess]);
                                }
                            }
                            
                            $pdo->commit();
                            $message = 'User added successfully with module permissions!';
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
        } elseif ($_POST['action'] == 'edit') {
            // Only managers can edit users
            if ($_SESSION['role'] !== 'manager') {
                $error = 'You do not have permission to edit users';
            } else {
                $id = $_POST['id'];
                $username = trim($_POST['username']);
                $email = trim($_POST['email']);
                $role = $_POST['role'];
                $password = $_POST['password'];
                
                if (empty($username)) {
                    $error = 'Username is required';
                } else {
                    if (!empty($password)) {
                        // Update with new password
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, role = ?, password = ? WHERE id = ?");
                        $params = [$username, $email, $role, $hashedPassword, $id];
                    } else {
                        // Update without changing password
                        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?");
                        $params = [$username, $email, $role, $id];
                    }
                    
                    if ($stmt->execute($params)) {
                        $message = 'User updated successfully!';
                    } else {
                        $error = 'Error updating user';
                    }
                }
            }
        } elseif ($_POST['action'] == 'delete') {
            // Only managers and supervisors can delete users
            if (!in_array($_SESSION['role'], ['manager', 'supervisor'])) {
                $error = 'You do not have permission to delete users';
            } else {
                $id = $_POST['id'];
                
                // Prevent deleting self
                if ($id == $_SESSION['user_id']) {
                    $error = 'You cannot delete your own account';
                } else {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    if ($stmt->execute([$id])) {
                        $message = 'User deleted successfully!';
                    } else {
                        $error = 'Error deleting user';
                    }
                }
            }
        }
    }
}

// Get users with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$stmt = $pdo->query("SELECT COUNT(*) FROM users");
$totalUsers = $stmt->fetchColumn();
$totalPages = ceil($totalUsers / $limit);

$stmt = $pdo->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fuel Scan Buddy - Users</title>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dark-blue-theme.css" rel="stylesheet">
</head>
<body>
    <?php $currentPage = 'users'; include 'sidebar.php'; ?>
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">User Management</h1>
                    <p class="text-gray-200">Manage system users and permissions</p>
                </div>
                <?php if ($_SESSION['role'] === 'manager'): ?>
                <button onclick="openAddUserModal()" 
                        class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors">
                    <i class="fas fa-plus mr-2"></i>Add User
                </button>
                <?php endif; ?>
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

        <!-- Users Table -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">All Users</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-white">
                        <thead>
                            <tr class="border-b border-white border-opacity-20">
                                <th class="text-left p-2">Username</th>
                                <th class="text-left p-2">Email</th>
                                <th class="text-left p-2">Role</th>
                                <th class="text-left p-2">Created</th>
                                <th class="text-left p-2">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="5" class="text-center p-4 text-gray-300">No users found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr class="border-b border-white border-opacity-10 hover:bg-white hover:bg-opacity-10">
                                        <td class="p-2"><?php echo htmlspecialchars($user['username']); ?></td>
                                        <td class="p-2"><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                                        <td class="p-2">
                                            <span class="px-2 py-1 rounded-full text-xs 
                                                <?php 
                                                switch($user['role']) {
                                                    case 'manager': echo 'bg-red-500'; break;
                                                    case 'supervisor': echo 'bg-orange-500'; break;
                                                    case 'user': echo 'bg-blue-500'; break;
                                                    default: echo 'bg-gray-500';
                                                }
                                                ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </td>
                                        <td class="p-2"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                        <td class="p-2">
                                            <?php if ($_SESSION['role'] === 'manager'): ?>
                                                <button onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)" 
                                                        class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-sm mr-2">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="edit_user_permissions.php?id=<?php echo $user['id']; ?>" 
                                                   class="bg-purple-500 hover:bg-purple-600 text-white px-2 py-1 rounded text-sm mr-2 inline-block"
                                                   title="Edit Module Permissions">
                                                    <i class="fas fa-key"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (in_array($_SESSION['role'], ['manager', 'supervisor']) && $user['id'] != $_SESSION['user_id']): ?>
                                                <button onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" 
                                                        class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-sm">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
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

    <!-- Add User Modal -->
    <div id="addUserModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
        <div class="glass-card rounded-2xl p-6 w-full max-w-4xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-white">Add User</h3>
                <button onclick="document.getElementById('addUserModal').classList.add('hidden')" 
                        class="text-gray-300 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add">
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Username</label>
                    <input type="text" name="username" required
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter username">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Email</label>
                    <input type="email" name="email"
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter email (optional)">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Password</label>
                    <input type="password" name="password" required
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter password">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Role</label>
                    <select name="role" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                        <option value="user">User</option>
                        <option value="supervisor">Supervisor</option>
                        <?php if ($_SESSION['role'] === 'manager'): ?>
                        <option value="manager">Manager</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Module Access</label>
                    <p class="text-xs text-gray-300 mb-3">Select which modules and pages this user should have access to. You can use the quick selection buttons below or manually select individual modules.</p>

                    <div class="bg-blue-500 bg-opacity-20 border border-blue-500 border-opacity-30 p-4 rounded-lg max-h-64 overflow-y-auto">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <?php foreach ($availableModules as $category => $categoryData): ?>
                                <div class="bg-white bg-opacity-10 p-3 rounded-lg border border-white border-opacity-20">
                                    <h4 class="text-sm font-semibold text-white mb-2 flex items-center">
                                        <i class="fas fa-folder mr-2"></i><?php echo htmlspecialchars($categoryData['name']); ?>
                                    </h4>
                                    <div class="space-y-2">
                                        <?php foreach ($categoryData['modules'] as $moduleKey => $moduleName): ?>
                                            <label class="flex items-center text-sm text-gray-200 hover:text-white cursor-pointer p-1 rounded hover:bg-white hover:bg-opacity-10">
                                                <input type="checkbox" name="modules[]" value="<?php echo htmlspecialchars($moduleKey); ?>" 
                                                       class="mr-3 rounded border-white border-opacity-30 bg-white bg-opacity-20 text-blue-500 focus:ring-blue-500 h-4 w-4">
                                                <span class="font-medium"><?php echo htmlspecialchars($moduleName); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Quick Selection Buttons -->
                        <div class="mt-4 flex flex-wrap gap-2">
                            <button type="button" onclick="selectAllModules()" class="bg-green-500 hover:bg-green-600 text-white px-3 py-2 rounded text-sm transition-colors font-medium">
                                <i class="fas fa-check-double mr-1"></i>Select All
                            </button>
                            <button type="button" onclick="deselectAllModules()" class="bg-red-500 hover:bg-red-600 text-white px-3 py-2 rounded text-sm transition-colors font-medium">
                                <i class="fas fa-times mr-1"></i>Deselect All
                            </button>
                            <button type="button" onclick="selectByRole()" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors font-medium">
                                <i class="fas fa-user-shield mr-1"></i>Select by Role
                            </button>
                            <span id="moduleCount" class="text-sm text-white ml-2 bg-white bg-opacity-20 px-2 py-2 rounded">0 modules selected</span>
                        </div>
                    </div>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" 
                            class="flex-1 bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Add User
                    </button>
                    <button type="button" onclick="document.getElementById('addUserModal').classList.add('hidden')"
                            class="flex-1 bg-gray-500 hover:bg-gray-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
        <div class="glass-card rounded-2xl p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-white">Edit User</h3>
                <button onclick="document.getElementById('editUserModal').classList.add('hidden')" 
                        class="text-gray-300 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Username</label>
                    <input type="text" name="username" id="edit_username" required
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Email</label>
                    <input type="email" name="email" id="edit_email"
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">New Password (leave blank to keep current)</label>
                    <input type="password" name="password" id="edit_password"
                           class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white"
                           placeholder="Enter new password (optional)">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white mb-2">Role</label>
                    <select name="role" id="edit_role" required class="w-full px-3 py-2 rounded-lg bg-white bg-opacity-20 border border-white border-opacity-30 text-white">
                        <option value="user">User</option>
                        <option value="supervisor">Supervisor</option>
                        <?php if ($_SESSION['role'] === 'manager'): ?>
                        <option value="manager">Manager</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="flex space-x-3">
                    <button type="submit" 
                            class="flex-1 bg-blue-500 hover:bg-blue-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Update User
                    </button>
                    <button type="button" onclick="document.getElementById('editUserModal').classList.add('hidden')"
                            class="flex-1 bg-gray-500 hover:bg-gray-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
        <div class="glass-card rounded-2xl p-6 w-full max-w-md">
            <div class="text-center">
                <i class="fas fa-exclamation-triangle text-4xl text-red-500 mb-4"></i>
                <h3 class="text-xl font-bold text-white mb-4">Confirm Delete</h3>
                <p class="text-gray-200 mb-6">Are you sure you want to delete user <span id="deleteUsername" class="font-bold"></span>? This action cannot be undone.</p>
                
                <form method="POST" class="flex space-x-3">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_id">
                    
                    <button type="submit" 
                            class="flex-1 bg-red-500 hover:bg-red-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Delete User
                    </button>
                    <button type="button" onclick="document.getElementById('deleteModal').classList.add('hidden')"
                            class="flex-1 bg-gray-500 hover:bg-gray-600 text-white py-2 px-4 rounded-lg transition-colors">
                        Cancel
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Close modal when clicking outside
        document.getElementById('addUserModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });

        document.getElementById('editUserModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });

        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });

        // Open add user modal function
        function openAddUserModal() {
            const modal = document.getElementById('addUserModal');
            modal.classList.remove('hidden');
            
            // Force a small delay to ensure DOM is ready
            setTimeout(() => {
                updateModuleCount();
            }, 100);
        }

        // Edit user function
        function editUser(user) {
            document.getElementById('edit_id').value = user.id;
            document.getElementById('edit_username').value = user.username;
            document.getElementById('edit_email').value = user.email || '';
            document.getElementById('edit_role').value = user.role;
            document.getElementById('edit_password').value = '';
            document.getElementById('editUserModal').classList.remove('hidden');
        }

        // Delete user function
        function deleteUser(id, username) {
            document.getElementById('delete_id').value = id;
            document.getElementById('deleteUsername').textContent = username;
            document.getElementById('deleteModal').classList.remove('hidden');
        }

        // Module selection functions

        // Update module selection when role changes
        document.addEventListener('DOMContentLoaded', function() {
            const roleSelect = document.querySelector('#addUserModal select[name="role"]');
            if (roleSelect) {
                roleSelect.addEventListener('change', selectByRole);
            }
            
            // Add event listeners for module checkboxes to update count
            const moduleCheckboxes = document.querySelectorAll('#addUserModal input[name="modules[]"]');
            moduleCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateModuleCount);
            });
            

        });

        // Update module count display
        function updateModuleCount() {
            const checkboxes = document.querySelectorAll('#addUserModal input[name="modules[]"]:checked');
            const countElement = document.getElementById('moduleCount');
            if (countElement) {
                countElement.textContent = `${checkboxes.length} modules selected`;
            }
        }

        // Update the existing functions to also update the count
        function selectAllModules() {
            const checkboxes = document.querySelectorAll('#addUserModal input[name="modules[]"]');
            checkboxes.forEach(checkbox => checkbox.checked = true);
            updateModuleCount();
        }
        
        function deselectAllModules() {
            const checkboxes = document.querySelectorAll('#addUserModal input[name="modules[]"]');
            checkboxes.forEach(checkbox => checkbox.checked = false);
            updateModuleCount();
        }
        
        function selectByRole() {
            const roleSelect = document.querySelector('#addUserModal select[name="role"]');
            const userRole = roleSelect.value;
            
            // Deselect all first
            deselectAllModules();
            
            // Select modules based on role
            const checkboxes = document.querySelectorAll('#addUserModal input[name="modules[]"]');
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
            updateModuleCount();
        }
    </script>
    <script src="assets/js/sidebar.js"></script>
</body>
</html>
