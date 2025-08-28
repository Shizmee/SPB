<?php
session_start();
require_once 'config/database.php';
require_once 'config/permissions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$currentPage = 'debug';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sidebar Debug Test</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dark-blue-theme.css">
    <script src="assets/js/sidebar.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #0f172a 50%, #0f172a 100%);
            min-height: 100vh;
        }
        .debug-panel {
            background: rgba(30, 58, 138, 0.25);
            border: 1px solid rgba(59, 130, 246, 0.5);
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div id="mainContent" class="main-content min-h-screen p-6">
        <div class="debug-panel p-6 rounded-lg">
            <h1 class="text-2xl font-bold text-white mb-4">Sidebar Debug Test</h1>
            
            <div class="space-y-4">
                <div class="bg-white bg-opacity-10 p-4 rounded">
                    <h3 class="text-white font-semibold mb-2">Current Sidebar State:</h3>
                    <div id="sidebarState" class="text-gray-300 text-sm"></div>
                </div>
                
                <div class="bg-white bg-opacity-10 p-4 rounded">
                    <h3 class="text-white font-semibold mb-2">Module Status:</h3>
                    <div id="moduleStatus" class="text-gray-300 text-sm"></div>
                </div>
                
                <div class="bg-white bg-opacity-10 p-4 rounded">
                    <h3 class="text-white font-semibold mb-2">Actions:</h3>
                    <div class="space-y-2">
                        <button onclick="forceCollapseAll()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded">
                            Force Collapse All
                        </button>
                        <button onclick="disableAllHeaders()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">
                            Disable All Headers
                        </button>
                        <button onclick="checkSidebarState()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded">
                            Check State
                        </button>
                    </div>
                </div>
                
                <div class="bg-white bg-opacity-10 p-4 rounded">
                    <h3 class="text-white font-semibold mb-2">Console Log:</h3>
                    <div id="consoleLog" class="text-gray-300 text-sm bg-black bg-opacity-50 p-2 rounded h-32 overflow-y-auto"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Override console.log to show in our debug panel
        const originalLog = console.log;
        const consoleLogDiv = document.getElementById('consoleLog');
        
        console.log = function(...args) {
            originalLog.apply(console, args);
            const message = args.join(' ');
            consoleLogDiv.innerHTML += '<div>' + message + '</div>';
            consoleLogDiv.scrollTop = consoleLogDiv.scrollHeight;
        };
        
        function forceCollapseAll() {
            console.log('=== FORCE COLLAPSE ALL ===');
            const allModuleContents = document.querySelectorAll('.sidebar-group-content');
            allModuleContents.forEach(content => {
                if (content && content.classList) {
                    content.classList.add('hidden');
                    console.log('Collapsed:', content);
                }
            });
            
            const chevrons = document.querySelectorAll('.sidebar-group-header .fas.fa-chevron-up');
            chevrons.forEach(chevron => {
                if (chevron && chevron.classList) {
                    chevron.classList.remove('fa-chevron-up');
                    chevron.classList.add('fa-chevron-down');
                    console.log('Fixed chevron:', chevron);
                }
            });
            
            checkSidebarState();
        }
        
        function disableAllHeaders() {
            console.log('=== DISABLE ALL HEADERS ===');
            const allHeaders = document.querySelectorAll('.sidebar-group-header');
            allHeaders.forEach(header => {
                if (header) {
                    header.style.pointerEvents = 'none';
                    header.style.cursor = 'default';
                    header.style.opacity = '0.5';
                    console.log('Disabled header:', header);
                }
            });
        }
        
        function checkSidebarState() {
            console.log('=== CHECKING SIDEBAR STATE ===');
            const allModuleContents = document.querySelectorAll('.sidebar-group-content');
            const moduleStatusDiv = document.getElementById('moduleStatus');
            let status = '';
            
            allModuleContents.forEach((content, index) => {
                const isHidden = content.classList.contains('hidden');
                const moduleName = content.previousElementSibling ? content.previousElementSibling.textContent.trim() : `Module ${index}`;
                status += `<div>${moduleName}: ${isHidden ? 'COLLAPSED' : 'EXPANDED'}</div>`;
                console.log(`Module ${index}: ${isHidden ? 'COLLAPSED' : 'EXPANDED'} - ${moduleName}`);
            });
            
            moduleStatusDiv.innerHTML = status;
            
            // Check sidebar state
            const sidebar = document.querySelector('.sidebar');
            const sidebarStateDiv = document.getElementById('sidebarState');
            if (sidebar) {
                const isCollapsed = sidebar.classList.contains('collapsed');
                sidebarStateDiv.innerHTML = `Sidebar: ${isCollapsed ? 'COLLAPSED' : 'EXPANDED'}`;
                console.log(`Sidebar: ${isCollapsed ? 'COLLAPSED' : 'EXPANDED'}`);
            }
        }
        
        // Check state every second
        setInterval(checkSidebarState, 1000);
        
        // Initial check
        document.addEventListener('DOMContentLoaded', function() {
            console.log('=== DEBUG PAGE LOADED ===');
            setTimeout(checkSidebarState, 100);
            setTimeout(forceCollapseAll, 200);
            setTimeout(disableAllHeaders, 300);
        });
    </script>
</body>
</html>
