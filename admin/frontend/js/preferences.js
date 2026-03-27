/**
 * Preferences Page Scripts
 */

document.addEventListener('DOMContentLoaded', function () {
    // Tab Switching Logic
    const tabLinks = document.querySelectorAll('.settings-nav-link');
    const tabButtons = document.querySelectorAll('.settings-button-tab');
    const mobileSelect = document.getElementById('settings-tab-select');
    const sections = document.querySelectorAll('.settings-tab-content');

    function switchTab(sectionId) {
        // Update Sidebar Links
        tabLinks.forEach((link) => {
            if (link.getAttribute('data-section') === sectionId) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });

        // Update Mobile Buttons
        tabButtons.forEach((btn) => {
            if (btn.getAttribute('data-tab') === sectionId) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });

        // Update Mobile Select
        if (mobileSelect) {
            mobileSelect.value = sectionId;
        }

        // Show/Hide Sections
        sections.forEach((section) => {
            if (section.id === sectionId) {
                section.style.display = 'block';
                section.classList.add('fade-in');
            } else {
                section.style.display = 'none';
                section.classList.remove('fade-in');
            }
        });

        // Update URL hash without scrolling
        history.replaceState(null, null, '#' + sectionId);
    }

    // Event Listeners for Sidebar Links
    tabLinks.forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const sectionId = link.getAttribute('data-section');
            switchTab(sectionId);
        });
    });

    // Event Listeners for Mobile Buttons
    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const sectionId = btn.getAttribute('data-tab');
            switchTab(sectionId);
        });
    });

    // Event Listener for Mobile Select
    if (mobileSelect) {
        mobileSelect.addEventListener('change', (e) => {
            switchTab(e.target.value);
        });
    }

    // Check URL hash on load
    const hash = window.location.hash.substring(1);
    if (hash && document.getElementById(hash)) {
        switchTab(hash);
    }

    // Theme Preview Logic
    const themeInputs = document.querySelectorAll('input[name="theme_preference"]');

    // Function to handle theme updates
    function updateTheme(theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);
        localStorage.setItem('theme', theme);
        // Dispatch event for other components (like navbar)
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: theme } }));
    }

    themeInputs.forEach((input) => {
        input.addEventListener('change', function () {
            updateTheme(this.value);
        });
    });

    // Font Size Logic - Isolated in try-catch for robustness
    try {
        const fontSizeSelect = document.getElementById('fontSize');
        const sizeMap = {
            small: '14px',
            medium: '16px',
            large: '18px',
            xlarge: '20px'
        };

        function applyFontSize(size) {
            console.log('Applying font size:', size);

            // Remove old classes from both html and body
            const classesToRemove = ['font-small', 'font-medium', 'font-large', 'font-xlarge'];
            document.documentElement.classList.remove(...classesToRemove);
            document.body.classList.remove(...classesToRemove);

            // Add new class to both
            document.documentElement.classList.add(`font-${size}`);
            document.body.classList.add(`font-${size}`);

            // Direct style injection as fallback/enforcer
            if (sizeMap[size]) {
                document.documentElement.style.fontSize = sizeMap[size];
            }
        }

        if (fontSizeSelect) {
            // Set initial value from localStorage
            const savedFontSize = localStorage.getItem('fontSize') || 'medium';
            fontSizeSelect.value = savedFontSize;
            applyFontSize(savedFontSize);

            fontSizeSelect.addEventListener('change', function () {
                const size = this.value;
                applyFontSize(size);
                localStorage.setItem('fontSize', size);

                // Show toast notification
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    didOpen: (toast) => {
                        toast.addEventListener('mouseenter', Swal.stopTimer);
                        toast.addEventListener('mouseleave', Swal.resumeTimer);
                    }
                });

                Toast.fire({
                    icon: 'success',
                    title: 'Font size updated'
                });
            });
        }
    } catch (e) {
        console.error('Error in font size logic:', e);
    }

    // Listen for theme changes from other components (like navbar)
    window.addEventListener('theme-changed', function (e) {
        const theme = e.detail.theme;
        const input = document.querySelector(`input[name="theme_preference"][value="${theme}"]`);
        if (input && !input.checked) {
            input.checked = true;
        }
    });

    // High Contrast Logic
    const highContrastToggle = document.getElementById('highContrast');
    if (highContrastToggle) {
        highContrastToggle.addEventListener('change', function() {
            if (this.checked) {
                document.body.classList.add('high-contrast');
                localStorage.setItem('highContrast', 'true');
            } else {
                document.body.classList.remove('high-contrast');
                localStorage.removeItem('highContrast');
            }
        });
    }

    // Save All Settings Button
    const saveAllBtn = document.getElementById('saveAllSettings');
    if (saveAllBtn) {
        saveAllBtn.addEventListener('click', function () {
            // Collect data
            const formData = new FormData();
            formData.append('action', 'update_profile');
            // Use global CSRF_TOKEN if available, otherwise try to find it in DOM
            const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : document.querySelector('input[name="csrf_token"]')?.value;
            if (csrfToken) {
                formData.append('csrf_token', csrfToken);
            }
            
            // Add Theme Data
            const themeForm = document.getElementById('themeForm');
            if (themeForm) {
                new FormData(themeForm).forEach((value, key) => {
                    formData.append(key, value);
                });
                
                // Explicitly handle high_contrast checkbox
                const hcCheckbox = themeForm.querySelector('input[name="high_contrast"]');
                if (hcCheckbox) {
                    formData.set('high_contrast', hcCheckbox.checked ? 1 : 0);
                }
            }

            // Add Notification Data
            const notificationForm = document.getElementById('notificationForm');
            if (notificationForm) {
                const checkboxes = notificationForm.querySelectorAll('input[type="checkbox"]');
                checkboxes.forEach(cb => {
                    formData.append(cb.name, cb.checked ? 1 : 0);
                });
            }

            // Send AJAX
            fetch('/NewFolder/admin/backend/update_profile_backend.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                     Swal.fire({
                        title: 'Settings Saved',
                        text: 'Your preferences have been updated successfully.',
                        icon: 'success',
                        confirmButtonColor: '#ea580c'
                    });
                } else {
                    Swal.fire({
                        title: 'Error',
                        text: data.message || 'Failed to save settings.',
                        icon: 'error',
                        confirmButtonColor: '#ea580c'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                 Swal.fire({
                    title: 'Error',
                    text: 'An unexpected error occurred.',
                    icon: 'error',
                    confirmButtonColor: '#ea580c'
                });
            });
        });
    }
});
