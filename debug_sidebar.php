<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sidebar Debug - Transport System</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dark-blue-theme.css">
</head>
<body class="bg-gray-900 text-white min-h-screen">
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
            <a href="#" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors">
                <i class="fas fa-th-large mr-3"></i> Dashboard
            </a>
            <a href="#" class="flex items-center text-white hover:bg-white hover:bg-opacity-10 p-3 rounded-lg transition-colors">
                <i class="fas fa-car mr-3"></i> Test Link
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="ml-64 p-6">
        <h1 class="text-3xl font-bold text-blue-400 mb-6">Sidebar Debug Page</h1>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-gray-800 p-6 rounded-lg">
                <h2 class="text-xl font-semibold mb-4">Debug Information</h2>
                <div id="debugInfo" class="space-y-2 text-sm">
                    <p><strong>Window Width:</strong> <span id="windowWidth"></span></p>
                    <p><strong>Desktop Button:</strong> <span id="desktopBtnStatus"></span></p>
                    <p><strong>Mobile Button:</strong> <span id="mobileBtnStatus"></span></p>
                    <p><strong>Sidebar:</strong> <span id="sidebarStatus"></span></p>
                </div>
            </div>
            
            <div class="bg-gray-800 p-6 rounded-lg">
                <h2 class="text-xl font-semibold mb-4">Manual Controls</h2>
                <div class="space-y-4">
                    <button onclick="forceDesktopButton()" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded">
                        Force Desktop Button
                    </button>
                    <button onclick="forceMobileButton()" class="bg-green-600 hover:bg-green-700 px-4 py-2 rounded">
                        Force Mobile Button
                    </button>
                    <button onclick="toggleSidebar()" class="bg-purple-600 hover:bg-purple-700 px-4 py-2 rounded">
                        Toggle Sidebar
                    </button>
                </div>
            </div>
        </div>
        
        <div class="mt-6 bg-gray-800 p-6 rounded-lg">
            <h2 class="text-xl font-semibold mb-4">Console Log</h2>
            <div id="consoleLog" class="bg-black p-4 rounded text-green-400 text-sm font-mono h-32 overflow-y-auto">
                <!-- Console messages will appear here -->
            </div>
        </div>
    </div>

    <script src="assets/js/sidebar.js"></script>
    <script>
        // Debug functions
        function log(message) {
            const consoleLog = document.getElementById('consoleLog');
            const timestamp = new Date().toLocaleTimeString();
            consoleLog.innerHTML += `[${timestamp}] ${message}\n`;
            consoleLog.scrollTop = consoleLog.scrollHeight;
            console.log(message);
        }
        
        function updateDebugInfo() {
            const windowWidth = document.getElementById('windowWidth');
            const desktopBtnStatus = document.getElementById('desktopBtnStatus');
            const mobileBtnStatus = document.getElementById('mobileBtnStatus');
            const sidebarStatus = document.getElementById('sidebarStatus');
            
            const sidebarToggle = document.getElementById('sidebarToggle');
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const sidebar = document.getElementById('sidebar');
            
            windowWidth.textContent = window.innerWidth + 'px';
            desktopBtnStatus.textContent = sidebarToggle ? 
                `Display: ${getComputedStyle(sidebarToggle).display}, Visible: ${getComputedStyle(sidebarToggle).visibility}` : 'Not found';
            mobileBtnStatus.textContent = mobileMenuBtn ? 
                `Display: ${getComputedStyle(mobileMenuBtn).display}, Visible: ${getComputedStyle(mobileMenuBtn).visibility}` : 'Not found';
            sidebarStatus.textContent = sidebar ? 
                `Transform: ${getComputedStyle(sidebar).transform}` : 'Not found';
        }
        
        function forceDesktopButton() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            
            if (sidebarToggle) {
                sidebarToggle.style.display = 'block';
                sidebarToggle.style.visibility = 'visible';
                sidebarToggle.style.opacity = '1';
                sidebarToggle.classList.remove('hidden');
                log('Desktop button forced visible');
            }
            
            if (mobileMenuBtn) {
                mobileMenuBtn.style.display = 'none';
                mobileMenuBtn.style.visibility = 'hidden';
                mobileMenuBtn.style.opacity = '0';
                log('Mobile button forced hidden');
            }
            
            updateDebugInfo();
        }
        
        function forceMobileButton() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            
            if (sidebarToggle) {
                sidebarToggle.style.display = 'none';
                sidebarToggle.style.visibility = 'hidden';
                sidebarToggle.style.opacity = '0';
                log('Desktop button forced hidden');
            }
            
            if (mobileMenuBtn) {
                mobileMenuBtn.style.display = 'block';
                mobileMenuBtn.style.visibility = 'visible';
                mobileMenuBtn.style.opacity = '1';
                log('Mobile button forced visible');
            }
            
            updateDebugInfo();
        }
        
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('collapsed');
                log('Sidebar toggled');
                updateDebugInfo();
            }
        }
        
        // Update debug info every second
        setInterval(updateDebugInfo, 1000);
        
        // Initial update
        updateDebugInfo();
        log('Debug page loaded');
    </script>
</body>
</html>
