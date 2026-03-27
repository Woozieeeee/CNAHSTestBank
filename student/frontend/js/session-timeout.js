// student/frontend/js/session-timeout.js
// Session timeout manager: warns before timeout and requires user click to go to login after timeout.
(function () {
  if (typeof window !== 'undefined') {
    if (window.SessionTimeoutInitialized) { return; }
    window.SessionTimeoutInitialized = true;
  }
  const cfg = window.SessionTimeoutConfig || {};
  const isAdminContext = (typeof window !== 'undefined') && (window.location && String(window.location.pathname).indexOf('/admin/') !== -1);
  let timeoutMinutes = Math.max(1, parseInt(cfg.timeoutMinutes || 30, 10));
  const warningSeconds = Math.max(5, parseInt(cfg.warningSeconds || 60, 10));
  let timeoutMs = timeoutMinutes * 60 * 1000;
  let warnMs = Math.min(timeoutMs - 1000, warningSeconds * 1000);
  const pingUrl = cfg.pingUrl || (isAdminContext ? '/NewFolder/admin/backend/api/keepalive.php' : '/NewFolder/shared/api/session_ping.php');
  const loginUrl = (function(){
    if (cfg.loginUrl) return cfg.loginUrl;
    const p = (typeof window !== 'undefined' && window.location && String(window.location.pathname)) || '';
    const roleSegments = ['/admin/','/faculty/','/student/'];
    let base = '';
    for (var i=0;i<roleSegments.length;i++){ const seg = roleSegments[i]; const idx = p.indexOf(seg); if (idx >= 0) { base = p.substring(0, idx); break; } }
    if (!base && p.indexOf('/NewFolder/') === 0) base = '/NewFolder';
    const candidates = [ (base || '') + '/login.php', (base || '') + '/login' ];
    return candidates[0];
  })();

  // Allow runtime updates when settings are saved without page reload
  try {
    window.SessionTimeoutUpdate = function(newMinutes) {
      const m = Math.max(1, parseInt(newMinutes || timeoutMinutes, 10));
      timeoutMinutes = m;
      timeoutMs = timeoutMinutes * 60 * 1000;
      warnMs = Math.min(timeoutMs - 1000, warningSeconds * 1000);
      lastPing = 0; // force re-ping soon
    };
  } catch (_) {}

  let lastActive = Date.now();
  let warned = false;
  let timedOut = false;
  let lastPing = 0;
  let warningIntervalId = null;
  let warningActive = false;
  let timeoutModalActive = false;
  

  function markActivity() {
    if (timedOut) return; // ignore activity once timed out
    lastActive = Date.now();
    warned = false;
    clearWarningUI();
    // Throttled keepalive on activity
    if (!document.hidden && (Date.now() - lastPing) > 15000) {
      ping();
    }
  }

  // Listen to common user activity events
  ['click', 'mousemove', 'keydown', 'scroll', 'touchstart', 'touchmove', 'wheel', 'pointerdown', 'pointermove', 'input', 'change'].forEach(function (ev) {
    document.addEventListener(ev, markActivity, { passive: true });
  });

  // Treat tab being brought to foreground as activity
  document.addEventListener('visibilitychange', function(){ if (!document.hidden) markActivity(); });

  // Immediately fetch current timeout config from server so we don't fall back to 30 on refresh
  try { ping(); } catch (_) {}

  async function ping() {
    // If browser reports offline, don't attempt network request
    if (typeof navigator.onLine === 'boolean' && !navigator.onLine) {
      return;
    }

    try {
      const res = await fetch(pingUrl, { 
        credentials: 'include', 
        cache: 'no-store',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
      });
      lastPing = Date.now();
      // Concurrent session check removed per request
      if (res && res.status === 409) {
          console.log('Concurrent session detected but ignored.');
      }
      if (res && res.status === 401) {
        redirectToLogin();
        return;
      }
      if (res && res.ok) {
        let data = null;
        try { data = await res.json(); } catch (_) { data = null; }
        if (data && typeof data.timeoutMinutes !== 'undefined') {
          const newMinutes = Math.max(1, parseInt(data.timeoutMinutes, 10));
          if (!Number.isNaN(newMinutes) && newMinutes !== timeoutMinutes) {
            timeoutMinutes = newMinutes;
            timeoutMs = timeoutMinutes * 60 * 1000;
            warnMs = Math.min(timeoutMs - 1000, warningSeconds * 1000);
            // Reset warning state so user gets a correct warning under the new window
            warned = false;
          }
        }
      }
    } catch (e) {
      // ignore network errors for ping
    }
  }

  function maybePing() {
    const now = Date.now();
    if (now - lastPing > 30000 && !document.hidden) {
      ping();
    }
  }

  function clearWarningUI() {
    try {
      if (warningIntervalId) {
        clearInterval(warningIntervalId);
        warningIntervalId = null;
      }
      // Only close the warning SweetAlert if the timeout modal is not active.
      if (!timeoutModalActive && warningActive && window.Swal && typeof Swal.close === 'function') {
        try { Swal.close(); } catch (e) {}
      }
      const banner = document.getElementById('session-timeout-banner');
      if (banner && banner.parentNode) {
        banner.parentNode.removeChild(banner);
      }
    } catch (e) {}
    warningActive = false;
  }

  function redirectToLogin() {
    const target = (function(){
      let url = loginUrl || '/login.php';
      const addParam = function(u, k, v){
        const hasQ = u.indexOf('?') !== -1;
        const sep = hasQ ? '&' : '?';
        // Avoid duplicate if already present with same value
        if (u.indexOf(k + '=' + v) !== -1) return u;
        return u + sep + encodeURIComponent(k) + '=' + encodeURIComponent(v);
      };
      url = addParam(url, 'expired', '1');
      if (url.startsWith('http')) return url;
      if (url.startsWith('/')) return window.location.origin + url;
      return url;
    })();
    const path = (typeof window !== 'undefined' && window.location && String(window.location.pathname)) || '';
    const shouldLogoutFirst = (path.indexOf('/admin/') !== -1) || (path.indexOf('/faculty/') !== -1);
    (async function(){
      try { if (shouldLogoutFirst) { await fetch('/NewFolder/auth/logout.php', { credentials: 'include', cache: 'no-store' }).catch(function(){}); } } finally {
        try { window.location.replace(target); } catch (e) { window.location.href = target; }
      }
    })();
  }

  function startWarningCountdown(initialSecondsLeft) {
    if (warningActive) return;
    warningActive = true;
    const warningStartTime = Date.now(); // Record when warning started

    // Role-based theme color for "Stay logged in"
    let role = 'admin';
    try {
      role = (window.SessionTimeoutRole || '').toLowerCase() || role;
    } catch (_) {}
    const path = (typeof window !== 'undefined' && window.location && String(window.location.pathname)) || '';
    if (!role) {
      if (path.indexOf('/admin/') !== -1) role = 'admin';
      else if (path.indexOf('/faculty/') !== -1) role = 'faculty';
      else if (path.indexOf('/student/') !== -1) role = 'student';
    }
    const stayColors = {
      admin: '#6b7280',   // gray
      faculty: '#6F62E5', // purple
      student: '#22c55e'  // green
    };
    const confirmColor = stayColors[role] || stayColors.admin;
    const denyColor = '#e74c3c';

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
          allowEscapeKey: false,
          confirmButtonColor: confirmColor,
          denyButtonColor: denyColor,
        });
        p.then(async (res) => {
          if (res && res.isConfirmed) {
            await ping();
            markActivity();
            clearWarningUI();
          } else if (res && res.isDenied) {
            clearWarningUI();
            redirectToLogin();
          }
        });
      } catch (e) { /* ignore */ }
    } else {
      // Native floating banner fallback with live countdown
      let banner = document.getElementById('session-timeout-banner');
      if (!banner) {
        banner = document.createElement('div');
        banner.id = 'session-timeout-banner';
        banner.style.cssText = 'position:fixed;bottom:16px;right:16px;z-index:2147483647;background:#222;color:#fff;padding:12px 16px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,.3);font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;max-width:320px;';
        banner.innerHTML = `
          <div style="font-weight:600;margin-bottom:4px;">Session is about to time out</div>
          <div style="margin-bottom:8px;">Your session will expire in <b><span id="session-countdown">${initialSecondsLeft}</span></b> seconds due to inactivity.</div>
          <div style="text-align:right;gap:8px;display:flex;justify-content:flex-end;">
            <button id="stay-logged-in-btn" style="background:${confirmColor};color:#fff;border:none;padding:6px 10px;border-radius:4px;cursor:pointer;">Stay logged in</button>
            <button id="logout-now-btn" style="background:#f44336;color:#fff;border:none;padding:6px 10px;border-radius:4px;cursor:pointer;">Log out now</button>
          </div>
        `;
        document.body.appendChild(banner);
        const stayBtn = document.getElementById('stay-logged-in-btn');
        const logoutBtn = document.getElementById('logout-now-btn');
        if (stayBtn) stayBtn.addEventListener('click', async function () {
          await ping();
          markActivity();
          clearWarningUI();
        });
        if (logoutBtn) logoutBtn.addEventListener('click', function () {
          clearWarningUI();
          redirectToLogin();
        });
      }
    }

    // Live countdown updater - recompute from current idle time; cancels if user becomes active
    warningIntervalId = setInterval(async function () {
      const now = Date.now();
      const idle = now - lastActive;
      const remainingMs = timeoutMs - idle;

      // If user activity moved us out of warning window, close the warning
      if (remainingMs > warnMs) {
        clearWarningUI();
        return;
      }

      const secondsLeft = Math.max(0, Math.ceil(remainingMs / 1000));
      const el = document.getElementById('session-countdown');
      if (el) { el.textContent = String(secondsLeft); }

      if (secondsLeft <= 0) {
        clearWarningUI();
        await handleTimeout();
      }
    }, 1000);
  }

  async function handleTimeout() {
    if (timedOut) return;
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
          allowEscapeKey: false,
        });
        if (res && res.isConfirmed) {
          redirectToLogin();
        }
      } catch (e) {
        // ignore
      }
    } else {
      // Fallback: just redirect if Swal is missing to avoid blocking alert
      redirectToLogin();
    }
    timeoutModalActive = false;
  }

  const timer = setInterval(async function () {
    const now = Date.now();
    const idle = now - lastActive;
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

    // Keepalive only when user has been active recently and tab is visible
    if (!document.hidden && idle < (timeoutMs - warnMs)) {
      maybePing();
    }
  }, 1000);

  window.addEventListener('beforeunload', function () {
    try { clearInterval(timer); } catch (e) {}
  });
})();
