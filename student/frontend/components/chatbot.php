<!-- Global AI Chatbot Component -->
<!-- Chatbot FAB -->
<button class="chatbot-fab" id="chatbotFab" aria-label="Open AI Support Assistant">
    <i class="fas fa-robot"></i>
</button>

<!-- Chatbot Modal -->
<div class="chatbot-modal" id="chatbotModal" role="dialog" aria-labelledby="chatbotTitle" aria-hidden="true">
    <div class="chatbot-header">
        <div class="chatbot-header-left">
            <div class="chatbot-avatar">
                <i class="fas fa-robot"></i>
            </div>
            <div class="chatbot-status">
                <div class="chatbot-name" id="chatbotTitle">Florence AI Assistant</div>
                <div class="chatbot-online">
                    <span class="status-dot"></span>
                    Always here to help
                </div>
            </div>
        </div>
        <button class="chatbot-close" id="chatbotClose" aria-label="Close chatbot">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="chatbot-messages" id="chatbotMessages" role="log" aria-live="polite">
        <div class="chat-message bot">
            <div class="message-avatar bot">
                <i class="fas fa-robot"></i>
            </div>
            <div class="message-content">
                <div class="message-bubble bot">
                    Hi! I'm Florence, your CNAHS Test Bank assistant. I can guide you through exams, resources, progress tracking, and support. How can I help you today?
                </div>
            </div>
        </div>
    </div>

    <div class="quick-replies active" id="quickReplies" role="group" aria-label="Quick reply suggestions">
        <!-- Quick replies will be dynamically loaded based on current page -->
    </div>

    <!-- Chatbot Input REMOVED as per user request -->
</div>

<!-- Support Ticket Modal (Global) -->
<div class="modal fade" id="ticketModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-ticket-alt text-primary me-2"></i>
                    Create Support Ticket
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="ticketForm">
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select class="form-select" id="ticketCategory" required>
                            <option value="">Select category...</option>
                            <option value="technical">Technical Issue</option>
                            <option value="academic">Academic Question</option>
                            <option value="account">Account Issue</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject</label>
                        <input type="text" class="form-control" id="ticketSubject" placeholder="Brief description" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="ticketDescription" rows="4" placeholder="Provide details about your issue..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Priority</label>
                        <select class="form-select" id="ticketPriority" required>
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="submitTicket">
                    <i class="fas fa-paper-plane me-2"></i>Submit Ticket
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Chatbot Styles -->
<link rel="stylesheet" href="/NewFolder/student/frontend/css/chatbot.css">

<!-- Chatbot Script -->
<script>
    // Set current page context for chatbot
    <?php
    if (!isset($currentPageValue)) {
        $currentPageValue = isset($currentPage) ? $currentPage : 'dashboard';
    }
    $pageNames = [
        'dashboard' => 'Dashboard',
        'exams' => 'Exams',
        'my_progress' => 'My Progress',
        'resources' => 'Resources',
        'announcements' => 'Announcements',
        'violation_history' => 'Violation History',
        'settings' => 'Settings',
        'help' => 'Help & Support'
    ];
    if (!isset($currentPageName)) {
        $currentPageName = isset($pageNames[$currentPageValue]) ? $pageNames[$currentPageValue] : 'Portal';
    }
    ?>
    window.chatbotContext = {
        page: '<?php echo $currentPageValue; ?>',
        pageName: '<?php echo $currentPageName; ?>'
    };
</script>
<script src="/NewFolder/student/frontend/js/help_chatbot.js"></script>
