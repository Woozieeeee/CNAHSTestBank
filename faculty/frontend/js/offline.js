/**
 * Service Worker Registration and Offline Support
 */
(function() {
    // Inject Manifest Link
    if (!document.querySelector('link[rel="manifest"]')) {
        const manifestLink = document.createElement('link');
        manifestLink.rel = 'manifest';
        manifestLink.href = '/NewFolder/manifest.json';
        document.head.appendChild(manifestLink);
    }

    // Register Service Worker
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/NewFolder/sw.js')
                .then(registration => {
                    console.log('[PWA] ServiceWorker registered with scope:', registration.scope);
                })
                .catch(error => {
                    console.error('[PWA] ServiceWorker registration failed:', error);
                });
        });
    }

    // Handle Connection Status
    function updateOnlineStatus() {
        const isOnline = navigator.onLine;
        
        // Update sidebar status indicators
        const indicators = document.querySelectorAll('.status-indicator');
        indicators.forEach(indicator => {
            if (isOnline) {
                indicator.classList.remove('offline');
                indicator.classList.add('online');
                indicator.setAttribute('title', 'Online');
            } else {
                indicator.classList.remove('online');
                indicator.classList.add('offline');
                indicator.setAttribute('title', 'Offline');
            }
        });

        // Show/hide offline banner if needed
        let banner = document.getElementById('offline-banner');
        
        if (!isOnline) {
            if (!banner) {
                banner = document.createElement('div');
                banner.id = 'offline-banner';
                banner.innerHTML = `
                    <div style="background: #dc3545; color: white; padding: 10px; text-align: center; position: fixed; top: 0; left: 0; right: 0; z-index: 9999; font-weight: bold;">
                        <i class="fas fa-wifi-slash me-2"></i> You are currently offline. Some features may be limited.
                    </div>
                `;
                document.body.prepend(banner);
            }
        } else {
            if (banner) {
                banner.remove();
                // Optionally show a "back online" toast
                if (window.Swal) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Back online!',
                        showConfirmButton: false,
                        timer: 3000
                    });
                }
            }
        }
    }

    window.addEventListener('online', updateOnlineStatus);
    window.addEventListener('offline', updateOnlineStatus);
    
    // Check status on load
    document.addEventListener('DOMContentLoaded', updateOnlineStatus);
})();
