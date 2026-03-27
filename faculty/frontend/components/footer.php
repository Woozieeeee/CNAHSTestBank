<!-- Footer -->
<footer class="footer py-3">
    <div class="container text-center">
        <span class="text-white small">© <?php echo date('Y'); ?> Testbank. All rights reserved.</span>
    </div>
</footer>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Ensure footer visibility and clean up stuck modal states
    const footer = document.querySelector('.footer');
    if (footer) {
        // If body has modal-open but no modal is actually shown, remove the class
        if (document.body.classList.contains('modal-open') && !document.querySelector('.modal.show')) {
            console.warn('Removing stuck modal-open class');
            document.body.classList.remove('modal-open');
        }
    }
});
</script>