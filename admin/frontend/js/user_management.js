// Tab switching functions
function switchTab(tab) {
    const url = new URL(window.location);
    url.searchParams.set('tab', tab);

    // Reset pagination when switching tabs
    if (tab === 'pending') {
        url.searchParams.set('pending_page', '1');
    } else if (tab === 'users') {
        url.searchParams.set('page', '1');
    }

    window.location.href = url.toString();
}

function switchUserType(type) {
    const url = new URL(window.location);
    url.searchParams.set('tab', 'users');
    url.searchParams.set('type', type);
    url.searchParams.set('page', '1'); // Reset to first page when changing type

    window.location.href = url.toString();
}

// Pagination functions
function changeUsersPage(page) {
    const url = new URL(window.location);
    url.searchParams.set('page', page);
    window.location.href = url.toString();
}

function changeUsersItemsPerPage(itemsPerPage) {
    const url = new URL(window.location);
    url.searchParams.set('page', '1'); // Reset to first page when changing items per page
    url.searchParams.set('items_per_page', itemsPerPage);
    window.location.href = url.toString();
}

// Pending registration pagination functions
function changePendingPage(page) {
    const url = new URL(window.location);
    url.searchParams.set('tab', 'pending');
    url.searchParams.set('pending_page', page);
    window.location.href = url.toString();
}

function changePendingItemsPerPage(itemsPerPage) {
    const url = new URL(window.location);
    url.searchParams.set('tab', 'pending');
    url.searchParams.set('pending_page', '1'); // Reset to first page when changing items per page
    url.searchParams.set('pending_items_per_page', itemsPerPage);
    window.location.href = url.toString();
}

// Verified ID pagination functions
function changePreapprovedPage(page) {
    const url = new URL(window.location);
    url.searchParams.set('tab', 'preapproved');
    url.searchParams.set('preapproved_page', page);
    window.location.href = url.toString();
}
function changePreapprovedItemsPerPage(itemsPerPage) {
    const url = new URL(window.location);
    url.searchParams.set('tab', 'preapproved');
    url.searchParams.set('preapproved_page', '1');
    url.searchParams.set('preapproved_items_per_page', itemsPerPage);
    window.location.href = url.toString();
}

// Subjects pagination functions
function changeSubjectsPage(page) {
    const url = new URL(window.location);
    url.searchParams.set('tab', 'subjects');
    url.searchParams.set('subjects_page', page);
    window.location.href = url.toString();
}

function changeSubjectsItemsPerPage(itemsPerPage) {
    const url = new URL(window.location);
    url.searchParams.set('tab', 'subjects');
    url.searchParams.set('subjects_page', '1');
    url.searchParams.set('subjects_items_per_page', itemsPerPage);
    window.location.href = url.toString();
}

// User management functions
async function openAssignSubjectModal(userId) {
    document.getElementById('assignSubjectUserId').value = userId;
    const select = document.getElementById('assignSubjectSelect');
    select.innerHTML = '<option value="">Loading...</option>';

    // Update Current Subject Info
    const currentInfo = document.getElementById('assignSubjectCurrent');
    if (currentInfo) {
        currentInfo.innerHTML =
            '<i class="fas fa-spinner fa-spin me-1"></i> Loading assignments...';
        try {
            const userRes = await fetch('/NewFolder/admin/backend/api/get_user.php?id=' + userId, {
                credentials: 'include'
            });
            const userData = await userRes.json();
            if (userData.success && userData.data.courses) {
                const courses = userData.data.courses;
                if (courses.length > 0) {
                    const courseNames = courses
                        .map((c) => {
                            let label = `${c.course_code} - ${c.course_name}`;
                            let date = c.created_at
                                ? new Date(c.created_at).toLocaleDateString()
                                : '';
                            let desc = c.description
                                ? `<div class="text-muted small mt-1 text-truncate">${c.description}</div>`
                                : '';
                            return `
                            <div class="alert alert-light border mb-2 py-2">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <strong>${label}</strong>
                                        ${desc}
                                    </div>
                                    <span class="badge bg-secondary text-light ms-2">${date}</span>
                                </div>
                            </div>`;
                        })
                        .join('');
                    currentInfo.innerHTML =
                        '<label class="form-label text-muted small">Currently Assigned:</label>' +
                        courseNames;
                } else {
                    currentInfo.innerHTML =
                        '<div class="alert alert-secondary py-2 text-center text-muted small">No subjects currently assigned</div>';
                }
            } else {
                currentInfo.innerHTML =
                    '<div class="alert alert-secondary py-2 text-center text-muted small">No subjects currently assigned</div>';
            }
        } catch (e) {
            console.error(e);
            currentInfo.innerHTML =
                '<div class="alert alert-danger py-2 text-center small">Failed to load current assignments</div>';
        }
    }

    const modal = new bootstrap.Modal(document.getElementById('assignSubjectModal'));
    modal.show();

    try {
        const res = await fetch('/NewFolder/admin/backend/api/list_courses.php', {
            credentials: 'include'
        });
        const data = await res.json();
        if (data.success) {
            if (data.items.length === 0) {
                select.innerHTML = '<option value="">No subjects available</option>';
            } else {
                select.innerHTML =
                    '<option value="">Select Subject</option>' +
                    data.items
                        .map(
                            (c) =>
                                `<option value="${c.id}">${c.course_code} - ${c.course_name}</option>`
                        )
                        .join('');
            }
        } else {
            select.innerHTML = '<option value="">Error loading subjects</option>';
        }
    } catch (e) {
        select.innerHTML = '<option value="">Error loading subjects</option>';
    }
}

async function submitAssignSubject() {
    const userId = document.getElementById('assignSubjectUserId').value;
    const subjectId = document.getElementById('assignSubjectSelect').value;

    if (!subjectId) {
        Swal.fire({ icon: 'warning', title: 'Required', text: 'Please select a subject' });
        return;
    }

    try {
        const res = await fetch('/NewFolder/admin/backend/api/assign_subject.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify({ user_id: userId, subject_id: subjectId, user_role: 'faculty' })
        });
        const data = await res.json();

        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('assignSubjectModal')).hide();
            Swal.fire({
                icon: 'success',
                title: 'Assigned',
                text: 'Subject assigned successfully',
                timer: 1500,
                showConfirmButton: false
            });
            setTimeout(() => location.reload(), 1500);
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.error || 'Failed to assign' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Network error' });
    }
}

function suspendUser(id) {
    Swal.fire({
        title: 'Suspend User?',
        text: 'This user will no longer be able to log in.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ffc107',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, suspend',
        confirmButtonColor: '#ffc107'
    }).then((result) => {
        if (result.isConfirmed) {
            submitUserAction('suspend', id, 'User suspended successfully');
        }
    });
}
window.suspendUser = suspendUser;

function activateUser(id) {
    Swal.fire({
        title: 'Activate User?',
        text: 'This user will be allowed to log in again.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#198754',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, activate'
    }).then((result) => {
        if (result.isConfirmed) {
            submitUserAction('activate', id, 'User activated successfully');
        }
    });
}
window.activateUser = activateUser;

function deleteUser(id) {
    Swal.fire({
        title: 'Delete User?',
        text: 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete'
    }).then((result) => {
        if (result.isConfirmed) {
            submitUserAction('delete', id, 'User deleted successfully');
        }
    });
}

function submitUserAction(action, id, successMsg) {
    const formData = new FormData();
    formData.append('action', action);
    formData.append('id', id);

    fetch('/NewFolder/admin/backend/user_management_backend.php', {
        method: 'POST',
        headers: { 
            Accept: 'application/json',
            'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
        },
        body: formData
    })
        .then(async (response) => {
            const contentType = response.headers.get('content-type');
            if (contentType && contentType.indexOf('application/json') !== -1) {
                const data = await response.json();
                if (data.success) {
                            if (action === 'delete') {
                        const row = document.querySelector(`tr[data-user-id="${id}"]`) || document.getElementById(`user-row-${id}`);
                        if (row) {
                            row.style.transition = 'opacity 0.5s';
                            row.style.opacity = '0';
                            setTimeout(() => row.remove(), 500);

                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted',
                                text: successMsg,
                                timer: 1500,
                                showConfirmButton: false
                            });
                            return; // Skip reload
                        }
                    }

                    if (data.rows_affected !== undefined && data.rows_affected === 0) {
                        Swal.fire(
                            'Warning',
                            'No changes were made. The user might already be in that state.',
                            'warning'
                        ).then(() => location.reload());
                    } else {
                        Swal.fire('Success', successMsg, 'success').then(() => location.reload());
                    }
                } else {
                    Swal.fire('Error', data.message || data.error || 'Action failed', 'error');
                }
            } else {
                // Fallback for redirects or non-JSON responses
                if (response.ok) {
                    Swal.fire('Success', successMsg, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Error', 'Action failed (HTTP ' + response.status + ')', 'error');
                }
            }
        })
        .catch((err) => {
            console.error(err);
            Swal.fire('Error', 'Network error', 'error');
        });
}

// CSV functionality removed to avoid duplication with inline script

async function openAssignSectionModal(userId, role) {
    const modalEl = document.getElementById('assignSectionModal');
    if (!modalEl) {
        Swal.fire('Error', 'Modal not found', 'error');
        return;
    }

    document.getElementById('assignSectionUserId').value = userId;
    document.getElementById('assignSectionUserRole').value = role;
    document.getElementById('assignSectionIsBulk').value = '0'; // Set to single mode
    const select = document.getElementById('assignSectionSelect');
    select.innerHTML = '<option value="">Loading...</option>';

    // Update Current Section Info
    const currentInfo = document.getElementById('assignSectionCurrent');
    if (currentInfo) {
        currentInfo.innerHTML =
            '<i class="fas fa-spinner fa-spin me-1"></i> Loading assignments...';
        try {
            const userRes = await fetch('/NewFolder/admin/backend/api/get_user.php?id=' + userId, {
                credentials: 'include'
            });
            const userData = await userRes.json();
            if (userData.success && userData.data.sections) {
                const sections = userData.data.sections;
                if (sections.length > 0) {
                    const sectionNames = sections
                        .map((s) => {
                            let label = s.name;
                            if (s.code && s.code !== s.name) {
                                if (s.code.includes(s.name)) {
                                    label = s.code;
                                } else if (s.name.includes(s.code)) {
                                    label = s.name;
                                } else {
                                    label = `${s.code} - ${s.name}`;
                                }
                            }
                            return `<span class="badge bg-info text-dark me-1">${label}</span>`;
                        })
                        .join('');
                    currentInfo.innerHTML = 'Currently assigned to: ' + sectionNames;
                } else {
                    currentInfo.innerHTML = 'Currently not assigned to any section.';
                }
            } else {
                currentInfo.innerHTML = '';
            }
        } catch (e) {
            console.error(e);
            currentInfo.innerHTML = '';
        }
    }

    const modal = new bootstrap.Modal(modalEl);
    modal.show();

    try {
        const res = await fetch('/NewFolder/admin/backend/api/sections_simple.php', {
            credentials: 'include'
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (data.success) {
            if (Array.isArray(data.data) && data.data.length > 0) {
                select.innerHTML =
                    '<option value="">Select Section</option>' +
                    data.data
                        .map((s) => {
                            let label = s.name;
                            if (s.code && s.code !== s.name) {
                                if (s.code.includes(s.name)) {
                                    label = s.code;
                                } else if (s.name.includes(s.code)) {
                                    label = s.name;
                                } else {
                                    label = `${s.code} - ${s.name}`;
                                }
                            }
                            return `<option value="${s.id}">${label}</option>`;
                        })
                        .join('');
            } else {
                select.innerHTML = '<option value="">No sections found</option>';
            }
        } else {
            select.innerHTML =
                '<option value="">' + (data.error || 'Error loading sections') + '</option>';
        }
    } catch (e) {
        console.error(e);
        select.innerHTML = '<option value="">Error: ' + e.message + '</option>';
    }
}

// Bulk Assign Section Function
async function openBulkAssignSectionModal() {
    const checkboxes = document.querySelectorAll('.user-checkbox:checked');
    if (checkboxes.length === 0) return;

    const selectedCount = checkboxes.length;

    // Validate roles
    let hasFaculty = false;
    let hasAdmin = false;
    let hasStudent = false;

    checkboxes.forEach((cb) => {
        const role = cb.getAttribute('data-role');
        if (role === 'faculty') hasFaculty = true;
        else if (role === 'admin' || role === 'super_admin') hasAdmin = true;
        else if (role === 'student') hasStudent = true;
    });

    // Rule 1: Admins can NEVER be assigned sections
    if (hasAdmin) {
        Swal.fire({
            icon: 'warning',
            title: 'Action Not Allowed',
            text: 'You cannot assign sections to Administrators.'
        });
        return;
    }

    // Rule 2: Faculty cannot be mixed with Students
    if (hasFaculty && hasStudent) {
        Swal.fire({
            icon: 'warning',
            title: 'Action Not Allowed',
            text: 'You cannot assign sections to both Faculty and Students at the same time. Please select only one user type.'
        });
        return;
    }

    // Rule 3: Faculty can ONLY be assigned individually (Count == 1)
    if (hasFaculty && selectedCount > 1) {
        Swal.fire({
            icon: 'warning',
            title: 'Action Not Allowed',
            text: 'You cannot bulk assign sections to Faculty. Assigning a section to a faculty member sets them as the Class Advisor, which must be done individually to ensure one advisor per section.'
        });
        return;
    }

    // If we are here:
    // 1. It's either all Students (Bulk OK)
    // 2. Or it's a SINGLE Faculty (Individual OK)

    // If Single Faculty, redirect to individual assignment modal
    if (hasFaculty && selectedCount === 1) {
        const userId = checkboxes[0].value;
        openAssignSectionModal(userId, 'faculty');
        return;
    }

    // Otherwise, proceed with Bulk Assignment (Students only)
    const userIds = Array.from(checkboxes).map((cb) => cb.value);

    const modalEl = document.getElementById('assignSectionModal');
    if (!modalEl) return;

    document.getElementById('assignSectionUserId').value = JSON.stringify(userIds);
    document.getElementById('assignSectionUserRole').value = 'student'; // Default to student for bulk
    document.getElementById('assignSectionIsBulk').value = '1'; // Set to bulk mode

    // Hide current info for bulk
    const currentInfo = document.getElementById('assignSectionCurrent');
    if (currentInfo)
        currentInfo.innerHTML = `<div class="alert alert-info py-2"><i class="fas fa-users me-2"></i>Assigning section to <strong>${userIds.length}</strong> selected users</div>`;

    const select = document.getElementById('assignSectionSelect');
    select.innerHTML = '<option value="">Loading...</option>';

    const modal = new bootstrap.Modal(modalEl);
    modal.show();

    // Load sections
    try {
        const res = await fetch('/NewFolder/admin/backend/api/sections_simple.php', {
            credentials: 'include'
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (data.success && Array.isArray(data.data)) {
            select.innerHTML =
                '<option value="">Select Section</option>' +
                data.data
                    .map((s) => {
                        let label = s.name;
                        if (s.code && s.code !== s.name) {
                            if (s.code.includes(s.name)) {
                                label = s.code;
                            } else if (s.name.includes(s.code)) {
                                label = s.name;
                            } else {
                                label = `${s.code} - ${s.name}`;
                            }
                        }
                        return `<option value="${s.id}">${label}</option>`;
                    })
                    .join('');
        } else {
            select.innerHTML = '<option value="">No sections found</option>';
        }
    } catch (e) {
        select.innerHTML = '<option value="">Error loading sections</option>';
    }
}

async function submitAssignSection() {
    const isBulk = document.getElementById('assignSectionIsBulk').value === '1';
    const userIdVal = document.getElementById('assignSectionUserId').value;
    const sectionId = document.getElementById('assignSectionSelect').value;
    const role = document.getElementById('assignSectionUserRole').value;

    if (!sectionId) {
        Swal.fire({ icon: 'warning', title: 'Required', text: 'Please select a section' });
        return;
    }

    try {
        // Determine payload based on mode
        let payload = {};
        if (isBulk) {
            payload = {
                user_ids: JSON.parse(userIdVal),
                section_id: sectionId,
                user_role: role,
                is_bulk: true
            };
        } else {
            payload = {
                user_id: userIdVal,
                section_id: sectionId,
                user_role: role
            };
        }

        const res = await fetch('/NewFolder/admin/backend/api/assign_section.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
            },
            body: JSON.stringify(payload)
        });
        const data = await res.json();

        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('assignSectionModal')).hide();
            Swal.fire({
                icon: 'success',
                title: 'Assigned',
                text: data.message,
                timer: 1500,
                showConfirmButton: false
            });
            setTimeout(() => location.reload(), 1500);
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.error || 'Failed to assign' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Network error' });
    }
}

// Pre-approved IDs Filter
const preapprovedTypeFilter = document.getElementById('preapprovedTypeFilter');
const preapprovedSectionFilter = document.getElementById('preapprovedSectionFilter');
const preapprovedSearch = document.getElementById('preapprovedSearch');

function filterPreApproved() {
    const type = preapprovedTypeFilter ? preapprovedTypeFilter.value : 'all';
    const section = preapprovedSectionFilter ? preapprovedSectionFilter.value : 'all';
    const query = preapprovedSearch ? preapprovedSearch.value.toLowerCase().trim() : '';

    const rows = document.querySelectorAll('#preApprovedTableBody tr');

    rows.forEach((row) => {
        // Assuming columns: 0=ID, 1=Type, 2=Status
        const idCell = row.children[0];
        const typeCell = row.children[1];

        if (!idCell || !typeCell) return;

        const idText = idCell.textContent.toLowerCase();
        const typeText = typeCell.textContent.toLowerCase();

        const matchesType = type === 'all' || typeText.includes(type);
        const matchesQuery = query === '' || idText.includes(query);

        if (matchesType && matchesQuery) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

if (preapprovedTypeFilter) preapprovedTypeFilter.addEventListener('change', filterPreApproved);
if (preapprovedSectionFilter)
    preapprovedSectionFilter.addEventListener('change', filterPreApproved);
if (preapprovedSearch) preapprovedSearch.addEventListener('input', filterPreApproved);

// Section functions
function editSection(id) {
    // Load section data and open edit modal
    fetch('/NewFolder/admin/backend/api/sections.php', { credentials: 'include' })
        .then((r) => r.json())
        .then((data) => {
            if (!data.success) throw new Error(data.error || 'Failed to load sections');
            const section = (data.data || []).find((s) => Number(s.id) === Number(id));
            if (!section) throw new Error('Section not found');
            document.getElementById('edit_section_id').value = section.id;
            document.getElementById('edit_section_name').value = section.name || '';
            document.getElementById('edit_section_department').value = section.department || '';
            document.getElementById('edit_section_code').value = section.code || '';
            document.getElementById('editSectionValidation').style.display = 'none';
            document.getElementById('editSectionValidation').innerHTML = '';
            const modalEl = document.getElementById('editSectionModal');
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        })
        .catch((err) => {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message || 'Unable to edit section'
            });
        });
}

function viewSectionDetails(id) {}

async function updateSectionStatus(id, status) {
    try {
        const payload = { id: Number(id), name: '', department: '', status };
        // We will fetch current name/department to satisfy backend validation
        const resS = await fetch('/NewFolder/admin/backend/api/sections.php', {
            credentials: 'include'
        });
        const js = await resS.json();
        const section = (js.data || []).find((s) => Number(s.id) === Number(id));
        if (!section) throw new Error('Section not found');
        payload.name = section.name || '';
        payload.department = section.department || '';
        const res = await fetch('/NewFolder/admin/backend/api/update_section.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
            },
            credentials: 'include',
            body: JSON.stringify(payload)
        });
        const text = await res.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch {
            throw new Error('Invalid server response');
        }
        if (!res.ok || !data.success) throw new Error(data.error || 'HTTP ' + res.status);
        const row = document.querySelector(
            `#sectionsTableBody tr.section-row[data-section-id="${id}"]`
        );
        if (row) {
            const statusCell = row.children[5];
            if (statusCell) {
                statusCell.innerHTML = `<span class="badge bg-${status === 'active' ? 'success' : 'secondary'}">${status.charAt(0).toUpperCase() + status.slice(1)}</span>`;
            }
        }
        Swal.fire({
            icon: 'success',
            title: 'Updated',
            text: `Section ${status}.`,
            timer: 1200,
            showConfirmButton: false
        });
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: err.message || 'Failed to update status'
        });
    }
}

function deactivateSection(id) {
    updateSectionStatus(id, 'inactive');
}
function activateSection(id) {
    updateSectionStatus(id, 'active');
}

function deleteSection(id) {
    Swal.fire({
        title: 'Delete Section?',
        text: 'This action cannot be undone. Sections with assignments cannot be deleted.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Delete'
    }).then(async (r) => {
        if (!r.isConfirmed) return;
        try {
            const res = await fetch('/NewFolder/admin/backend/api/delete_section.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
                },
                credentials: 'include',
                body: JSON.stringify({ id: Number(id) })
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'HTTP ' + res.status);
            const row = document.querySelector(
                `#sectionsTableBody tr.section-row[data-section-id="${id}"]`
            );
            const detail = document.getElementById('section-details-' + id);
            if (row) row.remove();
            if (detail) detail.remove();
            Swal.fire({
                icon: 'success',
                title: 'Deleted',
                text: data.message || 'Section deleted',
                timer: 1200,
                showConfirmButton: false
            });
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message || 'Failed to delete section'
            });
        }
    });
}

function toggleSectionDetails(id) {
    const row = document.getElementById('section-details-' + id);
    if (!row) return;
    const isHidden = row.classList.contains('d-none');
    if (isHidden) {
        row.classList.remove('d-none');
    } else {
        row.classList.add('d-none');
    }
}

// Initialize page
document.addEventListener('DOMContentLoaded', function () {
    // Add event listeners for search and filters
    const userSearch = document.getElementById('userSearch');
    if (userSearch) {
        userSearch.addEventListener('input', function () {
            // Implementation for user search
        });
    }

    // Add checkbox select all functionality
    const selectAllUsers = document.getElementById('selectAllUsers');
    const bulkBtn = document.getElementById('bulkAssignSectionBtn');
    const userCheckboxes = document.querySelectorAll('.user-checkbox');

    function updateBulkBtn() {
        const checkboxes = document.querySelectorAll('.user-checkbox:checked');
        const checked = checkboxes.length;
        const wrapper = document.getElementById('bulkAssignSectionBtnWrapper');

        let hasRestrictedRole = false;
        checkboxes.forEach((cb) => {
            const role = cb.getAttribute('data-role');
            if (role === 'admin' || role === 'super_admin' || role === 'faculty') {
                hasRestrictedRole = true;
            }
        });

        if (bulkBtn) {
            if (checked > 0) {
                if (hasRestrictedRole) {
                    bulkBtn.disabled = true;
                    bulkBtn.style.pointerEvents = 'none';
                    bulkBtn.innerHTML = `<i class="fas fa-layer-group me-1"></i>Assign Section (${checked})`;
                    if (wrapper) {
                        wrapper.setAttribute(
                            'data-bs-original-title',
                            'Cannot assign sections to Admins or Faculty in bulk'
                        );
                        const tooltip = bootstrap.Tooltip.getInstance(wrapper);
                        if (tooltip) {
                            tooltip.setContent({
                                '.tooltip-inner':
                                    'Cannot assign sections to Admins or Faculty in bulk'
                            });
                        } else {
                            new bootstrap.Tooltip(wrapper, {
                                title: 'Cannot assign sections to Admins or Faculty in bulk'
                            });
                        }
                    }
                } else {
                    bulkBtn.disabled = false;
                    bulkBtn.style.pointerEvents = 'auto';
                    bulkBtn.innerHTML = `<i class="fas fa-layer-group me-1"></i>Assign Section (${checked})`;
                    if (wrapper) {
                        wrapper.setAttribute(
                            'data-bs-original-title',
                            'Assign section to selected users'
                        );
                        const tooltip = bootstrap.Tooltip.getInstance(wrapper);
                        if (tooltip) {
                            tooltip.setContent({
                                '.tooltip-inner': 'Assign section to selected users'
                            });
                        }
                    }
                }
            } else {
                bulkBtn.disabled = true;
                bulkBtn.style.pointerEvents = 'none';
                bulkBtn.innerHTML = `<i class="fas fa-layer-group me-1"></i>Assign Section`;
                if (wrapper) {
                    wrapper.setAttribute(
                        'data-bs-original-title',
                        'Select users to assign section'
                    );
                    const tooltip = bootstrap.Tooltip.getInstance(wrapper);
                    if (tooltip) {
                        tooltip.setContent({ '.tooltip-inner': 'Select users to assign section' });
                    }
                }
            }
        }
    }

    if (selectAllUsers) {
        selectAllUsers.addEventListener('change', function () {
            const checkboxes = document.querySelectorAll('.user-checkbox');
            checkboxes.forEach((cb) => (cb.checked = this.checked));
            updateBulkBtn();
        });
    }

    // Event delegation for individual checkboxes
    (function() {
        const _usersTableEl = document.getElementById('usersTable');
        if (!_usersTableEl) return;
        _usersTableEl.addEventListener('change', function (e) {
            if (e.target.classList.contains('user-checkbox')) {
                updateBulkBtn();
            }
        });
    })();

    // Bind click event
    if (bulkBtn) {
        bulkBtn.addEventListener('click', openBulkAssignSectionModal);
    }

    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    document.querySelectorAll('.btn-delete-subject').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const sid = parseInt(btn.getAttribute('data-subject-id'), 10) || 0;
            if (!sid) return;
            const conf = await Swal.fire({
                icon: 'warning',
                title: 'Are you sure?',
                text: 'You are about to delete this subject. This will remove it from all sections and faculty assignments. This action cannot be undone!',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it',
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d'
            });
            if (!conf.isConfirmed) return;
            try {
                const resp = await fetch('/NewFolder/admin/backend/api/delete_subject.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
                    },
                    body: JSON.stringify({ course_id: sid })
                });
                const data = await resp.json().catch(() => null);
                if (!resp.ok || !data || data.success === false) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Delete failed',
                        text: (data && data.error) || 'Error'
                    });
                    return;
                }
                location.href = '?tab=subjects';
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Network error' });
            }
        });
    });
});

// Explicitly export functions to global scope for inline onclick handlers
window.switchTab = switchTab;
window.switchUserType = switchUserType;

function openEditPreApprovedModal(id, idNumber, type, firstName, middleName, lastName) {
    const idField = document.getElementById('edit_pre_id');
    const idNumField = document.getElementById('edit_pre_id_number');
    const typeField = document.getElementById('edit_pre_user_type');
    const fnField = document.getElementById('edit_pre_first_name');
    const mnField = document.getElementById('edit_pre_middle_name');
    const lnField = document.getElementById('edit_pre_last_name');

    if (idField) idField.value = id;
    if (idNumField) idNumField.value = idNumber;
    if (typeField) typeField.value = type;
    if (fnField) fnField.value = firstName || '';
    if (mnField) mnField.value = middleName || '';
    if (lnField) lnField.value = lastName || '';

    // Clear previous validation messages
    const validationDiv = document.getElementById('editPreApprovedValidation');
    if (validationDiv) {
        validationDiv.style.display = 'none';
        validationDiv.innerHTML = '';
    }

    const modalEl = document.getElementById('editPreApprovedModal');
    if (modalEl) {
        new bootstrap.Modal(modalEl).show();
    } else {
        console.error('Edit modal not found');
    }
}
window.openEditPreApprovedModal = openEditPreApprovedModal;

// Define toggleUserStatus wrapper - Removed
// function toggleUserStatus(id, newStatus) { ... }


// --- Additional Logic Moved from PHP ---

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}
function capitalize(s) {
    s = String(s || '');
    return s.charAt(0).toUpperCase() + s.slice(1);
}

function appendSectionToTable(section) {
    const tbody = document.getElementById('sectionsTableBody');
    if (!tbody) return;
    const id = section.id;
    const name = section.name || '';
    const code = section.code || '';
    const department = section.department || '';
    const status = section.status || 'active';
    const createdAt = section.created_at || '';
    const facultyCount = Number(section.faculty_count != null ? section.faculty_count : 0);
    const studentCount = Number(section.student_count != null ? section.student_count : 0);
    const displayCode = code && code.trim().length > 0 ? code : `${name} - ${department}`;
    const summaryRow = `
        <tr class="section-row" data-section-id="${id}">
            <td>
                <strong>${escapeHtml(name)}</strong>
                ${displayCode ? `<br><small class="text-muted">${escapeHtml(displayCode)}</small>` : ''}
            </td>
            <td>${escapeHtml(department)}</td>
            <td>${escapeHtml(displayCode)}</td>
            <td><span class="badge bg-purple">${facultyCount} Faculty</span></td>
            <td><span class="badge bg-success">${studentCount} Students</span></td>
            <td><span class="badge bg-${status === 'active' ? 'success' : 'secondary'}">${capitalize(status)}</span></td>
            <td>${escapeHtml(createdAt || '—')}</td>
            <td class="text-end">
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">Actions</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#" onclick="editSection(${id})"><i class="fas fa-edit me-2"></i>Edit</a></li>
                        <li><a class="dropdown-item" href="#" onclick="viewSectionDetails(${id})"><i class="fas fa-eye me-2"></i>View Details</a></li>
                        ${status === 'active' ? `<li><a class="dropdown-item text-warning" href="#" onclick="deactivateSection(${id})"><i class="fas fa-pause me-2"></i>Deactivate</a></li>` : `<li><a class="dropdown-item text-success" href="#" onclick="activateSection(${id})"><i class="fas fa-play me-2"></i>Activate</a></li>`}
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="#" onclick="deleteSection(${id})"><i class="fas fa-trash me-2"></i>Delete</a></li>
                    </ul>
                </div>
            </td>
        </tr>`;
    const detailRow = `
        <tr id="section-details-${id}" class="d-none">
            <td colspan="8">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="section-detail-block section-detail-block--faculty">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="mb-0">Faculty</h6>
                                <span class="badge bg-purple">${facultyCount} Total</span>
                            </div>
                            <ul class="list-group"><li class="list-group-item">No faculty assigned</li></ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="section-detail-block section-detail-block--student">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="mb-0">Students</h6>
                                <span class="badge bg-success">${studentCount} Total</span>
                            </div>
                            <ul class="list-group"><li class="list-group-item">No students in this section</li></ul>
                            <small class="text-muted">Showing up to 20 students</small>
                        </div>
                    </div>
                </div>
            </td>
        </tr>`;
    tbody.insertAdjacentHTML('afterbegin', summaryRow + detailRow);
    const totalEl = document.querySelector('#sections-tab h5 small');
    if (totalEl) {
        const m = totalEl.textContent.match(/\((\d+) total\)/);
        if (m) {
            const n = parseInt(m[1], 10) + 1;
            totalEl.textContent = `(${n} total)`;
        }
    }
    const badge = document.querySelector('.main-nav-tab[data-tab="sections"] .badge');
    if (badge) {
        const c = parseInt(badge.textContent || '0', 10) + 1;
        badge.textContent = c.toString();
    }
    // Re-bind click event for new row
    const newRow = tbody.querySelector(`tr.section-row[data-section-id="${id}"]`);
    if (newRow) {
        newRow.addEventListener('click', function (e) {
            if (
                e.target.closest('.dropdown') ||
                e.target.closest('button') ||
                e.target.closest('a')
            )
                return;
            toggleSectionDetails(id);
        });
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // Active Users Search (Server-side)
    const userSearch = document.getElementById('userSearch');
    if (userSearch) {
        const params = new URLSearchParams(window.location.search);
        if (params.has('search')) {
            userSearch.value = params.get('search');
        }

        let timeout = null;
        userSearch.addEventListener('input', function () {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                const url = new URL(window.location);
                const val = userSearch.value.trim();
                if (val) {
                    url.searchParams.set('search', val);
                } else {
                    url.searchParams.delete('search');
                }
                url.searchParams.set('page', '1');
                window.location.href = url.toString();
            }, 800);
        });

        userSearch.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(timeout);
                const url = new URL(window.location);
                const val = userSearch.value.trim();
                if (val) {
                    url.searchParams.set('search', val);
                } else {
                    url.searchParams.delete('search');
                }
                url.searchParams.set('page', '1');
                window.location.href = url.toString();
            }
        });
    }

    // Section row click details
    const rows = document.querySelectorAll('#sectionsTable tbody tr.section-row');
    rows.forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (
                e.target.closest('.dropdown') ||
                e.target.closest('button') ||
                e.target.closest('a')
            )
                return;
            const id = this.getAttribute('data-section-id');
            toggleSectionDetails(id);
        });
    });

    // Clipboard copy
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.student-copy');
        if (btn) {
            const id = btn.getAttribute('data-id');
            if (id) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(id).then(() => {
                        Swal.fire({
                            icon: 'success',
                            title: 'Copied',
                            text: 'Student ID copied: ' + id,
                            timer: 1200,
                            showConfirmButton: false
                        });
                    }).catch(() => {
                        Swal.fire({
                            icon: 'info',
                            title: 'Copy failed',
                            text: id,
                            timer: 1200,
                            showConfirmButton: false
                        });
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'Copy failed',
                        text: id,
                        timer: 1200,
                        showConfirmButton: false
                    });
                }
            }
        }
        const fbtn = e.target.closest('.faculty-copy');
        if (fbtn) {
            const val = fbtn.getAttribute('data-value');
            if (val) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(val).then(() => {
                        Swal.fire({
                            icon: 'success',
                            title: 'Copied',
                            text: 'Username copied: ' + val,
                            timer: 1200,
                            showConfirmButton: false
                        });
                    }).catch(() => {
                        Swal.fire({
                            icon: 'info',
                            title: 'Copy failed',
                            text: val,
                            timer: 1200,
                            showConfirmButton: false
                        });
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'Copy failed',
                        text: val,
                        timer: 1200,
                        showConfirmButton: false
                    });
                }
            }
        }
    });

    // Create Section form
    const form = document.getElementById('createSectionForm');
    if (form && !form._bound) {
        form._bound = true;
        form.addEventListener('submit', async function (ev) {
            ev.preventDefault();
            const nameEl = document.getElementById('section_name');
            const deptEl = document.getElementById('section_department');
            const validationDiv = document.getElementById('createSectionValidation');
            const submitBtn = document.getElementById('createSectionSubmit');
            validationDiv.style.display = 'none';
            validationDiv.innerHTML = '';
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Creating...';
            try {
                const payload = {
                    name: nameEl.value.trim(),
                    department: deptEl.value.trim()
                };
                const res = await fetch('/NewFolder/admin/backend/api/create_section.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    credentials: 'include',
                    body: JSON.stringify(payload)
                });
                const text = await res.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch {
                    data = { success: false, error: 'Invalid server response' };
                }
                if (!res.ok || !data.success) {
                    throw new Error(data.error || 'Network error: ' + res.status);
                }
                const modal = bootstrap.Modal.getInstance(document.getElementById('addSectionModal'));
                if (modal) modal.hide();
                
                Swal.fire({ 
                    icon: 'success', 
                    title: 'Section Created', 
                    text: data.message || 'The section was created.', 
                    timer: 1200, 
                    showConfirmButton: false 
                });
                
                if (data.data) {
                    appendSectionToTable(data.data);
                }
                
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-plus me-1"></i>Create';
            } catch (err) {
                validationDiv.style.display = 'block';
                validationDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>' + (err.message || 'Failed to create section');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-plus me-1"></i>Create';
            }
        });
    }

    // Add Pre-Approved ID Form
    const preApprovedForm = document.getElementById('addPreApprovedForm');
    if (preApprovedForm) {
        preApprovedForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const form = this;
            const submitBtn = form.querySelector('button[type="submit"]');
            const validationDiv = document.getElementById('addPreApprovedValidation');
            const idNumberInput = document.getElementById('pre_id_number');
            const typeSelect = document.getElementById('pre_user_type');
            
            // Reset validation
            validationDiv.style.display = 'none';
            validationDiv.innerHTML = '';
            
            // Basic validation
            if (!idNumberInput.value.trim()) {
                validationDiv.style.display = 'block';
                validationDiv.innerHTML = 'Please enter an ID number.';
                idNumberInput.focus();
                return;
            }
            
            // Student ID validation (must be numeric)
            if (typeSelect.value === 'student') {
                if (!/^\d+$/.test(idNumberInput.value.trim())) {
                    validationDiv.style.display = 'block';
                    validationDiv.innerHTML = 'Student ID must contain only numbers.';
                    idNumberInput.focus();
                    return;
                }
            }
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Adding...';
            
            // Create FormData object
            const formData = new FormData(form);
            
            // Submit form
            const payload = {};
            formData.forEach((value, key) => payload[key] = value);

            fetch('/NewFolder/admin/backend/api/add_pre_approved_id.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify(payload),
                credentials: 'include'
            })
            .then(response => {
                if (response.status === 401) {
                    throw new Error('Authentication required. Please log in as admin.');
                } else if (!response.ok) {
                    throw new Error('Network error. Status: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Close modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('addPreApprovedModal'));
                    if (modal) modal.hide();
                    
                    // Show success message
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: data.message || 'Pre-approved ID added successfully!',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    
                    // Reload page to show new ID
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    // Show validation error
                    validationDiv.style.display = 'block';
                    validationDiv.innerHTML = data.message || 'An error occurred';
                    
                    // Re-enable button
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-plus me-1"></i>Add ID';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                validationDiv.style.display = 'block';
                validationDiv.innerHTML = error.message || 'An error occurred while adding the pre-approved ID.';
                
                // Re-enable button
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-plus me-1"></i>Add ID';
            });
        });
    }


document.addEventListener('DOMContentLoaded', function() {
    // --- Pending Registration Checkbox Logic ---
    const selectAll = document.getElementById('selectAllPending');
    const checkboxes = document.querySelectorAll('.pending-checkbox');
    const bulkApproveBtn = document.getElementById('bulkApproveBtn');
    const heroBulkApproveBtn = document.getElementById('heroBulkApproveBtn');
    const heroBulkRejectBtn = document.getElementById('heroBulkRejectBtn');
    
    function updateBulkButtons() {
        const anyChecked = Array.from(checkboxes).some(cb => cb.checked);
        if (bulkApproveBtn) bulkApproveBtn.disabled = !anyChecked;
        if (heroBulkApproveBtn) heroBulkApproveBtn.disabled = !anyChecked;
        if (heroBulkRejectBtn) heroBulkRejectBtn.disabled = !anyChecked;
    }
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateBulkButtons();
        });
    }
    
    checkboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            if (!this.checked && selectAll) selectAll.checked = false;
            else if (selectAll && Array.from(checkboxes).every(c => c.checked)) selectAll.checked = true;
            updateBulkButtons();
        });
    });

    // --- Add User Form Logic ---
    const addUserModal = document.getElementById('addUserModal');
    const addUserForm = document.getElementById('addUserForm');
    const passwordToggle = document.getElementById('togglePassword');
    const confirmPasswordToggle = document.getElementById('toggleConfirmPassword');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const validationDiv = document.getElementById('addUserValidation');
    const emailInput = document.getElementById('email');
    const usernameInput = document.getElementById('username');
    
    // Password toggle functionality
    if (passwordToggle && passwordInput) {
        passwordToggle.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.querySelector('i').className = type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
        });
    }
    
    if (confirmPasswordToggle && confirmPasswordInput) {
        confirmPasswordToggle.addEventListener('click', function() {
            const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPasswordInput.setAttribute('type', type);
            this.querySelector('i').className = type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
        });
    }
    
    // Real-time validation for email and username
    let validationTimeout;
    
    function validateField(field, type) {
        clearTimeout(validationTimeout);
        const value = field.value.trim();
        if (value.length === 0) return;
        
        validationTimeout = setTimeout(async () => {
            try {
                const response = await fetch('/NewFolder/admin/backend/api/validate_user_field.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        field: type,
                        value: value
                    })
                });
                
                const data = await response.json();
                
                if (validationDiv) {
                    if (!data.available) {
                        validationDiv.innerHTML = `<i class="fas fa-exclamation-triangle me-2"></i>${data.message}`;
                        validationDiv.style.display = 'block';
                        field.classList.add('is-invalid');
                    } else {
                        // Remove error for this field if it exists
                        if (validationDiv.innerHTML.includes(data.message)) {
                            validationDiv.style.display = 'none';
                            validationDiv.innerHTML = '';
                        }
                        field.classList.remove('is-invalid');
                        field.classList.add('is-valid');
                    }
                }
            } catch (error) {
                // Handle validation error silently
            }
        }, 500);
    }
    
    if (emailInput) {
        emailInput.addEventListener('blur', () => validateField(emailInput, 'email'));
        emailInput.addEventListener('input', () => {
            emailInput.classList.remove('is-valid', 'is-invalid');
        });
    }
    
    if (usernameInput) {
        usernameInput.addEventListener('blur', () => validateField(usernameInput, 'username'));
        usernameInput.addEventListener('input', () => {
            usernameInput.classList.remove('is-valid', 'is-invalid');
        });
    }
    
    // Form validation and submission
    if (addUserForm) {
        addUserForm.addEventListener('submit', function(e) {
            // Clear previous validation messages
            if (validationDiv) {
                validationDiv.style.display = 'none';
                validationDiv.innerHTML = '';
            }
            
            let hasError = false;
            let errorMessages = [];

            // Strict Name Validation (No numbers, max 20 chars)
            const firstNameInput = document.getElementById('first_name');
            const lastNameInput = document.getElementById('last_name');
            const nameRegex = /^[^0-9]*$/;

            if (firstNameInput) {
                const fn = firstNameInput.value.trim();
                if (fn.length > 20) {
                    hasError = true;
                    errorMessages.push('First Name must not exceed 20 characters');
                }
                if (!nameRegex.test(fn)) {
                    hasError = true;
                    errorMessages.push('First Name must not contain numbers');
                }
            }

            if (lastNameInput) {
                const ln = lastNameInput.value.trim();
                if (ln.length > 20) {
                    hasError = true;
                    errorMessages.push('Last Name must not exceed 20 characters');
                }
                if (!nameRegex.test(ln)) {
                    hasError = true;
                    errorMessages.push('Last Name must not contain numbers');
                }
            }
            
            // Validate passwords match
            if (passwordInput.value !== confirmPasswordInput.value) {
                hasError = true;
                errorMessages.push('Passwords do not match');
            }
            
            // Validate password length
            if (passwordInput.value.length < 8) {
                hasError = true;
                errorMessages.push('Password must be at least 8 characters long');
            }
            
            // Validate username length
            if (usernameInput.value.length < 3 || usernameInput.value.length > 20) {
                hasError = true;
                errorMessages.push('Username must be between 3 and 20 characters');
            }
            
            // Check if fields have validation errors
            if (emailInput.classList.contains('is-invalid') || usernameInput.classList.contains('is-invalid')) {
                hasError = true;
                errorMessages.push('Please fix the validation errors above');
            }
            
            // Display all error messages
            if (hasError && validationDiv) {
                validationDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>' + errorMessages.join('<br>');
                validationDiv.style.display = 'block';
            }
            
            // If any validation fails, prevent form submission
            if (hasError) {
                e.preventDefault();
                return false;
            }
            
            // If all validations pass, allow form submission
            return true;
        });
    }
    
    // Reset form when modal is closed
    if (addUserModal) {
        addUserModal.addEventListener('hidden.bs.modal', function() {
            if (addUserForm) {
                addUserForm.reset();
                if (validationDiv) {
                    validationDiv.style.display = 'none';
                    validationDiv.innerHTML = '';
                }
                
                // Reset password toggle buttons
                if (passwordInput) passwordInput.setAttribute('type', 'password');
                if (confirmPasswordInput) confirmPasswordInput.setAttribute('type', 'password');
                if (passwordToggle) passwordToggle.querySelector('i').className = 'fas fa-eye';
                if (confirmPasswordToggle) confirmPasswordToggle.querySelector('i').className = 'fas fa-eye';
                
                // Reset validation states
                if (emailInput) emailInput.classList.remove('is-valid', 'is-invalid');
                if (usernameInput) usernameInput.classList.remove('is-valid', 'is-invalid');
            }
        });
    }


    // Edit Section form
    const eForm = document.getElementById('editSectionForm');
    if (eForm && !eForm._bound) {
        eForm._bound = true;
        eForm.addEventListener('submit', async function (ev) {
            ev.preventDefault();
            const idEl = document.getElementById('edit_section_id');
            const nameEl = document.getElementById('edit_section_name');
            const deptEl = document.getElementById('edit_section_department');
            const codeEl = document.getElementById('edit_section_code');
            const validationDiv = document.getElementById('editSectionValidation');
            const submitBtn = document.getElementById('editSectionSubmit');
            validationDiv.style.display = 'none';
            validationDiv.innerHTML = '';
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
            try {
                const payload = {
                    id: Number(idEl.value),
                    name: nameEl.value.trim(),
                    department: deptEl.value.trim(),
                    code: codeEl.value.trim()
                };
                const res = await fetch('/NewFolder/admin/backend/api/update_section.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    credentials: 'include',
                    body: JSON.stringify(payload)
                });
                const text = await res.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch {
                    data = { success: false, error: 'Invalid server response' };
                }
                if (!res.ok || !data.success) {
                    throw new Error(data.error || 'Network error: ' + res.status);
                }
                const modal = bootstrap.Modal.getInstance(
                    document.getElementById('editSectionModal')
                );
                if (modal) modal.hide();
                Swal.fire({
                    icon: 'success',
                    title: 'Section Updated',
                    text: data.message || 'The section was updated.',
                    timer: 1200,
                    showConfirmButton: false
                });
                // Update row in place
                const id = payload.id;
                const row = document.querySelector(
                    `#sectionsTableBody tr.section-row[data-section-id="${id}"]`
                );
                if (row) {
                    const cells = row.querySelectorAll('td');
                    if (cells[0]) {
                        cells[0].innerHTML = `<strong>${escapeHtml(payload.name)}</strong>${payload.code ? `<br><small class="text-muted">${escapeHtml(payload.code)}</small>` : ''}`;
                    }
                    if (cells[1]) cells[1].textContent = payload.department;
                    if (cells[2])
                        cells[2].textContent =
                            payload.code || `${payload.name} - ${payload.department}`;
                }
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save';
            } catch (err) {
                validationDiv.style.display = 'block';
                validationDiv.innerHTML =
                    '<i class="fas fa-exclamation-triangle me-2"></i>' +
                    (err.message || 'Failed to update section');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save';
            }
        });
    }

    // Create Subject modal: load faculty
    const subjModalEl = document.getElementById('addSubjectModal');
    if (subjModalEl) subjModalEl.addEventListener('show.bs.modal', async function () {
        const select = document.getElementById('subject_faculty');
        if (!select) return;
        select.innerHTML = '<option value="">Loading faculty...</option>';
        try {
            const res = await fetch('/NewFolder/admin/backend/api/users.php?role=faculty', {
                credentials: 'include'
            });
            const data = await res.json();
            const list = data.data || [];
            if (list.length === 0) {
                select.innerHTML = '<option value="">No active faculty</option>';
            } else {
                const checks = await Promise.all(
                    list.map(async (u) => {
                        try {
                            const r = await fetch(
                                `/NewFolder/admin/backend/api/get_subject_assignments.php?user_id=${encodeURIComponent(u.id)}&user_role=faculty`,
                                { credentials: 'include' }
                            );
                            const j = await r.json();
                            const hasSubject = Array.isArray(j.data) && j.data.length > 0;
                            return { u, hasSubject };
                        } catch {
                            return { u, hasSubject: true };
                        }
                    })
                );
                const available = checks.filter((x) => !x.hasSubject).map((x) => x.u);
                if (available.length === 0) {
                    select.innerHTML =
                        '<option value="">All active faculty already have subjects</option>';
                } else {
                    select.innerHTML =
                        '<option value="">Select Faculty</option>' +
                        available
                            .map((u) => {
                                const name = [u.last_name, u.first_name].filter(Boolean).join(', ');
                                return `<option value="${u.id}">${name} (@${u.username || 'user'})</option>`;
                            })
                            .join('');
                }
            }
        } catch (e) {
            select.innerHTML = '<option value="">Failed to load faculty</option>';
        }
    });

    // Create Subject submit
    const subjForm = document.getElementById('createSubjectForm');
    if (subjForm && !subjForm._bound) {
        subjForm._bound = true;
        subjForm.addEventListener('submit', async function (ev) {
            ev.preventDefault();
            const nameEl = document.getElementById('subject_name');
            const codeEl = document.getElementById('subject_code');
            const facEl = document.getElementById('subject_faculty');
            const validationDiv = document.getElementById('createSubjectValidation');
            const submitBtn = document.getElementById('createSubjectSubmit');
            validationDiv.style.display = 'none';
            validationDiv.innerHTML = '';
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Creating...';
            try {
                const name = nameEl.value.trim();
                let code = codeEl.value.trim();
                const facultyId = parseInt(facEl.value, 10);
                if (!name || !facultyId) throw new Error('Subject name and faculty are required');
                if (!code) {
                    code = name
                        .toUpperCase()
                        .replace(/[^A-Z0-9]+/g, '-')
                        .replace(/^-|-$|--+/g, '')
                        .slice(0, 20);
                }
                const payload = {
                    course_name: name,
                    course_code: code,
                    description: '',
                    faculty_id: facultyId
                };
                const res = await fetch('/NewFolder/admin/backend/api/create_subject.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    credentials: 'include',
                    body: JSON.stringify(payload)
                });
                const text = await res.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch {
                    data = { success: false, error: 'Invalid server response' };
                }
                if (!res.ok || !data.success)
                    throw new Error(data.error || 'Network error: ' + res.status);
                const modal = bootstrap.Modal.getInstance(
                    document.getElementById('addSubjectModal')
                );
                if (modal) modal.hide();
                Swal.fire({
                    icon: 'success',
                    title: 'Subject Created',
                    text: data.message || 'The subject was created and assigned.',
                    timer: 1500,
                    showConfirmButton: false
                });
            } catch (err) {
                validationDiv.style.display = 'block';
                validationDiv.innerHTML =
                    '<i class="fas fa-exclamation-triangle me-2"></i>' +
                    (err.message || 'Failed to create subject');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-plus me-1"></i>Create';
            }
        });
    }

    // Pending search handler
    const pendingSearch = document.getElementById('pendingSearch');
    if (pendingSearch) {
        const params = new URLSearchParams(window.location.search);
        if (params.has('pending_search')) pendingSearch.value = params.get('pending_search');

        let timeout;
        pendingSearch.addEventListener('input', function () {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                const url = new URL(window.location);
                if (this.value.trim()) url.searchParams.set('pending_search', this.value.trim());
                else url.searchParams.delete('pending_search');
                url.searchParams.set('tab', 'pending');
                url.searchParams.set('pending_page', '1');
                window.location.href = url.toString();
            }, 800);
        });

        pendingSearch.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(timeout);
                const url = new URL(window.location);
                if (this.value.trim()) url.searchParams.set('pending_search', this.value.trim());
                else url.searchParams.delete('pending_search');
                url.searchParams.set('tab', 'pending');
                url.searchParams.set('pending_page', '1');
                window.location.href = url.toString();
            }
        });
    }

    // Pre-approved filters
    const preapprovedStatusFilter = document.getElementById('preapprovedStatusFilter');
    if (preapprovedStatusFilter) {
        preapprovedStatusFilter.addEventListener('change', function () {
            const url = new URL(window.location);
            url.searchParams.set('tab', 'preapproved');
            url.searchParams.set('preapproved_page', '1');
            url.searchParams.set('preapproved_status', this.value);
            window.location.href = url.toString();
        });
    }

    // Student ID Validation
    const studentIdField = document.getElementById('studentIdField');
    const idNumberInput = document.getElementById('preapproved_id_number');
    const userTypeSelect = document.getElementById('preapproved_user_type');
    const idNumberLabel = document.getElementById('idNumberLabel');
    const idNumberHelp = document.getElementById('idNumberHelp');

    if (studentIdField && idNumberInput) {
        studentIdField.style.display = 'block';
        idNumberInput.required = true;

        function applyValidation() {
            const isStudent = (userTypeSelect && userTypeSelect.value === 'student');
            if (isStudent) {
                const val = idNumberInput.value.trim();
                // Simple validation: must not be empty if student
                if (!val) {
                    idNumberInput.classList.add('is-invalid');
                    if (idNumberHelp) {
                         idNumberHelp.className = 'form-text text-danger';
                         idNumberHelp.textContent = 'Student ID is required.';
                    }
                } else {
                    idNumberInput.classList.remove('is-invalid');
                    if (idNumberHelp) {
                         idNumberHelp.className = 'form-text text-muted';
                         idNumberHelp.textContent = 'Enter the student ID number.';
                    }
                }
            } else {
                // Not student, remove validation styling
                idNumberInput.classList.remove('is-invalid');
            }
        }
        
        idNumberInput.addEventListener('input', applyValidation);
        if (userTypeSelect) userTypeSelect.addEventListener('change', applyValidation);
    }
}); // Close DOMContentLoaded


// --- User Actions & Modal Functions ---

async function openAssignSubjectModal(userId) {
    document.getElementById('assignSubjectUserId').value = userId;
    const select = document.getElementById('assignSubjectSelect');
    select.innerHTML = '<option value="">Loading...</option>';
    
    // Update Current Subject Info
    const currentInfo = document.getElementById('assignSubjectCurrent');
    if (currentInfo) {
        currentInfo.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Loading assignments...';
        try {
            const userRes = await fetch('/NewFolder/admin/backend/api/get_user.php?id=' + userId, { credentials: 'include' });
            const userData = await userRes.json();
            if (userData.success && userData.data.courses) {
                const courses = userData.data.courses;
                if (courses.length > 0) {
                    const courseNames = courses.map(c => {
                        let label = `${c.course_code} - ${c.course_name}`;
                        let date = c.created_at ? new Date(c.created_at).toLocaleDateString() : '';
                        let desc = c.description ? `<div class="text-muted small mt-1 text-truncate">${c.description}</div>` : '';
                        return `
                            <div class="alert alert-light border mb-2 py-2">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <strong>${label}</strong>
                                        ${desc}
                                    </div>
                                    <span class="badge bg-secondary text-light ms-2">${date}</span>
                                </div>
                            </div>`;
                    }).join('');
                    currentInfo.innerHTML = '<label class="form-label text-muted small">Currently Assigned:</label>' + courseNames;
                } else {
                    currentInfo.innerHTML = '<div class="alert alert-secondary py-2 text-center text-muted small">No subjects currently assigned</div>';
                }
            } else {
                currentInfo.innerHTML = '<div class="alert alert-secondary py-2 text-center text-muted small">No subjects currently assigned</div>';
            }
        } catch (e) {
            console.error(e);
            currentInfo.innerHTML = '<div class="alert alert-danger py-2 text-center small">Failed to load current assignments</div>';
        }
    }

    const modal = new bootstrap.Modal(document.getElementById('assignSubjectModal'));
    modal.show();
    
    try {
        const res = await fetch('/NewFolder/admin/backend/api/list_courses.php', { credentials: 'include' });
        const data = await res.json();
        if (data.success) {
            if (data.items.length === 0) {
                select.innerHTML = '<option value="">No subjects available</option>';
            } else {
                select.innerHTML = '<option value="">Select Subject</option>' + 
                    data.items.map(c => `<option value="${c.id}">${c.course_code} - ${c.course_name}</option>`).join('');
            }
        } else {
            select.innerHTML = '<option value="">Error loading subjects</option>';
        }
    } catch (e) {
        select.innerHTML = '<option value="">Error loading subjects</option>';
    }
}

async function submitAssignSubject() {
    const userId = document.getElementById('assignSubjectUserId').value;
    const subjectId = document.getElementById('assignSubjectSelect').value;
    
    if (!subjectId) {
        Swal.fire({ icon: 'warning', title: 'Required', text: 'Please select a subject' });
        return;
    }
    
    try {
        const res = await fetch('/NewFolder/admin/backend/api/assign_subject.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
            },
            body: JSON.stringify({ user_id: userId, subject_id: subjectId, user_role: 'faculty' })
        });
        const data = await res.json();
        
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('assignSubjectModal')).hide();
            Swal.fire({ icon: 'success', title: 'Assigned', text: 'Subject assigned successfully', timer: 1500, showConfirmButton: false });
            setTimeout(() => location.reload(), 1500);
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.error || 'Failed to assign' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Network error' });
    }
}

// Removed duplicate functions (disableUser, enableUser, deleteUser, submitUserAction)
// These are already defined earlier in the file with CSRF protection.

// --- CSV, Pre-approved & Section Functions ---

// csvData is already declared at line 305

function openCsvImportModal() {
    const fileInput = document.getElementById('csvFile');
    const preview = document.getElementById('csvPreview');
    const btn = document.getElementById('btnProcessCsv');
    if (fileInput) fileInput.value = '';
    if (preview) preview.classList.add('d-none');
    if (btn) btn.disabled = true;
    csvData = [];
    new bootstrap.Modal(document.getElementById('csvImportModal')).show();
}



function markPreApprovedUsed(id) {
    Swal.fire({
        title: 'Mark as Claimed?',
        text: 'This will update the status to "Claimed", indicating the ID has been used for registration.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, mark as claimed!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': CSRF_TOKEN },
                credentials: 'include',
                body: 'action=mark_used&id=' + encodeURIComponent(id)
            })
            .then(async response => {
                if (response.status === 401) throw new Error('Authentication required.');
                if (!response.ok) throw new Error('Network error. Status: ' + response.status);
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: data.message || 'Pre-approved ID marked as claimed!',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => window.location.reload());
                } else {
                    throw new Error(data.message || 'Unknown error occurred');
                }
            })
            .catch(error => {
                Swal.fire({ icon: 'error', title: 'Error!', text: error.message || 'An error occurred.' });
            });
        }
    });
}

function revertPreApprovedPending(id) {
    Swal.fire({
        title: 'Revert to Pending?',
        text: 'This will make the ID available for registration again.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#ffc107',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, revert it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': CSRF_TOKEN },
                credentials: 'include',
                body: 'action=revert_pending&id=' + encodeURIComponent(id)
            })
            .then(async response => {
                if (response.status === 401) throw new Error('Authentication required.');
                if (!response.ok) throw new Error('Network error.');
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: data.message || 'Reverted to pending successfully!',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => window.location.reload());
                } else {
                    throw new Error(data.message || 'Unknown error occurred');
                }
            })
            .catch(error => {
                Swal.fire({ icon: 'error', title: 'Error!', text: error.message || 'An error occurred.' });
            });
        }
    });
}

function appendSectionToTable(section) {
    const tbody = document.getElementById('sectionsTableBody');
    if (!tbody) return;
    const id = section.id;
    const name = section.name || '';
    const code = section.code || '';
    const department = section.department || '';
    const status = (section.status || 'active');
    const createdAt = section.created_at || '';
    const facultyCount = Number(section.faculty_count != null ? section.faculty_count : 0);
    const studentCount = Number(section.student_count != null ? section.student_count : 0);
    const displayCode = (code && code.trim().length > 0) ? code : `${name} - ${department}`;
    
    // Helper for escaping HTML (if not globally available, define locally)
    const esc = (s) => String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    const cap = (s) => { s = String(s||''); return s.charAt(0).toUpperCase() + s.slice(1); };

    const summaryRow = `
        <tr class="section-row" data-section-id="${id}">
            <td>
                <strong>${esc(name)}</strong>
                ${displayCode ? `<br><small class="text-muted">${esc(displayCode)}</small>` : ''}
            </td>
            <td>${esc(department)}</td>
            <td>${esc(displayCode)}</td>
            <td><span class="badge bg-purple">${facultyCount} Faculty</span></td>
            <td><span class="badge bg-success">${studentCount} Students</span></td>
            <td><span class="badge bg-${status === 'active' ? 'success' : 'secondary'}">${cap(status)}</span></td>
            <td>${esc(createdAt || '—')}</td>
            <td class="text-end">
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">Actions</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#" onclick="editSection(${id})"><i class="fas fa-edit me-2"></i>Edit</a></li>
                        <li><a class="dropdown-item" href="#" onclick="viewSectionDetails(${id})"><i class="fas fa-eye me-2"></i>View Details</a></li>
                        ${status === 'active' ? `<li><a class="dropdown-item text-warning" href="#" onclick="deactivateSection(${id})"><i class="fas fa-pause me-2"></i>Deactivate</a></li>` : `<li><a class="dropdown-item text-success" href="#" onclick="activateSection(${id})"><i class="fas fa-play me-2"></i>Activate</a></li>`}
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="#" onclick="deleteSection(${id})"><i class="fas fa-trash me-2"></i>Delete</a></li>
                    </ul>
                </div>
            </td>
        </tr>`;
    const detailRow = `
        <tr id="section-details-${id}" class="d-none">
            <td colspan="8">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="section-detail-block section-detail-block--faculty">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="mb-0">Faculty</h6>
                                <span class="badge bg-purple">${facultyCount} Total</span>
                            </div>
                            <ul class="list-group"><li class="list-group-item">No faculty assigned</li></ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="section-detail-block section-detail-block--student">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="mb-0">Students</h6>
                                <span class="badge bg-success">${studentCount} Total</span>
                            </div>
                            <ul class="list-group"><li class="list-group-item">No students in this section</li></ul>
                            <small class="text-muted">Showing up to 20 students</small>
                        </div>
                    </div>
                </div>
            </td>
        </tr>`;
    tbody.insertAdjacentHTML('afterbegin', summaryRow + detailRow);
    
    // Update counts
    const totalEl = document.querySelector('#sections-tab h5 small');
    if (totalEl) {
        const m = totalEl.textContent.match(/\((\d+) total\)/);
        if (m) totalEl.textContent = `(${parseInt(m[1], 10) + 1} total)`;
    }
}

// --- Section Management Functions ---

async function openAssignSectionModal(userId, role) {
    const modalEl = document.getElementById('assignSectionModal');
    if (!modalEl) {
        Swal.fire('Error', 'Modal not found', 'error');
        return;
    }
    
    document.getElementById('assignSectionUserId').value = userId;
    document.getElementById('assignSectionUserRole').value = role;
    document.getElementById('assignSectionIsBulk').value = '0'; // Set to single mode
    const select = document.getElementById('assignSectionSelect');
    select.innerHTML = '<option value="">Loading...</option>';
    
    // Update Current Section Info
    const currentInfo = document.getElementById('assignSectionCurrent');
    if (currentInfo) {
        currentInfo.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Loading assignments...';
        try {
            const userRes = await fetch('/NewFolder/admin/backend/api/get_user.php?id=' + userId, { credentials: 'include' });
            const userData = await userRes.json();
            if (userData.success && userData.data.sections) {
                const sections = userData.data.sections;
                if (sections.length > 0) {
                    const sectionNames = sections.map(s => {
                        let label = s.name;
                        if (s.code && s.code !== s.name) {
                            if (s.code.includes(s.name)) {
                                label = s.code;
                            } else if (s.name.includes(s.code)) {
                                label = s.name;
                            } else {
                                label = `${s.code} - ${s.name}`;
                            }
                        }
                        return `<span class="badge bg-info text-dark me-1">${label}</span>`;
                    }).join('');
                    currentInfo.innerHTML = 'Currently assigned to: ' + sectionNames;
                } else {
                    currentInfo.innerHTML = 'Currently not assigned to any section.';
                }
            } else {
                currentInfo.innerHTML = '';
            }
        } catch (e) {
            console.error(e);
            currentInfo.innerHTML = '';
        }
    }
    
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
    
    try {
        const res = await fetch('/NewFolder/admin/backend/api/sections_simple.php', { credentials: 'include' });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (data.success) {
            if (Array.isArray(data.data) && data.data.length > 0) {
                select.innerHTML = '<option value="">Select Section</option>' + 
                    data.data.map(s => {
                        let label = s.name;
                        if (s.code && s.code !== s.name) {
                            if (s.code.includes(s.name)) {
                                label = s.code;
                            } else if (s.name.includes(s.code)) {
                                label = s.name;
                            } else {
                                label = `${s.code} - ${s.name}`;
                            }
                        }
                        return `<option value="${s.id}">${label}</option>`;
                    }).join('');
            } else {
                select.innerHTML = '<option value="">No sections found</option>';
            }
        } else {
            select.innerHTML = '<option value="">' + (data.error || 'Error loading sections') + '</option>';
        }
    } catch (e) {
        console.error(e);
        select.innerHTML = '<option value="">Error: ' + e.message + '</option>';
    }
}

async function openBulkAssignSectionModal() {
    const checkboxes = document.querySelectorAll('.user-checkbox:checked');
    if (checkboxes.length === 0) return;
    
    const selectedCount = checkboxes.length;
    
    // Validate roles
    let hasFaculty = false;
    let hasAdmin = false;
    let hasStudent = false;
    
    checkboxes.forEach(cb => {
        const role = cb.getAttribute('data-role');
        if (role === 'faculty') hasFaculty = true;
        else if (role === 'admin' || role === 'super_admin') hasAdmin = true;
        else if (role === 'student') hasStudent = true;
    });

    // Rule 1: Admins can NEVER be assigned sections
    if (hasAdmin) {
            Swal.fire({
            icon: 'warning',
            title: 'Action Not Allowed',
            text: 'You cannot assign sections to Administrators.'
        });
        return;
    }

    // Rule 2: Faculty cannot be mixed with Students
    if (hasFaculty && hasStudent) {
        Swal.fire({
            icon: 'warning',
            title: 'Action Not Allowed',
            text: 'You cannot assign sections to both Faculty and Students at the same time. Please select only one user type.'
        });
        return;
    }

    // Rule 3: Faculty can ONLY be assigned individually (Count == 1)
    if (hasFaculty && selectedCount > 1) {
        Swal.fire({
            icon: 'warning',
            title: 'Action Not Allowed',
            text: 'You cannot bulk assign sections to Faculty. Assigning a section to a faculty member sets them as the Class Advisor, which must be done individually to ensure one advisor per section.'
        });
        return;
    }
    
    // If Single Faculty, redirect to individual assignment modal
    if (hasFaculty && selectedCount === 1) {
        const userId = checkboxes[0].value;
        openAssignSectionModal(userId, 'faculty');
        return;
    }
    
    // Otherwise, proceed with Bulk Assignment (Students only)
    const userIds = Array.from(checkboxes).map(cb => cb.value);
    
    const modalEl = document.getElementById('assignSectionModal');
    if (!modalEl) return;
    
    document.getElementById('assignSectionUserId').value = JSON.stringify(userIds);
    document.getElementById('assignSectionUserRole').value = 'student'; // Default to student for bulk
    document.getElementById('assignSectionIsBulk').value = '1'; // Set to bulk mode
    
    // Hide current info for bulk
    const currentInfo = document.getElementById('assignSectionCurrent');
    if (currentInfo) currentInfo.innerHTML = `<div class="alert alert-info py-2"><i class="fas fa-users me-2"></i>Assigning section to <strong>${userIds.length}</strong> selected users</div>`;
    
    const select = document.getElementById('assignSectionSelect');
    select.innerHTML = '<option value="">Loading...</option>';
    
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
    
    // Load sections
    try {
        const res = await fetch('/NewFolder/admin/backend/api/sections_simple.php', { credentials: 'include' });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (data.success && Array.isArray(data.data)) {
            select.innerHTML = '<option value="">Select Section</option>' + 
                data.data.map(s => {
                        let label = s.name;
                        if (s.code && s.code !== s.name) {
                            if (s.code.includes(s.name)) {
                                label = s.code;
                            } else if (s.name.includes(s.code)) {
                                label = s.name;
                            } else {
                                label = `${s.code} - ${s.name}`;
                            }
                        }
                    return `<option value="${s.id}">${label}</option>`;
                }).join('');
        } else {
            select.innerHTML = '<option value="">No sections found</option>';
        }
    } catch (e) {
        select.innerHTML = '<option value="">Error loading sections</option>';
    }
}

async function submitAssignSection() {
    const userIdVal = document.getElementById('assignSectionUserId').value;
    const role = document.getElementById('assignSectionUserRole').value;
    const isBulk = document.getElementById('assignSectionIsBulk').value === '1';
    const sectionId = document.getElementById('assignSectionSelect').value;
    
    if (!sectionId) {
        Swal.fire({ icon: 'warning', title: 'Required', text: 'Please select a section' });
        return;
    }
    
    const payload = {
        section_id: sectionId,
        user_role: role
    };
    
    if (isBulk) {
        try {
            payload.user_ids = JSON.parse(userIdVal);
            payload.is_bulk = true;
        } catch(e) {
            Swal.fire('Error', 'Invalid user selection', 'error');
            return;
        }
    } else {
        payload.user_id = userIdVal;
        payload.is_bulk = false;
    }
    
    try {
        const res = await fetch('/NewFolder/admin/backend/api/assign_section.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('assignSectionModal')).hide();
            Swal.fire({ 
                icon: 'success', 
                title: 'Assigned', 
                text: data.message || 'Section assigned successfully', 
                timer: 1500, 
                showConfirmButton: false 
            });
            setTimeout(() => location.reload(), 1500);
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.error || 'Failed to assign' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Network error: ' + e.message });
    }
}

function editSection(id) {
    fetch('/NewFolder/admin/backend/api/sections.php', { credentials: 'include' })
        .then(r => r.json())
        .then(data => {
            if (!data.success) throw new Error(data.error || 'Failed to load sections');
            const section = (data.data || []).find(s => Number(s.id) === Number(id));
            if (!section) throw new Error('Section not found');
            document.getElementById('edit_section_id').value = section.id;
            document.getElementById('edit_section_name').value = section.name || '';
            document.getElementById('edit_section_department').value = section.department || '';
            document.getElementById('edit_section_code').value = section.code || '';
            const validationDiv = document.getElementById('editSectionValidation');
            if(validationDiv) {
                validationDiv.style.display = 'none';
                validationDiv.innerHTML = '';
            }
            const modalEl = document.getElementById('editSectionModal');
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        })
        .catch(err => {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Unable to edit section' });
        });
}

function viewSectionDetails(id) {
    // Placeholder
}

async function updateSectionStatus(id, status) {
    try {
        const payload = { id: Number(id), name: '', department: '', status };
        // We will fetch current name/department to satisfy backend validation
        const resS = await fetch('/NewFolder/admin/backend/api/sections.php', { credentials: 'include' });
        const js = await resS.json();
        const section = (js.data || []).find(s => Number(s.id) === Number(id));
        if (!section) throw new Error('Section not found');
        payload.name = section.name || '';
        payload.department = section.department || '';
        const res = await fetch('/NewFolder/admin/backend/api/update_section.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify(payload)
        });
        const text = await res.text();
        let data; try { data = JSON.parse(text); } catch { throw new Error('Invalid server response'); }
        if (!res.ok || !data.success) throw new Error(data.error || ('HTTP ' + res.status));
        const row = document.querySelector(`#sectionsTableBody tr.section-row[data-section-id="${id}"]`);
        if (row) {
            const statusCell = row.children[5];
            if (statusCell) {
                statusCell.innerHTML = `<span class="badge bg-${status === 'active' ? 'success' : 'secondary'}">${(status.charAt(0).toUpperCase()+status.slice(1))}</span>`;
            }
        }
        Swal.fire({ icon: 'success', title: 'Updated', text: `Section ${status}.`, timer: 1200, showConfirmButton: false });
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Failed to update status' });
    }
}

function deactivateSection(id) { updateSectionStatus(id, 'inactive'); }
function activateSection(id) { updateSectionStatus(id, 'active'); }

function deleteSection(id) {
    Swal.fire({
        title: 'Delete Section?',
        text: 'This action cannot be undone. Sections with assignments cannot be deleted.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Delete'
    }).then(async (r) => {
        if (!r.isConfirmed) return;
        try {
            const res = await fetch('/NewFolder/admin/backend/api/delete_section.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ id: Number(id) })
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || ('HTTP ' + res.status));
            const row = document.querySelector(`#sectionsTableBody tr.section-row[data-section-id="${id}"]`);
            const detail = document.getElementById('section-details-' + id);
            if (row) row.remove();
            if (detail) detail.remove();
            Swal.fire({ icon: 'success', title: 'Deleted', text: data.message || 'Section deleted', timer: 1200, showConfirmButton: false });
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Failed to delete section' });
        }
    });
}

function toggleSectionDetails(id) {
    const row = document.getElementById('section-details-' + id);
    if (!row) return;
    const isHidden = row.classList.contains('d-none');
    if (isHidden) {
        row.classList.remove('d-none');
    } else {
        row.classList.add('d-none');
    }
}

async function handleApproveUser(id, btn) {
    const conf = await Swal.fire({
        title: 'Approve user?',
        text: 'They will be activated immediately.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        confirmButtonText: 'Approve'
    });
    if (!conf.isConfirmed) return;
    if (btn && 'disabled' in btn) btn.disabled = true;
    try {
        const res = await fetch('/NewFolder/admin/backend/api/manage_user.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify({ action: 'approve', user_id: id })
        });
        const data = await res.json().catch(() => null);
        if (res.ok && data && data.success) {
            await Swal.fire('Approved', 'User approved.', 'success');
            location.reload();
        } else {
            Swal.fire('Error', (data && data.message) || 'Unable to approve.', 'error');
        }
    } finally {
        if (btn && 'disabled' in btn) btn.disabled = false;
    }
}

async function handleRejectUser(id, btn) {
    const conf = await Swal.fire({
        title: 'Reject user?',
        text: 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Reject'
    });
    if (!conf.isConfirmed) return;
    if (btn && 'disabled' in btn) btn.disabled = true;
    try {
        const res = await fetch('/NewFolder/admin/backend/user_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=reject&id=${encodeURIComponent(id)}`
        });
        const data = await res.json().catch(() => null);
        if (res.ok && data && data.success) {
            await Swal.fire('Rejected', 'User rejected.', 'success');
            location.reload();
        } else {
            Swal.fire('Error', (data && data.message) || 'Unable to reject.', 'error');
        }
    } finally {
        if (btn && 'disabled' in btn) btn.disabled = false;
    }
}

// Global exports
window.switchUserType = switchUserType;
window.changeUsersPage = changeUsersPage;
window.changeUsersItemsPerPage = changeUsersItemsPerPage;
window.changePendingPage = changePendingPage;
window.changePendingItemsPerPage = changePendingItemsPerPage;
window.changePreapprovedPage = changePreapprovedPage;
window.changePreapprovedItemsPerPage = changePreapprovedItemsPerPage;
window.openAssignSubjectModal = openAssignSubjectModal;
window.submitAssignSubject = submitAssignSubject;
// suspendUser and activateUser are already attached to window
window.deleteUser = deleteUser;
window.submitUserAction = submitUserAction;
window.openCsvImportModal = openCsvImportModal;
window.processCsv = processCsv;
window.appendSectionToTable = appendSectionToTable;
window.editSection = editSection;
window.viewSectionDetails = viewSectionDetails;
window.deactivateSection = deactivateSection;
window.activateSection = activateSection;
window.deleteSection = deleteSection;
window.toggleSectionDetails = toggleSectionDetails;
window.openAssignSectionModal = openAssignSectionModal;
window.openBulkAssignSectionModal = openBulkAssignSectionModal;
window.submitAssignSection = submitAssignSection;
window.handleApproveUser = handleApproveUser;
window.handleRejectUser = handleRejectUser;

// Initialize bulk buttons and checkboxes
document.addEventListener('DOMContentLoaded', function() {
    const selectAllUsers = document.getElementById('selectAllUsers');
    const bulkBtn = document.getElementById('bulkAssignSectionBtn');
    
    function updateBulkBtn() {
        const checkboxes = document.querySelectorAll('.user-checkbox:checked');
        const checked = checkboxes.length;
        const wrapper = document.getElementById('bulkAssignSectionBtnWrapper');
        
        let hasRestrictedRole = false;
        checkboxes.forEach(cb => {
            const role = cb.getAttribute('data-role');
            if (role === 'admin' || role === 'super_admin' || role === 'faculty') {
                hasRestrictedRole = true;
            }
        });
        
        if (bulkBtn) {
            if (checked > 0) {
                if (hasRestrictedRole) {
                    bulkBtn.disabled = true;
                    bulkBtn.style.pointerEvents = 'none';
                    bulkBtn.innerHTML = `<i class="fas fa-layer-group me-1"></i>Assign Section (${checked})`;
                    if (wrapper) {
                        wrapper.setAttribute('title', "Cannot assign sections to Admins or Faculty in bulk");
                        const tooltip = bootstrap.Tooltip.getInstance(wrapper);
                        if (tooltip) tooltip.setContent({ '.tooltip-inner': "Cannot assign sections to Admins or Faculty in bulk" });
                    }
                } else {
                    bulkBtn.disabled = false;
                    bulkBtn.style.pointerEvents = 'auto';
                    bulkBtn.innerHTML = `<i class="fas fa-layer-group me-1"></i>Assign Section (${checked})`;
                    if (wrapper) {
                        wrapper.setAttribute('title', "Assign section to selected users");
                        const tooltip = bootstrap.Tooltip.getInstance(wrapper);
                        if (tooltip) tooltip.setContent({ '.tooltip-inner': "Assign section to selected users" });
                    }
                }
            } else {
                bulkBtn.disabled = true;
                bulkBtn.style.pointerEvents = 'none';
                bulkBtn.innerHTML = `<i class="fas fa-layer-group me-1"></i>Assign Section`;
                if (wrapper) {
                    wrapper.setAttribute('title', "Select users to assign section");
                    const tooltip = bootstrap.Tooltip.getInstance(wrapper);
                    if (tooltip) tooltip.setContent({ '.tooltip-inner': "Select users to assign section" });
                }
            }
        }
    }
        
    if (selectAllUsers) {
        selectAllUsers.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.user-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateBulkBtn();
        });
    }
    
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('user-checkbox')) {
            updateBulkBtn();
            const all = document.querySelectorAll('.user-checkbox');
            const checked = document.querySelectorAll('.user-checkbox:checked');
            if (selectAllUsers) selectAllUsers.checked = (all.length > 0 && all.length === checked.length);
        }
    });

    // Initial update
    updateBulkBtn();
});

    // Pre-approved IDs functions
    async function editPreApproved(id) {
        try {
            const res = await fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                credentials: 'include',
                body: 'action=get&id=' + encodeURIComponent(id)
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed to load record');
            const r = data.data || {};
            document.getElementById('edit_preapproved_id').value = r.id;
            const typeSelect = document.getElementById('edit_preapproved_user_type');
            if (typeSelect) typeSelect.value = 'student';
            const idInput = document.getElementById('edit_preapproved_id_number');
            idInput.value = r.id_number || '';

            // Populate Name Fields
            if (document.getElementById('edit_preapproved_first_name')) {
                document.getElementById('edit_preapproved_first_name').value = r.first_name || '';
            }
            if (document.getElementById('edit_preapproved_middle_name')) {
                document.getElementById('edit_preapproved_middle_name').value = r.middle_name || '';
            }
            if (document.getElementById('edit_preapproved_last_name')) {
                document.getElementById('edit_preapproved_last_name').value = r.last_name || '';
            }

            applyEditValidation();
            document.getElementById('editPreApprovedValidation').style.display = 'none';
            document.getElementById('editPreApprovedValidation').innerHTML = '';
            const modal = new bootstrap.Modal(document.getElementById('editPreApprovedModal'));
            modal.show();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Unable to edit' });
        }
    }

    function markPreApprovedUsed(id) {
        Swal.fire({
            title: 'Mark as Claimed?',
            text: 'This will update the status to "Claimed", indicating the ID has been used for registration.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, mark as claimed!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                // Send AJAX request
                fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    credentials: 'include',
                    body: 'action=mark_used&id=' + encodeURIComponent(id)
                })
                .then(response => {
                    if (response.status === 401) {
                        throw new Error('Authentication required. Please log in as admin.');
                    } else if (!response.ok) {
                        throw new Error('Network error. Status: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: data.message || 'Pre-approved ID marked as claimed!',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        // Reload page to update status
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    } else {
                        throw new Error(data.message || 'Unknown error occurred');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: error.message || 'An error occurred while marking as used.'
                    });
                });
            }
        });
    }

    function revertPreApprovedPending(id) {
        Swal.fire({
            title: 'Revert to Pending?',
            text: 'This will make the ID available for registration again.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#ffc107',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, revert it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                // Send AJAX request
                fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    credentials: 'include',
                    body: 'action=revert_pending&id=' + encodeURIComponent(id)
                })
                .then(response => {
                    if (response.status === 401) throw new Error('Authentication required.');
                    if (!response.ok) throw new Error('Network error.');
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Reverted!',
                            text: data.message || 'ID status reverted to pending.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        setTimeout(() => window.location.reload(), 2000);
                    } else {
                        throw new Error(data.message || 'Unknown error');
                    }
                })
                .catch(error => {
                    Swal.fire({ icon: 'error', title: 'Error', text: error.message });
                });
            }
        });
    }

    function deletePreApproved(id) {
        Swal.fire({
            title: 'Delete Pre-approved ID?',
            text: 'Are you sure you want to delete this pre-approved ID? This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                const triggerBtn = document.querySelector(`[onclick="deletePreApproved(${id})"]`);
                if (triggerBtn && 'disabled' in triggerBtn) { triggerBtn.disabled = true; }
                fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    credentials: 'include',
                    body: 'action=delete&id=' + encodeURIComponent(id)
                })
                .then(res => res.json().catch(() => ({ success: false, message: 'Invalid server response' })))
                .then(data => {
                    if (data.success) {
                        let row = document.querySelector(`tr[data-preid="${id}"]`);
                        if (!row && triggerBtn && typeof triggerBtn.closest === 'function') {
                            row = triggerBtn.closest('tr');
                        }
                        if (row) {
                            row.style.transition = 'opacity 0.25s';
                            row.style.opacity = '0';
                            setTimeout(() => { row.remove(); }, 250);
                        }
                        const badge = document.querySelector('#preapproved-tab .badge');
                        if (badge) {
                            const currentCount = parseInt(badge.textContent) || 0;
                            badge.textContent = Math.max(0, currentCount - 1);
                        }
                        const body = document.getElementById('preApprovedTableBody');
                        if (body && body.querySelectorAll('tr').length === 0) {
                            const empty = document.querySelector('#preapproved-tab .text-center.py-4');
                            if (empty) empty.style.display = 'block';
                        }
                        Swal.fire({ icon: 'success', title: 'Deleted', text: data.message || 'Pre-approved ID deleted.', timer: 1200, showConfirmButton: false });
                    } else {
                        Swal.fire({ icon: 'error', title: 'Delete Failed', text: data.message || 'Unable to delete.' });
                    }
                })
                .finally(() => {
                    if (triggerBtn && 'disabled' in triggerBtn) { triggerBtn.disabled = false; }
                });
            }
        });
    }

    function applyEditValidation() {
        // Force student type validation since we only support students now
        const idInput = document.getElementById('edit_preapproved_id_number');
        const label = document.getElementById('editIdLabel');
        const help = document.getElementById('editIdHelp');
        
        if (!idInput) return;

        label.innerHTML = 'Student ID Number <span class="text-danger">*</span>';
        help.textContent = 'Enter student ID in format: XX-XXXXX (e.g., 22-08364)';
        idInput.setAttribute('pattern', '^\\d{2}-\\d{5}$');
    }

    // Global exports
    window.editPreApproved = editPreApproved;
    window.markPreApprovedUsed = markPreApprovedUsed;
    window.revertPreApprovedPending = revertPreApprovedPending;
    window.deletePreApproved = deletePreApproved;
    window.applyEditValidation = applyEditValidation;

    document.addEventListener('DOMContentLoaded', function() {
        const idInput = document.getElementById('edit_preapproved_id_number');
        if (idInput) idInput.addEventListener('input', function() {
            const pattern = /^\d{2}-\d{5}$/;
            const value = this.value.trim();
            if (value && pattern.test(value)) { this.classList.add('is-valid'); this.classList.remove('is-invalid'); }
            else if (value) { this.classList.add('is-invalid'); this.classList.remove('is-valid'); }
            else { this.classList.remove('is-invalid','is-valid'); }
        });
        const form = document.getElementById('editPreApprovedForm');
        if (form) form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const id = document.getElementById('edit_preapproved_id').value;
            // Force student type
            const type = 'student';
            const idnum = document.getElementById('edit_preapproved_id_number').value.trim();
            const validation = document.getElementById('editPreApprovedValidation');
            const submit = document.getElementById('editPreApprovedSubmit');
            validation.style.display = 'none'; validation.innerHTML='';
            submit.disabled = true; submit.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
            if (!/^\d{2}-\d{5}$/.test(idnum)) {
                validation.style.display = 'block'; validation.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>Enter ID in 00-00000 format (e.g., 22-08364)';
                submit.disabled = false; submit.innerHTML = '<i class="fas fa-save me-1"></i>Save';
                return;
            }
            try {
                const body = new URLSearchParams();
                body.append('action','update');
                body.append('id', id);
                body.append('user_type', type);
                body.append('id_number', idnum);
                const res = await fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    credentials: 'include',
                    body: body.toString()
                });
                const data = await res.json();
                if (!data.success) throw new Error(data.message || 'Failed to save');
                const modal = bootstrap.Modal.getInstance(document.getElementById('editPreApprovedModal'));
                if (modal) modal.hide();
                Swal.fire({ icon: 'success', title: 'Saved', text: data.message || 'Updated.', timer: 1200, showConfirmButton: false });
                const row = document.querySelector(`tr[data-preid="${id}"]`);
                if (row) {
                    const cells = row.querySelectorAll('td');
                    if (cells[0]) cells[0].textContent = idnum;
                    if (cells[1]) cells[1].textContent = 'Student';
                }
            } catch (err) {
                validation.style.display = 'block'; validation.innerHTML = err.message || 'Error saving';
            } finally {
                submit.disabled = false; submit.innerHTML = '<i class="fas fa-save me-1"></i>Save';
            }
        });
    });

    if (selectAllUsers) {
        selectAllUsers.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.user-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateBulkBtn();
        });
    }
    
    (function() {
        const _usersTableEl2 = document.getElementById('usersTable');
        if (!_usersTableEl2) return;
        _usersTableEl2.addEventListener('change', function(e) {
            if (e.target.classList.contains('user-checkbox')) {
                updateBulkBtn();
            }
        });
    })();

    if (bulkBtn) {
        bulkBtn.addEventListener('click', openBulkAssignSectionModal);
    }
    
    // Initial update
    updateBulkBtn();

    // Pre-approved IDs Filter
    const preapprovedTypeFilter = document.getElementById('preapprovedTypeFilter');
    const preapprovedSectionFilter = document.getElementById('preapprovedSectionFilter');
    const preapprovedSearch = document.getElementById('preapprovedSearch');
    
    function filterPreApproved() {
        const type = preapprovedTypeFilter ? preapprovedTypeFilter.value : 'all';
        const section = preapprovedSectionFilter ? preapprovedSectionFilter.value : 'all';
        const query = preapprovedSearch ? preapprovedSearch.value.toLowerCase().trim() : '';
        
        const rows = document.querySelectorAll('#preApprovedTableBody tr');
        
        rows.forEach(row => {
            // Assuming columns: 0=ID, 1=Type, 2=Status
            const idCell = row.children[0];
            const typeCell = row.children[1];
            
            if (!idCell || !typeCell) return;
            
            const idText = idCell.textContent.toLowerCase();
            const typeText = typeCell.textContent.toLowerCase();
            
            const matchesType = (type === 'all') || (typeText.includes(type));
            const matchesQuery = (query === '') || (idText.includes(query));
            
            if (matchesType && matchesQuery) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    if (preapprovedTypeFilter) preapprovedTypeFilter.addEventListener('change', filterPreApproved);
    if (preapprovedSectionFilter) preapprovedSectionFilter.addEventListener('change', filterPreApproved);
    if (preapprovedSearch) preapprovedSearch.addEventListener('input', filterPreApproved);

    // Hero/Pending Bulk Actions
    const selectAllPending = document.getElementById('selectAllPending');
    const heroBulkApproveBtn = document.getElementById('heroBulkApproveBtn');
    const heroBulkRejectBtn = document.getElementById('heroBulkRejectBtn');
    
    function updateHeroBulkButtons() {
        const checked = document.querySelectorAll('.pending-checkbox:checked').length;
        
        if (heroBulkApproveBtn) {
            heroBulkApproveBtn.disabled = checked === 0;
            if (checked > 0) {
                heroBulkApproveBtn.innerHTML = `<i class="fas fa-check me-2"></i>Bulk Approve (${checked})`;
                heroBulkApproveBtn.style.opacity = '1';
            } else {
                heroBulkApproveBtn.innerHTML = `<i class="fas fa-check me-2"></i>Bulk Approve`;
            }
        }
        if (heroBulkRejectBtn) {
            heroBulkRejectBtn.disabled = checked === 0;
            if (checked > 0) {
                heroBulkRejectBtn.innerHTML = `<i class="fas fa-times me-2"></i>Bulk Reject (${checked})`;
            } else {
                heroBulkRejectBtn.innerHTML = `<i class="fas fa-times me-2"></i>Bulk Reject`;
            }
        }
    }

    if (selectAllPending) {
        selectAllPending.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.pending-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateHeroBulkButtons();
        });
    }

    (function() {
        const _pendingTableEl2 = document.getElementById('pendingTable');
        if (!_pendingTableEl2) return;
        _pendingTableEl2.addEventListener('change', function(e) {
            if (e.target.classList.contains('pending-checkbox')) {
                updateHeroBulkButtons();
            }
        });
    })();

    if (heroBulkApproveBtn) {
        heroBulkApproveBtn.addEventListener('click', function() {
            const checkboxes = document.querySelectorAll('.pending-checkbox:checked');
            if (checkboxes.length === 0) return;
            
            Swal.fire({
                title: `Approve ${checkboxes.length} users?`,
                text: "They will be activated immediately.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                confirmButtonText: 'Yes, Approve All'
            }).then((result) => {
                if (result.isConfirmed) {
                    const ids = Array.from(checkboxes).map(cb => cb.value);
                    let successCount = 0;
                    const promises = ids.map(id => 
                        fetch('/NewFolder/admin/backend/api/manage_user.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': CSRF_TOKEN
                            },
                            body: JSON.stringify({ action: 'approve', user_id: id })
                        }).then(r => r.json()).then(d => d.success ? successCount++ : null)
                    );
                    
                    Promise.all(promises).then(() => {
                        Swal.fire('Approved!', `${successCount} users approved.`, 'success')
                        .then(() => location.reload());
                    });
                }
            });
        });
    }

    if (heroBulkRejectBtn) {
        heroBulkRejectBtn.addEventListener('click', function() {
             const checkboxes = document.querySelectorAll('.pending-checkbox:checked');
            if (checkboxes.length === 0) return;
            
            Swal.fire({
                title: `Reject ${checkboxes.length} users?`,
                text: "This action cannot be undone.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Yes, Reject All'
            }).then((result) => {
                if (result.isConfirmed) {
                     const ids = Array.from(checkboxes).map(cb => cb.value);
                     let successCount = 0;
                    const promises = ids.map(id => 
                        fetch('/NewFolder/admin/backend/api/manage_user.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': CSRF_TOKEN
                            },
                            body: JSON.stringify({ action: 'reject', user_id: id })
                        }).then(r => r.json()).then(d => d.success ? successCount++ : null)
                    );
                    
                    Promise.all(promises).then(() => {
                        Swal.fire('Rejected!', `${successCount} users rejected.`, 'success')
                        .then(() => location.reload());
                    });
                }
            });
        });
    }
});
