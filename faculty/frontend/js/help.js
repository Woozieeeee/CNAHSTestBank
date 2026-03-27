$(document).ready(function () {
    // Initialize search functionality
    initSearchFunctionality();

    // Initialize support form
    initSupportForm();

    // Initialize file input display
    initFileInputDisplay();

    // Initialize next section navigation
    initNextSectionNav();
});

// Initialize search functionality
function initSearchFunctionality() {
    const $searchInput = $('#help-search');
    const $searchButton = $('#search-btn');

    // Handle search button click
    $searchButton.on('click', function () {
        performSearch($searchInput.val());
    });

    // Handle enter key press in search input
    $searchInput.on('keypress', function (e) {
        if (e.which === 13) {
            // Enter key
            performSearch($searchInput.val());
        }
    });
}

// Initialize "Next" section navigation
function initNextSectionNav() {
    $('#next-help-section').on('click', function () {
        const targetTabId = $(this).data('bs-target');
        $(targetTabId).click();
    });
}

// Perform search across help content
function performSearch(query) {
    if (!query.trim()) {
        return;
    }

    query = query.toLowerCase();
    let results = [];

    // Search in all tab content
    $('.tab-pane').each(function () {
        const $tabPane = $(this);
        const tabId = $tabPane.attr('id');
        const tabName = $(`[data-bs-target="#${tabId}"]`).text().trim();

        // Search in headers
        $tabPane.find('h3, h4, h5').each(function () {
            const $header = $(this);
            const text = $header.text();

            if (text.toLowerCase().indexOf(query) !== -1) {
                results.push({
                    tabId: tabId,
                    tabName: tabName,
                    elementType: 'header',
                    text: text,
                    element: $header
                });
            }
        });

        // Search in paragraphs
        $tabPane.find('p').each(function () {
            const $paragraph = $(this);
            const text = $paragraph.text();

            if (text.toLowerCase().indexOf(query) !== -1) {
                results.push({
                    tabId: tabId,
                    tabName: tabName,
                    elementType: 'paragraph',
                    text: text,
                    element: $paragraph
                });
            }
        });

        // Search in list items
        $tabPane.find('li').each(function () {
            const $listItem = $(this);
            const text = $listItem.text();

            if (text.toLowerCase().indexOf(query) !== -1) {
                results.push({
                    tabId: tabId,
                    tabName: tabName,
                    elementType: 'listItem',
                    text: text,
                    element: $listItem
                });
            }
        });
    });

    displaySearchResults(query, results);
}

// Display search results in modal
function displaySearchResults(query, results) {
    // Create modal HTML
    const modalHTML = `
        <div class="modal fade" id="searchResultsModal" tabindex="-1" aria-labelledby="searchResultsModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="searchResultsModalLabel">Search Results</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="search-results-content"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Remove existing modal if present
    $('#searchResultsModal').remove();

    // Add modal to body
    $('body').append(modalHTML);

    // Get the modal element
    const modal = new bootstrap.Modal(document.getElementById('searchResultsModal'));

    // Build results content
    const $resultsContainer = $('#search-results-content');

    if (results.length === 0) {
        $resultsContainer.html(`
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-circle me-2"></i>
                No results found for "<strong>${query}</strong>".
            </div>
            <p>Suggestions:</p>
            <ul>
                <li>Check your spelling</li>
                <li>Try more general keywords</li>
                <li>Try different keywords</li>
            </ul>
        `);
    } else {
        // Group results by tab
        const groupedResults = {};

        results.forEach((result) => {
            if (!groupedResults[result.tabId]) {
                groupedResults[result.tabId] = {
                    tabName: result.tabName,
                    items: []
                };
            }

            groupedResults[result.tabId].items.push(result);
        });

        // Create results header
        $resultsContainer.append(`
            <div class="alert alert-info">
                <i class="fas fa-search me-2"></i>
                Found ${results.length} result${results.length !== 1 ? 's' : ''} for "<strong>${query}</strong>"
            </div>
        `);

        // Create accordions for each tab's results
        const $accordion = $('<div class="accordion" id="searchResultsAccordion"></div>');

        let index = 0;
        for (const tabId in groupedResults) {
            const group = groupedResults[tabId];
            const headingId = `heading-${tabId}`;
            const collapseId = `collapse-${tabId}`;

            const $card = $(`
                <div class="accordion-item">
                    <h2 class="accordion-header" id="${headingId}">
                        <button class="accordion-button ${index === 0 ? '' : 'collapsed'}" type="button" data-bs-toggle="collapse" data-bs-target="#${collapseId}" aria-expanded="${index === 0 ? 'true' : 'false'}" aria-controls="${collapseId}">
                            ${group.tabName} (${group.items.length} result${group.items.length !== 1 ? 's' : ''})
                        </button>
                    </h2>
                    <div id="${collapseId}" class="accordion-collapse collapse ${index === 0 ? 'show' : ''}" aria-labelledby="${headingId}" data-bs-parent="#searchResultsAccordion">
                        <div class="accordion-body p-0">
                            <div class="list-group list-group-flush">
                            </div>
                        </div>
                    </div>
                </div>
            `);

            const $resultsList = $card.find('.list-group');

            group.items.forEach((item) => {
                // Highlight the search term in the text
                const highlightedText = highlightText(item.text, query);

                const $listItem = $(`
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-${getElementTypeBadge(item.elementType)} me-2">${item.elementType}</span>
                                ${highlightedText}
                            </div>
                            <button class="btn btn-sm btn-primary go-to-result" data-tab-id="${item.tabId}">
                                <i class="fas fa-eye me-1"></i> View
                            </button>
                        </div>
                    </div>
                `);

                $resultsList.append($listItem);
            });

            $accordion.append($card);
            index++;
        }

        $resultsContainer.append($accordion);
    }

    // Show the modal
    modal.show();

    // Add event handlers for "View" buttons after modal is shown
    $('#searchResultsModal').on('shown.bs.modal', function () {
        $('.go-to-result').on('click', function () {
            const tabId = $(this).data('tab-id');

            // Navigate to the tab
            $(`button[data-bs-target="#${tabId}"]`).click();

            // Close the modal
            modal.hide();
        });
    });
}

// Highlight search query in text
function highlightText(text, query) {
    const regex = new RegExp(`(${query})`, 'gi');
    return text.replace(regex, '<mark>$1</mark>');
}

// Get badge class for element type
function getElementTypeBadge(elementType) {
    switch (elementType) {
        case 'header':
            return 'info';
        case 'paragraph':
            return 'primary';
        case 'listItem':
            return 'success';
        default:
            return 'secondary';
    }
}

// Initialize support form
function initSupportForm() {
    $('#support-form').on('submit', function (e) {
        e.preventDefault();

        const category = $('#issue-category').val();
        const subject = $('#issue-subject').val();
        const description = $('#issue-description').val();

        if (!category || !subject || !description) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Information',
                text: 'Please fill in all required fields.',
                confirmButtonText: 'OK',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'btn btn-primary'
                }
            });
            return;
        }

        // In a real application, this would send the form data to a server

        // Clear form
        $(this).trigger('reset');

        // Show success message
        Swal.fire({
            icon: 'success',
            title: 'Ticket Submitted',
            text: 'Your support ticket has been submitted successfully. We will contact you shortly.',
            confirmButtonText: 'OK',
            buttonsStyling: false,
            customClass: {
                confirmButton: 'btn btn-primary'
            }
        });
    });
}

// Initialize file input display
function initFileInputDisplay() {
    // Bootstrap 5 now shows the file name automatically
    // This is just here for additional functionality if needed
    $('#issue-attachment').on('change', function () {
        console.log('File selected:', this.files[0]?.name || 'No file selected');
    });
}
