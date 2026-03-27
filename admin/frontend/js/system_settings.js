/**
 * System Settings JavaScript
 * Handles all functionality for the system settings page
 */

document.addEventListener('DOMContentLoaded', function () {
    initSessionSettingsForm();
    initSessionTimeoutLogic();
    // Sync inputs from backend on load
    try {
        fetch('/NewFolder/admin/backend/api/get_session_settings.php', {
            credentials: 'same-origin'
        })
            .then((res) => res.json())
            .then((data) => {
                if (!data || !data.success || !data.data) return;
                const d = data.data;
                const setVal = (id, v) => {
                    const el = document.getElementById(id);
                    if (el && v !== null && v !== undefined) el.value = String(v);
                };
                setVal('session_timeout_minutes', d.session_timeout_minutes);
                setVal(
                    'session_timeout_admin',
                    d.session_timeout_admin ?? d.session_timeout_minutes
                );
                setVal(
                    'session_timeout_faculty',
                    d.session_timeout_faculty ?? d.session_timeout_minutes
                );
                setVal(
                    'session_timeout_student',
                    d.session_timeout_student ?? d.session_timeout_minutes
                );
                if (window.SessionTimeoutConfig) {
                    window.SessionTimeoutConfig.timeoutMinutes =
                        d.session_timeout_admin ?? d.session_timeout_minutes;
                }
                // Trigger UI update for mutual exclusion
                updateSessionTimeoutUI();
            })
            .catch(() => {});
    } catch (_) {}

    // Populate Global settings fields
    try {
        fetch('/NewFolder/admin/backend/api/get_global_settings.php', {
            credentials: 'same-origin'
        })
            .then((res) => res.json())
            .then((data) => {
                if (!data || !data.success || !data.data) return;
                const d = data.data;
                const setVal = (id, v) => {
                    const el = document.getElementById(id);
                    if (el && v !== null && v !== undefined) el.value = String(v);
                };
                setVal('site_name', d.site_name);
                setVal('organization_name', d.organization_name);
                setVal('contact_email', d.contact_email);
            })
            .catch(() => {});
    } catch (_) {}

    // Initialize Tab Switching Logic
    initTabSwitching();

    // Populate Data & Backup settings fields
    try {
        fetch('/NewFolder/admin/backend/api/get_data_settings.php', { credentials: 'same-origin' })
            .then((res) => res.json())
            .then((data) => {
                if (!data || !data.success || !data.data) return;
                const d = data.data;
                const setVal = (id, v) => {
                    const el = document.getElementById(id);
                    if (el) el.value = String(v ?? '');
                };
                const setCheck = (id, v) => {
                    const el = document.getElementById(id);
                    if (el) el.checked = String(v) === '1';
                };
                setCheck('enable_auto_backup', d.enable_auto_backup);
                setVal('backup_frequency', d.backup_frequency);
                setVal('backup_retention', d.backup_retention);
                setVal('backup_format', d.backup_format);
                setCheck('annual_reset_enabled', d.annual_reset_enabled);
                setVal('annual_reset_date', d.annual_reset_date);
                const lastResetEl = document.getElementById('annual_last_reset_at');
                if (lastResetEl) lastResetEl.value = d.annual_last_reset_at || 'Never';
            })
            .catch(() => {});
    } catch (_) {}

    // Data & Backup: Auto-save settings
    // Logic moved to unified handler below


    // Populate email/SMTP settings fields
    try {
        fetch('/NewFolder/admin/backend/api/get_email_settings.php', { credentials: 'same-origin' })
            .then((res) => res.json())
            .then((data) => {
                if (!data || !data.success || !data.data) return;
                const d = data.data;
                const setVal = (id, v) => {
                    const el = document.getElementById(id);
                    if (el) el.value = String(v ?? '');
                };
                setVal('smtp_host', d.smtp_host);
                setVal('smtp_port', d.smtp_port);
                const secureEl = document.getElementById('smtp_secure');
                if (secureEl && d.smtp_secure) {
                    secureEl.value = String(d.smtp_secure);
                }
                setVal('smtp_username', d.smtp_username);
                // Only set password if DB has it (avoid leaking code-config password)
                if (d.smtp_password) {
                    setVal('smtp_password', d.smtp_password);
                }
                // Optional fields if present
                const fromEmailEl = document.getElementById('from_email');
                const fromNameEl = document.getElementById('from_name');
                if (fromEmailEl) fromEmailEl.value = String(d.from_email ?? '');
                if (fromNameEl) fromNameEl.value = String(d.from_name ?? '');
            })
            .catch(() => {});
    } catch (_) {}

    // Data & Backup: Auto-save settings
    const autoSaveDataSettings = (silent = false) => {
        const payload = {
            tab: 'data',
            enable_auto_backup: document.getElementById('enable_auto_backup')?.checked ? '1' : '0',
            backup_frequency: document.getElementById('backup_frequency')?.value || 'daily',
            backup_retention: document.getElementById('backup_retention')?.value || '30',
            backup_format: document.getElementById('backup_format')?.value || 'sql',
            annual_reset_enabled: document.getElementById('annual_reset_enabled')?.checked ? '1' : '0',
            annual_reset_date: document.getElementById('annual_reset_date')?.value || ''
        };
        fetch('/NewFolder/admin/backend/system_settings_backend.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        })
        .then((r) => r.json())
        .then((res) => {
            if (!silent) {
                showNotification(
                    res && res.success ? 'success' : 'error',
                    res && res.success
                        ? 'Settings saved automatically'
                        : res && res.message
                          ? res.message
                          : 'Failed to save settings'
                );
            }
        })
        .catch(() => {
            if (!silent) showNotification('error', 'Network error while saving data settings');
        });
    };

    ['enable_auto_backup', 'backup_frequency', 'backup_retention', 'backup_format', 'annual_reset_enabled', 'annual_reset_date'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            // Use 'change' event: fires on blur for text/number inputs only if value changed,
            // and immediately for checkboxes/selects.
            el.addEventListener('change', () => autoSaveDataSettings(false));
        }
    });

    // Manual Save Button Handler
    const btnSaveDataSettings = document.getElementById('btnSaveDataSettings');
    if (btnSaveDataSettings) {
        btnSaveDataSettings.addEventListener('click', () => autoSaveDataSettings(false));
    }

    try {
        const runResetBtn = document.getElementById('runAnnualReset');
        if (runResetBtn) {
            runResetBtn.addEventListener('click', async function () {
                const { value: confirmText } = await Swal.fire({
                    title: '⚠️ Annual Data Reset',
                    html: `
                        <div class="text-start alert alert-danger">
                            <h6 class="fw-bold"><i class="fas fa-exclamation-triangle me-2"></i>Warning: This is destructive!</h6>
                            <p class="mb-2">This action will <strong>DELETE</strong> the following data to prepare for a new year:</p>
                            <ul class="small mb-3">
                                <li>All Student Course Enrollments</li>
                                <li>All Class Schedules & Sections</li>
                                <li>All Exam Attempts & Answers</li>
                                <li>All Student Violation Records</li>
                                <li>All Notifications</li>
                            </ul>
                            <p class="mb-0 fw-bold">Faculty accounts, Student accounts, and Course Subjects will be PRESERVED.</p>
                        </div>
                        <p>Type <strong>RESET</strong> below to confirm:</p>
                    `,
                    input: 'text',
                    inputPlaceholder: 'Type RESET',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Wipe Data',
                    confirmButtonColor: '#d33',
                    cancelButtonText: 'Cancel',
                    showLoaderOnConfirm: true,
                    preConfirm: (text) => {
                        if (text !== 'RESET') {
                            Swal.showValidationMessage('You must type RESET exactly.');
                            return false;
                        }
                        return fetch('/NewFolder/admin/backend/api/perform_annual_reset.php', {
                            method: 'POST',
                            headers: { 
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': CSRF_TOKEN
                            },
                            credentials: 'same-origin'
                        })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error(response.statusText);
                            }
                            return response.json();
                        })
                        .catch(error => {
                            Swal.showValidationMessage(`Request failed: ${error}`);
                        });
                    },
                    allowOutsideClick: () => !Swal.isLoading()
                });

                if (confirmText && confirmText.success) {
                    const res = confirmText;
                    const lastResetEl = document.getElementById('annual_last_reset_at');
                    if (lastResetEl) lastResetEl.value = res.reset_at || 'Just now';
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Annual Reset Complete',
                        text: 'System data has been reset for the new academic year. A safety backup was created.',
                    });
                    
                    // Refresh backup list
                    loadBackups();
                } else if (confirmText && !confirmText.success) {
                    Swal.fire('Error', confirmText.message || 'Reset failed', 'error');
                }
            });
        }
        
        // Manual Backup Handler
        const runBackupBtn = document.getElementById('btnRunManualBackup');
        if (runBackupBtn) {
            runBackupBtn.addEventListener('click', function() {
                const originalText = this.innerHTML;
                this.disabled = true;
                this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Backing up...';
                
                fetch('/NewFolder/admin/backend/api/perform_backup.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    credentials: 'same-origin'
                })
                .then(r => r.json())
                .then(res => {
                    if (res && res.success) {
                        showNotification('success', 'Backup created successfully');
                        // Instant update if file data returned
                        if (res.file) {
                            const tbody = document.getElementById('backupListBody');
                            if (tbody) {
                                // Remove "No backups" or error/loading message if exists
                                const placeholder = tbody.querySelector('tr > td[colspan]');
                                if (placeholder) {
                                    tbody.removeChild(placeholder.parentElement);
                                }
                                
                                const newRow = `
                                    <tr class="table-success">
                                        <td><i class="fas fa-database text-secondary me-2"></i>${res.file.filename}</td>
                                        <td>${res.file.date}</td>
                                        <td>${res.file.size}</td>
                                        <td>
                                            <a href="${res.file.download_url}" class="btn btn-sm btn-outline-primary" target="_blank" title="Download">
                                                <i class="fas fa-download"></i>
                                            </a>
                                            <button class="btn btn-sm btn-outline-danger ms-1 btn-restore" data-filename="${res.file.filename}" title="Restore">
                                                <i class="fas fa-trash-restore"></i>
                                            </button>
                                        </td>
                                    </tr>
                                `;
                                tbody.insertAdjacentHTML('afterbegin', newRow);
                                // Remove highlight class after 2 seconds
                                setTimeout(() => {
                                    const tr = tbody.querySelector('tr.table-success');
                                    if(tr) tr.classList.remove('table-success');
                                }, 2000);
                            }
                        } else {
                            loadBackups(true); // Silent refresh fallback
                        }
                    } else {
                        showNotification('error', res && res.message ? res.message : 'Backup failed');
                    }
                })
                .catch(() => {
                    showNotification('error', 'Network error while performing backup');
                })
                .finally(() => {
                    this.disabled = false;
                    this.innerHTML = originalText;
                });
            });
        }
        
        // Load Backups Function
        function loadBackups(silent = false) {
            const tbody = document.getElementById('backupListBody');
            if (!tbody) return;
            
            if (!silent) {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">Loading...</td></tr>';
            }
            
            fetch('/NewFolder/admin/backend/api/get_backups.php', {
                method: 'GET',
                headers: { 
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
                .then(r => {
                    if (!r.ok) {
                        throw new Error(`HTTP ${r.status}: ${r.statusText}`);
                    }
                    return r.json();
                })
                .then(res => {
                    if (res && res.success && Array.isArray(res.backups)) {
                        if (res.backups.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No backups found</td></tr>';
                            return;
                        }
                        
                        tbody.innerHTML = res.backups.map(file => `
                            <tr>
                                <td><i class="fas fa-database text-secondary me-2"></i>${file.filename}</td>
                                <td>${file.date}</td>
                                <td>${file.size}</td>
                                <td>
                                    <a href="${file.download_url}" class="btn btn-sm btn-outline-primary" target="_blank" title="Download">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <button class="btn btn-sm btn-outline-danger ms-1 btn-restore" data-filename="${file.filename}" title="Restore">
                                        <i class="fas fa-trash-restore"></i>
                                    </button>
                                </td>
                            </tr>
                        `).join('');
                    } else {
                        console.error('Backup load failed:', res);
                        tbody.innerHTML = `<tr><td colspan="4" class="text-center text-danger">Failed to load backups: ${res.message || 'Unknown error'}</td></tr>`;
                    }
                })
                .catch(err => {
                    console.error('Network error loading backups:', err);
                    tbody.innerHTML = `<tr><td colspan="4" class="text-center text-danger">Error: ${err.message}</td></tr>`;
                });
        }
        
        // Restore Handler (Event Delegation)
        const backupListBody = document.getElementById('backupListBody');
        if (backupListBody) {
            backupListBody.addEventListener('click', async function(e) {
                const btn = e.target.closest('.btn-restore');
                if (!btn) return;
                
                const filename = btn.dataset.filename;
                if (!filename) return;
                
                const { value: confirmText } = await Swal.fire({
                    title: '⚠️ Restore System Backup?',
                    html: `
                        <div class="text-start alert alert-warning">
                            <p class="mb-2">You are about to restore the database from backup: <strong>${filename}</strong></p>
                            <p class="mb-0">Current data will be replaced. This cannot be undone!</p>
                        </div>
                        <p>Type <strong>RESTORE</strong> to confirm:</p>
                    `,
                    input: 'text',
                    inputPlaceholder: 'Type RESTORE',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Restore System',
                    confirmButtonColor: '#d33',
                    showLoaderOnConfirm: true,
                    preConfirm: (text) => {
                        if (text !== 'RESTORE') {
                            Swal.showValidationMessage('You must type RESTORE exactly.');
                            return false;
                        }
                        return fetch('/NewFolder/admin/backend/api/perform_restore.php', {
                            method: 'POST',
                            headers: { 
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': CSRF_TOKEN
                            },
                            credentials: 'same-origin',
                            body: JSON.stringify({ filename: filename, csrf_token: CSRF_TOKEN })
                        })
                        .then(r => {
                            if (!r.ok) throw new Error(r.statusText);
                            return r.json();
                        })
                        .then(res => {
                            if (!res.success) throw new Error(res.message);
                            return res;
                        })
                        .catch(error => {
                            Swal.showValidationMessage(`Restore failed: ${error.message}`);
                        });
                    }
                });

                if (confirmText) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Restoration Complete',
                        text: 'The system has been restored successfully. Please log in again.',
                        confirmButtonText: 'Log Out & Reload'
                    }).then(() => {
                        window.location.reload();
                    });
                }
            });
        }
        
        // Initial load if table exists
        if (document.getElementById('backupTable')) {
            loadBackups();
        }

    } catch (_) {}

    // SMTP Password Activation Logic
    try {
        const toggleSwitch = document.getElementById('smtp_password_toggle');
        const inp = document.getElementById('smtp_password');
        const eyeBtn = document.getElementById('toggleSmtpPassword');

        if (toggleSwitch && inp) {
            toggleSwitch.addEventListener('change', function () {
                const isChecked = this.checked;
                inp.disabled = !isChecked;
                
                if (isChecked) {
                    // Enabled: show eye button
                    if (eyeBtn) eyeBtn.classList.remove('d-none');
                } else {
                    // Disabled: hide eye button and mask password
                    if (eyeBtn) eyeBtn.classList.add('d-none');
                    inp.type = 'password';
                    if (eyeBtn) eyeBtn.innerHTML = '<i class="fas fa-eye"></i>';
                }
            });
        }
        
        // Handle Eye Button Toggle
        if (eyeBtn && inp) {
            eyeBtn.addEventListener('click', function() {
                if (inp.type === 'password') {
                    inp.type = 'text';
                    this.innerHTML = '<i class="fas fa-eye-slash"></i>';
                } else {
                    inp.type = 'password';
                    this.innerHTML = '<i class="fas fa-eye"></i>';
                }
            });
        }
    } catch (_) {}

    // Notify Super Admin about timeout change
    try {
        const notifyBtn = document.getElementById('notifySuperAdminTimeout');
        if (notifyBtn) {
            notifyBtn.addEventListener('click', async function () {
                const currentVal =
                    parseInt(
                        document.getElementById('session_timeout_super_admin_display')?.value ||
                            '0',
                        10
                    ) || null;

                if (typeof Swal !== 'undefined') {
                    const { value: formValues } = await Swal.fire({
                        title: 'Notify Super Admin',
                        html:
                            '<input id="swalSuggested" type="number" min="1" max="1440" step="1" class="swal2-input" placeholder="Suggested minutes (optional)">' +
                            '<textarea id="swalReason" class="swal2-textarea" placeholder="Reason (required)"></textarea>',
                        focusConfirm: false,
                        showCancelButton: true,
                        confirmButtonText: 'Send Request',
                        preConfirm: () => {
                            const suggestedRaw = document.getElementById('swalSuggested').value;
                            const reason = (
                                document.getElementById('swalReason').value || ''
                            ).trim();
                            if (!reason) {
                                Swal.showValidationMessage('Please provide a brief reason.');
                                return false;
                            }
                            const suggested =
                                suggestedRaw === '' ? null : parseInt(suggestedRaw, 10);
                            if (
                                suggested !== null &&
                                (!Number.isInteger(suggested) || suggested < 1 || suggested > 1440)
                            ) {
                                Swal.showValidationMessage(
                                    'Suggested minutes must be a whole number between 1 and 1440.'
                                );
                                return false;
                            }
                            return { suggested, reason };
                        }
                    });

                    if (!formValues) return;

                    const payload = {
                        action: 'notify_super_admin_timeout',
                        current_value: currentVal,
                        suggested_minutes: formValues.suggested,
                        reason: formValues.reason,
                        tab: 'account'
                    };

                    fetch('/NewFolder/admin/backend/system_settings_backend.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        body: JSON.stringify(payload)
                    })
                        .then((r) => r.json())
                        .then((res) => {
                            if (res && res.success) {
                                showNotification(
                                    'success',
                                    'Your request was sent to Super Admin.'
                                );
                            } else {
                                showNotification(
                                    'error',
                                    res && res.message
                                        ? res.message
                                        : 'Unable to send notification.'
                                );
                            }
                        })
                        .catch(() =>
                            showNotification('error', 'Network error while sending notification')
                        );
                }
            });
        }
    } catch (_) {}

    // Global Settings: save settings
    try {
        const saveGlobalBtn = document.getElementById('saveGlobalSettings');
        if (saveGlobalBtn) {
            saveGlobalBtn.addEventListener('click', function () {
                const payload = {
                    tab: 'global',
                    site_name: document.getElementById('site_name')?.value || '',
                    organization_name: document.getElementById('organization_name')?.value || '',
                    contact_email: document.getElementById('contact_email')?.value || '',
                    timezone: document.getElementById('timezone')?.value || 'Asia/Manila'
                };

                // Optimistic UI Update
                showNotification('success', 'Global settings saved successfully');

                // Trigger immediate notification fetch
                if (window.NotificationManager && typeof window.NotificationManager.fetchNotifications === 'function') {
                    window.NotificationManager.fetchNotifications(true);
                }
                
                const siteName = (payload.site_name || '').trim();
                const brandEl =
                    document.getElementById('adminNavbarBrand') ||
                    document.querySelector('.navbar-brand.text-white');
                
                // Store old value for revert
                const oldSiteName = brandEl ? brandEl.textContent : '';

                if (brandEl && siteName) {
                    brandEl.textContent = siteName + ' - Admin';
                }

                // Broadcast to other tabs/scripts immediately
                try {
                    window.dispatchEvent(
                        new CustomEvent('siteNameUpdated', {
                            detail: { site_name: siteName }
                        })
                    );
                    localStorage.setItem('site_name', siteName);
                    if (window.BroadcastChannel) {
                        const bc = new BroadcastChannel('siteBrand');
                        bc.postMessage({ site_name: siteName });
                    }
                } catch (e) {
                    console.error('Error broadcasting site name update:', e);
                }

                fetch('/NewFolder/admin/backend/system_settings_backend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                })
                    .then((r) => r.json())
                    .then((res) => {
                        if (!res || !res.success) {
                            // Revert on failure
                            if (brandEl && oldSiteName) brandEl.textContent = oldSiteName;
                            showNotification(
                                'error',
                                res && res.message ? res.message : 'Failed to save global settings'
                            );
                        }
                    })
                    .catch(() => {
                        // Revert on error
                        if (brandEl && oldSiteName) brandEl.textContent = oldSiteName;
                        showNotification('error', 'Network error while saving global settings');
                    });
            });
        }
    } catch (_) {}

    // Email Settings: save settings
    try {
        const saveEmailBtn = document.getElementById('saveEmailSettings');
        if (saveEmailBtn) {
            saveEmailBtn.addEventListener('click', function () {
                const payload = {
                    tab: 'email',
                    smtp_host: document.getElementById('smtp_host')?.value || '',
                    smtp_port: parseInt(document.getElementById('smtp_port')?.value || '587', 10),
                    smtp_secure: document.getElementById('smtp_secure')?.value || 'tls',
                    smtp_username: document.getElementById('smtp_username')?.value || '',
                    smtp_password: document.getElementById('smtp_password')?.value || '',
                    smtp_auth: document.getElementById('smtp_auth')?.checked ? '1' : '0'
                };

                // Optimistic Success Message
                showNotification('success', 'Email settings saved successfully');

                // Trigger immediate notification fetch
                if (window.NotificationManager && typeof window.NotificationManager.fetchNotifications === 'function') {
                    window.NotificationManager.fetchNotifications(true);
                }

                fetch('/NewFolder/admin/backend/system_settings_backend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                })
                    .then((r) => r.json())
                    .then((res) => {
                        if (!res || !res.success) {
                            showNotification(
                                'error',
                                res && res.message ? res.message : 'Failed to save email settings'
                            );
                        }
                    })
                    .catch(() =>
                        showNotification('error', 'Network error while saving email settings')
                    );
            });
        }
        const toggleSmtpPwBtn = document.getElementById('toggleSmtpPassword');
        if (toggleSmtpPwBtn) {
            toggleSmtpPwBtn.addEventListener('click', function () {
                const inp = document.getElementById('smtp_password');
                if (!inp) return;
                const isPw = inp.getAttribute('type') === 'password';
                inp.setAttribute('type', isPw ? 'text' : 'password');
                const icon = this.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-eye');
                    icon.classList.toggle('fa-eye-slash');
                }
            });
        }
        
        // SMTP Activate Password Button Logic
        const activateSmtpPwBtn = document.getElementById('btnActivateSmtpPass');
        if (activateSmtpPwBtn) {
            activateSmtpPwBtn.addEventListener('click', function () {
                const inp = document.getElementById('smtp_password');
                const toggleBtn = document.getElementById('toggleSmtpPassword');
                if (inp) {
                    inp.disabled = false;
                    inp.focus();
                }
                this.classList.add('d-none');
                if (toggleBtn) {
                    toggleBtn.classList.remove('d-none');
                }
            });
        }
    } catch (_) {}

    // Restore Defaults
    try {
        const restoreBtn = document.getElementById('btnRestoreDefaults');
        if (restoreBtn) {
            restoreBtn.addEventListener('click', function () {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Restore Defaults?',
                        text: 'This will revert settings to their default values. Continue?',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, restore',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            performRestore();
                        }
                    });
                } else {
                    if (confirm('Restore settings to defaults?')) {
                        performRestore();
                    }
                }
            });
        }

        function performRestore() {
            fetch('/NewFolder/admin/backend/api/restore_defaults.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ scope: 'all' })
            })
                .then((r) => r.json())
                .then((res) => {
                    if (res && res.success) {
                        showNotification('success', 'Settings restored to defaults');
                        setTimeout(() => window.location.reload(), 1500);
                    } else {
                        showNotification(
                            'error',
                            res && res.message ? res.message : 'Failed to restore defaults'
                        );
                    }
                })
                .catch(() => showNotification('error', 'Network error while restoring defaults'));
        }
    } catch (_) {}
});

/**
 * Initialize form submission handlers
 */
function initSessionTimeoutLogic() {
    const globalInput = document.getElementById('session_timeout_minutes');
    const adminInput = document.getElementById('session_timeout_admin');
    const facultyInput = document.getElementById('session_timeout_faculty');
    const studentInput = document.getElementById('session_timeout_student');

    if (!globalInput || !adminInput || !facultyInput || !studentInput) return;

    const roleInputs = [adminInput, facultyInput, studentInput];

    // Expose update function globally or attached to window for fetch callback
    window.updateSessionTimeoutUI = function() {
        const globalVal = parseInt(globalInput.value, 10) || 0;
        const roleVals = roleInputs.map(input => parseInt(input.value, 10) || 0);
        const hasRoleSet = roleVals.some(val => val > 0);

        if (globalVal > 0) {
            // Global is set: Disable roles
            roleInputs.forEach(input => {
                input.disabled = true;
                input.title = "Set Global Session Timeout to 0 to enable this field.";
            });
            globalInput.disabled = false;
            globalInput.removeAttribute('title');
        } else if (hasRoleSet) {
            // Roles are set: Disable global
            globalInput.disabled = true;
            globalInput.title = "Set all role-specific timeouts to 0 to enable this field.";
            roleInputs.forEach(input => {
                input.disabled = false;
                input.removeAttribute('title');
            });
        } else {
            // Neither set: Enable all
            globalInput.disabled = false;
            globalInput.removeAttribute('title');
            roleInputs.forEach(input => {
                input.disabled = false;
                input.removeAttribute('title');
            });
        }
    };

    // Attach listeners
    globalInput.addEventListener('input', window.updateSessionTimeoutUI);
    roleInputs.forEach(input => input.addEventListener('input', window.updateSessionTimeoutUI));
}

function initSessionSettingsForm() {
    const form = document.getElementById('sessionSettingsForm');
    if (!form) return;

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        saveSessionSettings(event.currentTarget);
    });
}

async function saveSessionSettings(form) {
    const submitButton =
        document.querySelector(`button[type="submit"][form="${form.id}"]`) ||
        document.querySelector(`input[type="submit"][form="${form.id}"]`) ||
        form.querySelector('button[type="submit"], input[type="submit"]');

    if (submitButton) {
        submitButton.disabled = true;
    }

    const timeouts = {
        session_timeout_minutes: readTimeoutValue('session_timeout_minutes'),
        session_timeout_admin: readTimeoutValue('session_timeout_admin'),
        session_timeout_faculty: readTimeoutValue('session_timeout_faculty'),
        session_timeout_student: readTimeoutValue('session_timeout_student')
    };

    const invalidFields = [];
    const friendlyNames = {
        'session_timeout_minutes': 'Global Session Timeout',
        'session_timeout_admin': 'Admin Session Timeout',
        'session_timeout_faculty': 'Faculty Session Timeout',
        'session_timeout_student': 'Student Session Timeout'
    };

    Object.keys(timeouts).forEach(key => {
        if (timeouts[key] === null) {
            invalidFields.push(friendlyNames[key] || key);
        }
    });

    if (invalidFields.length > 0) {
        showNotification('error', 'Invalid values for: ' + invalidFields.join(', ') + '. Must be 0 (disabled) or 1-1440.');
        if (submitButton) {
            submitButton.disabled = false;
        }
        return;
    }

    // Optimistic UI Update: Show success immediately
    showNotification('success', 'Session timeout settings saved.');

    // Trigger immediate notification fetch
    if (window.NotificationManager && typeof window.NotificationManager.fetchNotifications === 'function') {
        window.NotificationManager.fetchNotifications(true);
    }

    // If the session-timeout script is present, update its runtime config for admin pages immediately
    try {
        if (window.SessionTimeoutConfig) {
            // Pick the role-specific value for current page (admin settings page -> admin)
            window.SessionTimeoutConfig.timeoutMinutes =
                timeouts.session_timeout_admin || timeouts.session_timeout_minutes;
            if (typeof window.SessionTimeoutUpdate === 'function') {
                window.SessionTimeoutUpdate(window.SessionTimeoutConfig.timeoutMinutes);
            }
        }
    } catch (_) {}

    const payload = {
        tab: 'account',
        ...timeouts
    };

    try {
        const response = await fetch('/NewFolder/admin/backend/system_settings_backend.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        let result = {};
        try {
            result = await response.json();
        } catch (parseError) {
            // Ignore JSON parse error; response will be handled below
        }

        if (!response.ok || !result.success) {
            const message =
                result && result.message ? result.message : 'Failed to save session settings.';
            throw new Error(message);
        }

        // Reflect the saved values in the inputs (redundant if user didn't change them, but ensures sync)
        try {
            document.getElementById('session_timeout_minutes').value = String(
                timeouts.session_timeout_minutes
            );
            document.getElementById('session_timeout_admin').value = String(
                timeouts.session_timeout_admin
            );
            document.getElementById('session_timeout_faculty').value = String(
                timeouts.session_timeout_faculty
            );
            document.getElementById('session_timeout_student').value = String(
                timeouts.session_timeout_student
            );
        } catch (_) {}

    } catch (error) {
        showNotification(
            'error',
            error.message || 'An unexpected error occurred while saving settings.'
        );
        // Optionally revert UI changes here if needed, but for inputs it's tricky as user might have continued editing.
        // The error notification is usually sufficient.
    } finally {
        if (submitButton) {
            submitButton.disabled = false;
        }
    }
}

function readTimeoutValue(fieldId) {
    const input = document.getElementById(fieldId);
    if (!input) {
        return null;
    }

    // If input is disabled, treat it as 0 (not set)
    if (input.disabled) {
        return 0;
    }

    // Treat empty as 0 (disabled)
    if (input.value.trim() === '') {
        return 0;
    }

    const value = parseInt(input.value, 10);
    // Allow 0 (disabled) or 1-1440 range
    if (Number.isNaN(value) || (value !== 0 && (value < 1 || value > 1440))) {
        return null;
    }

    return value;
}

function initThemeSwitcher() {
    const lightTheme = document.getElementById('lightTheme');
    const darkTheme = document.getElementById('darkTheme');
    const autoTheme = document.getElementById('autoTheme');

    if (lightTheme && darkTheme && autoTheme) {
        // Check for saved theme preference
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            darkTheme.checked = true;
            document.documentElement.setAttribute('data-bs-theme', 'dark');
        } else if (savedTheme === 'light') {
            lightTheme.checked = true;
            document.documentElement.setAttribute('data-bs-theme', 'light');
        } else if (savedTheme === 'auto') {
            autoTheme.checked = true;
            setAutoTheme();
        }

        // Add event listeners for theme changes
        lightTheme.addEventListener('change', function () {
            if (this.checked) {
                document.documentElement.setAttribute('data-bs-theme', 'light');
                localStorage.setItem('theme', 'light');
            }
        });

        darkTheme.addEventListener('change', function () {
            if (this.checked) {
                document.documentElement.setAttribute('data-bs-theme', 'dark');
                localStorage.setItem('theme', 'dark');
            }
        });

        autoTheme.addEventListener('change', function () {
            if (this.checked) {
                localStorage.setItem('theme', 'auto');
                setAutoTheme();
            }
        });
    }
}

/**
 * Set theme based on system preference
 */
function setAutoTheme() {
    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        document.documentElement.setAttribute('data-bs-theme', 'dark');
    } else {
        document.documentElement.setAttribute('data-bs-theme', 'light');
    }

    // Listen for changes in system theme
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
        if (localStorage.getItem('theme') === 'auto') {
            document.documentElement.setAttribute('data-bs-theme', e.matches ? 'dark' : 'light');
        }
    });
}

/**
 * Initialize restore confirmation functionality
 */
function initRestoreConfirmation() {
    const confirmRestoreInput = document.getElementById('confirmRestore');
    const executeRestoreBtn = document.getElementById('executeRestoreBtn');

    if (confirmRestoreInput && executeRestoreBtn) {
        confirmRestoreInput.addEventListener('input', function () {
            executeRestoreBtn.disabled = this.value !== 'RESTORE';
        });

        executeRestoreBtn.addEventListener('click', function () {
            if (confirmRestoreInput.value === 'RESTORE') {
                restoreDatabase();
            }
        });
    }
}

/**
 * Initialize file upload previews
 */
function initFileUploadPreviews() {
    // Logo upload preview
    const logoUpload = document.getElementById('logoUpload');
    if (logoUpload) {
        logoUpload.addEventListener('change', function () {
            previewImage(this, this.previousElementSibling.querySelector('img'));
        });
    }

    // Favicon upload preview
    const faviconUpload = document.getElementById('faviconUpload');
    if (faviconUpload) {
        faviconUpload.addEventListener('change', function () {
            previewImage(this, this.previousElementSibling.querySelector('img'));
        });
    }

    // Background upload preview
    const backgroundUpload = document.getElementById('backgroundUpload');
    if (backgroundUpload) {
        backgroundUpload.addEventListener('change', function () {
            previewImage(this, this.previousElementSibling.querySelector('img'));
        });
    }
}

/**
 * Preview an uploaded image
 */
function previewImage(input, imgElement) {
    if (input.files && input.files[0] && imgElement) {
        const reader = new FileReader();

        reader.onload = function (e) {
            imgElement.src = e.target.result;
        };

        reader.readAsDataURL(input.files[0]);
    }
}

/**
 * Show notification using SweetAlert2
 */
function showNotification(type, message) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: type,
            title: message,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    } else {
        // Fallback to alert if SweetAlert2 is not available
        alert(message);
    }
}

/**
 * Get current date string in YYYY-MM-DD format
 */
function getCurrentDateString() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

/**
 * Initialize Tab Switching Logic
 */
function initTabSwitching() {
    const tabOrder = ['global', 'auth-session', 'email-smtp', 'data-backup'];
    let currentTabIndex = 0;

    const navLinks = document.querySelectorAll('.nav-link, .settings-nav-link');
    const tabContents = document.querySelectorAll('.settings-tab-content');

    function showTab(tabId, forceDirection = null) {
        const targetId = tabId.replace('#', '');
        const newIndex = tabOrder.indexOf(targetId);

        if (newIndex === -1) return;

        const newTab = document.getElementById(targetId);

        if (!newTab) return;

        // Update active states immediately
        updateActiveStates(targetId);

        // Hide all tabs immediately
        tabContents.forEach(tab => {
            tab.style.cssText = 'display: none !important; opacity: 0; transition: none !important;';
            tab.classList.remove('slide-in-left', 'slide-in-right', 'slide-out-left', 'slide-out-right', 'animate__animated');
        });

        // Show new tab immediately
        newTab.style.cssText = 'display: block !important; opacity: 1; transition: none !important;';

        currentTabIndex = newIndex;

        // Update URL hash without scrolling
        if (window.history.pushState) {
            window.history.pushState(null, null, '#' + targetId);
        } else {
            window.location.hash = targetId;
        }
    }

    function updateActiveStates(targetId) {
        navLinks.forEach((link) => {
            const href = (link.getAttribute('href') || '').replace('#', '');
            const dataTarget = link.getAttribute('data-target');
            if (href === targetId || dataTarget === targetId) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });
    }

    navLinks.forEach((link) => {
        link.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (href && href.startsWith('#')) {
                e.preventDefault();
                showTab(href);
            }
        });
    });

    // Mobile select change
    const tabSelect = document.getElementById('settings-tab-select');
    if (tabSelect) {
        tabSelect.addEventListener('change', function () {
            showTab('#' + this.value);
        });
    }

    // Initial tab based on hash
    const initialHash =
        window.location.hash && tabOrder.includes(window.location.hash.replace('#', ''))
            ? window.location.hash
            : '#global';
    showTab(initialHash);
}
