// Service Worker Registration with Error Handling
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('/gps-sw.js')
            .then(function(registration) {
                console.log('Service Worker registered successfully:', registration);
            })
            .catch(function(error) {
                console.warn('Service Worker registration failed:', error);
                // Don't throw error, just log it
            });
    });
} else {
    console.log('Service Worker not supported in this browser');
}
