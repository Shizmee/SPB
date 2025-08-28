// GPS Tracking Service Worker
const CACHE_NAME = 'gps-tracking-v1';
// Only cache static assets to avoid serving stale PHP pages
const urlsToCache = [
  './',
  './assets/css/dark-blue-theme.css',
  './assets/js/sidebar.js'
];

// Install event
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('Cache opened, attempting to cache URLs...');
        // Add each URL individually with error handling
        const cachePromises = urlsToCache.map(url => {
          return cache.add(url).catch(error => {
            console.warn('Failed to cache:', url, error.message);
            // Continue with other URLs even if one fails
            return Promise.resolve();
          });
        });
        return Promise.allSettled(cachePromises).then(results => {
          const successful = results.filter(result => result.status === 'fulfilled').length;
          const failed = results.filter(result => result.status === 'rejected').length;
          console.log(`Caching completed: ${successful} successful, ${failed} failed`);
        });
      })
      .catch(error => {
        console.error('Service Worker installation failed:', error);
        // Don't fail the installation, just log the error
      })
  );
});

// Fetch event
self.addEventListener('fetch', event => {
  const requestUrl = new URL(event.request.url);
  const isPHP = requestUrl.pathname.endsWith('.php') || requestUrl.pathname === '/' || requestUrl.searchParams.get('no-cache') === '1';

  if (event.request.method !== 'GET') {
    return; // let the browser handle non-GET
  }

  if (isPHP) {
    // Network-first for dynamic PHP pages; don't cache the response
    event.respondWith(
      fetch(event.request).catch(() => caches.match(event.request))
    );
    return;
  }

  // For static assets, cache-first
  event.respondWith(
    caches.match(event.request)
      .then(response => response || fetch(event.request).then(networkRes => {
        // Cache successful static responses
        if (networkRes && networkRes.status === 200 && networkRes.type === 'basic') {
          const clone = networkRes.clone();
          caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
        }
        return networkRes;
      }))
      .catch(error => {
        console.warn('Static fetch failed:', event.request.url, error);
        return new Response('Network error', { status: 503 });
      })
  );
});

// Background sync for GPS updates
self.addEventListener('sync', event => {
  if (event.tag === 'gps-update') {
    event.waitUntil(updateGPSLocation());
  }
});

// Function to update GPS location in background
async function updateGPSLocation() {
  try {
    // This would be called when the app comes back online
    // The actual GPS update is handled by the main app
    console.log('GPS sync event triggered');
  } catch (error) {
    console.error('GPS sync error:', error);
  }
}

// Handle push notifications (for future use)
self.addEventListener('push', event => {
  const options = {
    body: 'GPS tracking is active',
    icon: '/assets/images/gps-icon.png',
    badge: '/assets/images/badge-icon.png',
    vibrate: [100, 50, 100],
    data: {
      dateOfArrival: Date.now(),
      primaryKey: 1
    }
  };

  event.waitUntil(
    self.registration.showNotification('GPS Tracking', options)
  );
});

// Handle notification clicks
self.addEventListener('notificationclick', event => {
  event.notification.close();
  event.waitUntil(
    clients.openWindow('/gps_tracking.php')
  );
});
