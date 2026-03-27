<?php
// Base URL for redirects
$webRoot = '/NewFolder';

// Start the session using admin_session (for faculty, admin, super_admin)
if (session_status() === PHP_SESSION_NONE) {
    session_name('admin_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/NewFolder',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();

    // Auto-redirect logged-in users to their dashboard
    if (!empty($_GET['showLogin']) && !empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
        $role = strtolower($_SESSION['role']);
        if (in_array($role, ['super_admin','superadmin'], true)) {
            header('Location: ' . $webRoot . '/super_admin/frontend/views/dashboard.php');
            exit;
        } elseif ($role === 'admin') {
            header('Location: ' . $webRoot . '/admin/frontend/views/dashboard.php');
            exit;
        } elseif ($role === 'faculty') {
            header('Location: ' . $webRoot . '/faculty/frontend/views/dashboard.php');
            exit;
        }
    }
}

// Ensure logs directory exists
$logDir = __DIR__ . '/../logs';
if (!file_exists($logDir)) {
    @mkdir($logDir, 0777, true);
}

// Set error log file
ini_set('error_log', $logDir . '/login_errors.log');

// Log access
error_log('=== 404 Page Access ===');
error_log('Session ID: ' . session_id());
error_log('Session status: ' . session_status());
error_log('Session data: ' . print_r($_SESSION, true));
error_log('Request URI: ' . ($_SERVER['REQUEST_URI'] ?? 'unknown'));

?>
<!DOCTYPE html>
<html lang="en" x-data="{ theme: localStorage.getItem('theme') || 'light' }" :data-bs-theme="theme">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Page</title>
    <!-- Bootstrap CSS -->
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/NewFolder/resources/css/404.css">
    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="error-page" x-bind:class="{ 'bg-dark': theme=='dark', 'bg-light': theme=='light' }">
    <div class="d-flex flex-column min-vh-100" x-bind:class="{ 'bg-dark': theme=='dark', 'bg-light': theme=='light' }">
        <!-- Navbar -->
        <?php include_once(__DIR__ . '/../components/navbar.php'); ?>
        <main class="flex-grow-1 d-flex flex-column align-items-center justify-content-center py-5" x-bind:class="{ 'bg-dark': theme=='dark', 'bg-light': theme=='light' }">
            <div class="error-numbers d-flex gap-1">
                <button class="number-btn">4</button>
                <button class="number-btn">0</button>
                <button class="number-btn">4</button>
            </div>
            <h2 class="mt-4 fw-semibold" x-bind:class="{ 'text-white': theme=='dark', 'text-secondary': theme=='light' }">Page Not Found</h2>
            <p x-bind:class="{ 'text-white': theme=='dark', 'text-secondary': theme=='light' }">The page you're looking for doesn't exist or has been moved.</p>
            <a href="/NewFolder/" class="btn custom-btn mt-4">Return Home</a>
        </main>

        <!-- Admin Login Modal -->
        <div class="modal fade" id="adminModal" tabindex="-1" x-ref="forgotModal" 
             x-data="{ 
                showPassword: false,
                showForgotPassword: false,
                // Toggle visibility in reset fields
                showResetCurrent: false,
                showResetNew: false,
                showResetConfirm: false,
                formData: { 
                    username: '',
                    password: '',
                    remember_me: false,
                    email: '',
                    otp: '',
                    currentPassword: '',
                    newPassword: '',
                    confirmPassword: ''
                },
                isLoading: false,
                errorMessage: '',
                successMessage: '',
                step: 'email',
                // Toggle between login and forgot password forms
                toggleForgotPassword() {
                    this.showForgotPassword = !this.showForgotPassword;
                    this.errorMessage = '';
                    this.successMessage = '';
                    this.formData.email = this.formData.username;
                },
                
                // Handle login form submission
                async submitLogin() {
                    try {
                        this.isLoading = true;
                        this.errorMessage = '';
                        this.successMessage = '';
                        
                        // Basic validation
                        if (!this.formData.username || !this.formData.password) {
                            throw new Error('Username and password are required');
                        }
                        
                        // Determine login endpoint (centralized)
                        const loginEndpoint = '/NewFolder/auth/handle_login.php';
                        console.log('loginEndpoint:', loginEndpoint);
                        // Send login request with remember_me flag
                        const response = await fetch(loginEndpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'
                            },
                            credentials: 'include',
                            body: JSON.stringify({ username: this.formData.username, password: this.formData.password, remember_me: this.formData.remember_me })
                        });
                        
                        // Parse JSON response directly
                        let data;
                        try {
                            data = await response.json();
                            console.log('Login response:', data);
                        } catch (parseErr) {
                            console.error('JSON parse error:', parseErr);
                            this.isLoading = false;
                            this.errorMessage = 'Invalid server response';
                            Swal.fire({ icon: 'error', title: 'Login Failed', text: this.errorMessage });
                            return;
                        }
                        console.log('data.success, data.role, data.redirect:', data.success, data.role, data.redirect);
                        
                        if (!response.ok) {
                            throw new Error(data.message || 'Login failed');
                        }
                        
                        if (data.success) {
                            this.successMessage = 'Login successful! Redirecting...';
                            
                            // Show success message
                            await Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: 'Login successful!',
                                confirmButtonColor: '#4e73df',
                                timer: 1500,
                                timerProgressBar: true,
                                showConfirmButton: false
                            });
                            // Redirect to dashboard
                            window.location.href = data.redirect;
                        } else {
                            throw new Error(data.message || 'Login failed');
                        }
                    } catch (error) {
                        console.error('Login error:', error);
                        this.errorMessage = error.message || 'An error occurred during login';
                        
                        // Show error alert
                        Swal.fire({
                            icon: 'error',
                            title: 'Login Failed',
                            text: this.errorMessage,
                            confirmButtonColor: '#4e73df'
                        });
                    } finally {
                        this.isLoading = false;
                    }
                },
                
                // Handle forgot password form submission
                async submitForgotPassword() {
                    try {
                        this.isLoading = true;
                        this.errorMessage = '';
                        this.successMessage = '';
                        
                        // Basic email validation
                        if (!this.formData.email) {
                            throw new Error('Please enter your email address');
                        }
                        
                        // Send OTP request using our forgot_password_backend API
                        const response = await fetch('/NewFolder/auth/forgot_password.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ action: 'send_otp', email: this.formData.email })
                        });
                        
                        const data = await response.json();
                        
                        if (!response.ok || data.status !== 'ok') {
                            throw new Error(data.message || 'Failed to send OTP');
                        }
                        
                        // No separate session call needed; backend handles OTP session state
                        
                        // Show success message and redirect to OTP verification
                        this.successMessage = 'OTP sent to your email.';
                        setTimeout(() => this.successMessage = '', 3000);
                        this.step = 'otp';
                    } catch (error) {
                        console.error('Forgot password error:', error);
                        this.errorMessage = error.message || 'An error occurred while processing your request';
                        
                        // Show error alert
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: this.errorMessage,
                            confirmButtonColor: '#4e73df'
                        });
                    } finally {
                        this.isLoading = false;
                    }
                },
                async verifyForgotOtp() {
                    try {
                        this.isLoading = true;
                        const res = await fetch('/NewFolder/auth/forgot_password.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'verify_otp', otp: this.formData.otp }) });
                        const d = await res.json();
                        if (!res.ok || d.status !== 'ok') throw new Error(d.message);
                        this.successMessage = 'OTP verified.';
                        setTimeout(() => this.successMessage = '', 3000);
                        this.step = 'reset';
                    } catch (e) { this.errorMessage = e.message; } finally { this.isLoading = false; }
                },
                async submitResetPassword() {
                    try {
                        this.isLoading = true;
                        if (this.formData.newPassword !== this.formData.confirmPassword) throw new Error('Passwords do not match');
                        const res = await fetch('/NewFolder/auth/forgot_password.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'reset_password', new_password: this.formData.newPassword, confirm_password: this.formData.confirmPassword }) });
                        const d = await res.json();
                        if (!res.ok || d.status !== 'ok') throw new Error(d.message);
                        Swal.fire('Success', d.message, 'success');
                        this.step = 'email'; this.formData = {email:'', otp:'', newPassword:'', confirmPassword:''};
                        bootstrap.Modal.getOrCreateInstance(this.$refs.forgotModal).hide();
                    } catch (e) { this.errorMessage = e.message; } finally { this.isLoading = false; }
                }
             }">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 rounded-4">
                    <button type="button" class="close-btn" data-bs-dismiss="modal" x-bind:class="{'dark-close-btn': theme=='dark'}">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="modal-body p-4">
                        <div class="text-center">
                            <img src="https://placehold.co/80x80" alt="Admin Logo" class="admin-logo mb-3">
                            <h3 class="fw-semibold mb-4">Admin Portal</h3>
                            <div class="restricted-banner mb-4">Restricted Access</div>
                        </div>
                        <div x-show="!showForgotPassword">
                            <form autocomplete="off" @submit.prevent="submitLogin()">
                                <!-- Error Message -->
                                <div x-show="errorMessage" class="alert alert-danger" x-text="errorMessage"></div>
                                
                                <div class="mb-3">
                                    <label class="form-label text-secondary small">Username</label>
                                    <input autocomplete="off" type="text" 
                                           x-model="formData.username" 
                                           class="form-control custom-input" 
                                           placeholder="Enter admin username"
                                           :disabled="isLoading"
                                           required>
                                </div>
                                <div class="mb-3">
                                    <label for="loginPassword" class="form-label">Password</label>
                                    <div class="input-group">
                                        <input autocomplete="off" :type="showPassword ? 'text' : 'password'" class="form-control" id="loginPassword" 
                                               x-model="formData.password" placeholder="Enter your password" required>
                                        <button class="btn btn-outline-secondary" type="button" @click="showPassword = !showPassword">
                                            <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="rememberMe" x-model="formData.remember_me">
                                        <label class="form-check-label small" for="rememberMe">
                                            Remember me
                                        </label>
                                    </div>
                                    <div>
                                        <a href="#" class="text-decoration-none small" @click.prevent="showForgotPassword = true">
                                            Forgot password?
                                        </a>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 py-2 mt-2" :disabled="isLoading">
                                    <span x-show="!isLoading">Sign In</span>
                                    <div x-show="isLoading" class="spinner-border spinner-border-sm" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                </button>
                            </form>
                        </div>
                        
                    
                        <!-- In the Forgot Password Form section -->
<div x-show="showForgotPassword">
    <div class="text-center mb-4">
        <h5 x-show="step === 'email'">Reset Your Password</h5>
        <h5 x-show="step === 'otp'">Verify OTP</h5>
        <h5 x-show="step === 'reset'">Reset Password</h5>
        <p class="small text-muted" x-show="step === 'email'">Enter your email address and we'll send you an OTP to reset your password.</p>
        <p class="small text-muted" x-show="step === 'otp'">Enter the OTP sent to your email address.</p>
        <p class="small text-muted" x-show="step === 'reset'">Enter your new password.</p>
    </div>
    
    <form x-show="step === 'email'" @submit.prevent="submitForgotPassword">
        <!-- Messages -->
        <div x-show="errorMessage" 
             x-text="errorMessage" 
             class="alert alert-danger" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform -translate-y-2"
             x-transition:enter-end="opacity-100 transform translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 transform translate-y-0"
             x-transition:leave-end="opacity-0 transform -translate-y-2">
        </div>
        
        <div x-show="successMessage" 
             x-text="successMessage" 
             class="alert alert-success" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform -translate-y-2"
             x-transition:enter-end="opacity-100 transform translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 transform translate-y-0"
             x-transition:leave-end="opacity-0 transform -translate-y-2">
        </div>
        
        <div class="mb-4">
            <label class="form-label text-secondary small">Email Address</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                <input type="email" 
                       x-model="formData.email" 
                       class="form-control custom-input" 
                       placeholder="Enter your email address"
                       :disabled="isLoading"
                       required>
            </div>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <button type="button" 
                    @click="toggleForgotPassword" 
                    class="btn btn-link text-decoration-none p-0"
                    :disabled="isLoading">
                <i class="fas fa-arrow-left me-1"></i> Back to login
            </button>
            
            <button type="submit" 
                    class="btn btn-primary px-4 py-2 rounded-pill" 
                    :disabled="isLoading">
                <span x-show="!isLoading">Send OTP</span>
                <span x-show="isLoading">
                    <i class="fas fa-spinner fa-spin me-1"></i> Sending...
                </span>
            </button>
        </div>
    </form>
    
    <form x-show="step === 'otp'" @submit.prevent="verifyForgotOtp">
        <!-- Messages -->
        <div x-show="errorMessage" 
             x-text="errorMessage" 
             class="alert alert-danger" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform -translate-y-2"
             x-transition:enter-end="opacity-100 transform translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 transform translate-y-0"
             x-transition:leave-end="opacity-0 transform -translate-y-2">
        </div>
        
        <div x-show="successMessage" 
             x-text="successMessage" 
             class="alert alert-success" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform -translate-y-2"
             x-transition:enter-end="opacity-100 transform translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 transform translate-y-0"
             x-transition:leave-end="opacity-0 transform -translate-y-2">
        </div>
        
        <div class="mb-4">
            <label class="form-label text-secondary small">OTP</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input type="text" 
                       x-model="formData.otp" 
                       class="form-control custom-input" 
                       placeholder="Enter OTP"
                       :disabled="isLoading"
                       required>
            </div>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <button type="button" 
                    @click="step = 'email'" 
                    class="btn btn-link text-decoration-none p-0"
                    :disabled="isLoading">
                <i class="fas fa-arrow-left me-1"></i> Back to email
            </button>
            
            <button type="submit" 
                    class="btn btn-primary px-4 py-2 rounded-pill" 
                    :disabled="isLoading">
                <span x-show="!isLoading">Verify OTP</span>
                <span x-show="isLoading">
                    <i class="fas fa-spinner fa-spin me-1"></i> Verifying...
                </span>
            </button>
        </div>
    </form>
    
    <form x-show="step === 'reset'" @submit.prevent="submitResetPassword">
        <!-- Messages -->
        <div x-show="errorMessage" 
             x-text="errorMessage" 
             class="alert alert-danger" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform -translate-y-2"
             x-transition:enter-end="opacity-100 transform translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 transform translate-y-0"
             x-transition:leave-end="opacity-0 transform -translate-y-2">
        </div>
        
        <div x-show="successMessage" 
             x-text="successMessage" 
             class="alert alert-success" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform -translate-y-2"
             x-transition:enter-end="opacity-100 transform translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 transform translate-y-0"
             x-transition:leave-end="opacity-0 transform -translate-y-2">
        </div>
        
        <!-- Current Password with toggle -->
        <div class="mb-4" x-show="step==='reset'">
            <label class="form-label text-secondary small">Current Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input 
                    :type="showResetCurrent ? 'text' : 'password'"
                    x-model="formData.currentPassword"
                    class="form-control custom-input"
                    placeholder="Enter current password"
                    :disabled="isLoading"
                    required>
                <button type="button" class="btn btn-outline-secondary" @click="showResetCurrent = !showResetCurrent">
                    <i :class="showResetCurrent ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                </button>
            </div>
        </div>
        <!-- New Password -->
        <div class="mb-4" x-show="step==='reset'">
            <label class="form-label text-secondary small">New Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input 
                    :type="showResetNew ? 'text' : 'password'"
                    x-model="formData.newPassword"
                    class="form-control custom-input"
                    placeholder="Enter new password"
                    :disabled="isLoading"
                    required>
                <button type="button" class="btn btn-outline-secondary" @click="showResetNew = !showResetNew">
                    <i :class="showResetNew ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                </button>
            </div>
        </div>
        <!-- Confirm Password -->
        <div class="mb-4" x-show="step==='reset'">
            <label class="form-label text-secondary small">Confirm Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input 
                    :type="showResetConfirm ? 'text' : 'password'"
                    x-model="formData.confirmPassword"
                    class="form-control custom-input"
                    placeholder="Confirm new password"
                    :disabled="isLoading"
                    required>
                <button type="button" class="btn btn-outline-secondary" @click="showResetConfirm = !showResetConfirm">
                    <i :class="showResetConfirm ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                </button>
            </div>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <button type="button" 
                    @click="step = 'otp'" 
                    class="btn btn-link text-decoration-none p-0"
                    :disabled="isLoading">
                <i class="fas fa-arrow-left me-1"></i> Back to OTP
            </button>
            
            <button type="submit" 
                    class="btn btn-primary px-4 py-2 rounded-pill" 
                    :disabled="isLoading">
                <span x-show="!isLoading">Reset Password</span>
                <span x-show="isLoading">
                    <i class="fas fa-spinner fa-spin me-1"></i> Resetting...
                </span>
            </button>
        </div>
    </form>
</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <?php include_once('../components/footer.php'); ?>
    </div>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <?php
require_once __DIR__ . '/../auth/common_functions.php';
// Initialize database connection for system settings
$pdo = getDatabaseConnection();
require_once __DIR__ . '/../super_admin/backend/system_settings_backend.php';
$settings404 = getSystemSettings($pdo);
$loginSecret = $settings404['admin_login_secret'] ?? 'vitals123';
?>
    <script>
      window.adminLoginSecret = <?= json_encode($loginSecret) ?>;

      // Initialize SweetAlert2 Toast
      window.Toast = Swal.mixin({
        didOpen: (toast) => {
          toast.addEventListener('mouseenter', Swal.stopTimer);
          toast.addEventListener('mouseleave', Swal.resumeTimer);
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
    </script>
    <!-- Bootstrap JS -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const params = new URLSearchParams(window.location.search);
        if (params.get('expired') === '1') {
          Swal.fire({
            icon: 'warning',
            title: 'Session Expired',
            text: 'Your session has expired. Please log in again.',
            confirmButtonText: 'OK'
          });
          // Remove expired param from URL
          history.replaceState(null, '', window.location.pathname);
        }
      });
    </script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (new URLSearchParams(window.location.search).get('showLogin') === '1') {
        var modalEl = document.getElementById('adminModal');
        var bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
        bsModal.show();
      }
    });
  </script>
</body>
</html>