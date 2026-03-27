// Shared exam integrity guards for both exams list and take exam pages
// Scope-limited by sessionStorage.examActive === '1'

(function () {
    // Webcam & Evidence Utilities
    let _mediaStream = null;
    let _videoEl = null;
    let _canvasEl = null;
    let _webcamMonitorInterval = null;
    let _webcamDowntimeStart = 0;

    function readPolicy() {
        const def = { maxViolations: 3, autoSubmitOnExit: false, requireWebcam: false };
        try {
            const raw = sessionStorage.getItem('examPolicy');
            if (raw) {
                const p = JSON.parse(raw);
                return Object.assign({}, def, {
                    maxViolations: Number.isFinite(p.maxViolations)
                        ? p.maxViolations
                        : def.maxViolations,
                    autoSubmitOnExit: !!p.autoSubmitOnExit,
                    requireWebcam: !!p.requireWebcam
                });
            }
            const marker = document.querySelector('[data-policy]');
            if (marker) {
                const p = JSON.parse(marker.getAttribute('data-policy').replace(/&apos;/g, "'"));
                return Object.assign({}, def, {
                    maxViolations: Number.isFinite(p.maxViolations)
                        ? p.maxViolations
                        : def.maxViolations,
                    autoSubmitOnExit: !!p.autoSubmitOnExit,
                    requireWebcam: !!p.requireWebcam
                });
            }
        } catch (_) {}
        return def;
    }

    // Violation Management (State, Badge, Termination)
    function getViolationState() {
        try {
            return JSON.parse(sessionStorage.getItem('examViolations') || '{}');
        } catch (_) {
            return {};
        }
    }
    function setViolationState(s) {
        try {
            sessionStorage.setItem('examViolations', JSON.stringify(s));
        } catch (_) {}
    }
    function ensureViolationState() {
        const s = getViolationState();
        if (!s.count) s.count = 0;
        if (!s.lastTs) s.lastTs = 0;
        if (!s.lastSrc) s.lastSrc = null;
        setViolationState(s);
        return s;
    }

    const badgeId = 'exam-violations-badge';
    function ensureBadge() {
        let el = document.getElementById(badgeId);
        if (el) return el;
        const progressBody = document.querySelector('.progress-panel .card-body');
        el = document.createElement('div');
        el.id = badgeId;
        el.style.padding = '4px 8px';
        el.style.borderRadius = '999px';
        el.style.background = '#14532d';
        el.style.color = '#fff';
        el.style.fontSize = '12px';
        el.style.boxShadow = '0 2px 6px rgba(0,0,0,0.2)';
        el.setAttribute('role', 'status');
        if (progressBody) {
            const bar = progressBody.querySelector('.progress');
            if (bar && bar.parentNode) {
                const holder = document.createElement('div');
                holder.style.textAlign = 'right';
                holder.style.marginTop = '6px';
                holder.appendChild(el);
                bar.parentNode.insertBefore(holder, bar.nextSibling);
            } else {
                const parent = progressBody;
                const prevPos = window.getComputedStyle(parent).position;
                if (prevPos === 'static') parent.style.position = 'relative';
                el.style.position = 'absolute';
                el.style.top = '6px';
                el.style.right = '10px';
                parent.appendChild(el);
            }
        } else {
            el.style.position = 'fixed';
            el.style.top = '12px';
            el.style.right = '12px';
            el.style.zIndex = '2147483647';
            document.body.appendChild(el);
        }
        return el;
    }

    function warnViolation(count, msg) {
        const text =
            msg ||
            `Do not switch tabs or minimize the window during the exam. (Violation ${count})`;
        if (window.Swal && Swal.fire) {
            Swal.fire({
                icon: 'warning',
                title: 'Policy Violation',
                text: text,
                timer: 3000,
                showConfirmButton: false
            });
        } else {
            console.warn(text);
        }
        const el = ensureBadge();
        el.textContent = `Violations: ${count}`;
    }

    async function terminateExam() {
        try {
            sessionStorage.removeItem('examActive');
            sessionStorage.removeItem('examViolations');
        } catch (_) {}

        let screenshotUrl = null;
        try {
            screenshotUrl = await captureAndUploadEvidence();
        } catch (_) {}

        try {
            postExamEvent('terminated_focus_loss', { screenshot: screenshotUrl });
        } catch (_) {}

        if (window.Swal && Swal.fire) {
            Swal.fire({
                icon: 'error',
                title: 'Exam Terminated',
                text: 'Your exam has been terminated due to policy violations. Click Submit to finalize your exam with a score of 0.',
                confirmButtonText: 'Submit',
                confirmButtonColor: '#dc3545',
                allowOutsideClick: false,
                allowEscapeKey: false
            }).then((result) => {
                if (result.isConfirmed) {
                    if (typeof window.examAutoSubmit === 'function') {
                        try {
                            window.examAutoSubmit(true);
                            return;
                        } catch (_) {
                            try {
                                window.autoSubmit();
                            } catch (_) {}
                        }
                    }
                }
                window.location.href = '/NewFolder/student/frontend/views/exams.php';
            });
        }
    }

    async function handleViolation(source, customMsg) {
        if (!active()) return;
        
        // Prevent false violations during submission or when modals are open
        if (sessionStorage.getItem('examSubmitting') === '1') return;
        if (document.body.classList.contains('swal2-shown')) return;

        const s = ensureViolationState();
        const now = Date.now();

        // Debounce only for focus/blur events
        if ((source === 'visibility' || source === 'blur') && s.lastTs && now - s.lastTs < 1000) {
            return;
        }

        s.count += 1;
        s.lastTs = now;
        s.lastSrc = source;
        setViolationState(s);

        let screenshotUrl = null;
        try {
            screenshotUrl = await captureAndUploadEvidence();
        } catch (_) {}

        try {
            postExamEvent('violation', {
                count: s.count,
                type: source === 'webcam_disconnected' ? 'webcam_disconnected' : 'focus_loss',
                source: source,
                screenshot: screenshotUrl
            });
        } catch (_) {}

        const policy = readPolicy();
        const terminateAfter = Math.max(1, policy.maxViolations || 2);

        warnViolation(s.count, customMsg);

        if (s.count >= terminateAfter) {
            terminateExam();
        }
    }

    function monitorWebcam() {
        if (!_mediaStream || !_videoEl) return;

        // Check if track is live and enabled
        const tracks = _mediaStream.getVideoTracks();
        const track = tracks[0];
        const isLive = track && track.readyState === 'live' && track.enabled && !track.muted;

        if (!isLive) {
            if (_webcamDowntimeStart === 0) {
                _webcamDowntimeStart = Date.now();
            }
            const downtime = Date.now() - _webcamDowntimeStart;

            // Warning logic
            if (downtime > 1000) {
                // After 1 second of downtime
                const secondsLeft = Math.max(0, 10 - Math.floor(downtime / 1000));

                // Show persistent warning overlay
                let overlay = document.getElementById('webcam-warning-overlay');
                if (!overlay) {
                    overlay = document.createElement('div');
                    overlay.id = 'webcam-warning-overlay';
                    overlay.style.position = 'fixed';
                    overlay.style.top = '0';
                    overlay.style.left = '0';
                    overlay.style.width = '100vw';
                    overlay.style.height = '100vh';
                    overlay.style.backgroundColor = 'rgba(0,0,0,0.9)';
                    overlay.style.zIndex = '100000';
                    overlay.style.display = 'flex';
                    overlay.style.flexDirection = 'column';
                    overlay.style.alignItems = 'center';
                    overlay.style.justifyContent = 'center';
                    overlay.style.color = '#fff';
                    overlay.innerHTML = `
                        <i class="fas fa-video-slash fa-5x text-danger mb-4"></i>
                        <h2 class="text-danger">Camera Disconnected!</h2>
                        <p class="fs-4">Please reconnect your camera immediately.</p>
                        <p class="fs-5 text-warning" id="webcam-timer">Warning issued...</p>
                     `;
                    document.body.appendChild(overlay);
                }

                const timerEl = document.getElementById('webcam-timer');
                if (timerEl) {
                    if (secondsLeft > 0) {
                        timerEl.textContent = `You have ${secondsLeft} seconds to reconnect before violation is recorded.`;
                    } else {
                        timerEl.textContent = `Camera violation recorded! Please reconnect now.`;
                    }
                }

                if (downtime > 10000) {
                    // > 10 seconds
                    // Log violation periodically (every 5 seconds after threshold)
                    const violationTime = downtime - 10000;
                    if (violationTime % 5000 < 1000) {
                        handleViolation('webcam_disconnected', 'Camera disconnected for too long!');
                    }
                }
            }
        } else {
            // Camera is back
            if (_webcamDowntimeStart !== 0) {
                _webcamDowntimeStart = 0;
                const overlay = document.getElementById('webcam-warning-overlay');
                if (overlay) overlay.remove();

                // Optional: Toast "Camera reconnected"
                if (window.Swal && Swal.fire) {
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                    Toast.fire({
                        icon: 'success',
                        title: 'Camera Reconnected'
                    });
                }
            }
        }
    }

    async function installWebcam() {
        const policy = readPolicy();
        if (typeof window.__EXAM_ID__ === 'undefined') return;

        // If webcam is not required, do nothing
        if (!policy.requireWebcam) return;

        try {
            _mediaStream = await navigator.mediaDevices.getUserMedia({
                video: { width: 320, height: 240, facingMode: 'user' },
                audio: false
            });
            _videoEl = document.createElement('video');
            _videoEl.srcObject = _mediaStream;
            _videoEl.play();

            // Show preview
            _videoEl.style.position = 'fixed';
            _videoEl.style.bottom = '20px';
            _videoEl.style.right = '20px';
            _videoEl.style.width = '160px';
            _videoEl.style.height = '120px';
            _videoEl.style.objectFit = 'cover';
            _videoEl.style.borderRadius = '8px';
            _videoEl.style.boxShadow = '0 4px 12px rgba(0,0,0,0.3)';
            _videoEl.style.zIndex = '9999';
            _videoEl.style.border = '2px solid #fff';
            _videoEl.style.pointerEvents = 'none';
            document.body.appendChild(_videoEl);

            // Start monitoring
            if (_webcamMonitorInterval) clearInterval(_webcamMonitorInterval);
            _webcamMonitorInterval = setInterval(monitorWebcam, 1000);
        } catch (e) {
            console.warn('Webcam access denied or unavailable', e);
            const msg =
                'Webcam access is required for this exam. Please allow camera access and refresh the page.';
            if (window.Swal && Swal.fire) {
                await Swal.fire({
                    icon: 'error',
                    title: 'Webcam Required',
                    text: msg,
                    allowOutsideClick: false,
                    confirmButtonText: 'Back to Exams'
                }).then(() => {
                    window.location.href = '/NewFolder/student/frontend/views/exams.php';
                });
            }
        }
    }

    async function captureAndUploadEvidence() {
        if (!_mediaStream || !_videoEl) return null;
        try {
            if (!_canvasEl) _canvasEl = document.createElement('canvas');
            _canvasEl.width = _videoEl.videoWidth;
            _canvasEl.height = _videoEl.videoHeight;
            const ctx = _canvasEl.getContext('2d');
            ctx.drawImage(_videoEl, 0, 0, _canvasEl.width, _canvasEl.height);

            return new Promise((resolve) => {
                _canvasEl.toBlob(
                    async (blob) => {
                        if (!blob) {
                            resolve(null);
                            return;
                        }
                        const fd = new FormData();
                        fd.append('screenshot', blob, 'evidence.jpg');

                        try {
                            const res = await fetch(
                                '/NewFolder/student/backend/api/upload_evidence.php',
                                {
                                    method: 'POST',
                                    body: fd
                                }
                            );
                            const data = await res.json();
                            resolve(data.success ? data.url : null);
                        } catch (e) {
                            console.error('Evidence upload failed', e);
                            resolve(null);
                        }
                    },
                    'image/jpeg',
                    0.7
                );
            });
        } catch (e) {
            console.error('Capture failed', e);
            return null;
        }
    }

    // Utilities
    function isInFullscreen() {
        return !!(
            document.fullscreenElement ||
            document.webkitFullscreenElement ||
            document.msFullscreenElement
        );
    }
    async function requestFullscreen(el) {
        try {
            if (el.requestFullscreen) {
                await el.requestFullscreen();
            } else if (el.webkitRequestFullscreen) {
                await el.webkitRequestFullscreen();
            } else if (el.msRequestFullscreen) {
                await el.msRequestFullscreen();
            }
        } catch (e) {
            console.warn('Fullscreen request failed', e);
        }
    }
    function showFsWarning() {
        const msg =
            'Fullscreen is required during the exam. Please re-enter fullscreen to continue.';
        if (window.Swal && Swal.fire) {
            Swal.fire({
                icon: 'warning',
                title: 'Fullscreen required',
                text: msg,
                allowOutsideClick: false,
                allowEscapeKey: false
            });
        }
    }
    function active() {
        try {
            return sessionStorage.getItem('examActive') === '1';
        } catch (_) {
            return false;
        }
    }

    // Minimal event post with throttle per-type
    const __violationLastSent = {};
    async function postExamEvent(type, meta) {
        try {
            const now = Date.now();
            // Throttle non-critical events, but always send terminations or major violations
            if (
                type !== 'terminated_focus_loss' &&
                __violationLastSent[type] &&
                now - __violationLastSent[type] < 3000
            )
                return; // throttle 3s
            __violationLastSent[type] = now;
            const body = {
                type,
                meta: meta || {},
                exam_id: sessionStorage.getItem('examId') || window.__EXAM_ID__ || null,
                session_id: sessionStorage.getItem('examSessionId') || null
            };
            await fetch('/NewFolder/student/backend/api/exam_events.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify(body)
            });
        } catch (_) {
            /* ignore */
        }
    }

    // Fullscreen guard
    function installFullscreenGuard() {
        document.addEventListener('fullscreenchange', async () => {
            if (!active()) return;
            if (!isInFullscreen()) {
                showFsWarning();
                await requestFullscreen(document.documentElement);
                try {
                    postExamEvent('fullscreen_exit');
                } catch (_) {}
            }
        });
    }

    // Keyboard guard
    function installExamKeyBlocker() {
        document.addEventListener(
            'keydown',
            (e) => {
                if (!active()) return;
                const k = (e.key || '').toLowerCase();
                const ctrl = e.ctrlKey || e.metaKey;
                const shift = e.shiftKey;
                if (
                    k === 'f5' ||
                    k === 'f11' ||
                    k === 'f12' ||
                    (ctrl &&
                        (k === 'r' ||
                            k === 'p' ||
                            k === 's' ||
                            k === 'c' ||
                            k === 'v' ||
                            k === 'x' ||
                            k === 'a' ||
                            k === 'f' ||
                            k === 'n' ||
                            k === 't' ||
                            k === 'w' ||
                            k === 'u' ||
                            k === 'l')) ||
                    (ctrl && shift && (k === 'i' || k === 'c' || k === 'j'))
                ) {
                    e.preventDefault();
                    e.stopPropagation();
                    try {
                        postExamEvent('shortcut_blocked', { key: k, ctrl, shift });
                    } catch (_) {}
                }
                if (
                    k === 'backspace' &&
                    !['input', 'textarea'].includes((e.target.tagName || '').toLowerCase())
                ) {
                    e.preventDefault();
                    e.stopPropagation();
                    try {
                        postExamEvent('shortcut_blocked', { key: 'backspace' });
                    } catch (_) {}
                }
                if (k === 'escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    try {
                        postExamEvent('shortcut_blocked', { key: 'escape' });
                    } catch (_) {}
                }
            },
            true
        );
    }

    // Interaction guards (context menu, selection, drag/drop, clipboard)
    function installInteractionGuards() {
        const cssId = 'exam-no-select-style';
        if (!document.getElementById(cssId)) {
            const st = document.createElement('style');
            st.id = cssId;
            st.textContent = `
      body.exam-active-no-select { -webkit-user-select: none; user-select: none; }
      body.exam-active-no-select input,
      body.exam-active-no-select textarea,
      body.exam-active-no-select [contenteditable="true"] { -webkit-user-select: text; user-select: text; }
      `;
            document.head.appendChild(st);
        }
        function isEditable(el) {
            if (!el) return false;
            const tag = (el.tagName || '').toLowerCase();
            return tag === 'input' || tag === 'textarea' || !!el.isContentEditable;
        }
        function allowCopyPolicy() {
            try {
                const p = JSON.parse(sessionStorage.getItem('examPolicy') || '{}');
                return !!p.allowCopy;
            } catch (_) {
                return false;
            }
        }

        document.addEventListener(
            'contextmenu',
            (e) => {
                if (!active()) return;
                if (isEditable(e.target)) return;
                e.preventDefault();
                e.stopPropagation();
            },
            true
        );
        document.addEventListener(
            'selectstart',
            (e) => {
                if (!active()) return;
                if (isEditable(e.target)) return;
                e.preventDefault();
                e.stopPropagation();
            },
            true
        );
        document.addEventListener(
            'dragstart',
            (e) => {
                if (!active()) return;
                if (isEditable(e.target)) return;
                e.preventDefault();
                e.stopPropagation();
            },
            true
        );
        ['copy', 'cut', 'paste'].forEach((type) => {
            document.addEventListener(
                type,
                (e) => {
                    if (!active()) return;
                    if (isEditable(e.target)) return;
                    if (allowCopyPolicy()) return;
                    e.preventDefault();
                    e.stopPropagation();
                },
                true
            );
        });
    }

    // Visibility guard with badge and termination after 2 focus losses
    function installVisibilityGuard() {
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) handleViolation('visibility');
        });
        window.addEventListener('blur', () => handleViolation('blur'));
    }

    // SweetAlert-based exit confirmation (replaces native beforeunload prompt)
    function installExitModalGuard() {
        if (typeof window.__EXAM_ID__ === 'undefined') return;
        if (typeof Swal === 'undefined') return;

        const state = { showing: false, released: false };

        const confirmExit = (action) => {
            if (!active() || state.released) {
                if (typeof action === 'function') action();
                return;
            }
            if (state.showing) return;
            state.showing = true;
            Swal.fire({
                icon: 'warning',
                title: 'Leave this exam?',
                text: 'Any unanswered questions may be lost if you exit now.',
                showCancelButton: true,
                confirmButtonText: 'Leave Exam',
                cancelButtonText: 'Stay Here',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'btn btn-danger me-2',
                    cancelButton: 'btn btn-secondary'
                }
            }).then((res) => {
                state.showing = false;
                if (res.isConfirmed) {
                    state.released = true;
                    cleanup();
                    try {
                        sessionStorage.removeItem('examActive');
                        sessionStorage.removeItem('examViolations');
                    } catch (_) {}
                    try {
                        document.body.classList.remove('exam-active-no-select');
                    } catch (_) {}
                    if (typeof action === 'function') action();
                }
            });
        };

        const linkHandler = (e) => {
            if (!active() || state.released) return;
            const link = e.target.closest('a[href]');
            if (!link) return;
            const href = link.getAttribute('href') || '';
            if (
                !href ||
                href.startsWith('#') ||
                link.target === '_blank' ||
                link.dataset.ignoreExamGuard === 'true'
            )
                return;
            e.preventDefault();
            confirmExit(() => {
                window.location.href = link.href;
            });
        };

        const popHandler = (event) => {
            if (state.released || !active()) {
                cleanup();
                history.back();
                return;
            }
            history.pushState({ examGuard: true, ts: Date.now() }, document.title, location.href);
            confirmExit(() => {
                cleanup();
                history.back();
            });
        };

        function cleanup() {
            document.removeEventListener('click', linkHandler, true);
            window.removeEventListener('popstate', popHandler);
        }

        history.pushState({ examGuard: true, ts: Date.now() }, document.title, location.href);
        document.addEventListener('click', linkHandler, true);
        window.addEventListener('popstate', popHandler);

        window.__examReleaseExitGuard = function () {
            state.released = true;
            cleanup();
        };
        window.__examExitConfirm = confirmExit;
    }

    // Network guard: show warnings on offline/online
    function installNetworkGuard() {
        function show(msg, icon) {
            if (window.Swal && Swal.fire) {
                Swal.fire({
                    icon: icon || 'warning',
                    title: msg,
                    timer: 1500,
                    showConfirmButton: false
                });
            } else {
                console.warn(msg);
            }
        }
        window.addEventListener('offline', () => {
            if (!active()) return;
            try {
                postExamEvent('offline');
            } catch (_) {}
            show('You are offline. Please check your connection.', 'warning');
        });
        window.addEventListener('online', () => {
            if (!active()) return;
            try {
                postExamEvent('online');
            } catch (_) {}
            show('Back online. Resuming sync.', 'success');
        });
    }

    // Bootstrap
    function init() {
        installFullscreenGuard();
        installWebcam();
        installExamKeyBlocker();
        installInteractionGuards();
        installVisibilityGuard();
        installExitModalGuard();
        installNetworkGuard();

        // If on the take exam page, mark session active so guards apply consistently
        if (typeof window.__EXAM_ID__ !== 'undefined' && window.__EXAM_ID__) {
            try {
                sessionStorage.setItem('examActive', '1');
            } catch (_) {}
            try {
                document.body.classList.add('exam-active-no-select');
            } catch (_) {}
            // Do not force fullscreen automatically here to avoid user shock; the guard will prompt if exited.
            try {
                sessionStorage.setItem('examId', String(window.__EXAM_ID__));
            } catch (_) {}
            // Initialize badge with 0 so it's visible under the progress bar immediately
            try {
                const el =
                    document.getElementById('exam-violations-badge') ||
                    (function () {
                        const x = document.createElement('span');
                        return x;
                    })();
            } catch (_) {}
            try {
                const _b = (function () {
                    const id = 'exam-violations-badge';
                    return (
                        document.getElementById(id) ||
                        (function () {
                            const e = document.createElement('div');
                            e.id = id;
                            return e;
                        })()
                    );
                })();
            } catch (_) {}
            try {
                const ensure = (function () {
                    const badgeId = 'exam-violations-badge';
                    let el = document.getElementById(badgeId);
                    if (!el) {
                        const progressBody = document.querySelector('.progress-panel .card-body');
                        el = document.createElement('div');
                        el.id = badgeId;
                        el.style.padding = '4px 8px';
                        el.style.borderRadius = '999px';
                        el.style.background = '#14532d';
                        el.style.color = '#fff';
                        el.style.fontSize = '12px';
                        el.style.boxShadow = '0 2px 6px rgba(0,0,0,0.2)';
                        el.setAttribute('role', 'status');
                        if (progressBody) {
                            const bar = progressBody.querySelector('.progress');
                            if (bar && bar.parentNode) {
                                const holder = document.createElement('div');
                                holder.style.textAlign = 'right';
                                holder.style.marginTop = '6px';
                                holder.appendChild(el);
                                bar.parentNode.insertBefore(holder, bar.nextSibling);
                            } else {
                                const parent = progressBody;
                                const prevPos = window.getComputedStyle(parent).position;
                                if (prevPos === 'static') parent.style.position = 'relative';
                                el.style.position = 'absolute';
                                el.style.top = '6px';
                                el.style.right = '10px';
                                parent.appendChild(el);
                            }
                        } else {
                            el.style.position = 'fixed';
                            el.style.top = '12px';
                            el.style.right = '12px';
                            el.style.zIndex = '2147483647';
                            document.body.appendChild(el);
                        }
                    }
                    return document.getElementById(badgeId);
                })();
                ensure.textContent = 'Violations: 0';
            } catch (_) {}
        }
    }

    window.refreshExamPolicy = async function() {
        const policy = readPolicy();
        if (policy.requireWebcam && !_mediaStream) {
            await installWebcam();
        }
    };

    // Defer init to next tick to ensure DOM is ready
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
