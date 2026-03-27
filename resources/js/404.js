// This file will be much smaller with Alpine.js
// Most of the logic will move to the HTML file
document.addEventListener('alpine:init', () => {
    Alpine.data('auth', () => ({
        // Existing code...
        
        // Add this new method
        async submitForgotPassword() {
            this.isLoading = true;
            this.errorMessage = '';
            this.successMessage = '';

            try {
                const response = await fetch('/NewFolder/super_admin/backend/request_otp.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ 
                        email: this.formData.email 
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Store email in session
                    const sessionResponse = await fetch('/NewFolder/super_admin/backend/set_reset_session.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ 
                            email: this.formData.email 
                        })
                    });
                    
                    const sessionData = await sessionResponse.json();
                    
                    if (sessionData.success) {
                        this.successMessage = 'We\'ve sent a 6-digit OTP to your email. Please check your inbox.';
                        
                        // Redirect to the OTP verification page after a short delay
                        setTimeout(() => {
                            window.location.href = '/NewFolder/super_admin/frontend/reset_password.php';
                        }, 2000);
                    } else {
                        throw new Error('Failed to process your request');
                    }
                } else {
                    throw new Error(data.message || 'Failed to send OTP');
                }
            } catch (error) {
                this.errorMessage = error.message || 'An error occurred. Please try again.';
            } finally {
                this.isLoading = false;
            }
        },
        
        // Rest of your existing code...
    }));
});

document.addEventListener('DOMContentLoaded', function() {
    // Initialize SweetAlert2 Toast
    window.Toast = Swal.mixin({
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });
    
    // Global keyboard events for admin access
    let buffer = '';
    document.addEventListener('keydown', (e) => {
        if (e.key && typeof e.key === 'string' && e.key.length === 1) {
            buffer += e.key.toLowerCase();
            if (buffer.includes(window.adminLoginSecret)) {
                // Get greeting based on time of day
                const hour = new Date().getHours();
                let greeting = 'Good evening';
                if (hour >= 5 && hour < 12) greeting = 'Good morning';
                else if (hour >= 12 && hour < 18) greeting = 'Good afternoon';
                
                // Show success toast
                Toast.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: greeting,
                    text: 'Opening admin login panel...',
                    timer: 1500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    theme: document.documentElement.getAttribute('data-bs-theme')
                }).then(() => {
                    const adminModal = document.getElementById('adminModal');
                    if (adminModal) {
                        new bootstrap.Modal(adminModal).show();
                    }
                });
                
                buffer = '';
            }
            if (buffer.length > 30) {
                buffer = '';
            }
        }
    });
});