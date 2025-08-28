<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in and is manager
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: dashboard.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fuel Scan Buddy - User Rights</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dark-blue-theme.css" rel="stylesheet">
</head>
<body>
    <?php $currentPage = 'user_rights'; include 'sidebar.php'; ?>
    <!-- Main Content -->
    <div id="mainContent" class="main-content min-h-screen">
        <!-- Header -->
        <header class="glass-card p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white">User Rights & Permissions</h1>
                    <p class="text-gray-200">Role-based access control system</p>
                </div>
                <a href="users.php" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Users
                </a>
            </div>
        </header>

        <!-- Role Permissions -->
        <div class="mx-6 mb-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Manager Role -->
                <div class="glass-card p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-red-500 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-crown text-white text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-white">Manager</h3>
                            <p class="text-gray-300 text-sm">Full System Access</p>
                        </div>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex items-center text-green-300">
                            <i class="fas fa-check-circle mr-2"></i>
                            <span>Add, edit, and delete users</span>
                        </div>
                        <div class="flex items-center text-green-300">
                            <i class="fas fa-check-circle mr-2"></i>
                            <span>Full access to all modules</span>
                        </div>
                        <div class="flex items-center text-green-300">
                            <i class="fas fa-check-circle mr-2"></i>
                            <span>View and generate all reports</span>
                        </div>
                        <div class="flex items-center text-green-300">
                            <i class="fas fa-check-circle mr-2"></i>
                            <span>Manage system settings</span>
                        </div>
                        <div class="flex items-center text-green-300">
                            <i class="fas fa-check-circle mr-2"></i>
                            <span>Edit and delete any records</span>
                        </div>
                    </div>
                </div>

                <!-- Supervisor Role -->
                <div class="glass-card p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-orange-500 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-user-tie text-white text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-white">Supervisor</h3>
                            <p class="text-gray-300 text-sm">Limited Admin Access</p>
                        </div>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex items-center text-green-300">
                            <i class="fas fa-check-circle mr-2"></i>
                            <span>View user list</span>
                        </div>
                        <div class="flex items-center text-green-300">
                            <i class="fas fa-check-circle mr-2"></i>
                            <span>Edit and delete records</span>
                        </div>
                        <div class="flex items-center text-green-300">
                            <i class="fas fa-check-circle mr-2"></i>
                            <span>View all reports</span>
                        </div>
                        <div class="flex items-center text-red-300">
                            <i class="fas fa-times-circle mr-2"></i>
                            <span>Cannot add new users</span>
                        </div>
                        <div class="flex items-center text-red-300">
                            <i class="fas fa-times-circle mr-2"></i>
                            <span>Cannot edit user accounts</span>
                        </div>
                    </div>
                </div>

                <!-- User Role -->
                <div class="glass-card p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-blue-500 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-user text-white text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-white">User</h3>
                            <p class="text-gray-300 text-sm">Data Entry Only</p>
                        </div>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex items-center text-green-300">
                            <i class="fas fa-check-circle mr-2"></i>
                            <span>Enter new readings</span>
                        </div>
                        <div class="flex items-center text-green-300">
                            <i class="fas fa-check-circle mr-2"></i>
                            <span>View own entries</span>
                        </div>
                        <div class="flex items-center text-red-300">
                            <i class="fas fa-times-circle mr-2"></i>
                            <span>Cannot edit records</span>
                        </div>
                        <div class="flex items-center text-red-300">
                            <i class="fas fa-times-circle mr-2"></i>
                            <span>Cannot delete records</span>
                        </div>
                        <div class="flex items-center text-red-300">
                            <i class="fas fa-times-circle mr-2"></i>
                            <span>No admin access</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detailed Permissions Table -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-6">Detailed Permissions Matrix</h2>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-white">
                        <thead>
                            <tr class="border-b border-white border-opacity-20">
                                <th class="text-left p-3">Feature/Module</th>
                                <th class="text-center p-3">
                                    <span class="bg-red-500 px-2 py-1 rounded text-xs">Manager</span>
                                </th>
                                <th class="text-center p-3">
                                    <span class="bg-orange-500 px-2 py-1 rounded text-xs">Supervisor</span>
                                </th>
                                <th class="text-center p-3">
                                    <span class="bg-blue-500 px-2 py-1 rounded text-xs">User</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-b border-white border-opacity-10">
                                <td class="p-3">Dashboard Access</td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                            </tr>
                            <tr class="border-b border-white border-opacity-10">
                                <td class="p-3">Enter Readings</td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                            </tr>
                            <tr class="border-b border-white border-opacity-10">
                                <td class="p-3">Edit Readings</td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-times text-red-400"></i></td>
                            </tr>
                            <tr class="border-b border-white border-opacity-10">
                                <td class="p-3">Delete Readings</td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-times text-red-400"></i></td>
                            </tr>
                            <tr class="border-b border-white border-opacity-10">
                                <td class="p-3">View Reports</td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-times text-red-400"></i></td>
                            </tr>
                            <tr class="border-b border-white border-opacity-10">
                                <td class="p-3">User Management</td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-times text-red-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-times text-red-400"></i></td>
                            </tr>
                            <tr class="border-b border-white border-opacity-10">
                                <td class="p-3">Add Users</td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-times text-red-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-times text-red-400"></i></td>
                            </tr>
                            <tr class="border-b border-white border-opacity-10">
                                <td class="p-3">Edit Users</td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-times text-red-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-times text-red-400"></i></td>
                            </tr>
                            <tr class="border-b border-white border-opacity-10">
                                <td class="p-3">Delete Users</td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-times text-red-400"></i></td>
                            </tr>
                            <tr class="border-b border-white border-opacity-10">
                                <td class="p-3">GPS Tracking (Personal)</td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                            </tr>
                            <tr class="border-b border-white border-opacity-10">
                                <td class="p-3">GPS Admin (View All)</td>
                                <td class="text-center p-3"><i class="fas fa-check text-green-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-times text-red-400"></i></td>
                                <td class="text-center p-3"><i class="fas fa-times text-red-400"></i></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Security Notes -->
        <div class="mx-6 mb-8">
            <div class="glass-card p-6">
                <h2 class="text-xl font-bold text-white mb-4">Security Notes</h2>
                <div class="bg-yellow-500 bg-opacity-20 border border-yellow-500 border-opacity-30 rounded-lg p-4">
                    <ul class="text-gray-200 space-y-2">
                        <li><i class="fas fa-shield-alt mr-2"></i>All passwords are securely hashed using PHP's password_hash() function</li>
                        <li><i class="fas fa-lock mr-2"></i>Session-based authentication prevents unauthorized access</li>
                        <li><i class="fas fa-user-shield mr-2"></i>Role-based access control is enforced at both frontend and backend</li>
                        <li><i class="fas fa-database mr-2"></i>SQL injection protection through prepared statements</li>
                        <li><i class="fas fa-eye mr-2"></i>Users can only access features appropriate to their role level</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/sidebar.js"></script>
</body>
</html>
