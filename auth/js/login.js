// auth/js/login.js
// =======================================================
// 1)  Password-show / hide utilities
// 2)  Form-switch logic (login ⇄ register)
// 3)  Registration AJAX with SweetAlert
// 4)  Login + OTP flow
// =======================================================

// ---------------------------------------------------------------------------
// 1)  PASSWORD TOGGLE UTIL (for any inline onclicks you kept in markup)
// ---------------------------------------------------------------------------
function togglePassword(inputId, button) {
  const passwordInput = document.getElementById(inputId);
  const icon = button.querySelector('i');
  if (!passwordInput || !icon) return;

  if (passwordInput.type === 'password') {
    passwordInput.type = 'text';
    icon.classList.replace('fa-eye', 'fa-eye-slash');
  } else {
    passwordInput.type = 'password';
    icon.classList.replace('fa-eye-slash', 'fa-eye');
  }
  button.classList.toggle('active');
}

function toggleResetVisibility(fieldId) {
  const input = document.getElementById(fieldId);
  if (!input) return;

  const newType = input.type === 'password' ? 'text' : 'password';
  input.type = newType;

  const iconBtns = document.querySelectorAll(`.toggle-password[data-target="${fieldId}"]`);
  iconBtns.forEach((btn) => {
    const icon = btn.querySelector('i');
    if (!icon) return;
    if (newType === 'text') {
      icon.classList.replace('fa-eye', 'fa-eye-slash');
      btn.classList.add('active');
    } else {
      icon.classList.replace('fa-eye-slash', 'fa-eye');
      btn.classList.remove('active');
    }
  });
}

window.showResetNew = () => {
  toggleResetVisibility('fp-new-password');
  toggleResetVisibility('fc-new-password');
};

window.showResetConfirm = () => {
  toggleResetVisibility('fp-confirm-password');
  toggleResetVisibility('fc-confirm-password');
};

document.addEventListener('DOMContentLoaded', () => {
  console.log('[login.js] loaded');
  // Invalidate any in-flight forgot-password OTP on page load and reset limits
  try {
    fetch('/NewFolder/auth/forgot_password.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ action: 'restart_flow', reset_limits: true })
    }).then(r => r.text()).then(t => console.debug('[ForgotPW] restart_flow:', t)).catch(()=>{});
  } catch {}
  // Global error visibility
  window.addEventListener('error', (e) => {
    console.error('[GlobalError]', e.message, e.error || e);
  });
  window.addEventListener('unhandledrejection', (e) => {
    console.error('[UnhandledRejection]', e.reason);
  });

  // Visible debug badge so we know JS executed
  try {
    const badge = document.createElement('div');
    badge.textContent = 'Debug JS Active';
    badge.style.cssText = 'position:fixed;bottom:8px;left:8px;background:#0d6efd;color:#fff;padding:4px 8px;border-radius:4px;font-size:12px;z-index:9999;opacity:.85;pointer-events:none;';
    document.body.appendChild(badge);
    setTimeout(() => badge.remove(), 5000);
  } catch {}

  // Ensure login OTP and Force Change modals overlay above the form (like Forgot Password)
  try {
    const otpEl = document.getElementById('otpModal');
    if (otpEl && otpEl.parentElement !== document.body) {
      document.body.appendChild(otpEl);
    }
    const fcpEl = document.getElementById('forceChangeModal');
    if (fcpEl && fcpEl.parentElement !== document.body) {
      document.body.appendChild(fcpEl);
    }
    // Focus inputs when modals are shown
    otpEl?.addEventListener('shown.bs.modal', () => {
      const inp = otpEl.querySelector('#otpInput') || otpEl.querySelector('input[type="text"]');
      if (inp) { inp.focus(); try { inp.select && inp.select(); } catch {} }
    });
    fcpEl?.addEventListener('shown.bs.modal', () => {
      try { window.__initPwToggles && window.__initPwToggles(); } catch {}
      const pw = document.getElementById('fc-new-password');
      pw && pw.focus();
    });
  } catch {}
  // -------------------------------------------------------------------------
  // 1-A)  INPUT-LEVEL LOCK vs EYE ICON HANDLING
  // -------------------------------------------------------------------------
  function updatePasswordFieldUI(input) {
    const parent   = input.parentElement;
    const toggle   = parent.querySelector('.toggle-password');
    const lockIcon = parent.querySelector('.bxs-lock-alt');
    if (!toggle || !lockIcon) return;

    if (input.value.trim() === '') {
      toggle.classList.add('d-none');
      lockIcon.classList.remove('d-none');
    } else {
      toggle.classList.remove('d-none');
      lockIcon.classList.add('d-none');
    }
  }

  function initPasswordToggles() {
    // Bind every .password-input
    document.querySelectorAll('.password-input').forEach(input => {
      updatePasswordFieldUI(input);
      input.addEventListener('input', ()  => updatePasswordFieldUI(input));
      input.addEventListener('focus', ()  => updatePasswordFieldUI(input));
      input.addEventListener('blur',  ()  => updatePasswordFieldUI(input));
    });

    // Renew click-handlers on every .toggle-password
    document.querySelectorAll('.toggle-password').forEach(btn => {
      const clone = btn.cloneNode(true);          // drop stale listeners
      btn.parentNode.replaceChild(clone, btn);

      clone.addEventListener('click', e => {
        e.preventDefault();
        const targetId = clone.getAttribute('data-target');
        const pw       = document.getElementById(targetId);
        const icon     = clone.querySelector('i');
        if (!pw || !icon) return;

        if (pw.type === 'password') {
          pw.type = 'text';
          icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
          pw.type = 'password';
          icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
        clone.classList.toggle('active');
      });
    });
  }

  // Expose for dynamic sections (e.g., Forgot Password reset step via x-if)
  window.__initPwToggles = initPasswordToggles;

  initPasswordToggles();

  // -------------------------------------------------------------------------
  // 2)  LOGIN ⇄ REGISTER  CARD FLIP
  // -------------------------------------------------------------------------
  const wrapper      = document.querySelector('.wrapper');
  const registerLink = document.querySelector('.register-link');
  const loginLink    = document.querySelector('.login-link');

  function switchForm(showRegister) {
    wrapper.classList.toggle('active', showRegister);

    // Reset every password field & its icons
    document.querySelectorAll('.password-input').forEach(input => {
      input.type = 'password';
      updatePasswordFieldUI(input);
      const btn  = input.parentElement.querySelector('.toggle-password');
      if (btn) {
        const icn = btn.querySelector('i');
        icn && icn.classList.replace('fa-eye-slash', 'fa-eye');
        btn.classList.remove('active');
      }
    });

    // re-trigger CSS animations cleanly
    document.querySelectorAll('.animation').forEach(el => {
      el.style.animation = 'none';
      void el.offsetHeight;
      el.style.animation = null;
    });

    setTimeout(initPasswordToggles, 700);
  }

  registerLink?.addEventListener('click', e => { e.preventDefault(); switchForm(true); });
  loginLink?.addEventListener('click',    e => { e.preventDefault(); switchForm(false); });

  // -------------------------------------------------------------------------
  // 3)  REGISTRATION  (auto-ID detection + AJAX post)
  // -------------------------------------------------------------------------
  const regIdInput       = document.getElementById('reg_id_number');
  const regUserTypeInput = document.querySelector('input[name="user_type"]');

  if (regIdInput && regUserTypeInput) {
    function updateRegFormat() {
      const v = regIdInput.value.trim();
      // Student-only registration
      regIdInput.pattern = '\\d{2}-\\d{5}';
      regIdInput.title   = 'Student ID format: xx-xxxxx';
      if (/^\d{2}-\d{5}$/.test(v)) {
        regUserTypeInput.value = 'student';
      }
    }
    regIdInput.addEventListener('input', updateRegFormat);
    regIdInput.addEventListener('blur',  updateRegFormat);
  }

  const regForm = document.getElementById('registrationForm');
  if (!regForm) {
    console.warn('[login.js] registrationForm not found');
  }
  if (regForm) {
    regForm.addEventListener('submit', async e => {
      e.preventDefault();

      // Parse Full Name into components
      const fullNameInput = document.getElementById('reg_full_name');
      const firstNameInput = document.getElementById('reg_first_name');
      const middleNameInput = document.getElementById('reg_middle_name');
      const lastNameInput = document.getElementById('reg_last_name');

      if (fullNameInput && firstNameInput && lastNameInput) {
          const full = fullNameInput.value.trim();
          
          // Reset hidden fields
          firstNameInput.value = '';
          lastNameInput.value = '';
          if (middleNameInput) middleNameInput.value = '';

          if (full.includes(',')) {
              // Format: Last Name, First Name Middle Name
              const commaParts = full.split(',').map(s => s.trim()).filter(s => s.length > 0);
              if (commaParts.length >= 1) {
                  lastNameInput.value = commaParts[0];
                  
                  if (commaParts.length >= 2) {
                      const firstMiddleParts = commaParts[1].split(/\s+/);
                      if (firstMiddleParts.length > 0) {
                          firstNameInput.value = firstMiddleParts[0];
                          if (middleNameInput) {
                              middleNameInput.value = firstMiddleParts.slice(1).join(' ');
                          }
                      }
                  }
              }
          } else {
              // Format: First Name Middle Name Last Name
              const parts = full.split(/\s+/);
              
              if (parts.length > 0) {
                  if (parts.length === 1) {
                      firstNameInput.value = parts[0];
                      lastNameInput.value = parts[0]; // Fallback
                      if (middleNameInput) middleNameInput.value = '';
                  } else {
                      // Assume last word is Last Name, first word is First Name
                      // Everything else is Middle Name
                      firstNameInput.value = parts[0];
                      lastNameInput.value = parts[parts.length - 1];
                      
                      if (middleNameInput) {
                          if (parts.length > 2) {
                              middleNameInput.value = parts.slice(1, parts.length - 1).join(' ');
                          } else {
                              middleNameInput.value = '';
                          }
                      }
                  }
              }
          }
      }

      const btn     = regForm.querySelector('button[type="submit"]');
      const spin    = btn.querySelector('.spinner-border');
      const txt     = btn.querySelector('.btn-text');
      spin.classList.remove('d-none');
      txt.textContent = 'Registering…';
      btn.disabled    = true;

      try {
        const res  = await fetch('/NewFolder/auth/process_registration.php', {
          method: 'POST',
          body:   new FormData(regForm),
          credentials: 'same-origin'
        });
        const text = await res.text();
        console.log('Registration response', { status: res.status, text });
        let data;
        try { data = JSON.parse(text); }
        catch (err) {
          console.error('Registration raw response:', text);
          throw new Error(text || 'Unexpected server response');
        }
        console.log('Registration parsed JSON:', data);
        const displayText = data.success
          ? (data.message || 'Registration successful')
          : (data.error || data.message || data.details || 'Registration failed');
        await Swal.fire({
          icon:  data.success ? 'success' : 'error',
          title: data.success ? 'Success' : 'Error',
          text:  displayText
        });
        if (data.success) regForm.reset();
      } catch (e) {
        console.error('Registration request error:', e);
        Swal.fire('Error', (e && e.message) ? e.message : 'Registration failed', 'error');
      } finally {
        spin.classList.add('d-none');
        txt.textContent = 'Register Account';
        btn.disabled    = false;
      }
    });
  }

  // -------------------------------------------------------------------------
  // 4)  LOGIN + OTP FLOW
  // -------------------------------------------------------------------------
  const loginForm = document.getElementById('loginForm');
  if (!loginForm) {
    console.warn('[login.js] loginForm not found');
  }

  loginForm?.addEventListener('submit', async e => {
    e.preventDefault();
    // Mark that we are attempting to login to handle potential session race conditions
    try { sessionStorage.setItem('loginAttempted', '1'); } catch {}

    const idVal = document.getElementById('login_id_number').value.trim();
    const pwd   = document.getElementById('login-password').value;
    // Only student ID remains; faculty use admin-provided usernames
    const isStudentId = /^\d{2}-\d{5}$/.test(idVal);
    const isAdmin  = !isStudentId;
    const endpoint = isAdmin
      ? '/NewFolder/auth/handle_login.php'
      : '/NewFolder/auth/process_login.php';
    const payload  = isAdmin
      ? { username: idVal, password: pwd }
      : { id_number: idVal, password: pwd };

    // Setup loading animation on the Login button
    const btn  = loginForm.querySelector('button[type="submit"]');
    const spin = btn ? btn.querySelector('.spinner-border') : null;
    const txt  = btn ? btn.querySelector('.btn-text') : null;
    if (btn && spin && txt) {
      spin.classList.remove('d-none');
      txt.textContent = 'Logging in…';
      btn.disabled = true;
    }

    try {
      const res  = await fetch(endpoint, {
        method:      'POST',
        credentials: 'include',
        headers:     { 'Content-Type': 'application/json' },
        body:        JSON.stringify(payload)
      });
      const text = await res.text();
      console.log('Login response', { endpoint, status: res.status, text });
      let data;
      try {
        data = JSON.parse(text);
      } catch (e) {
        console.error('Login raw response (non-JSON):', text);
        throw new Error(text || `HTTP ${res.status}`);
      }
      console.log('Login parsed JSON:', data);

      if (isAdmin) {
        if (data.success) {
          window.location.assign(data.redirect);
        } else {
          console.error('Admin login error payload:', data);
          const msg = data.message || data.error || data.details || 'Login failed';
          Swal.fire('Error', msg, 'error');
        }
      } else {
        if (data.otpRequired) {
          // Initialize OTP modal with server-provided timers then show it
          const otpModalEl = document.getElementById('otpModal');
          if (otpModalEl) {
            otpModalEl.dataset.mode = 'login';
          }
          try {
            const initDetail = {
              resend_in: parseInt((data.resend_in ?? 60), 10),
              expires_in: parseInt((data.expires_in ?? 600), 10),
              // use server-provided remaining resends if present; default 3
              resends_remaining: (data.resends_remaining !== undefined)
                ? parseInt(data.resends_remaining, 10)
                : 3
            };
            window.dispatchEvent(new CustomEvent('otp-init', { detail: initDetail }));
          } catch {}
          // Show OTP after brief loading animation
          setTimeout(() => {
            new bootstrap.Modal(document.getElementById('otpModal')).show();
          }, 400);
        } else if (data.success) {
          window.location.assign(data.redirect);
        } else {
          console.error('User login error payload:', data);
          const msg = data.message || data.error || data.details || 'Login failed';
          Swal.fire('Error', msg, 'error');
        }
      }
    } catch (err) {
      console.error('Login request error:', err);
      Swal.fire('Error', err && err.message ? err.message : 'Login request failed', 'error');
    } finally {
      if (btn && spin && txt) {
        spin.classList.add('d-none');
        txt.textContent = 'Login';
        btn.disabled = false;
      }
    }
  });


  // -------------------------------------------------------------------------
  // Move OTP modal outside wrapper so Bootstrap modal can display above all
  const otpModal = document.getElementById('otpModal');
  const normalizeBodyPadding = () => {
    try { document.body.style.paddingRight = '0px'; } catch {}
  };
  if (otpModal) {
    document.body.appendChild(otpModal);
    otpModal.addEventListener('show.bs.modal', normalizeBodyPadding);
    otpModal.addEventListener('shown.bs.modal', () => {
      normalizeBodyPadding();
      const input = document.getElementById('otpInput');
      input && input.focus();
      // Notify Alpine component to initialize resend timer UI
      try { window.dispatchEvent(new CustomEvent('otp-modal-shown')); } catch {}
    });
    otpModal.addEventListener('hidden.bs.modal', () => {
      try { document.body.style.paddingRight = ''; } catch {}
    });
  }

  // Move Force Change Password modal to body and init password toggles on show
  const forceChangeModal = document.getElementById('forceChangeModal');
  if (forceChangeModal) {
    document.body.appendChild(forceChangeModal);
    forceChangeModal.addEventListener('show.bs.modal', normalizeBodyPadding);
    forceChangeModal.addEventListener('shown.bs.modal', () => {
      normalizeBodyPadding();
      try { window.__initPwToggles && window.__initPwToggles(); } catch {}
      const input = document.getElementById('fc-new-password');
      input && input.focus();
    });
    forceChangeModal.addEventListener('hidden.bs.modal', () => {
      try { document.body.style.paddingRight = ''; } catch {}
    });
  }

  // Move Forgot Password modal to body and autofocus email when shown
  const forgotModal = document.getElementById('forgotPasswordModal');
  if (forgotModal) {
    document.body.appendChild(forgotModal);
    forgotModal.addEventListener('show.bs.modal', normalizeBodyPadding);
    forgotModal.addEventListener('shown.bs.modal', () => {
      normalizeBodyPadding();
      const email = forgotModal.querySelector('input[type="email"]');
      email && email.focus();
      // Also reset limits on modal open to ensure a clean flow
      try {
        fetch('/NewFolder/auth/forgot_password.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify({ action: 'restart_flow', reset_limits: true })
        }).then(r => r.text()).then(t => console.debug('[ForgotPW] restart_flow (modal):', t)).catch(()=>{});
      } catch {}
    });
    forgotModal.addEventListener('hidden.bs.modal', () => {
      try { document.body.style.paddingRight = ''; } catch {}
    });
  }

});
