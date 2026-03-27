(() => {
    const sectionsList = () => document.getElementById('sectionsList');
    const sectionsEmpty = () => document.getElementById('sectionsEmpty');
    const subjectsList = () => document.getElementById('subjectsList');
    const subjectsEmpty = () => document.getElementById('subjectsEmpty');
    const selectedTitle = () => document.getElementById('selectedSectionTitle');
    const selectedSub = () => document.getElementById('selectedSectionSub');
    // const createOfferingBtn = () => document.getElementById('createOfferingBtn');
    // const assignTeachersBtn = () => document.getElementById('assignTeachersBtn');
    const sectionSearch = () => document.getElementById('sectionSearch');

    let state = {
        sectionId: 0,
        section: null,
        lastKeepAlive: 0,
        studentsAll: [],
        studentsPage: 1,
        studentsPerPage: 9,
        studentsQuery: '',
        facultyAll: []
    };

    document.addEventListener('DOMContentLoaded', () => {
        loadSectionsFixed();
        sectionSearch()?.addEventListener('input', () => filterSections(sectionSearch().value));

        // Enrollment search
        const enrollmentSearch = document.getElementById('enrollmentSearch');
        if (enrollmentSearch) {
            enrollmentSearch.addEventListener('input', (e) => {
                state.studentsQuery = e.target.value.trim().toLowerCase();
                state.studentsPage = 1;
                renderStudentsPage();
            });
        }

        // Add Section Button
        document.getElementById('addSectionBtn')?.addEventListener('click', showAddSectionModal);

        // Add Subject Button
        document.getElementById('addSubjectBtn')?.addEventListener('click', showAddSubjectModal);
        document
            .getElementById('confirmAddSubjectBtn')
            ?.addEventListener('click', submitAddSubject);

        document.getElementById('addStudentBtn')?.addEventListener('click', showAddStudentModal);
        document
            .getElementById('confirmAddStudentBtn')
            ?.addEventListener('click', submitAddStudent);

        // Tab switching (course nav pills)
        const tabs = Array.from(document.querySelectorAll('#courseNavTabs .course-nav-tab'));
        const panes = {
            subjectsPane: document.getElementById('subjectsPane'),
            enrollmentPane: document.getElementById('enrollmentPane'),
            teachersPane: document.getElementById('teachersPane')
        };
        function switchCourseTab(paneId) {
            tabs.forEach((btn) =>
                btn.classList.toggle('active', btn.getAttribute('data-pane') === paneId)
            );
            Object.keys(panes).forEach((k) => {
                const el = panes[k];
                if (!el) return;
                if (k === paneId) {
                    el.classList.add('show');
                    el.classList.add('active');
                } else {
                    el.classList.remove('show');
                    el.classList.remove('active');
                }
            });
        }
        tabs.forEach((btn) =>
            btn.addEventListener('click', () => switchCourseTab(btn.getAttribute('data-pane')))
        );

        // Top nav interactions
        const nav = document.getElementById('cmTopNav');
        function setTopNavActive(target) {
            const navBtns = nav ? nav.querySelectorAll('.main-nav-tab') : [];
            navBtns.forEach((b) =>
                b.classList.toggle('active', b.getAttribute('data-target') === target)
            );
        }
        if (nav) {
            nav.querySelectorAll('.main-nav-tab').forEach((btn) => {
                btn.addEventListener('click', function () {
                    const target = this.getAttribute('data-target');
                    setTopNavActive(target);
                    if (target === 'sections') {
                        document
                            .getElementById('sectionsList')
                            ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    } else if (target === 'subjects') {
                        switchCourseTab('subjectsPane');
                    } else if (target === 'offerings') {
                        switchCourseTab('offeringsPane');
                    } else if (target === 'enrollment') {
                        switchCourseTab('enrollmentPane');
                    } else if (target === 'teachers') {
                        switchCourseTab('teachersPane');
                    }
                });
            });
            setTopNavActive('sections');
        }
        // Initialize active pane
        switchCourseTab('subjectsPane');
        updateCourseNavCounts();
        initStudentsPagination();

        // Keepalive on activity to avoid session 401s
        ['mousemove', 'keydown', 'click', 'scroll', 'touchstart', 'visibilitychange'].forEach(
            (ev) => {
                document.addEventListener(
                    ev,
                    () => {
                        if (document.hidden) return;
                        const now = Date.now();
                        if (now - state.lastKeepAlive > 60000) {
                            state.lastKeepAlive = now;
                            fetch('/NewFolder/admin/backend/api/session_ping.php', {
                                credentials: 'same-origin'
                            }).catch(() => {});
                        }
                    },
                    { passive: true }
                );
            }
        );
    });

    async function loadSectionsFixed() {
        try {
            const endpoints = [
                '/NewFolder/admin/backend/api/sections_simple.php',
                '/NewFolder/admin/backend/api/section_overview.php',
                '/NewFolder/admin/backend/api/sections.php',
                '/NewFolder/student/backend/api/sections.php'
            ];
            let list = [];
            for (const url of endpoints) {
                try {
                    const resp = await fetch(url, {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    });
                    if (resp.status === 401) {
                        Swal?.fire({
                            icon: 'warning',
                            title: 'Session expired',
                            text: 'Please log in again to manage sections.'
                        });
                        break;
                    }
                    if (!resp.ok) continue;
                    let data = null;
                    try {
                        data = await resp.json();
                    } catch (_) {}
                    if (!data) continue;
                    list = Array.isArray(data?.sections)
                        ? data.sections
                        : Array.isArray(data?.items)
                          ? data.items
                          : Array.isArray(data?.data)
                            ? data.data
                            : Array.isArray(data)
                              ? data
                              : [];
                    if (list && list.length) break;
                } catch (_) {}
            }
            if (list && list.length) {
                renderSections(list);
                if (!state.sectionId && list[0]?.id) {
                    selectSection(Number(list[0].id));
                }
            }
            updateCourseNavCounts();
        } catch (e) {
            renderSections([]);
        }
    }

    function updateCourseNavCounts() {
        const setCount = (id, n) => {
            const el = document.getElementById(id);
            if (el) el.textContent = String(n || 0);
        };
        try {
            setCount(
                'subjects-count',
                (document.getElementById('subjectsListBody')?.querySelectorAll('tr') || []).length
            );
            setCount(
                'teachers-count',
                (
                    document.getElementById('teachersList')?.querySelectorAll('.list-group-item') ||
                    []
                ).length
            );
            setCount(
                'enrollment-count',
                (
                    document.getElementById('studentsList')?.querySelectorAll('.list-group-item') ||
                    []
                ).length
            );
        } catch (_) {}
    }

    async function loadSections() {
        try {
            const resp = await fetch('/NewFolder/admin/backend/api/sections.php', {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            if (!resp.ok) {
                renderSections([]);
                return;
            }
            const data = await resp.json().catch(() => null);
            const list = Array.isArray(data?.sections)
                ? data.sections
                : Array.isArray(data?.items)
                  ? data.items
                  : Array.isArray(data?.data)
                    ? data.data
                    : [];
            renderSections(list);
            if (!state.sectionId && list[0]?.id) {
                selectSection(Number(list[0].id));
            }
            updateCourseNavCounts();
        } catch (e) {
            renderSections([]);
        }
    }

    async function confirmDeleteSection(id) {
        Swal.fire({
            title: 'Delete Section?',
            text: 'This will delete the section and all its associations. This action cannot be undone!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then(async (result) => {
            if (result.isConfirmed) {
                try {
                    const resp = await fetch('/NewFolder/admin/backend/api/delete_section.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN
                        },
                        body: JSON.stringify({ id: id })
                    });
                    const data = await resp.json().catch(() => null);

                    if (data && data.success) {
                        Swal.fire('Deleted!', 'Section has been deleted.', 'success');
                        loadSectionsFixed();
                        // Clear selection if deleted
                        if (Number(state.sectionId) === Number(id)) {
                            state.sectionId = 0;
                            selectedTitle().textContent = 'Select a section';
                            selectedSub().textContent =
                                'Courses, sections, students and instructors';
                            renderSubjects([]);
                            renderInstructors([]);
                            renderStudents([]);
                        }
                    } else {
                        Swal.fire(
                            'Error',
                            (data && data.message) || 'Failed to delete section',
                            'error'
                        );
                    }
                } catch (e) {
                    Swal.fire('Error', 'Network error', 'error');
                }
            }
        });
    }

    function renderSections(list) {
        const container = sectionsList();
        if (!container) return;
        const items = Array.isArray(list) ? list : [];
        const emptyEl = sectionsEmpty();
        if (emptyEl && emptyEl.style) {
            emptyEl.textContent = items.length ? '' : 'No sections found.';
            emptyEl.style.display = items.length ? 'none' : '';
        }
        container.innerHTML = items
            .map(
                (s) => `
      <div class="list-group-item list-group-item-action d-flex justify-content-between align-items-center ${Number(s.id) === Number(state.sectionId) ? 'active' : ''}" data-id="${Number(s.id) || 0}" style="cursor: pointer;">
        <div class="flex-grow-1">
          <div class="fw-semibold">${escapeHtml(s.name || s.section_name || 'Section')}</div>
          <small class="text-muted">${escapeHtml(s.code || s.section_code || '')}</small>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-secondary">${escapeHtml(String(s.size || s.student_count || ''))}</span>
            <button class="btn btn-sm btn-outline-danger p-1 ms-2 delete-section-btn" data-id="${Number(s.id)}" title="Delete Section" style="z-index: 2; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; border-radius: 4px;">
                <i class="fas fa-trash fa-sm"></i>
            </button>
        </div>
      </div>
    `
            )
            .join('');
        container.querySelectorAll('.list-group-item').forEach((el) => {
            el.addEventListener('click', (e) => {
                // Prevent selection if clicking delete button
                if (e.target.closest('.delete-section-btn')) return;
                selectSection(Number(el.getAttribute('data-id')));
            });
        });

        // Attach delete handlers
        container.querySelectorAll('.delete-section-btn').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation(); // Stop event bubbling
                const id = btn.getAttribute('data-id');
                confirmDeleteSection(id);
            });
        });
    }

    async function selectSection(id) {
        state.sectionId = id;
        const item = sectionsList()?.querySelector(`.list-group-item[data-id="${id}"]`);
        sectionsList()
            ?.querySelectorAll('.list-group-item')
            .forEach((el) => el.classList.remove('active'));
        item && item.classList.add('active');
        const name = item
            ? item.querySelector('.fw-semibold')?.textContent || 'Section'
            : 'Section';
        const code = item ? item.querySelector('.text-muted')?.textContent || '' : '';
        selectedTitle().textContent = name;
        selectedSub().textContent = code ? code : 'Subjects, offerings, teachers and enrollment';
        // Removed Create Section control
        // assignTeachersBtn().disabled = false; // Removed
        await loadSubjects(id);
        await loadSectionMembers(id);
        const addStudentBtn = document.getElementById('addStudentBtn');
        if (addStudentBtn) addStudentBtn.style.display = Number(id) > 0 ? '' : 'none';
        const studentsTitle = document.getElementById('studentsListTitle');
        const studentsSub = document.getElementById('studentsListSub');
        if (studentsTitle) studentsTitle.textContent = 'Students — ' + name;
        if (studentsSub) studentsSub.textContent = code || 'Selected section';
    }

    function showAddSubjectModal() {
        if (!state.sectionId) {
            if (window.Swal) Swal.fire('Error', 'Please select a section first', 'warning');
            else alert('Please select a section first');
            return;
        }
        const modalEl = document.getElementById('addSubjectModal');
        if (!modalEl) return;

        const modal = new bootstrap.Modal(modalEl);
        const select = document.getElementById('addSubjectSelect');
        if (select) select.innerHTML = '<option>Loading...</option>';

        fetch('/NewFolder/admin/backend/api/list_courses.php?_t=' + Date.now(), {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json' }
        })
            .then((r) => r.json())
            .then((data) => {
                if (select) {
                    if (data.success && Array.isArray(data.items)) {
                        // Filter out existing subjects
                        const existingIds = (state.currentSubjects || []).map((s) => Number(s.id));
                        const available = data.items
                            .map((c) => ({
                                id: Number(c.id),
                                code: String(c.course_code || c.code || ''),
                                name: String(c.course_name || c.name || '')
                            }))
                            .filter((c) => !existingIds.includes(c.id));

                        if (available.length === 0) {
                            select.innerHTML =
                                '<option value="">No available subjects to assign</option>';
                        } else {
                            select.innerHTML =
                                '<option value="">Select Subject</option>' +
                                available
                                    .map(
                                        (c) =>
                                            `<option value="${c.id}">${c.code} - ${c.name}</option>`
                                    )
                                    .join('');
                        }
                    } else {
                        select.innerHTML = '<option value="">Error loading subjects</option>';
                    }
                }
            })
            .catch(() => {
                if (select) select.innerHTML = '<option value="">Error loading subjects</option>';
            });

        modal.show();
    }

    async function submitAddSubject() {
        const select = document.getElementById('addSubjectSelect');
        const courseId = select ? select.value : 0;

        if (!courseId || isNaN(courseId)) {
            if (window.Swal) Swal.fire('Warning', 'Please select a subject', 'warning');
            else alert('Please select a subject');
            return;
        }

        try {
            const resp = await fetch('/NewFolder/admin/backend/api/add_section_subject.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ section_id: state.sectionId, course_id: courseId })
            });
            const data = await resp.json();

            if (data.success) {
                const modalEl = document.getElementById('addSubjectModal');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();

                if (window.Swal) Swal.fire('Success', data.message, 'success');
                else alert(data.message);

                loadSubjects(state.sectionId);
            } else {
                if (window.Swal) Swal.fire('Error', data.error || 'Failed to assign', 'error');
                else alert(data.error || 'Failed to assign');
            }
        } catch (e) {
            if (window.Swal) Swal.fire('Error', 'Network error', 'error');
            else alert('Network error');
        }
    }

    async function loadSubjects(sectionId) {
        // Show/Hide Assign Button
        const addBtn = document.getElementById('addSubjectBtn');
        if (addBtn) addBtn.style.display = Number(sectionId) > 0 ? '' : 'none';

        try {
            let list = [];
            if (Number(sectionId || 0) > 0) {
                const resp = await fetch(
                    '/NewFolder/admin/backend/api/section_subjects.php?section_id=' +
                        encodeURIComponent(sectionId) +
                        '&_t=' +
                        Date.now(),
                    { headers: { Accept: 'application/json' }, credentials: 'same-origin' }
                );
                const data = await resp.json().catch(() => null);
                list = Array.isArray(data?.data) ? data.data : [];
            } else {
                list = [];
            }
            state.currentSubjects = list;
            renderSubjects(list);
            try {
                document.getElementById('cm-count-subjects').textContent = String(
                    (list || []).length
                );
            } catch (_) {}
        } catch (e) {
            renderSubjects([]);
        }
    }

    function renderSubjects(list) {
        const tbody = document.getElementById('subjectsListBody');
        const table = document.getElementById('subjectsTable');
        const empty = document.getElementById('subjectsEmpty');

        const items = Array.isArray(list) ? list : [];

        if (table) table.style.display = items.length ? '' : 'none';
        if (empty) empty.style.display = items.length ? 'none' : '';

        if (!tbody) return;

        tbody.innerHTML = items
            .map(
                (x) => `
      <tr data-id="${Number(x.id) || 0}">
        <td><span class="fw-medium">${escapeHtml(x.code || '')}</span></td>
        <td>${escapeHtml(x.name || x.subject_name || 'Subject')}</td>
        <td>${escapeHtml(x.faculty_clean || '-')}</td>
        <td class="text-end">
          <button class="btn btn-sm btn-outline-danger" title="Delete subject" data-del="${Number(x.id) || 0}"><i class="fas fa-trash"></i></button>
        </td>
      </tr>
    `
            )
            .join('');

        tbody.querySelectorAll('[data-del]').forEach((btn) => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                const cid = Number(btn.getAttribute('data-del') || 0);
                if (!cid) return;
                if (window.Swal) {
                    const ret = await Swal.fire({
                        icon: 'warning',
                        title: 'Remove subject from section?',
                        text: 'This will unassign the subject from the selected section. Faculty assignments will remain unchanged.',
                        showCancelButton: true,
                        confirmButtonText: 'Remove',
                        confirmButtonColor: '#dc3545'
                    });
                    if (!ret.isConfirmed) return;
                } else if (!confirm('Delete subject?')) {
                    return;
                }
                try {
                    const resp = await fetch(
                        '/NewFolder/admin/backend/api/unassign_subject_from_section.php',
                        {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': CSRF_TOKEN
                            },
                            body: JSON.stringify({ section_id: state.sectionId, course_id: cid })
                        }
                    );
                    const data = await resp.json().catch(() => null);
                    if (!resp.ok || !data || data.success === false) {
                        const msg = data && data.error ? data.error : 'Delete failed';
                        if (window.Swal)
                            Swal.fire({ icon: 'error', title: 'Delete failed', text: msg });
                        else alert(msg);
                        return;
                    }
                    // Remove item from UI
                    const row = btn.closest('tr');
                    row && row.remove();
                    updateCourseNavCounts();
                } catch (err) {
                    if (window.Swal)
                        Swal.fire({
                            icon: 'error',
                            title: 'Network error',
                            text: String((err && err.message) || err)
                        });
                    else alert('Network error');
                }
            });
        });

        updateCourseNavCounts();
    }

    // --- Assign Subject Modal Logic ---
    // (Functionality moved to user_management.php)

    async function loadSectionMembers(id) {
        try {
            const resp = await fetch(
                '/NewFolder/admin/backend/api/section_overview.php?section_id=' +
                    encodeURIComponent(id),
                {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                }
            );
            if (resp.status === 401) {
                Swal?.fire({
                    icon: 'warning',
                    title: 'Session expired',
                    text: 'Please log in again.'
                });
                return;
            }
            const data = await resp.json().catch(() => null);
            const arr = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : [];
            const selected = (arr || []).find((s) => Number(s.id) === Number(id));
            const faculty = selected?.faculty || [];
            const students = selected?.students || [];
            renderInstructors(faculty);
            state.facultyAll = faculty;
            state.studentsAll = Array.isArray(students) ? students : [];
            state.studentsPage = 1;

            // Clear enrollment search when switching/loading section
            state.studentsQuery = '';
            const enrollmentSearch = document.getElementById('enrollmentSearch');
            if (enrollmentSearch) enrollmentSearch.value = '';

            state.studentsPerPage = Number(
                document.getElementById('students-items-per-page')?.value || 9
            );
            renderStudentsPage();
            updateCourseNavCounts();
        } catch (e) {
            renderInstructors([]);
            state.studentsAll = [];
            renderStudentsPage();
        }
    }

    function renderInstructors(list) {
        const el = document.getElementById('teachersList');
        const empty = document.getElementById('teachersEmpty');
        const header = document.getElementById('teachersHeader');
        const totalChip = document.getElementById('teachersTotal');
        const items = Array.isArray(list) ? list : [];
        if (empty) empty.style.display = items.length ? 'none' : '';
        if (header) header.style.display = items.length ? '' : 'none';
        if (totalChip) totalChip.textContent = `${items.length} Total`;
        if (!el) return;
        el.innerHTML = items
            .map((it) => {
                const initials =
                    (it.name || '')
                        .split(' ')
                        .map((s) => s[0])
                        .join('')
                        .substring(0, 2)
                        .toUpperCase() || 'IN';
                const idn = it.id_number || it.username || '';
                const email = it.email || '';
                return `
        <div class="list-group-item">
          <div class="instructor-card d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
              <div class="avatar-chip instructor-avatar">${escapeHtml(initials)}</div>
              <div>
                <div class="fw-semibold">${escapeHtml(it.name || 'Instructor')}</div>
                <small class="text-muted">ID: ${escapeHtml(idn || '-')}</small>
                <div class="text-muted">Email: ${escapeHtml(email || '-')}</div>
              </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary" data-copy="${escapeHtml(idn)}" title="Copy ID"><i class="fas fa-clipboard"></i></button>
                <button class="btn btn-sm btn-outline-danger" data-remove-faculty="${it.id}" title="Remove Instructor"><i class="fas fa-trash"></i></button>
            </div>
          </div>
        </div>`;
            })
            .join('');
        el.querySelectorAll('[data-copy]').forEach((b) =>
            b.addEventListener('click', () =>
                navigator.clipboard?.writeText(b.getAttribute('data-copy') || '')
            )
        );
        el.querySelectorAll('[data-remove-faculty]').forEach((b) =>
            b.addEventListener('click', async () => {
                const facId = b.getAttribute('data-remove-faculty');
                if (!facId) return;

                // Confirm Removal
                if (window.Swal) {
                    const ret = await Swal.fire({
                        icon: 'warning',
                        title: 'Remove Instructor?',
                        text: 'This will remove the instructor from this section.',
                        showCancelButton: true,
                        confirmButtonText: 'Remove',
                        confirmButtonColor: '#dc3545'
                    });
                    if (!ret.isConfirmed) return;
                } else if (!confirm('Remove instructor?')) {
                    return;
                }

                try {
                    // Call backend to remove
                    const resp = await fetch(
                        '/NewFolder/admin/backend/api/unassign_instructor_from_section.php',
                        {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': CSRF_TOKEN
                            },
                            body: JSON.stringify({
                                section_id: state.sectionId,
                                faculty_id: facId,
                                // If we want to remove from a specific subject, we'd need that context.
                                // But here we are in the "Instructors" tab which lists ALL instructors for the section.
                                // The backend 'unassign_instructor_from_section.php' might require a subject_id if strict mode is on.
                                // If we pass subject_id=0, it might fallback to legacy behavior or fail if strict.
                                // Let's check if we can remove them globally from the section or if we need to ask "Which subject?".
                                // For now, let's try passing 0 (legacy cleanup) or handle strictness.
                                subject_id: 0
                            })
                        }
                    );
                    const data = await resp.json().catch(() => null);

                    if (data && data.success) {
                        if (window.Swal)
                            Swal.fire('Removed', 'Instructor removed from section.', 'success');
                        // Reload members
                        loadSectionMembers(state.sectionId);
                    } else {
                        // If strict mode requires subject_id, we might need a different UI or API.
                        // Assuming legacy '0' works for "remove from all subjects in this section" or similar logic
                        // if implemented in the backend service.
                        const msg = data && data.error ? data.error : 'Failed to remove';
                        if (window.Swal) Swal.fire({ icon: 'error', title: 'Error', text: msg });
                    }
                } catch (e) {
                    if (window.Swal) Swal.fire({ icon: 'error', title: 'Network Error' });
                }
            })
        );
    }

    function renderStudents(items) {
        const listEl = document.getElementById('studentsList');
        const emptyEl = document.getElementById('studentsEmpty');
        const totalChip = document.getElementById('studentsTotal');
        const arr = Array.isArray(items) ? items : [];
        if (emptyEl) emptyEl.style.display = arr.length ? 'none' : '';
        if (totalChip) {
            totalChip.style.display = arr.length ? '' : 'none';
            totalChip.textContent = `${arr.length} Total`;
        }
        if (!listEl) return;
        listEl.innerHTML = arr
            .map((it) => {
                const idnRaw = it.id_number || it.username || '';
                const nameRaw = it.name || '';
                const name = escapeHtml(nameRaw && nameRaw !== idnRaw ? nameRaw : 'No Name');
                const idn = escapeHtml(idnRaw);
                const email = escapeHtml(it.email || '');
                const initials =
                    (name === 'No Name'
                        ? 'NN'
                        : (name || '')
                              .trim()
                              .split(/\s+/)
                              .map((s) => s[0])
                              .join('')
                              .substring(0, 2)
                              .toUpperCase()) || 'NN';
                return `<div class="list-group-item">
        <div class="member-card d-flex justify-content-between align-items-center">
          <div class="d-flex align-items-center gap-3">
            <div class="avatar-chip student-avatar">${initials}</div>
            <div>
              <div class="fw-semibold">${name}</div>
              <div class="d-flex align-items-center gap-2">
                <span class="badge bg-dark text-white">ID: ${idn || '-'}</span>
                <span class="badge bg-success">Active</span>
              </div>
              <div class="text-muted">Email: ${email || '-'}</div>
            </div>
          </div>
          <button class="btn btn-sm btn-outline-secondary" data-copy="${idn}" title="Copy ID"><i class="fas fa-clipboard"></i></button>
        </div>
      </div>`;
            })
            .join('');
        listEl
            .querySelectorAll('[data-copy]')
            .forEach((b) =>
                b.addEventListener('click', () =>
                    navigator.clipboard?.writeText(b.getAttribute('data-copy') || '')
                )
            );
    }

    function renderStudentsPage() {
        const all = state.studentsAll || [];
        const q = state.studentsQuery || '';
        const filtered = q
            ? all.filter((s) => {
                  const name = (s.name || '').toLowerCase();
                  const idn = (s.id_number || s.username || '').toLowerCase();
                  const email = (s.email || '').toLowerCase();
                  return name.includes(q) || idn.includes(q) || email.includes(q);
              })
            : all;

        const total = filtered.length;
        const per = Number(state.studentsPerPage || 9);
        const pages = Math.max(1, Math.ceil(total / Math.max(1, per)));
        state.studentsPage = Math.min(Math.max(1, state.studentsPage || 1), pages);
        const startIdx = (state.studentsPage - 1) * per;
        const endIdx = Math.min(startIdx + per, total);
        const slice = filtered.slice(startIdx, endIdx);
        renderStudents(slice);
        const bar = document.getElementById('students-pagination-toolbar');
        const info = document.getElementById('students-pagination-info');
        const status = document.getElementById('students-pagination-status');
        const chip = document.getElementById('students-current-page-chip');
        const btnFirst = document.getElementById('students-page-first');
        const btnPrev = document.getElementById('students-page-prev');
        const btnNext = document.getElementById('students-page-next');
        const btnLast = document.getElementById('students-page-last');
        if (bar) bar.style.display = all.length > 0 ? '' : 'none';
        if (info)
            info.textContent = total > 0 ? `${startIdx + 1} - ${endIdx} of ${total}` : '0 - 0 of 0';
        if (status) status.textContent = total > 0 ? `${total} items` : 'No items';
        if (chip) chip.textContent = String(state.studentsPage);
        if (btnFirst) btnFirst.disabled = state.studentsPage <= 1;
        if (btnPrev) btnPrev.disabled = state.studentsPage <= 1;
        if (btnNext) btnNext.disabled = state.studentsPage >= pages;
        if (btnLast) btnLast.disabled = state.studentsPage >= pages;
    }

    function initStudentsPagination() {
        const selPer = document.getElementById('students-items-per-page');
        const btnFirst = document.getElementById('students-page-first');
        const btnPrev = document.getElementById('students-page-prev');
        const btnNext = document.getElementById('students-page-next');
        const btnLast = document.getElementById('students-page-last');

        if (selPer) {
            selPer.addEventListener('change', (e) => {
                state.studentsPerPage = Number(e.target.value || 9);
                state.studentsPage = 1;
                renderStudentsPage();
            });
        }

        if (btnFirst) {
            btnFirst.addEventListener('click', () => {
                state.studentsPage = 1;
                renderStudentsPage();
            });
        }

        if (btnPrev) {
            btnPrev.addEventListener('click', () => {
                state.studentsPage = Math.max(1, (state.studentsPage || 1) - 1);
                renderStudentsPage();
            });
        }

        if (btnNext) {
            btnNext.addEventListener('click', () => {
                const total = (state.studentsAll || []).length;
                const per = Number(state.studentsPerPage || 9);
                const pages = Math.max(1, Math.ceil(total / Math.max(1, per)));
                state.studentsPage = Math.min(pages, (state.studentsPage || 1) + 1);
                renderStudentsPage();
            });
        }

        if (btnLast) {
            btnLast.addEventListener('click', () => {
                const total = (state.studentsAll || []).length;
                const per = Number(state.studentsPerPage || 9);
                const pages = Math.max(1, Math.ceil(total / Math.max(1, per)));
                state.studentsPage = pages;
                renderStudentsPage();
            });
        }
    }

    function filterSections(q) {
        const items = Array.from(sectionsList()?.querySelectorAll('.list-group-item') || []);
        const needle = String(q || '').toLowerCase();
        let visibleCount = 0;

        items.forEach((el) => {
            const nameEl = el.querySelector('.fw-semibold');
            const codeEl = el.querySelector('.text-muted');

            const name = (nameEl?.textContent || '').toLowerCase();
            const code = (codeEl?.textContent || '').toLowerCase();
            const fullText = (el.textContent || '').toLowerCase();

            const match =
                !needle ||
                name.includes(needle) ||
                code.includes(needle) ||
                fullText.includes(needle);
            el.style.display = match ? '' : 'none';
            if (match) visibleCount++;
        });

        // Show/hide empty message
        const emptyEl = sectionsEmpty();
        if (emptyEl) {
            if (visibleCount === 0) {
                emptyEl.textContent = 'No sections match your search.';
                emptyEl.style.display = 'block';
            } else {
                emptyEl.style.display = 'none';
            }
        }
    }

    function confirmDeleteSection(id) {
        Swal.fire({
            title: 'Delete Section?',
            text: 'This will delete the section and all its associations. This action cannot be undone!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then(async (result) => {
            if (result.isConfirmed) {
                try {
                    const resp = await fetch('/NewFolder/admin/backend/api/delete_section.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: id })
                    });
                    const data = await resp.json().catch(() => null);

                    if (data && data.success) {
                        Swal.fire('Deleted!', 'Section has been deleted.', 'success');
                        loadSectionsFixed();
                        // Clear selection if deleted
                        if (Number(state.sectionId) === Number(id)) {
                            state.sectionId = 0;
                            selectedTitle().textContent = 'Select a section';
                            selectedSub().textContent =
                                'Courses, sections, students and instructors';
                            renderSubjects([]);
                            renderInstructors([]);
                            renderStudents([]);
                        }
                    } else {
                        Swal.fire(
                            'Error',
                            (data && data.message) || 'Failed to delete section',
                            'error'
                        );
                    }
                } catch (e) {
                    Swal.fire('Error', 'Network error', 'error');
                }
            }
        });
    }

    function showAddSectionModal() {
        Swal.fire({
            title: 'Add Section',
            html: `<div class="text-start">
        <label class="form-label">Section Name <span class="text-danger">*</span></label>
        <div class="form-text mb-1">Format: 1-3 digits followed by a letter (e.g. 3A, 12B, 301C)</div>
        <input id="cm-sec-name" class="form-control" placeholder="e.g. 3A" maxlength="4">
        
        <label class="form-label mt-3">Department <span class="text-danger">*</span></label>
        <div class="form-text mb-1">Letters only (max 30 chars)</div>
        <input id="cm-sec-dept" class="form-control" placeholder="e.g. BSIT" maxlength="30">
        
        <div class="mt-3 p-2 bg-light rounded border">
            <small class="text-muted d-block">Generated Code:</small>
            <strong id="cm-generated-code" class="text-primary">-</strong>
        </div>
      </div>`,
            didOpen: () => {
                const nameInput = document.getElementById('cm-sec-name');
                const deptInput = document.getElementById('cm-sec-dept');
                const codePreview = document.getElementById('cm-generated-code');

                function updatePreview() {
                    const n = nameInput.value.trim().toUpperCase();
                    const d = deptInput.value.trim().toUpperCase();
                    codePreview.textContent = n && d ? `${n} - ${d}` : '-';
                }

                nameInput.addEventListener('input', updatePreview);
                deptInput.addEventListener('input', updatePreview);
            },
            showCancelButton: true,
            confirmButtonText: 'Create',
            preConfirm: () => {
                const name = document.getElementById('cm-sec-name').value.trim().toUpperCase();
                const department = document
                    .getElementById('cm-sec-dept')
                    .value.trim()
                    .toUpperCase();

                // Validate Section Name: Allow letters, numbers, spaces, hyphens (flexible)
                const nameRegex = /^[A-Za-z0-9\s\-\.]{1,20}$/;
                if (!nameRegex.test(name)) {
                    Swal.showValidationMessage(
                        'Section Name must be 1-20 characters (letters, numbers, spaces, hyphens allowed)'
                    );
                    return false;
                }

                // Validate Department: Allow letters, numbers, spaces, hyphens, dots
                const deptRegex = /^[A-Za-z0-9\s\-\.]{2,50}$/;
                if (!deptRegex.test(department)) {
                    Swal.showValidationMessage(
                        'Department must be 2-50 characters (letters, numbers, spaces, hyphens allowed)'
                    );
                    return false;
                }

                // Code is auto-generated
                const code = `${name} - ${department}`;

                return { name, department, code };
            }
        }).then(async (r) => {
            if (!r.isConfirmed) return;
            try {
                const resp = await fetch('/NewFolder/admin/backend/api/create_section.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify(r.value)
                });
                const data = await resp.json().catch(() => null);

                if (data && data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Created',
                        text: 'Section created successfully',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    loadSections();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: (data && data.error) || 'Failed to create section'
                    });
                }
            } catch (e) {
                Swal.fire({
                    icon: 'error',
                    title: 'Network Error',
                    text: 'Unable to connect to server'
                });
            }
        });
    }

    // showAddSubjectModal removed

    let addStudentState = { items: [], filtered: [], page: 1, perPage: 9 };

    function showAddStudentModal() {
        if (!state.sectionId) {
            Swal?.fire('Error', 'Please select a section first', 'warning');
            return;
        }
        const modalEl = document.getElementById('addStudentModal');
        const modal = new bootstrap.Modal(modalEl);
        try {
            const label = document.getElementById('addStudentSectionName');
            const titleName = document.getElementById('selectedSectionTitle')?.textContent || '';
            const titleCode = document.getElementById('selectedSectionSub')?.textContent || '';
            if (label)
                label.textContent = titleName
                    ? `for ${titleName}${titleCode ? ' • ' + titleCode : ''}`
                    : '';
        } catch (_) {}
        const listEl = document.getElementById('addStudentList');
        listEl.innerHTML = '<div class="text-center p-3 text-muted">Loading students...</div>';
        fetch('/NewFolder/admin/backend/api/users.php')
            .then((r) => r.json())
            .then((data) => {
                const arr = Array.isArray(data?.data) ? data.data : [];
                const existingIds = (state.studentsAll || []).map((s) => Number(s.id));
                addStudentState.items = arr.filter(
                    (u) =>
                        String(u.role || '').toLowerCase() === 'student' &&
                        !existingIds.includes(Number(u.id))
                );
                addStudentState.filtered = addStudentState.items;
                addStudentState.page = 1;
                renderAddStudentList();
            })
            .catch(() => {
                listEl.innerHTML = '<div class="text-center p-3 text-danger">Network error</div>';
            });
        const searchInput = document.getElementById('addStudentSearch');
        if (searchInput) {
            const newSearch = searchInput.cloneNode(true);
            searchInput.parentNode.replaceChild(newSearch, searchInput);
            newSearch.addEventListener('input', (e) => {
                const q = (e.target.value || '').toLowerCase();
                addStudentState.filtered = addStudentState.items.filter(
                    (it) =>
                        (it.first_name + ' ' + it.last_name).toLowerCase().includes(q) ||
                        String(it.username || '')
                            .toLowerCase()
                            .includes(q) ||
                        String(it.id_number || '')
                            .toLowerCase()
                            .includes(q)
                );
                addStudentState.page = 1;
                renderAddStudentList();
            });
        }
        document.getElementById('addStudentPrev').onclick = () => {
            if (addStudentState.page > 1) {
                addStudentState.page--;
                renderAddStudentList();
            }
        };
        document.getElementById('addStudentNext').onclick = () => {
            const m = Math.ceil(addStudentState.filtered.length / addStudentState.perPage);
            if (addStudentState.page < m) {
                addStudentState.page++;
                renderAddStudentList();
            }
        };
        modal.show();
    }

    function renderAddStudentList() {
        const listEl = document.getElementById('addStudentList');
        const countEl = document.getElementById('addStudentCount');
        const pageEl = document.getElementById('addStudentPage');
        const total = addStudentState.filtered.length;
        if (total === 0) {
            listEl.innerHTML =
                '<div class="text-center p-3 text-muted">No eligible students found.</div>';
            countEl.textContent = '0 items';
            pageEl.textContent = '1';
            return;
        }
        const maxPage = Math.ceil(total / addStudentState.perPage);
        addStudentState.page = Math.min(addStudentState.page, maxPage);
        const start = (addStudentState.page - 1) * addStudentState.perPage;
        const slice = addStudentState.filtered.slice(start, start + addStudentState.perPage);
        listEl.innerHTML = slice
            .map((it) => {
                const full = [it.first_name, it.middle_name, it.last_name]
                    .filter(Boolean)
                    .join(' ')
                    .trim();
                const idn = it.id_number || it.username || '';
                const name = full ? full : 'No Name';
                return `
            <div class="form-check border-bottom py-2">
                <input class="form-check-input add-student-checkbox" type="checkbox" value="${it.id}" id="as_${it.id}">
                <label class="form-check-label d-block" for="as_${it.id}" style="cursor:pointer">
                    <div class="fw-semibold">${escapeHtml(name)}</div>
                    <small class="text-muted">${escapeHtml(idn)}</small>
                </label>
            </div>`;
            })
            .join('');
        countEl.textContent = `${total} items`;
        pageEl.textContent = `${addStudentState.page} / ${maxPage}`;
    }

    async function submitAddStudent() {
        const ids = [];
        document
            .querySelectorAll('.add-student-checkbox:checked')
            .forEach((cb) => ids.push(Number(cb.value)));
        if (!ids.length) {
            Swal?.fire('Warning', 'Select at least one student', 'warning');
            return;
        }
        try {
            const resp = await fetch('/NewFolder/admin/backend/api/assign_section.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    is_bulk: true,
                    user_ids: ids,
                    section_id: state.sectionId,
                    user_role: 'student'
                })
            });
            const data = await resp.json().catch(() => null);
            if (data && data.success) {
                const modalEl = document.getElementById('addStudentModal');
                const modal = bootstrap.Modal.getInstance(modalEl);
                modal && modal.hide();
                Swal?.fire('Success', data.message || 'Students added', 'success');
                await loadSectionMembers(state.sectionId);
            } else {
                Swal?.fire('Error', (data && data.error) || 'Failed to add students', 'error');
            }
        } catch (e) {
            Swal?.fire('Error', 'Network error', 'error');
        }
    }

    function escapeHtml(s) {
        if (s === null || s === undefined) return '';
        const d = document.createElement('div');
        d.textContent = String(s);
        return d.innerHTML;
    }
})();
