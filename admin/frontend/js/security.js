document.addEventListener('DOMContentLoaded', function() {
    // Tab switching functionality
    const tabs = document.querySelectorAll('.tab');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            // Remove active class from all tabs
            tabs.forEach(t => t.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            
            // Hide all tab contents
            tabContents.forEach(content => {
                content.style.display = 'none';
            });
            
            // Show the corresponding tab content
            const tabId = this.getAttribute('data-tab');
            document.getElementById(tabId + '-tab').style.display = 'block';
        });
    });
    
    // Password policy form submission
    const passwordPolicyForm = document.getElementById('passwordPolicyForm');
    if (passwordPolicyForm) {
        passwordPolicyForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Show success message
            Swal.fire({
                title: 'Success!',
                text: 'Password policy has been updated successfully.',
                icon: 'success',
                confirmButtonText: 'OK'
            });
        });
    }
    
    // Handle login security settings button
    const loginSecurityBtn = document.querySelector('.card-body button');
    if (loginSecurityBtn) {
        loginSecurityBtn.addEventListener('click', function() {
            // Show success message
            Swal.fire({
                title: 'Success!',
                text: 'Login security settings have been updated successfully.',
                icon: 'success',
                confirmButtonText: 'OK'
            });
        });
    }
    
    // Handle session termination buttons
    const terminateButtons = document.querySelectorAll('.btn-danger');
    terminateButtons.forEach(button => {
        button.addEventListener('click', function() {
            Swal.fire({
                title: 'Are you sure?',
                text: 'Do you want to terminate this session?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, terminate it!',
                cancelButtonText: 'No, cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire(
                        'Terminated!',
                        'The session has been terminated.',
                        'success'
                    );
                }
            });
        });
    });
});