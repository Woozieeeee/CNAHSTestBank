// Enhanced Error Logging and Debugging
const DEBUG_MODE = true; // Set to false in production
const debugLog = (category, message, data = null) => {
    if (!DEBUG_MODE) return;
    const timestamp = new Date().toISOString();
    const logStyle = 'color: #10b981; font-weight: bold;';
    console.log(`%c[EXAMS-${category}] ${timestamp}`, logStyle, message, data || '');
};

const errorLog = (category, message, error = null) => {
    const timestamp = new Date().toISOString();
    const errorStyle = 'color: #ef4444; font-weight: bold;';
    console.error(`%c[EXAMS-ERROR-${category}] ${timestamp}`, errorStyle, message);
    if (error) {
        console.error('Error details:', error);
        if (error.stack) console.error('Stack trace:', error.stack);
    }
};

document.addEventListener('DOMContentLoaded', function () {
    debugLog('INIT', 'Exams page initializing...');
    // Ensure exam guards only run on the actual take_exam page
    try {
        sessionStorage.removeItem('examActive');
        sessionStorage.removeItem('examViolations');
        document.body.classList.remove('exam-active-no-select');
    } catch (_) {}

    const tabs = document.querySelectorAll('.tab');
    const tabContents = document.querySelectorAll('.tab-content');
    const loaded = {
        available: false,
        upcoming: false,
        missed: false,
        completed: false,
        results: false
    };

    debugLog('INIT', 'Found tabs:', tabs.length);
    debugLog('INIT', 'Found tab contents:', tabContents.length);
    // Toolbar elements (Available tab)
    const searchInput = document.getElementById('searchInput');
    const filterType = document.getElementById('filterType');
    const sortSelect = document.getElementById('sortSelect');
    const countHint = document.getElementById('availableCountHint');
    const viewGridBtn = document.getElementById('viewGridBtn');
    const viewListBtn = document.getElementById('viewListBtn');
    const fltStatusOpen = document.getElementById('fltStatusOpen');
    const fltStatusUpcoming = document.getElementById('fltStatusUpcoming');
    const fltStatusClosed = document.getElementById('fltStatusClosed');
    const applyFiltersBtn = document.getElementById('applyFiltersBtn');
    const perPageSelect = document.getElementById('perPageSelect');
    const firstPageBtn = document.getElementById('firstPageBtn');
    const prevPageBtn = document.getElementById('prevPageBtn');
    const nextPageBtn = document.getElementById('nextPageBtn');
    const lastPageBtn = document.getElementById('lastPageBtn');
    const pageRangeLabel = document.getElementById('pageRangeLabel');
    // Upcoming tab pagination elements
    const upcomingPerPageSelect = document.getElementById('upcomingPerPageSelect');
    const upcomingFirstPageBtn = document.getElementById('upcomingFirstPageBtn');
    const upcomingPrevPageBtn = document.getElementById('upcomingPrevPageBtn');
    const upcomingNextPageBtn = document.getElementById('upcomingNextPageBtn');
    const upcomingLastPageBtn = document.getElementById('upcomingLastPageBtn');
    const upcomingPageRangeLabel = document.getElementById('upcomingPageRangeLabel');
    // Missed tab pagination elements
    const missedPerPageSelect = document.getElementById('missedPerPageSelect');
    const missedFirstPageBtn = document.getElementById('missedFirstPageBtn');
    const missedPrevPageBtn = document.getElementById('missedPrevPageBtn');
    const missedNextPageBtn = document.getElementById('missedNextPageBtn');
    const missedLastPageBtn = document.getElementById('missedLastPageBtn');
    const missedPageRangeLabel = document.getElementById('missedPageRangeLabel');
    // Completed tab pagination elements
    const completedPerPageSelect = document.getElementById('completedPerPageSelect');
    const completedFirstPageBtn = document.getElementById('completedFirstPageBtn');
    const completedPrevPageBtn = document.getElementById('completedPrevPageBtn');
    const completedNextPageBtn = document.getElementById('completedNextPageBtn');
    const completedLastPageBtn = document.getElementById('completedLastPageBtn');
    const completedPageRangeLabel = document.getElementById('completedPageRangeLabel');
    // Completed tab filter buttons
    const btnCompletedAll = document.getElementById('btnCompletedAll');
    const btnCompletedCurrent = document.getElementById('btnCompletedCurrent');
    const btnCompletedLast = document.getElementById('btnCompletedLast');
    const btnCompletedHidden = document.getElementById('btnCompletedHidden');
    // Local state for Available items
    // Remember user-selected per-page across refreshes
    const storedPerPage = parseInt(localStorage.getItem('examsPerPage') || '9', 10);
    let storedUpcomingPerPage = parseInt(
        localStorage.getItem('upcomingPerPage') || '10',
        10
    );
    if (![10, 20, 30, 50].includes(storedUpcomingPerPage)) storedUpcomingPerPage = 10;

    const storedMissedPerPage = parseInt(
        localStorage.getItem('missedPerPage') || String(storedPerPage),
        10
    );
    const storedCompletedPerPage = parseInt(
        localStorage.getItem('completedPerPage') || String(storedPerPage),
        10
    );

    const state = {
        availableAll: [],
        upcomingAll: [],
        missedAll: [],
        availableFiltered: [],
        viewMode: 'grid', // 'grid' | 'list'
        status: { open: true, upcoming: true, closed: true },
        type: 'all',
        difficulty: '', // '', 'easy', 'medium', 'hard', 'expert' (empty = All Levels)
        pagination: { page: 1, perPage: storedPerPage, total: 0 },
        upcomingPagination: { page: 1, perPage: storedUpcomingPerPage, total: 0 },
        upcomingFiltered: [],
        missedPagination: { page: 1, perPage: storedMissedPerPage, total: 0 },
        missedFiltered: [],
        completedPagination: { page: 1, perPage: storedCompletedPerPage, total: 0 },
        completedFiltered: [],
        // Completed tab
        completedAll: [],
        completedFilter: 'all', // 'all' | 'current' | 'last' | 'hidden'
        completedHiddenAll: [],
        // Results tab
        resultsAll: [],
        // Progression data
        progressionOverview: null,
        lockedExams: [],
        policies: {},
        filterFacultyId: undefined,
        selectedInstructorName: '',
        cardsMode: false
    };

    // Polling lock to prevent overlapping requests
    const fetchingState = {
        available: false,
        upcoming: false,
        missed: false,
        completed: false,
        results: false
    };

    // --- Move toolbar row across tabs for reuse ---
    const toolbarRow = document.querySelector('.exams-toolbar');

    function moveToolbarTo(tabId) {
        if (!toolbarRow) return;
        const targetTab = document.getElementById(`${tabId}-tab`);
        if (!targetTab) return;
        // Insert toolbar as first child after header inside tab container
        const firstRow = targetTab.querySelector('.row.mb-4, .row.align-items-center');
        if (firstRow) {
            targetTab.insertBefore(toolbarRow, firstRow);
        } else {
            targetTab.prepend(toolbarRow);
        }
        // Show or hide list/grid toggle only for Available
        const viewToggle = toolbarRow.querySelector('#viewGridBtn')?.closest('.btn-group');
        if (viewToggle) {
            viewToggle.classList.toggle('d-none', tabId !== 'available');
        }
    }

    function arraysEqual(a, b) {
        if (a === b) return true;
        if (a == null || b == null) return false;
        if (a.length !== b.length) return false;
        return JSON.stringify(a) === JSON.stringify(b);
    }

    function formatSectionLabel(name = '', code = '') {
        const safeName = (name || '').trim();
        const safeCode = (code || '').trim();
        if (safeName && safeCode) return `${safeName} (${safeCode})`;
        return safeName || safeCode || '';
    }

    function getSectionBadge(item) {
        if (!item) return '';
        const label = formatSectionLabel(item.section_name, item.section_code);
        if (!label) return '';
        return `<span class="badge exam-section-badge" title="Section"><i class="fas fa-layer-group me-1"></i>${label}</span>`;
    }

    function getFacultyChip(item) {
        const faculty = (item && item.faculty_name ? item.faculty_name : '').trim();
        if (!faculty) return '';
        return `<span class="exam-faculty-chip"><i class="fas fa-chalkboard-teacher me-1"></i>${faculty}</span>`;
    }

    function buildMetaRow(item) {
        const section = getSectionBadge(item);
        const faculty = getFacultyChip(item);

        let modeBadge = '';
        if (item.mode === 'sync_room') {
            modeBadge = `<span class="badge bg-purple text-white" title="Synchronous Exam" style="background-color: #6f42c1;"><i class="fas fa-users me-1"></i>Sync</span>`;
        } else if (item.mode === 'async') {
            modeBadge = `<span class="badge bg-light text-secondary border" title="Asynchronous Exam"><i class="fas fa-user-clock me-1"></i>Async</span>`;
        }

        if (!section && !faculty && !modeBadge) return '';
        return `<div class="mt-1 d-flex flex-wrap gap-1 meta-inline">${modeBadge}${section}${faculty}</div>`;
    }

    // Restore Completed filter from previous session if any
    try {
        const storedCompletedFilter = localStorage.getItem('completedFilter');
        if (storedCompletedFilter) state.completedFilter = storedCompletedFilter;
    } catch (_) {}

    // Load progression data on page load
    loadProgressionData();
    // loadStudentSectionsForExams(); // Disabled section selection cards
    // hideOriginalExamsContent(); // Disabled to show content directly
    activateTab('available'); // Load default tab immediately

    // Render classroom-style instructor tiles like Resources
    // Short helper for chips: show exact end time
    const formatEndsOn = (toIso) => {
        if (!toIso) return '';
        const d = new Date(toIso);
        return d.toLocaleString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit'
        });
    };

    // --- Assign IDs to legacy table cards for upcoming & missed (for view toggle) ---
    document.querySelector('#upcoming-tab .card')?.setAttribute('id', 'upcomingTableCard');
    document.querySelector('#missed-tab .card')?.setAttribute('id', 'missedTableCard');

    // --- Fullscreen helpers ---
    function isInFullscreen() {
        return !!(
            document.fullscreenElement ||
            document.webkitFullscreenElement ||
            document.msFullscreenElement
        );
    }

    // Helper to set the Completed filter buttons' active state
    function applyCompletedFilterButtons() {
        const mapping = {
            all: btnCompletedAll,
            current: btnCompletedCurrent,
            last: btnCompletedLast,
            hidden: btnCompletedHidden
        };
        setCompletedActive(mapping[state.completedFilter] || btnCompletedCurrent);
    }

    // Activate a tab by id, update UI, load/render data, and persist selection
    function activateTab(tabId) {
        // Persist selection
        try {
            localStorage.setItem('examsActiveTab', tabId);
        } catch (_) {}

        // Switch active tab class
        tabs.forEach((t) => t.classList.remove('active'));
        const currentTabBtn = Array.from(tabs).find((t) => t.getAttribute('data-tab') === tabId);
        if (currentTabBtn) currentTabBtn.classList.add('active');

        // Show corresponding content
        tabContents.forEach((content) => content.classList.add('d-none'));
        const contentEl = document.getElementById(`${tabId}-tab`);
        if (contentEl) contentEl.classList.remove('d-none');
        moveToolbarTo(tabId);

        // Load or render
        if (!loaded[tabId]) {
            loadExams(tabId);
        } else {
            if (tabId === 'available') applyAvailableFilters();
            else if (tabId === 'upcoming') renderFilteredUpcoming();
            else if (tabId === 'missed') renderFilteredMissed();
            else if (tabId === 'completed') applyCompletedFilterAndRender();
            else if (tabId === 'results') renderResults();
        }

        // Tab-specific post actions
        if (tabId === 'completed') {
            applyCompletedFilterButtons();
            initializePerformanceChart();
        } else if (tabId === 'results') {
            // Update performance summary when results tab is activated
            if (loaded.results) {
                updatePerformanceSummary();
            }
        }
    }
    // Expose for any legacy callers
    try {
        window.__examsActivateTab = activateTab;
    } catch (_) {}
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
    function installFullscreenGuard() {
        document.addEventListener('fullscreenchange', async () => {
            try {
                if (sessionStorage.getItem('examActive') !== '1') return;
            } catch (_) {
                return;
            }
            if (!isInFullscreen()) {
                showFsWarning();
                // Attempt to re-enter
                await requestFullscreen(document.documentElement);
                try {
                    postExamEvent('fullscreen_exit');
                } catch (_) {}
            }
        });
    }
    installFullscreenGuard();

    // --- Wrapper to mark exam active, enter fullscreen, and delegate to startExam ---
    // Find and cache policy for this examId from any rendered card marker
    function resolvePolicyForExam(examId) {
        const defaultPolicy = {
            requireFullscreen: true,
            maxViolations: 3,
            allowCopy: false,
            autoSubmitOnExit: false,
            requireWebcam: false
        };

        // Check state cache first
        if (state.policies && state.policies[examId]) {
            return Object.assign({}, defaultPolicy, state.policies[examId]);
        }

        try {
            const nodes = document.querySelectorAll('[data-policy]');
            for (const n of nodes) {
                // Attempt to locate nearest exam card and read its id text content in DOM around it
                // If not reliable, just read the policy and use as default
                const raw = n.getAttribute('data-policy');
                const p = JSON.parse(raw.replace(/&apos;/g, "'"));
                if (p && typeof p === 'object')
                    return Object.assign({}, defaultPolicy, {
                        requireFullscreen: p.requireFullscreen !== false,
                        maxViolations: Number.isFinite(p.maxViolations) ? p.maxViolations : 3,
                        allowCopy: !!p.allowCopy,
                        autoSubmitOnExit: !!p.autoSubmitOnExit,
                        requireWebcam: !!p.requireWebcam
                    });
            }
        } catch (_) {
            /* ignore */
        }
        return defaultPolicy;
    }

    // Minimal event post with throttle per-type
    const __violationLastSent = {};
    async function postExamEvent(type, meta) {
        try {
            const now = Date.now();
            if (__violationLastSent[type] && now - __violationLastSent[type] < 3000) return; // throttle 3s
            __violationLastSent[type] = now;
            const body = {
                type,
                meta: meta || {},
                exam_id: sessionStorage.getItem('examId') || null,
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

    window.beginExam = async function (eid, fid) {
        // Only stash metadata; the take_exam page will mark examActive when it loads
        try {
            sessionStorage.removeItem('examActive');
        } catch (_) {}
        try {
            document.body.classList.remove('exam-active-no-select');
        } catch (_) {}
        try {
            sessionStorage.setItem('examId', String(eid || ''));
        } catch (_) {}

        const policy = resolvePolicyForExam(eid);
        // Cache policy for runtime checks (used after navigation)
        try {
            sessionStorage.setItem('examPolicy', JSON.stringify(policy));
        } catch (_) {}

        // Webcam check
        if (policy.requireWebcam) {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: true,
                    audio: false
                });
                // Stop stream immediately, we just wanted to check permission/availability
                stream.getTracks().forEach((track) => track.stop());
            } catch (err) {
                const msg = 'This exam requires a webcam. Please allow camera access to continue.';
                if (window.Swal && Swal.fire) {
                    await Swal.fire({
                        icon: 'error',
                        title: 'Webcam Required',
                        text: msg,
                        confirmButtonText: 'OK'
                    });
                }
                return; // Abort start
            }
        }

        // Enter fullscreen first
        await requestFullscreen(document.documentElement);
        try {
            if (typeof startExam === 'function') {
                startExam(eid, fid);
            } else {
                window.location.href = `/NewFolder/student/take_exam.php?exam_id=${encodeURIComponent(eid)}`;
            }
        } catch (e) {
            console.error('beginExam failed', e);
        }
    };

    // --- Block common keyboard shortcuts during active exams ---
    (function installExamKeyBlocker() {
        const shouldBlock = () => {
            try {
                return sessionStorage.getItem('examActive') === '1';
            } catch (_) {
                return false;
            }
        };
        document.addEventListener(
            'keydown',
            (e) => {
                if (!shouldBlock()) return;
                const k = (e.key || '').toLowerCase();
                const ctrl = e.ctrlKey || e.metaKey; // block Cmd on mac too
                const shift = e.shiftKey;
                // Block devtools, refresh, print, save, copy/paste, new tab/window, find, view source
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
                // Block Back/Forward navigation keys if available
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
                // Prevent Escape from exiting fullscreen during exam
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
    })();

    // --- Interaction guards: context menu, selection, drag/drop, clipboard ---
    (function installInteractionGuards() {
        // Inject CSS to disable selection globally while class is present
        const cssId = 'exam-no-select-style';
        if (!document.getElementById(cssId)) {
            const st = document.createElement('style');
            st.id = cssId;
            st.textContent = `
            body.exam-active-no-select {
                -webkit-user-select: none; user-select: none;
            }
            body.exam-active-no-select input,
            body.exam-active-no-select textarea,
            body.exam-active-no-select [contenteditable="true"] {
                -webkit-user-select: text; user-select: text;
            }`;
            document.head.appendChild(st);
        }

        const isEditable = (el) => {
            if (!el) return false;
            const tag = (el.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea') return true;
            if (el.isContentEditable) return true;
            return false;
        };
        const active = () => {
            try {
                return sessionStorage.getItem('examActive') === '1';
            } catch (_) {
                return false;
            }
        };
        const allowCopyPolicy = () => {
            try {
                const p = JSON.parse(sessionStorage.getItem('examPolicy') || '{}');
                return !!p.allowCopy;
            } catch (_) {
                return false;
            }
        };

        // Context menu
        document.addEventListener(
            'contextmenu',
            (e) => {
                if (!active()) return;
                if (isEditable(e.target)) return; // allow inside inputs/editors
                e.preventDefault();
                e.stopPropagation();
            },
            true
        );

        // Selection and drag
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

        // Clipboard (copy/cut/paste) outside inputs
        ['copy', 'cut', 'paste'].forEach((type) => {
            document.addEventListener(
                type,
                (e) => {
                    if (!active()) return;
                    if (isEditable(e.target)) return;
                    if (
                        allowCopyPolicy() &&
                        (type === 'copy' || type === 'paste' || type === 'cut')
                    )
                        return;
                    e.preventDefault();
                    e.stopPropagation();
                },
                true
            );
        });
    })();

    // --- Visibility/Focus violation guard (Alt+Tab/tab-switch detection) ---
    (function installVisibilityGuard() {
        const getState = () => {
            try {
                return JSON.parse(sessionStorage.getItem('examViolations') || '{}');
            } catch (_) {
                return {};
            }
        };
        const setState = (s) => {
            try {
                sessionStorage.setItem('examViolations', JSON.stringify(s));
            } catch (_) {}
        };
        const ensure = () => {
            const s = getState();
            if (!s.count) s.count = 0;
            if (!s.lastTs) s.lastTs = Date.now();
            setState(s);
            return s;
        };
        const badgeId = 'exam-violations-badge';
        const ensureBadge = () => {
            let el = document.getElementById(badgeId);
            if (!el) {
                el = document.createElement('div');
                el.id = badgeId;
                el.style.position = 'fixed';
                el.style.top = '12px';
                el.style.right = '12px';
                el.style.zIndex = '2147483647';
                el.style.padding = '6px 10px';
                el.style.borderRadius = '999px';
                el.style.background = '#14532d';
                el.style.color = '#fff';
                el.style.fontSize = '12px';
                el.style.boxShadow = '0 2px 6px rgba(0,0,0,0.2)';
                el.setAttribute('role', 'status');
                document.body.appendChild(el);
            }
            return el;
        };
        const warn = (count) => {
            const msg = `Do not switch tabs or minimize the window during the exam. (Violation ${count})`;
            if (window.Swal && Swal.fire) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Stay on this page',
                    text: msg,
                    timer: 2000,
                    showConfirmButton: false
                });
            } else {
                console.warn(msg);
            }
            const el = ensureBadge();
            el.textContent = `Violations: ${count}`;
        };
        const readPolicyMax = () => {
            try {
                // Try to find the first policy marker rendered on the page
                const marker = document.querySelector('.exam-card [data-policy]');
                if (marker) {
                    const data = JSON.parse(
                        marker.getAttribute('data-policy').replace(/&apos;/g, "'")
                    );
                    if (Number.isFinite(data.maxViolations)) return data.maxViolations;
                }
            } catch (_) {}
            return 3;
        };
        const threshold = readPolicyMax();
        const terminateAfter = 2; // Terminate after 2 focus losses as requested

        function terminateExam() {
            try {
                sessionStorage.removeItem('examActive');
            } catch (_) {}
            try {
                sessionStorage.removeItem('examViolations');
            } catch (_) {}
            try {
                postExamEvent('terminated_focus_loss');
            } catch (_) {}
            const doRedirect = () => {
                try {
                    window.location.href = '/NewFolder/student/frontend/views/exams.php';
                } catch (_) {}
            };
            if (window.Swal && Swal.fire) {
                Swal.fire({
                    icon: 'error',
                    title: 'Exam terminated',
                    text: 'The window lost focus twice. Click OK to return to the Exams page.',
                    confirmButtonText: 'OK',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then(() => {
                    doRedirect();
                });
            } else {
                // Fallback if Swal not loaded
                doRedirect();
            }
        }

        function handleViolation() {
            try {
                if (sessionStorage.getItem('examActive') !== '1') return;
            } catch (_) {
                return;
            }
            const s = ensure();
            s.count += 1;
            s.lastTs = Date.now();
            setState(s);

            // Report violation to backend immediately
            try {
                postExamEvent('violation', { count: s.count, type: 'focus_loss' });
            } catch (_) {}

            warn(s.count);
            if (s.count >= terminateAfter) {
                terminateExam();
                return;
            }
            if (s.count >= threshold) {
                // Optional: escalate (lock UI or prompt instructor). For now, just strong warning.
                if (window.Swal && Swal.fire) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Multiple violations detected',
                        text: 'Further tab switches may result in exam termination.',
                        timer: 2500,
                        showConfirmButton: false
                    });
                }
            }
        }

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) handleViolation();
        });
        window.addEventListener('blur', handleViolation);
        // Note: focus is not a violation; can optionally clear UI or timers here
    })();

    // SweetAlert exit guard supersedes beforeunload prompts; no native handler needed here.

    // Utility Functions
    const minutesToText = (m) => {
        if (m == null || isNaN(m)) return '-';
        return `${m} minutes`;
    };

    window.examDetails = function (serialized) {
        try {
            const data = JSON.parse(decodeURIComponent(serialized));
            const fields = [
                { label: 'Duration', value: minutesToText(data.duration) },
                { label: 'Questions', value: data.qcount },
                {
                    label: 'Availability',
                    value: formatDateRange(data.availableFrom, data.availableUntil)
                },
                { label: 'Type', value: data.isAdaptive ? 'Adaptive' : 'Standard' },
                data.faculty ? { label: 'Uploaded by', value: data.faculty } : null
            ];
            const detailsHtml = fields
                .filter(Boolean)
                .map(
                    (r) => `
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-body-secondary">${r.label}</span>
                    <span class="fw-semibold text-body">${r.value}</span>
                </div>
            `
                )
                .join('');

            const buttonsHtml = `
                <div class="d-flex flex-column flex-md-row gap-2 mt-4">
                    ${data.isOpen ? `<button type="button" class="btn btn-success w-100" id="detailStartExam"><i class="fas fa-play me-1"></i>Start Exam</button>` : ''}
                    <button type="button" class="btn btn-outline-secondary w-100" id="detailCloseModal">Close</button>
                </div>`;

            Swal.fire({
                title: data.name,
                html: `<div class="text-start">${detailsHtml}${buttonsHtml}</div>`,
                showConfirmButton: false,
                allowOutsideClick: true,
                customClass: {
                    popup: 'exam-detail-modal'
                }
            }).then(() => {});

            const popup = Swal.getPopup();
            popup?.querySelector('#detailStartExam')?.addEventListener('click', () => {
                if (data.isOpen) {
                    beginExam(data.examId);
                }
            });
            popup
                ?.querySelector('#detailCloseModal')
                ?.addEventListener('click', () => Swal.close());
        } catch (e) {
            console.error('examDetails failed', e);
        }
    };

    // Initialize Bootstrap tooltips safely
    function initTooltips() {
        try {
            if (window.bootstrap && bootstrap.Tooltip) {
                const triggers = document.querySelectorAll('[data-bs-toggle="tooltip"]');
                triggers.forEach((el) => new bootstrap.Tooltip(el));
            }
        } catch (e) {
            console.debug('Tooltip init skipped:', e);
        }
    }
    const formatDT = (iso) => {
        if (!iso) return 'No deadline';
        return new Date(iso).toLocaleString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    };

    const setBodyMessage = (tbodyId, colspan, message) => {
        const el = document.getElementById(tbodyId);
        if (el)
            el.innerHTML = `<tr><td colspan="${colspan}" class="text-center py-4">${message}</td></tr>`;
    };
    const setCardsMessage = (containerId, message, type = 'info') => {
        const el = document.getElementById(containerId);
        if (!el) return;
        el.innerHTML = `<div class="col-12"><div class="alert alert-${type} d-flex align-items-center" role="alert"><i class="fas fa-info-circle me-2"></i><div>${message}</div></div></div>`;
    };
    const renderSkeletonCards = (containerId, count = 3) => {
        const el = document.getElementById(containerId);
        if (!el) return;
        const sk = Array.from({ length: count })
            .map(
                () => `
          <div class="col-12 col-md-6 col-xl-4">
            <div class="exam-card skeleton">
              <div class="exam-card__header"></div>
              <div class="exam-card__body">
                <div class="sk-line w-75 mb-3"></div>
                <div class="d-flex gap-2 mb-3">
                  <div class="sk-chip"></div>
                  <div class="sk-chip"></div>
                  <div class="sk-chip"></div>
                </div>
                <div class="sk-line w-50 mb-3"></div>
                <div class="d-flex gap-2">
                  <div class="sk-btn"></div>
                  <div class="sk-btn sk-btn--outline"></div>
                </div>
              </div>
            </div>
          </div>`
            )
            .join('');
        el.innerHTML = sk;
    };
    const formatDateRange = (fromIso, toIso) => {
        const dateOpts = { year: 'numeric', month: 'short', day: 'numeric' };
        const timeOpts = { hour: 'numeric', minute: '2-digit' };
        const a = fromIso ? new Date(fromIso) : null;
        const b = toIso ? new Date(toIso) : null;

        if (a && b) {
            const aDate = a.toLocaleDateString('en-US', dateOpts);
            const bDate = b.toLocaleDateString('en-US', dateOpts);
            const aTime = a.toLocaleTimeString('en-US', timeOpts);
            const bTime = b.toLocaleTimeString('en-US', timeOpts);
            if (aDate === bDate) {
                return `${aDate}<br><small class="text-muted">${aTime} to ${bTime}</small>`;
            }
            return `${a.toLocaleString('en-US', { ...dateOpts, ...timeOpts })} – ${b.toLocaleString('en-US', { ...dateOpts, ...timeOpts })}`;
        }
        if (a) return `From ${a.toLocaleString('en-US', { ...dateOpts, ...timeOpts })}`;
        if (b) return `Until ${b.toLocaleString('en-US', { ...dateOpts, ...timeOpts })}`;
        return '-';
    };

    // Plain-text version for tooltips (no HTML like <br>)
    const formatDateRangePlain = (fromIso, toIso) => {
        const dateOpts = { year: 'numeric', month: 'short', day: 'numeric' };
        const timeOpts = { hour: 'numeric', minute: '2-digit' };
        const a = fromIso ? new Date(fromIso) : null;
        const b = toIso ? new Date(toIso) : null;
        if (a && b) {
            const aDate = a.toLocaleDateString('en-US', dateOpts);
            const bDate = b.toLocaleDateString('en-US', dateOpts);
            const aTime = a.toLocaleTimeString('en-US', timeOpts);
            const bTime = b.toLocaleTimeString('en-US', timeOpts);
            if (aDate === bDate) {
                return `${aDate} ${aTime} to ${bTime}`;
            }
            return `${a.toLocaleString('en-US', { ...dateOpts, ...timeOpts })} – ${b.toLocaleString('en-US', { ...dateOpts, ...timeOpts })}`;
        }
        if (a) return `From ${a.toLocaleString('en-US', { ...dateOpts, ...timeOpts })}`;
        if (b) return `Until ${b.toLocaleString('en-US', { ...dateOpts, ...timeOpts })}`;
        return '-';
    };

    // --- Shared Card Renderer - Match Missed Card look & layout ---
    function buildExamCardHTML(item) {
        const name = item.name || item.title || 'Untitled Exam';
        const course = item.course || 'General';
        const availableFrom = item.available_from || item.start_time || null;
        const availableUntil = item.available_until || item.end_time || null;
        const duration = item.duration_minutes;
        const qcount = item.questions_count == null ? '-' : item.questions_count;
        const statusText = item.status || 'Scheduled';
        const statusBadge = item.status_badge || 'primary';
        // Policy flags from backend
        const requireFullscreen = item.require_fullscreen !== false;
        const maxViolations = Number.isFinite(item.max_violations) ? item.max_violations : 3;
        const allowCopy = !!item.allow_copy;
        const autoSubmitOnExit = !!item.auto_submit_on_exit;
        const requireWebcam = !!item.require_webcam;
        const examId = item.exam_id || item.id || '';
        const flowId = item.flow_id || null;
        const isAdaptive = !!(item.flow_id || item.is_adaptive);

        const fromTs = Date.parse(availableFrom || '');
        const untilTs = Date.parse(availableUntil || '');
        const now = Date.now();
        const notYetOpen = !isNaN(fromTs) && now < fromTs;
        const closed = !isNaN(untilTs) && now > untilTs;
        const isOpen = !notYetOpen && !closed;

        const countdownId = `cd_${Math.random().toString(36).slice(2)}`;

        const tooltip = `Course: ${course}\nWindow: ${formatDateRangePlain(availableFrom, availableUntil)}\nDuration: ${minutesToText(duration)}\nQuestions: ${qcount}`;

        const metaRow = buildMetaRow(item);

        let headerClass = 'bg-success text-white';
        let headerBadgeClass = 'bg-white text-success';
        let statusTextHeader = statusText;
        let alertBox = '';

        if (notYetOpen) {
            headerClass = 'bg-info text-white';
            headerBadgeClass = 'bg-white text-info';
            statusTextHeader = 'Upcoming';
            alertBox = `<div class="alert alert-light border rounded-pill py-2 px-3 small mb-3" id="${countdownId}"><i class="fas fa-clock me-2"></i>Opens: ${formatDT(availableFrom)}</div>`;
        } else if (closed) {
            headerClass = 'bg-secondary text-white';
            headerBadgeClass = 'bg-white text-secondary';
            statusTextHeader = 'Closed';
            alertBox = `<div class="alert alert-light border rounded-pill py-2 px-3 small mb-3"><i class="fas fa-lock me-2"></i>Closed: ${formatDT(availableUntil)}</div>`;
        } else if (statusText === 'Missed') {
            headerClass = 'bg-danger text-white';
            headerBadgeClass = 'bg-white text-danger';
            statusTextHeader = 'Missed';
            alertBox = `<div class="alert alert-light border rounded-pill py-2 px-3 small mb-3"><i class="fas fa-exclamation-circle me-2"></i>Missed</div>`;
        } else {
            // Available
            alertBox = `<div class="alert alert-light border rounded-pill py-2 px-3 small mb-3"><i class="fas fa-hourglass-half me-2"></i>Ends: ${formatDT(availableUntil)}</div>`;
        }

        const detailsAction = `examDetails('${encodeURIComponent(
            JSON.stringify({
                name,
                course,
                duration,
                qcount,
                availableFrom,
                availableUntil,
                isOpen,
                notYetOpen,
                closed,
                examId,
                isAdaptive,
                flowId,
                faculty: item.faculty_name,
                requireWebcam: requireWebcam
            })
        )}')`;

        const startAction = isOpen ? `beginExam('${examId}'${flowId ? `, '${flowId}'` : ''})` : '';

        const html = `
        <div class="col-12 col-sm-6 col-lg-3 col-xl-3">
            <div class="exam-card shadow-sm position-relative" data-exam-id="${examId}" data-policy='{"requireFullscreen":${requireFullscreen},"maxViolations":${maxViolations},"allowCopy":${allowCopy},"autoSubmitOnExit":${autoSubmitOnExit},"requireWebcam":${requireWebcam}}' data-bs-toggle="tooltip" data-bs-placement="top" title="${tooltip.replace(/"/g, '&quot;')}">
                <div class="exam-card__header d-flex flex-row justify-content-between align-items-center ${headerClass}">
                    <div class="exam-card__title text-truncate" style="min-width: 0;" title="${name.replace(/\"/g, '&quot;')}">${name}</div>
                    ${statusTextHeader ? `<span class="badge ${headerBadgeClass} flex-shrink-0 ms-2">${statusTextHeader}</span>` : ''}
                </div>
                <div class="exam-card__body">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge rounded-pill bg-light text-body-secondary border" data-bs-toggle="tooltip" title="Course: ${course}"><i class="fas fa-book me-1"></i>${course}</span>
                        <span class="badge rounded-pill bg-light text-body-secondary border"><i class="fas fa-clock me-1"></i>${minutesToText(duration)}</span>
                        <span class="badge rounded-pill bg-light text-body-secondary border"><i class="fas fa-question-circle me-1"></i>${qcount} question${qcount === 1 ? '' : 's'}</span>
                        ${requireWebcam ? `<span class="badge rounded-pill bg-warning text-dark border" title="Webcam Required"><i class="fas fa-video me-1"></i>Cam</span>` : ''}
                    </div>
                    
                    <div class="text-body-secondary mb-1" data-bs-toggle="tooltip" title="Window"><i class="far fa-calendar-check me-2"></i>${formatDateRangePlain(availableFrom, availableUntil)}</div>
                    
                    ${metaRow ? `<div class="text-body-secondary small mb-2">${metaRow}</div>` : ''}

                    ${alertBox}

                    <div class="d-flex gap-2">
                         <button class="btn btn-outline-info w-100" onclick="${detailsAction}"><i class="fas fa-info-circle me-1"></i>Details</button>
                         ${isOpen ? `<button class="btn btn-success w-100" onclick="${startAction}"><i class="fas fa-play me-1"></i>Start</button>` : ''}
                    </div>
                </div>
            </div>
        </div>`;
        if (notYetOpen) {
            setTimeout(() => startCountdown(countdownId, fromTs), 0);
        }
        return html;
    }

    function renderCards(containerId, items) {
        const container = document.getElementById(containerId);
        if (!container) return;
        if (!items || !items.length) {
            return setCardsMessage(containerId, 'No exams to show.');
        }
        container.innerHTML = items.map(buildExamCardHTML).join('');
        initTooltips();
    }

    // Render Functions (existing countdownTimers remains below)
    const countdownTimers = new Map();
    let autoReloadTimer = null;

    function startCountdown(id, targetTs) {
        const el = document.getElementById(id);
        if (!el) return;
        function tick() {
            const now = Date.now();
            const diff = targetTs - now;
            if (diff <= 0) {
                el.innerHTML = `<i class="fas fa-bolt me-2"></i>Available Now`;
                clearInterval(handle);

                // Auto-refresh the current tab to enable the start button
                if (!autoReloadTimer) {
                    autoReloadTimer = setTimeout(() => {
                        const active = localStorage.getItem('examsActiveTab') || 'available';
                        // Mark as not loaded to force a fetch
                        if (loaded) loaded[active] = false;
                        if (typeof activateTab === 'function') activateTab(active);
                        autoReloadTimer = null;
                    }, 2000);
                }
                return;
            }
            const d = Math.floor(diff / 86400000);
            const h = Math.floor((diff % 86400000) / 3600000);
            const m = Math.floor((diff % 3600000) / 60000);
            const s = Math.floor((diff % 60000) / 1000);
            const parts = [];
            if (d) parts.push(`${d}d`);
            if (h) parts.push(`${h}h`);
            parts.push(`${m}m`, `${s}s`);
            el.innerHTML = `<i class="fas fa-clock me-2"></i>Opens in ${parts.join(' ')}`;
        }
        const handle = setInterval(tick, 1000);
        countdownTimers.set(id, handle);
        tick();
    }

    const renderAvailable = (items) => {
        const container = document.getElementById('availableCards');
        if (!container) return;
        if (!items || !items.length) {
            if (countHint) countHint.textContent = '';
            return setCardsMessage('availableCards', 'No available exams at the moment.');
        }
        const now = Date.now();
        container.innerHTML = items
            .map((item) => {
                const name = item.name || item.title || 'Untitled Exam';
                const course = item.course || 'General';
                const availableFrom = item.available_from || item.start_time || null;
                const availableUntil = item.available_until || item.end_time || null;
                const duration = item.duration_minutes;
                const qcount = item.questions_count == null ? '-' : item.questions_count;
                const statusText = item.status || 'Scheduled';
                const statusBadge = item.status_badge || 'primary';
                const statusLabel = `<span class="badge bg-${statusBadge}">${statusText}</span>`;

                // Enhanced faculty display for Google Classroom style
                const facultyName = item.assigned_faculty_name || item.faculty_name || '';
                const facultyId = item.assigned_faculty_id || item.faculty_id || '';
                const subjectName = item.assigned_subject_name || course || '';
                const subjectCode = item.assigned_subject_code || '';

                let facultyBadge = '';
                if (facultyName) {
                    const initials = facultyName
                        .split(' ')
                        .map((n) => n[0])
                        .join('')
                        .toUpperCase();
                    facultyBadge = `
                        <div class="faculty-badge" title="${facultyName} - ${subjectName}${subjectCode ? ` (${subjectCode})` : ''}">
                            <div class="faculty-avatar">${initials}</div>
                            <div class="faculty-info">
                                <div class="faculty-name">${facultyName}</div>
                                <div class="faculty-subject">${subjectName}${subjectCode ? ` (${subjectCode})` : ''}</div>
                            </div>
                        </div>
                    `;
                }
                const examId = item.exam_id || item.id || '';
                const flowId = item.flow_id || null;
                const isAdaptive = !!(item.flow_id || item.is_adaptive);

                const fromTs = Date.parse(availableFrom || '');
                const untilTs = Date.parse(availableUntil || '');
                const notYetOpen = !isNaN(fromTs) && now < fromTs;
                const closed = !isNaN(untilTs) && now > untilTs;
                const isOpen = !notYetOpen && !closed;

                const countdownId = `cd_${Math.random().toString(36).slice(2)}`;
                const availabilityChip = notYetOpen
                    ? `<div class="alert alert-warning rounded-pill py-2 px-3 small mb-0" id="${countdownId}" data-end="${availableUntil}"></div>`
                    : closed
                      ? `<div class="alert alert-secondary rounded-pill py-2 px-3 small mb-0"><i class="fas fa-lock me-2"></i>Closed</div>`
                      : `<div class="alert alert-success rounded-pill py-2 px-3 small mb-0"><i class="fas fa-hourglass-half me-2"></i>Ends ${formatEndsOn(availableUntil)}</div>`;

                const startBtnClass = isOpen ? 'btn btn-success' : 'btn btn-secondary';
                const startBtnAttrs = isOpen
                    ? `onclick="startExam('${examId}'${flowId ? `, '${flowId}'` : ''})" aria-label="Start ${name}" data-bs-toggle="tooltip" title="Begin the exam in this window"`
                    : 'disabled aria-disabled="true"';

                const tooltip = `• Course: ${course}\n• Date: ${formatDateRangePlain(availableFrom, availableUntil)}\n• Duration: ${minutesToText(duration)}\n• Questions: ${qcount}\n• Exam ID: ${examId}`;
                return (
                    `
            <div class="col-12 col-md-6 col-xl-4 col-xxl-3 mb-4">
              <div class="exam-card" data-bs-toggle="tooltip" data-bs-placement="top" title="${tooltip.replace(/"/g, '&quot;')}">
                <div class="exam-card__header d-flex flex-column justify-content-between">
                    <div class="exam-card__menu">
                        <i class="fas fa-ellipsis-v"></i>
                    </div>
                    <div class="exam-card__title-group">
                        <div class="exam-card__title" onclick="examDetails('${encodeURIComponent(JSON.stringify({ name, course, duration, qcount, availableFrom, availableUntil, isOpen, notYetOpen, closed, examId, isAdaptive, flowId }))}')">${name}</div>
                        <div class="exam-card__subtitle">${course}</div>
                    </div>
                    ${facultyBadge}
                </div>
                <div class="exam-card__body">
                    <div class="exam-card__info-row">
                        <span class="exam-card__info-label">Status:</span>
                        <span>${statusLabel}</span>
                    </div>
                    <div class="exam-card__info-row">
                        <span class="exam-card__info-label">Duration:</span>
                        <span>${minutesToText(duration)}</span>
                    </div>
                    <div class="exam-card__info-row">
                        <span class="exam-card__info-label">Questions:</span>
                        <span>${qcount}</span>
                    </div>
                    ${availableUntil ? `<div class="exam-card__info-row mt-2"><span class="exam-card__info-label text-danger">Due:</span><span class="text-danger">${formatEndsOn(availableUntil)}</span></div>` : ''}
                </div>
                <div class="exam-card__footer">
                    <div class="exam-card__actions">
                        <button class="btn-icon" ${examId ? '' : 'disabled'} onclick="examDetails('${encodeURIComponent(JSON.stringify({ name, course, duration, qcount, availableFrom, availableUntil, isOpen, notYetOpen, closed, examId, isAdaptive, flowId }))}')" title="View details"><i class="far fa-eye"></i></button>
                        ${isOpen ? `<button class="btn-icon text-success" onclick="startExam('${examId}'${flowId ? `, '${flowId}'` : ''})" title="Start Exam"><i class="fas fa-play-circle fs-4"></i></button>` : ''}
                    </div>
                </div>
              </div>
            </div>
            ` +
                    (notYetOpen
                        ? `<script>(${startCountdown.toString()})('${countdownId}', ${fromTs});</script>`
                        : '')
                );
            })
            .join('');

        // Count hint
        if (countHint) {
            const total = state.availableAll.length;
            const shown = items.length;
            let txt = shown === total ? `${shown} exam(s)` : `${shown} of ${total} exam(s)`;
            if (state.filterFacultyId && state.selectedInstructorName) {
                txt += ` • Instructor: ${state.selectedInstructorName}`;
            }
            countHint.textContent = txt;
        }
        initTooltips();
    };

    // Missed renderer
    // Minimal Missed card builder - Adapted to match Completed Exam Card design
    function buildMissedCardHTML(item) {
        const name = item.name || item.title || 'Untitled Exam';
        const course = item.course || '-';
        const availableFrom = item.available_from || item.start_time || null;
        const availableUntil = item.available_until || item.end_time || null;
        const durationMin = item.duration_minutes;
        const durationTxt = minutesToText(durationMin);

        const headerClass = 'bg-danger text-white';

        const tooltip = `Course: ${course}\nWindow: ${formatDateRangePlain(availableFrom, availableUntil)}\nDuration: ${durationTxt}`;
        const detailsAction = `examDetails('${encodeURIComponent(
            JSON.stringify({
                name,
                course,
                duration: durationMin,
                qcount: item.questions_count || '-',
                availableFrom,
                availableUntil,
                isOpen: false,
                notYetOpen: false,
                closed: true,
                examId: item.exam_id,
                isAdaptive: false,
                flowId: null,
                faculty: item.faculty_name
            })
        )}')`;

        return `
        <div class="col-12 col-sm-6 col-lg-3 col-xl-3">
            <div class="exam-card shadow-sm position-relative" data-bs-toggle="tooltip" data-bs-placement="top" title="${tooltip.replace(/"/g, '&quot;')}">
                <div class="exam-card__header d-flex flex-row justify-content-between align-items-center ${headerClass}">
                    <div class="exam-card__title text-truncate" style="min-width: 0;" title="${name.replace(/\"/g, '&quot;')}">${name}</div>
                </div>
                <div class="exam-card__body">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge rounded-pill bg-light text-body-secondary border" data-bs-toggle="tooltip" title="Course: ${course}"><i class="fas fa-book me-1"></i>${course}</span>
                        <span class="badge rounded-pill bg-light text-body-secondary border"><i class="fas fa-clock me-1"></i>${durationTxt}</span>
                    </div>
                    
                    <div class="text-body-secondary mb-1" data-bs-toggle="tooltip" title="Window"><i class="far fa-calendar-times me-2"></i>${formatDateRangePlain(availableFrom, availableUntil)}</div>
                    
                    ${buildMetaRow(item) ? `<div class="text-body-secondary small mb-2">${buildMetaRow(item)}</div>` : ''}

                    <div class="alert alert-danger rounded-pill py-2 px-3 small mb-3"><i class="fas fa-exclamation-circle me-2"></i>Missed Exam</div>

                    <div class="d-flex gap-2">
                         <button class="btn btn-outline-danger w-100" onclick="${detailsAction}"><i class="fas fa-info-circle me-1"></i>Details</button>
                    </div>
                </div>
            </div>
        </div>`;
    }

    function renderMissedCards(items) {
        const container = document.getElementById('missedCards');
        if (!container) return;
        if (!items || !items.length) {
            return setCardsMessage('missedCards', 'No missed exams.');
        }
        container.innerHTML = items.map(buildMissedCardHTML).join('');
        initTooltips();
    }

    const renderMissed = (items) => {
        if (document.getElementById('missedCards')) {
            return renderMissedCards(items);
        }
        // Fallback to legacy table rendering
        const tbody = document.getElementById('missedExamsBody');
        if (!tbody) return;
        if (!items || !items.length)
            return setBodyMessage('missedExamsBody', 5, 'No missed exams.');
        tbody.innerHTML = items
            .map((item) => {
                const name = item.name || item.title || 'Untitled Exam';
                const course = item.course || '-';
                const availableFrom = item.available_from || item.start_time || null;
                const availableUntil = item.available_until || item.end_time || null;
                const duration = minutesToText(item.duration_minutes);
                const statusText = item.status || 'Missed';
                const statusBadge = item.status_badge || 'danger';
                return `<tr>
                <td>${name}${buildMetaRow(item)}</td>
                <td>${course}</td>
                <td>${formatDT(availableFrom)}</td>
                <td>${formatDT(availableUntil)}</td>
                <td>${duration}</td>
                <td><span class="badge bg-${statusBadge}">${statusText}</span></td>
            </tr>`;
            })
            .join('');
    };

    // List view renderer
    const renderAvailableList = (items) => {
        const list = document.getElementById('availableList');
        const cards = document.getElementById('availableCards');
        if (!list || !cards) return;
        if (!items || !items.length) {
            list.innerHTML = '';
            cards.classList.remove('d-none'); // fallback to message via cards container
            return setCardsMessage('availableCards', 'No available exams at the moment.');
        }
        list.innerHTML = items
            .map((item) => {
                const name = item.name || item.title || 'Untitled Exam';
                const course = item.course || 'General';
                const availableFrom = item.available_from || item.start_time || null;
                const availableUntil = item.available_until || item.end_time || null;
                const duration = item.duration_minutes;
                const qcount = item.questions_count == null ? '-' : item.questions_count;
                const examId = item.exam_id || item.id || '';
                const flowId = item.flow_id || null;
                const isAdaptive = !!(item.flow_id || item.is_adaptive);

                const fromTs = Date.parse(availableFrom || '');
                const untilTs = Date.parse(availableUntil || '');
                const now = Date.now();
                const notYetOpen = !isNaN(fromTs) && now < fromTs;
                const closed = !isNaN(untilTs) && now > untilTs;
                const isOpen = !notYetOpen && !closed;

                const statusLabel = isOpen ? 'In Progress' : notYetOpen ? 'Not Started' : 'Closed';
                const statusClass = isOpen
                    ? 'badge-primary'
                    : notYetOpen
                      ? 'badge-secondary'
                      : 'badge-dark';
                const startAttrs = isOpen
                    ? `onclick="beginExam('${examId}'${flowId ? `, '${flowId}'` : ''})"`
                    : 'disabled aria-disabled="true"';

                const tooltip = `Course: ${course}\nDate: ${formatDateRange(availableFrom, availableUntil)}\nDuration: ${minutesToText(duration)}\nQuestions: ${qcount}`;
                const facultyChip = getFacultyChip(item);
                const sectionChip = getSectionBadge(item);
                const metaRow =
                    sectionChip || facultyChip
                        ? `<div class="mt-1 d-flex flex-wrap gap-1">${sectionChip}${facultyChip}</div>`
                        : '';
                return `
                <div class="list-group-item exam-list-item" data-bs-toggle="tooltip" data-bs-placement="top" title="${tooltip.replace(/"/g, '&quot;')}">
                    <div class="row align-items-center">
                        <div class="col-12 col-md-6 d-flex align-items-start gap-2">
                            <div class="flex-grow-1">
                                <div class="fw-semibold">${name} <small class="text-muted ms-1" title="Exam ID">ID: ${examId}</small></div>
                                <div class="text-muted small">Test Date: ${formatDateRange(availableFrom, availableUntil)}</div>
                                ${metaRow}
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mt-2 mt-md-0">
                            <span class="badge ${statusClass}">${statusLabel}</span>
                        </div>
                        <div class="col-6 col-md-3 text-end mt-2 mt-md-0 d-flex justify-content-end align-items-center gap-2">
                            <button class="btn btn-sm btn-success" ${startAttrs} data-bs-toggle="tooltip" title="Begin the exam in this window">Start</button>
                            <button class="btn btn-sm btn-outline-secondary" onclick="examDetails('${encodeURIComponent(JSON.stringify({ name, course, duration, qcount, availableFrom, availableUntil, isOpen, notYetOpen, closed, examId, isAdaptive, flowId, faculty: item.faculty_name }))}')" data-bs-toggle="tooltip" title="View exam details">Details</button>
                        </div>
                    </div>
                </div>`;
            })
            .join('');
        if (countHint) {
            const total = state.availableAll.length;
            const shown = items.length;
            countHint.textContent =
                shown === total ? `${shown} exam(s)` : `${shown} of ${total} exam(s)`;
        }
        initTooltips();
    };

    const renderUpcoming = (items) => {
        if (document.getElementById('upcomingCards')) {
            return renderCards('upcomingCards', items);
        }
        // Legacy table fallback
        const tbody = document.getElementById('upcomingExamsBody');
        if (!items || !items.length)
            return setBodyMessage('upcomingExamsBody', 6, 'No upcoming exams scheduled.');
        tbody.innerHTML = items
            .map((item) => {
                const name = item.name || item.title || 'Untitled Exam';
                const course = item.course || '-';
                const availableFrom = item.available_from || item.start_time || null;
                const availableUntil = item.available_until || item.end_time || null;
                const duration = item.duration_minutes;
                const statusText = item.status || 'Scheduled';
                const statusBadge = item.status_badge || 'info';
                return `
            <tr>
                <td><strong>${name}</strong>${buildMetaRow(item)}</td>
                <td>${course}</td>
                <td>${formatDT(availableFrom)}</td>
                <td>${formatDT(availableUntil)}</td>
                <td>${minutesToText(duration)}</td>
                <td><span class="badge bg-${statusBadge}">${statusText}</span></td>
            </tr>`;
            })
            .join('');
    };

    // Completed card builder (used if #completedCards exists)
    function buildCompletedCardHTML(item, opts = {}) {
        const hiddenView = !!opts.hidden;
        const name = item.name || item.title || 'Untitled Exam';
        const course = item.course || '-';
        const dateTaken = item.date_taken || item.submitted_at || item.completed_at || null;
        const scoreNum = item.score_percent != null ? item.score_percent : null;
        const score = scoreNum == null ? '-' : `${scoreNum}%`;
        const classAvg = item.class_average == null ? '-' : `${item.class_average}%`;
        const percentile = item.percentile == null ? '-' : `${item.percentile}th`;
        const examId = item.exam_id || item.id || '';
        const resultsAvailableAt = item.results_available_at || item.available_until || null;
        const isResultsAvailable =
            !resultsAvailableAt || new Date(resultsAvailableAt) <= new Date();
        const revealLabel = isResultsAvailable
            ? 'Results available'
            : `Results available after ${new Date(resultsAvailableAt).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })}`;

        const tooltip = `Course: ${course}\nTaken: ${dateTaken ? formatDT(dateTaken) : '-'}\nScore: ${score}${classAvg !== '-' ? ` (Class avg: ${classAvg})` : ''}`;
        const headerClass = 'bg-secondary text-white';
        const scoreBadge =
            scoreNum != null
                ? `<span class="badge ${scoreNum >= 75 ? 'bg-success' : 'bg-danger'}" data-bs-toggle="tooltip" title="Score: ${score}"><i class="fas fa-percentage me-1"></i>${score}</span>`
                : `<span class="badge bg-secondary" data-bs-toggle="tooltip" title="No score available">No score</span>`;

        return `
        <div class="col-12 col-sm-6 col-lg-3 col-xl-3">
          <div class="exam-card shadow-sm position-relative" data-bs-toggle="tooltip" data-bs-placement="top" title="${tooltip.replace(/"/g, '&quot;')}">
            <div class="exam-card__header d-flex flex-row justify-content-between align-items-center ${headerClass}">
              <div class="exam-card__title text-truncate" style="min-width: 0;" title="${name.replace(/\"/g, '&quot;')}">${name}</div>
              <span class="badge bg-dark flex-shrink-0 ms-2">Completed</span>
            </div>
            <div class="exam-card__body">
              <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="badge rounded-pill bg-light text-body-secondary border" data-bs-toggle="tooltip" title="Course: ${course}"><i class="fas fa-book me-1"></i>${course}</span>
                ${scoreBadge}
                ${percentile !== '-' ? `<span class="badge rounded-pill bg-primary-subtle text-primary border" data-bs-toggle="tooltip" title="Percentile: ${percentile}"><i class=\"fas fa-chart-line me-1\"></i>${percentile}</span>` : ''}
              </div>
              <div class="text-body-secondary mb-1" data-bs-toggle="tooltip" title="Date taken: ${dateTaken ? formatDT(dateTaken) : '-'}"><i class="far fa-calendar-check me-2"></i>${dateTaken ? formatDT(dateTaken) : '-'}</div>
              <div class="text-body-secondary small mb-2" data-bs-toggle="tooltip" title="${revealLabel}"><i class="far fa-flag me-2"></i>${revealLabel}</div>
              ${dateTaken ? `<div class="alert alert-secondary rounded-pill py-2 px-3 small mb-3" data-bs-toggle="tooltip" title="Completed on ${formatDT(dateTaken)}"><i class="far fa-calendar-check me-2"></i>Completed: ${formatDT(dateTaken)}</div>` : ''}
              <div class="d-flex gap-2">
                <button class="btn btn-outline-info" ${examId && isResultsAvailable ? '' : 'disabled'} onclick="viewResults('${examId}')"><i class="fas fa-info-circle me-1"></i>${isResultsAvailable ? 'View Results' : 'Pending'}</button>
                ${
                    hiddenView
                        ? `<button class="btn btn-outline-success" ${examId ? '' : 'disabled'} onclick="confirmRestoreExam('${examId}')"><i class="fas fa-eye me-1"></i>Restore</button>`
                        : `<button class=\"btn btn-outline-danger\" ${examId ? '' : 'disabled'} onclick=\"confirmHideExam('${examId}')\"><i class=\"fas fa-eye-slash me-1\"></i>Hide</button>`
                }
              </div>
            </div>
          </div>
        </div>`;
    }

    const renderCompleted = (items) => {
        const cardsContainer = document.getElementById('completedCards');
        const tbody = document.getElementById('completedExamsBody');
        if (!items || !items.length) {
            lastCompletedCount = 0;
            const perfCard = document.getElementById('performanceTrendChart')?.closest('.card');
            if (perfCard) perfCard.classList.add('d-none');
            if (cardsContainer) {
                // Hide the cards container to avoid duplicate blue alert
                cardsContainer.classList.add('d-none');
                cardsContainer.innerHTML = '';
            }
            setBodyMessage('completedExamsBody', 7, 'No completed exams yet.');
            return;
        }
        lastCompletedCount = items.length;
        const isHiddenView = state.completedFilter === 'hidden';
        const perfCard = document.getElementById('performanceTrendChart')?.closest('.card');
        if (perfCard) perfCard.classList.remove('d-none');

        if (cardsContainer) {
            // Show the cards grid and hide the legacy table if present
            cardsContainer.classList.remove('d-none');
            const legacyTbody = document.getElementById('completedExamsBody');
            if (legacyTbody) {
                const legacyTable = legacyTbody.closest('table');
                if (legacyTable) legacyTable.classList.add('d-none');
                const legacyWrap = legacyTbody.closest('.table-responsive');
                if (legacyWrap) legacyWrap.classList.add('d-none');
            }
            try {
                cardsContainer.innerHTML = items
                    .map((it) => buildCompletedCardHTML(it, { hidden: isHiddenView }))
                    .join('');
                if (typeof initTooltips === 'function') initTooltips();
            } catch (error) {
                console.error('Error rendering completed cards:', error);
                cardsContainer.innerHTML =
                    '<div class="col-12"><div class="alert alert-warning">Error loading completed exams. Please refresh the page.</div></div>';
            }
            return;
        }

        // Legacy table fallback
        if (!tbody) return;
        tbody.innerHTML = '';
        tbody.innerHTML = items
            .map((item, index) => {
                const name = item.name || item.title || 'Untitled Exam';
                const course = item.course || '-';
                const dateTaken = item.date_taken || item.submitted_at || null;
                const score = item.score_percent == null ? '-' : `${item.score_percent}%`;
                const classAvg = item.class_average == null ? '-' : `${item.class_average}%`;
                const percentile = item.percentile == null ? '-' : `${item.percentile}th`;
                const examId = item.exam_id || item.id || '';
                let resultsIn = null;
                if (item.results_available_at) {
                    resultsIn = new Date(item.results_available_at);
                } else if (item.available_until) {
                    resultsIn = new Date(item.available_until);
                }

                let resultsInText = 'Available now';
                if (resultsIn && resultsIn > new Date()) {
                    resultsInText = resultsIn.toLocaleDateString('en-US', {
                        month: 'short',
                        day: 'numeric',
                        hour: 'numeric',
                        minute: '2-digit'
                    });
                }

                // Calculate absolute index based on pagination
                const page = state.completedPagination ? state.completedPagination.page || 1 : 1;
                const perPage = state.completedPagination
                    ? state.completedPagination.perPage || 9
                    : 9;
                const absoluteIndex = (page - 1) * perPage + index + 1;

                return `
            <tr>
                <td>${absoluteIndex}</td>
                <td><strong>${name}</strong></td>
                <td>${course}</td>
                <td>${formatDT(dateTaken)}</td>
                <td><span class="${score === '-' ? '' : 'text-success fw-bold'}">${score}</span></td>
                <td>${classAvg}</td>
                <td>${percentile}</td>
                <td>${resultsInText}</td>
                <td class="text-end">
                    <button class="btn btn-sm btn-outline-info me-1" ${examId ? '' : 'disabled'} onclick="viewResults('${examId}')" data-bs-toggle="tooltip" title="View score details">View Results</button>
                    ${isHiddenView ? `<button class="btn btn-sm btn-outline-success" ${examId ? '' : 'disabled'} onclick="confirmRestoreExam('${examId}')" data-bs-toggle="tooltip" title="Restore this exam to the completed list"><i class="fas fa-eye me-1"></i>Restore</button>` : `<button class=\"btn btn-sm btn-outline-danger\" ${examId ? '' : 'disabled'} onclick=\"confirmHideExam('${examId}')\" data-bs-toggle=\"tooltip\" title=\"Hide this completed exam from the list\"><i class=\"fas fa-eye-slash me-1\"></i>Hide</button>`}
                </td>
            </tr>`;
            })
            .join('');
    };

    // Completed helpers: semester ranges and filtering
    function getSemesterRange(which) {
        const now = new Date();
        let year = now.getFullYear();
        const month = now.getMonth(); // 0-11
        // Sem1: Jan-Jun, Sem2: Jul-Dec
        const isSem2 = month >= 6; // Jul(6) - Dec(11)
        let start, end;
        if (which === 'current') {
            if (isSem2) {
                start = new Date(year, 6, 1, 0, 0, 0);
                end = new Date(year, 11, 31, 23, 59, 59);
            } else {
                start = new Date(year, 0, 1, 0, 0, 0);
                end = new Date(year, 5, 30, 23, 59, 59);
            }
            return { start, end };
        }
        if (which === 'last') {
            if (isSem2) {
                start = new Date(year, 0, 1, 0, 0, 0);
                end = new Date(year, 5, 30, 23, 59, 59);
            } else {
                start = new Date(year - 1, 6, 1, 0, 0, 0);
                end = new Date(year - 1, 11, 31, 23, 59, 59);
            }
            return { start, end };
        }
        return null; // all
    }

    function filterCompletedItems(items, filter) {
        if (!Array.isArray(items) || !items.length) return [];
        if (filter === 'all') return items;
        const range = getSemesterRange(filter);
        if (!range) return items;
        return items.filter((it) => {
            const dtStr = it.date_taken || it.submitted_at || it.completed_at || null;
            if (!dtStr) return false;
            const dt = new Date(dtStr);
            return dt >= range.start && dt <= range.end;
        });
    }

    function applyCompletedFilterAndRender() {
        try {
            let items = [];
            if (state.completedFilter === 'hidden') {
                items = state.completedHiddenAll;
            } else {
                items = filterCompletedItems(state.completedAll, state.completedFilter);
            }
            console.log(
                `[Exams] Applying completed filter: ${state.completedFilter}, items: ${items.length}`
            );
            state.completedFiltered = items;
            state.completedPagination.total = items.length;
            applyCompletedPaginationAndRender();
        } catch (error) {
            console.error('[Exams] Error in applyCompletedFilterAndRender:', error);
            const tbody = document.getElementById('completedExamsBody');
            if (tbody) {
                tbody.innerHTML =
                    '<tr><td colspan="8" class="text-center text-danger py-3">Error loading completed exams. Please refresh the page.</td></tr>';
            }
        }
    }

    function applyCompletedPaginationAndRender() {
        const perPage = state.completedPagination.perPage;
        let page = state.completedPagination.page;
        const total = state.completedPagination.total;
        const totalPages = Math.max(1, Math.ceil(total / perPage));
        if (page > totalPages) page = totalPages;
        if (page < 1) page = 1;
        state.completedPagination.page = page;

        const start = (page - 1) * perPage;
        const end = Math.min(start + perPage, total);
        const slice = state.completedFiltered.slice(start, end);

        // Render using existing card/table renderer
        renderCompleted(slice);

        // Update pager UI
        if (completedPageRangeLabel)
            completedPageRangeLabel.textContent = total
                ? `Showing ${start + 1} to ${end} of ${total} entries`
                : 'Showing 0 to 0 of 0 entries';

        if (completedFirstPageBtn) completedFirstPageBtn.disabled = page <= 1;
        if (completedPrevPageBtn) completedPrevPageBtn.disabled = page <= 1;
        if (completedNextPageBtn) completedNextPageBtn.disabled = page >= totalPages;
        if (completedLastPageBtn) completedLastPageBtn.disabled = page >= totalPages;
    }

    function updatePolicies(items) {
        if (!Array.isArray(items)) return;
        items.forEach((item) => {
            const eid = String(item.exam_id || item.id || '');
            if (!eid) return;
            state.policies[eid] = {
                requireFullscreen: !!item.fullscreen_mode,
                maxViolations: Number.isFinite(item.max_violations) ? item.max_violations : 3,
                allowCopy: !item.disable_copy_paste,
                autoSubmitOnExit: false,
                requireWebcam: !!item.require_webcam
            };
        });
    }

    // API Call
    async function loadExams(type, isSilent = false) {
        if (fetchingState[type]) return;
        fetchingState[type] = true;

        debugLog('LOAD', `Loading ${type} exams...`);
        try {
            // Set loading state per tab
            if (!isSilent) {
                if (type === 'available') renderSkeletonCards('availableCards', 6);
                else if (type === 'upcoming') setBodyMessage('upcomingExamsBody', 6, 'Loading...');
                else if (type === 'missed') setBodyMessage('missedExamsBody', 5, 'Loading...');
                else if (type === 'completed')
                    setBodyMessage('completedExamsBody', 7, 'Loading...');
                else if (type === 'results') renderSkeletonCards('resultsCards', 6);
            }

            // Use main exams.php API for all tabs (including completed)
            const params = new URLSearchParams({ type });
            let url = `/NewFolder/student/backend/api/exams.php?${params.toString()}`;

            // Use dedicated optimized API for completed exams
            if (type === 'completed') {
                url = `/NewFolder/student/backend/api/completed.php?${params.toString()}`;
            }

            // Use dedicated optimized API for available exams
            if (type === 'available') {
                url = `/NewFolder/student/backend/api/get_exams_list.php?${params.toString()}`;
            }

            if (type === 'available' && state.filterFacultyId) {
                url += `&faculty_id=${encodeURIComponent(String(state.filterFacultyId))}`;
            }

            const urlParams = new URLSearchParams(window.location.search);
            const sectionId = urlParams.get('section_id');
            if (sectionId) {
                url += `&section_id=${encodeURIComponent(sectionId)}`;
            }
            if (type === 'available' || type === 'completed') {
                // Request a larger batch so client-side pagination reflects full count
                url += '&per_page=100';
            }

            debugLog('LOAD', `Fetching from URL: ${url}`);

            const res = await fetch(url, {
                credentials: 'include',
                cache: 'no-store',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            debugLog('LOAD', `Response status: ${res.status}`, {
                ok: res.ok,
                statusText: res.statusText
            });
            const resClone = res.clone();
            if (!res.ok && res.status !== 401) throw new Error(`HTTP error! status: ${res.status}`);
            let data = null;
            try {
                data = await res.json();
            } catch (parseErr) {
                // Read raw body from the clone for diagnostics
                let raw = '';
                try {
                    raw = await resClone.text();
                } catch (_) {}
                const ct = res.headers.get('content-type') || '';
                console.error(
                    `Non-JSON response from exams.php (status ${res.status}, content-type: ${ct}):`,
                    (raw || '').slice(0, 500)
                );
                // If unauthorized, surface a clearer error to caller
                if (res.status === 401) {
                    throw new Error('Session expired');
                }
                throw new Error('Invalid JSON response');
            }
            if (
                res.status === 401 ||
                (data && data.success === false && (data.expired || res.status === 401))
            ) {
                // Handle session expiry uniformly
                try {
                    const next = encodeURIComponent(
                        window.location.pathname + window.location.search
                    );
                    const msg =
                        data && data.message
                            ? data.message
                            : 'Your session has expired. Please log in again.';
                    if (window.Swal) {
                        await Swal.fire({
                            icon: 'warning',
                            title: 'Session expired',
                            text: msg,
                            confirmButtonText: 'Log in'
                        });
                    } else {
                        // Fallback
                        console.error('Session expired: ' + msg);
                    }
                    window.location.href = `/NewFolder/login.php?next=${next}`;
                    return;
                } catch (_) {
                    const next = encodeURIComponent(
                        window.location.pathname + window.location.search
                    );
                    window.location.href = `/NewFolder/login.php?next=${next}`;
                    return;
                }
            }
            if (!data || data.success === false) {
                errorLog('LOAD', `API returned error for ${type}`, data);
                throw new Error((data && data.message) || 'Failed to load');
            }

            debugLog('LOAD', `Successfully loaded ${type} exams`, {
                count: data.items?.length || 0
            });

            if (type === 'available') {
                const newItems = Array.isArray(data.items) ? data.items : [];
                if (isSilent && arraysEqual(state.availableAll, newItems)) {
                    // No change
                } else {
                    state.availableAll = newItems;
                    debugLog('LOAD', `Available exams stored in state`, {
                        count: state.availableAll.length
                    });
                    applyAvailableFilters();
                }
            } else if (type === 'upcoming') {
                const newItems = Array.isArray(data.items) ? data.items : [];
                if (isSilent && arraysEqual(state.upcomingAll, newItems)) {
                    // No change
                } else {
                    state.upcomingAll = newItems;
                    renderUpcoming(state.upcomingAll);
                    applyViewMode('upcoming');
                }
            } else if (type === 'missed') {
                const newItems = Array.isArray(data.items) ? data.items : [];
                if (isSilent && arraysEqual(state.missedAll, newItems)) {
                    // No change
                } else {
                    state.missedAll = newItems;
                    renderFilteredMissed();
                    applyViewMode('missed');
                }
            } else if (type === 'completed') {
                const newItems = Array.isArray(data.items) ? data.items : [];
                if (isSilent && arraysEqual(state.completedAll, newItems)) {
                    // No change
                } else {
                    state.completedAll = newItems;

                    // Auto-switch to 'all' if 'current' yields no results but we have completed exams
                    // This handles cases where recent exams fall just outside the semester boundary (e.g. Jan vs Dec)
                    if (state.completedFilter === 'current') {
                        const currentItems = filterCompletedItems(state.completedAll, 'current');
                        if (
                            (!currentItems || currentItems.length === 0) &&
                            state.completedAll.length > 0
                        ) {
                            console.log(
                                '[Exams] Current semester has no exams, switching to All view'
                            );
                            state.completedFilter = 'all';
                            // Update the UI buttons to reflect the change
                            if (typeof applyCompletedFilterButtons === 'function') {
                                applyCompletedFilterButtons();
                            }
                            // Also update localStorage so it persists
                            try {
                                localStorage.setItem('completedFilter', 'all');
                            } catch (_) {}
                        }
                    }

                    debugLog('LOAD', `Completed exams count: ${state.completedAll.length}`);
                    applyCompletedFilterAndRender();
                    // Build performance chart and stats immediately after initial load
                    initializePerformanceChart();
                }
            } else if (type === 'results') {
                const newItems = Array.isArray(data.items) ? data.items : [];
                if (isSilent && arraysEqual(state.resultsAll, newItems)) {
                    // No change
                } else {
                    state.resultsAll = newItems;
                    console.log(`[Exams] Loaded ${state.resultsAll.length} results`);
                    try {
                        renderResults();
                        updatePerformanceSummary();
                    } catch (renderError) {
                        console.error('[Exams] Error rendering results:', renderError);
                        setCardsMessage(
                            'resultsCards',
                            'Error displaying results. Please refresh the page.',
                            'danger'
                        );
                    }
                }
            }

            loaded[type] = true;
            debugLog('LOAD', `${type} exams loaded successfully`);
        } catch (e) {
            errorLog('LOAD', `Error loading ${type} exams`, e);
            if (!isSilent) {
                if (type === 'available')
                    setCardsMessage(
                        'availableCards',
                        'Failed to load available exams. Check console for details.',
                        'danger'
                    );
                else if (type === 'upcoming')
                    setBodyMessage(
                        'upcomingExamsBody',
                        6,
                        'Failed to load upcoming exams. Check console for details.'
                    );
                else if (type === 'completed')
                    setBodyMessage(
                        'completedExamsBody',
                        7,
                        'Failed to load completed exams. Check console for details.'
                    );
                else if (type === 'results')
                    setCardsMessage(
                        'resultsCards',
                        'Failed to load results. Check console for details.',
                        'danger'
                    );
            }
        } finally {
            fetchingState[type] = false;
        }
    }

    // Load hidden completed exams
    async function loadHiddenExams() {
        setBodyMessage('completedExamsBody', 7, 'Loading...');
        try {
            const res = await fetch('/NewFolder/student/backend/api/list_hidden_completed.php', {
                credentials: 'include',
                cache: 'no-store',
                headers: { Accept: 'application/json' }
            });
            const data = await res.json();
            if (!res.ok || !data || data.success === false) {
                throw new Error((data && data.message) || 'Failed to load hidden exams');
            }
            state.completedHiddenAll = Array.isArray(data.items)
                ? data.items
                : Array.isArray(data)
                  ? data
                  : [];
            applyCompletedFilterAndRender();
            initializePerformanceChart();
        } catch (e) {
            console.error('Error loading hidden exams:', e);
            setBodyMessage('completedExamsBody', 7, 'Failed to load hidden exams.');
            Swal.fire('Unable to load', e.message || 'Failed to load hidden exams.', 'error');
        }
    }

    // Filtering/Sorting for Available
    function normalize(str) {
        return (str || '').toString().toLowerCase();
    }
    function computeStatus(it) {
        const fromTs = Date.parse(it.available_from || it.start_time || '');
        const untilTs = Date.parse(it.available_until || it.end_time || '');
        const now = Date.now();
        const notYetOpen = !isNaN(fromTs) && now < fromTs;
        const closed = !isNaN(untilTs) && now > untilTs;
        if (notYetOpen) return 'upcoming';
        if (closed) return 'closed';
        return 'open';
    }

    function applyAvailableFilters() {
        let arr = [...state.availableAll];
        if (state.sectionId > 0) {
            arr = arr.filter((it) => Number(it.section_id || 0) === state.sectionId);
        }
        const q = normalize(searchInput ? searchInput.value : '');
        const ft = filterType ? filterType.value : state.type;
        const sort = sortSelect ? sortSelect.value : 'openSoonest';

        // Search by name/title or course
        if (q) {
            arr = arr.filter((it) => {
                const name = normalize(it.name || it.title);
                const course = normalize(it.course);
                return name.includes(q) || course.includes(q);
            });
        }

        // Filter by type
        if (ft === 'adaptive') arr = arr.filter((it) => it.flow_id || it.is_adaptive);
        else if (ft === 'standard') arr = arr.filter((it) => !(it.flow_id || it.is_adaptive));

        // Filter by difficulty
        if (state.difficulty) {
            arr = arr.filter(
                (it) => (it.difficulty_level || '').toLowerCase() === state.difficulty
            );
        }

        // Filter by status (from dropdown checkboxes)
        arr = arr.filter((it) => state.status[computeStatus(it)]);

        // Sort
        const now = Date.now();
        const openTs = (it) => Date.parse(it.available_from || it.start_time || '') || Infinity;
        if (sort === 'openSoonest') {
            arr.sort((a, b) => openTs(a) - openTs(b));
        } else if (sort === 'nameAsc') {
            arr.sort((a, b) =>
                normalize(a.name || a.title).localeCompare(normalize(b.name || b.title))
            );
        } else if (sort === 'durationAsc') {
            arr.sort((a, b) => (a.duration_minutes || 0) - (b.duration_minutes || 0));
        }

        state.availableFiltered = arr;
        state.pagination.total = arr.length;

        // Update difficulty count badges
        const diffCountBadge = document.getElementById('difficulty-count');
        if (diffCountBadge) {
            diffCountBadge.textContent = `${arr.length} exam${arr.length !== 1 ? 's' : ''}`;
        }

        // Update individual difficulty counts
        const counts = {
            all: state.availableAll.length,
            easy: state.availableAll.filter((e) => e.difficulty_level === 'easy').length,
            medium: state.availableAll.filter((e) => e.difficulty_level === 'medium').length,
            hard: state.availableAll.filter((e) => e.difficulty_level === 'hard').length,
            expert: state.availableAll.filter((e) => e.difficulty_level === 'expert').length
        };

        Object.keys(counts).forEach((level) => {
            const badge = document.getElementById(`count-${level}`);
            if (badge) badge.textContent = counts[level];
        });

        applyPaginationAndRender();
    }

    function applyPaginationAndRender() {
        const perPage = state.pagination.perPage;
        let page = state.pagination.page;
        const total = state.pagination.total;
        const totalPages = Math.max(1, Math.ceil(total / perPage));
        if (page > totalPages) page = totalPages;
        if (page < 1) page = 1;
        state.pagination.page = page;

        const start = (page - 1) * perPage;
        const end = Math.min(start + perPage, total);
        const slice = state.availableFiltered.slice(start, end);

        const cards = document.getElementById('availableCards');
        const list = document.getElementById('availableList');
        if (!cards || !list) return;
        if (state.viewMode === 'grid') {
            list.classList.add('d-none');
            cards.classList.remove('d-none');
            renderAvailable(slice);
        } else {
            cards.classList.add('d-none');
            list.classList.remove('d-none');
            renderAvailableList(slice);
        }

        // Update pager UI
        if (pageRangeLabel)
            pageRangeLabel.textContent = total ? `Showing ${start + 1} to ${end} of ${total} entries` : 'Showing 0 to 0 of 0 entries';

        if (firstPageBtn) firstPageBtn.disabled = page <= 1;
        if (prevPageBtn) prevPageBtn.disabled = page <= 1;
        if (nextPageBtn) nextPageBtn.disabled = page >= totalPages;
        if (lastPageBtn) lastPageBtn.disabled = page >= totalPages;
    }

    function debounce(fn, wait) {
        let t;
        return function () {
            clearTimeout(t);
            const args = arguments,
                ctx = this;
            t = setTimeout(() => fn.apply(ctx, args), wait);
        };
    }

    if (searchInput)
        searchInput.addEventListener(
            'input',
            debounce(() => {
                state.pagination.page = 1;
                applyAvailableFilters();
            }, 150)
        );
    if (filterType)
        filterType.addEventListener('change', () => {
            state.type = filterType.value;
            state.pagination.page = 1;
            applyAvailableFilters();
        });
    if (sortSelect)
        sortSelect.addEventListener('change', () => {
            state.pagination.page = 1;
            applyAvailableFilters();
        });

    // Difficulty filter capsule buttons
    document.querySelectorAll('.filter-capsule').forEach((button) => {
        button.addEventListener('click', (e) => {
            const btn = e.currentTarget;
            const difficulty = btn.getAttribute('data-difficulty');

            // Check if difficulty is locked
            if (difficulty && state.progressionOverview && state.progressionOverview[difficulty]) {
                const levelInfo = state.progressionOverview[difficulty];
                if (!levelInfo.unlocked) {
                    // Show lock message
                    const lockInfo = document.getElementById('lock-status-info');
                    if (lockInfo) {
                        const alertDiv = lockInfo.querySelector('.alert');
                        if (alertDiv) {
                            alertDiv.innerHTML = `
                                <i class="fas fa-lock me-2"></i>
                                <div>
                                    <strong>Locked:</strong> ${levelInfo.message}
                                    <div class="small mt-1">
                                        Progress: ${levelInfo.current_pass_rate}% / ${levelInfo.required_pass_rate}% required
                                    </div>
                                </div>
                            `;
                        }
                        lockInfo.classList.remove('d-none');
                    }
                    return; // Don't allow filtering to locked difficulty
                }
            }

            // Update active state
            document
                .querySelectorAll('.filter-capsule')
                .forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');

            // Update state and filter
            state.difficulty = difficulty;
            state.pagination.page = 1;
            applyAvailableFilters();

            // Hide lock status info when successfully filtering
            const lockInfo = document.getElementById('lock-status-info');
            if (lockInfo) {
                lockInfo.classList.add('d-none');
            }
        });
    });
    if (viewGridBtn)
        viewGridBtn.addEventListener('click', () => {
            state.viewMode = 'grid';
            viewGridBtn.classList.add('active');
            viewListBtn && viewListBtn.classList.remove('active');
            const activeTab = document.querySelector('.tab.active')?.getAttribute('data-tab');
            if (activeTab === 'available') applyPaginationAndRender();
            else if (activeTab === 'upcoming') {
                renderFilteredUpcoming();
                applyViewMode('upcoming');
            } else if (activeTab === 'missed') {
                renderFilteredMissed();
                applyViewMode('missed');
            }
        });
    if (viewListBtn)
        viewListBtn.addEventListener('click', () => {
            state.viewMode = 'list';
            viewListBtn.classList.add('active');
            viewGridBtn && viewGridBtn.classList.remove('active');
            const activeTab = document.querySelector('.tab.active')?.getAttribute('data-tab');
            if (activeTab === 'available') applyPaginationAndRender();
            else if (activeTab === 'upcoming') {
                renderFilteredUpcoming();
                applyViewMode('upcoming');
            } else if (activeTab === 'missed') {
                renderFilteredMissed();
                applyViewMode('missed');
            }
        });
    if (applyFiltersBtn)
        applyFiltersBtn.addEventListener('click', () => {
            state.status.open = !!(fltStatusOpen && fltStatusOpen.checked);
            state.status.upcoming = !!(fltStatusUpcoming && fltStatusUpcoming.checked);
            state.status.closed = !!(fltStatusClosed && fltStatusClosed.checked);
            // Sync radio type with select if available
            const typeRadio = document.querySelector('input[name="fltTypeGroup"]:checked');
            state.type = typeRadio ? typeRadio.value : 'all';
            if (filterType) filterType.value = state.type;
            state.pagination.page = 1;
            applyAvailableFilters();
        });
    if (perPageSelect) {
        // Set initial value to stored preference
        perPageSelect.value = state.pagination.perPage;
        perPageSelect.addEventListener('change', () => {
            const val = parseInt(perPageSelect.value, 10);
            state.pagination.perPage = [9, 18, 27].includes(val) ? val : 9;
            // Persist preference
            localStorage.setItem('examsPerPage', state.pagination.perPage.toString());
            state.pagination.page = 1;
            applyPaginationAndRender();
        });
    }
    // Upcoming per-page select
    if (upcomingPerPageSelect) {
        upcomingPerPageSelect.value = state.upcomingPagination.perPage;
        upcomingPerPageSelect.addEventListener('change', () => {
            const val = parseInt(upcomingPerPageSelect.value, 10);
            state.upcomingPagination.perPage = [10, 20, 30, 50].includes(val) ? val : 10;
            try {
                localStorage.setItem(
                    'upcomingPerPage',
                    state.upcomingPagination.perPage.toString()
                );
            } catch (_) {}
            state.upcomingPagination.page = 1;
            applyUpcomingPaginationAndRender();
        });
    }
    if (firstPageBtn)
        firstPageBtn.addEventListener('click', () => {
            state.pagination.page = 1;
            applyPaginationAndRender();
        });
    if (prevPageBtn)
        prevPageBtn.addEventListener('click', () => {
            state.pagination.page = Math.max(1, state.pagination.page - 1);
            applyPaginationAndRender();
        });
    if (nextPageBtn)
        nextPageBtn.addEventListener('click', () => {
            const totalPages = Math.max(
                1,
                Math.ceil(state.pagination.total / state.pagination.perPage)
            );
            state.pagination.page = Math.min(totalPages, state.pagination.page + 1);
            applyPaginationAndRender();
        });
    if (lastPageBtn)
        lastPageBtn.addEventListener('click', () => {
            const totalPages = Math.max(
                1,
                Math.ceil(state.pagination.total / state.pagination.perPage)
            );
            state.pagination.page = totalPages;
            applyPaginationAndRender();
        });
    // Upcoming prev/next
    if (upcomingFirstPageBtn)
        upcomingFirstPageBtn.addEventListener('click', () => {
            state.upcomingPagination.page = 1;
            applyUpcomingPaginationAndRender();
        });
    if (upcomingPrevPageBtn)
        upcomingPrevPageBtn.addEventListener('click', () => {
            state.upcomingPagination.page = Math.max(1, state.upcomingPagination.page - 1);
            applyUpcomingPaginationAndRender();
        });
    if (upcomingNextPageBtn)
        upcomingNextPageBtn.addEventListener('click', () => {
            const totalPages = Math.max(
                1,
                Math.ceil(state.upcomingPagination.total / state.upcomingPagination.perPage)
            );
            state.upcomingPagination.page = Math.min(totalPages, state.upcomingPagination.page + 1);
            applyUpcomingPaginationAndRender();
        });
    if (upcomingLastPageBtn)
        upcomingLastPageBtn.addEventListener('click', () => {
            const totalPages = Math.max(
                1,
                Math.ceil(state.upcomingPagination.total / state.upcomingPagination.perPage)
            );
            state.upcomingPagination.page = totalPages;
            applyUpcomingPaginationAndRender();
        });

    // Missed per-page select
    if (missedPerPageSelect) {
        missedPerPageSelect.value = state.missedPagination.perPage;
        missedPerPageSelect.addEventListener('change', () => {
            const val = parseInt(missedPerPageSelect.value, 10);
            state.missedPagination.perPage = [9, 18, 27].includes(val) ? val : 9;
            try {
                localStorage.setItem('missedPerPage', state.missedPagination.perPage.toString());
            } catch (_) {}
            state.missedPagination.page = 1;
            applyMissedPaginationAndRender();
        });
    }
    // Missed prev/next
    if (missedFirstPageBtn)
        missedFirstPageBtn.addEventListener('click', () => {
            state.missedPagination.page = 1;
            applyMissedPaginationAndRender();
        });
    if (missedPrevPageBtn)
        missedPrevPageBtn.addEventListener('click', () => {
            state.missedPagination.page = Math.max(1, state.missedPagination.page - 1);
            applyMissedPaginationAndRender();
        });
    if (missedNextPageBtn)
        missedNextPageBtn.addEventListener('click', () => {
            const totalPages = Math.max(
                1,
                Math.ceil(state.missedPagination.total / state.missedPagination.perPage)
            );
            state.missedPagination.page = Math.min(totalPages, state.missedPagination.page + 1);
            applyMissedPaginationAndRender();
        });
    if (missedLastPageBtn)
        missedLastPageBtn.addEventListener('click', () => {
            const totalPages = Math.max(
                1,
                Math.ceil(state.missedPagination.total / state.missedPagination.perPage)
            );
            state.missedPagination.page = totalPages;
            applyMissedPaginationAndRender();
        });

    // Completed per-page select
    if (completedPerPageSelect) {
        completedPerPageSelect.value = state.completedPagination.perPage;
        completedPerPageSelect.addEventListener('change', () => {
            const val = parseInt(completedPerPageSelect.value, 10);
            state.completedPagination.perPage = [9, 18, 27].includes(val) ? val : 9;
            try {
                localStorage.setItem(
                    'completedPerPage',
                    state.completedPagination.perPage.toString()
                );
            } catch (_) {}
            state.completedPagination.page = 1;
            applyCompletedPaginationAndRender();
        });
    }
    // Completed prev/next
    if (completedFirstPageBtn)
        completedFirstPageBtn.addEventListener('click', () => {
            state.completedPagination.page = 1;
            applyCompletedPaginationAndRender();
        });
    if (completedPrevPageBtn)
        completedPrevPageBtn.addEventListener('click', () => {
            state.completedPagination.page = Math.max(1, state.completedPagination.page - 1);
            applyCompletedPaginationAndRender();
        });
    if (completedNextPageBtn)
        completedNextPageBtn.addEventListener('click', () => {
            const totalPages = Math.max(
                1,
                Math.ceil(state.completedPagination.total / state.completedPagination.perPage)
            );
            state.completedPagination.page = Math.min(
                totalPages,
                state.completedPagination.page + 1
            );
            applyCompletedPaginationAndRender();
        });
    if (completedLastPageBtn)
        completedLastPageBtn.addEventListener('click', () => {
            const totalPages = Math.max(
                1,
                Math.ceil(state.completedPagination.total / state.completedPagination.perPage)
            );
            state.completedPagination.page = totalPages;
            applyCompletedPaginationAndRender();
        });

    // Event Handlers (exposed to global scope for inline HTML)
    window.startExam = function (examId, flowId) {
        Swal.fire({
            title: 'Start Exam?',
            text: 'You are about to begin the exam. Ensure you have a stable connection. The timer will start immediately.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, start now!'
        }).then((result) => {
            if (result.isConfirmed) {
                const flowQuery = flowId ? `&flowId=${encodeURIComponent(flowId)}` : '';
                window.location.href = `/NewFolder/student/frontend/views/take_exam.php?id=${encodeURIComponent(examId)}${flowQuery}`;
            }
        });
    };

    // View detailed results for a completed exam
    window.viewResults = async function (examId) {
        try {
            if (!examId) throw new Error('Missing exam id');
            const res = await fetch(
                `/NewFolder/student/backend/api/exam_results.php?exam_id=${encodeURIComponent(examId)}`,
                {
                    credentials: 'include',
                    cache: 'no-store',
                    headers: { Accept: 'application/json' }
                }
            );
            const data = await res.json();
            if (!res.ok || !data || data.success === false) {
                throw new Error((data && data.message) || 'Failed to load results');
            }

            const totals = data.totals || { total: 0, correct: 0, wrong: 0, unanswered: 0 };
            const details = Array.isArray(data.details) ? data.details : [];
            const scorePct =
                data.score_percent != null
                    ? data.score_percent
                    : totals.total
                      ? Math.round((totals.correct * 100) / totals.total)
                      : 0;
            const canViewCorrect = !!data.can_view_correct;
            const availableUntil = data.results_available_at || data.available_until || null;

            const statBadges = `
              <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="badge bg-success">Correct: ${totals.correct}</span>
                <span class="badge bg-danger">Wrong: ${totals.wrong}</span>
                <span class="badge bg-secondary">Unanswered: ${totals.unanswered}</span>
                <span class="badge bg-primary">Score: ${scorePct}%</span>
              </div>`;

            let infoNote = '';
            if (!canViewCorrect && availableUntil) {
                const countdownId = `results-cd-${Date.now()}`;
                infoNote = `
                  <div class="alert alert-info py-2" role="alert">
                    Correct answers are hidden. They will be revealed in <strong id="${countdownId}">--:--:--</strong>.
                  </div>`;
                setTimeout(() => {
                    const countdownEl = document.getElementById(countdownId);
                    if (countdownEl) {
                        const targetTs = new Date(availableUntil).getTime();
                        const interval = setInterval(() => {
                            const now = new Date().getTime();
                            const distance = targetTs - now;
                            if (distance < 0) {
                                clearInterval(interval);
                                countdownEl.textContent = 'now!';
                                return;
                            }
                            const hours = Math.floor(
                                (distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60)
                            );
                            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                            countdownEl.textContent = `${hours}h ${minutes}m ${seconds}s`;
                        }, 1000);
                    }
                }, 100);
            } else if (!canViewCorrect) {
                infoNote = `
                  <div class="alert alert-info py-2" role="alert">
                    Correct answers are currently hidden.
                  </div>`;
            }

            const items = details
                .map((d, i) => {
                    const idx = i + 1;
                    const status = d.is_unanswered
                        ? '<span class="badge bg-secondary">Unanswered</span>'
                        : d.is_correct
                          ? '<span class="badge bg-success">Correct</span>'
                          : '<span class="badge bg-danger">Wrong</span>';
                    const correctList = (d.correct_answers || [])
                        .map(
                            (c) =>
                                `<li><strong>${c.option_key || ''}</strong> - ${c.option_text || ''}</li>`
                        )
                        .join('');
                    let studentAns = '<em>(no answer)</em>';
                    if (d.student_answer_id && Array.isArray(d.options) && d.options.length > 0) {
                        const chosenOption = d.options.find(
                            (opt) => opt.answer_id == d.student_answer_id
                        );
                        if (chosenOption && chosenOption.opt_text) {
                            studentAns = chosenOption.opt_text;
                        }
                    } else if (d.student_answer_text) {
                        studentAns = String(d.student_answer_text);
                    }
                    const showCorrect = canViewCorrect || !d.is_correct || d.is_unanswered;

                    return `<div class="border rounded p-3 mb-2">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                      <div><strong>Q${idx}.</strong> ${d.question_text || ''}</div>
                      <div>${status}</div>
                    </div>
                    <div class="small text-muted mb-1">Your answer: ${studentAns}</div>
                    ${showCorrect && correctList ? `<div class="small text-success mt-2">Correct answer(s):<ul class="mb-0 ps-3">${correctList}</ul></div>` : ''}
                </div>`;
                })
                .join('');

            await Swal.fire({
                title: 'Exam Results',
                html: `<div style="max-height:65vh; overflow:auto; text-align:left">${statBadges}${infoNote}${items || '<div class="text-muted">No details available.</div>'}</div>`,
                width: 900,
                confirmButtonText: 'Close'
            });
        } catch (e) {
            console.error('viewResults failed', e);
            try {
                await Swal.fire(
                    'Results Unavailable',
                    e.message || 'Failed to load results.',
                    'error'
                );
            } catch (_) {
                console.error(e.message || 'Failed to load results.');
            }
        }
    };

    // Restore previously hidden completed exam
    window.confirmRestoreExam = function (examId) {
        if (!examId) return;
        Swal.fire({
            title: 'Restore completed exam?',
            text: 'This will move the exam back to your completed list.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754', // green shade per UI guideline
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, restore it'
        }).then((result) => {
            if (result.isConfirmed) {
                restoreCompletedExam(examId);
            }
        });
    };

    // Restore completed exam
    async function restoreCompletedExam(examId) {
        try {
            const res = await fetch('/NewFolder/student/backend/api/restore_completed_exam.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ examId })
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || (data && data.success === false)) {
                throw new Error((data && data.message) || 'Failed to restore exam');
            }
            // Remove from hidden list and add back to completed list
            const index = state.completedHiddenAll.findIndex((it) => {
                const id = it.exam_id || it.id;
                return id === examId;
            });
            let restoredItem = null;
            if (index !== -1) {
                restoredItem = state.completedHiddenAll.splice(index, 1)[0];
            }
            // Ensure we have the item; if not present, try to create a stub from response
            if (!restoredItem && data && data.item) {
                restoredItem = data.item;
            }
            if (
                restoredItem &&
                !state.completedAll.some((it) => (it.exam_id || it.id) === examId)
            ) {
                state.completedAll.unshift(restoredItem);
            }
            applyCompletedFilterAndRender();
            initializePerformanceChart();
            Swal.fire({
                icon: 'success',
                title: 'Exam restored',
                text: 'The exam has been moved back to your completed list.',
                timer: 1500,
                showConfirmButton: false
            });
        } catch (e) {
            console.error('restoreCompletedExam failed', e);
            Swal.fire('Unable to restore', e.message || 'Failed to restore exam.', 'error');
        }
    }

    // Hide completed exam (soft-delete)
    window.confirmHideExam = function (examId) {
        if (!examId) return;
        Swal.fire({
            title: 'Hide completed exam?',
            text: 'This will remove the exam from your completed list. Your results will still be stored.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, hide it'
        }).then((result) => {
            if (result.isConfirmed) {
                hideCompletedExam(examId);
            }
        });
    };

    async function hideCompletedExam(examId) {
        try {
            const res = await fetch('/NewFolder/student/backend/api/hide_completed_exam.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ examId })
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || (data && data.success === false)) {
                throw new Error((data && data.message) || 'Failed to hide exam');
            }
            // Remove exam from local state and move it to hidden list
            const removedItemIndex = state.completedAll.findIndex((it) => {
                const id = it.exam_id || it.id;
                return id === examId;
            });
            let removedItem = null;
            if (removedItemIndex !== -1) {
                removedItem = state.completedAll[removedItemIndex];
                state.completedAll.splice(removedItemIndex, 1);
            }
            // Push to hidden list if not already present (ensures UI reflects change without reload)
            if (
                removedItem &&
                !state.completedHiddenAll.some((it) => (it.exam_id || it.id) === examId)
            ) {
                state.completedHiddenAll.unshift(removedItem);
            }
            applyCompletedFilterAndRender();
            initializePerformanceChart();
            Swal.fire({
                icon: 'success',
                title: 'Exam hidden',
                text: 'The exam has been removed from your completed list.',
                timer: 1500,
                showConfirmButton: false
            });
        } catch (e) {
            console.error('hideCompletedExam failed', e);
            Swal.fire('Unable to hide', e.message || 'Failed to hide exam.', 'error');
        }
    }

    // Tab Switching Logic

    function normalize(str) {
        return (str || '').toLowerCase().trim();
    }

    function filterBySearch(items) {
        const q = normalize(searchInput ? searchInput.value : '');
        if (!q) return items;
        return items.filter((it) => {
            const name = normalize(it.name || it.title || '');
            const course = normalize(it.course || '');
            return name.includes(q) || course.includes(q);
        });
    }

    function renderFilteredUpcoming() {
        const items = filterBySearch(state.upcomingAll);
        state.upcomingFiltered = items;
        state.upcomingPagination.total = items.length;
        applyUpcomingPaginationAndRender();
    }

    function applyUpcomingPaginationAndRender() {
        const perPage = state.upcomingPagination.perPage;
        let page = state.upcomingPagination.page;
        const total = state.upcomingPagination.total;
        const totalPages = Math.max(1, Math.ceil(total / perPage));
        if (page > totalPages) page = totalPages;
        if (page < 1) page = 1;
        state.upcomingPagination.page = page;

        const start = (page - 1) * perPage;
        const end = Math.min(start + perPage, total);
        const slice = state.upcomingFiltered.slice(start, end);

        renderCards('upcomingCards', slice);

        if (upcomingPageRangeLabel)
            upcomingPageRangeLabel.textContent = total
                ? `Showing ${start + 1} to ${end} of ${total} entries`
                : 'Showing 0 to 0 of 0 entries';

        if (upcomingFirstPageBtn) upcomingFirstPageBtn.disabled = page <= 1;
        if (upcomingPrevPageBtn) upcomingPrevPageBtn.disabled = page <= 1;
        if (upcomingNextPageBtn) upcomingNextPageBtn.disabled = page >= totalPages;
        if (upcomingLastPageBtn) upcomingLastPageBtn.disabled = page >= totalPages;
    }

    function applyViewMode(tabId) {
        if (tabId === 'upcoming') {
            const grid = document.getElementById('upcomingCards');
            const table = document.getElementById('upcomingTableCard');
            if (grid) grid.classList.toggle('d-none', state.viewMode === 'list');
            if (table) table.classList.toggle('d-none', state.viewMode === 'grid');
            // Ensure pagination UI reflects current view & data
            applyUpcomingPaginationAndRender();
        } else if (tabId === 'missed') {
            const grid = document.getElementById('missedCards');
            const table = document.getElementById('missedTableCard');
            if (grid) grid.classList.toggle('d-none', state.viewMode === 'list');
            if (table) table.classList.toggle('d-none', state.viewMode === 'grid');
            // Ensure pagination UI reflects current view & data
            applyMissedPaginationAndRender();
        }
    }

    function renderFilteredMissed() {
        const items = filterBySearch(state.missedAll);
        state.missedFiltered = items;
        state.missedPagination.total = items.length;
        applyMissedPaginationAndRender();
    }

    function applyMissedPaginationAndRender() {
        const perPage = state.missedPagination.perPage;
        let page = state.missedPagination.page;
        const total = state.missedPagination.total;
        const totalPages = Math.max(1, Math.ceil(total / perPage));
        if (page > totalPages) page = totalPages;
        if (page < 1) page = 1;
        state.missedPagination.page = page;

        const start = (page - 1) * perPage;
        const end = Math.min(start + perPage, total);
        const slice = state.missedFiltered.slice(start, end);

        const grid = document.getElementById('missedCards');
        const tbody = document.getElementById('missedExamsBody');
        if (state.viewMode === 'grid' && grid) {
            renderMissedCards(slice);
        } else if (tbody) {
            if (!slice.length) {
                setBodyMessage('missedExamsBody', 5, 'No missed exams.');
            } else {
                tbody.innerHTML = slice
                    .map((item) => {
                        const name = item.name || item.title || 'Untitled Exam';
                        const course = item.course || '-';
                        const availableFrom = item.available_from || item.start_time || null;
                        const availableUntil = item.available_until || item.end_time || null;
                        const duration = minutesToText(item.duration_minutes);
                        return `<tr>
                            <td><strong>${name}</strong>${buildMetaRow(item)}</td>
                            <td>${course}</td>
                            <td>${formatDT(availableFrom)}</td>
                            <td>${formatDT(availableUntil)}</td>
                            <td>${duration}</td>
                        </tr>`;
                    })
                    .join('');
            }
        }

        if (missedPageRangeLabel)
            missedPageRangeLabel.textContent = total
                ? `Showing ${start + 1} to ${end} of ${total} entries`
                : 'Showing 0 to 0 of 0 entries';

        if (missedFirstPageBtn) missedFirstPageBtn.disabled = page <= 1;
        if (missedPrevPageBtn) missedPrevPageBtn.disabled = page <= 1;
        if (missedNextPageBtn) missedNextPageBtn.disabled = page >= totalPages;
        if (missedLastPageBtn) missedLastPageBtn.disabled = page >= totalPages;
    }

    // Update filters on typing (debounced)
    let searchDebounce = null;
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(() => {
                const activeTab = document.querySelector('.tab.active')?.getAttribute('data-tab');
                if (activeTab === 'available') applyAvailableFilters();
                else if (activeTab === 'upcoming') renderFilteredUpcoming();
                else if (activeTab === 'missed') renderFilteredMissed();
            }, 300);
        });
    }

    // (removed duplicate activateTab and legacy restore to avoid recursion)

    if (!window.__examsTabListenersInstalled) {
        tabs.forEach((tab) => {
            tab.addEventListener('click', function () {
                const tabId = this.getAttribute('data-tab');
                activateTab(tabId);
            });
        });
        window.__examsTabListenersInstalled = true;
    }

    // Wire Completed tab filter buttons
    function setCompletedActive(btn) {
        [btnCompletedAll, btnCompletedCurrent, btnCompletedLast, btnCompletedHidden].forEach(
            (b) => {
                if (!b) return;
                if (b === btn) b.classList.add('active');
                else b.classList.remove('active');
            }
        );
    }
    if (btnCompletedAll)
        btnCompletedAll.addEventListener('click', () => {
            state.completedFilter = 'all';
            try {
                localStorage.setItem('completedFilter', state.completedFilter);
            } catch (_) {}
            setCompletedActive(btnCompletedAll);
            applyCompletedFilterAndRender();
            initializePerformanceChart();
        });
    if (btnCompletedCurrent)
        btnCompletedCurrent.addEventListener('click', () => {
            state.completedFilter = 'current';
            try {
                localStorage.setItem('completedFilter', state.completedFilter);
            } catch (_) {}
            setCompletedActive(btnCompletedCurrent);
            applyCompletedFilterAndRender();
            initializePerformanceChart();
        });
    if (btnCompletedLast)
        btnCompletedLast.addEventListener('click', () => {
            state.completedFilter = 'last';
            try {
                localStorage.setItem('completedFilter', state.completedFilter);
            } catch (_) {}
            setCompletedActive(btnCompletedLast);
            applyCompletedFilterAndRender();
            initializePerformanceChart();
        });

    // Hidden Completed Exams filter
    if (btnCompletedHidden)
        btnCompletedHidden.addEventListener('click', async () => {
            state.completedFilter = 'hidden';
            try {
                localStorage.setItem('completedFilter', state.completedFilter);
            } catch (_) {}
            setCompletedActive(btnCompletedHidden);
            if (!state.completedHiddenAll.length) {
                await loadHiddenExams();
            } else {
                // Simply re-apply current filter to reflect existing hidden list
                applyCompletedFilterAndRender();
            }
            initializePerformanceChart();
        });

    // Render Results Tab
    function renderResults() {
        const container = document.getElementById('resultsCards');
        if (!container) {
            console.warn('[Exams] Results container not found');
            return;
        }

        console.log(`[Exams] Rendering ${state.resultsAll.length} results`);

        if (!state.resultsAll.length) {
            container.innerHTML = `
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Results Available</h5>
                        <p class="text-muted">Results will appear here when they are released by your instructors according to their schedule.</p>
                        <small class="text-muted">Check back later or contact your instructor for more information.</small>
                    </div>
                </div>
            </div>
        `;
            return;
        }

        container.innerHTML = state.resultsAll
            .map((exam) => {
                const score = exam.score !== null ? `${exam.score}%` : 'Pending';
                const scoreClass =
                    exam.score !== null
                        ? exam.score >= 75
                            ? 'text-success'
                            : exam.score >= 50
                              ? 'text-warning'
                              : 'text-danger'
                        : 'text-muted';
                const percentile = exam.percentile ? `${exam.percentile}th percentile` : 'N/A';
                const classAvg = exam.class_average ? `${exam.class_average}%` : 'N/A';

                return `
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card exam-result-card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 text-truncate">${exam.title || 'Untitled Exam'}</h6>
                        <span class="badge bg-success">Result</span>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-6">
                                <div class="text-center">
                                    <div class="h4 ${scoreClass} mb-1">${score}</div>
                                    <small class="text-muted">Your Score</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="text-center">
                                    <div class="h6 text-info mb-1">${classAvg}</div>
                                    <small class="text-muted">Class Average</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-2">
                            <small class="text-muted">Course:</small>
                            <div class="fw-semibold">${exam.course_code || 'Unknown'}</div>
                        </div>
                        
                        <div class="mb-2">
                            <small class="text-muted">Date Taken:</small>
                            <div>${exam.completed_at ? new Date(exam.completed_at).toLocaleDateString() : 'N/A'}</div>
                        </div>
                        
                        <div class="mb-3">
                            <small class="text-muted">Class Ranking:</small>
                            <div>${percentile}</div>
                        </div>
                        
                        ${
                            exam.score !== null
                                ? `
                            <div class="progress mb-2" style="height: 8px;">
                                <div class="progress-bar ${exam.score >= 75 ? 'bg-success' : exam.score >= 50 ? 'bg-warning' : 'bg-danger'}" 
                                     style="width: ${exam.score}%"></div>
                            </div>
                        `
                                : ''
                        }
                    </div>
                    <div class="card-footer bg-transparent">
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                ${exam.duration ? `${exam.duration} min` : 'N/A'}
                            </small>
                            <div class="btn-group" role="group">
                                ${
                                    exam.can_view_details
                                        ? `
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewExamDetails('${exam.id}')">
                                        <i class="fas fa-eye me-1"></i> Details
                                    </button>
                                `
                                        : ''
                                }
                                <button class="btn btn-sm btn-outline-danger" onclick="confirmHideResult('${exam.id}')" title="Hide this result">
                                    <i class="fas fa-trash me-1"></i> Hide
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
            })
            .join('');
    }

    // Update Performance Summary
    function updatePerformanceSummary() {
        if (!state.resultsAll.length) return;

        const scores = state.resultsAll
            .filter((exam) => exam.score !== null)
            .map((exam) => exam.score);
        const percentiles = state.resultsAll
            .filter((exam) => exam.percentile !== null)
            .map((exam) => exam.percentile);

        // Calculate overall average
        const overallAvg = scores.length
            ? Math.round(scores.reduce((a, b) => a + b, 0) / scores.length)
            : 0;
        const overallAvgEl = document.getElementById('overallAverage');
        if (overallAvgEl) overallAvgEl.textContent = scores.length ? `${overallAvg}%` : '--';

        // Calculate average percentile
        const avgPercentile = percentiles.length
            ? Math.round(percentiles.reduce((a, b) => a + b, 0) / percentiles.length)
            : 0;
        const classRankingEl = document.getElementById('classRanking');
        if (classRankingEl)
            classRankingEl.textContent = percentiles.length ? `${avgPercentile}th` : '--';

        // Calculate improvement trend (last 5 vs previous 5)
        const trendElement = document.getElementById('improvementTrend');
        if (!trendElement) return;

        if (scores.length >= 2) {
            const recent = scores.slice(-Math.min(5, Math.floor(scores.length / 2)));
            const previous = scores.slice(0, Math.min(5, Math.floor(scores.length / 2)));

            const recentAvg = recent.reduce((a, b) => a + b, 0) / recent.length;
            const previousAvg = previous.reduce((a, b) => a + b, 0) / previous.length;
            const trend = recentAvg - previousAvg;

            if (trend > 0) {
                trendElement.textContent = `+${Math.round(trend)}%`;
                trendElement.className = 'text-success mb-1';
            } else if (trend < 0) {
                trendElement.textContent = `${Math.round(trend)}%`;
                trendElement.className = 'text-danger mb-1';
            } else {
                trendElement.textContent = '0%';
                trendElement.className = 'text-muted mb-1';
            }
        } else {
            trendElement.textContent = '--';
            trendElement.className = 'text-muted mb-1';
        }
    }

    // View exam details function
    async function viewExamDetails(examId) {
        if (!examId) {
            console.error('[Exams] viewExamDetails: Missing examId');
            return;
        }

        // Show loading state
        if (window.Swal) {
            Swal.fire({
                title: 'Loading Results...',
                text: 'Please wait while we fetch your exam details',
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        }

        try {
            // Fetch detailed exam results from API
            const response = await fetch(
                `/NewFolder/student/backend/api/exam_results.php?exam_id=${encodeURIComponent(examId)}`,
                {
                    method: 'GET',
                    credentials: 'include',
                    headers: {
                        Accept: 'application/json'
                    }
                }
            );

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.message || 'Failed to load exam results');
            }

            // Display results in a modal
            displayExamResultsModal(data);
        } catch (error) {
            console.error('[Exams] Error loading exam details:', error);
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Error Loading Results',
                    text: error.message || 'Unable to load exam details. Please try again later.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
        }
    }

    // Display exam results in a detailed modal
    function displayExamResultsModal(data) {
        const {
            score_percent,
            totals,
            details,
            can_view_correct,
            available_until,
            results_available_at
        } = data;
        const { total, correct, wrong, unanswered } = totals;

        // Build questions HTML
        let questionsHtml = '';
        details.forEach((q, index) => {
            const questionNum = index + 1;
            const isCorrect = q.is_correct;
            const isUnanswered = q.is_unanswered;
            const questionType = q.type || 'multiple_choice';

            // Determine status badge
            let statusBadge = '';
            if (isUnanswered) {
                statusBadge = '<span class="badge bg-secondary">Unanswered</span>';
            } else if (isCorrect) {
                statusBadge =
                    '<span class="badge bg-success"><i class="fas fa-check me-1"></i>Correct</span>';
            } else if (
                questionType.toLowerCase() === 'essay' ||
                questionType.toLowerCase() === 'text' ||
                questionType.toLowerCase() === 'open_ended'
            ) {
                statusBadge = '<span class="badge bg-info">Requires Grading</span>';
            } else {
                statusBadge =
                    '<span class="badge bg-danger"><i class="fas fa-times me-1"></i>Incorrect</span>';
            }

            // Build options HTML
            let optionsHtml = '';
            if (q.options && q.options.length > 0) {
                optionsHtml = '<div class="mt-3">';
                q.options.forEach((opt) => {
                    const isStudentAnswer = opt.answer_id === q.student_answer_id;
                    const isCorrectAnswer = can_view_correct && opt.is_correct === 1;

                    let optionClass = 'list-group-item';
                    let optionIcon = '';

                    if (isStudentAnswer && isCorrectAnswer) {
                        optionClass += ' list-group-item-success border-success';
                        optionIcon = '<i class="fas fa-check-circle text-success me-2"></i>';
                    } else if (isStudentAnswer && !isCorrectAnswer) {
                        optionClass += ' list-group-item-danger border-danger';
                        optionIcon = '<i class="fas fa-times-circle text-danger me-2"></i>';
                    } else if (isCorrectAnswer) {
                        optionClass += ' list-group-item-success border-success';
                        optionIcon = '<i class="fas fa-check-circle text-success me-2"></i>';
                    } else if (isStudentAnswer) {
                        optionClass += ' list-group-item-warning border-warning';
                        optionIcon = '<i class="fas fa-arrow-right text-warning me-2"></i>';
                    }

                    optionsHtml += `
                    <div class="${optionClass}">
                        <div class="d-flex align-items-start">
                            <strong class="me-2">${opt.opt_key}.</strong>
                            <div class="flex-grow-1">${opt.opt_text}</div>
                            ${optionIcon}
                        </div>
                    </div>
                `;
                });
                optionsHtml += '</div>';
            }

            // Show student's text response if applicable
            let textResponseHtml = '';
            if (q.student_answer_text && q.student_answer_text.trim()) {
                textResponseHtml = `
                <div class="mt-3">
                    <strong>Your Answer:</strong>
                    <div class="border rounded p-3 bg-light mt-2">
                        ${q.student_answer_text}
                    </div>
                </div>
            `;
            }

            // Show correct answer explanation if available
            let correctAnswerHtml = '';
            if (can_view_correct && q.correct_answers && q.correct_answers.length > 0) {
                const correctTexts = q.correct_answers
                    .map((ca) => `<strong>${ca.option_key}.</strong> ${ca.option_text}`)
                    .join('<br>');
                correctAnswerHtml = `
                <div class="mt-3 p-3 bg-success bg-opacity-10 border border-success rounded">
                    <strong class="text-success"><i class="fas fa-lightbulb me-1"></i>Correct Answer:</strong>
                    <div class="mt-2">${correctTexts}</div>
                </div>
            `;
            } else if (q.answers_redacted) {
                let availableMsg = 'the exam window closes';
                if (results_available_at) {
                    availableMsg = new Date(results_available_at).toLocaleString();
                } else if (available_until) {
                    availableMsg = new Date(available_until).toLocaleString();
                }

                correctAnswerHtml = `
                <div class="mt-3 p-3 bg-warning bg-opacity-10 border border-warning rounded">
                    <small class="text-muted">
                        <i class="fas fa-lock me-1"></i>
                        Correct answers will be available after ${availableMsg}.
                    </small>
                </div>
            `;
            }

            questionsHtml += `
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Question ${questionNum}</h6>
                    ${statusBadge}
                </div>
                <div class="card-body">
                    <p class="fw-semibold">${q.question_text}</p>
                    ${optionsHtml}
                    ${textResponseHtml}
                    ${correctAnswerHtml}
                </div>
            </div>
        `;
        });

        // Build summary HTML
        const summaryHtml = `
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <h3 class="text-primary mb-1">${score_percent}%</h3>
                        <small class="text-muted">Final Score</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <h3 class="text-success mb-1">${correct}</h3>
                        <small class="text-muted">Correct</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <h3 class="text-danger mb-1">${wrong}</h3>
                        <small class="text-muted">Incorrect</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <h3 class="text-secondary mb-1">${unanswered}</h3>
                        <small class="text-muted">Unanswered</small>
                    </div>
                </div>
            </div>
        </div>
    `;

        // Display in SweetAlert modal with custom HTML
        if (window.Swal) {
            Swal.fire({
                title: 'Exam Results',
                html: `
                <div style="max-height: 70vh; overflow-y: auto; text-align: left;">
                    ${summaryHtml}
                    <h5 class="mb-3">Question Breakdown</h5>
                    ${questionsHtml}
                </div>
            `,
                width: '90%',
                showCloseButton: true,
                showConfirmButton: true,
                confirmButtonText: 'Close',
                customClass: {
                    popup: 'exam-results-modal',
                    htmlContainer: 'p-0'
                }
            });
        } else {
            // Fallback for browsers without SweetAlert
            console.log(
                `Exam Results:\nScore: ${score_percent}%\nCorrect: ${correct}/${total}\nWrong: ${wrong}\nUnanswered: ${unanswered}`
            );
        }
    }

    // Confirm hide exam from completed tab
    function confirmHideExam(examId) {
        if (window.Swal) {
            Swal.fire({
                title: 'Hide Exam?',
                text: 'This will hide the exam from your completed list. Your grades and performance data will be preserved.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, hide it',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    hideExam(examId, 'completed');
                }
            });
        } else {
            // Fallback removed
            return;
        }
    }

    // Confirm hide result from results tab
    function confirmHideResult(examId) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Hide Result?',
                text: 'This will hide the result from your results list. Your grades and performance data will be preserved.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, hide it',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    hideExam(examId, 'results');
                }
            });
        }
    }

    // Confirm restore exam (for hidden view)
    function confirmRestoreExam(examId) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Restore Exam?',
                text: 'This will make the exam visible in your completed and results lists again.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, restore it',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    restoreExam(examId);
                }
            });
        }
    }

    // Hide exam function
    async function hideExam(examId, source) {
        try {
            const response = await fetch('/NewFolder/student/backend/api/hide_exam.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    exam_id: examId,
                    action: 'hide'
                })
            });

            const data = await response.json();

            if (data.success) {
                // Show success message
                if (window.Swal) {
                    Swal.fire({
                        title: 'Hidden!',
                        text: `The ${source === 'results' ? 'result' : 'exam'} has been hidden from your list.`,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }

                // Refresh the current tab
                const activeTab = document.querySelector('.tab.active')?.getAttribute('data-tab');
                if (activeTab === 'completed') {
                    applyCompletedFilterAndRender();
                } else if (activeTab === 'results') {
                    // Remove from results array and re-render
                    state.resultsAll = state.resultsAll.filter(
                        (exam) => exam.id !== examId && exam.exam_id !== examId
                    );
                    renderResults();
                    updatePerformanceSummary();
                }
            } else {
                throw new Error(data.message || 'Failed to hide exam');
            }
        } catch (error) {
            console.error('Error hiding exam:', error);
            if (window.Swal) {
                Swal.fire({
                    title: 'Error',
                    text: 'Failed to hide the exam. Please try again.',
                    icon: 'error'
                });
            } else {
                console.error('Failed to hide the exam. Please try again.');
            }
        }
    }

    // Restore exam function
    async function restoreExam(examId) {
        try {
            const response = await fetch('/NewFolder/student/backend/api/hide_exam.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    exam_id: examId,
                    action: 'restore'
                })
            });

            const data = await response.json();

            if (data.success) {
                // Show success message
                if (window.Swal) {
                    Swal.fire({
                        title: 'Restored!',
                        text: 'The exam has been restored to your lists.',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }

                // Refresh the completed tab (hidden view)
                applyCompletedFilterAndRender();
            } else {
                throw new Error(data.message || 'Failed to restore exam');
            }
        } catch (error) {
            console.error('Error restoring exam:', error);
            if (window.Swal) {
                Swal.fire({
                    title: 'Error',
                    text: 'Failed to restore the exam. Please try again.',
                    icon: 'error'
                });
            } else {
                console.error('Failed to restore the exam. Please try again.');
            }
        }
    }

    // State for performance chart visibility
    let lastCompletedCount = 0;

    // Load progression data (locked exams, pass rates, etc.)
    async function loadProgressionData() {
        debugLog('PROGRESSION', 'Loading progression data...');
        try {
            const response = await fetch(
                '/NewFolder/student/backend/api/exam_progression.php?action=overview'
            );
            debugLog('PROGRESSION', `Overview response status: ${response.status}`);

            const data = await response.json();
            debugLog('PROGRESSION', 'Overview data received', data);

            if (data.success) {
                state.progressionOverview = data.overview;
                debugLog('PROGRESSION', 'Overview loaded successfully', data.overview);

                // Update difficulty button lock states
                updateDifficultyLockStates();
            } else {
                errorLog('PROGRESSION', 'Overview API returned success=false', data);
            }

            // Load locked exams list
            const lockedResponse = await fetch(
                '/NewFolder/student/backend/api/exam_progression.php?action=locked_exams'
            );
            debugLog('PROGRESSION', `Locked exams response status: ${lockedResponse.status}`);

            const lockedData = await lockedResponse.json();
            debugLog('PROGRESSION', 'Locked exams data received', lockedData);

            if (lockedData.success) {
                state.lockedExams = lockedData.locked_exams;
                debugLog('PROGRESSION', 'Locked exams loaded successfully', {
                    count: lockedData.locked_exams.length
                });
            } else {
                errorLog('PROGRESSION', 'Locked exams API returned success=false', lockedData);
            }
        } catch (error) {
            errorLog('PROGRESSION', 'Failed to load progression data', error);
        }
    }

    // Update difficulty button visual states based on lock status
    function updateDifficultyLockStates() {
        debugLog('PROGRESSION', 'Updating difficulty lock states...');

        if (!state.progressionOverview) {
            errorLog('PROGRESSION', 'Cannot update lock states - progressionOverview is null');
            return;
        }

        const difficultyMap = {
            easy: 'diff-easy',
            medium: 'diff-medium',
            hard: 'diff-hard',
            expert: 'diff-expert'
        };

        Object.keys(difficultyMap).forEach((difficulty) => {
            const buttonId = difficultyMap[difficulty];
            const button = document.getElementById(buttonId);

            if (!button) {
                errorLog('PROGRESSION', `Button not found: ${buttonId}`);
                return;
            }

            if (state.progressionOverview[difficulty]) {
                const levelInfo = state.progressionOverview[difficulty];
                debugLog('PROGRESSION', `Processing ${difficulty}`, {
                    unlocked: levelInfo.unlocked
                });

                if (!levelInfo.unlocked) {
                    // Add locked styling
                    button.classList.add('locked');
                    button.style.opacity = '0.5';
                    button.style.cursor = 'not-allowed';

                    // Add lock icon if not present
                    if (!button.querySelector('.fa-lock')) {
                        const lockIcon = document.createElement('i');
                        lockIcon.className = 'fas fa-lock ms-1';
                        lockIcon.style.fontSize = '0.75rem';
                        button.appendChild(lockIcon);
                        debugLog('PROGRESSION', `Added lock icon to ${difficulty}`);
                    }
                } else {
                    // Remove locked styling
                    button.classList.remove('locked');
                    button.style.opacity = '1';
                    button.style.cursor = 'pointer';

                    // Remove lock icon if present
                    const lockIcon = button.querySelector('.fa-lock');
                    if (lockIcon) {
                        lockIcon.remove();
                        debugLog('PROGRESSION', `Removed lock icon from ${difficulty}`);
                    }
                }
            } else {
                errorLog('PROGRESSION', `No progression data for ${difficulty}`);
            }
        });

        debugLog('PROGRESSION', 'Lock states updated successfully');
    }

    // Check if an exam is locked
    function isExamLocked(examId) {
        return state.lockedExams.some((locked) => locked.exam_id == examId);
    }

    // Get lock info for an exam
    function getExamLockInfo(examId) {
        return state.lockedExams.find((locked) => locked.exam_id == examId);
    }

    // Initial Load with persisted tab & filter (skip while in cards-only mode)
    try {
        const initialTab = localStorage.getItem('examsActiveTab') || 'available';
        applyCompletedFilterButtons();
        if (!state.cardsMode) activateTab(initialTab);
    } catch (_) {
        if (!state.cardsMode) activateTab('available');
    }

    // Auto-refresh interval (1 second)
    setInterval(() => {
        const activeTab = document.querySelector('.tab.active')?.getAttribute('data-tab');
        if (activeTab && ['available', 'upcoming', 'missed'].includes(activeTab)) {
            // Poll silently to update exams without refreshing the page
            loadExams(activeTab, true);
        }
    }, 1000);

    // ----- Instructor banner (Resources-style) -----
    async function loadStudentSectionsForExams() {
        try {
            const skeletonRow = document.getElementById('sectionCourseGridExams');
            if (skeletonRow) {
                skeletonRow.innerHTML = `
                    <div class="banner-card skeleton fade-slide-in"><div class="banner-header"></div><div class="banner-footer mt-auto border-top pt-2"><button type="button" class="btn btn-light btn-sm w-100" disabled>Loading…</button></div></div>
                    <div class="banner-card skeleton fade-slide-in"><div class="banner-header"></div><div class="banner-footer mt-auto border-top pt-2"><button type="button" class="btn btn-light btn-sm w-100" disabled>Loading…</button></div></div>
                `;
            }
            const res = await fetch('/NewFolder/student/backend/api/sections.php', {
                credentials: 'include',
                cache: 'no-store',
                headers: { Accept: 'application/json' }
            });
            const data = await res.json();
            if (!res.ok || !data || data.success === false)
                throw new Error('Failed to load sections');
            const items = Array.isArray(data.sections) ? data.sections : [];
            renderSectionCourseGridExams(items);
        } catch (e) {
            console.error('[Exams] loadStudentSectionsForExams failed', e);
        }
    }

    function gradientFor(name) {
        const colors = [
            ['#3b82f6', '#1d4ed8'],
            ['#10b981', '#059669'],
            ['#f59e0b', '#d97706'],
            ['#ef4444', '#dc2626'],
            ['#8b5cf6', '#7c3aed']
        ];
        const idx =
            Math.abs((name || 'X').split('').reduce((a, c) => a + c.charCodeAt(0), 0)) %
            colors.length;
        const [a, b] = colors[idx];
        return `linear-gradient(135deg, ${a} 0%, ${b} 100%)`;
    }

    function renderSectionCourseGridExams(sections) {
        const row = document.getElementById('sectionCourseGridExams');
        if (!row) return;

        const cardsHtml = (sections || [])
            .map((s) => {
                let instructorName = 'No Instructor';
                let initials = 'NA';
                let fid = 0;
                if (Array.isArray(s.instructors) && s.instructors.length > 0) {
                    const first = s.instructors[0];
                    instructorName = first && first.name ? first.name : instructorName;
                    fid = first && first.id ? Number(first.id) : 0;
                }
                const parts = (instructorName || '').split(' ').filter(Boolean);
                if (parts.length === 1) initials = parts[0].substring(0, 2).toUpperCase();
                else if (parts.length > 1)
                    initials = (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
                const subject = s.subject || 'No Subject';
                return `
            <div class="banner-card" data-id="${Number(s.id) || 0}" data-fid="${fid}">
              <div class="banner-header">
                <div class="flex-grow-1 me-2">
                  <div class="banner-title" style="font-size: 1.1rem;">${instructorName}</div>
                  <div class="banner-sub small opacity-75">${subject}</div>
                </div>
                <div class="banner-avatar">${initials}</div>
              </div>
              <div class="banner-footer mt-auto border-top pt-2">
                <button type="button" class="btn btn-light btn-sm w-100" title="Open Exams">
                  <i class="fas fa-play-circle me-2"></i> Open Exams
                </button>
              </div>
            </div>`;
            })
            .join('');
        row.innerHTML = cardsHtml;
        try {
            const practiceBtn = row.querySelector('.banner-card .btn[title="Open Practice"]');
            if (practiceBtn) {
                const card = practiceBtn.closest('.banner-card');
                if (card) card.remove();
            }
        } catch (_) {}
        row.querySelectorAll('.banner-card[data-fid] .btn').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const card = btn.closest('.banner-card');
                const fidAttr = card?.getAttribute('data-fid');
                const fidVal = parseInt(fidAttr || '0', 10) || 0;
                state.filterFacultyId = fidVal > 0 ? fidVal : undefined;
                const titleEl = card?.querySelector('.banner-title');
                state.selectedInstructorName = titleEl ? titleEl.textContent.trim() : '';
                showOriginalExamsContent();
                activateTab('available');
            });
        });
    }

    function hideOriginalExamsContent() {
        document.querySelector('.tab-container-wrapper')?.classList.add('d-none');
        ['available', 'upcoming', 'missed', 'completed'].forEach((t) => {
            document.getElementById(`${t}-tab`)?.classList.add('d-none');
        });
    }
    function showOriginalExamsContent() {
        document.querySelector('.tab-container-wrapper')?.classList.remove('d-none');
        ['available', 'upcoming', 'missed', 'completed'].forEach((t) => {
            document.getElementById(`${t}-tab`)?.classList.remove('d-none');
        });
        const banner = document.getElementById('courseCardsHomeExams');
        if (banner) banner.classList.add('mb-2');
        const cardsHome = document.getElementById('courseCardsHomeExams');
        if (cardsHome) cardsHome.classList.add('d-none');
        document.getElementById('courseCardsHomeExams')?.classList.add('d-none');
        const backContainer = document.getElementById('backButtonContainerExams');
        const backBtn = document.getElementById('backToSectionsBtnExams');
        if (backContainer && backBtn) {
            backContainer.classList.remove('d-none');
            const newBtn = backBtn.cloneNode(true);
            backBtn.parentNode.replaceChild(newBtn, backBtn);
            newBtn.addEventListener('click', (e) => {
                e.preventDefault();
                state.filterFacultyId = undefined;
                hideOriginalExamsContent();
                const home = document.getElementById('courseCardsHomeExams');
                if (home) home.classList.remove('d-none');
                // optional: clear grid/list contents
                document.getElementById('availableCards')?.classList.remove('d-none');
            });
        }
    }
});
