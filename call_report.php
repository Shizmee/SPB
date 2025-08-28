<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$currentPage = 'call_report';

// Get filter parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-t'); // Last day of current month
$room_number = $_GET['room_number'] ?? '';
$operator_id = $_GET['operator_id'] ?? '';

// Get all operators for filter dropdown
$stmt = $pdo->query("SELECT DISTINCT u.id, u.username FROM users u 
                     INNER JOIN call_logs cl ON u.id = cl.operator_id 
                     ORDER BY u.username");
$operators = $stmt->fetchAll();

// Get unique room numbers for filter dropdown
$stmt = $pdo->query("SELECT DISTINCT room_number FROM call_logs ORDER BY room_number");
$roomNumbers = $stmt->fetchAll();

// Build the query with filters
$whereConditions = [];
$params = [];

if ($start_date && $end_date) {
    $whereConditions[] = "cl.call_date BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
}

if ($room_number) {
    $whereConditions[] = "cl.room_number = ?";
    $params[] = $room_number;
}

if ($operator_id) {
    $whereConditions[] = "cl.operator_id = ?";
    $params[] = $operator_id;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get call log statistics
$statsQuery = "SELECT 
    COUNT(*) as total_calls,
    COUNT(DISTINCT cl.room_number) as unique_rooms,
    COUNT(DISTINCT cl.operator_id) as unique_operators,
    AVG(CASE WHEN cl.guest_waited_time != '' THEN 1 ELSE 0 END) * 100 as completion_rate
FROM call_logs cl $whereClause";

$stmt = $pdo->prepare($statsQuery);
$stmt->execute($params);
$stats = $stmt->fetch();

// Get call logs for the report
$query = "SELECT cl.*, u.username as operator_name 
          FROM call_logs cl 
          LEFT JOIN users u ON cl.operator_id = u.id 
          $whereClause 
          ORDER BY cl.call_date DESC, cl.call_received_time DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$callLogs = $stmt->fetchAll();

// Calculate average wait time
$totalWaitTime = 0;
$waitTimeCount = 0;
foreach ($callLogs as $call) {
    if (!empty($call['guest_waited_time'])) {
        // Extract numeric value from wait time (assuming format like "15 minutes" or "30 min")
        preg_match('/(\d+)/', $call['guest_waited_time'], $matches);
        if (isset($matches[1])) {
            $totalWaitTime += (int)$matches[1];
            $waitTimeCount++;
        }
    }
}
$averageWaitTime = $waitTimeCount > 0 ? round($totalWaitTime / $waitTimeCount, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Call Report Log - Transport System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dark-blue-theme.css">
    <script src="assets/js/sidebar.js"></script>
</head>
<body class="bg-gradient-to-br from-dark blue-900 via-blue-800 to-indigo-900 min-h-screen">
    <?php include 'sidebar.php'; ?>
    
    <div class="ml-0 lg:ml-64 p-4 lg:p-8">
        <div class="max-w-7xl mx-auto">
            <!-- Header -->
            <div class="mb-6 lg:mb-8">
                <h1 class="text-2xl lg:text-3xl font-bold text-white mb-2">Call Report Log</h1>
                <p class="text-sm lg:text-base text-blue-200">Generate and view call reports with detailed analytics</p>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6 mb-6 lg:mb-8">
                <div class="glass-card p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-500 bg-opacity-20">
                            <i class="fas fa-phone text-2xl text-blue-300"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-300">Total Calls</p>
                            <p class="text-2xl font-semibold text-white"><?php echo $stats['total_calls']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="glass-card p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-500 bg-opacity-20">
                            <i class="fas fa-door-open text-2xl text-green-300"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-300">Unique Rooms</p>
                            <p class="text-2xl font-semibold text-white"><?php echo $stats['unique_rooms']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="glass-card p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-purple-500 bg-opacity-20">
                            <i class="fas fa-users text-2xl text-purple-300"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-300">Operators</p>
                            <p class="text-2xl font-semibold text-white"><?php echo $stats['unique_operators']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="glass-card p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-yellow-500 bg-opacity-20">
                            <i class="fas fa-clock text-2xl text-yellow-300"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-300">Avg Wait Time</p>
                            <p class="text-2xl font-semibold text-white"><?php echo $averageWaitTime; ?> min</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="glass-card p-4 lg:p-6 mb-6 lg:mb-8">
                <h2 class="text-lg lg:text-xl font-semibold text-white mb-4">Report Filters</h2>
                
                <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 lg:gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Start Date</label>
                        <input type="date" name="start_date" value="<?php echo $start_date; ?>"
                               class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">End Date</label>
                        <input type="date" name="end_date" value="<?php echo $end_date; ?>"
                               class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Room Number</label>
                        <select name="room_number" class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">All Rooms</option>
                            <?php foreach ($roomNumbers as $room): ?>
                                <option value="<?php echo $room['room_number']; ?>" <?php echo $room_number == $room['room_number'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($room['room_number']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Operator</label>
                        <select name="operator_id" class="w-full px-3 py-2 bg-white bg-opacity-10 border border-gray-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">All Operators</option>
                            <?php foreach ($operators as $operator): ?>
                                <option value="<?php echo $operator['id']; ?>" <?php echo $operator_id == $operator['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($operator['username']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="sm:col-span-2 lg:col-span-4 flex flex-col sm:flex-row gap-3 lg:gap-4">
                        <button type="submit" class="w-full sm:w-auto px-4 lg:px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                            <i class="fas fa-search mr-2"></i>Generate Report
                        </button>
                        <a href="call_report.php" class="w-full sm:w-auto px-4 lg:px-6 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors text-center">
                            <i class="fas fa-refresh mr-2"></i>Reset
                        </a>
                        <button type="button" onclick="window.print()" class="w-full sm:w-auto px-4 lg:px-6 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                            <i class="fas fa-print mr-2"></i>Print Report
                        </button>
                    </div>
                </form>
            </div>

            <!-- Report Summary -->
            <div class="glass-card p-4 lg:p-6 mb-6 lg:mb-8">
                <h2 class="text-lg lg:text-xl font-semibold text-white mb-4">Report Summary</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                    <div class="text-gray-300">
                        <span class="font-medium">Period:</span> 
                        <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?>
                    </div>
                    <div class="text-gray-300">
                        <span class="font-medium">Total Records:</span> <?php echo count($callLogs); ?>
                    </div>
                    <div class="text-gray-300">
                        <span class="font-medium">Completion Rate:</span> <?php echo round($stats['completion_rate'], 1); ?>%
                    </div>
                </div>
            </div>

            <!-- Call Logs Report Table -->
            <div class="glass-card p-4 lg:p-6">
                <h2 class="text-lg lg:text-xl font-semibold text-white mb-4">Call Log Report</h2>
                
                <?php if (empty($callLogs)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-inbox text-4xl text-gray-500 mb-4"></i>
                        <p class="text-gray-400">No call logs found for the selected criteria</p>
                    </div>
                <?php else: ?>
                    <!-- Mobile Card View -->
                    <div class="lg:hidden space-y-4">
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
                                        <div class="text-sm text-gray-300 mb-1">
                                            <strong>Status:</strong> 
                                            <?php if (!empty($call['guest_waited_time'])): ?>
                                                <span class="text-green-300">Completed</span>
                                            <?php else: ?>
                                                <span class="text-red-300">Pending</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Desktop Table View -->
                    <div class="hidden lg:block overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs uppercase bg-white bg-opacity-10">
                                <tr>
                                    <th class="px-4 py-3 text-gray-300">Date</th>
                                    <th class="px-4 py-3 text-gray-300">Room Number</th>
                                    <th class="px-4 py-3 text-gray-300">Call Received Time</th>
                                    <th class="px-4 py-3 text-gray-300">Call Details</th>
                                    <th class="px-4 py-3 text-gray-300">Requested Time (Operator)</th>
                                    <th class="px-4 py-3 text-gray-300">Copied Time (Porter)</th>
                                    <th class="px-4 py-3 text-gray-300">Guest Received Time (Porter)</th>
                                    <th class="px-4 py-3 text-gray-300">Guest Drop Off Time (Porter)</th>
                                    <th class="px-4 py-3 text-gray-300">Guest Waited Time</th>
                                    <th class="px-4 py-3 text-gray-300">Remarks</th>
                                    <th class="px-4 py-3 text-gray-300">Operator</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($callLogs as $call): ?>
                                    <tr class="border-b border-gray-700 hover:bg-white hover:bg-opacity-5">
                                        <td class="px-4 py-3 text-white"><?php echo date('d/m/Y', strtotime($call['call_date'])); ?></td>
                                        <td class="px-4 py-3 text-white font-medium"><?php echo htmlspecialchars($call['room_number']); ?></td>
                                        <td class="px-4 py-3 text-white"><?php echo $call['call_received_time']; ?></td>
                                        <td class="px-4 py-3 text-white max-w-xs truncate" title="<?php echo htmlspecialchars($call['call_details']); ?>">
                                            <?php echo htmlspecialchars($call['call_details']); ?>
                                        </td>
                                        <td class="px-4 py-3 text-white"><?php echo $call['requested_time_operator'] ?: '-'; ?></td>
                                        <td class="px-4 py-3 text-white"><?php echo $call['copied_time_porter'] ?: '-'; ?></td>
                                        <td class="px-4 py-3 text-white"><?php echo $call['guest_received_time_porter'] ?: '-'; ?></td>
                                        <td class="px-4 py-3 text-white"><?php echo $call['guest_drop_off_time_porter'] ?: '-'; ?></td>
                                        <td class="px-4 py-3 text-white">
                                            <?php if (!empty($call['guest_waited_time'])): ?>
                                                <span class="px-2 py-1 bg-green-500 bg-opacity-20 text-green-300 rounded text-xs">
                                                    <?php echo htmlspecialchars($call['guest_waited_time']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="px-2 py-1 bg-red-500 bg-opacity-20 text-red-300 rounded text-xs">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3 text-white max-w-xs truncate" title="<?php echo htmlspecialchars($call['remarks']); ?>">
                                            <?php echo htmlspecialchars($call['remarks']) ?: '-'; ?>
                                        </td>
                                        <td class="px-4 py-3 text-white"><?php echo htmlspecialchars($call['operator_name']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Report Footer -->
                    <div class="mt-6 pt-6 border-t border-gray-700">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-300">
                            <div>
                                <p><strong>Report Generated:</strong> <?php echo date('d/m/Y H:i:s'); ?></p>
                                <p><strong>Generated By:</strong> <?php echo htmlspecialchars($_SESSION['username'] ?? 'System'); ?></p>
                            </div>
                            <div class="text-right">
                                <p><strong>Total Calls:</strong> <?php echo count($callLogs); ?></p>
                                <p><strong>Average Wait Time:</strong> <?php echo $averageWaitTime; ?> minutes</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <style>
        @media print {
            .sidebar, .glass-card button, .glass-card a {
                display: none !important;
            }
            .ml-64 {
                margin-left: 0 !important;
            }
            .glass-card {
                background: white !important;
                color: black !important;
                box-shadow: none !important;
            }
            .text-white {
                color: black !important;
            }
            .text-gray-300 {
                color: #333 !important;
            }
            .bg-gradient-to-br {
                background: white !important;
            }
        }
    </style>
</body>
</html>
