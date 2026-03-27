/**
 * API Login Handler
 * Adds API-based login capability alongside traditional session login
 */

(function() {
    'use strict';
    
    // Configuration
    const API_BASE_URL = '/NewFolder/api/v1';
    const API_LOGIN_ENDPOINT = `${API_BASE_URL}/auth/login.php`;
    
    /**
     * Check if we should use API login (for mobile/API clients)
     */
    function shouldUseAPILogin() {
        // Check if URL has api=1 parameter
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get('api') === '1' || urlParams.get('mode') === 'api';
    }
    
    /**
     * API Login function
     */
    async function apiLogin(email, password) {
        try {
            const response = await fetch(API_LOGIN_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    email: email,
                    password: password
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Store token in localStorage
                localStorage.setItem('auth_token', data.data.token);
                localStorage.setItem('refresh_token', data.data.refreshToken);
                localStorage.setItem('user_data', JSON.stringify(data.data.user));
                
                // Show success message
                await Swal.fire({
                    icon: 'success',
                    title: 'Login Successful!',
                    text: data.message,
                    timer: 2000,
                    showConfirmButton: false
                });
                
                // Redirect based on role
                const user = data.data.user;
                let redirectUrl = '/NewFolder/';
                
                switch(user.role) {
                    case 'super_admin':
                        redirectUrl = '/NewFolder/super_admin/frontend/views/dashboard.php';
                        break;
                    case 'admin':
                        redirectUrl = '/NewFolder/admin/frontend/views/dashboard.php';
                        break;
                    case 'faculty':
                        redirectUrl = '/NewFolder/faculty/frontend/views/dashboard.php';
                        break;
                    case 'student':
                        redirectUrl = '/NewFolder/student/frontend/views/dashboard.php';
                        break;
                }
                
                // Add token to URL for API mode
                window.location.href = redirectUrl + '?api=1';
                
            } else {
                throw new Error(data.message || 'Login failed');
            }
            
        } catch (error) {
            console.error('[API Login] Error:', error);
            
            await Swal.fire({
                icon: 'error',
                title: 'Login Failed',
                text: error.message || 'An error occurred during login',
                confirmButtonText: 'Try Again'
            });
            
            throw error;
        }
    }
    
    /**
     * Initialize API login if needed
     */
    function initAPILogin() {
        const loginForm = document.getElementById('loginForm');
        
        if (!loginForm) {
            console.warn('[API Login] Login form not found');
            return;
        }
        
        // Only intercept if API mode is enabled
        if (!shouldUseAPILogin()) {
            console.log('[API Login] Using traditional session login');
            return;
        }
        
        console.log('[API Login] API mode enabled');
        
        // Add API mode indicator
        const apiIndicator = document.createElement('div');
        apiIndicator.className = 'alert alert-info animation';
        apiIndicator.style.cssText = 'animation-delay: 0.1s; animation-name: animate-form-element;';
        apiIndicator.innerHTML = '<i class="fas fa-mobile-alt me-2"></i>API Mode: Using token-based authentication';
        loginForm.insertBefore(apiIndicator, loginForm.firstChild);
        
        // Intercept form submission
        loginForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const idNumber = document.getElementById('login_id_number').value.trim();
            const password = document.getElementById('login_password').value;
            
            if (!idNumber || !password) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Missing Information',
                    text: 'Please enter both ID number and password'
                });
                return;
            }
            
            // Show loading
            const submitBtn = loginForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Logging in...';
            
            try {
                // Use ID number as email for API (or convert if needed)
                // For now, assume ID number can be used directly
                await apiLogin(idNumber, password);
            } catch (error) {
                // Error already handled in apiLogin
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        });
    }
    
    /**
     * Check if user is already logged in via API
     */
    function checkAPIAuth() {
        if (!shouldUseAPILogin()) return;
        
        const token = localStorage.getItem('auth_token');
        const userData = localStorage.getItem('user_data');
        
        if (token && userData) {
            console.log('[API Login] User already authenticated');
            
            try {
                const user = JSON.parse(userData);
                
                // Redirect to dashboard
                let redirectUrl = '/NewFolder/';
                switch(user.role) {
                    case 'super_admin':
                        redirectUrl = '/NewFolder/super_admin/frontend/views/dashboard.php';
                        break;
                    case 'admin':
                        redirectUrl = '/NewFolder/admin/frontend/views/dashboard.php';
                        break;
                    case 'faculty':
                        redirectUrl = '/NewFolder/faculty/frontend/views/dashboard.php';
                        break;
                    case 'student':
                        redirectUrl = '/NewFolder/student/frontend/views/dashboard.php';
                        break;
                }
                
                window.location.href = redirectUrl + '?api=1';
            } catch (e) {
                console.error('[API Login] Error parsing user data:', e);
                localStorage.removeItem('auth_token');
                localStorage.removeItem('user_data');
            }
        }
    }
    
    /**
     * Add API mode toggle button
     */
    function addAPIModeToggle() {
        const wrapper = document.querySelector('.wrapper');
        if (!wrapper) return;
        
        const toggleBtn = document.createElement('button');
        toggleBtn.className = 'btn btn-sm btn-outline-primary position-absolute';
        toggleBtn.style.cssText = 'top: 10px; right: 10px; z-index: 1000;';
        toggleBtn.innerHTML = '<i class="fas fa-mobile-alt me-1"></i>API Mode';
        toggleBtn.title = 'Switch to API-based login (for mobile apps)';
        
        toggleBtn.addEventListener('click', function() {
            const currentUrl = new URL(window.location.href);
            if (shouldUseAPILogin()) {
                currentUrl.searchParams.delete('api');
                currentUrl.searchParams.delete('mode');
            } else {
                currentUrl.searchParams.set('api', '1');
            }
            window.location.href = currentUrl.toString();
        });
        
        wrapper.appendChild(toggleBtn);
    }
    
    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            checkAPIAuth();
            initAPILogin();
            addAPIModeToggle();
        });
    } else {
        checkAPIAuth();
        initAPILogin();
        addAPIModeToggle();
    }
    
    // Export for external use
    window.APILogin = {
        login: apiLogin,
        isAPIMode: shouldUseAPILogin,
        getToken: () => localStorage.getItem('auth_token'),
        getUser: () => {
            const data = localStorage.getItem('user_data');
            return data ? JSON.parse(data) : null;
        },
        logout: () => {
            localStorage.removeItem('auth_token');
            localStorage.removeItem('refresh_token');
            localStorage.removeItem('user_data');
            window.location.href = '/NewFolder/auth/login.php';
        }
    };
    
})();
