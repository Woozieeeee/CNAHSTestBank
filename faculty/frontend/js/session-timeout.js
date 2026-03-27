// faculty/frontend/js/session-timeout.js
// Session timeout manager for faculty portal. Mirrors the student implementation
// but defaults to faculty-specific endpoints. Displays SweetAlert warnings and
// a timeout modal instead of hard redirects.
(function () {
    const cfg = window.SessionTimeoutConfig || {};
    let timeoutMinutes = Math.max(1, parseInt(cfg.timeoutMinutes || 30, 10));
    const warningSeconds = Math.max(5, parseInt(cfg.warningSeconds || 60, 10));
    let timeoutMs = timeoutMinutes * 60 * 1000;
    let warnMs = Math.min(timeoutMs - 1000, warningSeconds * 1000);
    let pingUrl = cfg.pingUrl || '/NewFolder/faculty/backend/api/session_ping.php';
    if (pingUrl && !pingUrl.endsWith('.php') && !pingUrl.includes('?')) {
        pingUrl += '.php';
    }
    // Ensure .php extension if missing (and not query string)
    if (pingUrl && !pingUrl.includes('.php') && !pingUrl.includes('?')) {
        pingUrl += '.php';
    }
    const loginUrl = cfg.loginUrl || '/NewFolder/auth/login.php';
    const logoutUrl = cfg.logoutUrl || '/NewFolder/auth/logout.php';

    let lastActive = Date.now();
    let serverLastActivity = null;
    let serverLastUserActivity = null;
    let warned = false;
    let timedOut = false;
    let lastPing = 0;
    let warningIntervalId = null;
    let warningActive = false;
    let timeoutModalActive = false;
    let redirecting = false;
    let handlingConflict = false;

    function markActivity() {
        if (timedOut) return; // ignore activity once timed out
        const now = Date.now();
        lastActive = now;
        serverLastUserActivity = now; // optimistically mirror activity locally
        warned = false;
        clearWarningUI();

        // When a warning is showing we want an immediate heartbeat so the countdown halts.
        if (warningActive) {
            ping(true);
            return;
        }

        // Otherwise throttle keep-alive touches so we still refresh periodically
        // while the user is interacting with long forms/modals.
        if (now - lastPing > 15000) {
            ping(true);
        }
    }

    // Listen to common user activity events
    ['click', 'mousemove', 'keydown', 'scroll', 'touchstart', 'touchmove'].forEach(function (ev) {
        document.addEventListener(ev, markActivity, { passive: true });
    });

    async function ping(touch = false) {
        // If browser reports offline, don't attempt network request
        if (typeof navigator.onLine === 'boolean' && !navigator.onLine) {
            return;
        }

        try {
            const url = new URL(pingUrl, window.location.origin);
            url.searchParams.set('touch', touch ? '1' : '0');

            const res = await fetch(url.toString(), {
                credentials: 'same-origin',
                cache: 'no-store'
            });
            lastPing = Date.now();
            // Concurrent session check removed per request
            if (res && res.status === 409) {
                console.log('Concurrent session detected but ignored.');
                return;
            }
            if (res && res.status === 401) {
                // 401 may occur if legacy session data is missing; treat as timeout to keep UX consistent
                if (redirecting) return;
                await handleTimeout();
                return;
            }
            if (res && res.ok) {
                let data = null;
                try {
                    data = await res.json();
                } catch (_) {
                    data = null;
                }
                if (data && typeof data.timeoutMinutes !== 'undefined') {
                    const newMinutes = Math.max(1, parseInt(data.timeoutMinutes, 10));
                    if (!Number.isNaN(newMinutes) && newMinutes !== timeoutMinutes) {
                        timeoutMinutes = newMinutes;
                        timeoutMs = timeoutMinutes * 60 * 1000;
                        warnMs = Math.min(timeoutMs - 1000, warningSeconds * 1000);
                        warned = false;
                    }
                }
                if (data && data.userTs) {
                    serverLastUserActivity = Number(data.userTs) * 1000;
                } else if (data && data.ts) {
                    serverLastUserActivity = Number(data.ts) * 1000;
                }
                if (data && data.ts) {
                    serverLastActivity = Number(data.ts) * 1000;
                }
            }
        } catch (e) {
            // ignore network errors for ping but log them
            if (e.name === 'AbortError') {
                console.warn('Session ping aborted (timeout)');
            } else {
                console.warn('Session ping failed:', e.message);
            }
        }
    }

    function maybePing() {
        const now = Date.now();
        const idle = now - lastActive;
        if (now - lastPing > 60000 && !document.hidden) {
            const shouldTouch = idle < Math.min(30000, timeoutMs * 0.5);
            ping(shouldTouch);
        }
    }

    function clearWarningUI() {
        try {
            if (warningIntervalId) {
                clearInterval(warningIntervalId);
                warningIntervalId = null;
            }
            if (
                !timeoutModalActive &&
                warningActive &&
                window.Swal &&
                typeof Swal.close === 'function'
            ) {
                try {
                    Swal.close();
                } catch (e) {}
            }
            const banner = document.getElementById('session-timeout-banner');
            if (banner && banner.parentNode) {
                banner.parentNode.removeChild(banner);
            }
        } catch (e) {}
        warningActive = false;
    }

    async function redirectToLogin() {
        try {
            sessionStorage.setItem('justTimedOut', '1');
        } catch (e) {}

        // Ensure server session is destroyed to prevent auto-redirect loop on login page
        try {
            await fetch(logoutUrl, {
                method: 'POST',
                credentials: 'include',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json'
                }
            });
        } catch (e) {
            console.warn('[SESSION] Logout fetch failed:', e);
        }

        const target = (function () {
            // Use absolute path to ensure correct redirection
            let url = '/NewFolder/auth/login.php';
            if (cfg.loginUrl && cfg.loginUrl.indexOf('login.php') !== -1) {
                url = cfg.loginUrl;
            }

            const addParam = function (u, k, v) {
                const hasQ = u.indexOf('?') !== -1;
                const sep = hasQ ? '&' : '?';
                if (u.indexOf(k + '=' + v) !== -1) return u;
                return u + sep + encodeURIComponent(k) + '=' + encodeURIComponent(v);
            };

            url = addParam(url, 'expired', '1');
            return url;
        })();

        try {
            window.location.replace(target);
        } catch (e) {
            window.location.href = target;
        }
    }

    function startWarningCountdown(initialSecondsLeft) {
        if (warningActive) return;
        warningActive = true;
        const warningStartTime = Date.now(); // Record when warning started

        if (window.Swal) {
            try {
                const html = `Your session will expire in <b><span id="session-countdown">${initialSecondsLeft}</span></b> seconds due to inactivity.`;
                const p = Swal.fire({
                    icon: 'warning',
                    title: 'Session is about to time out',
                    html,
                    showDenyButton: true,
                    confirmButtonText: 'Stay logged in',
                    denyButtonText: 'Log out now',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                });
                p.then(async (res) => {
                    if (res && res.isConfirmed) {
                        await ping(true);
                        markActivity();
                        clearWarningUI();
                    } else if (res && res.isDenied) {
                        clearWarningUI();
                        redirectToLogin();
                    }
                });
            } catch (e) {
                /* ignore */
            }
        } else {
            let banner = document.getElementById('session-timeout-banner');
            if (!banner) {
                banner = document.createElement('div');
                banner.id = 'session-timeout-banner';
                banner.style.cssText =
                    'position:fixed;bottom:16px;right:16px;z-index:2147483647;background:#222;color:#fff;padding:12px 16px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,.3);font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;max-width:320px;';
                banner.innerHTML = `
          <div style="font-weight:600;margin-bottom:4px;">Session is about to time out</div>
          <div style="margin-bottom:8px;">Your session will expire in <b><span id="session-countdown">${initialSecondsLeft}</span></b> seconds due to inactivity.</div>
          <div style="text-align:right;gap:8px;display:flex;justify-content:flex-end;">
            <button id="stay-logged-in-btn" style="background:#4caf50;color:#fff;border:none;padding:6px 10px;border-radius:4px;cursor:pointer;">Stay logged in</button>
            <button id="logout-now-btn" style="background:#f44336;color:#fff;border:none;padding:6px 10px;border-radius:4px;cursor:pointer;">Log out now</button>
          </div>
        `;
                document.body.appendChild(banner);
                const stayBtn = document.getElementById('stay-logged-in-btn');
                const logoutBtn = document.getElementById('logout-now-btn');
                if (stayBtn)
                    stayBtn.addEventListener('click', async function () {
                        await ping(true);
                        markActivity();
                        clearWarningUI();
                    });
                if (logoutBtn)
                    logoutBtn.addEventListener('click', function () {
                        clearWarningUI();
                        redirectToLogin();
                    });
            }
        }

        warningIntervalId = setInterval(async function () {
            const now = Date.now();
            // Only count down during idle time - don't reset when user is active
            const elapsedSinceWarning = now - warningStartTime;
            const secondsLeft = Math.max(
                0,
                initialSecondsLeft - Math.floor(elapsedSinceWarning / 1000)
            );

            const el = document.getElementById('session-countdown');
            if (el) {
                el.textContent = String(secondsLeft);
            }

            if (secondsLeft <= 0) {
                clearWarningUI();
                await handleTimeout();
            }
        }, 1000);
    }

    async function handleTimeout() {
        if (timedOut || handlingConflict) return;
        timedOut = true;
        timeoutModalActive = true;
        if (window.Swal) {
            try {
                const res = await Swal.fire({
                    icon: 'warning',
                    title: 'Session timed out',
                    text: 'Your session has expired due to inactivity. Please log in again to continue.',
                    confirmButtonText: 'Login again',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                });
                if (res && res.isConfirmed) {
                    redirectToLogin();
                }
            } catch (e) {
                // ignore
            }
        } else {
            var go = confirm(
                'Your session has expired due to inactivity. Click OK to go to the login page.'
            );
            if (go) {
                redirectToLogin();
            }
        }
        timeoutModalActive = false;
    }

    const timer = setInterval(async function () {
        const now = Date.now();
        let idle = now - lastActive;

        if (serverLastUserActivity) {
            const serverIdle = now - serverLastUserActivity;
            // Prefer server idle if it indicates longer inactivity (prevents bypass)
            idle = Math.max(idle, serverIdle);
        }
        const remaining = timeoutMs - idle;

        if (!warned && remaining <= warnMs && remaining > 0) {
            warned = true;
            const secondsLeft = Math.ceil(remaining / 1000);
            startWarningCountdown(secondsLeft);
        }

        if (remaining <= 0) {
            await handleTimeout();
            return;
        }

        if (!redirecting && !document.hidden && idle < timeoutMs - warnMs) {
            maybePing();
        }
    }, 1000);

    try {
        window.FacultySessionTimeout = window.FacultySessionTimeout || {};
        window.FacultySessionTimeout.forceTimeout = handleTimeout;
    } catch (e) {}

    window.addEventListener('beforeunload', function () {
        try {
            clearInterval(timer);
        } catch (e) {}
    });
})();
