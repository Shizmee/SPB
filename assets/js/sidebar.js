document.addEventListener('DOMContentLoaded', function() {
    try {
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebarToggle'); // desktop
        const toggleIcon = document.getElementById('toggleIcon');
        const mainContent = document.getElementById('mainContent');

        const mobileMenuBtn = document.getElementById('mobileMenuBtn'); // mobile
        const mobileToggleIcon = document.getElementById('mobileToggleIcon');
        const mobileOverlay = document.getElementById('mobileOverlay');

        const moduleHeaders = document.querySelectorAll('.sidebar-group-header');
    
    // Force desktop button visibility on desktop
    function ensureDesktopButtonVisibility() {
        if (window.innerWidth > 1024) {
            console.log('Desktop mode detected, ensuring desktop button visibility');
            if (sidebarToggle) {
                sidebarToggle.style.display = 'block';
                sidebarToggle.style.visibility = 'visible';
                sidebarToggle.style.opacity = '1';
                sidebarToggle.classList.remove('hidden');
                console.log('Desktop button visibility enforced');
            }
            if (mobileMenuBtn) {
                mobileMenuBtn.style.display = 'none';
                mobileMenuBtn.style.visibility = 'hidden';
                mobileMenuBtn.style.opacity = '0';
                console.log('Mobile button hidden');
            }
        } else {
            console.log('Mobile mode detected');
            if (sidebarToggle) {
                sidebarToggle.style.display = 'none';
                sidebarToggle.style.visibility = 'hidden';
                sidebarToggle.style.opacity = '0';
            }
            if (mobileMenuBtn) {
                mobileMenuBtn.style.display = 'block';
                mobileMenuBtn.style.visibility = 'visible';
                mobileMenuBtn.style.opacity = '1';
            }
        }
    }
    
    // Call immediately and on resize
    ensureDesktopButtonVisibility();

    let sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    const savedModules = JSON.parse(localStorage.getItem('openModules') || '[]');

    // Initialize module groups as collapsed by default
    if (moduleHeaders && moduleHeaders.length > 0) {
        moduleHeaders.forEach(header => {
            if (header && header.nextElementSibling) {
                const content = header.nextElementSibling;
                if (content && content.classList && content.classList.contains('sidebar-group-content')) {
                    content.classList.add('hidden');
                }
            }
        });
    }
    
    // Ensure all modules start collapsed (additional safety)
    setTimeout(() => {
        const allModuleContents = document.querySelectorAll('.sidebar-group-content');
        allModuleContents.forEach(content => {
            if (content && content.classList) {
                content.classList.add('hidden');
            }
        });
        console.log('All sidebar modules collapsed by default');
    }, 50);
    
    // Force collapse all modules every 100ms for the first 2 seconds
    let forceCollapseCount = 0;
    const forceCollapseInterval = setInterval(() => {
        const allModuleContents = document.querySelectorAll('.sidebar-group-content');
        allModuleContents.forEach(content => {
            if (content && content.classList) {
                content.classList.add('hidden');
            }
        });
        
        // Also ensure chevron icons are pointing down
        const chevrons = document.querySelectorAll('.sidebar-group-header .fas.fa-chevron-up');
        chevrons.forEach(chevron => {
            if (chevron && chevron.classList) {
                chevron.classList.remove('fa-chevron-up');
                chevron.classList.add('fa-chevron-down');
            }
        });
        
        // Completely disable all module headers
        const allHeaders = document.querySelectorAll('.sidebar-group-header');
        allHeaders.forEach(header => {
            if (header) {
                header.style.pointerEvents = 'none';
                header.style.cursor = 'default';
                header.style.opacity = '0.5';
            }
        });
        
        forceCollapseCount++;
        if (forceCollapseCount >= 20) { // Stop after 2 seconds (20 * 100ms)
            clearInterval(forceCollapseInterval);
            console.log('Force collapse interval stopped');
        }
    }, 100);

    // === Init (desktop collapse state) ===
    if (sidebarCollapsed && window.innerWidth > 1024) {
        if (sidebar) sidebar.classList.add('collapsed');
        if (mainContent) mainContent.classList.add('expanded');
        if (toggleIcon && toggleIcon.classList) {
            toggleIcon.classList.add('fa-bars');
            toggleIcon.classList.remove('fa-times');
        }
    }

    // === Sidebar toggle (desktop) ===
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            console.log('Desktop sidebar toggle clicked');
            if (window.innerWidth > 1024) {
                console.log('Desktop mode detected, toggling sidebar');
                if (sidebar) sidebar.classList.toggle('collapsed');
                if (mainContent) mainContent.classList.toggle('expanded');

                const isCollapsed = sidebar ? sidebar.classList.contains('collapsed') : false;
                console.log('Sidebar collapsed state:', isCollapsed);
                localStorage.setItem('sidebarCollapsed', isCollapsed);

                if (toggleIcon) {
                    toggleIcon.classList.toggle('fa-bars', isCollapsed);
                    toggleIcon.classList.toggle('fa-times', !isCollapsed);
                }
                
                // Force a repaint to ensure CSS changes take effect
                if (sidebar) sidebar.offsetHeight;
            } else {
                console.log('Not in desktop mode, width:', window.innerWidth);
            }
        });
    }

    // === Functions for mobile ===
    function toggleMobileSidebar() {
        if (!sidebar || !mobileOverlay) return;
        
        sidebar.classList.toggle('translate-x-0');
        sidebar.classList.toggle('-translate-x-full');
        mobileOverlay.classList.toggle('hidden');

        const isOpen = sidebar.classList.contains('translate-x-0');
        document.body.style.overflow = isOpen ? 'hidden' : '';

        if (mobileToggleIcon) {
            mobileToggleIcon.classList.toggle('fa-times', isOpen);
            mobileToggleIcon.classList.toggle('fa-bars', !isOpen);
        }
    }

    function closeMobileSidebar() {
        if (!sidebar || !mobileOverlay) return;
        
        sidebar.classList.remove('translate-x-0');
        sidebar.classList.add('-translate-x-full');
        mobileOverlay.classList.add('hidden');
        document.body.style.overflow = '';

        if (mobileToggleIcon) {
            mobileToggleIcon.classList.remove('fa-times');
            mobileToggleIcon.classList.add('fa-bars');
        }
    }

    // === Mobile interactions ===
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleMobileSidebar();
        });
    }

    if (mobileOverlay) {
        mobileOverlay.addEventListener('click', closeMobileSidebar);
    }

    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 1024 &&
            sidebar && mobileMenuBtn &&
            !sidebar.contains(e.target) &&
            !mobileMenuBtn.contains(e.target)) {
            closeMobileSidebar();
        }
    });

    // === Module accordion ===
    // Safely disable header clicks without DOM replacement that can break init
    if (moduleHeaders && moduleHeaders.length > 0) {
        moduleHeaders.forEach(header => {
            if (!header) return;
            header.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('Module header click disabled');
                return false;
            }, { capture: true });
        });
    }

    // === Resize handling ===
    window.addEventListener('resize', function() {
        ensureDesktopButtonVisibility();
        
        if (window.innerWidth > 1024) {
            closeMobileSidebar();
            if (sidebarCollapsed && sidebar) {
                sidebar.classList.add('collapsed');
                if (mainContent) mainContent.classList.add('expanded');
            } else if (sidebar) {
                sidebar.classList.remove('collapsed');
                if (mainContent) mainContent.classList.remove('expanded');
            }
        } else {
            if (sidebar) sidebar.classList.remove('collapsed');
            if (mainContent) mainContent.classList.remove('expanded');
        }
    });

    // === Close mobile sidebar when clicking links ===
    if (sidebar) {
        const sidebarLinks = sidebar.querySelectorAll('a');
        if (sidebarLinks && sidebarLinks.length > 0) {
            sidebarLinks.forEach(link => {
                if (link) {
                    link.addEventListener('click', function() {
                        if (window.innerWidth <= 1024) closeMobileSidebar();
                    });
                }
            });
        }
    }
    
    // Function to ensure all modules are collapsed
    function ensureAllModulesCollapsed() {
        const allModuleContents = document.querySelectorAll('.sidebar-group-content');
        allModuleContents.forEach(content => {
            if (content && content.classList) {
                content.classList.add('hidden');
            }
        });
        
        // Ensure chevron icons are pointing down
        const chevrons = document.querySelectorAll('.sidebar-group-header .fas.fa-chevron-up');
        chevrons.forEach(chevron => {
            if (chevron && chevron.classList) {
                chevron.classList.remove('fa-chevron-up');
                chevron.classList.add('fa-chevron-down');
            }
        });
    }
    
    // Check sidebar state every 5 seconds
    setInterval(ensureAllModulesCollapsed, 5000);
    } catch (error) {
        console.error('Sidebar initialization error:', error);
    }
});
