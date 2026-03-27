/**
 * Student Settings JavaScript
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
        setupFormHandlers();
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

        showToast('Theme updated successfully', 'success');
    }

    /**
     * Setup Form Handlers
     */
    function setupFormHandlers() {
        console.log('[Settings] Setting up form handlers...');

        // Notification Settings Save
        const saveNotificationBtn = document.getElementById('saveNotificationSettings');
        if (saveNotificationBtn) {
            saveNotificationBtn.addEventListener('click', saveNotificationSettings);
        }

        // Appearance Settings Save
        const saveAppearanceBtn = document.getElementById('saveAppearanceSettings');
        if (saveAppearanceBtn) {
            saveAppearanceBtn.addEventListener('click', saveAppearanceSettings);
        }

        // Accessibility Settings Save
        const saveAccessibilityBtn = document.getElementById('saveAccessibilitySettings');
        if (saveAccessibilityBtn) {
            saveAccessibilityBtn.addEventListener('click', saveAccessibilitySettings);
        }

        // Privacy Settings Save
        const savePrivacyBtn = document.getElementById('savePrivacySettings');
        if (savePrivacyBtn) {
            savePrivacyBtn.addEventListener('click', savePrivacySettings);
        }

        // Save All Settings
        const saveAllBtn = document.getElementById('saveAllSettings');
        if (saveAllBtn) {
            saveAllBtn.addEventListener('click', saveAllSettings);
        }
    }

    /**
     * Save Notification Settings
     */
    async function saveNotificationSettings() {
        try {
            showLoading('Saving notification preferences...');

            const settings = {
                emailNewAssignments: document.getElementById('emailNewAssignments')?.checked,
                emailDueDates: document.getElementById('emailDueDates')?.checked,
                emailGrades: document.getElementById('emailGrades')?.checked,
                emailSystem: document.getElementById('emailSystem')?.checked,
                appAnnouncements: document.getElementById('appAnnouncements')?.checked
            };

            await saveSettings(settings);
            showToast('Notification settings updated successfully', 'success');
        } catch (error) {
            console.error('Error saving notification settings:', error);
            showToast('Failed to save notification settings', 'error');
        }
    }

    /**
     * Save Appearance Settings
     */
    async function saveAppearanceSettings() {
        try {
            showLoading('Saving appearance settings...');

            const settings = {
                theme: document.querySelector('input[name="themeOption"]:checked')?.value,
                compactMode: document.getElementById('compactMode')?.checked,
                sidebarPosition: document.querySelector('input[name="sidebarPosition"]:checked')
                    ?.value
            };

            await saveSettings(settings);
            showToast('Appearance settings updated successfully', 'success');

            // Hard refresh after short delay
            setTimeout(() => {
                window.location.reload();
            }, 800);
        } catch (error) {
            console.error('Error saving appearance settings:', error);
            showToast('Failed to save appearance settings', 'error');
        }
    }

    /**
     * Save Accessibility Settings
     */
    async function saveAccessibilitySettings() {
        try {
            showLoading('Saving accessibility settings...');

            const settings = {
                fontSize: document.getElementById('fontSize')?.value,
                highContrast: document.getElementById('highContrast')?.checked,
                reducedMotion: document.getElementById('reducedMotion')?.checked,
                screenReader: document.getElementById('screenReader')?.checked
            };

            await saveSettings(settings);
            showToast('Accessibility settings updated successfully', 'success');
        } catch (error) {
            console.error('Error saving accessibility settings:', error);
            showToast('Failed to save accessibility settings', 'error');
        }
    }

    /**
     * Save Privacy Settings
     */
    async function savePrivacySettings() {
        try {
            showLoading('Saving privacy settings...');

            const settings = {
                profileVisibility: document.getElementById('profileVisibility')?.value,
                showActivity: document.getElementById('showActivity')?.checked,
                loginAlerts: document.getElementById('loginAlerts')?.checked
            };

            await saveSettings(settings);
            showToast('Privacy settings updated successfully', 'success');
        } catch (error) {
            console.error('Error saving privacy settings:', error);
            showToast('Failed to save privacy settings', 'error');
        }
    }

    /**
     * Save All Settings
     */
    async function saveAllSettings() {
        try {
            showLoading('Saving all settings...');

            // Collect all settings from all tabs
            const settings = {
                // Notifications
                emailNewAssignments: document.getElementById('emailNewAssignments')?.checked,
                emailDueDates: document.getElementById('emailDueDates')?.checked,
                emailGrades: document.getElementById('emailGrades')?.checked,
                emailSystem: document.getElementById('emailSystem')?.checked,
                appAnnouncements: document.getElementById('appAnnouncements')?.checked,

                // Appearance
                theme: document.querySelector('input[name="themeOption"]:checked')?.value,
                compactMode: document.getElementById('compactMode')?.checked,
                sidebarPosition: document.querySelector('input[name="sidebarPosition"]:checked')
                    ?.value,

                // Accessibility
                fontSize: document.getElementById('fontSize')?.value,
                highContrast: document.getElementById('highContrast')?.checked,
                reducedMotion: document.getElementById('reducedMotion')?.checked,
                screenReader: document.getElementById('screenReader')?.checked,

                // Privacy
                profileVisibility: document.getElementById('profileVisibility')?.value,
                showActivity: document.getElementById('showActivity')?.checked,
                loginAlerts: document.getElementById('loginAlerts')?.checked
            };

            await saveSettings(settings);
            showToast('All settings saved successfully', 'success');
        } catch (error) {
            console.error('Error saving all settings:', error);
            showToast('Failed to save settings', 'error');
        }
    }

    /**
     * Helper to save settings to backend
     */
    async function saveSettings(settings) {
        const response = await fetch('../backend/api/settings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                action: 'save',
                settings: settings
            })
        });

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || 'Failed to save settings');
        }

        return data;
    }

    /**
     * Load User Settings
     */
    async function loadUserSettings() {
        try {
            console.log('[Settings] Loading user settings...');

            const response = await fetch('/NewFolder/student/backend/api/settings.php?action=get', {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await response.json();

            if (data.success && data.settings) {
                const s = data.settings;

                // Notifications
                setCheckbox('emailNewAssignments', s.notif_exam_email);
                setCheckbox('emailDueDates', s.notif_grade_email);
                setCheckbox('emailGrades', s.notif_grade_email);
                setCheckbox('emailSystem', s.notif_announcement_email);
                setCheckbox('appAnnouncements', s.notif_desktop);

                // Appearance
                if (s.theme) {
                    const themeRadio = document.querySelector(
                        `input[name="themeOption"][value="${s.theme}"]`
                    );
                    if (themeRadio) themeRadio.checked = true;
                }
                setCheckbox('compactMode', s.compact_mode);
                if (s.sidebar_position) {
                    const sbRadio = document.querySelector(
                        `input[name="sidebarPosition"][value="${s.sidebar_position}"]`
                    );
                    if (sbRadio) sbRadio.checked = true;
                }

                // Accessibility
                setValue('fontSize', s.font_size);
                setCheckbox('highContrast', s.high_contrast);
                setCheckbox('reducedMotion', s.reduced_motion);
                setCheckbox('screenReader', s.screen_reader);

                // Privacy
                setValue('profileVisibility', s.profile_visibility);
                setCheckbox('showActivity', s.show_activity);
                setCheckbox('loginAlerts', s.login_alerts);
            }
        } catch (error) {
            console.error('Error loading settings:', error);
        }
    }

    function setCheckbox(id, value) {
        const el = document.getElementById(id);
        if (el) el.checked = value == 1 || value === true;
    }

    function setValue(id, value) {
        const el = document.getElementById(id);
        if (el && value !== null) el.value = value;
    }

    /**
     * Toast Notification
     */
    function showToast(message, type = 'info') {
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

    /**
     * Loading Indicator
     */
    function showLoading(message) {
        // Optional: Implement loading state
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', init);
})();
