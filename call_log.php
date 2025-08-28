<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$currentPage = 'call_log';
$message = '';
$error = '';

// Handle form submission for new call log
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'add') {
        $call_date = $_POST['call_date'];
        $room_number = $_POST['room_number'];
        $call_received_time = $_POST['call_received_time'];
        $call_details = $_POST['call_details'] ?? '';
        $requested_time_operator = $_POST['requested_time_operator'] ?: null;
        $copied_time_porter = $_POST['copied_time_porter'] ?: null;
        $guest_received_time_porter = $_POST['guest_received_time_porter'] ?: null;
        $guest_drop_off_time_porter = $_POST['guest_drop_off_time_porter'] ?: null;
        $guest_waited_time = $_POST['guest_waited_time'] ?? '';
        $remarks = $_POST['remarks'] ?? '';
        
        // Calculate wait time if both call received time and drop off time are provided
        $calculated_wait_time = '';
        if ($call_received_time && $guest_drop_off_time_porter) {
            $received = new DateTime($call_received_time);
            $dropOff = new DateTime($guest_drop_off_time_porter);
            
            // If drop off time is before received time, assume it's the next day
            if ($dropOff < $received) {
                $dropOff->add(new DateInterval('P1D'));
            }
            
            $diff = $received->diff($dropOff);
            $hours = $diff->h;
            $minutes = $diff->i;
            
            if ($hours > 0) {
                $calculated_wait_time = "{$hours}h {$minutes}m";
            } else {
                $calculated_wait_time = "{$minutes}m";
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO call_logs (call_date, room_number, call_received_time, call_details, requested_time_operator, copied_time_porter, guest_received_time_porter, guest_drop_off_time_porter, guest_waited_time, remarks, operator_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$call_date, $room_number, $call_received_time, $call_details, $requested_time_operator, $copied_time_porter, $guest_received_time_porter, $guest_drop_off_time_porter, $calculated_wait_time, $remarks, $_SESSION['user_id']])) {
            $message = 'Call log added successfully!';
        } else {
            $error = 'Error adding call log';
        }
         } elseif ($_POST['action'] == 'edit') {
         $call_id = $_POST['call_id'];
         $call_date = $_POST['call_date'];
         $room_number = $_POST['room_number'];
         $call_received_time = $_POST['call_received_time'];
         $call_details = $_POST['call_details'] ?? '';
         $requested_time_operator = $_POST['requested_time_operator'] ?: null;
         $copied_time_porter = $_POST['copied_time_porter'] ?: null;
         $guest_received_time_porter = $_POST['guest_received_time_porter'] ?: null;
         $guest_drop_off_time_porter = $_POST['guest_drop_off_time_porter'] ?: null;
         $guest_waited_time = $_POST['guest_waited_time'] ?? '';
         $remarks = $_POST['remarks'] ?? '';
         
         // Calculate wait time if both call received time and drop off time are provided
         $calculated_wait_time = '';
         if ($call_received_time && $guest_drop_off_time_porter) {
             $received = new DateTime($call_received_time);
             $dropOff = new DateTime($guest_drop_off_time_porter);
             
             // If drop off time is before received time, assume it's the next day
             if ($dropOff < $received) {
                 $dropOff->add(new DateInterval('P1D'));
             }
             
             $diff = $received->diff($dropOff);
             $hours = $diff->h;
             $minutes = $diff->i;
             
             if ($hours > 0) {
                 $calculated_wait_time = "{$hours}h {$minutes}m";
             } else {
                 $calculated_wait_time = "{$minutes}m";
             }
         }
         
         $stmt = $pdo->prepare("UPDATE call_logs SET call_date = ?, room_number = ?, call_received_time = ?, call_details = ?, requested_time_operator = ?, copied_time_porter = ?, guest_received_time_porter = ?, guest_drop_off_time_porter = ?, guest_waited_time = ?, remarks = ? WHERE id = ?");
         if ($stmt->execute([$call_date, $room_number, $call_received_time, $call_details, $requested_time_operator, $copied_time_porter, $guest_received_time_porter, $guest_drop_off_time_porter, $calculated_wait_time, $remarks, $call_id])) {
             $message = 'Call log updated successfully!';
         } else {
             $error = 'Error updating call log';
         }
     }
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $call_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM call_logs WHERE id = ?");
    if ($stmt->execute([$call_id])) {
        $message = 'Call log deleted successfully!';
    } else {
        $error = 'Error deleting call log';
    }
}

// Get call log for edit (if edit action) - will be handled via AJAX or separate edit page
$editCall = null;

// Get call log statistics for KPI cards
$stmt = $pdo->query("SELECT COUNT(*) as total_calls FROM call_logs");
$totalCalls = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) as today_calls FROM call_logs WHERE call_date = CURDATE()");
$todayCalls = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(DISTINCT room_number) as unique_rooms FROM call_logs");
$uniqueRooms = $stmt->fetchColumn() ?: 0;

// Get all call logs with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$stmt = $pdo->query("SELECT COUNT(*) FROM call_logs");
$totalRecords = $stmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

$stmt = $pdo->prepare("SELECT cl.*, u.username as operator_name FROM call_logs cl 
                       LEFT JOIN users u ON cl.operator_id = u.id 
                       ORDER BY cl.call_date DESC, cl.call_received_time DESC 
                       LIMIT " . (int)$limit . " OFFSET " . (int)$offset);
$stmt->execute();
$callLogs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Call Log - Transport System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dark-blue-theme.css">
    <script src="assets/js/sidebar.js"></script>
</head>
<body class="bg-gradient-to-br from-dark blue-900 via-blue-800 to-indigo-900 min-h-screen">
    <?php include 'sidebar.php'; ?>
    
         <div class="ml-0 lg:ml-64 p-4 lg:p-8 transition-all duration-300">
         <div class="w-full mx-auto">
            <!-- Header -->
            <div class="mb-6 lg:mb-8">
                <h1 class="text-2xl lg:text-3xl font-bold text-white mb-2">Call Log</h1>
                <p class="text-sm lg:text-base text-blue-200">Manage and track all incoming calls and their details</p>
            </div>

            <!-- KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 lg:gap-6 mb-6 lg:mb-8">
                <div class="glass-card p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-500 bg-opacity-20">
                            <i class="fas fa-phone text-2xl text-blue-300"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-300">Total Calls</p>
                            <p class="text-2xl font-semibold text-white"><?php echo $totalCalls; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="glass-card p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-500 bg-opacity-20">
                            <i class="fas fa-calendar-day text-2xl text-green-300"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-300">Today's Calls</p>
                            <p class="text-2xl font-semibold text-white"><?php echo $todayCalls; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="glass-card p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-purple-500 bg-opacity-20">
                            <i class="fas fa-door-open text-2xl text-purple-300"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-300">Unique Rooms</p>
                            <p class="text-2xl font-semibold text-white"><?php echo $uniqueRooms; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="bg-green-500 bg-opacity-20 border border-green-400 text-green-200 px-4 py-3 rounded mb-6">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="bg-red-500 bg-opacity-20 border border-red-400 text-red-200 px-4 py-3 rounded mb-6">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Add Call Log Button -->
            <div class="mb-6 lg:mb-8">
                <button onclick="openAddModal()" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    <i class="fas fa-plus"></i>
                </button>
            </div>

            <!-- Call Logs Table -->
            <div class="glass-card p-4 lg:p-6">
                <h2 class="text-lg lg:text-xl font-semibold text-white mb-4">Call Logs</h2>
                
                <!-- Mobile Card View -->
                <div class="lg:hidden space-y-4">
                    <?php if (empty($callLogs)): ?>
                        <div class="text-center py-8 text-gray-400">No call logs found</div>
                    <?php else: ?>
                        <?php foreach ($callLogs as $call): ?>
                            <div class="bg-white bg-opacity-5 rounded-lg p-4 space-y-2">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-2">
                                            <span class="text-white font-medium"><?php echo htmlspecialchars($call['room_number']); ?></span>
                                            <span class="text-gray-400 text-sm"><?php echo date('d/m/Y', strtotime($call['call_date'])); ?></span>
                                        </div>
                                        <div class="text-sm text-gray-300 mb-1">
                                            <strong>Call Time:</strong> <?php echo $call['call_received_time']; ?>
                                        </div>
                                        <?php if (!empty($call['call_details'])): ?>
                                            <div class="text-sm text-gray-300 mb-1">
                                                <strong>Details:</strong> <?php echo htmlspecialchars($call['call_details']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="text-sm text-gray-300 mb-1">
                                            <strong>Operator:</strong> <?php echo htmlspecialchars($call['operator_name']); ?>
                                        </div>
                                        <?php if (!empty($call['guest_waited_time'])): ?>
                                            <div class="text-sm text-green-300">
                                                <strong>Wait Time:</strong> <?php echo htmlspecialchars($call['guest_waited_time']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                                                         <div class="flex space-x-2 ml-4">
                                         <button type="button" onclick="openEditModal(<?php echo $call['id']; ?>)" class="text-blue-400 hover:text-blue-300 p-1">
                                             <i class="fas fa-edit"></i>
                                         </button>
                                         <a href="?delete=<?php echo $call['id']; ?>" class="text-red-400 hover:text-red-300 p-1" 
                                            onclick="return confirm('Are you sure you want to delete this call log?')">
                                             <i class="fas fa-trash"></i>
                                         </a>
                                     </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                                 <!-- Desktop Table View -->
                 <div class="hidden lg:block">
                     <table class="w-full text-sm text-left min-w-full">
                        <thead class="text-xs uppercase bg-white bg-opacity-10">
                            <tr>
                                <th class="px-6 py-3 text-gray-300">Date</th>
                                <th class="px-6 py-3 text-gray-300">Room Number</th>
                                <th class="px-6 py-3 text-gray-300">Call Received Time</th>
                                <th class="px-6 py-3 text-gray-300">Call Details</th>
                                <th class="px-6 py-3 text-gray-300">Requested Time (Operator)</th>
                                <th class="px-6 py-3 text-gray-300">Copied Time (Porter)</th>
                                <th class="px-6 py-3 text-gray-300">Guest Received Time (Porter)</th>
                                <th class="px-6 py-3 text-gray-300">Guest Drop Off Time (Porter)</th>
                                <th class="px-6 py-3 text-gray-300">Guest Waited Time</th>
                                <th class="px-6 py-3 text-gray-300">Remarks</th>
                                <th class="px-6 py-3 text-gray-300">Operator</th>
                                <th class="px-6 py-3 text-gray-300">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($callLogs)): ?>
                                <tr>
                                    <td colspan="12" class="px-6 py-4 text-center text-gray-400">No call logs found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($callLogs as $call): ?>
                                    <tr class="border-b border-gray-700 hover:bg-white hover:bg-opacity-5">
                                        <td class="px-6 py-4 text-white"><?php echo date('d/m/Y', strtotime($call['call_date'])); ?></td>
                                        <td class="px-6 py-4 text-white"><?php echo htmlspecialchars($call['room_number']); ?></td>
                                        <td class="px-6 py-4 text-white"><?php echo $call['call_received_time']; ?></td>
                                        <td class="px-6 py-4 text-white"><?php echo htmlspecialchars($call['call_details']); ?></td>
                                                                                 <td class="px-6 py-4 text-white">
                                             <div class="flex items-center gap-2">
                                                 <span><?php echo $call['requested_time_operator'] ?: '-'; ?></span>
                                                 <button type="button" onclick="setCurrentTimeForRow(<?php echo $call['id']; ?>, 'requested_time_operator')" class="text-green-400 hover:text-green-300" data-call-id="<?php echo $call['id']; ?>" data-field="requested_time_operator">
                                                     <i class="fas fa-clock text-sm"></i>
                                                 </button>
                                             </div>
                                         </td>
                                         <td class="px-6 py-4 text-white">
                                             <div class="flex items-center gap-2">
                                                 <span><?php echo $call['copied_time_porter'] ?: '-'; ?></span>
                                                 <button type="button" onclick="setCurrentTimeForRow(<?php echo $call['id']; ?>, 'copied_time_porter')" class="text-green-400 hover:text-green-300" data-call-id="<?php echo $call['id']; ?>" data-field="copied_time_porter">
                                                     <i class="fas fa-clock text-sm"></i>
                                                 </button>
                                             </div>
                                         </td>
                                         <td class="px-6 py-4 text-white">
                                             <div class="flex items-center gap-2">
                                                 <span><?php echo $call['guest_received_time_porter'] ?: '-'; ?></span>
                                                 <button type="button" onclick="setCurrentTimeForRow(<?php echo $call['id']; ?>, 'guest_received_time_porter')" class="text-green-400 hover:text-green-300" data-call-id="<?php echo $call['id']; ?>" data-field="guest_received_time_porter">
                                                     <i class="fas fa-clock text-sm"></i>
                                                 </button>
                                             </div>
                                         </td>
                                         <td class="px-6 py-4 text-white">
                                             <div class="flex items-center gap-2">
                                                 <span><?php echo $call['guest_drop_off_time_porter'] ?: '-'; ?></span>
                                                 <button type="button" onclick="setCurrentTimeForRow(<?php echo $call['id']; ?>, 'guest_drop_off_time_porter')" class="text-green-400 hover:text-green-300" data-call-id="<?php echo $call['id']; ?>" data-field="guest_drop_off_time_porter">
                                                     <i class="fas fa-clock text-sm"></i>
                                                 </button>
                                             </div>
                                         </td>
                                        <td class="px-6 py-4 text-white"><?php echo htmlspecialchars($call['guest_waited_time']) ?: '-'; ?></td>
                                        <td class="px-6 py-4 text-white"><?php echo htmlspecialchars($call['remarks']) ?: '-'; ?></td>
                                        <td class="px-6 py-4 text-white"><?php echo htmlspecialchars($call['operator_name']); ?></td>
                                        <td class="px-6 py-4">
                                            <div class="flex space-x-2">
                                                <button type="button" onclick="openEditModal(<?php echo $call['id']; ?>)" class="text-blue-400 hover:text-blue-300">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="?delete=<?php echo $call['id']; ?>" class="text-red-400 hover:text-red-300" 
                                                   onclick="return confirm('Are you sure you want to delete this call log?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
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
                    <div class="flex justify-center mt-6">
                        <div class="flex flex-wrap justify-center gap-2">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>" class="px-3 py-2 bg-white bg-opacity-10 text-white rounded hover:bg-opacity-20 text-sm">
                                    Previous
                                </a>
                            <?php endif; ?>
                            
                            <?php 
                            // Show limited page numbers on mobile
                            $start = max(1, $page - 2);
                            $end = min($totalPages, $page + 2);
                            
                            if ($start > 1): ?>
                                <a href="?page=1" class="px-2 py-2 rounded bg-white bg-opacity-10 text-white hover:bg-opacity-20 text-sm">1</a>
                                <?php if ($start > 2): ?>
                                    <span class="px-2 py-2 text-gray-400">...</span>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php for ($i = $start; $i <= $end; $i++): ?>
                                <a href="?page=<?php echo $i; ?>" 
                                   class="px-2 py-2 rounded text-sm <?php echo $i == $page ? 'bg-blue-600 text-white' : 'bg-white bg-opacity-10 text-white hover:bg-opacity-20'; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($end < $totalPages): ?>
                                <?php if ($end < $totalPages - 1): ?>
                                    <span class="px-2 py-2 text-gray-400">...</span>
                                <?php endif; ?>
                                <a href="?page=<?php echo $totalPages; ?>" class="px-2 py-2 rounded bg-white bg-opacity-10 text-white hover:bg-opacity-20 text-sm"><?php echo $totalPages; ?></a>
                            <?php endif; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?>" class="px-3 py-2 bg-white bg-opacity-10 text-white rounded hover:bg-opacity-20 text-sm">
                                    Next
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Call Log Modal -->
    <div id="addCallModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
        <div class="bg-gray-800 rounded-lg max-w-4xl w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-semibold text-white">Add New Call Log</h2>
                    <button onclick="closeAddModal()" class="text-gray-400 hover:text-white">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <input type="hidden" name="action" value="add">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Date</label>
                        <input type="date" name="call_date" value="<?php echo date('Y-m-d'); ?>" required
                               class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Room Number</label>
                        <input type="text" name="room_number" required
                               class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Call Received Time</label>
                        <input type="time" name="call_received_time" required
                               class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="sm:col-span-2 lg:col-span-2">
                        <label class="block text-sm font-medium text-gray-300 mb-2">Call Details</label>
                        <textarea name="call_details" rows="2" 
                                  class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                  placeholder="Enter call details..."></textarea>
                    </div>
                    
                                         <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Requested Time (Operator)</label>
                         <div class="flex gap-2">
                             <input type="time" name="requested_time_operator" id="requested_time_operator"
                                    class="flex-1 px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                             <button type="button" onclick="setCurrentTime('requested_time_operator')" class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                                 <i class="fas fa-clock"></i>
                             </button>
                         </div>
                     </div>
                     
                     <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Copied Time (Porter)</label>
                         <div class="flex gap-2">
                             <input type="time" name="copied_time_porter" id="copied_time_porter"
                                    class="flex-1 px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                             <button type="button" onclick="setCurrentTime('copied_time_porter')" class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                                 <i class="fas fa-clock"></i>
                             </button>
                         </div>
                     </div>
                     
                     <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Guest Received Time (Porter)</label>
                         <div class="flex gap-2">
                             <input type="time" name="guest_received_time_porter" id="guest_received_time_porter"
                                    class="flex-1 px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                             <button type="button" onclick="setCurrentTime('guest_received_time_porter')" class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                                 <i class="fas fa-clock"></i>
                             </button>
                         </div>
                     </div>
                     
                     <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Guest Drop Off Time (Porter)</label>
                         <div class="flex gap-2">
                             <input type="time" name="guest_drop_off_time_porter" id="guest_drop_off_time_porter"
                                    class="flex-1 px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                             <button type="button" onclick="setCurrentTime('guest_drop_off_time_porter')" class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                                 <i class="fas fa-clock"></i>
                             </button>
                         </div>
                     </div>
                     
                     <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Guest Waited Time (Auto-calculated)</label>
                         <input type="text" name="guest_waited_time" id="guest_waited_time" readonly
                                class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-gray-400 cursor-not-allowed"
                                placeholder="Will be calculated automatically">
                     </div>
                    
                    <div class="sm:col-span-2 lg:col-span-2">
                        <label class="block text-sm font-medium text-gray-300 mb-2">Remarks</label>
                        <textarea name="remarks" rows="2" 
                                  class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                  placeholder="Enter any additional remarks..."></textarea>
                    </div>
                    
                    <div class="sm:col-span-2 lg:col-span-3 flex gap-4 mt-6">
                        <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                            Add Call Log
                        </button>
                        <button type="button" onclick="closeAddModal()" class="px-6 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
         </div>

     <!-- Edit Call Log Modal -->
     <div id="editCallModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
         <div class="bg-gray-800 rounded-lg max-w-4xl w-full max-h-[90vh] overflow-y-auto">
             <div class="p-6">
                 <div class="flex justify-between items-center mb-6">
                     <h2 class="text-xl font-semibold text-white">Edit Call Log</h2>
                     <button onclick="closeEditModal()" class="text-gray-400 hover:text-white">
                         <i class="fas fa-times text-xl"></i>
                     </button>
                 </div>
                 
                 <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                     <input type="hidden" name="action" value="edit">
                     <input type="hidden" name="call_id" id="edit_call_id">
                     
                     <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Date</label>
                         <input type="date" name="call_date" id="edit_call_date" required
                                class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                     </div>
                     
                     <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Room Number</label>
                         <input type="text" name="room_number" id="edit_room_number" required
                                class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                     </div>
                     
                     <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Call Received Time</label>
                         <input type="time" name="call_received_time" id="edit_call_received_time" required
                                class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                     </div>
                     
                     <div class="sm:col-span-2 lg:col-span-2">
                         <label class="block text-sm font-medium text-gray-300 mb-2">Call Details</label>
                         <textarea name="call_details" id="edit_call_details" rows="2" 
                                   class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   placeholder="Enter call details..."></textarea>
                     </div>
                     
                     <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Requested Time (Operator)</label>
                         <div class="flex gap-2">
                             <input type="time" name="requested_time_operator" id="edit_requested_time_operator"
                                    class="flex-1 px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                             <button type="button" onclick="setCurrentTime('edit_requested_time_operator')" class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                                 <i class="fas fa-clock"></i>
                             </button>
                         </div>
                     </div>
                     
                     <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Copied Time (Porter)</label>
                         <div class="flex gap-2">
                             <input type="time" name="copied_time_porter" id="edit_copied_time_porter"
                                    class="flex-1 px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                             <button type="button" onclick="setCurrentTime('edit_copied_time_porter')" class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                                 <i class="fas fa-clock"></i>
                             </button>
                         </div>
                     </div>
                     
                     <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Guest Received Time (Porter)</label>
                         <div class="flex gap-2">
                             <input type="time" name="guest_received_time_porter" id="edit_guest_received_time_porter"
                                    class="flex-1 px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                             <button type="button" onclick="setCurrentTime('edit_guest_received_time_porter')" class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                                 <i class="fas fa-clock"></i>
                             </button>
                         </div>
                     </div>
                     
                     <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Guest Drop Off Time (Porter)</label>
                         <div class="flex gap-2">
                             <input type="time" name="guest_drop_off_time_porter" id="edit_guest_drop_off_time_porter"
                                    class="flex-1 px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                             <button type="button" onclick="setCurrentTime('edit_guest_drop_off_time_porter')" class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                                 <i class="fas fa-clock"></i>
                             </button>
                         </div>
                     </div>
                     
                     <div>
                         <label class="block text-sm font-medium text-gray-300 mb-2">Guest Waited Time (Auto-calculated)</label>
                         <input type="text" name="guest_waited_time" id="edit_guest_waited_time" readonly
                                class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-gray-400 cursor-not-allowed"
                                placeholder="Will be calculated automatically">
                     </div>
                     
                     <div class="sm:col-span-2 lg:col-span-2">
                         <label class="block text-sm font-medium text-gray-300 mb-2">Remarks</label>
                         <textarea name="remarks" id="edit_remarks" rows="2" 
                                   class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   placeholder="Enter any additional remarks..."></textarea>
                     </div>
                     
                     <div class="sm:col-span-2 lg:col-span-3 flex gap-4 mt-6">
                         <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                             Update Call Log
                         </button>
                         <button type="button" onclick="closeEditModal()" class="px-6 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors">
                             Cancel
                         </button>
                     </div>
                 </form>
             </div>
         </div>
     </div>

     <script>
        function openAddModal() {
            document.getElementById('addCallModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
        
                 function closeAddModal() {
             document.getElementById('addCallModal').classList.add('hidden');
             document.body.style.overflow = 'auto';
         }
         
         function openEditModal(callId) {
             // Fetch call data via AJAX
             fetch(`get_call_data.php?id=${callId}`)
                 .then(response => response.json())
                 .then(data => {
                     if (data.success) {
                         const call = data.call;
                         
                         // Populate form fields
                         document.getElementById('edit_call_id').value = call.id;
                         document.getElementById('edit_call_date').value = call.call_date;
                         document.getElementById('edit_room_number').value = call.room_number;
                         document.getElementById('edit_call_received_time').value = call.call_received_time;
                         document.getElementById('edit_call_details').value = call.call_details || '';
                         document.getElementById('edit_requested_time_operator').value = call.requested_time_operator || '';
                         document.getElementById('edit_copied_time_porter').value = call.copied_time_porter || '';
                         document.getElementById('edit_guest_received_time_porter').value = call.guest_received_time_porter || '';
                         document.getElementById('edit_guest_drop_off_time_porter').value = call.guest_drop_off_time_porter || '';
                         document.getElementById('edit_guest_waited_time').value = call.guest_waited_time || '';
                         document.getElementById('edit_remarks').value = call.remarks || '';
                         
                         // Show modal
                         document.getElementById('editCallModal').classList.remove('hidden');
                         document.body.style.overflow = 'hidden';
                     } else {
                         alert('Error loading call data: ' + data.message);
                     }
                 })
                 .catch(error => {
                     console.error('Error:', error);
                     alert('Error loading call data');
                 });
         }
         
         function closeEditModal() {
             document.getElementById('editCallModal').classList.add('hidden');
             document.body.style.overflow = 'auto';
         }
        
        // Set current time for modal form fields
        function setCurrentTime(fieldId) {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const currentTime = `${hours}:${minutes}`;
            
            document.getElementById(fieldId).value = currentTime;
            calculateWaitTime();
        }
        
                 // Set current time for table rows (AJAX update)
         function setCurrentTimeForRow(callId, fieldName) {
             // Prevent any form submission
             event.preventDefault();
             event.stopPropagation();
             
             const now = new Date();
             const hours = String(now.getHours()).padStart(2, '0');
             const minutes = String(now.getMinutes()).padStart(2, '0');
             const currentTime = `${hours}:${minutes}`;
             
             // Show loading state
             const button = event.target.closest('button');
             const originalContent = button.innerHTML;
             button.innerHTML = '<i class="fas fa-spinner fa-spin text-sm"></i>';
             button.disabled = true;
             
             // Send AJAX request to update the time
             fetch('update_call_time.php', {
                 method: 'POST',
                 headers: {
                     'Content-Type': 'application/x-www-form-urlencoded',
                 },
                 body: `call_id=${callId}&field=${fieldName}&time=${currentTime}`
             })
             .then(response => response.json())
             .then(data => {
                 if (data.success) {
                     // Update the display without reloading the page
                     const timeSpan = button.parentElement.querySelector('span');
                     if (timeSpan) {
                         timeSpan.textContent = currentTime;
                     }
                     
                                           // If this is drop off time, also update wait time if available
                      if (fieldName === 'guest_drop_off_time_porter') {
                          // Find the wait time cell in the same row
                          const row = button.closest('tr');
                          const waitTimeCell = row.querySelector('td:nth-child(9)'); // Wait time column (9th column)
                          if (waitTimeCell && data.waitTime) {
                              waitTimeCell.textContent = data.waitTime;
                          }
                      }
                     
                     // Show success message briefly
                     button.innerHTML = '<i class="fas fa-check text-green-400 text-sm"></i>';
                     setTimeout(() => {
                         button.innerHTML = originalContent;
                         button.disabled = false;
                     }, 1500);
                     
                 } else {
                     alert('Error updating time: ' + data.message);
                     // Restore button state
                     button.innerHTML = originalContent;
                     button.disabled = false;
                 }
             })
             .catch(error => {
                 console.error('Error:', error);
                 alert('Error updating time');
                 // Restore button state
                 button.innerHTML = originalContent;
                 button.disabled = false;
             });
         }
        
        // Calculate wait time based on drop off time and call received time
        function calculateWaitTime() {
            const callReceivedTime = document.getElementById('call_received_time').value;
            const dropOffTime = document.getElementById('guest_drop_off_time_porter').value;
            
            if (callReceivedTime && dropOffTime) {
                const received = new Date(`2000-01-01T${callReceivedTime}:00`);
                const dropOff = new Date(`2000-01-01T${dropOffTime}:00`);
                
                // If drop off time is before received time, assume it's the next day
                if (dropOff < received) {
                    dropOff.setDate(dropOff.getDate() + 1);
                }
                
                const diffMs = dropOff - received;
                const diffMinutes = Math.floor(diffMs / (1000 * 60));
                const hours = Math.floor(diffMinutes / 60);
                const minutes = diffMinutes % 60;
                
                let waitTime = '';
                if (hours > 0) {
                    waitTime = `${hours}h ${minutes}m`;
                } else {
                    waitTime = `${minutes}m`;
                }
                
                document.getElementById('guest_waited_time').value = waitTime;
            }
        }
        
        // Add event listeners for time calculation
        document.addEventListener('DOMContentLoaded', function() {
            const callReceivedInput = document.getElementById('call_received_time');
            const dropOffInput = document.getElementById('guest_drop_off_time_porter');
            
            if (callReceivedInput) {
                callReceivedInput.addEventListener('change', calculateWaitTime);
            }
            if (dropOffInput) {
                dropOffInput.addEventListener('change', calculateWaitTime);
            }
        });
        
        // Close modal when clicking outside
        document.getElementById('addCallModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddModal();
            }
        });
        
                 // Close modal with Escape key
         document.addEventListener('keydown', function(e) {
             if (e.key === 'Escape') {
                 closeAddModal();
                 closeEditModal();
             }
         });
         
         // Close edit modal when clicking outside
         document.getElementById('editCallModal').addEventListener('click', function(e) {
             if (e.target === this) {
                 closeEditModal();
             }
         });
         
         // Add event listeners for edit modal time calculation
         document.addEventListener('DOMContentLoaded', function() {
             const editCallReceivedInput = document.getElementById('edit_call_received_time');
             const editDropOffInput = document.getElementById('edit_guest_drop_off_time_porter');
             
             if (editCallReceivedInput) {
                 editCallReceivedInput.addEventListener('change', calculateEditWaitTime);
             }
             if (editDropOffInput) {
                 editDropOffInput.addEventListener('change', calculateEditWaitTime);
             }
         });
         
         // Calculate wait time for edit modal
         function calculateEditWaitTime() {
             const callReceivedTime = document.getElementById('edit_call_received_time').value;
             const dropOffTime = document.getElementById('edit_guest_drop_off_time_porter').value;
             
             if (callReceivedTime && dropOffTime) {
                 const received = new Date(`2000-01-01T${callReceivedTime}:00`);
                 const dropOff = new Date(`2000-01-01T${dropOffTime}:00`);
                 
                 // If drop off time is before received time, assume it's the next day
                 if (dropOff < received) {
                     dropOff.setDate(dropOff.getDate() + 1);
                 }
                 
                 const diffMs = dropOff - received;
                 const diffMinutes = Math.floor(diffMs / (1000 * 60));
                 const hours = Math.floor(diffMinutes / 60);
                 const minutes = diffMinutes % 60;
                 
                 let waitTime = '';
                 if (hours > 0) {
                     waitTime = `${hours}h ${minutes}m`;
                 } else {
                     waitTime = `${minutes}m`;
                 }
                 
                 document.getElementById('edit_guest_waited_time').value = waitTime;
             }
         }
    </script>
</body>
</html>
