/**
 * Student Schedule Calendar Data
 * Contains sample event data and styling for the calendar view
 */

document.addEventListener('DOMContentLoaded', function () {
    console.log('Calendar data script loaded');

    // Calendar element
    const calendarEl = document.getElementById('calendar');
    let calendar = null;

    if (!calendarEl) {
        console.error('Calendar element not found in the DOM');
    } else {
        console.log('Calendar element found:', calendarEl);
    }

    // Check if FullCalendar is loaded
    const hasFullCalendar = (typeof FullCalendar !== 'undefined');
    if (!hasFullCalendar) {
        console.error('FullCalendar library not loaded');
    } else {
        console.log('FullCalendar library detected');
    }

    // Event colors based on type
    const eventColors = {
        class: {
            backgroundColor: '#3788d8',
            borderColor: '#2c6fc7',
            textColor: '#ffffff'
        },
        exam: {
            backgroundColor: '#dc3545',
            borderColor: '#c82333',
            textColor: '#ffffff'
        },
        lab: {
            backgroundColor: '#20c997',
            borderColor: '#1ba87e',
            textColor: '#ffffff'
        },
        office_hours: {
            backgroundColor: '#fd7e14',
            borderColor: '#e76b00',
            textColor: '#ffffff'
        },
        study: {
            backgroundColor: '#6f42c1',
            borderColor: '#5e35b1',
            textColor: '#ffffff'
        },
        other: {
            backgroundColor: '#6c757d',
            borderColor: '#5a6268',
            textColor: '#ffffff'
        }
    };

    // API base
    const EVENTS_API = '/NewFolder/student/backend/api/events.php';
    const ROLE = (window.currentUserRole || '').toLowerCase();
    const IS_STUDENT = ROLE === 'student';
    const PERSONAL_TYPES = ['study','other'];
    const OFFICIAL_TYPES = ['class','exam','lab','office_hours'];

    // Frontend RBAC (Hybrid): students can only create/manage personal events
    // - Disable non-personal types in Add Event modal
    // - Hide Quick Add Subject (class) button for students
    if (IS_STUDENT) {
        try {
            const typeSel = document.getElementById('eventTypeSelect');
            if (typeSel) {
                Array.from(typeSel.options).forEach(opt => {
                    if (!PERSONAL_TYPES.includes(opt.value)) opt.disabled = true;
                });
                if (!PERSONAL_TYPES.includes(typeSel.value)) typeSel.value = 'study';
            }
            const quickAddBtn = document.getElementById('quickAddSubject');
            if (quickAddBtn) quickAddBtn.style.display = 'none';
        } catch (e) {
            console.warn('Failed to apply student UI RBAC on event type/quick add:', e);
        }
    }

    try {
        if (hasFullCalendar && calendarEl) {
            console.log('Initializing calendar...');

            // Initialize the calendar
            calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'timeGridWeek',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            height: 'auto',
            allDaySlot: false,
            slotMinTime: '08:00:00',
            slotMaxTime: '20:00:00',
            slotDuration: '00:30:00',
            nowIndicator: true,
            navLinks: true, // clickable dates/days
            businessHours: {
                // days of week. an array of zero-based day of week integers (0=Sunday)
                daysOfWeek: [1, 2, 3, 4, 5], // Monday - Friday
                startTime: '08:00',
                endTime: '18:00'
            },
            // Enable user interactions
            editable: true,
            selectable: true,
            select: function(info) {
                try {
                    // Prefill Add Event modal from selection
                    const start = info.start;
                    const end = info.end;
                    // Students add personal events only
                    const defaultType = IS_STUDENT ? 'study' : 'other';
                    prefillEventForm({
                        id: '',
                        title: '',
                        type: defaultType,
                        startIso: start?.toISOString() || '',
                        endIso: end?.toISOString() || '',
                        location: '',
                        notes: ''
                    });
                    // Show Add Event modal
                    const modalEl = document.getElementById('addEventModal');
                    if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    }
                } catch (e) {
                    console.error('Error handling calendar select:', e);
                }
            },
            eventDrop: async function(info) {
                try {
                    const ev = info.event;
                    if (IS_STUDENT && ev.extendedProps.isOfficial) {
                        info.revert();
                        return;
                    }
                    const payload = {
                        id: ev.id,
                        start: ev.start?.toISOString() || null,
                        end: ev.end?.toISOString() || null
                    };
                    const res = await fetch(EVENTS_API, {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (!data || data.success !== true) throw new Error(data?.message || 'Update failed');
                    // Refresh sidebar
                    loadTodayClasses();
                    // Notify parent dashboard to refresh today's schedule (cross-window sync)
                    try {
                        if (window.parent && window.parent !== window) {
                            window.parent.postMessage({ source: 'student-schedule', action: 'schedule-updated' }, window.location.origin);
                        }
                    } catch (_) { /* ignore postMessage errors */ }
                } catch (e) {
                    console.error('eventDrop update failed:', e);
                    info.revert();
                }
            },
            eventResize: async function(info) {
                try {
                    const ev = info.event;
                    if (IS_STUDENT && ev.extendedProps.isOfficial) {
                        info.revert();
                        return;
                    }
                    const payload = {
                        id: ev.id,
                        start: ev.start?.toISOString() || null,
                        end: ev.end?.toISOString() || null
                    };
                    const res = await fetch(EVENTS_API, {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (!data || data.success !== true) throw new Error(data?.message || 'Update failed');
                    // Refresh sidebar
                    loadTodayClasses();
                    // Notify parent dashboard to refresh today's schedule (cross-window sync)
                    try {
                        if (window.parent && window.parent !== window) {
                            window.parent.postMessage({ source: 'student-schedule', action: 'schedule-updated' }, window.location.origin);
                        }
                    } catch (_) { /* ignore postMessage errors */ }
                } catch (e) {
                    console.error('eventResize update failed:', e);
                    info.revert();
                }
            },
            events: function (fetchInfo, successCallback, failureCallback) {
                const url = `${EVENTS_API}?start=${encodeURIComponent(fetchInfo.startStr)}&end=${encodeURIComponent(fetchInfo.endStr)}`;
                fetch(url, { credentials: 'same-origin' })
                    .then(r => r.json())
                    .then(data => {
                        if (!data || data.success !== true || !Array.isArray(data.events)) {
                            throw new Error('Invalid events payload');
                        }
                        const evs = data.events.map(e => ({
                            id: e.id,
                            title: e.title,
                            start: e.start,
                            end: e.end,
                            extendedProps: {
                                type: e.type || 'other',
                                location: e.location || '',
                                description: e.notes || '',
                                isOfficial: !!e.is_official
                            },
                            editable: IS_STUDENT ? !(e.is_official) : true,
                            startEditable: IS_STUDENT ? !(e.is_official) : true,
                            durationEditable: IS_STUDENT ? !(e.is_official) : true
                        }));
                        successCallback(evs);
                    })
                    .catch(err => {
                        console.error('Failed to fetch events:', err);
                        failureCallback(err);
                    });
            },
            eventContent: function (arg) {
                // Create custom content for events
                const eventEl = document.createElement('div');
                eventEl.className = 'fc-event-custom-content';

                const titleEl = document.createElement('div');
                titleEl.className = 'fc-event-custom-title';
                titleEl.innerHTML = arg.event.title;

                const locEl = document.createElement('div');
                locEl.className = 'fc-event-custom-location';
                locEl.innerHTML = arg.event.extendedProps.location || '';

                eventEl.appendChild(titleEl);
                eventEl.appendChild(locEl);

                return { domNodes: [eventEl] };
            },
            eventDidMount: function (info) {
                try {
                    // Apply custom styling
                    const eventType = info.event.extendedProps.type;
                    const colors = eventColors[eventType] || eventColors.other;

                    info.el.style.backgroundColor = colors.backgroundColor;
                    info.el.style.borderColor = colors.borderColor;
                    info.el.style.color = colors.textColor;

                    // Add exam indicator
                    if (eventType === 'exam') {
                        const indicator = document.createElement('div');
                        indicator.className = 'exam-indicator';
                        indicator.innerHTML = '<i class="fas fa-exclamation-circle"></i>';
                        info.el.querySelector('.fc-event-custom-title').prepend(indicator);
                    }

                    // Add tooltip if Bootstrap is available
                    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                        new bootstrap.Tooltip(info.el, {
                            title: `${info.event.title}<br>
                                    ${info.event.extendedProps.location || ''}<br>
                                    ${info.event.extendedProps.description || ''}`,
                            html: true,
                            placement: 'top',
                            trigger: 'hover',
                            container: 'body'
                        });
                    }
                } catch (error) {
                    console.error('Error in eventDidMount:', error);
                }
            },
            eventClick: function (info) {
                try {
                    const event = info.event;

                    // Check if bootstrap is available
                    if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
                        console.error('Bootstrap modal not available');
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'info',
                                title: event.title,
                                text: `Location: ${event.extendedProps.location || 'N/A'}`
                            });
                        }
                        return;
                    }

                    const modalElement = document.getElementById('eventDetailsModal');

                    if (!modalElement) {
                        console.error('Modal element not found');
                        return;
                    }

                    const modal = new bootstrap.Modal(modalElement);

                    // Format times for display
                    const startTime = new Date(event.start).toLocaleTimeString([], {
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                    const endTime = new Date(event.end).toLocaleTimeString([], {
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                    const eventDate = new Date(event.start).toLocaleDateString([], {
                        weekday: 'long',
                        month: 'long',
                        day: 'numeric'
                    });

                    // Populate modal with event details
                    document.getElementById('eventTitle').textContent = event.title;
                    document.getElementById('eventTime').textContent =
                        `${eventDate}, ${startTime} - ${endTime}`;
                    document.getElementById('eventLocation').textContent =
                        event.extendedProps.location || 'No location specified';
                    document.getElementById('eventInstructor').textContent =
                        event.extendedProps.instructor || 'No instructor assigned';
                    document.getElementById('eventType').textContent =
                        event.extendedProps.type.charAt(0).toUpperCase() +
                        event.extendedProps.type.slice(1).replace('_', ' ');

                    // Store reference for edit/delete actions
                    modalElement.dataset.eventId = event.id || '';
                    try {
                        modalElement.dataset.eventJson = JSON.stringify({
                            id: event.id,
                            title: event.title,
                            type: event.extendedProps.type || 'other',
                            start: event.start ? event.start.toISOString() : '',
                            end: event.end ? event.end.toISOString() : '',
                            location: event.extendedProps.location || '',
                            notes: event.extendedProps.description || '',
                            is_official: !!event.extendedProps.isOfficial
                        });
                    } catch (e) {
                        // no-op if serialization fails
                    }

                    // Show modal
                    modal.show();

                    // RBAC: toggle edit/delete buttons for students on official events
                    const isOfficial = !!event.extendedProps.isOfficial;
                    const editBtn = document.getElementById('editEventBtn');
                    const deleteBtn = document.getElementById('deleteEventBtn');
                    if (editBtn) editBtn.style.display = (IS_STUDENT && isOfficial) ? 'none' : '';
                    if (deleteBtn) deleteBtn.style.display = (IS_STUDENT && isOfficial) ? 'none' : '';
                } catch (error) {
                    console.error('Error in eventClick:', error);
                }
            }
            });

        // Render the calendar
        console.log('Rendering calendar...');
        calendar.render();
        console.log('Calendar rendered successfully');

        // Expose calendar instance globally for other scripts to access
        window.studentCalendar = calendar;
        } else {
            console.warn('Calendar not initialized; proceeding with minimal features (save/delete/export).');
        }

        // Wire modal/actions regardless; handlers will guard calendar usage
        try {
            wireAddEventModal(calendar);
            wireEventDetailsActions(calendar);
            wireExport();
        } catch (e) {
            console.warn('Failed to wire actions:', e);
        }

        // Quick Add Subject: prefill modal with a Class event (only visible to non-students)
        (function () {
            try {
                const quickBtn = document.getElementById('quickAddSubject');
                if (quickBtn) {
                    quickBtn.addEventListener('click', () => {
                        // Prefill 1-hour block starting at the current hour
                        const now = new Date();
                        const start = new Date(
                            now.getFullYear(),
                            now.getMonth(),
                            now.getDate(),
                            now.getHours(),
                            0,
                            0
                        );
                        const end = new Date(start.getTime() + 60 * 60 * 1000);
                        prefillEventForm({
                            id: '',
                            title: '',
                            type: 'class',
                            startIso: start.toISOString(),
                            endIso: end.toISOString(),
                            location: '',
                            notes: ''
                        });
                        const typeSel = document.getElementById('eventTypeSelect');
                        if (typeSel) typeSel.value = 'class';
                        const addEl = document.getElementById('addEventModal');
                        if (addEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                            bootstrap.Modal.getOrCreateInstance(addEl).show();
                        }
                    });
                }
            } catch (e) {
                console.warn('Failed to wire Quick Add Subject prefill:', e);
            }
        })();

        // Wire sidebar Quick Add form to prefill Add Event modal
        try {
            // Apply UI RBAC to quick type dropdown for students
            if (IS_STUDENT) {
                const quickTypeSel = document.getElementById('quickType');
                if (quickTypeSel) {
                    Array.from(quickTypeSel.options).forEach(opt => {
                        if (!PERSONAL_TYPES.includes(opt.value)) opt.disabled = true;
                    });
                    if (!PERSONAL_TYPES.includes(quickTypeSel.value)) quickTypeSel.value = 'study';
                }
            }

            const quickForm = document.getElementById('quickAddForm');
            if (quickForm && quickForm.dataset.bound !== '1') {
                quickForm.dataset.bound = '1';
                quickForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    try {
                        const title = (document.getElementById('quickTitle')?.value || '').trim();
                        let type = (document.getElementById('quickType')?.value || 'other');
                        const sDate = (document.getElementById('quickStartDate')?.value || '').trim();
                        const sTime = (document.getElementById('quickStartTime')?.value || '').trim();
                        let eDate = (document.getElementById('quickEndDate')?.value || '').trim();
                        let eTime = (document.getElementById('quickEndTime')?.value || '').trim();
                        const location = (document.getElementById('quickLocation')?.value || '').trim();
                        const notes = (document.getElementById('quickNotes')?.value || '').trim();
                        const durLabel = (document.getElementById('quickDuration')?.value || '').toLowerCase();

                        // RBAC: students can only create personal types
                        if (IS_STUDENT && !PERSONAL_TYPES.includes(type)) {
                            type = 'study';
                        }

                        if (!title) {
                            console.warn('[Schedule] Quick Add: title is required');
                            if (window.Swal?.fire) Swal.fire('Missing Title', 'Please enter an event title', 'warning');
                            return;
                        }
                        if (!sDate || !sTime) {
                            console.warn('[Schedule] Quick Add: start date/time is required');
                            if (window.Swal?.fire) Swal.fire('Missing Start', 'Please select a start date and time', 'warning');
                            return;
                        }

                        // Build start and end times
                        const start = new Date(`${sDate}T${sTime}`);
                        let end;
                        if (eDate && eTime) {
                            end = new Date(`${eDate}T${eTime}`);
                        } else {
                            // Derive end from duration select
                            const durationMinutes = (function mapDur(label) {
                                if (label.includes('1.5')) return 90;
                                if (label.includes('2.5')) return 150;
                                if (label.includes('30')) return 30;
                                if (label.includes('3')) return 180;
                                if (label.includes('2')) return 120;
                                if (label.includes('1')) return 60;
                                return 60;
                            })(durLabel);
                            end = new Date(start.getTime() + durationMinutes * 60 * 1000);
                            // Populate the form fields so users see the computed end
                            const endDateEl = document.getElementById('quickEndDate');
                            const endTimeEl = document.getElementById('quickEndTime');
                            if (endDateEl) endDateEl.value = `${end.getFullYear()}-${String(end.getMonth()+1).padStart(2,'0')}-${String(end.getDate()).padStart(2,'0')}`;
                            if (endTimeEl) endTimeEl.value = `${String(end.getHours()).padStart(2,'0')}:${String(end.getMinutes()).padStart(2,'0')}`;
                        }

                        const startIso = start.toISOString();
                        const endIso = end?.toISOString() || startIso;

                        // Prefill the main Add Event modal and open it
                        prefillEventForm({
                            id: '',
                            title,
                            type,
                            startIso,
                            endIso,
                            location,
                            notes
                        });

                        const addEl = document.getElementById('addEventModal');
                        if (addEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                            bootstrap.Modal.getOrCreateInstance(addEl).show();
                        }
                    } catch (err) {
                        console.warn('Failed to handle Quick Add form submit:', err);
                        if (window.Swal?.fire) Swal.fire('Error', 'Could not open the Add Event modal.', 'error');
                    }
                });
            }
        } catch (e) {
            console.warn('Failed to wire Quick Add form:', e);
        }

        // Add event filter functionality (only if calendar initialized)
        const filterButtons = document.querySelectorAll('.calendar-filters .btn');
        if (calendar && filterButtons.length) {
            filterButtons.forEach((button) => {
                button.addEventListener('click', function () {
                    const filter = this.dataset.filter;

                    // Update active button
                    filterButtons.forEach((btn) => btn.classList.remove('active'));
                    this.classList.add('active');

                    // Filter events
                    if (filter === 'all') {
                        // Show all events
                        calendar.getEvents().forEach((event) => {
                            event.setProp('display', 'auto');
                        });
                    } else {
                        // Show only events of selected type
                        calendar.getEvents().forEach((event) => {
                            if (event.extendedProps.type === filter) {
                                event.setProp('display', 'auto');
                            } else {
                                event.setProp('display', 'none');
                            }
                        });
                    }
                });
            });
        }

        // Add legend item click filtering (only if calendar initialized)
        const legendItems = document.querySelectorAll('.legend-item');
        if (calendar && legendItems.length) {
            legendItems.forEach((item) => {
                item.addEventListener('click', function () {
                    const filter = this.dataset.filter;

                    // Find and click the corresponding filter button
                    const filterBtn = document.querySelector(
                        `.calendar-filters .btn[data-filter="${filter}"]`
                    );
                    if (filterBtn) {
                        filterBtn.click();
                    } else {
                        // If no corresponding button, manually apply filter
                        const allBtn = document.querySelector(
                            '.calendar-filters .btn[data-filter="all"]'
                        );
                        if (allBtn) allBtn.classList.remove('active');

                        calendar.getEvents().forEach((event) => {
                            if (event.extendedProps.type === filter) {
                                event.setProp('display', 'auto');
                            } else {
                                event.setProp('display', 'none');
                            }
                        });
                    }
                });
            });
        } else {
            console.log('No legend items found');
        }

        loadTodayClasses();

    } catch (error) {
        console.error('Error initializing calendar:', error);
    }

    // Helper: fetch events range
    function fetchEventsRange(startIso, endIso) {
        const url = `${EVENTS_API}?start=${encodeURIComponent(startIso)}&end=${encodeURIComponent(endIso)}`;
        return fetch(url, { credentials: 'same-origin' })
            .then(r => r.json())
            .then(d => (d && d.success && Array.isArray(d.events)) ? d.events : [])
            .catch(() => []);
    }

    // Helper function to load today's classes
    function loadTodayClasses() {
        try {
            const todayClassesContainer = document.querySelector('.today-classes');
            if (!todayClassesContainer) {
                console.log("Today's classes container not found");
                return;
            }

            // Get current date
            const today = new Date();
            const startIso = new Date(today.getFullYear(), today.getMonth(), today.getDate(), 0, 0, 0).toISOString();
            const endIso = new Date(today.getFullYear(), today.getMonth(), today.getDate(), 23, 59, 59).toISOString();

            todayClassesContainer.innerHTML = '<div class="text-muted">Loading…</div>';

            fetchEventsRange(startIso, endIso).then((events) => {
                const todayEvents = events.sort((a, b) => new Date(a.start) - new Date(b.start));

                todayClassesContainer.innerHTML = '';
                if (todayEvents.length === 0) {
                    todayClassesContainer.innerHTML = '<p class="text-muted text-center">No classes scheduled for today</p>';
                    return;
                }

                todayEvents.forEach((event) => {
                    const startTime = new Date(event.start).toLocaleTimeString([], {
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                    const endTime = new Date(event.end).toLocaleTimeString([], {
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                    const eventType = event.type;
                    const colors = eventColors[eventType] || eventColors.other;
                    const eventElement = document.createElement('div');
                    eventElement.className = 'upcoming-event mb-3 p-2 border-start border-3 rounded-2';
                    eventElement.style.borderColor = colors.backgroundColor;
                    eventElement.style.backgroundColor = 'rgba(' + hexToRgb(colors.backgroundColor) + ', 0.1)';
                    eventElement.innerHTML = `
                        <div class="d-flex justify-content-between">
                            <strong>${event.title}</strong>
                            <span class="badge" style="background-color: ${colors.backgroundColor}">${capitalizeFirstLetter(eventType)}</span>
                        </div>
                        <div class="event-time small">${startTime} - ${endTime}</div>
                        <div class="small text-muted">${event.location || ''}</div>
                    `;
                    todayClassesContainer.appendChild(eventElement);
                });
            });
        } catch (error) {
            console.error("Error loading today's classes:", error);
        }
    }

    function wireExport() {
        const btn = document.getElementById('exportSchedule');
        if (!btn) return;
        btn.addEventListener('click', () => {
            window.open(`${EVENTS_API}?export=ics`, '_blank');
        });
    }

    function wireAddEventModal(calendar) {
        const repeatCb = document.getElementById('repeatEvent');
        const repeatOpts = document.getElementById('repeatOptions');
        if (repeatCb && repeatOpts) {
            repeatCb.addEventListener('change', () => {
                repeatOpts.style.display = repeatCb.checked ? '' : 'none';
            });
        }

        const saveBtn = document.getElementById('saveEventBtn');
        if (!saveBtn) {
            console.warn('[Schedule] Save button #saveEventBtn not found');
            return;
        }
        // One-time binding guard to avoid duplicate listeners
        if (saveBtn.dataset.bound === '1') {
            console.debug('[Schedule] Save button already bound; skipping duplicate listener');
            return;
        }
        saveBtn.dataset.bound = '1';
        console.debug('[Schedule] Save button bound');
        saveBtn.addEventListener('click', async () => {
            console.debug('[Schedule] Save clicked');
            // Prevent duplicate submissions if a save is already in progress
            if (saveBtn.dataset.loading === '1' || saveBtn.disabled) {
                console.debug('[Schedule] Save already in progress; click ignored');
                return;
            }
            let originalHtml = null;
            let loadingApplied = false;
            try {
                // Apply loading/disabled state to the Save button ASAP to avoid race on ultra-fast double-clicks
                try {
                    originalHtml = saveBtn.innerHTML;
                    saveBtn.disabled = true;
                    saveBtn.dataset.loading = '1';
                    saveBtn.setAttribute('aria-busy', 'true');
                    saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Saving...';
                    loadingApplied = true;
                } catch (_) { /* no-op visual enhancement */ }

                const title = (document.getElementById('eventTitleInput')?.value || '').trim();
                const type = (document.getElementById('eventTypeSelect')?.value || 'other').trim();
                const startDate = (document.getElementById('startDateInput')?.value || '').trim();
                const startTime = (document.getElementById('startTimeInput')?.value || '').trim();
                const endDate = (document.getElementById('endDateInput')?.value || '').trim();
                const endTime = (document.getElementById('endTimeInput')?.value || '').trim();
                const location = (document.getElementById('eventLocationInput')?.value || '').trim();
                const notes = (document.getElementById('eventNotesInput')?.value || '').trim();
                const idVal = (document.getElementById('eventIdInput')?.value || '').trim();
                console.debug('[Schedule] Gathered form values', { titleLen: title.length, type, startDate, startTime, endDate, endTime, hasId: !!idVal });

                // Helper to toggle Bootstrap invalid state
                const toggleInvalid = (id, isInvalid) => {
                    const el = document.getElementById(id);
                    if (!el) return;
                    if (isInvalid) el.classList.add('is-invalid');
                    else el.classList.remove('is-invalid');
                };

                // Validate required fields with visual feedback
                const missing = {
                    eventTitleInput: !title,
                    startDateInput: !startDate,
                    startTimeInput: !startTime,
                    endDateInput: !endDate,
                    endTimeInput: !endTime,
                };
                Object.entries(missing).forEach(([id, bad]) => toggleInvalid(id, bad));
                if (Object.values(missing).some(Boolean)) {
                    console.warn('[Schedule] Validation failed: missing required fields', { title, startDate, startTime, endDate, endTime });
                    if (window.Swal?.fire) {
                        Swal.fire('Missing Information', 'Please complete the title, start date/time, and end date/time.', 'warning');
                    }
                    return;
                }

                const startIso = new Date(`${startDate}T${startTime}:00`).toISOString();
                const endIso = new Date(`${endDate}T${endTime}:00`).toISOString();
                if (new Date(endIso) <= new Date(startIso)) {
                    console.warn('[Schedule] Validation failed: end before or equal to start', { startIso, endIso });
                    toggleInvalid('endDateInput', true);
                    toggleInvalid('endTimeInput', true);
                    if (window.Swal?.fire) {
                        Swal.fire('Invalid Time Range', 'End time must be after the start time.', 'warning');
                    } else {
                        console.warn('End time must be after start time.');
                    }
                    return;
                } else {
                    toggleInvalid('endDateInput', false);
                    toggleInvalid('endTimeInput', false);
                }

                const isUpdate = !!idVal;
                // Students can only create/update personal event types
                if (IS_STUDENT && !PERSONAL_TYPES.includes(type)) {
                    console.warn('[Schedule] RBAC blocked: non-personal type selected by student', { type });
                    if (window.Swal?.fire) {
                        Swal.fire('Not Allowed', 'Students can only create personal events (Study/Other).', 'warning');
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Restricted Action',
                                text: 'Students can only create personal events (study/other).'
                            });
                        } else {
                            console.error('Students can only create personal events (study/other).');
                        }
                    }
                    return;
                }
                const payload = isUpdate
                    ? { id: idVal, title, type, start: startIso, end: endIso, location, notes }
                    : { title, type, start: startIso, end: endIso, location, notes };
                console.debug('[Schedule] Sending save request', { method: isUpdate ? 'PUT' : 'POST', url: EVENTS_API, payload });

                const res = await fetch(EVENTS_API, {
                    method: isUpdate ? 'PUT' : 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (!data || data.success !== true) {
                    throw new Error(data?.message || 'Failed to save event');
                }
                console.debug('[Schedule] Save response OK', { id: data?.event?.id, isUpdate });

                const e = data.event;
                if (isUpdate) {
                    if (calendar) {
                        // Update existing event in the calendar
                        const existing = calendar.getEventById(idVal);
                        if (existing) {
                            existing.setProp('title', e.title);
                            existing.setExtendedProp('type', e.type || 'other');
                            existing.setExtendedProp('location', e.location || '');
                            existing.setExtendedProp('description', e.notes || '');
                            if (e.start) existing.setStart(e.start);
                            if (e.end) existing.setEnd(e.end);
                            console.debug('[Schedule] Updated existing calendar event', { id: idVal });
                        } else {
                            // Fallback: add if not found
                            calendar.addEvent({
                                id: e.id,
                                title: e.title,
                                start: e.start,
                                end: e.end,
                                extendedProps: {
                                    type: e.type || 'other',
                                    location: e.location || '',
                                    description: e.notes || ''
                                }
                            });
                            console.debug('[Schedule] Existing not found; added new calendar event', { id: e.id });
                        }
                    }
                } else {
                    if (calendar) {
                        // Add to calendar quickly
                        calendar.addEvent({
                            id: e.id,
                            title: e.title,
                            start: e.start,
                            end: e.end,
                            extendedProps: {
                                type: e.type || 'other',
                                location: e.location || '',
                                description: e.notes || '',
                                isOfficial: false
                            }
                        });
                        console.debug('[Schedule] Added new calendar event', { id: e.id });
                    }
                }

                // Close modal and reset form
                const modalEl = document.getElementById('addEventModal');
                if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                }
                const form = document.getElementById('addEventForm');
                if (form) form.reset();
                const idInput = document.getElementById('eventIdInput');
                if (idInput) idInput.value = '';

                // Refresh side widgets
                loadTodayClasses();
                // Notify parent dashboard to refresh today's schedule (cross-window sync)
                try {
                    if (window.parent && window.parent !== window) {
                        window.parent.postMessage({ source: 'student-schedule', action: 'schedule-updated' }, window.location.origin);
                    }
                } catch (_) { /* ignore postMessage errors */ }

                // Show success toast/modal
                if (window.Swal?.fire) {
                    Swal.fire({
                        title: 'Saved',
                        text: isUpdate ? 'Your event was updated.' : 'Your event was added to the calendar.',
                        icon: 'success',
                        timer: 1400,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                }
            } catch (err) {
                console.error('Save event failed:', err);
                const msg = (err && err.message) ? err.message : 'Failed to save event. Please try again.';
                if (window.Swal?.fire) {
                    Swal.fire('Save Failed', msg, 'error');
                } else {
                    alert(msg);
                }
            } finally {
                // Always restore the Save button state if we applied a loading state
                try {
                    if (loadingApplied) {
                        saveBtn.disabled = false;
                        saveBtn.dataset.loading = '0';
                        saveBtn.removeAttribute('aria-busy');
                        if (originalHtml !== null) saveBtn.innerHTML = originalHtml;
                    }
                } catch (_) { /* ignore restore errors */ }
            }
        });
    }

    // Prefill Add Event form for create/edit
    function prefillEventForm(evt) {
        try {
            const { id, title, type, startIso, endIso, location, notes } = evt || {};
            const idInput = document.getElementById('eventIdInput');
            const titleInput = document.getElementById('eventTitleInput');
            const typeSelect = document.getElementById('eventTypeSelect');
            const startDateInput = document.getElementById('startDateInput');
            const startTimeInput = document.getElementById('startTimeInput');
            const endDateInput = document.getElementById('endDateInput');
            const endTimeInput = document.getElementById('endTimeInput');
            const locationInput = document.getElementById('eventLocationInput');
            const notesInput = document.getElementById('eventNotesInput');

            if (idInput) idInput.value = id || '';
            if (titleInput) titleInput.value = title || '';
            if (typeSelect) typeSelect.value = type || 'other';

            const toParts = (iso) => {
                if (!iso) return { d: '', t: '' };
                try {
                    const dt = new Date(iso);
                    const yyyy = dt.getFullYear();
                    const mm = String(dt.getMonth() + 1).padStart(2, '0');
                    const dd = String(dt.getDate()).padStart(2, '0');
                    const HH = String(dt.getHours()).padStart(2, '0');
                    const MM = String(dt.getMinutes()).padStart(2, '0');
                    return { d: `${yyyy}-${mm}-${dd}`, t: `${HH}:${MM}` };
                } catch { return { d: '', t: '' }; }
            };

            const s = toParts(startIso);
            const e = toParts(endIso);
            if (startDateInput) startDateInput.value = s.d;
            if (startTimeInput) startTimeInput.value = s.t;
            if (endDateInput) endDateInput.value = e.d;
            if (endTimeInput) endTimeInput.value = e.t;
            if (locationInput) locationInput.value = location || '';
            if (notesInput) notesInput.value = notes || '';
        } catch (e) {
            console.error('Failed to prefill event form:', e);
        }
    }

    // Wire actions in Event Details modal (edit/delete)
    function wireEventDetailsActions(calendar) {
        const editBtn = document.getElementById('editEventBtn');
        const deleteBtn = document.getElementById('deleteEventBtn');
        const detailsEl = document.getElementById('eventDetailsModal');

        if (editBtn && detailsEl) {
            editBtn.addEventListener('click', () => {
                try {
                    const raw = detailsEl.dataset.eventJson || '{}';
                    const evt = JSON.parse(raw);
                    // Close details, open add/edit form
                    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        bootstrap.Modal.getOrCreateInstance(detailsEl).hide();
                    }
                    prefillEventForm({
                        id: evt.id || '',
                        title: evt.title || '',
                        type: evt.type || 'other',
                        startIso: evt.start || '',
                        endIso: evt.end || '',
                        location: evt.location || '',
                        notes: evt.notes || ''
                    });
                    const addEl = document.getElementById('addEventModal');
                    if (addEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        bootstrap.Modal.getOrCreateInstance(addEl).show();
                    }
                } catch (e) {
                    console.error('Failed to launch edit modal:', e);
                }
            });
        }

        if (deleteBtn && detailsEl) {
            deleteBtn.addEventListener('click', async () => {
                try {
                    const id = detailsEl.dataset.eventId || '';
                    if (!id) return;

                    if (window.Swal) {
                        const result = await Swal.fire({
                            title: 'Delete this event?',
                            text: "You won't be able to revert this!",
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#d33',
                            cancelButtonColor: '#3085d6',
                            confirmButtonText: 'Yes, delete it!'
                        });
                        if (!result.isConfirmed) return;
                    } else {
                        console.error('SweetAlert2 is not loaded');
                        return;
                    }
                    const res = await fetch(EVENTS_API, {
                        method: 'DELETE',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        body: JSON.stringify({ id })
                    });
                    const data = await res.json();
                    if (!data || data.success !== true) throw new Error(data?.message || 'Delete failed');

                    if (calendar) {
                        const ev = calendar.getEventById(id);
                        if (ev) ev.remove();
                    }
                    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        bootstrap.Modal.getOrCreateInstance(detailsEl).hide();
                    }
                    loadTodayClasses();
                    // Notify parent dashboard to refresh today's schedule (cross-window sync)
                    try {
                        if (window.parent && window.parent !== window) {
                            window.parent.postMessage({ source: 'student-schedule', action: 'schedule-updated' }, window.location.origin);
                        }
                    } catch (_) { /* ignore postMessage errors */ }
                } catch (e) {
                    console.error('Failed to delete event:', e);
                    if (window.Swal?.fire) {
                        Swal.fire('Delete Failed', 'Failed to delete event. Please try again.', 'error');
                    } else {
                        console.error('Failed to delete event. Please try again.');
                    }
                }
            });
        }
    }

    // Helper function to convert hex color to RGB
    function hexToRgb(hex) {
        try {
            // Remove # if present
            hex = hex.replace('#', '');

            // Convert to RGB
            const r = parseInt(hex.substring(0, 2), 16);
            const g = parseInt(hex.substring(2, 4), 16);
            const b = parseInt(hex.substring(4, 6), 16);

            return `${r}, ${g}, ${b}`;
        } catch (error) {
            console.error('Error converting hex to RGB:', error);
            return '0, 0, 0';
        }
    }

    // Helper function to capitalize first letter
    function capitalizeFirstLetter(string) {
        if (!string) return '';
        return string.charAt(0).toUpperCase() + string.slice(1).replace('_', ' ');
    }
});
