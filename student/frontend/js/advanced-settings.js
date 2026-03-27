/**
 * Advanced Settings & Preferences JavaScript
 * Handles all settings interactions and API calls
 */

(function () {
    'use strict';

    // Configuration
    const CONFIG = {
        apiEndpoint: '/NewFolder/student/backend/api/settings.php',
        autoSaveDelay: 1000,
        animationDuration: 300
    };

    // State
    let settings = {};
    let hasUnsavedChanges = false;
    let autoSaveTimeout = null;

    /**
     * Initialize settings page
     */
    function init() {
        console.log('[AdvancedSettings] Initializing...');

        // Load current settings
        loadSettings();

        // Setup navigation
        setupNavigation();

        // Setup theme selector
        setupThemeSelector();

        // Setup form handlers
        setupFormHandlers();

        // Setup password strength meter
        setupPasswordStrength();

        // Setup quiet hours toggle
        setupQuietHours();

        // Setup save/reset buttons
        setupActionButtons();

        // Setup keyboard shortcuts
        setupKeyboardShortcuts();

        // Warn before leaving with unsaved changes
        setupBeforeUnload();

        console.log('[AdvancedSettings] Initialized successfully');
    }

    /**
     * Load current settings from API
     */
    async function loadSettings() {
        try {
            const response = await fetch(CONFIG.apiEndpoint + '?action=get', {
                method: 'GET',
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                settings = data.settings;
                applySettings(settings);
                console.log('[AdvancedSettings] Settings loaded:', settings);
            } else {
                throw new Error(data.message || 'Failed to load settings');
            }
        } catch (error) {
            console.error('[AdvancedSettings] Error loading settings:', error);
            showNotification('Failed to load settings', 'error');
        }
    }

    /**
     * Apply settings to UI
     */
    function applySettings(settings) {
        // Theme
        if (settings.theme) {
            document.querySelectorAll('.theme-option').forEach((option) => {
                option.classList.toggle('active', option.dataset.theme === settings.theme);
            });
        }

        // Font size
        if (settings.fontSize) {
            const fontSizeSelect = document.getElementById('fontSize');
            if (fontSizeSelect) fontSizeSelect.value = settings.fontSize;
        }

        // Toggles
        const toggles = {
            compactMode: settings.compactMode,
            'notif-exam-email': settings.notifExamEmail,
            'notif-grade-email': settings.notifGradeEmail,
            'notif-announcement-email': settings.notifAnnouncementEmail,
            'notif-violation-email': settings.notifViolationEmail,
            'notif-desktop': settings.notifDesktop,
            'notif-sound': settings.notifSound,
            quietHours: settings.quietHours,
            showActivity: settings.showActivity,
            showProgress: settings.showProgress,
            indexing: settings.indexing,
            loginAlerts: settings.loginAlerts,
            unusualActivity: settings.unusualActivity,
            highContrast: settings.highContrast,
            reducedMotion: settings.reducedMotion,
            focusIndicator: settings.focusIndicator,
            screenReader: settings.screenReader,
            skipLinks: settings.skipLinks,
            enableShortcuts: settings.enableShortcuts,
            autoDownload: settings.autoDownload,
            wifiOnly: settings.wifiOnly
        };

        Object.keys(toggles).forEach((id) => {
            const toggle = document.getElementById(id);
            if (toggle) toggle.checked = toggles[id] || false;
        });

        // Privacy radio buttons
        if (settings.profileVisibility) {
            const radio = document.getElementById(`privacy-${settings.profileVisibility}`);
            if (radio) radio.checked = true;
        }

        // Other selects
        const selects = {
            sidebarPosition: settings.sidebarPosition,
            language: settings.language,
            timezone: settings.timezone,
            dateFormat: settings.dateFormat,
            timeFormat: settings.timeFormat
        };

        Object.keys(selects).forEach((id) => {
            const select = document.getElementById(id);
            if (select && selects[id]) select.value = selects[id];
        });
    }

    /**
     * Setup navigation between sections
     */
    function setupNavigation() {
        const navItems = document.querySelectorAll('.settings-nav-item');
        const sections = document.querySelectorAll('.settings-section');

        navItems.forEach((item) => {
            item.addEventListener('click', (e) => {
                e.preventDefault();

                const sectionId = item.dataset.section;

                // Update active nav item
                navItems.forEach((nav) => nav.classList.remove('active'));
                item.classList.add('active');

                // Show selected section
                sections.forEach((section) => {
                    section.classList.toggle('active', section.id === sectionId);
                });

                // Update URL hash
                window.location.hash = sectionId;

                // Scroll to top of content
                document.querySelector('.settings-content').scrollTop = 0;
            });
        });

        // Handle initial hash
        if (window.location.hash) {
            const hash = window.location.hash.substring(1);
            const navItem = document.querySelector(`.settings-nav-item[data-section="${hash}"]`);
            if (navItem) navItem.click();
        }
    }

    /**
     * Setup theme selector
     */
    function setupThemeSelector() {
        const themeOptions = document.querySelectorAll('.theme-option');

        themeOptions.forEach((option) => {
            option.addEventListener('click', () => {
                const theme = option.dataset.theme;

                // Update active state
                themeOptions.forEach((opt) => opt.classList.remove('active'));
                option.classList.add('active');

                // Apply theme
                applyTheme(theme);

                // Mark as changed
                markAsChanged();
            });
        });
    }

    /**
     * Apply theme
     */
    function applyTheme(theme) {
        if (theme === 'auto') {
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.setAttribute('data-bs-theme', prefersDark ? 'dark' : 'light');
        } else {
            document.documentElement.setAttribute('data-bs-theme', theme);
        }

        localStorage.setItem('theme', theme);
        settings.theme = theme;
    }

    /**
     * Setup form handlers
     */
    function setupFormHandlers() {
        // All toggles
        const toggles = document.querySelectorAll('.toggle-input');
        toggles.forEach((toggle) => {
            toggle.addEventListener('change', () => {
                markAsChanged();
                autoSave();
            });
        });

        // All selects
        const selects = document.querySelectorAll('.form-select');
        selects.forEach((select) => {
            select.addEventListener('change', () => {
                markAsChanged();
                autoSave();
            });
        });

        // Privacy radio buttons
        const privacyRadios = document.querySelectorAll('input[name="profileVisibility"]');
        privacyRadios.forEach((radio) => {
            radio.addEventListener('change', () => {
                markAsChanged();
                autoSave();
            });
        });

        // Password change form
        const passwordForm = document.getElementById('passwordChangeForm');
        if (passwordForm) {
            passwordForm.addEventListener('submit', handlePasswordChange);
        }
    }

    /**
     * Setup password strength meter
     */
    function setupPasswordStrength() {
        const newPasswordInput = document.getElementById('newPassword');
        if (!newPasswordInput) return;

        newPasswordInput.addEventListener('input', () => {
            const password = newPasswordInput.value;
            const strength = calculatePasswordStrength(password);

            // Update strength bar
            const strengthBar = document.querySelector('.strength-bar');
            if (strengthBar) {
                strengthBar.className = 'strength-bar';
                if (strength.score > 0) {
                    strengthBar.classList.add(strength.level);
                }
            }

            // Update strength text
            const strengthText = document.querySelector('.strength-text strong');
            if (strengthText) {
                strengthText.textContent = strength.label;
            }

            // Update requirements
            updatePasswordRequirements(password);
        });
    }

    /**
     * Calculate password strength
     */
    function calculatePasswordStrength(password) {
        let score = 0;

        if (password.length >= 8) score++;
        if (password.length >= 12) score++;
        if (/[a-z]/.test(password)) score++;
        if (/[A-Z]/.test(password)) score++;
        if (/[0-9]/.test(password)) score++;
        if (/[^a-zA-Z0-9]/.test(password)) score++;

        if (score <= 2) return { score, level: 'weak', label: 'Weak' };
        if (score <= 4) return { score, level: 'medium', label: 'Medium' };
        return { score, level: 'strong', label: 'Strong' };
    }

    /**
     * Update password requirements
     */
    function updatePasswordRequirements(password) {
        const requirements = {
            'req-length': password.length >= 8,
            'req-uppercase': /[A-Z]/.test(password),
            'req-lowercase': /[a-z]/.test(password),
            'req-number': /[0-9]/.test(password),
            'req-special': /[^a-zA-Z0-9]/.test(password)
        };

        Object.keys(requirements).forEach((id) => {
            const element = document.getElementById(id);
            if (element) {
                element.classList.toggle('valid', requirements[id]);
            }
        });
    }

    /**
     * Handle password change
     */
    async function handlePasswordChange(e) {
        e.preventDefault();

        const currentPassword = document.getElementById('currentPassword').value;
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;

        // Validate
        if (newPassword !== confirmPassword) {
            showNotification('Passwords do not match', 'error');
            return;
        }

        if (calculatePasswordStrength(newPassword).score < 3) {
            showNotification('Password is too weak', 'error');
            return;
        }

        try {
            const response = await fetch(CONFIG.apiEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    action: 'change_password',
                    currentPassword,
                    newPassword
                })
            });

            const data = await response.json();

            if (data.success) {
                showNotification('Password changed successfully', 'success');
                e.target.reset();
            } else {
                throw new Error(data.message || 'Failed to change password');
            }
        } catch (error) {
            console.error('[AdvancedSettings] Password change error:', error);
            showNotification(error.message, 'error');
        }
    }

    /**
     * Setup quiet hours toggle
     */
    function setupQuietHours() {
        const quietHoursToggle = document.getElementById('quietHours');
        const quietHoursConfig = document.querySelector('.quiet-hours-config');

        if (quietHoursToggle && quietHoursConfig) {
            quietHoursToggle.addEventListener('change', () => {
                quietHoursConfig.style.display = quietHoursToggle.checked ? 'block' : 'none';
            });
        }
    }

    /**
     * Setup action buttons
     */
    function setupActionButtons() {
        // Save all button
        const saveAllBtn = document.getElementById('saveAllBtn');
        if (saveAllBtn) {
            saveAllBtn.addEventListener('click', saveAllSettings);
        }

        // Reset all button
        const resetAllBtn = document.getElementById('resetAllBtn');
        if (resetAllBtn) {
            resetAllBtn.addEventListener('click', resetAllSettings);
        }

        // Clear cache button
        const clearCacheBtn = document.getElementById('clearCacheBtn');
        if (clearCacheBtn) {
            clearCacheBtn.addEventListener('click', clearCache);
        }

        // Clear browsing data button
        const clearBrowsingDataBtn = document.getElementById('clearBrowsingDataBtn');
        if (clearBrowsingDataBtn) {
            clearBrowsingDataBtn.addEventListener('click', clearBrowsingData);
        }

        // Sign out all button
        const signOutAllBtn = document.getElementById('signOutAllBtn');
        if (signOutAllBtn) {
            signOutAllBtn.addEventListener('click', signOutAllSessions);
        }

        // Delete account button
        const deleteAccountBtn = document.getElementById('deleteAccountBtn');
        if (deleteAccountBtn) {
            deleteAccountBtn.addEventListener('click', deleteAccount);
        }

        // Enable 2FA button
        const enable2FABtn = document.getElementById('enable2FABtn');
        if (enable2FABtn) {
            enable2FABtn.addEventListener('click', enable2FA);
        }
    }

    /**
     * Save all settings
     */
    async function saveAllSettings() {
        const btn = document.getElementById('saveAllBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        btn.disabled = true;

        try {
            const settingsData = collectAllSettings();

            const response = await fetch(CONFIG.apiEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    action: 'save',
                    settings: settingsData
                })
            });

            const data = await response.json();

            if (data.success) {
                showNotification('All settings saved successfully', 'success');
                hasUnsavedChanges = false;
            } else {
                throw new Error(data.message || 'Failed to save settings');
            }
        } catch (error) {
            console.error('[AdvancedSettings] Save error:', error);
            showNotification(error.message, 'error');
        } finally {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    }

    /**
     * Collect all settings from form
     */
    function collectAllSettings() {
        const data = {};

        // Theme
        const activeTheme = document.querySelector('.theme-option.active');
        if (activeTheme) data.theme = activeTheme.dataset.theme;

        // All toggles
        document.querySelectorAll('.toggle-input').forEach((toggle) => {
            data[toggle.id] = toggle.checked;
        });

        // All selects
        document.querySelectorAll('.form-select').forEach((select) => {
            data[select.id] = select.value;
        });

        // Privacy
        const privacyRadio = document.querySelector('input[name="profileVisibility"]:checked');
        if (privacyRadio) data.profileVisibility = privacyRadio.value;

        return data;
    }

    /**
     * Auto-save settings
     */
    function autoSave() {
        if (autoSaveTimeout) {
            clearTimeout(autoSaveTimeout);
        }

        autoSaveTimeout = setTimeout(() => {
            saveAllSettings();
        }, CONFIG.autoSaveDelay);
    }

    /**
     * Reset all settings
     */
    async function resetAllSettings() {
        if (typeof Swal !== 'undefined') {
            const result = await Swal.fire({
                title: 'Reset all settings?',
                text: 'This will restore all settings to default. This cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, reset all'
            });
            if (!result.isConfirmed) return;
        } else {
            console.error('SweetAlert2 is not loaded.');
            return;
        }

        try {
            const response = await fetch(CONFIG.apiEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    action: 'reset'
                })
            });

            const data = await response.json();

            if (data.success) {
                showNotification('Settings reset successfully', 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                throw new Error(data.message || 'Failed to reset settings');
            }
        } catch (error) {
            console.error('[AdvancedSettings] Reset error:', error);
            showNotification(error.message, 'error');
        }
    }

    /**
     * Clear cache
     */
    async function clearCache() {
        if (typeof Swal !== 'undefined') {
            const result = await Swal.fire({
                title: 'Clear cache?',
                text: 'This will improve performance but may slow down initial page loads.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, clear cache'
            });
            if (!result.isConfirmed) return;
        } else {
            console.error('SweetAlert2 is not loaded.');
            return;
        }

        try {
            // Clear browser cache
            if ('caches' in window) {
                const cacheNames = await caches.keys();
                await Promise.all(cacheNames.map((name) => caches.delete(name)));
            }

            showNotification('Cache cleared successfully', 'success');
        } catch (error) {
            console.error('[AdvancedSettings] Clear cache error:', error);
            showNotification('Failed to clear cache', 'error');
        }
    }

    /**
     * Clear browsing data
     */
    async function clearBrowsingData() {
        if (typeof Swal !== 'undefined') {
            const result = await Swal.fire({
                title: 'Clear browsing data?',
                text: 'You will be signed out.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, clear data'
            });
            if (!result.isConfirmed) return;
        } else {
            console.error('SweetAlert2 is not loaded.');
            return;
        }

        // Clear local storage
        localStorage.clear();

        // Clear session storage
        sessionStorage.clear();

        // Redirect to logout
        window.location.href = '/NewFolder/logout.php';
    }

    /**
     * Sign out all sessions
     */
    async function signOutAllSessions() {
        if (typeof Swal !== 'undefined') {
            const result = await Swal.fire({
                title: 'Sign out all sessions?',
                text: 'Sign out from all other devices? You will remain signed in on this device.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, sign out all'
            });
            if (!result.isConfirmed) return;
        } else {
            console.error('SweetAlert2 is not loaded.');
            return;
        }

        try {
            const response = await fetch(CONFIG.apiEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    action: 'signout_all'
                })
            });

            const data = await response.json();

            if (data.success) {
                showNotification('Signed out from all other sessions', 'success');
            } else {
                throw new Error(data.message || 'Failed to sign out');
            }
        } catch (error) {
            console.error('[AdvancedSettings] Sign out error:', error);
            showNotification(error.message, 'error');
        }
    }

    /**
     * Delete account
     */
    async function deleteAccount() {
        if (typeof Swal !== 'undefined') {
            const result = await Swal.fire({
                title: 'Delete account?',
                text: 'Are you absolutely sure? This action CANNOT be undone and all your data will be permanently deleted.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, I understand'
            });
            if (!result.isConfirmed) return;

            const finalResult = await Swal.fire({
                title: 'Final Confirmation',
                text: 'Type "DELETE" to confirm account deletion:',
                input: 'text',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Delete Account',
                preConfirm: (value) => {
                    if (value !== 'DELETE') {
                        Swal.showValidationMessage('You must type "DELETE" to confirm');
                    }
                    return value === 'DELETE';
                }
            });
            if (!finalResult.isConfirmed) return;
        } else {
            console.error('SweetAlert2 is not loaded.');
            return;
        }

        // TODO: Implement account deletion API
        showNotification('Account deletion feature coming soon', 'info');
    }

    /**
     * Enable 2FA
     */
    function enable2FA() {
        // TODO: Implement 2FA setup flow
        showNotification('Two-factor authentication setup coming soon', 'info');
    }

    /**
     * Setup keyboard shortcuts
     */
    function setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + S to save
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                saveAllSettings();
            }

            // Escape to close modals
            if (e.key === 'Escape') {
                // Close any open modals
            }
        });
    }

    /**
     * Mark as changed
     */
    function markAsChanged() {
        hasUnsavedChanges = true;
    }

    /**
     * Setup before unload warning
     */
    function setupBeforeUnload() {
        window.addEventListener('beforeunload', (e) => {
            if (hasUnsavedChanges) {
                e.preventDefault();
                e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
                return e.returnValue;
            }
        });
    }

    /**
     * Show notification
     */
    function showNotification(message, type = 'info') {
        // Use SweetAlert2 if available
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: type === 'error' ? 'error' : type === 'success' ? 'success' : 'info',
                title: type === 'error' ? 'Error' : type === 'success' ? 'Success' : 'Info',
                text: message,
                showConfirmButton: false,
                timer: 3000,
                toast: true,
                position: 'top-end'
            });
        }
    }

    /**
     * Toggle password visibility
     */
    window.togglePasswordVisibility = function (inputId) {
        const input = document.getElementById(inputId);
        const button = input.nextElementSibling.querySelector('i');

        if (input.type === 'password') {
            input.type = 'text';
            button.classList.remove('fa-eye');
            button.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            button.classList.remove('fa-eye-slash');
            button.classList.add('fa-eye');
        }
    };

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
