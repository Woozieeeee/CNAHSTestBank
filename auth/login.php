<?php
// Define constant to prevent direct access to included files
define('IN_LOGIN', true);

// Check if user is already logged in with admin_session first
session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Check if coming from expired session (via URL parameter)
$comingFromExpired = isset($_GET['expired']) && $_GET['expired'] === '1';
// Allow staying on login only when explicitly changing password
$stayForChangePassword = isset($_GET['action']) && $_GET['action'] === 'change_password';

// If logged in as faculty/admin/super_admin, redirect immediately
// BUT NOT when coming from an expired session (always show login)
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && !$comingFromExpired) {
    $role = strtolower((string)($_SESSION['role'] ?? ''));
    if (in_array($role, ['faculty', 'admin'])) {
        switch ($role) {
            case 'admin':
                header("Location: /NewFolder/admin/frontend/views/dashboard.php");
                exit();
            case 'faculty':
                header("Location: /NewFolder/faculty/frontend/views/dashboard.php");
                exit();
        }
    }
}

// Now switch to user_session for student login
session_write_close(); // Close admin_session
session_name('user_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// If already logged in under user_session as well, redirect unless expired or explicitly changing password
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && !$comingFromExpired && !$stayForChangePassword) {
    $role2 = strtolower($_SESSION['role']);
    if (in_array($role2, ['faculty', 'admin'])) {
        switch ($role2) {
            case 'admin':
                header("Location: /NewFolder/admin/frontend/views/dashboard.php");
                exit();
            case 'faculty':
                header("Location: /NewFolder/faculty/frontend/views/dashboard.php");
                exit();
        }
    }
}

// Detect session conflict logout
if (isset($_GET['reason']) && $_GET['reason'] === 'conflict') {
    // Provide a clear message; use session var so it's shown once and survives redirect refresh
    // $_SESSION['login_conflict'] = 'You were logged out because your account was opened in another browser or device.';
}

// Detect session timeout

// Determine base URL for this script
define('BASE_URL', dirname($_SERVER['SCRIPT_NAME']));

// Read and validate intended redirect ("next")
// Accept from GET (initial redirect) or POST (hidden form field)
$__raw_next = isset($_GET['next']) ? (string)$_GET['next'] : ((isset($_POST['next'])) ? (string)$_POST['next'] : '');
function __is_safe_internal_next($next) {
    // Only allow internal paths under /NewFolder
    if (!is_string($next) || $next === '') return false;
    $decoded = rawurldecode($next);
    if (preg_match('/[\r\n]/', $decoded)) return false;
    if (strpos($decoded, "\0") !== false) return false;
    $parts = @parse_url($decoded);
    if ($parts === false) return false;
    if (!empty($parts['scheme']) || !empty($parts['host'])) return false;
    $path = $parts['path'] ?? '';
    if ($path === '' || $path === '/') return false;
    if (strpos($path, '..') !== false) return false;
    if (strpos($path, '/NewFolder') !== 0) return false;
    if (preg_match('#^/NewFolder/(auth/)?login(\.php)?$#', $path)) return false;
    return true;
}
// Compute a safe path (decoded) for use after login
$__safe_next = null;
if ($__raw_next !== '') {
    $maybe = rawurldecode($__raw_next);
    if (__is_safe_internal_next($__raw_next)) {
        $__safe_next = $maybe;
    }
}

// If logged in as faculty/admin/super_admin, redirect immediately
// BUT NOT if coming from expired session (to prevent redirect loop)
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && !$comingFromExpired) {
    $role = strtolower($_SESSION['role']);
    if (in_array($role, ['faculty', 'admin'])) {
        switch ($role) {
            case 'admin':
                header("Location: /admin/frontend/views/dashboard.php");
                exit();
            case 'faculty':
                header("Location: /faculty/frontend/views/dashboard.php");
                exit();
        }
    }
}

// Check if user is already logged in (but not if session just expired)
if (isset($_SESSION['user_id']) && !$comingFromExpired) {
    // If a safe next is provided, honor it
    if ($__safe_next) {
        header('Location: ' . $__safe_next);
        exit();
    }
    // Otherwise redirect based on role
    $__role = strtolower((string)($_SESSION['role'] ?? ''));
    switch ($__role) {
        case 'admin':
            header("Location: /NewFolder/admin/frontend/views/dashboard.php");
            break;
        case 'faculty':
            header("Location: /NewFolder/faculty/frontend/views/dashboard.php");
            break;
        case 'student':
            header("Location: /NewFolder/student/frontend/views/dashboard.php");
            break;
        default:
            header("Location: /NewFolder/");
    }
    exit();
}

// CSRF Protection
require_once __DIR__ . '/../includes/csrf_helper.php';

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_once 'includes/db_connect.php';
    
    $id_number = trim($_POST['id_number'] ?? '');
    $password = $_POST['password'] ?? '';
    // Determine desired redirect after successful login
    $post_raw_next = isset($_POST['next']) ? (string)$_POST['next'] : '';
    $post_safe_next = null;
    if ($post_raw_next !== '' && __is_safe_internal_next($post_raw_next)) {
        $post_safe_next = rawurldecode($post_raw_next);
    } elseif (!empty($_SESSION['redirect_after_login']) && __is_safe_internal_next($_SESSION['redirect_after_login'])) {
        $post_safe_next = rawurldecode($_SESSION['redirect_after_login']);
    }
    
    if (empty($id_number) || empty($password)) {
        $error = 'Please enter both ID number and password.';
    } else {
        try {
            // Check if user exists by id_number, username, or email
            // OPTIMIZATION: Split query to use indexes effectively instead of OR across 3 columns
            $user = null;
            // Check for email format
            if (strpos($id_number, '@') !== false) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$id_number]);
                $user = $stmt->fetch();
            } else {
                // Try ID number first (priority)
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id_number = ? LIMIT 1");
                $stmt->execute([$id_number]);
                $user = $stmt->fetch();
                
                // Fallback to username if not found
                if (!$user) {
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE BINARY username = ? LIMIT 1");
                    $stmt->execute([$id_number]);
                    $user = $stmt->fetch();
                }
            }
            
            if ($user && password_verify($password, $user['password'])) {
                // Check if account is approved or active
                if (isset($user['status']) && $user['status'] !== 'active') {
                    if ($user['status'] === 'pending') {
                        $_SESSION['login_error'] = 'Account pending admin approval.';
                    } else {
                        // For deactivated, suspended, inactive
                        $_SESSION['account_deactivated'] = true;
                    }
                    header("Location: " . $_SERVER['PHP_SELF']); exit();
                }
                
                // For non-student roles, switch to admin_session
                $role = strtolower($user['role']);
                if (in_array($role, ['faculty', 'admin'])) {
                    // Close current user_session (don't destroy it)
                    session_write_close();
                    
                    // Start admin_session
                    session_name('admin_session');
                    session_set_cookie_params([
                        'lifetime' => 0,
                        'path'     => '/',
                        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off',
                        'httponly' => true,
                        'samesite' => 'Lax'
                    ]);
                    session_start();
                    session_regenerate_id(true);
                } else {
                    // For students, we are already in user_session, but we should regenerate to prevent fixation
                    // and ensure a clean state
                    session_regenerate_id(true);
                }
                
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['username'] = $user['username'] ?? '';
                $_SESSION['email'] = $user['email'] ?? '';
                
                // Persist login ID number for consistent display across the app
                if (!empty($user['id_number'])) {
                    $_SESSION['id_number'] = $user['id_number'];
                }
                // Compute display name and persist for immediate UI rendering
                $nameFromParts = trim(trim($user['first_name'] ?? '') . ' ' . trim($user['last_name'] ?? ''));
                $displayName = $nameFromParts
                    ?: (trim($user['full_name'] ?? '')
                        ?: ((!empty($user['username'])) ? $user['username'] : 'User'));
                $_SESSION['full_name'] = $displayName;
                // For student UI components that expect student_name
                $_SESSION['student_name'] = $displayName;
                $_SESSION['last_activity'] = time();
                $_SESSION['last_user_activity'] = time(); // Fix for immediate timeout issue
                
                // Update single session tracking to prevent "logged in elsewhere" error on first redirect
                try {
                    $currentSid = session_id();
                    $stmtSS = $pdo->prepare("INSERT INTO user_single_sessions (user_id, session_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE session_id = VALUES(session_id), updated_at = CURRENT_TIMESTAMP");
                    $stmtSS->execute([$user['id'], $currentSid]);
                } catch (Exception $e) {
                    error_log("Failed to update user_single_sessions on login: " . $e->getMessage());
                }

                // Clean up any stale active_sessions to prevent false "Logged in elsewhere" errors
                try {
                    $stmtClean = $pdo->prepare("DELETE FROM active_sessions WHERE user_id = ? AND session_id != ?");
                    $stmtClean->execute([$user['id'], $currentSid]);
                } catch (Exception $e) {
                    error_log("Failed to cleanup active_sessions on login: " . $e->getMessage());
                }

                // CRITICAL: Write session data before redirect
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();
                }
                
                // Update last login
                $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);
                
                // Redirect preference: safe next -> role dashboard fallback
                if (!empty($post_safe_next)) {
                    header('Location: ' . $post_safe_next);
                } else {
                    switch ($user['role']) {
                        case 'super_admin':
                            header("Location: /super_admin/frontend/views/dashboard.php");
                            break;
                        case 'admin':
                            header("Location: /admin/frontend/views/dashboard.php");
                            break;
                        case 'faculty':
                            header("Location: /faculty/frontend/views/dashboard.php");
                            break;
                        case 'student':
                            header("Location: /student/frontend/views/dashboard.php");
                            break;
                        default:
                            header("Location: /");
                    }
                }
                exit();
            } else {
                $error = 'Invalid ID number or password.';
            }
        } catch (PDOException $e) {
            error_log('Login error: ' . $e->getMessage());
            $error = 'An error occurred. Please try again later.';
        }
    }
}


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Exam System</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/NewFolder/auth/css/login.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel='stylesheet'>
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.12.0/dist/cdn.min.js" defer></script>
    <link rel="stylesheet" href="/NewFolder/auth/css/login.css">
    <style>
    .input-box {
        position: relative;
    }
    .input-box input {
        padding-right: 60px; /* Space for both lock and eye icons */
    }
    .toggle-password {
        position: absolute;
        top: 50%;
        right: 10px;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #666;
        cursor: pointer;
        outline: none;
        z-index: 10;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .toggle-password:hover {
        color: var(--primary-color);
    }
    .input-box .bxs-lock-alt {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        color: #000;
        z-index: 5;
    }
    .input-box .bxs-lock-alt.d-none {
        display: none;
    }
    .toggle-password.d-none {
        display: none;
    }
    input[type="text"], input[type="password"], input[type="email"] {
        color: #000 !important;
    }
    </style>
    <style>
    /* Hide Alpine-marked nodes until hydrated */
    [x-cloak] { display: none !important; }
    </style>
</head>

<body>
    <?php if (isset($_SESSION['account_deactivated'])): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Account Deactivated',
                text: 'Your account has been deactivated. Please contact the administrator for assistance.',
                confirmButtonColor: '#d33',
                confirmButtonText: 'OK',
                allowOutsideClick: false
            });
        });
    </script>
    <?php unset($_SESSION['account_deactivated']); endif; ?>

    <!-- Navbar -->
    
    <div class="wrapper">
        <span class="bg-animate"></span>
        <span class="bg-animate2"></span>
    
         <div class="form-box login">
             <h2 class="animation" style="--i:0; --j:21 ">Login</h2>
             <?php
                // Show verification status if available
                if (isset($_SESSION['verification_status'])) {
                    $status = $_SESSION['verification_status'];
                    $alertClass = $status['success'] ? 'alert-success' : 'alert-danger';
                    echo '<div class="alert '.$alertClass.' animation" style="animation-delay: 0.1s; animation-name: animate-form-element;">'.
                         htmlspecialchars($status['message']).'</div>';
                    unset($_SESSION['verification_status']);
                }
                
                // Show login error if exists
                if (isset($_SESSION['login_error'])) {
                    echo '<div class="alert alert-danger animation" style="animation-delay: 0.1s; animation-name: animate-form-element;">'.
                         htmlspecialchars($_SESSION['login_error']).'</div>';
                    unset($_SESSION['login_error']);
                }
                
                // Conflict message handled by SweetAlert2 modal; keep session flag for JS.
                
                // Show success message if exists
                if (isset($_SESSION['success_message'])) {
                    echo '<div class="alert alert-success animation" style="animation-delay: 0.1s; animation-name: animate-form-element;">'.
                         htmlspecialchars($_SESSION['success_message']).'</div>';
                    unset($_SESSION['success_message']);
                }
             ?>
            <form action="/NewFolder/login" method="POST" autocomplete="off" id="loginForm">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="next" value="<?php echo htmlspecialchars($__raw_next, ENT_QUOTES); ?>">
                 <div class="input-box animation" style="--i:1; --j:22">
                   <input type="text" 
                           name="id_number" 
                           id="login_id_number" 
                           required 
                           autocomplete="off"
                           pattern="(\d{2}-\d{5}|[A-Za-z][A-Za-z0-9_.-]{2,})" 
                           title="Enter ID number"
                           placeholder=" "
                           onfocus="this.parentNode.classList.add('focused')"
                           onblur="this.parentNode.classList.toggle('focused', this.value !== '')">
                    <label>ID Number</label>
                    <i class='bx bxs-id-card'></i>
                   
                 </div>
            
            <!-- Forgot Password Modal (OTP flow) -->
            <div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-hidden="true"
                 x-data="{
                   step: 'email',
                   isLoading: false,
                   errorMessage: '',
                   successMessage: '',
                   showResetNew: false,
                   showResetConfirm: false,
                   formData: { email: '', otp: '', newPassword: '', confirmPassword: '' },
                   emailValid: null,
                   isCheckingEmail: false,
                   lastCheckedEmail: '',
                   loadingLabel: 'Sending...',
                   // OTP resend/expiry state
                   resendIn: 0,
                   resendsRemaining: null,
                   expiresIn: 0,
                   countdownTimerId: null,
                   // Helpers
                   maskEmail(email) {
                     if (!email || typeof email !== 'string') return '';
                     const [local, domain] = email.split('@');
                     if (!domain) return email;
                     const l = local || '';
                     if (l.length <= 2) return `${l[0] || ''}***@${domain}`;
                     const head = l.slice(0, 2);
                     const tail = l.slice(-1);
                     return `${head}***${tail}@${domain}`;
                   },
                   useDifferentEmail() {
                     // reset component state to email step
                     this.step='email';
                     this.errorMessage=''; this.successMessage='';
                     this.formData={ email:'', otp:'', newPassword:'', confirmPassword:'' };
                     this.emailValid=null; this.lastCheckedEmail='';
                     this.expiresIn=0; this.resendIn=0; this.resendsRemaining=null;
                     if (this.countdownTimerId) { clearInterval(this.countdownTimerId); this.countdownTimerId=null; }
                     this.$nextTick(() => { const field = this.$refs.forgotEmail; field && field.focus(); });
                   },
                   startResendTimer(sec) {
                     this.resendIn = Math.max(0, parseInt(sec||0,10));
                     if (this.countdownTimerId) { clearInterval(this.countdownTimerId); this.countdownTimerId = null; }
                     // Continue ticking while either counter is above 0
                     if (this.resendIn > 0 || this.expiresIn > 0) {
                       this.countdownTimerId = setInterval(() => {
                         if (this.resendIn > 0) this.resendIn--;
                         if (this.expiresIn > 0) this.expiresIn--;
                         if (this.resendIn <= 0 && this.expiresIn <= 0) {
                           clearInterval(this.countdownTimerId);
                           this.countdownTimerId = null;
                         }
                       }, 1000);
                     }
                   },
                   fmt(s) { s = Math.max(0, parseInt(s||0,10)); const m = Math.floor(s/60), r = s%60; return `${m}:${r.toString().padStart(2,'0')}`; },
                   async checkEmail() {
                     const email = (this.formData.email || '').trim();
                     if (!email) { return false; }
                     if (email === this.lastCheckedEmail && this.emailValid === true) { return true; }
                     this.isCheckingEmail = true; this.errorMessage = '';
                     console.debug('[ForgotPW] checkEmail() ->', email);
                     try {
                      const res = await fetch('/NewFolder/auth/forgot_password.php', {
                         method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
                         body: JSON.stringify({ action: 'check_email', email })
                       });
                       const raw = await res.text();
                       console.debug('[ForgotPW] check_email response', { status: res.status, ok: res.ok, raw });
                       let data; try { data = JSON.parse(raw); } catch (e) { throw new Error(raw || `HTTP ${res.status}`); }
                       if (!res.ok || data.status !== 'ok' || data.allowed !== true) {
                         this.emailValid = false; this.lastCheckedEmail = email;
                         this.errorMessage = data && data.message ? data.message : 'Email not eligible or not found';
                         console.warn('[ForgotPW] check_email not valid:', this.errorMessage);
                         return false;
                       }
                       this.emailValid = true; this.lastCheckedEmail = email;
                       // No success toast here to avoid flicker; proceed flow will handle UI
                       return true;
                     } catch (e) {
                       console.error('[ForgotPW] checkEmail error:', e);
                       this.emailValid = false; this.errorMessage = e && e.message ? e.message : 'Email check failed';
                       return false;
                     } finally {
                       this.isCheckingEmail = false;
                     }
                   },
                   async submitForgotPassword() {
                     console.debug('[ForgotPW] submitForgotPassword() called', { email: this.formData.email });
                     try {
                       this.isLoading = true; this.errorMessage=''; this.successMessage=''; this.loadingLabel = 'Verifying email...';
                       if (!this.formData.email) throw new Error('Please enter your email address');
                       const eligible = await this.checkEmail();
                       if (!eligible) { throw new Error(this.errorMessage || 'Email not eligible or not found'); }
                       this.loadingLabel = 'Sending OTP...';
                       const payload = { action: 'send_otp', email: this.formData.email };
                      console.debug('[ForgotPW] Sending fetch to /NewFolder/auth/forgot_password.php', payload);
                      const res = await fetch('/NewFolder/auth/forgot_password.php', {
                         method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
                         body: JSON.stringify(payload)
                       });
                       const raw = await res.text();
                       console.debug('[ForgotPW] send_otp response', { status: res.status, ok: res.ok, raw });
                       let data;
                       try { data = JSON.parse(raw); }
                       catch (err) { console.error('[ForgotPW] JSON parse error. Raw response:', raw); throw new Error(raw || `HTTP ${res.status}`); }
                       console.debug('[ForgotPW] send_otp parsed JSON', data);
                       if (!res.ok || data.status !== 'ok') throw new Error(data.message || 'Failed to send OTP');
                       // Initialize resend/expiry from server hints
                       this.expiresIn = parseInt(data.expires_in||0,10);
                       this.resendsRemaining = (data.resends_remaining ?? null);
                       const ri = parseInt(data.resend_in||0,10);
                       this.startResendTimer(ri);
                       this.successMessage = 'OTP sent to your email.';
                       setTimeout(() => this.successMessage = '', 3000);
                       this.step = 'otp';
                       console.debug('[ForgotPW] step changed to', this.step);
                     } catch (e) {
                       console.error('[ForgotPW] submitForgotPassword error:', e);
                       this.errorMessage = e && e.message ? e.message : 'Request failed';
                     } finally {
                       this.isLoading = false;
                       console.debug('[ForgotPW] submitForgotPassword finished. isLoading=', this.isLoading);
                     }
                   },
                   async resendOtp() {
                     if (!this.formData.email) { this.errorMessage = 'Enter your email first.'; return; }
                     if (this.resendIn > 0) { return; }
                     try {
                       this.isLoading = true; this.errorMessage=''; this.successMessage='';
                       const res = await fetch('/NewFolder/auth/forgot_password.php', {
                         method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
                         body: JSON.stringify({ action: 'send_otp', email: this.formData.email })
                       });
                       const raw = await res.text();
                       let data; try { data = JSON.parse(raw); } catch (e) { throw new Error(raw || `HTTP ${res.status}`); }
                       if (!res.ok || data.status !== 'ok') {
                         // Handle server-side 429s with timers/lockouts
                         if (data.resend_in) { this.startResendTimer(parseInt(data.resend_in,10)); }
                         if (data.locked_for) {
                           this.errorMessage = `Too many requests. Try again in ${this.fmt(data.locked_for)}.`; return;
                         }
                         throw new Error(data.message || 'Could not resend OTP');
                       }
                       this.successMessage = 'A new OTP was sent.';
                       this.expiresIn = parseInt(data.expires_in||0,10);
                       this.resendsRemaining = (data.resends_remaining ?? this.resendsRemaining);
                       this.startResendTimer(parseInt(data.resend_in||60,10));
                       setTimeout(() => this.successMessage = '', 2500);
                     } catch (e) {
                       console.error('[ForgotPW] resendOtp error:', e);
                       this.errorMessage = e && e.message ? e.message : 'Could not resend OTP';
                     } finally {
                       this.isLoading = false;
                     }
                   },
                   async verifyForgotOtp() {
                     console.debug('[ForgotPW] verifyForgotOtp() called', { otp: this.formData.otp });
                     try {
                       this.isLoading = true; this.errorMessage=''; this.successMessage='';
                       if (!this.formData.otp) throw new Error('Enter the OTP code');
                       const payload = { action: 'verify_otp', otp: this.formData.otp };
                       console.debug('[ForgotPW] Sending verify_otp', payload);
                       const res = await fetch('/NewFolder/auth/forgot_password.php', {
                         method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
                         body: JSON.stringify(payload)
                       });
                       const raw = await res.text();
                       console.debug('[ForgotPW] verify_otp response', { status: res.status, ok: res.ok, raw });
                       let d;
                       try { d = JSON.parse(raw); }
                       catch (err) { console.error('[ForgotPW] JSON parse error. Raw response:', raw); throw new Error(raw || `HTTP ${res.status}`); }
                       console.debug('[ForgotPW] verify_otp parsed JSON', d);
                       if (!res.ok || d.status !== 'ok') {
                         if (d.expired) { this.errorMessage = 'OTP expired. Please request a new code.'; return; }
                         if (typeof d.attempts_remaining !== 'undefined') {
                           this.errorMessage = `${d.message || 'Invalid OTP.'} Attempts remaining: ${d.attempts_remaining}.`; return;
                         }
                         if (d.already_verified) { this.errorMessage = 'This code has already been used. Please set a new password to continue.'; this.step='reset'; return; }
                         if (d.locked_for) { this.errorMessage = `Too many attempts. Try again in ${this.fmt(d.locked_for)}.`; return; }
                         throw new Error(d.message || 'Invalid OTP');
                       }
                       this.successMessage = 'Your identity has been verified. Please set a new password to complete the process.';
                       setTimeout(() => this.successMessage = '', 2000);
                       this.step = 'reset';
                       console.debug('[ForgotPW] step changed to', this.step);
                     } catch (e) {
                       console.error('[ForgotPW] verifyForgotOtp error:', e);
                       this.errorMessage = e && e.message ? e.message : 'Verification failed';
                     } finally {
                       this.isLoading = false;
                       console.debug('[ForgotPW] verifyForgotOtp finished. isLoading=', this.isLoading);
                     }
                   },
                   async submitResetPassword() {
                     console.debug('[ForgotPW] submitResetPassword() called');
                     try {
                       this.isLoading = true; this.errorMessage=''; this.successMessage='';
                       const np = (this.formData.newPassword || '');
                       const cp = (this.formData.confirmPassword || '');
                       if (!np || !cp) throw new Error('Please enter and confirm your new password');
                       if (np !== cp) throw new Error('Passwords do not match');
                       const payload = { action: 'reset_password', new_password: np, confirm_password: cp };
                       console.debug('[ForgotPW] Sending reset_password', payload);
                       const res = await fetch('/auth/forgot_password.php', {
                         method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
                         body: JSON.stringify(payload)
                       });
                       const raw = await res.text();
                       console.debug('[ForgotPW] reset_password response', { status: res.status, ok: res.ok, raw });
                       let d;
                       try { d = JSON.parse(raw); }
                       catch (err) { console.error('[ForgotPW] JSON parse error. Raw response:', raw); throw new Error(raw || `HTTP ${res.status}`); }
                       console.debug('[ForgotPW] reset_password parsed JSON', d);
                       if (!res.ok || d.status !== 'ok') throw new Error(d.message || 'Reset failed');
                       await Swal.fire('Success', d.message || 'Your password has been reset.', 'success');
                       // Reset state and close modal
                       this.step = 'email';
                       this.formData = { email:'', otp:'', newPassword:'', confirmPassword:'' };
                       this.errorMessage=''; this.successMessage='';
                       this.expiresIn = 0; this.resendIn = 0; this.resendsRemaining = null;
                       bootstrap.Modal.getOrCreateInstance(this.$root).hide();
                     } catch (e) {
                       console.error('[ForgotPW] submitResetPassword error:', e);
                       this.errorMessage = e && e.message ? e.message : 'Reset failed';
                     } finally {
                       this.isLoading = false;
                       console.debug('[ForgotPW] submitResetPassword finished. isLoading=', this.isLoading);
                     }
                   }
                 }"
                 x-init="
                    $nextTick(() => {
                      const el = $root;
                      console.debug('[ForgotPW] x-init $nextTick running. Initial step=', step);
                      el.addEventListener('hidden.bs.modal', () => {
                        console.debug('[ForgotPW] modal hidden -> resetting state');
                        step='email'; errorMessage=''; successMessage='';
                        formData={ email:'', otp:'', newPassword:'', confirmPassword:'' };
                        if (countdownTimerId) { clearInterval(countdownTimerId); countdownTimerId=null; }
                        expiresIn=0; resendIn=0; resendsRemaining=null;
                      });
                      el.addEventListener('shown.bs.modal', () => {
                        console.debug('[ForgotPW] modal shown');
                        const field = $refs.forgotEmail;
                        field && field.focus();
                      });
                    })
                 "
                 @keydown.window.escape="bootstrap.Modal.getOrCreateInstance($root).hide()"
                 >
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 rounded-4">
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                  <div class="modal-body p-4">
                    <div class="text-center mb-3">
                      <h5 x-show="step === 'email'">Reset your password</h5>
                      <h5 x-show="step === 'otp'">Check your email</h5>
                      <h5 x-show="step === 'reset'">Create a new password</h5>
                    </div>
                    <div x-show="errorMessage" class="alert alert-danger" x-text="errorMessage" x-cloak></div>
                    <div x-show="successMessage" class="alert alert-success" x-text="successMessage" x-cloak></div>

                    <template x-if="step === 'email'">
                      <form @submit.prevent="submitForgotPassword" x-cloak>
                        <p class="text-muted small mb-2">Enter the email address associated with your account. We'll send a one-time verification code to help you securely reset your password.</p>
                        <div class="mb-3">
                          <label class="form-label small">Email Address</label>
                          <input type="email" class="form-control" x-model="formData.email" x-ref="forgotEmail" placeholder="Enter your email" :disabled="isLoading" required>
                        </div>
                        <div class="d-flex justify-content-end">
                          <button type="submit" class="btn btn-primary" :disabled="isLoading" @click.prevent="submitForgotPassword">
                            <span x-show="!isLoading">Send OTP</span>
                            <span x-show="isLoading"><i class="fas fa-spinner fa-spin me-1"></i> <span x-text="loadingLabel"></span></span>
                          </button>
                        </div>
                      </form>
                    </template>

                    <template x-if="step === 'otp'">
                      <form @submit.prevent="verifyForgotOtp" x-cloak>
                        <p class="text-muted small mb-2">We've sent a one-time verification code to <strong x-text="maskEmail(formData.email)"></strong>. Enter the 6‑digit code below to verify it's you. The code is single‑use and will expire shortly.</p>
                        <div class="mb-3">
                          <label class="form-label small">Verification code</label>
                          <input type="text" inputmode="numeric" pattern="[0-9]{6}" title="Enter the 6-digit code" maxlength="6" class="form-control" x-model="formData.otp" placeholder="Enter 6-digit code" :disabled="isLoading" required @input="formData.otp = (formData.otp || '').replace(/[^0-9]/g,'').slice(0,6)">
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                          <div class="small text-muted" x-show="expiresIn>0">Code expires in <strong x-text="fmt(expiresIn)" class="text-success"></strong></div>
                          <div class="small text-muted" x-show="resendsRemaining!==null">Resends left: <strong x-text="resendsRemaining" class="text-success"></strong></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                          <a href="#" class="small text-decoration-none text-success" @click.prevent="useDifferentEmail()" :class="{ 'disabled pe-none': isLoading }">Use a different email</a>
                          <div class="d-flex align-items-center gap-2 flex-nowrap">
                            <button type="button" class="text-nowrap" :class="resendIn>0 ? 'btn btn-secondary' : 'btn btn-success'" @click="resendOtp" :disabled="isLoading || resendIn>0 || (resendsRemaining!==null && resendsRemaining<=0)">
                              <span class="resend-label text-white">Resend</span>
                            </button>
                            <button type="submit" class="btn btn-primary text-nowrap" :disabled="isLoading">
                              <span x-show="!isLoading">Verify</span>
                              <span x-show="isLoading"><i class="fas fa-spinner fa-spin me-1"></i> Verifying...</span>
                            </button>
                          </div>
                        </div>
                      </form>
                    </template>

                    <template x-if="step === 'reset'">
                      <form @submit.prevent="submitResetPassword" x-cloak x-init="window.__initPwToggles && window.__initPwToggles()">
                        <p class="text-muted small mb-2">Create a strong password you don't use elsewhere. For best security, combine letters, numbers, and symbols.</p>
                        <div class="mb-3 position-relative input-box">
                          <input :type="showResetNew ? 'text' : 'password'" class="form-control password-input" x-model="formData.newPassword" placeholder="Enter new password" :disabled="isLoading" id="fp-new-password" required>
                          <button type="button" class="toggle-password" data-target="fp-new-password"><i class="fas fa-eye"></i></button>
                        </div>
                        <div class="mb-3 position-relative input-box">
                          <input :type="showResetConfirm ? 'text' : 'password'" class="form-control password-input" x-model="formData.confirmPassword" placeholder="Confirm new password" :disabled="isLoading" id="fp-confirm-password" required>
                          <button type="button" class="toggle-password" data-target="fp-confirm-password"><i class="fas fa-eye"></i></button>
                        </div>
                        <div class="d-flex justify-content-between">
                          <button type="button" class="btn btn-link p-0" @click="step='otp'" :disabled="isLoading">
                            <i class="fas fa-arrow-left me-1"></i> Back to OTP
                          </button>
                          <button type="submit" class="btn btn-primary" :disabled="isLoading">
                            <span x-show="!isLoading">Reset Password</span>
                            <span x-show="isLoading"><i class="fas fa-spinner fa-spin me-1"></i> Resetting...</span>
                          </button>
                        </div>
                      </form>
                    </template>
                  </div>
                </div>
              </div>
            </div>
                 <div class="input-box animation mt-2" style="--i:4; --j:23;">
                    <input type="password" 
                           name="password" 
                           required 
                           minlength="8"
                           autocomplete="new-password" 
                           class="password-input" 
                           id="login-password"
                           title="Password must be at least 8 characters long"
                           onfocus="this.parentNode.classList.add('focused')"
                           onblur="this.parentNode.classList.toggle('focused', this.value !== '')"
                           placeholder=" ">
                    <label>Password</label>
                    <i class='bx bxs-lock-alt'></i>
                    <button type="button" class="toggle-password d-none" data-target="login-password">
                        <i class="fas fa-eye"></i>
                    </button>
                 </div>
                 <div class="d-flex justify-content-between mb-2 align-items-center">
                    <a href="#" class="small text-decoration-none text-success animation" style="--i:4; --j:24" data-bs-toggle="modal" data-bs-target="#otpModal">Verify your account</a>
                    <a href="#" class="small text-decoration-none text-success animation" style="--i:4; --j:24" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">Forgot password?</a>
                 </div>
                 <button type="submit" class="btn animation" style="--i:4; --j:25">
                     <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                     <span class="btn-text">Login</span>
                 </button>
                
                <?php if (isset($error) && $error): ?>
                <div class="alert alert-danger mt-3">
                    <?php echo htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>
                
                <div class="logreg-link animation" style="--i:4; --j:25">
                    <p>Don't have an account? <a href="#" class="register-link">Sign Up</a></p>
                </div>
             </form>
             <!-- OTP Verification Modal -->
<div class="modal fade" id="otpModal" tabindex="-1"
     x-data="{
        loginStep: 'email',
        loginError: '',
        isLoading: false,
        email: '',
        emailStatus: '',
        // Resend/expiry state for OTP (login flow)
        resendIn: 0,
        resendsRemaining: null,
        expiresIn: 0,
        countdownTimerId: null,
        maskEmail(email) {
            if (!email || typeof email !== 'string') return '';
            const parts = email.split('@');
            if (parts.length !== 2) return email;
            const local = parts[0] || '';
            const domain = parts[1];
            if (local.length <= 2) {
                return `${local[0] || ''}***@${domain}`;
            }
            const masked = `${local[0]}${'*'.repeat(Math.max(1, local.length - 2))}${local.slice(-1)}`;
            return `${masked}@${domain}`;
        },
        formatResends() {
            if (this.resendsRemaining === null || typeof this.resendsRemaining === 'undefined') {
                return '—';
            }
            return Number.isNaN(this.resendsRemaining) ? '—' : this.resendsRemaining;
        },
        startResendTimer(sec) {
            this.resendIn = Math.max(0, parseInt(sec||0,10));
            if (this.countdownTimerId) { clearInterval(this.countdownTimerId); this.countdownTimerId = null; }
            if (this.resendIn > 0 || this.expiresIn > 0) {
                this.countdownTimerId = setInterval(() => {
                    if (this.resendIn > 0) this.resendIn--;
                    if (this.expiresIn > 0) this.expiresIn--;
                    if (this.resendIn <= 0 && this.expiresIn <= 0) {
                        clearInterval(this.countdownTimerId);
                        this.countdownTimerId = null;
                    }
                }, 1000);
            }
        },
        hydrateTimers(detail) {
            if (!detail) return;
            if (detail.resend_in !== undefined) {
                const parsedResend = parseInt(detail.resend_in, 10);
                if (!Number.isNaN(parsedResend)) {
                    this.resendIn = parsedResend;
                }
            }
            if (detail.expires_in !== undefined) {
                const parsedExpires = parseInt(detail.expires_in, 10);
                if (!Number.isNaN(parsedExpires)) {
                    this.expiresIn = parsedExpires;
                }
            }
            if (detail.resends_remaining !== undefined) {
                const parsedRemaining = parseInt(detail.resends_remaining, 10);
                if (!Number.isNaN(parsedRemaining)) {
                    this.resendsRemaining = parsedRemaining;
                } else if (this.resendsRemaining === null) {
                    this.resendsRemaining = 3;
                }
            } else if (this.resendsRemaining === null) {
                this.resendsRemaining = 3;
            }
            this.startResendTimer(this.resendIn || 60);
        },
        async submitEmail() {
            if (!this.email) {
                this.loginError = 'Please enter your email address.';
                return;
            }
            this.isLoading = true;
            this.loginError = '';
            this.emailStatus = '';
            try {
                const res = await fetch('/NewFolder/auth/manual_verify.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({ email: this.email.trim() })
                });
                const text = await res.text();
                let data;
                try { data = JSON.parse(text); }
                catch (err) { throw new Error(text || `HTTP ${res.status}`); }
                if (!res.ok || data.success !== true) {
                    throw new Error(data.message || 'Could not send verification code.');
                }
                if (data.already_verified) {
                    this.loginError = '';
                    this.emailStatus = data.message || 'This account is already verified. You can sign in normally.';
                    this.loginStep = 'email';
                    this.isLoading = false;
                    try {
                        Swal.fire('Info', this.emailStatus, 'info');
                    } catch (_) {
                        console.info(this.emailStatus);
                    }
                    try {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('otpModal')).hide();
                    } catch (_) {}
                    return;
                }
                this.emailStatus = data.message || 'Verification code sent! Check your inbox.';
                this.hydrateTimers(data.data || {});
                if (this.resendsRemaining === null || Number.isNaN(this.resendsRemaining)) {
                    this.resendsRemaining = 3;
                }
                this.loginStep = 'otp';
                this.emailStatus && setTimeout(() => { this.emailStatus = ''; }, 2500);
                window.dispatchEvent(new CustomEvent('otp-init', { detail: {
                    resend_in: this.resendIn,
                    expires_in: this.expiresIn,
                    resends_remaining: this.resendsRemaining
                }}));
            } catch (e) {
                this.loginError = e && e.message ? e.message : 'Failed to send verification code.';
            } finally {
                this.isLoading = false;
            }
        },
        fmt(s) { s = Math.max(0, parseInt(s||0,10)); const m = Math.floor(s/60), r = s%60; return `${m}:${r.toString().padStart(2,'0')}`; },
        async resendOtp() {
            if (this.resendIn > 0) { return; }
            try {
                this.isLoading = true; this.loginError = '';
                 const res = await fetch('/NewFolder/auth/resend_otp.php', {
                     method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'include'
                 });
                 const raw = await res.text();
                 let data; try { data = JSON.parse(raw); } catch (e) { throw new Error(raw || `HTTP ${res.status}`); }
                if (!res.ok || data.success !== true) {
                    if (data && (data.resend_in || data.resend_in === 0)) { this.startResendTimer(parseInt(data.resend_in,10)); }
                    this.loginError = data && (data.message || data.error || data.details) ? (data.message || data.error || data.details) : 'Could not resend OTP';
                    return;
                }
                // Initialize timers/counters from server if provided
                this.expiresIn = parseInt(data.expires_in||0,10);
                const remaining = (data.resends_remaining ?? this.resendsRemaining);
                if (remaining !== undefined && remaining !== null) {
                    const parsedRemaining = parseInt(remaining, 10);
                    if (!Number.isNaN(parsedRemaining)) {
                        this.resendsRemaining = parsedRemaining;
                    }
                }
                this.startResendTimer(parseInt(data.resend_in||60,10));
                try { Swal.fire({ icon: 'success', title: 'OTP Sent', text: data.message||'' }); } catch {}
            } catch (e) {
                console.error('[Login OTP] resendOtp error:', e);
                this.loginError = e && e.message ? e.message : 'Could not resend OTP';
            } finally {
                this.isLoading = false;
            }
        },
        async submitOtp() {
            this.loginError = '';
            this.isLoading = true;
            this.loginStep = 'verify';
            try {
                const res = await fetch('/NewFolder/auth/verify_otp.php', {
                    method: 'POST',
                    headers: {'Content-Type':'application/x-www-form-urlencoded'},
                    credentials: 'include',
                    body: new URLSearchParams({otp: this.$refs.otp.value})
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Invalid or expired OTP');
                 // Show Force Change Password modal only for students when required
                 const mustChange = Number(data.must_change_password || 0) === 1;
                 const role = (data.role || '').toLowerCase();
                 const wantsForceChange = (data.redirect && data.redirect.indexOf('/NewFolder/auth/force_change_password.php') !== -1);
                 if ((role === 'student' && mustChange) || wantsForceChange) {
                   const otpM = bootstrap.Modal.getOrCreateInstance(document.getElementById('otpModal'));
                   otpM.hide();
                   const fcm = bootstrap.Modal.getOrCreateInstance(document.getElementById('forceChangeModal'));
                   fcm.show();
                 } else {
                   window.location.assign(data.redirect);
                 }
            } catch (e) {
                this.loginError = e.message;
                this.loginStep = 'otp';
            } finally {
                this.isLoading = false;
            }
        }
     }"
     x-init="
         window.addEventListener('otp-init', (e) => {
            try {
                const d = e.detail || {};
                hydrateTimers(d);
                if (loginStep === 'email') {
                    loginStep = 'otp';
                }
            } catch (_) {}
        });
         window.addEventListener('otp-modal-shown', () => {
             try { startResendTimer(resendIn || 60); } catch(e){}
         });
     "
     x-cloak>
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4">
      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>

      <script>
        document.addEventListener('DOMContentLoaded', () => {
          const otpModalEl = document.getElementById('otpModal');
          if (!otpModalEl) return;
          otpModalEl.addEventListener('show.bs.modal', () => {
            const mode = otpModalEl.dataset.mode || 'manual';
            try {
              const alpineCmp = window.Alpine && Alpine.$data(otpModalEl);
              if (alpineCmp) {
                alpineCmp.loginError = '';
                alpineCmp.emailStatus = '';
                alpineCmp.isLoading = false;
                if (mode === 'login') {
                  alpineCmp.loginStep = 'otp';
                } else {
                  alpineCmp.loginStep = 'email';
                  alpineCmp.email = '';
                }
              }
            } catch (_) {}
            if (mode === 'login') {
              requestAnimationFrame(() => { delete otpModalEl.dataset.mode; });
            }
          });
          otpModalEl.addEventListener('hidden.bs.modal', () => {
            try {
              const alpineCmp = window.Alpine && Alpine.$data(otpModalEl);
              if (alpineCmp) {
                alpineCmp.loginStep = 'email';
                alpineCmp.loginError = '';
                alpineCmp.emailStatus = '';
                alpineCmp.isLoading = false;
                alpineCmp.email = '';
                alpineCmp.countdownTimerId && clearInterval(alpineCmp.countdownTimerId);
                alpineCmp.countdownTimerId = null;
                alpineCmp.resendIn = 0;
                alpineCmp.resendsRemaining = null;
                alpineCmp.expiresIn = 0;
              }
            } catch (_) {}
            delete otpModalEl.dataset.mode;
          });
        });
      </script>

      <template x-if="loginStep === 'email'">
        <div class="modal-body p-4">
          <div class="text-center mb-3">
            <h5>Verify your account</h5>
            <p class="text-muted small mb-0">Enter your email address to receive a 6-digit verification code.</p>
          </div>
          <div x-show="loginError" class="alert alert-danger" x-text="loginError" x-cloak></div>
          <div x-show="emailStatus" class="alert alert-success" x-text="emailStatus" x-cloak></div>
          <form @submit.prevent="submitEmail">
            <div class="mb-3">
              <label class="form-label small">Email address</label>
              <input type="email" class="form-control" x-model="email" placeholder="Enter your email" required :disabled="isLoading">
            </div>
            <div class="d-flex justify-content-between">
              <button type="submit" class="btn btn-success" :disabled="isLoading">
                <span x-show="!isLoading">Send code</span>
                <span x-show="isLoading"><i class="fas fa-spinner fa-spin me-1"></i>Sending…</span>
              </button>
            </div>
          </form>
        </div>
      </template>

      <template x-if="loginStep === 'otp'">
        <div class="modal-body p-4">
          <div class="text-center mb-3">
            <h5>Check your email</h5>
          </div>
          <div x-show="loginError" class="alert alert-danger" x-text="loginError" x-cloak></div>
          <form @submit.prevent="submitOtp">
            <p class="text-muted small mb-1">We've sent a one-time verification code to <strong x-text="maskEmail(email)"></strong>. Enter the 6‑digit code below to verify it's you.</p>
            <div class="mb-3">
              <label class="form-label small">Verification code</label>
              <input id="otpInput" type="text" inputmode="numeric" pattern="[0-9]{6}" title="Enter the 6-digit code" maxlength="6" class="form-control" x-ref="otp" placeholder="Enter 6-digit code" required @input="($event.target.value = ($event.target.value||'').replace(/[^0-9]/g,'').slice(0,6))">
            </div>
            <div class="small text-muted mb-1" x-show="resendsRemaining!==null" x-cloak>
              Resends left: <strong x-text="formatResends()" class="text-success"></strong>
            </div>
            <div class="small text-muted mb-2">
              <div x-show="expiresIn>0" x-cloak>Code expires in <strong x-text="fmt(expiresIn)" class="text-success"></strong>.</div>
              <div x-show="resendIn>0" x-cloak>Resend available in <strong x-text="fmt(resendIn)" class="text-success"></strong>.</div>
              <div class="text-success" x-show="resendIn<=0" x-cloak>You can resend now.</div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <a href="#" class="small text-decoration-none text-success" data-bs-dismiss="modal">Cancel</a>
              <div class="d-flex align-items-center gap-2 flex-nowrap">
                <button type="button" id="resendOtpBtn" class="text-nowrap" :class="resendIn>0 ? 'btn btn-secondary' : 'btn btn-success'" @click="resendOtp" :disabled="isLoading || resendIn>0 || (resendsRemaining!==null && resendsRemaining<=0)">
                  <span class="resend-label text-white">Resend</span>
                </button>
                <button type="submit" id="verifyOtpBtn" class="btn btn-primary text-nowrap">Verify</button>
              </div>
            </div>
          </form>
        </div>
      </template>

      <template x-if="loginStep === 'verify'">
        <div class="modal-body text-center py-5">
          <div class="spinner-border text-success mb-3"></div>
          <p class="mb-0">Verifying code…</p>
        </div>
      </template>
    </div>
  </div>
</div>
<!-- Force Change Password Modal (matches Forgot Password reset design) -->
<div class="modal fade" id="forceChangeModal" tabindex="-1" aria-hidden="true"
     x-data="{
       isLoading:false,
       errorMessage:'',
       successMessage:'',
       formData:{ newPassword:'', confirmPassword:'' },
       async submitForceChange() {
         this.errorMessage='';
         this.successMessage='';
         this.isLoading=true;
         try {
           const res = await fetch('/NewFolder/auth/ajax_force_change_password.php', {
             method:'POST',
             headers:{ 'Content-Type':'application/json' },
             credentials:'include',
             body: JSON.stringify({ password: this.formData.newPassword, confirm_password: this.formData.confirmPassword })
           });
           const text = await res.text();
           let data; try { data = JSON.parse(text); } catch { throw new Error(text || `HTTP ${res.status}`); }
           if (!res.ok || !data.success) throw new Error(data.message || data.error || 'Failed to update password');
           this.successMessage = data.message || 'Password updated';
           setTimeout(() => { window.location.assign(data.redirect || '/NewFolder/'); }, 600);
         } catch (e) {
           this.errorMessage = e.message;
         } finally {
           this.isLoading=false;
         }
       }
     }" x-cloak>
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4">
      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      <div class="modal-body p-4">
        <div class="text-center mb-3">
          <h5>Create a new password</h5>
        </div>
        <div x-show="errorMessage" class="alert alert-danger" x-text="errorMessage" x-cloak></div>
        <div x-show="successMessage" class="alert alert-success" x-text="successMessage" x-cloak></div>
        <form @submit.prevent="submitForceChange" x-init="window.__initPwToggles && window.__initPwToggles()">
          <p class="text-muted small mb-2">Create a strong password you don't use elsewhere. For best security, combine letters, numbers, and symbols.</p>
          <div class="mb-3 position-relative input-box">
            <input :type="showResetNew ? 'text' : 'password'" class="form-control password-input" x-model="formData.newPassword" placeholder="Enter new password" :disabled="isLoading" id="fc-new-password" required minlength="8">
            <button type="button" class="toggle-password" data-target="fc-new-password"><i class="fas fa-eye"></i></button>
          </div>
          <div class="mb-3 position-relative input-box">
            <input :type="showResetConfirm ? 'text' : 'password'" class="form-control password-input" x-model="formData.confirmPassword" placeholder="Confirm new password" :disabled="isLoading" id="fc-confirm-password" required minlength="8">
            <button type="button" class="toggle-password" data-target="fc-confirm-password"><i class="fas fa-eye"></i></button>
          </div>
          <div class="d-flex justify-content-between">
            <button type="button" class="btn btn-link text-success p-0" @click="bootstrap.Modal.getOrCreateInstance(document.getElementById('forceChangeModal')).hide(); bootstrap.Modal.getOrCreateInstance(document.getElementById('otpModal')).show();" :disabled="isLoading">
              <i class="fas fa-arrow-left me-1"></i> Back to OTP
            </button>
            <button type="submit" class="btn btn-primary" :disabled="isLoading">
              <span x-show="!isLoading">Reset Password</span>
              <span x-show="isLoading"><i class="fas fa-spinner fa-spin me-1"></i> Resetting...</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
         </div>
         <div class="info-text login">
             <h2 class="animation" style="--i:0; --j:20;">Welcome!</h2>
             <p class="animation" style="--i:1; --j:21;">Access your testbank account to manage your exams and resources.</p>
         </div>

         
         <div class="form-box register">
             <h2 class="animation" style="--i:6; --j:0;">Sign Up</h2>
            <form id="registrationForm" action="/NewFolder/auth/process_registration.php" method="POST" autocomplete="off" >
                 <div class="input-box animation" style="--i:8; --j:2;">
                    <input type="text" 
                     name="id_number" 
                     id="reg_id_number" 
                     required 
                     autocomplete="off"
                     pattern="\d{2}-\d{5}"
                     title="Student ID format: xx-xxxxx"
                     onfocus="this.parentNode.classList.add('focused')"
                     onblur="this.parentNode.classList.toggle('focused', this.value !== '')"
                     placeholder=" ">
                    <label>ID Number</label>
                    <i class='bx bxs-id-card'></i>
                </div>
                
                   <div class="input-box animation" style="--i:9; --j:3;">
                    <input type="text" 
                           id="reg_full_name"
                           required 
                           autocomplete="name"
                           onfocus="this.parentNode.classList.add('focused')"
                           onblur="this.parentNode.classList.toggle('focused', this.value !== '')"
                           placeholder="e.g. Dela Cruz, Juan Santos OR Juan Santos Dela Cruz">
                    <label>Full Name</label>
                    <i class='bx bxs-user'></i>
                </div>
                
                <input type="hidden" name="first_name" id="reg_first_name">
                <input type="hidden" name="middle_name" id="reg_middle_name">
                <input type="hidden" name="last_name" id="reg_last_name">

                <input type="hidden" name="user_type" value="student">
                 <div class="input-box animation" style="--i:10; --j:4;">
                     <input type="email" 
                            name="email" 
                            required 
                            autocomplete="email"
                            title="Please use your email address"
                            onfocus="this.parentNode.classList.add('focused')"
                            onblur="this.parentNode.classList.toggle('focused', this.value !== '')"
                            placeholder=" ">
                     <label>Email Address</label>
                     <i class='bx bxs-envelope'></i>
                 </div>
                <!-- Password field removed: password is generated server-side and emailed to the user -->
                <div class="form-check mb-3 animation" style="--i:11; --j:5;">
                    <input class="form-check-input" type="checkbox" id="terms" required>
                    <label class="form-check-label small" for="terms">
                        I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal" class="text-decoration-none text-success">Terms and Conditions</a>
                    </label>
                </div>
                
                <button type="submit" class="btn animation" style="--i:12; --j:6;">
                    <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                    <span class="btn-text">Register Account</span>
                </button>
                <div class="logreg-link animation mt-3" style="--i:13; --j:7;">
                    <p class="mb-0">Already have an account? <a href="#" class="login-link">Login here</a></p>
                </div>
             </form>
         </div>
 
         <div class="info-text register">
             <h2 class="animation" style="--i:16; --j:0;">Join Us Today!</h2>
             <p class="animation" style="--i:17; --j:1;">Create your account to access the testbank system and start managing your exams.</p>
         </div>
     </div>
    
    
    
    <!-- Load required JavaScript libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script src="/NewFolder/auth/js/login.js?v=<?php echo time(); ?>"></script>
    
    <?php if (isset($_GET['expired']) && $_GET['expired'] === '1' && (!isset($_GET['action']) || $_GET['action'] !== 'change_password')): ?>
      <script>
        document.addEventListener('DOMContentLoaded', function () {
          var message = 'Your session has expired due to inactivity. Please log in again.';
          function stripExpiredParam() {
            try {
              var url = new URL(window.location.href);
              if (url.searchParams.has('expired')) {
                url.searchParams.delete('expired');
                history.replaceState(null, '', url.pathname + (url.searchParams.toString() ? ('?' + url.searchParams.toString()) : '') + url.hash);
              }
            } catch (e) {}
          }

          // Auto-refresh fix: If we just attempted login and got bounced back with expired=1,
          // it likely means the session is valid but a race condition occurred.
          // We strip the param and reload to let the PHP session check redirect us.
          try {
            if (sessionStorage.getItem('loginAttempted') === '1') {
                sessionStorage.removeItem('loginAttempted');
                if (new URL(window.location.href).searchParams.has('expired')) {
                    stripExpiredParam();
                    window.location.reload();
                    return;
                }
            }
          } catch (e) {}

          try {
            var justTimedOut = sessionStorage.getItem('justTimedOut');
            if (justTimedOut === '1') {
              sessionStorage.removeItem('justTimedOut');
              stripExpiredParam();
              return;
            }
          } catch (e) {}
          if (window.Swal) {
            Swal.fire({
              icon: 'warning',
              title: 'Session Expired',
              text: message,
              confirmButtonColor: '#5a4fcf',
              confirmButtonText: 'OK'
            }).then(function(){ stripExpiredParam(); });
          } else {
            alert(message);
            stripExpiredParam();
          }
        });
      </script>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['login_conflict'])): ?>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        if (window.Swal && window.bootstrap) {
          Swal.fire({
            icon: 'warning',
            title: 'Logged in elsewhere',
            html: 'You were logged out because your account is active in another browser or device.<br>If this wasn\'t you, you can change your password.',
            showDenyButton: true,
            confirmButtonText: 'Login again',
            denyButtonText: 'Change password',
            allowOutsideClick: false,
            allowEscapeKey: false
          }).then(function (result) {
            if (result && result.isDenied) {
              try { new bootstrap.Modal(document.getElementById('forgotPasswordModal')).show(); } catch (e) {}
            } else {
              try { document.getElementById('login_id_number').focus(); } catch (e) {}
            }
          });
        }
      });
    </script>
    <?php unset($_SESSION['login_conflict']); endif; ?>
    
    <style>
      /* Success-themed links */
      a, .btn-link { color: var(--bs-success) !important; }
      a:hover, .btn-link:hover { color: #146c43 !important; }

      /* Success-tinted shadows */
      .modal-content,
      .shadow, .shadow-sm, .shadow-lg,
      .card,
      .wrapper .form-box {
        box-shadow: 0 .5rem 1rem rgba(25, 135, 84, .15) !important;
      }

      /* Focus outlines in success color */
      .form-control:focus, .form-select:focus {
        border-color: var(--bs-success);
        box-shadow: 0 0 0 .25rem rgba(25, 135, 84, .25);
      }

      /* Countdown timers */
      .text-success, .countdown-success { color: var(--bs-success) !important; }

      /* Resend button states: keep timer vivid green, label white */
      .btn-success .resend-label { color: #fff !important; }
      .btn-outline-success .resend-timer { color: var(--bs-success) !important; }
      .btn-outline-success:disabled { opacity: 1 !important; }
      .btn-outline-success:disabled .resend-timer { color: var(--bs-success) !important; }
    </style>
    
    <!-- Terms and Conditions Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="termsModalLabel">Terms and Conditions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6>Account Registration</h6>
                    <p>1. Only students with valid email addresses may register.</p>
                    <p>2. All accounts require admin approval before activation.</p>
                    <p>3. You must provide accurate and truthful information during registration.</p>
                    
                    <h6 class="mt-4">Account Usage</h6>
                    <p>1. Your account is for personal use only.</p>
                    <p>2. You are responsible for maintaining the confidentiality of your login credentials.</p>
                    <p>3. Any suspicious activity should be reported immediately.</p>
                    
                    <p class="mt-4 small text-muted">By registering, you agree to comply with all institutional policies and guidelines.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function validateRegistrationForm() {
        const form = document.getElementById('registrationForm');
        const submitBtn = form.querySelector('button[type="submit"]');
        const spinner = submitBtn.querySelector('.spinner-border');
        const btnText = submitBtn.querySelector('.btn-text');
        
        // Basic validation
        const idNumber = document.getElementById('reg_id_number').value;
        const email = form.querySelector('input[type="email"]').value;
        
        // ID validation for student only (xx-xxxxx)
        const studentIdPattern = /^\d{2}-\d{5}$/;
        if (!studentIdPattern.test(idNumber)) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid ID Number',
                text: 'Please enter a valid Student ID (xx-xxxxx)',
                confirmButtonColor: '#3085d6',
            });
            return false;
        }
        
        // Email validation (basic format check)
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailPattern.test(email)) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid Email',
                text: 'Please enter a valid email address',
                confirmButtonColor: '#3085d6',
            });
            return false;
        }
        
        // No password input on registration: password is generated server-side
        
        // Show loading state
        submitBtn.disabled = true;
        spinner.classList.remove('d-none');
        btnText.textContent = 'Registering...';
        
        // Form will submit if all validations pass
        return true;
    }
    
    // (Removed obsolete inline submission handlers; handled in external /auth/js/login.js)
    
    // Toggle password visibility
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const passwordInput = document.getElementById(targetId);
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    });
    </script>
</body>

</html>
    <?php if (isset($_GET['action']) && $_GET['action'] === 'change_password'): ?>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        try { new bootstrap.Modal(document.getElementById('forgotPasswordModal')).show(); } catch (e) {}
      });
    </script>
    <?php endif; ?>
