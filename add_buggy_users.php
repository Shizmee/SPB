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

// Define the buggy names (same as before)
$buggyNames = [
    'Delta', 'Echo', 'Fox', 'Mike', 'Oscar', 'Romeo', 'Sierra', 'Victor', 
    'Whisky', 'X-Ray', 'Yankee', 'Zooloo', 'Golf', 'Lima', 'Ferrari', 
    'Cindrella', 'Uniform', 'Tango', 'Papa', 'Kilo', 'November', 'Car', 
    'Pickup', 'Juliet'
];

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_users'])) {
    try {
        $pdo->beginTransaction();
        
        $addedCount = 0;
        $updatedCount = 0;
        
        foreach ($buggyNames as $buggyName) {
            // Check if user already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$buggyName]);
            $existingUser = $stmt->fetch();
            
            if ($existingUser) {
                // Update existing user
                $hashedPassword = password_hash($buggyName, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET 
                    password = ?, 
                    role = 'user',
                    email = ?,
                    status = 'active'
                    WHERE id = ?");
                $stmt->execute([
                    $hashedPassword,
                    strtolower($buggyName) . '@buggy.local',
                    $existingUser['id']
                ]);
                
                // Update permissions for existing user
                $stmt = $pdo->prepare("DELETE FROM user_module_permissions WHERE user_id = ?");
                $stmt->execute([$existingUser['id']]);
                
                // Add buggy reading permission
                $stmt = $pdo->prepare("INSERT INTO user_module_permissions (user_id, module_name, can_access) VALUES (?, 'buggy_readings', 1)");
                $stmt->execute([$existingUser['id']]);
                
                $updatedCount++;
            } else {
                // Insert new user
                $hashedPassword = password_hash($buggyName, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, email, role, status) VALUES (?, ?, ?, 'user', 'active')");
                $stmt->execute([
                    $buggyName,
                    $hashedPassword,
                    strtolower($buggyName) . '@buggy.local'
                ]);
                
                $newUserId = $pdo->lastInsertId();
                
                // Add buggy reading permission
                $stmt = $pdo->prepare("INSERT INTO user_module_permissions (user_id, module_name, can_access) VALUES (?, 'buggy_readings', 1)");
                $stmt->execute([$newUserId]);
                
                $addedCount++;
            }
        }
        
        $pdo->commit();
        
        if ($addedCount > 0 && $updatedCount > 0) {
            $message = "Successfully added $addedCount new users and updated $updatedCount existing users!";
        } elseif ($addedCount > 0) {
            $message = "Successfully added $addedCount new users!";
        } elseif ($updatedCount > 0) {
            $message = "Successfully updated $updatedCount existing users!";
        } else {
            $message = "All users are already up to date!";
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// Get current buggy users for display
$stmt = $pdo->prepare("
    SELECT u.username, u.email, u.role, u.status, ump.can_access
    FROM users u 
    LEFT JOIN user_module_permissions ump ON u.id = ump.user_id AND ump.module_name = 'buggy_readings'
    WHERE u.username IN (" . str_repeat('?,', count($buggyNames) - 1) . "?)
    ORDER BY u.username
");
$stmt->execute($buggyNames);
$currentUsers = $stmt->fetchAll();

// Get all users for comparison
$stmt = $pdo->prepare("SELECT username, role, status FROM users ORDER BY username");
$stmt->execute();
$allUsers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Buggy Users - Transport System</title>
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
                    <h1 class="text-3xl font-bold text-white">Add Buggy Users</h1>
                    <p class="text-gray-200">Create users for each buggy with buggy reading permissions</p>
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-white">Buggy Users</div>
                    <div class="text-3xl font-bold text-green-400"><?php echo count($currentUsers); ?></div>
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

        <!-- User Creation Info -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">User Creation Details</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-3">User Configuration:</h3>
                        <ul class="text-gray-300 space-y-2">
                            <li><i class="fas fa-user mr-2"></i>Username: Buggy name (e.g., "Delta")</li>
                            <li><i class="fas fa-key mr-2"></i>Password: Same as username</li>
                            <li><i class="fas fa-user-tag mr-2"></i>Role: User</li>
                            <li><i class="fas fa-check-circle mr-2"></i>Status: Active</li>
                            <li><i class="fas fa-shield-alt mr-2"></i>Permissions: Buggy reading only</li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-3">Buggy Names:</h3>
                        <div class="grid grid-cols-2 gap-2">
                            <?php foreach ($buggyNames as $buggyName): ?>
                                <div class="bg-white bg-opacity-10 rounded p-2 text-center">
                                    <span class="text-white text-sm"><?php echo htmlspecialchars($buggyName); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <form method="POST" class="text-center mt-6">
                    <button type="submit" name="add_users" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-lg transition-colors">
                        <i class="fas fa-users mr-2"></i>Create All Buggy Users
                    </button>
                </form>
            </div>
        </div>

        <!-- Current Buggy Users -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Current Buggy Users</h2>
                <?php if (empty($currentUsers)): ?>
                    <div class="text-center p-4 text-gray-300">No buggy users found in the system</div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-white">
                            <thead>
                                <tr class="border-b border-white border-opacity-20">
                                    <th class="text-left p-3">Username</th>
                                    <th class="text-left p-3">Email</th>
                                    <th class="text-left p-3">Role</th>
                                    <th class="text-left p-3">Status</th>
                                    <th class="text-left p-3">Buggy Reading Access</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($currentUsers as $user): ?>
                                    <tr class="border-b border-white border-opacity-10 hover:bg-white hover:bg-opacity-10">
                                        <td class="p-3 font-semibold"><?php echo htmlspecialchars($user['username']); ?></td>
                                        <td class="p-3"><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td class="p-3">
                                            <span class="px-2 py-1 rounded-full text-xs bg-blue-500">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </td>
                                        <td class="p-3">
                                            <span class="px-2 py-1 rounded-full text-xs <?php echo $user['status'] === 'active' ? 'bg-green-500' : 'bg-yellow-500'; ?>">
                                                <?php echo ucfirst($user['status']); ?>
                                            </span>
                                        </td>
                                        <td class="p-3">
                                            <?php if ($user['can_access']): ?>
                                                <span class="text-green-400"><i class="fas fa-check"></i> Yes</span>
                                            <?php else: ?>
                                                <span class="text-red-400"><i class="fas fa-times"></i> No</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- All Users Summary -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">All Users Summary</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white bg-opacity-10 rounded-lg p-4 text-center">
                        <div class="text-2xl font-bold text-white"><?php echo count($allUsers); ?></div>
                        <div class="text-gray-300">Total Users</div>
                    </div>
                    <div class="bg-white bg-opacity-10 rounded-lg p-4 text-center">
                        <div class="text-2xl font-bold text-white"><?php echo count(array_filter($allUsers, fn($u) => $u['role'] === 'user')); ?></div>
                        <div class="text-gray-300">Regular Users</div>
                    </div>
                    <div class="bg-white bg-opacity-10 rounded-lg p-4 text-center">
                        <div class="text-2xl font-bold text-white"><?php echo count(array_filter($allUsers, fn($u) => $u['status'] === 'active')); ?></div>
                        <div class="text-gray-300">Active Users</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <div class="flex flex-wrap gap-4">
                    <a href="users.php" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-users mr-2"></i>Manage Users
                    </a>
                    <a href="buggy_readings.php" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-clipboard-list mr-2"></i>Buggy Readings
                    </a>
                    <a href="add_buggy_names.php" class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-car mr-2"></i>Add Buggy Names
                    </a>
                    <a href="dashboard.php" class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/sidebar.js"></script>
</body>
</html>
