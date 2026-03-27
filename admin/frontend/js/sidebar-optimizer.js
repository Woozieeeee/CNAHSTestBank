/**
 * Sidebar Optimizer - "Instant" Loading
 * 1. Prefetches HTML for sidebar links.
 * 2. Prefetches API data for critical dashboards.
 * 3. Intercepts fetch to serve cached API data.
 */

(function() {
    // Prevent double initialization
    if (window.SidebarOptimizerInitialized) return;
    window.SidebarOptimizerInitialized = true;

    console.log('Sidebar Optimizer: Initializing...');

    // --- Configuration ---
    const CACHE_TTL = 5 * 60 * 1000; // 5 minutes
    const API_MAP = {
        // Faculty Dashboard
        '/NewFolder/faculty/frontend/views/dashboard.php': [
            '/NewFolder/faculty/backend/api/sections.php'
        ],
        // Student Dashboard
        '/NewFolder/student/frontend/views/dashboard.php': [
            '/NewFolder/student/backend/api/sections.php'
        ]
        // Admin Dashboard is SSR, so no API prefetch needed
    };

    // --- Cache Storage ---
    // We use sessionStorage for persistence across navs within the same tab
    const CACHE_KEY_PREFIX = 'opt_cache_';

    function setCache(url, data) {
        const item = {
            data: data,
            timestamp: Date.now()
        };
        try {
            sessionStorage.setItem(CACHE_KEY_PREFIX + url, JSON.stringify(item));
        } catch (e) {
            console.warn('Sidebar Optimizer: SessionStorage full or disabled', e);
        }
    }

    function getCache(url) {
        try {
            const itemStr = sessionStorage.getItem(CACHE_KEY_PREFIX + url);
            if (!itemStr) return null;
            const item = JSON.parse(itemStr);
            if (Date.now() - item.timestamp > CACHE_TTL) {
                sessionStorage.removeItem(CACHE_KEY_PREFIX + url);
                return null;
            }
            return item.data;
        } catch (e) {
            return null;
        }
    }

    // --- Fetch Interceptor ---
    const originalFetch = window.fetch;
    window.fetch = async function(input, init) {
        // Only intercept GET requests
        if (init && init.method && init.method.toUpperCase() !== 'GET') {
            return originalFetch(input, init);
        }

        let url = input;
        if (input instanceof Request) {
            url = input.url;
        }

        // Normalize URL to be absolute path for comparison
        try {
            // Handle relative URLs
            const urlObj = new URL(url, window.location.origin);
            const path = urlObj.pathname;
            
            // Check cache
            const cachedData = getCache(path);
            if (cachedData) {
                console.log('Sidebar Optimizer: Serving from cache:', path);
                // Return a Response object compatible with fetch API
                return new Response(JSON.stringify(cachedData), {
                    status: 200,
                    statusText: 'OK',
                    headers: { 'Content-Type': 'application/json' }
                });
            }
        } catch (e) {
            // Ignore URL parsing errors
        }

        return originalFetch(input, init);
    };

    // --- Prefetch Logic ---
    function prefetchLink(url) {
        if (!url) return;

        // 1. Prefetch HTML (Browser Native)
        try {
            const link = document.createElement('link');
            link.rel = 'prefetch'; 
            link.href = url;
            document.head.appendChild(link);
        } catch (e) {
            console.warn('Sidebar Optimizer: HTML prefetch failed', e);
        }

        // 2. Prefetch API Data (Custom)
        // Resolve full path
        const a = document.createElement('a');
        a.href = url;
        const fullPath = a.pathname; // e.g. /NewFolder/faculty/...

        if (API_MAP[fullPath]) {
            API_MAP[fullPath].forEach(apiUrl => {
                // Only prefetch if not already cached
                // Resolve API path relative to current origin
                const apiFullUrl = new URL(apiUrl, window.location.origin).pathname;
                
                if (!getCache(apiFullUrl)) {
                    console.log('Sidebar Optimizer: Prefetching API:', apiFullUrl);
                    originalFetch(apiUrl)
                        .then(res => res.json())
                        .then(data => {
                            setCache(apiFullUrl, data);
                        })
                        .catch(err => console.error('Sidebar Optimizer: Prefetch failed', err));
                }
            });
        }
    }

    // --- Initialization ---
    function init() {
        // Find all menu items
        const links = document.querySelectorAll('.sidebar .menu-item, .sidebar a.nav-link');
        
        links.forEach(link => {
            const href = link.getAttribute('href');
            if (href && href !== '#' && !href.startsWith('javascript:')) {
                // Add a small delay/stagger to not block main thread
                setTimeout(() => {
                    prefetchLink(href);
                }, 200); // 200ms delay
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
