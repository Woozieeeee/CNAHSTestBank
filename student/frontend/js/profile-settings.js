/**
 * Student Profile Settings JavaScript
 * Handles tab switching, form submissions, and profile updates
 */

(function () {
    'use strict';

    console.log('[ProfileSettings] Initializing...');

    // State
    let currentTab = 'personal';

    /**
     * Initialize Profile Settings
     */
    function init() {
        console.log('[ProfileSettings] Starting initialization');

        // Setup tab switching
        setupTabs();

        // Setup forms
        setupPersonalInfoForm();
        setupPasswordForm();

        // Setup profile picture preview
        setupProfilePicture();

        // Load courses (Academic Profile)
        loadCourses();

        // Setup password strength checker
        setupPasswordStrength();

        console.log('[ProfileSettings] Initialization complete');
    }

    /**
     * Setup Profile Picture Upload and Preview
     */
    function setupProfilePicture() {
        const profilePictureInput = document.getElementById('profilePicture');
        const profilePicturePreview = document.getElementById('profilePicturePreview');
        const profileInitials = document.getElementById('profileInitials');
        const removeBtn = document.getElementById('removeProfilePicture');

        // Handle Remove Button
        if (removeBtn) {
            removeBtn.addEventListener('click', async function () {
                const result = await Swal.fire({
                    title: 'Remove Profile Picture?',
                    text: 'Are you sure you want to remove your profile picture? This cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, remove it!'
                });

                if (result.isConfirmed) {
                    try {
                        const formData = new FormData();
                        formData.append('action', 'remove_profile_picture');

                        const response = await fetch('../backend/api/profile.php', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': CSRF_TOKEN
                            },
                            body: formData
                        });

                        const data = await response.json();

                        if (data.success) {
                            Swal.fire(
                                'Removed!',
                                'Your profile picture has been removed.',
                                'success'
                            ).then(() => {
                                window.location.reload();
                            });
                        } else {
                            throw new Error(data.message || 'Failed to remove profile picture');
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        Swal.fire('Error!', error.message || 'An error occurred', 'error');
                    }
                }
            });
        }

        if (profilePictureInput && profilePicturePreview) {
            profilePictureInput.addEventListener('change', function (e) {
                const file = e.target.files[0];
                if (file) {
                    // Validate file size (2MB max)
                    if (file.size > 2 * 1024 * 1024) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'error',
                            title: 'Please select an image smaller than 2MB',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                        profilePictureInput.value = '';
                        return;
                    }

                    // Validate file type
                    if (!file.type.startsWith('image/')) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'error',
                            title: 'Please select an image file',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                        profilePictureInput.value = '';
                        return;
                    }

                    // Preview the image
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        // Check if preview is an img element or div with initials
                        if (profilePicturePreview.tagName === 'IMG') {
                            profilePicturePreview.src = e.target.result;
                        } else {
                            // Replace initials div with img element
                            const newImg = document.createElement('img');
                            newImg.id = 'profilePicturePreview';
                            newImg.src = e.target.result;
                            newImg.alt = 'Profile Picture';
                            newImg.className = 'rounded-circle';
                            newImg.style.cssText =
                                'width: 100px; height: 100px; object-fit: cover; border: 3px solid #00573f;';
                            profilePicturePreview.parentNode.replaceChild(
                                newImg,
                                profilePicturePreview
                            );
                        }

                        // Hide initials if they exist
                        if (profileInitials) {
                            profileInitials.classList.add('d-none');
                        }
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    }

    /**
     * Setup Tab Switching
     */
    function setupTabs() {
        // Button tabs
        const buttonTabs = document.querySelectorAll('.settings-button-tab');
        buttonTabs.forEach((tab) => {
            tab.addEventListener('click', function () {
                const tabName = this.getAttribute('data-tab');
                switchTab(tabName);
            });
        });

        // Sidebar links
        const sidebarLinks = document.querySelectorAll('.settings-sidebar-link');
        sidebarLinks.forEach((link) => {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const tabName = this.getAttribute('data-section');
                switchTab(tabName);
            });
        });

        // Handle hash in URL on load
        const hash = window.location.hash.substring(1);
        if (hash) {
            switchTab(hash);
        }
    }

    /**
     * Switch to a specific tab
     */
    function switchTab(tabName) {
        console.log('[ProfileSettings] Switching to tab:', tabName);

        // Update button tabs
        document.querySelectorAll('.settings-button-tab').forEach((tab) => {
            tab.classList.remove('active');
            if (tab.getAttribute('data-tab') === tabName) {
                tab.classList.add('active');
            }
        });

        // Update sidebar links
        document.querySelectorAll('.settings-sidebar-link').forEach((link) => {
            link.classList.remove('active');
            if (link.getAttribute('data-section') === tabName) {
                link.classList.add('active');
            }
        });

        // Update panels
        document.querySelectorAll('.tab-panel').forEach((panel) => {
            panel.classList.remove('active');
            if (panel.id === tabName + '-tab') {
                panel.classList.add('active');
            }
        });

        currentTab = tabName;
    }

    /**
     * Setup Personal Info Form
     */
    function setupPersonalInfoForm() {
        const form = document.getElementById('personalInfoForm');
        const saveBtn = document.getElementById('savePersonalInfo');

        if (!form) return;

        // Add click handler to save button
        if (saveBtn) {
            saveBtn.addEventListener('click', function (e) {
                e.preventDefault();
                form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
            });
        }

        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            try {
                // 1. Handle Profile Picture Upload if selected
                const profilePictureInput = document.getElementById('profilePicture');
                if (profilePictureInput && profilePictureInput.files.length > 0) {
                    const avatarFormData = new FormData();
                    avatarFormData.append('action', 'upload_profile_picture');
                    avatarFormData.append('profile_picture', profilePictureInput.files[0]);

                    const avatarResponse = await fetch('../backend/api/profile.php', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': CSRF_TOKEN
                        },
                        body: avatarFormData
                    });

                    const avatarResult = await avatarResponse.json();
                    if (!avatarResult.success) {
                        throw new Error(avatarResult.message || 'Failed to upload profile picture');
                    }
                }

                // 2. Handle Personal Info Save
                const formData = new FormData(form);
                const data = Object.fromEntries(formData.entries());
                data.action = 'save_personal';

                const response = await fetch('../backend/api/profile.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: result.message || 'Profile updated successfully',
                        showConfirmButton: false,
                        timer: 2000,
                        timerProgressBar: true
                    });

                    // Reload to show changes
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    throw new Error(result.message || 'Failed to update profile');
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: error.message || 'An error occurred',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }
        });
    }

    /**
     * Setup Password Form
     */
    function setupPasswordForm() {
        const form = document.getElementById('passwordForm');
        const saveBtn = document.getElementById('savePasswordBtn');

        if (!form) return;

        // Add click handler to save button
        if (saveBtn) {
            saveBtn.addEventListener('click', function (e) {
                e.preventDefault();
                form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
            });
        }

        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            const currentPassword = document.getElementById('currentPassword')?.value || '';
            const newPassword = document.getElementById('newPassword')?.value || '';
            const confirmPassword = document.getElementById('confirmPassword')?.value || '';

            // Validate passwords match
            if (newPassword !== confirmPassword) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'New passwords do not match',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
                return;
            }

            try {
                const response = await fetch('../backend/api/profile.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify({
                        action: 'change_password',
                        currentPassword: currentPassword,
                        newPassword: newPassword,
                        confirmPassword: confirmPassword
                    })
                });

                const result = await response.json();

                if (result.success) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Password updated successfully',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                    form.reset();
                } else {
                    throw new Error(result.message || 'Failed to change password');
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: error.message || 'An error occurred',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }
        });
    }

    /**
     * Setup Password Strength Indicator
     */
    function setupPasswordStrength() {
        const newPasswordInput = document.getElementById('newPassword');
        const strengthBar = document.querySelector('.strength-bar');
        const strengthText = document.querySelector('.strength-text strong');
        const requirements = {
            length: document.getElementById('req-length'),
            uppercase: document.getElementById('req-uppercase'),
            lowercase: document.getElementById('req-lowercase'),
            number: document.getElementById('req-number'),
            special: document.getElementById('req-special')
        };

        if (newPasswordInput) {
            newPasswordInput.addEventListener('input', function () {
                const password = this.value;
                let strength = 0;

                // Check requirements
                if (password.length >= 8) {
                    requirements.length.classList.add('valid');
                    strength++;
                } else requirements.length.classList.remove('valid');

                if (/[A-Z]/.test(password)) {
                    requirements.uppercase.classList.add('valid');
                    strength++;
                } else requirements.uppercase.classList.remove('valid');

                if (/[a-z]/.test(password)) {
                    requirements.lowercase.classList.add('valid');
                    strength++;
                } else requirements.lowercase.classList.remove('valid');

                if (/[0-9]/.test(password)) {
                    requirements.number.classList.add('valid');
                    strength++;
                } else requirements.number.classList.remove('valid');

                if (/[^a-zA-Z0-9]/.test(password)) {
                    requirements.special.classList.add('valid');
                    strength++;
                } else requirements.special.classList.remove('valid');

                // Update UI
                strengthBar.className = 'strength-bar';
                if (strength < 2) {
                    strengthBar.classList.add('weak');
                    strengthText.textContent = 'Weak';
                    strengthText.style.color = '#ef4444';
                } else if (strength < 4) {
                    strengthBar.classList.add('medium');
                    strengthText.textContent = 'Medium';
                    strengthText.style.color = '#f59e0b';
                } else {
                    strengthBar.classList.add('strong');
                    strengthText.textContent = 'Strong';
                    strengthText.style.color = '#10b981';
                }
            });
        }
    }

    /**
     * Load Courses (Academic Profile)
     */
    function loadCourses() {
        const coursesContent = document.getElementById('coursesContent');
        const coursesEmpty = document.getElementById('coursesEmpty');
        const coursesLoading = document.getElementById('coursesLoading');

        fetch('../backend/api/courses.php')
            .then((response) => response.json())
            .then((data) => {
                if (coursesLoading) coursesLoading.style.display = 'none';

                if (data.success && data.items && data.items.length > 0) {
                    if (coursesEmpty) coursesEmpty.style.display = 'none';
                    if (coursesContent) {
                        coursesContent.innerHTML = '';

                        const grid = document.createElement('div');
                        grid.className = 'row g-3';

                        data.items.forEach((course) => {
                            const col = document.createElement('div');
                            col.className = 'col-md-6 col-lg-4';
                            col.innerHTML = `
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="rounded-circle bg-primary bg-opacity-10 p-2 me-3">
                                                <i class="fas fa-book text-primary"></i>
                                            </div>
                                            <h6 class="card-title mb-0 fw-bold text-truncate" title="${course.title}">${course.title}</h6>
                                        </div>
                                        <div class="text-muted small">
                                            <span class="badge bg-success bg-opacity-10 text-success">Active</span>
                                        </div>
                                    </div>
                                </div>
                            `;
                            grid.appendChild(col);
                        });

                        coursesContent.appendChild(grid);
                    }
                } else {
                    if (coursesEmpty) coursesEmpty.style.display = 'block';
                }
            })
            .catch((error) => {
                console.error('[ProfileSettings] Error loading courses:', error);
                if (coursesLoading) coursesLoading.style.display = 'none';
                if (coursesEmpty) coursesEmpty.style.display = 'block';
            });
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', init);
})();
