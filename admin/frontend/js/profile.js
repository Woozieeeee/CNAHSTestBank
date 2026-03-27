/**
 * Profile Settings Page Scripts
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

    // Password Change Logic (Frontend Simulation)
    const initiateBtn = document.getElementById('initiatePasswordChangeBtn');
    const step1 = document.getElementById('passwordStep1');
    const step2 = document.getElementById('passwordStep2');
    const resendBtn = document.getElementById('resendOtpBtn');
    const verifyBtn = document.getElementById('verifyOtpBtn');

    if (initiateBtn) {
        initiateBtn.addEventListener('click', function () {
            // Simulate sending OTP
            const btnOriginalText = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';

            setTimeout(() => {
                step1.classList.add('d-none');
                step2.classList.remove('d-none');
                step2.classList.add('fade-in');

                // Show success toast (using SweetAlert2 if available, or alert)
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Code Sent',
                        text: 'A verification code has been sent to your email.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
            }, 1500);
        });
    }

    if (resendBtn) {
        resendBtn.addEventListener('click', function () {
            this.disabled = true;
            this.innerHTML = 'Sent!';
            setTimeout(() => {
                this.disabled = false;
                this.innerHTML = 'Resend';
            }, 30000); // 30s cooldown
        });
    }

    // Image Preview Logic
    window.previewImage = function (input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                const imgPreview = document.getElementById('profileImagePreview');
                const initialsPreview = document.getElementById('profileInitialsPreview');
                
                if (imgPreview) {
                    imgPreview.src = e.target.result;
                    imgPreview.classList.remove('d-none');
                }
                
                if (initialsPreview) {
                    initialsPreview.classList.add('d-none');
                    initialsPreview.classList.remove('d-flex');
                }
            };
            reader.readAsDataURL(input.files[0]);
        }
    };
});
