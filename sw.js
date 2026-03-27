const CACHE_NAME = 'cnahs-testbank-v2';
const STATIC_ASSETS = [
    '/NewFolder/index',
    '/NewFolder/index.php',
    '/NewFolder/login',
    '/NewFolder/login.php',
    '/NewFolder/auth/login',
    '/NewFolder/faculty/frontend/views/dashboard.php',
    '/NewFolder/faculty/frontend/views/dashboard',
    '/NewFolder/faculty/frontend/views/exams.php',
    '/NewFolder/faculty/frontend/views/exams',
    '/NewFolder/admin/frontend/views/dashboard.php',
    '/NewFolder/admin/frontend/views/dashboard',
    '/NewFolder/admin/frontend/views/exam_management.php',
    '/NewFolder/admin/frontend/views/exam_management',
    '/NewFolder/student/frontend/views/dashboard.php',
    '/NewFolder/student/frontend/views/dashboard',
    '/NewFolder/student/frontend/views/exams.php',
    '/NewFolder/student/frontend/views/exams',
    '/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css',
    '/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css',
    '/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js',
    '/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js',
    '/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css',
    '/NewFolder/node_modules/jquery/dist/jquery.min.js',
    '/NewFolder/node_modules/select2/dist/js/select2.min.js',
    '/NewFolder/node_modules/select2/dist/css/select2.min.css',
    '/NewFolder/faculty/frontend/css/main-content.css',
    '/NewFolder/faculty/frontend/css/chatbot.css',
    '/NewFolder/faculty/frontend/js/dark-mode-init.js',
    '/NewFolder/faculty/frontend/js/faculty_chatbot.js',
    '/NewFolder/faculty/frontend/js/offline.js',
    'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap',
    'https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js',
    'https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js',
    'https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css'
];

// Install Event - Pre-cache critical assets
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            console.log('[Service Worker] Pre-caching static assets');
            return cache.addAll(STATIC_ASSETS);
        })
    );
    self.skipWaiting();
});

// Activate Event - Clean up old caches
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    if (cacheName !== CACHE_NAME) {
                        console.log('[Service Worker] Removing old cache:', cacheName);
                        return caches.delete(cacheName);
                    }
                })
            );
        })
    );
    self.clients.claim();
});

// Fetch Event - Stale-While-Revalidate Strategy
self.addEventListener('fetch', (event) => {
    // Skip cross-origin requests and non-GET requests
    if (!event.request.url.startsWith(self.location.origin) || event.request.method !== 'GET') {
        return;
    }

    // Skip API requests for now to ensure fresh data, or use a network-first strategy
    if (event.request.url.includes('/backend/api/')) {
        event.respondWith(
            fetch(event.request).catch(() => {
                return caches.match(event.request);
            })
        );
        return;
    }

    event.respondWith((async () => {
        const cachedResponse = await caches.match(event.request);
        try {
            const networkResponse = await fetch(event.request);
            if (networkResponse && networkResponse.status === 200) {
                const responseToCache = networkResponse.clone();
                caches.open(CACHE_NAME).then((cache) => {
                    cache.put(event.request, responseToCache);
                });
            }
            return networkResponse;
        } catch (_) {
            if (cachedResponse) return cachedResponse;

            try {
                const url = new URL(event.request.url);
                if (url.pathname.startsWith('/NewFolder/') && !url.pathname.endsWith('.php')) {
                    const alt = await caches.match(url.pathname + '.php' + url.search);
                    if (alt) return alt;
                }
            } catch (_) {}

            return new Response('', { status: 503, statusText: 'Service Unavailable' });
        }
    })());
});
