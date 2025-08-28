// Simplified GPS Tracking Service Worker
const CACHE_NAME = 'gps-tracking-simple-v2';

// Install event - just open cache, don't pre-cache
self.addEventListener('install', event => {
  console.log('GPS Service Worker installing...');
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('GPS Service Worker cache opened successfully');
        return cache;
      })
      .catch(error => {
        console.warn('GPS Service Worker cache open failed:', error);
      })
  );
  self.skipWaiting();
});

// Activate: clean up old caches and take control
self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => {
      return Promise.all(
        keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))
      );
    }).then(() => self.clients.claim())
  );
});

// Fetch event - cache on demand
self.addEventListener('fetch', event => {
  // Only handle GET requests
  if (event.request.method !== 'GET') {
    return;
  }

  // Ignore non-http(s) schemes (e.g., chrome-extension:, data:, about:)
  // Some browsers fire fetch events for extension/assets requests which
  // cannot be cached and will throw on cache.put.
  const requestUrl = new URL(event.request.url);
  if (requestUrl.protocol !== 'http:' && requestUrl.protocol !== 'https:') {
    return;
  }

  event.respondWith(
    caches.match(event.request)
      .then(response => {
        // Return cached version if available
        if (response) {
          return response;
        }

        // Otherwise fetch from network
        return fetch(event.request)
          .then(response => {
            // Check if we received a valid response
            if (!response || response.status !== 200 || response.type !== 'basic') {
              return response;
            }

            // Clone the response
            const responseToCache = response.clone();

            // Cache the response for future use
            caches.open(CACHE_NAME)
              .then(cache => {
                try {
                  // Only cache http(s) same-origin/basic responses and non-extension requests
                  const isHttp = requestUrl.protocol === 'http:' || requestUrl.protocol === 'https:';
                  const isExtensionReq = event.request.url.startsWith('chrome-extension://');
                  if (isHttp && !isExtensionReq) {
                    cache.put(event.request, responseToCache);
                  }
                } catch (err) {
                  console.warn('Cache.put skipped:', event.request.url, err);
                }
              })
              .catch(error => {
                console.warn('Failed to cache response:', error);
              });

            return response;
          })
          .catch(error => {
            console.warn('Fetch failed for:', event.request.url, error);
            // Return a simple fallback response
            return new Response('Network error', { 
              status: 503,
              statusText: 'Service Unavailable'
            });
          });
      })
      .catch(error => {
        console.error('Cache match failed:', error);
        // Fallback to network request
        return fetch(event.request).catch(error => {
          console.warn('Both cache and network failed for:', event.request.url, error);
          return new Response('Service unavailable', { 
            status: 503,
            statusText: 'Service Unavailable'
          });
        });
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
    console.log('GPS sync event triggered');
    // The actual GPS update is handled by the main app
  } catch (error) {
    console.error('GPS sync error:', error);
  }
}

// Handle push notifications (for future use)
self.addEventListener('push', event => {
  const options = {
    body: 'GPS tracking is active',
    icon: './assets/images/gps-icon.png',
    badge: './assets/images/badge-icon.png',
    vibrate: [100, 50, 100],
    data: {
      dateOfArrival: Date.now(),
      primaryKey: 1
    }
  };

  event.waitUntil(
    self.registration.showNotification('GPS Tracking', options)
      .catch(error => {
        console.warn('Failed to show notification:', error);
      })
  );
});

// Handle notification clicks
self.addEventListener('notificationclick', event => {
  event.notification.close();
  event.waitUntil(
    clients.openWindow('./gps_tracking.php')
      .catch(error => {
        console.warn('Failed to open window:', error);
      })
  );
});
