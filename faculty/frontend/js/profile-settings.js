/**
 * Faculty Profile Settings JavaScript
 * Handles tab switching, form submissions, and profile updates
 */

(function () {
    'use strict';

    console.log('[ProfileSettings] Initializing...');

    // State
    let currentTab = 'personal';
    let profileData = {};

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
        setupTeachingForm();

        // Setup profile picture preview
        setupProfilePicture();

        // Setup toggles
        setupToggles();

        // Load profile data
        loadProfileData();

        // Load courses
        loadCourses();

        // Setup password strength checker
        setupPasswordStrength();

        // Setup Global Save
        setupGlobalSave();

        console.log('[ProfileSettings] Initialization complete');
    }

    /**
     * Setup Profile Picture Upload and Preview
     */
    function setupProfilePicture() {
        const profilePictureInput = document.getElementById('profilePicture');
        const profilePicturePreview = document.getElementById('profilePicturePreview');
        const profileInitials = document.getElementById('profileInitials');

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
                                'width: 100px; height: 100px; object-fit: cover; border: 3px solid #667eea;';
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
     * Setup Global Save Button
     */
    function setupGlobalSave() {
        const saveAllBtn = document.getElementById('saveAllChangesBtn');

        if (!saveAllBtn) return;

        saveAllBtn.addEventListener('click', async function () {
            try {
                // Show loading state
                Swal.fire({
                    title: 'Saving Changes',
                    html: 'Please wait while we update your profile...',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const results = [];
                const errors = [];

                // 1. Personal Info (Always try to save)
                try {
                    await updatePersonalInfo(true);
                    results.push('Personal Info');
                } catch (e) {
                    console.error('Personal Info update failed:', e);
                    errors.push(`Personal Info: ${e.message}`);
                }

                // 2. Teaching Profile (Always try to save)
                try {
                    await updateTeachingProfile(true);
                    results.push('Teaching Profile');
                } catch (e) {
                    console.error('Teaching Profile update failed:', e);
                    errors.push(`Teaching Profile: ${e.message}`);
                }

                // 3. Password (Only if fields are filled)
                const newPass = document.getElementById('newPassword')?.value;
                if (newPass) {
                    try {
                        await updatePassword(true);
                        results.push('Password');
                    } catch (e) {
                        console.error('Password update failed:', e);
                        errors.push(`Password: ${e.message}`);
                    }
                }

                // Handle outcomes
                if (errors.length > 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Some updates failed',
                        html: `Saved: ${results.join(', ') || 'None'}<br>Failed:<br>${errors.join('<br>')}`
                    });
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: 'All changes saved successfully!',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                }
            } catch (error) {
                console.error('Global save error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'An unexpected error occurred',
                    text: error.message
                });
            }
        });
    }

    /**
     * Core Update Function: Personal Info
     */
    async function updatePersonalInfo(silent = false) {
        const formData = {
            first_name: document.getElementById('firstName')?.value || '',
            middle_name: document.getElementById('middleName')?.value || '',
            last_name: document.getElementById('lastName')?.value || '',
            email: document.getElementById('email')?.value || '',
            bio: document.getElementById('bio')?.value || ''
        };

        const response = await fetch('/NewFolder/faculty/backend/api/update_profile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || 'Failed to update profile');
        }

        if (!silent) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Profile updated successfully',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });

            // Update display name
            const displayName = `${formData.last_name}, ${formData.first_name}${formData.middle_name ? ' ' + formData.middle_name : ''}`;
            const displayNameElement = document.getElementById('profileDisplayName');
            if (displayNameElement) {
                displayNameElement.textContent = displayName;
            }
            await loadProfileData();
        }

        return data;
    }

    /**
     * Core Update Function: Password
     */
    async function updatePassword(silent = false) {
        const currentPassword = document.getElementById('currentPassword')?.value || '';
        const newPassword = document.getElementById('newPassword')?.value || '';
        const confirmPassword = document.getElementById('confirmPassword')?.value || '';

        if (newPassword !== confirmPassword) {
            throw new Error('New passwords do not match');
        }

        if (!validatePassword(newPassword)) {
            throw new Error('Password must meet all requirements');
        }

        const response = await fetch('/NewFolder/faculty/backend/api/update_password.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                current_password: currentPassword,
                new_password: newPassword
            })
        });

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || 'Failed to update password');
        }

        if (!silent) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Password updated successfully',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
            document.getElementById('passwordForm')?.reset();
        }

        return data;
    }

    /**
     * Core Update Function: Teaching Profile
     */
    async function updateTeachingProfile(silent = false) {
        const formData = {
            department: document.getElementById('department')?.value || '',
            bio: document.getElementById('bio')?.value || ''
        };

        const response = await fetch('/NewFolder/faculty/backend/api/update_teaching_profile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || 'Failed to update teaching profile');
        }

        if (!silent) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Teaching profile updated successfully',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        }

        return data;
    }

    /**
     * Setup Personal Info Form
     */
    function setupPersonalInfoForm() {
        const form = document.getElementById('personalInfoForm');
        if (!form) return;

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                await updatePersonalInfo();
                setTimeout(() => window.location.reload(), 800);
            } catch (error) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: error.message || 'Failed to update profile',
                    showConfirmButton: false,
                    timer: 3000
                });
            }
        });

        // Cancel button
        document.getElementById('cancelPersonalBtn')?.addEventListener('click', function () {
            loadProfileData();
        });
    }

    /**
     * Setup Password Form
     */
    function setupPasswordForm() {
        const form = document.getElementById('passwordForm');
        if (!form) return;

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                await updatePassword();
                form.reset();
            } catch (error) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: error.message || 'Failed to update password',
                    showConfirmButton: false,
                    timer: 3000
                });
            }
        });
    }

    /**
     * Setup Teaching Form
     */
    function setupTeachingForm() {
        const form = document.getElementById('teachingForm');
        if (!form) return;

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                await updateTeachingProfile();
            } catch (error) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: error.message || 'Failed to update teaching profile',
                    showConfirmButton: false,
                    timer: 3000
                });
            }
        });
    }

    /**
     * Setup Avatar Upload
     */
    function setupAvatarUpload() {
        const avatarInput = document.getElementById('avatarInput');
        const avatarWrapper = document.querySelector('.avatar-wrapper');
        const removeBtn = document.getElementById('removeAvatarBtn');

        if (avatarWrapper) {
            avatarWrapper.addEventListener('click', function () {
                avatarInput.click();
            });
        }

        if (avatarInput) {
            avatarInput.addEventListener('change', async function (e) {
                const file = e.target.files[0];
                if (!file) return;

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
                    return;
                }

                // Validate file size (max 5MB)
                if (file.size > 5 * 1024 * 1024) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: 'Image must be less than 5MB',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                    return;
                }

                // Preview image
                const reader = new FileReader();
                reader.onload = function (e) {
                    document.getElementById('profileAvatarImg').src = e.target.result;
                };
                reader.readAsDataURL(file);

                // Upload image
                const formData = new FormData();
                formData.append('avatar', file);

                try {
                    const response = await fetch(
                        '/NewFolder/faculty/backend/api/upload_avatar.php',
                        {
                            method: 'POST',
                            body: formData
                        }
                    );

                    const data = await response.json();

                    if (data.success) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Avatar updated successfully',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                    } else {
                        throw new Error(data.message || 'Failed to upload avatar');
                    }
                } catch (error) {
                    console.error('[ProfileSettings] Error uploading avatar:', error);
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: error.message || 'Failed to upload avatar',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                }
            });
        }

        if (removeBtn) {
            removeBtn.addEventListener('click', async function () {
                const result = await Swal.fire({
                    title: 'Remove Avatar?',
                    text: 'Are you sure you want to remove your profile picture?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Yes, remove it'
                });

                if (result.isConfirmed) {
                    document.getElementById('profileAvatarImg').src =
                        '/NewFolder/resources/img/default-avatar.png';

                    // TODO: Call API to remove avatar
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Avatar removed successfully',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                }
            });
        }
    }

    /**
     * Setup Toggles
     */
    function setupToggles() {
        document.querySelectorAll('.toggle-input').forEach((toggle) => {
            toggle.addEventListener('change', function () {
                console.log('[ProfileSettings] Toggle changed:', this.id, this.checked);
                // TODO: Save toggle state to backend
            });
        });
    }

    /**
     * Load Profile Data
     */
    async function loadProfileData() {
        console.log('[ProfileSettings] Loading profile data');

        try {
            const response = await fetch('/NewFolder/faculty/backend/api/get_profile.php');
            const data = await response.json();

            if (data.success && data.profile) {
                profileData = data.profile;
                populateForm(profileData);
            }
        } catch (error) {
            console.error('[ProfileSettings] Error loading profile:', error);
        }
    }

    /**
     * Populate Form with Profile Data
     */
    function populateForm(profile) {
        // Personal Info
        if (document.getElementById('firstName'))
            document.getElementById('firstName').value = profile.first_name || '';
        if (document.getElementById('middleName'))
            document.getElementById('middleName').value = profile.middle_name || '';
        if (document.getElementById('lastName'))
            document.getElementById('lastName').value = profile.last_name || '';
        if (document.getElementById('email'))
            document.getElementById('email').value = profile.email || '';
        if (document.getElementById('phone'))
            document.getElementById('phone').value = profile.phone || '';
        if (document.getElementById('birthdate'))
            document.getElementById('birthdate').value = profile.birthdate || '';
        if (document.getElementById('gender'))
            document.getElementById('gender').value = profile.gender || '';
        if (document.getElementById('address'))
            document.getElementById('address').value = profile.address || '';

        // Teaching Info
        if (document.getElementById('department'))
            document.getElementById('department').value = profile.department || '';
        if (document.getElementById('specialization'))
            document.getElementById('specialization').value = profile.specialization || '';
        if (document.getElementById('employmentType'))
            document.getElementById('employmentType').value = profile.employment_type || '';
        if (document.getElementById('officeLocation'))
            document.getElementById('officeLocation').value = profile.office_location || '';
        if (document.getElementById('officeHours'))
            document.getElementById('officeHours').value = profile.office_hours || '';
        if (document.getElementById('bio'))
            document.getElementById('bio').value = profile.bio || '';
        if (document.getElementById('researchInterests'))
            document.getElementById('researchInterests').value = profile.research_interests || '';
    }

    /**
     * Load Courses
     */
    async function loadCourses() {
        console.log('[ProfileSettings] Loading courses');

        const loading = document.getElementById('coursesLoading');
        const content = document.getElementById('coursesContent');
        const empty = document.getElementById('coursesEmpty');
        const tbody = document.getElementById('coursesTableBody');

        if (!tbody) return;

        try {
            const response = await fetch('/NewFolder/faculty/backend/api/my_courses.php');
            const data = await response.json();

            if (loading) loading.style.display = 'none';

            if (data.success && data.items && data.items.length > 0) {
                tbody.innerHTML = '';
                data.items.forEach((course) => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td><strong>${course.course_code || ''}</strong></td>
                        <td>${course.course_name || ''}</td>
                        <td>${course.credits || 0}</td>
                        <td>${course.student_count || 0}</td>
                    `;
                    tbody.appendChild(tr);
                });
                if (content) content.style.display = 'block';
            } else {
                if (empty) empty.style.display = 'block';
            }
        } catch (error) {
            console.error('[ProfileSettings] Error loading courses:', error);
            if (loading) loading.style.display = 'none';
            if (empty) {
                empty.style.display = 'block';
                empty.innerHTML =
                    '<i class="fas fa-exclamation-triangle fa-3x mb-3 text-danger"></i><p>Failed to load courses</p>';
            }
        }
    }

    /**
     * Setup Password Strength Checker
     */
    function setupPasswordStrength() {
        const newPasswordInput = document.getElementById('newPassword');
        if (!newPasswordInput) return;

        newPasswordInput.addEventListener('input', function () {
            const password = this.value;
            checkPasswordStrength(password);
        });
    }

    /**
     * Check Password Strength
     */
    function checkPasswordStrength(password) {
        const strengthBar = document.querySelector('.strength-bar');
        const strengthText = document.querySelector('.strength-text strong');

        if (!strengthBar || !strengthText) return;

        const requirements = {
            length: password.length >= 8,
            uppercase: /[A-Z]/.test(password),
            lowercase: /[a-z]/.test(password),
            number: /[0-9]/.test(password),
            special: /[!@#$%^&*(),.?":{}|<>]/.test(password)
        };

        // Update requirement indicators
        updateRequirement('req-length', requirements.length);
        updateRequirement('req-uppercase', requirements.uppercase);
        updateRequirement('req-lowercase', requirements.lowercase);
        updateRequirement('req-number', requirements.number);
        updateRequirement('req-special', requirements.special);

        // Calculate strength
        const metRequirements = Object.values(requirements).filter(Boolean).length;

        strengthBar.className = 'strength-bar';
        if (metRequirements <= 2) {
            strengthBar.classList.add('weak');
            strengthText.textContent = 'Weak';
        } else if (metRequirements <= 4) {
            strengthBar.classList.add('medium');
            strengthText.textContent = 'Medium';
        } else {
            strengthBar.classList.add('strong');
            strengthText.textContent = 'Strong';
        }
    }

    /**
     * Update Requirement Indicator
     */
    function updateRequirement(id, met) {
        const element = document.getElementById(id);
        if (element) {
            if (met) {
                element.classList.add('valid');
            } else {
                element.classList.remove('valid');
            }
        }
    }

    /**
     * Validate Password
     */
    function validatePassword(password) {
        return (
            password.length >= 8 &&
            /[A-Z]/.test(password) &&
            /[a-z]/.test(password) &&
            /[0-9]/.test(password) &&
            /[!@#$%^&*(),.?":{}|<>]/.test(password)
        );
    }

    /**
     * Toggle Password Visibility
     */
    window.togglePassword = function (inputId) {
        const input = document.getElementById(inputId);
        const button = input.parentElement.querySelector('.input-group-append button');
        const icon = button.querySelector('i');

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    };

    // Initialize on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
