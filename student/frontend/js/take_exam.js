(function () {
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

    // Defensive DOM helpers
    const setText = (sel, text) => {
        const el = $(sel);
        if (el) el.textContent = text;
    };
    const setWidth = (sel, v) => {
        const el = $(sel);
        if (el) el.style.width = v;
    };
    const addClass = (sel, ...cls) => {
        const el = $(sel);
        if (el) el.classList.add(...cls);
    };
    const removeClass = (sel, ...cls) => {
        const el = $(sel);
        if (el) el.classList.remove(...cls);
    };
    const toggleClass = (sel, cls, flag) => {
        const el = $(sel);
        if (el) el.classList.toggle(cls, flag);
    };

    const state = {
        examId: window.__EXAM_ID__ || '',
        sessionId: '',
        title: '',
        course: '',
        durationSec: 0,
        endTs: 0,
        questions: [],
        idx: 0,
        answers: {}, // { qid: {answer: ['A'], timeSpent: 0, answeredAt: timestamp} }
        review: {}, // { qid: true }
        timerHandle: null,
        questionTimerHandle: null,
        questionStartTime: 0,
        questionTimeLimit: 0, // seconds per question (0 = disabled/unlimited)
        answeredQuestions: new Set(),
        unansweredQuestions: new Set(), // questions that timed out without an answer
        shownTips: new Set(), // track which questions already showed the last-10s tip
        violationCount: 0,
        terminated: false,
        terminatedPending: false,
        modalOpen: false,
        blurTimer: null,
        lockHeartbeatHandle: null,
        deviceId: '',
        lockFailures: 0,
        examFinished: false,
        offline: false
    };

    // Intercept the header back link so it uses the SweetAlert guard instead of the native browser prompt
    (function bindBackLinkExitGuard() {
        const backLink = document.getElementById('examBackLink');
        if (!backLink) return;
        backLink.addEventListener('click', function (e) {
            e.preventDefault();
            const target =
                this.dataset.exitTarget ||
                this.getAttribute('href') ||
                '/NewFolder/student/frontend/views/exams.php';
            const navigate = () => {
                window.location.href = target;
            };
            if (typeof window.__examExitConfirm === 'function') {
                window.__examExitConfirm(navigate);
            } else {
                navigate();
            }
        });
    })();

    const fmtTime = (sec) => {
        sec = Math.max(0, Math.floor(sec));
        const h = Math.floor(sec / 3600);
        const m = Math.floor((sec % 3600) / 60);
        const s = sec % 60;
        if (h > 0) {
            return `${String(h)}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
        }

        // Expose a safe auto-submit entry point for guards (policy threshold)
        window.examAutoSubmit = async function (termination = false) {
            try {
                // Prevent duplicate submits
                if (state.examFinished) return;
                state.examFinished = true;

                // Log policy-triggered auto-submit with termination flag
                const eventType = termination ? 'auto_submit_termination' : 'auto_submit_threshold';
                const reason = termination ? 'policy_violation_termination' : 'policy_threshold';
                try {
                    fetch('/NewFolder/student/backend/api/exam_events.php', {
                        method: 'POST',
                        credentials: 'include',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            type: eventType,
                            exam_id: state.examId,
                            session_id: state.sessionId,
                            meta: { reason: reason, termination: termination }
                        })
                    });
                } catch (_) {}

                // If termination, submit with 0 score immediately
                if (termination) {
                    try {
                        const res = await fetch('/NewFolder/student/backend/api/submit_exam.php', {
                            method: 'POST',
                            credentials: 'include',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                sessionId: state.sessionId,
                                examId: state.examId,
                                answers: state.answers || [],
                                scorePercent: 0 // Force 0 score for termination
                            })
                        });
                        let data = {};
                        try {
                            data = await res.json();
                        } catch (_) {}
                        if (!res.ok || !data.success)
                            throw new Error(data.message || 'Auto-submit failed');
                        try {
                            releaseSessionLock();
                        } catch (_) {}
                        await Swal.fire({
                            icon: 'error',
                            title: 'Exam terminated',
                            text: 'Your exam has been terminated due to policy violations. Final score: 0'
                        });
                        window.location.href = '/NewFolder/student/frontend/views/exams.php';
                        return;
                    } catch (e) {
                        console.error('Termination auto-submit failed', e);
                        // Fallback to regular auto-submit if termination submission fails
                    }
                }

                // Regular auto-submit for time limit or other thresholds
                await autoSubmit();
            } catch (e) {
                // Fallback to existing path
                await autoSubmit();
            }
        };
        return `${String(m)}:${String(s).padStart(2, '0')}`;
    };

    const toast = (title, icon = 'info', ms = 1400) => {
        try {
            Swal.fire({
                toast: true,
                position: 'top',
                icon,
                title,
                timer: ms,
                showConfirmButton: false
            });
        } catch (_) {}
    };

    let lobbyPollHandle = null;
    function startLobbyPolling() {
        if (lobbyPollHandle) return;

        const checkStatus = async () => {
            try {
                const res = await fetch(
                    `/NewFolder/student/backend/api/room_heartbeat.php?exam_id=${state.examId}`
                );
                const data = await res.json();

                if (data.success) {
                    const status = data.room_status;
                    const statusEl = document.querySelector('#lobbyStatus');
                    if (statusEl)
                        statusEl.textContent =
                            status === 'in_progress'
                                ? 'Exam Started!'
                                : status === 'lobby_open'
                                  ? 'Waiting for Instructor...'
                                  : status;

                    if (status === 'in_progress') {
                        clearInterval(lobbyPollHandle);
                        lobbyPollHandle = null;
                        window.location.reload();
                    } else if (status === 'closed' || status === 'ended') {
                        const msgEl = document.querySelector('#lobbyMessage');
                        if (msgEl) msgEl.textContent = 'The exam room is closed.';
                    }
                }
            } catch (e) {
                console.error('Lobby poll failed', e);
            }
        };

        checkStatus();
        lobbyPollHandle = setInterval(checkStatus, 3000);
    }

    async function loadExam() {
        try {
            // Resolve examId if not provided globally
            if (!state.examId) {
                // Try DOM data attribute
                const root = document.getElementById('examRoot');
                const domId = root?.dataset?.examId || root?.getAttribute?.('data-exam-id');
                // Try URL query (?examId= or ?id=)
                const params = new URLSearchParams(location.search);
                const qsId = params.get('examId') || params.get('id');
                state.examId = (domId || qsId || '').trim();
            }
            if (!state.examId) {
                throw new Error('Missing exam id');
            }
            const res = await fetch(
                `/NewFolder/student/backend/api/exam_session_start.php?id=${encodeURIComponent(state.examId)}`,
                {
                    credentials: 'include',
                    cache: 'no-store',
                    headers: { Accept: 'application/json' }
                }
            );

            let data = {};
            try {
                data = await res.json();
            } catch (_) {
                data = { success: false, message: 'Invalid server response' };
            }
            if (!res.ok && data && data.message) throw new Error(data.message);
            if (!data.success) throw new Error(data.message || 'Failed to start exam');

            // Check for Lobby State
            if (
                data.exam &&
                data.exam.mode === 'sync_room' &&
                data.exam.room_status !== 'in_progress'
            ) {
                const lobby = document.getElementById('examLobby');
                const interface = document.getElementById('examInterface');
                if (lobby && interface) {
                    lobby.classList.remove('d-none');
                    interface.classList.add('d-none');
                    setText('#lobbyTitle', data.exam.title || 'Waiting Room');
                    startLobbyPolling();
                    return;
                }
            }

            state.sessionId = data.session.session_id;
            state.title = data.exam.title;
            state.course = data.exam.course;

            // Save exam policy for guards
            if (data.exam.policy) {
                try {
                    sessionStorage.setItem('examPolicy', JSON.stringify(data.exam.policy));
                    if (window.refreshExamPolicy) {
                        window.refreshExamPolicy();
                    }
                } catch (_) {}
            }

            state.durationSec = (data.exam.duration_minutes || 60) * 60;
            state.endTs = Date.parse(data.session.ends_at) || Date.now() + state.durationSec * 1000;

            // Initialize per-question timer from backend
            state.questionTimeLimit =
                data.exam.question_timer && parseInt(data.exam.question_timer) > 0
                    ? parseInt(data.exam.question_timer)
                    : 0;

            // Schedule guard: do not allow starting outside availability window
            const now = Date.now();
            const availFrom = Date.parse(data.exam.available_from || '');
            const availUntil = Date.parse(data.exam.available_until || '');
            if (!isNaN(availFrom) && now < availFrom) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Exam not yet open',
                    text: 'This exam is not yet available. Please come back later.'
                });
                window.location.href = '/NewFolder/student/frontend/views/exams.php';
                return;
            }
            if (!isNaN(availUntil) && now > availUntil) {
                await Swal.fire({
                    icon: 'error',
                    title: 'Exam closed',
                    text: 'The exam window has ended. You can no longer start this exam.'
                });
                window.location.href = '/NewFolder/student/frontend/views/exams.php';
                return;
            }

            // Debug: Log questions
            console.log('API Response Questions:', data.questions);
            if (!Array.isArray(data.questions)) {
                console.error('Questions is not an array:', data.questions);
                try {
                    Swal.fire({
                        icon: 'error',
                        title: 'Debug Error',
                        text: 'Questions data is not an array (check console)'
                    });
                } catch (_) {}
            } else if (data.questions.length === 0) {
                console.warn('Questions array is empty');
                try {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Debug Warning',
                        text: 'Questions array is empty from server'
                    });
                } catch (_) {}
            }

            // Process questions - randomize order
            state.questions = Array.isArray(data.questions)
                ? [...data.questions].sort(() => Math.random() - 0.5)
                : [];

            // Initialize answered questions from session if any
            if (data.session.answers) {
                try {
                    const sessionAnswers = JSON.parse(data.session.answers);
                    Object.entries(sessionAnswers).forEach(([qid, answerData]) => {
                        if (answerData && answerData.answer) {
                            state.answeredQuestions.add(qid);
                            state.answers[qid] = answerData;
                        }
                    });
                } catch (e) {
                    console.error('Error parsing session answers:', e);
                }
            }
            // If backend provided last current_index, resume from it when valid
            if (
                typeof data.session.current_index === 'number' &&
                data.session.current_index >= 0 &&
                data.session.current_index < state.questions.length
            ) {
                state.idx = data.session.current_index;
            } else {
                const firstUnansweredIdx = state.questions.findIndex(
                    (q) => !state.answeredQuestions.has(q.id)
                );
                state.idx = firstUnansweredIdx >= 0 ? firstUnansweredIdx : 0;
            }

            // Update UI
            setText('#examTitle', state.title || 'Exam');
            setText('#courseName', state.course || '');
            setText('#qTotal', String(state.questions.length));
            setText('#qTotalProgress', String(state.questions.length));

            // Initialize question grid and display first question
            buildGrid();

            // Acquire single-session lock, then render
            await initDeviceId();
            const locked = await acquireSessionLock();
            if (!locked) return; // acquireSessionLock will show a message and redirect

            // Require fullscreen before starting the exam UI
            await ensureFullscreen();
            renderQuestion();
            startTimer();
            startLockHeartbeat();
        } catch (e) {
            console.error('loadExam error:', e);
            try {
                await Swal.fire({
                    icon: 'error',
                    title: 'Failed to load exam',
                    text: e?.message || 'Please refresh and try again.'
                });
            } catch (_) {
                toast('Failed to load exam', 'error', 2000);
            }
        }
    }

    async function ensureFullscreen() {
        // If already in fullscreen, do nothing
        if (document.fullscreenElement) return;
        // Prompt user to enter fullscreen for exam integrity
        await Swal.fire({
            icon: 'info',
            title: 'Enter Fullscreen',
            text: 'For exam integrity, please take the exam in fullscreen mode.',
            confirmButtonText: 'Enter Fullscreen',
            allowOutsideClick: false,
            allowEscapeKey: false
        });
        if (document.documentElement.requestFullscreen) {
            try {
                await document.documentElement.requestFullscreen();
            } catch (_) {}
        }
    }

    async function initDeviceId() {
        try {
            const key = 'exam_device_id';
            let id = localStorage.getItem(key);
            if (!id) {
                id = genUUID();
                localStorage.setItem(key, id);
            }
            state.deviceId = id;
        } catch (_) {
            state.deviceId = genUUID();
        }
    }

    function genUUID() {
        const buf = new Uint8Array(16);
        (window.crypto || window.msCrypto).getRandomValues(buf);
        // Set version and variant bits
        buf[6] = (buf[6] & 0x0f) | 0x40; // version 4
        buf[8] = (buf[8] & 0x3f) | 0x80; // variant
        const toHex = (n) => n.toString(16).padStart(2, '0');
        const b = Array.from(buf, toHex).join('');
        return `${b.substr(0, 8)}-${b.substr(8, 4)}-${b.substr(12, 4)}-${b.substr(16, 4)}-${b.substr(20)}`;
    }

    async function acquireSessionLock() {
        try {
            const res = await fetch('/NewFolder/student/backend/api/session_lock.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({
                    action: 'acquire',
                    examId: state.examId,
                    sessionId: state.sessionId,
                    deviceId: state.deviceId
                })
            });
            if (res.status === 401 || res.status === 403) {
                let data = {};
                try {
                    data = await res.json();
                } catch (_) {}
                Swal.fire({
                    icon: 'error',
                    title: 'Sign in required',
                    text: (data && data.message) || 'Your session has expired. Please log in again.'
                }).then(() => {
                    window.location.href =
                        '/NewFolder/login.php?next=' +
                        encodeURIComponent(location.pathname + location.search);
                });
                return false;
            }
            if (res.status === 423) {
                let data = {};
                try {
                    data = await res.json();
                } catch (_) {}
                Swal.fire({
                    icon: 'error',
                    title: 'Another active session detected',
                    text: (data && data.message) || 'This exam is already open on another device.'
                }).then(() => {
                    window.location.href = '/NewFolder/student/frontend/views/exams.php';
                });
                return false;
            }
            let data = {};
            try {
                data = await res.json();
            } catch (_) {
                data = { success: false, message: 'Unexpected server response' };
            }
            if (!data.success) throw new Error(data.message || 'Failed to acquire lock');
            return true;
        } catch (e) {
            console.error('Lock acquire failed', e);
            Swal.fire({
                icon: 'error',
                title: 'Cannot start exam',
                text: 'Failed to secure your exam session. Please try again.'
            }).then(() => {
                window.location.href = '/NewFolder/student/frontend/views/exams.php';
            });
            return false;
        }
    }

    function startLockHeartbeat() {
        if (state.lockHeartbeatHandle) clearInterval(state.lockHeartbeatHandle);
        const beat = async () => {
            try {
                const res = await fetch('/NewFolder/student/backend/api/session_lock.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({
                        action: 'heartbeat',
                        examId: state.examId,
                        deviceId: state.deviceId
                    })
                });
                if (res.status === 401 || res.status === 403) {
                    clearInterval(state.lockHeartbeatHandle);
                    state.lockHeartbeatHandle = null;
                    let data = {};
                    try {
                        data = await res.json();
                    } catch (_) {}
                    Swal.fire({
                        icon: 'error',
                        title: 'Session expired',
                        text: (data && data.message) || 'Please log in again.'
                    }).then(() => {
                        window.location.href =
                            '/NewFolder/login.php?next=' +
                            encodeURIComponent(location.pathname + location.search);
                    });
                    return;
                }
                let data = {};
                try {
                    data = await res.json();
                } catch (_) {
                    data = { success: false };
                }
                if (!data.success) throw new Error('heartbeat failed');
                state.lockFailures = 0;
            } catch (e) {
                state.lockFailures++;
                if (state.lockFailures >= 2) {
                    handleViolation('lost session lock / possible concurrent login');
                }
            }
        };
        // First beat quickly, then interval
        beat();
        state.lockHeartbeatHandle = setInterval(beat, 20000);
    }

    async function releaseSessionLock() {
        try {
            const payload = JSON.stringify({
                action: 'release',
                examId: state.examId,
                deviceId: state.deviceId
            });
            if (navigator.sendBeacon) {
                const blob = new Blob([payload], { type: 'application/json' });
                navigator.sendBeacon('/NewFolder/student/backend/api/session_lock.php', blob);
            } else {
                fetch('/NewFolder/student/backend/api/session_lock.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: payload,
                    keepalive: true
                }).catch(() => {});
            }
        } catch (_) {}
    }

    function startTimer() {
        const update = () => {
            const remain = Math.max(0, Math.floor((state.endTs - Date.now()) / 1000));
            // Do not freeze the real timer; but if offline, add visual hint
            setText('#timer', fmtTime(remain));
            if (remain <= 0) {
                clearInterval(state.timerHandle);
                state.timerHandle = null;
                state.examFinished = true;
                // Reveal final submit button (if present). Do not auto-submit.
                const submitExamBtn = $('#submitExamBtn');
                if (submitExamBtn) submitExamBtn.style.visibility = 'visible';
                // If current question is not yet answered, mark it as unanswered (counts as wrong)
                try {
                    const q = state.questions[state.idx];
                    if (q && !state.answeredQuestions.has(q.id)) {
                        // Simulate question timeout to mark unanswered
                        if (state.questionTimerHandle) {
                            clearInterval(state.questionTimerHandle);
                            state.questionTimerHandle = null;
                        }
                        autoSubmitQuestion();
                    }
                } catch (_) {}
                // Inform the user that time ended and they must submit to finalize
                try {
                    Swal.fire({
                        icon: 'info',
                        title: 'Exam time ended',
                        text: 'Unanswered items have been marked wrong. Click Submit Exam to finalize your attempt.',
                        confirmButtonText: 'OK'
                    });
                } catch (_) {}
            } else if (remain === 300 || remain === 900 || remain === 1800) {
                toast(`${remain / 60} minutes remaining`, 'warning');
            }
        };
        if (state.timerHandle) clearInterval(state.timerHandle);
        update();
        state.timerHandle = setInterval(update, 1000);
    }

    function buildGrid() {
        const grid = $('#qGrid');
        if (!grid) return;
        grid.innerHTML = '';
        state.questions.forEach((q, i) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-outline-secondary';
            b.textContent = String(i + 1);
            b.addEventListener('click', () => {
                // Strict no-backtracking: only allow clicking the current question (acts as refresh)
                if (i === state.idx) {
                    renderQuestion();
                }
            });
            grid.appendChild(b);
        });
        updateProgress();
    }

    function startQuestionTimer() {
        state.questionStartTime = Date.now();

        // If no limit, hide timer and return
        const timerEl = document.querySelector('#questionTimer');
        if (state.questionTimeLimit <= 0) {
            if (timerEl) timerEl.style.display = 'none';
            return;
        }
        if (timerEl) timerEl.style.display = '';

        updateQuestionTimerDisplay(0);

        state.questionTimerHandle = setInterval(() => {
            const elapsed = Math.floor((Date.now() - state.questionStartTime) / 1000);
            const remaining = Math.max(0, state.questionTimeLimit - elapsed);

            updateQuestionTimerDisplay(elapsed);
            // Removed contextual tips during last 10 seconds ("Did you know" feature)

            if (remaining <= 0) {
                clearInterval(state.questionTimerHandle);
                state.questionTimerHandle = null;
                autoSubmitQuestion();
            }
        }, 1000);
    }

    function updateQuestionTimerDisplay(secondsElapsed) {
        const remaining = Math.max(0, state.questionTimeLimit - secondsElapsed);
        const minutes = Math.floor(remaining / 60);
        const seconds = remaining % 60;
        setText('#questionTimer', `${minutes}:${String(seconds).padStart(2, '0')}`);

        // Visual feedback when time is running low
        if (remaining <= 10) {
            addClass('#questionTimer', 'text-danger', 'fw-bold');
        } else if (remaining <= 30) {
            addClass('#questionTimer', 'text-warning');
        } else {
            removeClass('#questionTimer', 'text-danger', 'text-warning', 'fw-bold');
        }
    }

    // Removed: deriveAutoTip() and showLastSecondsTip() to eliminate the "Did you know" feature

    // Build question options as full-width clickable buttons with hidden inputs
    function renderOptions(q, isAnswered = false) {
        const box = $('#qOptions');
        if (!box) return;
        box.innerHTML = '';

        const form = document.createElement('form');
        form.id = 'questionForm';
        form.onsubmit = (e) => {
            e.preventDefault();
        };

        const existing = state.answers[q.id]?.answer || [];
        const kind = q.type || 'mcq_single';
        const isMulti = kind === 'mcq_multi';

        if (kind === 'text') {
            const wrapper = document.createElement('div');
            const textarea = document.createElement('textarea');
            textarea.className = 'form-control';
            textarea.rows = 4;
            textarea.name = `q_${q.id}`;
            textarea.placeholder = 'Type your answer here...';
            textarea.disabled = isAnswered;
            if (existing.length > 0) textarea.value = existing[0];
            if (!isAnswered) {
                textarea.addEventListener('input', () => {
                    const b = $('#submitAnswerBtn');
                    if (b) b.disabled = false;
                });
            }
            wrapper.appendChild(textarea);
            form.appendChild(wrapper);
        } else {
            // Container for options
            const list = document.createElement('div');
            list.className = 'option-list';

            // Keep hidden inputs for form serialization
            const inputsByKey = new Map();

            (q.options || []).forEach((opt) => {
                const id = `opt_${q.id}_${opt.key}`;

                // Hidden input
                const input = document.createElement('input');
                input.type = isMulti ? 'checkbox' : 'radio';
                input.name = `q_${q.id}`;
                input.id = id;
                input.value = opt.key;
                input.checked = existing.includes(opt.key);
                input.disabled = isAnswered;
                input.style.display = 'none'; // hide circles/boxes
                inputsByKey.set(opt.key, input);

                // Clickable button-like option
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className =
                    'btn w-100 text-start mb-2 option-btn ' +
                    (input.checked ? 'btn-primary' : 'btn-outline-secondary');
                btn.dataset.key = String(opt.key);
                btn.disabled = isAnswered;
                btn.textContent = opt.text || String(opt.key);

                if (!isAnswered) {
                    btn.addEventListener('click', () => {
                        const submit = $('#submitAnswerBtn');
                        if (isMulti) {
                            // toggle this option
                            input.checked = !input.checked;
                            btn.classList.toggle('btn-primary', input.checked);
                            btn.classList.toggle('btn-outline-secondary', !input.checked);
                        } else {
                            // clear others
                            inputsByKey.forEach((inp, k) => {
                                const itemBtn = list.querySelector(`.option-btn[data-key="${k}"]`);
                                if (itemBtn) {
                                    const active = k === opt.key;
                                    itemBtn.classList.toggle('btn-primary', active);
                                    itemBtn.classList.toggle('btn-outline-secondary', !active);
                                }
                                inp.checked = k === opt.key;
                            });
                        }
                        if (submit) submit.disabled = false;
                    });
                }

                list.appendChild(btn);
                form.appendChild(input);
            });

            form.appendChild(list);
        }

        box.appendChild(form);
    }

    function autoSubmitQuestion() {
        const q = state.questions[state.idx];
        if (!q) return;

        // If not answered, store as unanswered and mark time spent
        if (!state.answeredQuestions.has(q.id)) {
            if (!state.answers[q.id]) {
                state.answers[q.id] = {
                    answer: [],
                    timeSpent: state.questionTimeLimit,
                    answeredAt: new Date().toISOString()
                };
            }
            state.answeredQuestions.add(q.id);
            // Track as unanswered for UI (red grid)
            state.unansweredQuestions.add(q.id);
            // Ensure progress reflects this
            updateProgress();
            // Immediately reflect red state on grid
            updateGridBadges();
        }

        // Move to next question or finalize UI
        if (state.idx < state.questions.length - 1) {
            state.idx++;
            renderQuestion();
        } else {
            updateNavButtons();
            updateGridBadges();
        }
    }

    function saveCurrentAnswer() {
        const q = state.questions[state.idx];
        if (!q || state.answeredQuestions.has(q.id)) return;

        const timeSpent = Math.min(
            Math.floor((Date.now() - state.questionStartTime) / 1000),
            state.questionTimeLimit
        );

        // Get current answer from form (can be empty for validation)
        const formData = new FormData($('#questionForm'));
        const answer = [];
        formData.forEach((value, key) => {
            if (key.startsWith('q_')) {
                answer.push(value);
            }
        });

        state.answers[q.id] = {
            answer,
            timeSpent,
            answeredAt: new Date().toISOString()
        };

        state.answeredQuestions.add(q.id);
        // If user provided an answer, ensure it's not marked as unanswered
        if (Array.isArray(answer) && answer.length > 0) {
            state.unansweredQuestions.delete(q.id);
        }
        updateProgress();
    }

    function lockCurrentQuestion() {
        // Disable all inputs and the per-question submit for current question
        // Keep the question timer running to auto-advance on expiry
        const form = $('#questionForm');
        if (form) {
            $$('input, textarea, button', form).forEach((el) => {
                el.disabled = true;
            });
        }
        const submitBtn = $('#submitAnswerBtn');
        if (submitBtn) submitBtn.disabled = true;
        updateProgress();
        updateGridBadges();
        updateNavButtons();
    }

    function renderQuestion() {
        if (!state.questions.length) {
            $('#qText').textContent = 'No questions available.';
            $('#qOptions').innerHTML = '';
            return;
        }

        // Stop previous question timer if running
        if (state.questionTimerHandle) {
            clearInterval(state.questionTimerHandle);
            state.questionTimerHandle = null;
        }
        // Close any open tip modal when moving to a new question
        try {
            if (typeof Swal !== 'undefined') Swal.close();
        } catch (_) {}
        const q = state.questions[state.idx];
        const isAnswered = state.answeredQuestions.has(q.id);

        // Update UI
        $('#qIndex').textContent = String(state.idx + 1);
        $('#qText').textContent = q.text || '';
        $('#toggleReview').classList.toggle('btn-warning', !!state.review[q.id]);
        $('#toggleReview').classList.toggle('btn-outline-warning', !state.review[q.id]);

        // Disable review toggle if already answered
        $('#toggleReview').disabled = isAnswered;

        // Wire per-question submit button
        const submitBtn = $('#submitAnswerBtn');
        if (submitBtn) {
            submitBtn.disabled = isAnswered; // disabled until an interaction occurs
            submitBtn.onclick = () => {
                const qNow = state.questions[state.idx];
                if (!qNow || state.answeredQuestions.has(qNow.id)) return;
                // Validate that an answer is provided; otherwise warn
                const formData = new FormData($('#questionForm'));
                const selected = [];
                formData.forEach((value, key) => {
                    if (key.startsWith('q_')) selected.push(value);
                });
                const kind = qNow.type || 'mcq_single';
                const hasAnswer =
                    kind === 'text'
                        ? selected.length && String(selected[0]).trim().length > 0
                        : selected.length > 0;
                if (!hasAnswer) {
                    try {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Answer required',
                            text: 'You need to answer before the time runs out.'
                        });
                    } catch (_) {}
                    return;
                }
                // Save and lock
                saveCurrentAnswer();
                lockCurrentQuestion();

                // If no per-question timer, advance immediately
                if (state.questionTimeLimit <= 0) {
                    setTimeout(() => {
                        if (state.idx < state.questions.length - 1) {
                            state.idx++;
                            renderQuestion();
                        } else {
                            updateNavButtons();
                            updateGridBadges();
                        }
                    }, 300);
                } else {
                    // Do NOT advance here; wait for per-question timer to expire
                    updateNavButtons();
                    updateGridBadges();
                }
            };
        }

        // Render options (passing if question is already answered)
        renderOptions(q, isAnswered);

        // Start timer for this question if not answered
        if (!isAnswered) {
            startQuestionTimer();
        } else {
            // If already answered, show time spent
            const timeSpent = state.answers[q.id]?.timeSpent || 0;
            updateQuestionTimerDisplay(timeSpent);
        }

        updateNavButtons();
        updateGridBadges();
    }

    function updateNavButtons() {
        const prevBtn = $('#prevBtn');
        if (prevBtn) {
            prevBtn.disabled = true; // Always disabled for no backtracking
        }

        // Show final submit button when exam is finished OR all questions are answered
        const submitExamBtn = $('#submitExamBtn');
        if (submitExamBtn) {
            const allAnswered =
                state.questions.length > 0 &&
                state.answeredQuestions.size === state.questions.length;
            submitExamBtn.style.visibility =
                state.examFinished || allAnswered ? 'visible' : 'hidden';
        }
    }

    function updateGridBadges() {
        const gridBtns = $$('#qGrid .btn');
        // Recompute unanswered set to keep UI consistent
        state.questions.forEach((q) => {
            const a = state.answers[q.id]?.answer;
            const isText = (q.type || 'mcq_single') === 'text';
            const hasAns = isText
                ? Array.isArray(a) && a[0] && String(a[0]).trim().length > 0
                : Array.isArray(a) && a.length > 0;
            if (!hasAns && state.answeredQuestions.has(q.id)) {
                state.unansweredQuestions.add(q.id);
            } else if (hasAns) {
                state.unansweredQuestions.delete(q.id);
            }
        });
        gridBtns.forEach((btn, i) => {
            const qid = state.questions[i]?.id;
            if (!qid) return;

            const isCurrent = i === state.idx;
            const isAnswered = state.answeredQuestions.has(qid);
            const isMarked = !!state.review[qid];
            const isUnansweredTimedOut = state.unansweredQuestions.has(qid);

            // Update button classes
            btn.classList.remove(
                'btn-primary',
                'btn-outline-secondary',
                'btn-danger',
                'bg-danger',
                'text-white',
                'current',
                'answered',
                'review',
                'unanswered'
            );
            if (isCurrent) {
                btn.classList.add('current');
            } else {
                // default neutral state
                btn.classList.add('btn-outline-secondary');
            }
            if (isAnswered) btn.classList.add('answered');
            if (isMarked) btn.classList.add('review');
            if (isUnansweredTimedOut) {
                btn.classList.remove('btn-outline-secondary');
                btn.classList.add('btn-danger', 'bg-danger', 'text-white', 'unanswered'); // visually red for unanswered
            }

            // Disable navigation to all non-current questions (strict no-backtracking)
            btn.disabled = !isCurrent;
        });
    }

    function updateProgress() {
        const total = state.questions.length || 0;
        const answered = state.answeredQuestions.size;
        setText('#answeredCount', String(answered));
        const pct = total ? Math.round((answered / total) * 100) : 0;
        setWidth('#progressBar', pct + '%');

        // If all questions are answered, reveal final Submit button early
        const submitExamBtn = $('#submitExamBtn');
        if (submitExamBtn) {
            const allAnswered = total > 0 && answered === total;
            if (allAnswered) {
                submitExamBtn.style.visibility = 'visible';
            }
        }
    }

    async function autoSubmit() {
        // Automatically submit to server when time is up
        try {
            const res = await fetch('/NewFolder/student/backend/api/submit_exam.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    sessionId: state.sessionId,
                    examId: state.examId,
                    answers: state.answers
                })
            });
            let data = {};
            try {
                data = await res.json();
            } catch (_) {}
            if (!res.ok || !data.success) throw new Error(data.message || 'Auto-submit failed');
            try {
                releaseSessionLock();
            } catch (_) {}
            await Swal.fire({
                icon: 'success',
                title: 'Time is up',
                text: 'Your exam has been submitted automatically.'
            });
            window.location.href = '/NewFolder/student/frontend/views/exams.php';
        } catch (e) {
            console.error('Auto-submit failed', e);
            // Even if server submission fails, prevent user from staying stuck; navigate back
            try {
                releaseSessionLock();
            } catch (_) {}
            await Swal.fire({
                icon: 'warning',
                title: 'Time is up',
                text: e.message || 'Your time ended. Returning to exams list.'
            });
            window.location.href = '/NewFolder/student/frontend/views/exams.php';
        }
    }

    // Handlers
    // Remove prev behavior to prevent backtracking
    // Completely remove/hide the Previous button
    try {
        const prev = $('#prevBtn');
        if (prev) {
            prev.style.display = 'none';
            prev.remove();
        }
    } catch (_) {}
    const toggleReviewBtn = $('#toggleReview');
    if (toggleReviewBtn)
        toggleReviewBtn.addEventListener('click', () => {
            const q = state.questions[state.idx];
            if (!q) return;
            state.review[q.id] = !state.review[q.id];
            renderQuestion();
        });
    const submitExamBtn = $('#submitExamBtn');
    if (submitExamBtn) {
        // Ensure theme-consistent primary styling
        submitExamBtn.classList.remove('btn-outline-secondary', 'btn-outline-primary');
        submitExamBtn.classList.add('btn', 'btn-primary');

        // Button is only visible after exam finishes; still keep a confirm guard
        submitExamBtn.addEventListener('click', async () => {
            state.modalOpen = true; // Prevent violation triggers
            const r = await Swal.fire({
                icon: 'question',
                title: 'Submit exam?',
                text: 'Once submitted, you cannot make changes.',
                showCancelButton: true,
                confirmButtonText: 'Submit',
                cancelButtonText: 'Cancel',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'btn btn-primary me-2',
                    cancelButton: 'btn btn-outline-secondary'
                }
            });
            if (!r.isConfirmed) {
                state.modalOpen = false;
                return;
            }
            
            try {
                state.submitting = true; // Flag to suppress guards
                sessionStorage.setItem('examSubmitting', '1');
                
                const res = await fetch('/NewFolder/student/backend/api/submit_exam.php', {
                    method: 'POST',
                    credentials: 'include',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        sessionId: state.sessionId,
                        examId: state.examId,
                        answers: state.answers
                    })
                });
                let data = {};
                try {
                    data = await res.json();
                } catch (_) {}
                if (!res.ok || !data.success) throw new Error(data.message || 'Submit failed');
                try {
                    releaseSessionLock();
                } catch (_) {}
                await Swal.fire({
                    icon: 'success',
                    title: 'Submitted',
                    text: 'Your exam has been submitted.',
                    buttonsStyling: false,
                    customClass: { confirmButton: 'btn btn-primary' }
                });
                window.location.href = '/NewFolder/student/frontend/views/exams.php';
            } catch (e) {
                console.error('Submit failed', e);
                Swal.fire({
                    icon: 'error',
                    title: 'Submit failed',
                    text: e.message || 'Please try again.',
                    buttonsStyling: false,
                    customClass: { confirmButton: 'btn btn-primary' }
                });
            }
        });
    }

    // Keyboard shortcuts
    document.addEventListener('keydown', (e) => {
        if (e.target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
        // Disallow ArrowLeft entirely (no backtracking)
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            return;
        }
        // ArrowRight disabled because questions advance only on timer expiry
        if (e.key === 'ArrowRight') {
            e.preventDefault();
            return;
        }
    });

    // Add question timer display to DOM
    document.addEventListener('DOMContentLoaded', () => {
        const timerDisplay = document.createElement('div');
        timerDisplay.id = 'questionTimer';
        timerDisplay.className = 'text-end fw-bold mb-2';
        timerDisplay.textContent = '--:--';

        const questionHeader = document.querySelector(
            '.question-card .d-flex.justify-content-between'
        );
        if (questionHeader) {
            questionHeader.insertBefore(timerDisplay, questionHeader.lastElementChild);
        }
    });

    // Auto-save answers periodically
    setInterval(() => {
        if (state.questions.length > 0 && state.answers[state.questions[state.idx]?.id]) {
            saveAnswersToServer();
        }
    }, 30000); // Every 30 seconds

    // Offline queue helpers
    function queueKey() {
        return `offline_queue_${state.sessionId || 'pending'}`;
    }
    function loadQueue() {
        try {
            return JSON.parse(localStorage.getItem(queueKey()) || '[]');
        } catch (_) {
            return [];
        }
    }
    function saveQueue(arr) {
        try {
            localStorage.setItem(queueKey(), JSON.stringify(arr));
        } catch (_) {}
    }
    function enqueue(payload) {
        const q = loadQueue();
        q.push({ ts: Date.now(), payload });
        saveQueue(q);
    }
    async function flushQueue() {
        const q = loadQueue();
        if (!q.length) return;
        const next = q.shift();
        try {
            const res = await fetch('/NewFolder/student/backend/api/save_answers.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(next.payload)
            });
            if (!res.ok) throw new Error('flush failed');
            saveQueue(q);
            if (q.length) setTimeout(flushQueue, 250);
        } catch (e) {
            // Put back and retry later
            q.unshift(next);
            saveQueue(q);
        }
    }
    async function saveAnswersToServer() {
        const body = {
            sessionId: state.sessionId,
            examId: state.examId,
            answers: state.answers,
            currentQuestionIndex: state.idx
        };
        try {
            if (state.offline || !navigator.onLine) throw new Error('offline');
            const res = await fetch('/NewFolder/student/backend/api/save_answers.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body)
            });
            if (!res.ok) throw new Error('save failed');
        } catch (e) {
            enqueue(body);
            state.offline = true;
            showOfflineBanner(true);
        }
    }

    // Offline/online UI banner
    function ensureBanner() {
        let el = document.getElementById('offlineBanner');
        if (!el) {
            el = document.createElement('div');
            el.id = 'offlineBanner';
            el.className = 'alert alert-warning py-2 px-3 small d-none';
            el.textContent =
                'You are offline. Your answers will be saved locally and synced when back online.';
            const container =
                document.querySelector('.exam-header + .container-xxl') ||
                document.querySelector('main.container-xxl');
            const parent = container || document.body;
            parent.insertBefore(el, parent.firstChild);
        }
        return el;
    }
    function showOfflineBanner(show) {
        const el = ensureBanner();
        el.classList.toggle('d-none', !show);
    }

    window.addEventListener('offline', () => {
        state.offline = true;
        showOfflineBanner(true);
    });
    window.addEventListener('online', () => {
        state.offline = false;
        showOfflineBanner(false);
        flushQueue();
    });

    // Init
    // Anti-violation helpers
    function handleViolation(reason) {
        if (state.terminated || state.terminatedPending) return; // already in termination flow
        state.violationCount = (state.violationCount || 0) + 1;
        const countAtOpen = state.violationCount; // freeze count for this modal instance

        // Report violation to backend
        try {
            const vType =
                reason.includes('focus') || reason.includes('tab') || reason.includes('hidden')
                    ? 'focus_loss'
                    : 'violation';
            fetch('/NewFolder/student/backend/api/exam_events.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    type: state.violationCount >= 2 ? 'terminated_focus_loss' : vType,
                    exam_id: state.examId,
                    session_id: state.sessionId,
                    meta: { reason: reason, count: state.violationCount }
                })
            });
        } catch (_) {}

        const msg =
            state.violationCount === 1
                ? `Warning: Prohibited action detected (${reason}). Next violation will terminate your exam.`
                : `Exam terminated due to repeated prohibited actions (${reason}). Contact your faculty/admin.`;

        // If this is the second (or more) violation, show termination modal with Submit button
        if (state.violationCount >= 2 && !state.terminated) {
            state.terminatedPending = true;
            try {
                clearInterval(state.timerHandle);
            } catch (_) {}
            state.timerHandle = null;

            try {
                state.modalOpen = true;
                Swal.fire({
                    icon: 'error',
                    title: 'Exam Terminated',
                    text: 'Your exam has been terminated due to policy violations. Click Submit to finalize your exam with a score of 0.',
                    confirmButtonText: 'Submit',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    backdrop: true,
                    confirmButtonColor: '#dc3545'
                }).then((result) => {
                    state.modalOpen = false;
                    if (result.isConfirmed) {
                        // User clicked Submit - auto-submit with 0 score
                        state.terminated = true;
                        state.terminatedPending = false;
                        examAutoSubmit(true)
                            .then(() => {
                                // Submission completed successfully
                            })
                            .catch((err) => {
                                console.error('Auto-submit failed:', err);
                                // Fallback: redirect to exams page
                                try {
                                    releaseSessionLock();
                                } catch (_) {}
                                window.location.href =
                                    '/NewFolder/student/frontend/views/exams.php';
                            });
                    }
                });
            } catch (err) {
                console.error('Termination modal failed:', err);
                // Fallback: auto-submit without modal
                state.terminated = true;
                state.terminatedPending = false;
                examAutoSubmit(true).catch(() => {
                    try {
                        releaseSessionLock();
                    } catch (_) {}
                    window.location.href = '/NewFolder/student/frontend/views/exams.php';
                });
            }
            return;
        }

        // For first violation, show warning
        try {
            state.modalOpen = true;
            Swal.fire({
                icon: 'warning',
                title: 'Warning',
                text: msg,
                confirmButtonText: 'OK',
                allowOutsideClick: false,
                allowEscapeKey: false,
                backdrop: true
            }).then(() => {
                state.modalOpen = false;
            });
        } catch (_) {}
    }

    // Prevent back navigation using History API
    try {
        history.pushState(null, document.title, location.href);
        window.addEventListener('popstate', (e) => {
            history.pushState(null, document.title, location.href);
            handleViolation('back navigation');
        });
    } catch (_) {}

    // Warn on tab switch/visibility hidden
    document.addEventListener('visibilitychange', () => {
        if (state.modalOpen || state.terminatedPending || state.terminated) return;
        if (document.hidden) {
            handleViolation('tab switch / window hidden');
        }
    });

    // Warn on prolonged window blur (>2s)
    window.addEventListener('blur', () => {
        if (state.modalOpen || state.terminatedPending || state.terminated) return;
        try {
            if (state.blurTimer) clearTimeout(state.blurTimer);
        } catch (_) {}
        state.blurTimer = setTimeout(() => handleViolation('window lost focus'), 2000);
    });
    window.addEventListener('focus', () => {
        try {
            if (state.blurTimer) clearTimeout(state.blurTimer);
        } catch (_) {}
        state.blurTimer = null;
    });

    // Block common shortcut keys for new tab/window/back/close
    document.addEventListener(
        'keydown',
        (e) => {
            if (state.modalOpen || state.terminatedPending || state.terminated) return;
            const k = e.key.toLowerCase();
            const ctrl = e.ctrlKey || e.metaKey;
            const alt = e.altKey;
            // Disallowed combos
            if (
                (ctrl &&
                    (k === 't' || k === 'n' || k === 'w' || k === 'l' || k === 'r' || k === 'p')) ||
                (alt &&
                    (k === 'arrowleft' || k === 'left' || k === 'arrowright' || k === 'right')) ||
                k === 'browserback' ||
                k === 'browserforward' ||
                (k === 'backspace' &&
                    !['input', 'textarea'].includes((e.target?.tagName || '').toLowerCase()))
            ) {
                e.preventDefault();
                e.stopPropagation();
                handleViolation('restricted keyboard shortcut');
                return;
            }
        },
        true
    );

    // Disable context menu
    document.addEventListener('contextmenu', (e) => {
        e.preventDefault();
        handleViolation('context menu');
    });

    // Release lock silently on page hide/unload without prompting the user
    window.addEventListener('pagehide', () => {
        try {
            releaseSessionLock();
        } catch (_) {}
    });

    // Clipboard and print restrictions
    document.addEventListener('copy', (e) => {
        e.preventDefault();
        handleViolation('copy');
    });
    document.addEventListener('cut', (e) => {
        e.preventDefault();
        handleViolation('cut');
    });
    document.addEventListener('paste', (e) => {
        e.preventDefault();
        handleViolation('paste');
    });
    window.addEventListener('beforeprint', () => {
        handleViolation('print');
    });

    loadExam();
})();
