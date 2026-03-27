<?php
// Include auth middleware FIRST before any output
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'help';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help & Documentation - Faculty Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">

    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>
    
    <style>
        /* Chatbot Button */
        .chatbot-fab {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            box-shadow: 0 8px 24px rgba(102, 126, 234, 0.4);
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .chatbot-fab:hover {
            transform: scale(1.1);
            box-shadow: 0 12px 32px rgba(102, 126, 234, 0.5);
        }

        .chatbot-fab.active {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }

        /* Chatbot Modal */
        .chatbot-modal {
            position: fixed;
            bottom: 6rem;
            right: 2rem;
            width: 400px;
            height: 600px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            display: none;
            flex-direction: column;
            z-index: 999;
            overflow: hidden;
        }

        .chatbot-modal.active {
            display: flex;
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Chatbot Header */
        .chatbot-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.25rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .chatbot-header-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .chatbot-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #667eea;
            font-size: 1.25rem;
        }

        .chatbot-status {
            display: flex;
            flex-direction: column;
        }

        .chatbot-name {
            font-weight: 700;
            font-size: 1rem;
        }

        .chatbot-online {
            font-size: 0.75rem;
            opacity: 0.9;
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #22c55e;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .chatbot-close {
            background: none;
            border: none;
            color: white;
            font-size: 1.25rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 8px;
            transition: background 0.2s;
        }

        .chatbot-close:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* Chat Messages */
        .chatbot-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1.5rem;
            background: #f9fafb;
        }

        .chatbot-messages::-webkit-scrollbar {
            width: 8px;
        }

        .chatbot-messages::-webkit-scrollbar-track {
            background: #f3f4f6;
            border-radius: 10px;
        }

        .chatbot-messages::-webkit-scrollbar-thumb {
            background: #d1d5db;
            border-radius: 10px;
        }

        .chatbot-messages::-webkit-scrollbar-thumb:hover {
            background: #9ca3af;
        }

        .chat-message {
            display: flex;
            margin-bottom: 1rem;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .chat-message.bot {
            justify-content: flex-start;
        }

        .chat-message.user {
            justify-content: flex-end;
        }

        .message-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.875rem;
            flex-shrink: 0;
        }

        .message-avatar.bot {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            margin-right: 0.625rem;
        }

        .message-avatar.user {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            margin-left: 0.625rem;
        }

        .message-content {
            display: flex;
            flex-direction: column;
            max-width: 75%;
        }

        .chat-message.bot .message-content {
            align-items: flex-start;
            margin-right: auto;
        }

        .chat-message.user .message-content {
            align-items: flex-end;
            margin-left: auto;
        }

        .message-bubble {
            padding: 0.875rem 1.125rem;
            border-radius: 16px;
            font-size: 0.9375rem;
            line-height: 1.5;
            word-wrap: break-word;
        }

        .message-bubble.bot {
            background: white;
            color: #111827;
            border-bottom-left-radius: 4px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .message-bubble.user {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-bottom-right-radius: 4px;
        }

        .message-time {
            font-size: 0.75rem;
            opacity: 0.6;
            margin-top: 0.375rem;
            text-align: right;
        }

        /* Typing Indicator */
        .typing-indicator {
            display: none;
            padding: 0.875rem 1.125rem;
            background: white;
            border-radius: 16px;
            border-bottom-left-radius: 4px;
            width: fit-content;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .typing-indicator.active {
            display: block;
        }

        .typing-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #9ca3af;
            margin: 0 2px;
            animation: typingDot 1.4s infinite;
        }

        .typing-dot:nth-child(2) {
            animation-delay: 0.2s;
        }

        .typing-dot:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes typingDot {
            0%, 60%, 100% { transform: translateY(0); }
            30% { transform: translateY(-10px); }
        }

        /* Quick Replies */
        .quick-replies {
            padding: 1rem 1.5rem;
            background: white;
            border-top: 1px solid #e5e7eb;
            display: none;
            gap: 0.5rem;
        }

        .quick-replies.active {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
        }

        .quick-reply-btn {
            padding: 0.625rem 1rem;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 20px;
            font-size: 0.875rem;
            color: #374151;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 500;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .quick-reply-btn:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        /* Chat Input */
        .chatbot-input {
            padding: 1rem 1.5rem;
            background: white;
            border-top: 1px solid #e5e7eb;
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }

        .chatbot-input input {
            flex: 1;
            border: 2px solid #e5e7eb;
            border-radius: 24px;
            padding: 0.75rem 1.25rem;
            font-size: 0.9375rem;
            outline: none;
            transition: border-color 0.2s;
            background: white;
            color: #111827;
        }

        .chatbot-input input:focus {
            border-color: #667eea;
        }

        .chatbot-input input::placeholder {
            color: #9ca3af;
        }

        .chatbot-send-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.2s;
        }

        .chatbot-send-btn:hover {
            transform: scale(1.1);
        }

        .chatbot-send-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Help Cards */
        .help-card {
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .help-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .help-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        /* Dark Mode */
        html[data-bs-theme='dark'] .chatbot-modal {
            background: #1f2937;
        }

        html[data-bs-theme='dark'] .chatbot-messages {
            background: #111827;
        }

        html[data-bs-theme='dark'] .message-bubble.bot {
            background: #374151;
            color: #e5e7eb;
        }

        html[data-bs-theme='dark'] .typing-indicator {
            background: #374151;
        }

        html[data-bs-theme='dark'] .chatbot-input {
            background: #1f2937;
            border-top-color: #374151;
        }

        html[data-bs-theme='dark'] .chatbot-input input {
            background: #374151;
            border-color: #4b5563;
            color: #e5e7eb;
        }

        html[data-bs-theme='dark'] .chatbot-input input::placeholder {
            color: #6b7280;
        }

        html[data-bs-theme='dark'] .chatbot-messages::-webkit-scrollbar-track {
            background: #1f2937;
        }

        html[data-bs-theme='dark'] .chatbot-messages::-webkit-scrollbar-thumb {
            background: #4b5563;
        }

        html[data-bs-theme='dark'] .chatbot-messages::-webkit-scrollbar-thumb:hover {
            background: #6b7280;
        }

        html[data-bs-theme='dark'] .quick-replies {
            background: #1f2937;
            border-top-color: #374151;
        }

        html[data-bs-theme='dark'] .quick-reply-btn {
            background: #374151;
            border-color: #4b5563;
            color: #e5e7eb;
        }

        html[data-bs-theme='dark'] .quick-reply-btn:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .chatbot-modal {
                width: calc(100% - 2rem);
                height: calc(100% - 8rem);
                right: 1rem;
                bottom: 5rem;
            }

            .chatbot-fab {
                bottom: 1rem;
                right: 1rem;
            }
        }
    </style>
</head>

<body class="faculty-portal">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <!-- Hero Section -->
        <div class="violation-hero dashboard-hero" style="background: linear-gradient(135deg, #00573f 0%, #004732 100%);">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-life-ring"></i>
                </div>
                <div class="hero-text">
                    <h1>Help & Support</h1>
                    <p class="lead">Get instant help with our AI assistant or connect with support team</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-light" id="openChatbot">
                        <i class="fas fa-robot me-2"></i>Chat with AI
                    </button>
                    <button class="btn btn-outline-light" data-bs-toggle="modal" data-bs-target="#ticketModal">
                        <i class="fas fa-ticket-alt me-2"></i>Create Ticket
                    </button>
                </div>
            </div>
        </div>
        
        <div class="content-body pt-4">
            <!-- Quick Help Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="card help-card h-100">
                        <div class="card-body text-center">
                            <div class="help-icon bg-primary-subtle text-primary mx-auto">
                                <i class="fas fa-robot"></i>
                            </div>
                            <h5 class="card-title">AI Assistant</h5>
                            <p class="text-muted small">Get instant answers 24/7</p>
                            <button class="btn btn-primary w-100" id="openChatbotCard">
                                Start Chat
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card help-card h-100">
                        <div class="card-body text-center">
                            <div class="help-icon bg-success-subtle text-success mx-auto">
                                <i class="fas fa-ticket-alt"></i>
                            </div>
                            <h5 class="card-title">Support Tickets</h5>
                            <p class="text-muted small">Get help from our team</p>
                            <button class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#ticketModal">
                                New Ticket
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card help-card h-100">
                        <div class="card-body text-center">
                            <div class="help-icon bg-info-subtle text-info mx-auto">
                                <i class="fas fa-question-circle"></i>
                            </div>
                            <h5 class="card-title">FAQs</h5>
                            <p class="text-muted small">Common questions answered</p>
                            <a href="#faq-section" class="btn btn-info w-100">
                                View FAQs
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card help-card h-100">
                        <div class="card-body text-center">
                            <div class="help-icon bg-warning-subtle text-warning mx-auto">
                                <i class="fas fa-book"></i>
                            </div>
                            <h5 class="card-title">Documentation</h5>
                            <p class="text-muted small">Detailed guides & tutorials</p>
                            <button class="btn btn-warning w-100" data-bs-toggle="modal" data-bs-target="#docsModal">
                                Read Docs
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FAQ Section -->
            <div class="card mb-4" id="faq-section">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-question-circle text-info me-2"></i>
                        Frequently Asked Questions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="accordion" id="faqAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    How do I create a new exam?
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Navigate to the "Exams" section, click "Create New Exam", fill in the exam details, add questions from your question bank, and click "Save & Publish".
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    How do I grade student submissions?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Go to the "Grading" section, select the exam you want to grade, review each student's submission, and assign scores with optional feedback.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    How do I monitor live exams?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Open the "Live Exams" page to see real-time monitoring of active examinations, including student progress, time remaining, and submission status.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- My Tickets -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-ticket-alt text-primary me-2"></i>
                        My Support Tickets
                    </h5>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#ticketModal">
                        <i class="fas fa-plus me-1"></i>New Ticket
                    </button>
                </div>
                <div class="card-body">
                    <div id="ticketsList">
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-inbox fa-3x mb-3"></i>
                            <p>No support tickets yet</p>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ticketModal">
                                Create Your First Ticket
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Chatbot FAB -->
    <button class="chatbot-fab" id="chatbotFab">
        <i class="fas fa-robot"></i>
    </button>

    <!-- Chatbot Modal -->
    <div class="chatbot-modal" id="chatbotModal">
        <div class="chatbot-header">
            <div class="chatbot-header-left">
                <div class="chatbot-avatar">
                    <i class="fas fa-robot"></i>
                </div>
                <div class="chatbot-status">
                    <div class="chatbot-name">Faculty AI Assistant</div>
                    <div class="chatbot-online">
                        <span class="status-dot"></span>
                        Always here to help
                    </div>
                </div>
            </div>
            <button class="chatbot-close" id="chatbotClose">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="chatbot-messages" id="chatbotMessages">
            <div class="chat-message bot">
                <div class="message-avatar bot">
                    <i class="fas fa-robot"></i>
                </div>
                <div class="message-content">
                    <div class="message-bubble bot">
                        Hi! I'm your Faculty AI Assistant. I'm here to help you navigate the examination system and answer any questions you have. How can I assist you today?
                    </div>
                </div>
            </div>
        </div>

        <div class="quick-replies active" id="quickReplies">
            <div class="quick-reply-btn" data-reply="How do I create an exam?">Create Exam</div>
            <div class="quick-reply-btn" data-reply="How do I grade submissions?">Grade Submissions</div>
            <div class="quick-reply-btn" data-reply="How do I manage questions?">Question Bank</div>
            <div class="quick-reply-btn" data-reply="Technical issues">Technical Help</div>
        </div>

        <div class="chatbot-input">
            <input type="text" id="chatbotInput" placeholder="Type your message...">
            <button class="chatbot-send-btn" id="chatbotSend">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>

    <!-- Support Ticket Modal -->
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
                                <option value="exam">Exam Management</option>
                                <option value="grading">Grading Issue</option>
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

    <!-- Documentation Modal -->
    <div class="modal fade" id="docsModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">
                        <i class="fas fa-book me-2"></i>
                        Faculty Portal Documentation
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Comprehensive documentation for the Faculty Examination System.</p>
                    <p>Please refer to the help sections on the left sidebar for detailed guides on each feature.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/faculty/frontend/js/faculty_chatbot.js"></script>
    
    <!-- Auto-open ticket modal if redirected from chatbot -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('openTicket') === 'true') {
                const ticketModal = new bootstrap.Modal(document.getElementById('ticketModal'));
                ticketModal.show();
                // Clean up URL
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        });
    </script>
    
</body>
</html>
