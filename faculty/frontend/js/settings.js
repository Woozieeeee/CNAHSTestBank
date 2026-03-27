/**
 * Faculty Settings JavaScript
 * Handles all settings page functionality
 */

(function () {
    'use strict';

    console.log('[Settings] Initializing...');

    /**
     * Initialize Settings Page
     */
    function init() {
        setupNavigation();
        setupThemeToggle();
        setupFontSize(); // Setup font size handler
        setupGlobalSave(); // Setup the global save button
        setupPasswordStrength();
        loadUserSettings();

        console.log('[Settings] Initialization complete');
    }

    /**
     * Setup Navigation (Tabs and Sidebar)
     */
    function setupNavigation() {
        // Button tabs navigation
        const buttonTabs = document.querySelectorAll('.settings-button-tab');
        buttonTabs.forEach((tab) => {
            tab.addEventListener('click', function (e) {
                e.preventDefault();
                const target = this.getAttribute('data-tab');
                switchTab(target);
            });
        });

        // Sidebar navigation
        const sidebarLinks = document.querySelectorAll('.settings-sidebar-link');
        sidebarLinks.forEach((link) => {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const target = this.getAttribute('data-section');
                switchTab(target);

                // Update active state
                sidebarLinks.forEach((l) => l.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Mobile dropdown
        const mobileSelect = document.getElementById('settings-tab-select');
        if (mobileSelect) {
            mobileSelect.addEventListener('change', function () {
                switchTab(this.value);
            });
        }

        // Handle URL hash
        if (window.location.hash) {
            const target = window.location.hash.substring(1);
            switchTab(target);
        }
    }

    /**
     * Switch between settings tabs
     */
    function switchTab(targetId) {
        // Hide all sections
        const sections = document.querySelectorAll('.settings-card[id]');
        sections.forEach((section) => {
            section.style.display = 'none';
        });

        // Show target section
        const targetSection = document.getElementById(targetId);
        if (targetSection) {
            targetSection.style.display = 'block';

            // Update URL hash
            window.location.hash = targetId;

            // Update button tabs
            const buttonTabs = document.querySelectorAll('.settings-button-tab');
            buttonTabs.forEach((tab) => {
                if (tab.getAttribute('data-tab') === targetId) {
                    tab.classList.add('active');
                } else {
                    tab.classList.remove('active');
                }
            });

            // Update sidebar links
            const sidebarLinks = document.querySelectorAll('.settings-sidebar-link');
            sidebarLinks.forEach((link) => {
                if (link.getAttribute('data-section') === targetId) {
                    link.classList.add('active');
                } else {
                    link.classList.remove('active');
                }
            });

            // Update mobile select
            const mobileSelect = document.getElementById('settings-tab-select');
            if (mobileSelect) {
                mobileSelect.value = targetId;
            }

            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    /**
     * Setup Theme Toggle
     */
    function setupThemeToggle() {
        const themeRadios = document.querySelectorAll('input[name="themeOption"]');
        themeRadios.forEach((radio) => {
            radio.addEventListener('change', function () {
                const theme = this.value;
                applyTheme(theme);
            });
        });

        // Load saved theme
        const savedTheme = localStorage.getItem('theme') || 'light';
        const themeRadio = document.querySelector(
            `input[name="themeOption"][value="${savedTheme}"]`
        );
        if (themeRadio) {
            themeRadio.checked = true;
        }

        // Listen for global theme changes (e.g., from navbar)
        window.addEventListener('theme-changed', (e) => {
            const newTheme = e.detail.theme;
            const radio = document.querySelector(`input[name="themeOption"][value="${newTheme}"]`);
            if (radio) {
                radio.checked = true;
            }
        });
    }

    /**
     * Apply Theme
     */
    function applyTheme(theme) {
        if (theme === 'system') {
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            theme = prefersDark ? 'dark' : 'light';
        }

        document.documentElement.setAttribute('data-bs-theme', theme);
        localStorage.setItem('theme', theme);

        // Dispatch global event for other components (e.g., navbar)
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: theme } }));

        showToast('Theme updated successfully', 'success');
    }

    /**
     * Setup Font Size
     */
    function setupFontSize() {
        const fontSizeSelect = document.getElementById('fontSize');
        if (fontSizeSelect) {
            fontSizeSelect.addEventListener('change', function () {
                const size = this.value;
                applyFontSize(size);
                localStorage.setItem('fontSize', size);
                showToast('Font size updated', 'success');
            });
        }
    }

    /**
     * Apply Font Size
     */
    function applyFontSize(size) {
        document.documentElement.classList.remove(
            'font-small',
            'font-medium',
            'font-large',
            'font-xlarge'
        );
        document.documentElement.classList.add(`font-${size}`);
    }

    /**
     * Setup Global Save Button
     */
    function setupGlobalSave() {
        const saveAllBtn = document.getElementById('saveAllSettings');
        if (!saveAllBtn) return;

        saveAllBtn.addEventListener('click', async function () {
            try {
                // Show loading state
                Swal.fire({
                    title: 'Saving Settings',
                    html: 'Please wait while we update your preferences...',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const results = [];
                const errors = [];

                // 1. Notifications
                try {
                    await updateNotificationSettings(true);
                    results.push('Notifications');
                } catch (e) {
                    console.error('Notification update failed:', e);
                    errors.push(`Notifications: ${e.message}`);
                }

                // 2. Display & Interface
                try {
                    await updateDisplaySettings(true);
                    results.push('Display');
                } catch (e) {
                    console.error('Display update failed:', e);
                    errors.push(`Display: ${e.message}`);
                }

                // 3. Availability & Privacy
                try {
                    await updateAvailabilitySettings(true);
                    results.push('Availability');
                } catch (e) {
                    console.error('Availability update failed:', e);
                    errors.push(`Availability: ${e.message}`);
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
                        title: 'All settings saved successfully!',
                        timer: 1500,
                        showConfirmButton: false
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
     * Update Notification Settings
     */
    async function updateNotificationSettings(silent = false) {
        console.log('[Settings] Collecting notification settings...');
        const settings = {
            emailNewSubmissions: document.getElementById('emailNewSubmissions')?.checked,
            emailTestReminders: document.getElementById('emailTestReminders')?.checked,
            emailViolations: document.getElementById('emailViolations')?.checked,
            emailSystem: document.getElementById('emailSystem')?.checked,
            appStudentActivity: document.getElementById('appStudentActivity')?.checked,
            appExamCompletion: document.getElementById('appExamCompletion')?.checked,
            appQuestionBank: document.getElementById('appQuestionBank')?.checked
        };

        const response = await fetch('/NewFolder/faculty/backend/api/update_settings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                setting_type: 'notifications',
                settings: settings
            })
        });

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || 'Failed to save notification settings');
        }

        if (!silent) {
            showToast('Notification settings updated successfully', 'success');
        }

        return data;
    }

    /**
     * Update Display Settings (Appearance + Accessibility)
     */
    async function updateDisplaySettings(silent = false) {
        // 1. Appearance (Theme)
        const appearanceSettings = {
            theme: document.querySelector('input[name="themeOption"]:checked')?.value
        };

        const appearanceResponse = await fetch(
            '/NewFolder/faculty/backend/api/update_settings.php',
            {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    setting_type: 'appearance',
                    settings: appearanceSettings
                })
            }
        );

        const appearanceData = await appearanceResponse.json();
        if (!appearanceData.success) {
            throw new Error(appearanceData.message || 'Failed to save appearance settings');
        }

        // 2. Accessibility (Font Size, High Contrast)
        const accessibilitySettings = {
            fontSize: document.getElementById('fontSize')?.value,
            highContrast: document.getElementById('highContrast')?.checked
        };

        const accessibilityResponse = await fetch(
            '/NewFolder/faculty/backend/api/update_settings.php',
            {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    setting_type: 'accessibility',
                    settings: accessibilitySettings
                })
            }
        );

        const accessibilityData = await accessibilityResponse.json();
        if (!accessibilityData.success) {
            throw new Error(accessibilityData.message || 'Failed to save accessibility settings');
        }

        if (!silent) {
            showToast('Display settings updated successfully', 'success');
        }

        return { appearance: appearanceData, accessibility: accessibilityData };
    }

    /**
     * Update Availability & Privacy Settings
     */
    async function updateAvailabilitySettings(silent = false) {
        const settings = {
            profileVisibleToStudents: document.getElementById('profileVisibleToStudents')?.checked,
            showEmail: document.getElementById('showEmail')?.checked,
            showOfficeHours: document.getElementById('showOfficeHours')?.checked
        };

        const response = await fetch('/NewFolder/faculty/backend/api/update_settings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                setting_type: 'privacy',
                settings: settings
            })
        });

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || 'Failed to save availability settings');
        }

        if (!silent) {
            showToast('Availability settings updated successfully', 'success');
        }

        return data;
    }

    /**
     * Setup Password Strength Indicator
     */
    function setupPasswordStrength() {
        const newPasswordInput = document.getElementById('newPassword');
        if (newPasswordInput) {
            newPasswordInput.addEventListener('input', function () {
                const strength = calculatePasswordStrength(this.value);
                updatePasswordStrengthUI(strength);
            });
        }
    }

    /**
     * Calculate Password Strength
     */
    function calculatePasswordStrength(password) {
        let strength = 0;

        if (password.length >= 8) strength++;
        if (password.length >= 12) strength++;
        if (/[a-z]/.test(password)) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^a-zA-Z0-9]/.test(password)) strength++;

        return strength;
    }

    /**
     * Update Password Strength UI
     */
    function updatePasswordStrengthUI(strength) {
        // This can be enhanced with a visual indicator
        console.log('Password strength:', strength);
    }

    /**
     * Load User Settings
     */
    async function loadUserSettings() {
        try {
            console.log('[Settings] Loading user settings...');

            const response = await fetch('/NewFolder/faculty/backend/api/get_settings.php');
            const data = await response.json();

            if (data.success && data.settings) {
                // Apply notification settings
                const notif = data.settings.notifications;
                if (notif.emailNewSubmissions !== undefined)
                    document.getElementById('emailNewSubmissions').checked =
                        notif.emailNewSubmissions;
                if (notif.emailTestReminders !== undefined)
                    document.getElementById('emailTestReminders').checked =
                        notif.emailTestReminders;
                if (notif.emailViolations !== undefined)
                    document.getElementById('emailViolations').checked = notif.emailViolations;
                if (notif.emailSystem !== undefined)
                    document.getElementById('emailSystem').checked = notif.emailSystem;
                if (notif.appStudentActivity !== undefined)
                    document.getElementById('appStudentActivity').checked =
                        notif.appStudentActivity;
                if (notif.appExamCompletion !== undefined)
                    document.getElementById('appExamCompletion').checked = notif.appExamCompletion;
                if (notif.appQuestionBank !== undefined)
                    document.getElementById('appQuestionBank').checked = notif.appQuestionBank;

                // Apply appearance settings
                const appear = data.settings.appearance;
                if (appear.theme) {
                    const themeRadio = document.querySelector(
                        `input[name="themeOption"][value="${appear.theme}"]`
                    );
                    if (themeRadio) themeRadio.checked = true;
                    // Sync with localStorage and apply
                    localStorage.setItem('theme', appear.theme);
                    document.documentElement.setAttribute('data-bs-theme', appear.theme);
                }

                // Apply accessibility settings
                const access = data.settings.accessibility;
                if (access.fontSize) {
                    document.getElementById('fontSize').value = access.fontSize;
                    applyFontSize(access.fontSize);
                    // Sync with localStorage
                    localStorage.setItem('fontSize', access.fontSize);
                }
                if (access.highContrast !== undefined)
                    document.getElementById('highContrast').checked = access.highContrast;

                // Apply privacy settings
                const privacy = data.settings.privacy;
                if (privacy.profileVisibleToStudents !== undefined)
                    document.getElementById('profileVisibleToStudents').checked =
                        privacy.profileVisibleToStudents;
                if (privacy.showEmail !== undefined)
                    document.getElementById('showEmail').checked = privacy.showEmail;
                if (privacy.showOfficeHours !== undefined)
                    document.getElementById('showOfficeHours').checked = privacy.showOfficeHours;

                console.log('[Settings] User settings loaded successfully');
            }
        } catch (error) {
            console.error('Error loading settings:', error);
        }
    }

    /**
     * Show Loading Toast
     */
    function showLoading(message) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: message,
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        }
    }

    /**
     * Show Toast Notification
     */
    function showToast(message, type = 'success') {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type,
                title: message,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        }
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
