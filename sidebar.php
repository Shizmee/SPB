<?php
if (!isset($currentPage)) $currentPage = '';
require_once 'config/permissions.php';

// Get user's accessible modules
$accessibleModules = [];
if (isset($_SESSION['user_id'])) {
    $accessibleModules = getUserAccessibleModules($_SESSION['user_id'], $pdo);
}
?>
<!-- Mobile Menu Button -->
<button id="mobileMenuBtn" 
    class="fixed top-4 left-4 z-50 lg:hidden bg-blue-600 hover:bg-blue-700 p-3 rounded-lg text-white shadow-lg transition-all duration-300">
    <i id="mobileToggleIcon" class="fas fa-bars text-lg"></i>
</button>

<!-- Sidebar Toggle Button (Desktop) -->
<button id="sidebarToggle" 
    class="hidden lg:block fixed top-4 left-4 z-40 bg-blue-600 hover:bg-blue-700 p-2 rounded-lg text-white shadow-md transition-all duration-300">
    <i class="fas fa-bars" id="toggleIcon"></i>
</button>

<!-- Sidebar -->
<div id="sidebar" 
    class="fixed left-0 top-0 h-full w-64 glass-card z-40 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
    
    <div class="p-6 pb-2 flex flex-col items-center border-b border-white border-opacity-10">
        <i class="fas fa-water text-3xl text-blue-300 mb-2"></i>
        <h2 class="text-xl font-bold text-white">Transport System</h2>
        <span class="text-xs text-blue-200 tracking-widest">Reading System</span>
    </div>

    <nav class="flex-1 px-2 py-4 space-y-2 overflow-y-auto">
        <!-- Dashboard -->
        <a href="dashboard.php" 
           class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='dashboard') echo 'bg-white bg-opacity-10'; ?>">
            <i class="fas fa-th-large mr-3"></i> Dashboard
        </a>

        <!-- Operator Module -->
        <?php if (in_array('call_log', $accessibleModules) || in_array('call_report', $accessibleModules)): ?>
        <div class="operator-module">
            <div class="sidebar-group-header flex items-center text-gray-300 uppercase text-xs font-bold mt-4 mb-1 cursor-pointer select-none">
                <i class="far fa-file-alt mr-2"></i> Operator Module
                <i class="fas fa-chevron-down ml-auto text-xs"></i>
            </div>
            <div class="sidebar-group-content pl-2 space-y-1 hidden">
                <?php if (in_array('call_log', $accessibleModules)): ?>
                <a href="call_log.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='call_logs') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-car mr-3"></i> Call Log
                </a>
                <?php endif; ?>
                <?php if (in_array('call_report', $accessibleModules)): ?>
                <a href="call_report.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='speedboat_readin') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-ship mr-3"></i> Call Report Log
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Reading Module -->
        <?php if (in_array('buggy_readings', $accessibleModules) || in_array('speedboat_readings', $accessibleModules) || in_array('dhoni_readings', $accessibleModules)): ?>
        <div class="reading-module">
            <div class="sidebar-group-header flex items-center text-gray-300 uppercase text-xs font-bold mt-4 mb-1 cursor-pointer select-none">
                <i class="far fa-file-alt mr-2"></i> Reading Module
                <i class="fas fa-chevron-down ml-auto text-xs"></i>
            </div>
            <div class="sidebar-group-content pl-2 space-y-1 hidden">
                <?php if (in_array('buggy_readings', $accessibleModules)): ?>
                <a href="buggy_readings.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='buggy_readings') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-car mr-3"></i> Buggy Readings
                </a>
                <?php endif; ?>
                <?php if (in_array('speedboat_readings', $accessibleModules)): ?>
                <a href="speedboat_readings.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='speedboat_readings') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-ship mr-3"></i> Speed Boat Readings
                </a>
                <?php endif; ?>
                <?php if (in_array('dhoni_readings', $accessibleModules)): ?>
                <a href="dhoni_readings.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='dhoni_readings') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-anchor mr-3"></i> Dhoni Readings
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Report Module -->
        <?php if (in_array('buggy_reports', $accessibleModules) || in_array('speedboat_reports', $accessibleModules) || in_array('dhoni_reports', $accessibleModules)): ?>
        <div class="report-module">
            <div class="sidebar-group-header flex items-center text-gray-300 uppercase text-xs font-bold mt-4 mb-1 cursor-pointer select-none">
                <i class="fas fa-chart-bar mr-2"></i> Report Module
                <i class="fas fa-chevron-down ml-auto text-xs"></i>
            </div>
            <div class="sidebar-group-content pl-2 space-y-1 hidden">
                <?php if (in_array('buggy_reports', $accessibleModules)): ?>
                <a href="buggy_reports.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='buggy_reports') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-car mr-3"></i> Buggy Reports
                </a>
                <?php endif; ?>
                <?php if (in_array('speedboat_reports', $accessibleModules)): ?>
                <a href="speedboat_reports.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='speedboat_reports') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-ship mr-3"></i> Speed Boat Reports
                </a>
                <?php endif; ?>
                <?php if (in_array('dhoni_reports', $accessibleModules)): ?>
                <a href="dhoni_reports.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='dhoni_reports') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-anchor mr-3"></i> Dhoni Reports
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- GPS Module -->
        <?php if (in_array('gps_tracking', $accessibleModules) || in_array('gps_admin', $accessibleModules)): ?>
        <div class="gps-module">
            <div class="sidebar-group-header flex items-center text-gray-300 uppercase text-xs font-bold mt-4 mb-1 cursor-pointer select-none">
                <i class="fas fa-map-marker-alt mr-2"></i> GPS Tracking
                <i class="fas fa-chevron-down ml-auto text-xs"></i>
            </div>
            <div class="sidebar-group-content pl-2 space-y-1 hidden">
                <?php if (in_array('gps_tracking', $accessibleModules)): ?>
                <a href="gps_tracking.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='gps_tracking') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-location-arrow mr-3"></i> My Location
                </a>
                <?php endif; ?>
                <?php if (in_array('gps_admin', $accessibleModules)): ?>
                <a href="gps_admin.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='gps_admin') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-map mr-3"></i> Admin Map
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Admin Module -->
        <?php if (in_array('users', $accessibleModules) || in_array('vehicles', $accessibleModules) || in_array('add_user', $accessibleModules) || in_array('user_rights', $accessibleModules)): ?>
        <div class="admin-module">
            <div class="sidebar-group-header flex items-center text-gray-300 uppercase text-xs font-bold mt-4 mb-1 cursor-pointer select-none">
                <i class="fas fa-user-cog mr-2"></i> Admin Module
                <i class="fas fa-chevron-down ml-auto text-xs"></i>
            </div>
            <div class="sidebar-group-content pl-2 space-y-1 hidden">
                <?php if (in_array('users', $accessibleModules)): ?>
                <a href="users.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='users') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-users mr-3"></i> User List
                </a>
                <?php endif; ?>
                <?php if (in_array('vehicles', $accessibleModules)): ?>
                <a href="vehicles.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='vehicles') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-car mr-3"></i> Vehicle Management
                </a>
                <?php endif; ?>
                <?php if (in_array('add_user', $accessibleModules)): ?>
                <a href="add_user.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='add_user') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-user-plus mr-3"></i> Add User
                </a>
                <?php endif; ?>
                <?php if (in_array('user_rights', $accessibleModules)): ?>
                <a href="user_rights.php" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors <?php if($currentPage==='user_rights') echo 'bg-white bg-opacity-10'; ?>">
                    <i class="fas fa-user-shield mr-3"></i> User Rights
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Logout -->
        <a href="logout.php" class="flex items-center text-red-300 hover:bg-red-500 hover:bg-opacity-20 p-3 rounded-lg transition-colors mt-4">
            <i class="fas fa-sign-out-alt mr-3"></i> Logout
        </a>
    </nav>
</div>

<!-- Mobile Overlay -->
<div id="mobileOverlay" 
     class="fixed inset-0 bg-black bg-opacity-50 z-30 lg:hidden hidden"></div>
