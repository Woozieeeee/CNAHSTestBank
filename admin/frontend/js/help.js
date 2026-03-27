/**
 * Admin Help Dashboard JavaScript
 * Handles help center functionality including search, section navigation, and interactive elements
 */

document.addEventListener('DOMContentLoaded', function () {
    // Tab navigation
    const categoryButtons = document.querySelectorAll('.nav-link[data-bs-toggle="pill"]');
    categoryButtons.forEach((button) => {
        button.addEventListener('click', function () {
            // Update URL with hash for direct linking
            history.pushState(null, null, '#' + this.getAttribute('data-bs-target').substring(1));

            // Scroll to top of content when changing tabs
            document.querySelector('.content-body').scrollIntoView({ behavior: 'smooth' });
        });
    });

    // Handle direct links to specific sections via URL hash
    if (window.location.hash) {
        const targetId = window.location.hash.substring(1);
        const targetButton = document.querySelector(`[data-bs-target="#${targetId}"]`);
        if (targetButton) {
            setTimeout(() => {
                targetButton.click();
            }, 100);
        }
    }

    // Enhanced search functionality
    const searchInput = document.getElementById('help-search');
    const searchButton = document.getElementById('search-btn');

    searchInput.addEventListener('keyup', function (event) {
        if (event.key === 'Enter') {
            searchButton.click();
        }
    });

    searchButton.addEventListener('click', function () {
        const searchTerm = searchInput.value.toLowerCase().trim();
        if (!searchTerm) return;

        let results = [];

        // Search in all content sections
        document.querySelectorAll('.tab-pane .card-body').forEach((content) => {
            const text = content.textContent.toLowerCase();
            const tabPane = content.closest('.tab-pane');
            const tabId = tabPane.id;
            const tabTitle = document
                .querySelector(`[data-bs-target="#${tabId}"]`)
                .textContent.trim();

            if (text.includes(searchTerm)) {
                results.push({
                    tabId: tabId,
                    title: tabTitle,
                    element: content,
                    relevance: text.split(searchTerm).length - 1 // Count occurrences for relevance
                });
            }
        });

        // Sort by relevance
        results.sort((a, b) => b.relevance - a.relevance);

        if (results.length > 0) {
            // Navigate to most relevant result
            document.querySelector(`[data-bs-target="#${results[0].tabId}"]`).click();

            // Highlight search terms
            const highlightedContent = results[0].element;
            const originalHTML = highlightedContent.innerHTML;
            const searchRegex = new RegExp(
                `(${searchTerm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`,
                'gi'
            );
            highlightedContent.innerHTML = originalHTML.replace(
                searchRegex,
                '<mark class="bg-warning text-dark">$1</mark>'
            );

            // Auto-scroll to first occurrence
            const firstMark = highlightedContent.querySelector('mark');
            if (firstMark) {
                setTimeout(() => {
                    firstMark.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 300);
            }

            // Remove highlighting after delay
            setTimeout(() => {
                highlightedContent.innerHTML = originalHTML;
            }, 5000);

            // Show results count
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: `Found ${results.length} match${results.length > 1 ? 'es' : ''}`,
                text:
                    results.length > 1 ? `Showing most relevant result in ${results[0].title}` : '',
                showConfirmButton: false,
                timer: 3000
            });
        } else {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'info',
                title: 'No matches found',
                showConfirmButton: false,
                timer: 2000
            });
        }
    });

    // Handle support form submission
    const supportForm = document.getElementById('support-form');
    if (supportForm) {
        supportForm.addEventListener('submit', function (e) {
            e.preventDefault();

            // Form validation
            let isValid = true;
            const category = document.getElementById('issue-category').value;
            const subject = document.getElementById('issue-subject').value;
            const description = document.getElementById('issue-description').value;

            if (!category) {
                isValid = false;
                document.getElementById('issue-category').classList.add('is-invalid');
            } else {
                document.getElementById('issue-category').classList.remove('is-invalid');
            }

            if (!subject) {
                isValid = false;
                document.getElementById('issue-subject').classList.add('is-invalid');
            } else {
                document.getElementById('issue-subject').classList.remove('is-invalid');
            }

            if (!description) {
                isValid = false;
                document.getElementById('issue-description').classList.add('is-invalid');
            } else {
                document.getElementById('issue-description').classList.remove('is-invalid');
            }

            if (isValid) {
                // Simulate ticket submission
                Swal.fire({
                    icon: 'success',
                    title: 'Support Ticket Submitted',
                    text:
                        'Your request has been received. A support team member will contact you shortly. Ticket ID: ADM-' +
                        Math.floor(Math.random() * 100000),
                    confirmButtonColor: '#00573f'
                });
                this.reset();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Please Complete Required Fields',
                    text: 'Please fill in all required fields before submitting.',
                    confirmButtonColor: '#00573f'
                });
            }
        });
    }

    // Next section button functionality
    const nextSectionBtn = document.getElementById('next-help-section');
    if (nextSectionBtn) {
        nextSectionBtn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-bs-target');
            document.querySelector(targetId).click();
        });
    }

    // Make external links open in a new tab
    document.querySelectorAll('.card-body a[href^="http"]').forEach((link) => {
        link.setAttribute('target', '_blank');
        link.setAttribute('rel', 'noopener noreferrer');
    });
});
