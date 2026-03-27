<?php
// Determine active session cookie without forcing a new name unnecessarily
$cookieName = null;
$cookiePath = '/';
if (isset($_COOKIE['admin_session'])) {
    $cookieName = 'admin_session';
    $cookiePath = '/';
} elseif (isset($_COOKIE['super_session'])) {
    $cookieName = 'super_session';
    $cookiePath = '/';
} elseif (isset($_COOKIE['user_session'])) {
    $cookieName = 'user_session';
    $cookiePath = '/';
} elseif (isset($_COOKIE['PHPSESSID'])) {
    // Default PHP session cookie; keep default name
    $cookieName = 'PHPSESSID';
}

// Attach to the correct session (only set session_name for non-default names)
if ($cookieName && $cookieName !== 'PHPSESSID') {
    session_name($cookieName);
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Unset all session variables
$_SESSION = [];

// Remove known session cookies defensively across common paths
$expire = time() - 3600;
// For detected cookie with its known path
if ($cookieName && $cookieName !== 'PHPSESSID') {
    setcookie($cookieName, '', $expire, $cookiePath);
}

// Attempt deletion for all potential session cookies and paths
$paths = ['/', '/NewFolder', '/NewFolder/admin', '/NewFolder/super_admin'];
$names = ['user_session', 'PHPSESSID', 'admin_session', 'super_session'];
foreach ($names as $n) {
    if (isset($_COOKIE[$n])) {
        foreach ($paths as $p) {
            setcookie($n, '', $expire, $p);
        }
    }
}

// Destroy the session
session_destroy();

// Check if this is an AJAX request
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') ||
          (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

// Define login URL
$loginUrl = '/NewFolder/auth/login.php';

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'redirect' => $loginUrl]);
    exit;
}

// Render a cleanup page to clear client-side storage before redirecting
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Logging out...</title>
    <script>
        let savedTheme = null;
        let savedCreateDraft = null;
        const savedEditDrafts = {};
        try {
            savedTheme = localStorage.getItem('theme');
            savedCreateDraft = localStorage.getItem('exam-modal-draft');
            for (let i = 0; i < localStorage.length; i++) {
                const key = localStorage.key(i);
                if (!key) continue;
                if (key === 'exam-edit-steps-draft' || key.indexOf('exam-edit-steps-draft:') === 0) {
                    savedEditDrafts[key] = localStorage.getItem(key);
                }
            }
        } catch (e) {
            console.error('Error reading storage before clearing:', e);
        }

        try {
            localStorage.clear();
            sessionStorage.clear();
        } catch (e) {
            console.error('Error clearing storage:', e);
        }

        try {
            if (savedTheme) {
                localStorage.setItem('theme', savedTheme);
            }
            if (savedCreateDraft) {
                localStorage.setItem('exam-modal-draft', savedCreateDraft);
            }
            Object.keys(savedEditDrafts).forEach(function (k) {
                const v = savedEditDrafts[k];
                if (v !== null && typeof v !== 'undefined') {
                    localStorage.setItem(k, v);
                }
            });
        } catch (e) {
            console.error('Error restoring persisted storage after clearing:', e);
        }

        window.location.replace(<?php echo json_encode($loginUrl); ?>);
    </script>
</head>
<body>
    <p style="font-family: sans-serif; text-align: center; margin-top: 50px; color: #666;">Logging out...</p>
    <noscript>
        <meta http-equiv="refresh" content="0;url=<?php echo htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8'); ?>">
    </noscript>
</body>
</html>
<?php
exit;
?>
