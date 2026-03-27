<!-- Footer -->
<footer class="footer py-3">
    <div class="container text-center">
        <span class="text-white small">© <?php echo date('Y'); ?> Testbank. All rights reserved.</span>
    </div>
</footer>

<!-- Session Monitor -->
<!--
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Check session every 10 seconds
    setInterval(function() {
        fetch('/NewFolder/auth/session_ping.php', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (response.status === 401 || response.status === 403) {
                // Session invalid
                Swal.fire({
                    title: 'Session Terminated',
                    text: 'You have been logged out. This may be because you logged in on another device or your session expired.',
                    icon: 'warning',
                    confirmButtonText: 'Login Again',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then(() => {
                    window.location.href = '/NewFolder/login.php';
                });
            }
        })
        .catch(error => {
            // Network errors are ignored to avoid annoyance on temporary disconnects
            // console.warn('Session ping failed', error);
        });
    }, 10000);
});
</script>
-->