<?php
// Session handled by auth_middleware

// Enforce authentication and role with centralized middleware (includes inactivity timeout)
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'help';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help & Support - Student Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    
    <meta name="color-scheme" content="light dark">
    <script>
        // Apply saved theme preference immediately to prevent flash of wrong theme
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
    
    <style>
        /* Chatbot Button */
        .chatbot-fab {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.4);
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
            box-shadow: 0 12px 32px rgba(16, 185, 129, 0.5);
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
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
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
            color: #10b981;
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

        /* Scrollbar Styling - Light Mode */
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
            background: linear-gradient(135deg, #10b981, #059669);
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
            background: linear-gradient(135deg, #10b981, #059669);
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
        }

        .quick-replies.active {
            display: block;
        }

        .quick-reply-btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            margin: 0.25rem;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 20px;
            font-size: 0.875rem;
            color: #374151;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 500;
        }

        .quick-reply-btn:hover {
            background: #10b981;
            color: white;
            border-color: #10b981;
        }

        /* Action buttons styling */
        .action-btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            margin: 0.25rem;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 20px;
            font-size: 0.875rem;
            color: #374151;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 500;
        }

        .action-btn:hover {
            background: #10b981;
            color: white;
            border-color: #10b981;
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
            border-color: #10b981;
        }

        .chatbot-input input::placeholder {
            color: #9ca3af;
        }

        .chatbot-send-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, #10b981, #059669);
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

        /* Scrollbar Styling - Dark Mode */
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
            background: #10b981;
            color: white;
            border-color: #10b981;
        }

        html[data-bs-theme='dark'] .action-btn {
            background: #374151;
            border-color: #4b5563;
            color: #e5e7eb;
        }

        html[data-bs-theme='dark'] .action-btn:hover {
            background: #10b981;
            color: white;
            border-color: #10b981;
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

<body class="student-dashboard" data-sidebar-default="collapsed">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <div class="violation-hero dashboard-hero">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-life-ring"></i>
                </div>
                <div class="hero-text">
                    <h1>Help & Support</h1>
                    <p class="lead">Get instant help with our AI assistant or connect with support team</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-success" id="openChatbot">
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
                            <div class="help-icon bg-success-subtle text-success mx-auto">
                                <i class="fas fa-robot"></i>
                            </div>
                            <h5 class="card-title">AI Assistant</h5>
                            <p class="text-muted small">Get instant answers 24/7</p>
                            <button class="btn btn-success w-100" id="openChatbotCard">
                                Start Chat
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card help-card h-100">
                        <div class="card-body text-center">
                            <div class="help-icon bg-primary-subtle text-primary mx-auto">
                                <i class="fas fa-ticket-alt"></i>
                            </div>
                            <h5 class="card-title">Support Tickets</h5>
                            <p class="text-muted small">Get help from our team</p>
                            <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#ticketModal">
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
                                    How do I reset my password?
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Click "Forgot Password" on the login page, then follow the link we email you to set a new password.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    How do I contact support?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Stay on this Help & Support page and click "New Ticket", then fill out the form so our team can follow up with you.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    Where can I see my grades?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Open the "My Results" page from the sidebar to view your scores, feedback, and GPA in one place.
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
                    <div class="chatbot-name">Florence AI Assistant</div>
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
                        Hi! I'm Florence, your AI nursing assistant. I'm here to help you navigate the student portal and answer any questions you have. How can I assist you today?
                    </div>
                </div>
            </div>
        </div>

        <div class="quick-replies active" id="quickReplies">
            <div class="quick-reply-btn" data-reply="How do I reset my password?">Reset Password</div>
            <div class="quick-reply-btn" data-reply="How do I submit assignments?">Submit Assignment</div>
            <div class="quick-reply-btn" data-reply="How do I check my grades?">Check Grades</div>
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

    <!-- Documentation Modal -->
    <div class="modal fade" id="docsModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">
                        <i class="fas fa-book me-2"></i>
                        Student Portal Documentation
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <!-- Sidebar Navigation -->
                        <div class="col-md-3">
                            <div class="list-group sticky-top" style="top: 1rem;">
                                <a href="#doc-dashboard" class="list-group-item list-group-item-action active" data-bs-toggle="list">
                                    <i class="fas fa-home me-2"></i>Dashboard
                                </a>
                                <a href="#doc-courses" class="list-group-item list-group-item-action" data-bs-toggle="list">
                                    <i class="fas fa-book-open me-2"></i>Courses
                                </a>
                                <a href="#doc-exams" class="list-group-item list-group-item-action" data-bs-toggle="list">
                                    <i class="fas fa-clipboard-check me-2"></i>Exams
                                </a>
                                <a href="#doc-assignments" class="list-group-item list-group-item-action" data-bs-toggle="list">
                                    <i class="fas fa-tasks me-2"></i>Assignments
                                </a>
                                <a href="#doc-results" class="list-group-item list-group-item-action" data-bs-toggle="list">
                                    <i class="fas fa-chart-line me-2"></i>Results & Grades
                                </a>
                                <a href="#doc-resources" class="list-group-item list-group-item-action" data-bs-toggle="list">
                                    <i class="fas fa-folder-open me-2"></i>Resources
                                </a>
                                <a href="#doc-announcements" class="list-group-item list-group-item-action" data-bs-toggle="list">
                                    <i class="fas fa-bullhorn me-2"></i>Announcements
                                </a>
                                <a href="#doc-violations" class="list-group-item list-group-item-action" data-bs-toggle="list">
                                    <i class="fas fa-exclamation-triangle me-2"></i>Violations
                                </a>
                                <a href="#doc-settings" class="list-group-item list-group-item-action" data-bs-toggle="list">
                                    <i class="fas fa-cog me-2"></i>Settings
                                </a>
                            </div>
                        </div>

                        <!-- Content Area -->
                        <div class="col-md-9">
                            <div class="tab-content">
                                <!-- Dashboard Documentation -->
                                <div class="tab-pane fade show active" id="doc-dashboard">
                                    <h3><i class="fas fa-home text-primary me-2"></i>Dashboard Guide</h3>
                                    <hr>
                                    
                                    <h5>Overview</h5>
                                    <p>The Dashboard is your central hub for all academic activities. It provides a quick overview of your performance, upcoming tasks, and recent updates.</p>
                                    
                                    <h5>Key Features</h5>
                                    <ul>
                                        <li><strong>Performance Summary:</strong> View your current GPA, test average, and attendance rate</li>
                                        <li><strong>Upcoming Exams:</strong> See all scheduled exams with dates and times</li>
                                        <li><strong>Recent Grades:</strong> Quick access to your latest test results</li>
                                        <li><strong>Announcements:</strong> Important updates from instructors and administration</li>
                                        <li><strong>Quick Actions:</strong> Fast access to common tasks</li>
                                    </ul>
                                    
                                    <h5>How to Use</h5>
                                    <ol>
                                        <li>Check your GPA card to monitor academic performance</li>
                                        <li>Review upcoming exams to plan your study schedule</li>
                                        <li>Click on any card to view detailed information</li>
                                        <li>Use quick action buttons for common tasks</li>
                                    </ol>
                                    
                                    <div class="alert alert-info">
                                        <i class="fas fa-lightbulb me-2"></i>
                                        <strong>Pro Tip:</strong> The dashboard updates in real-time. Refresh to see the latest information.
                                    </div>
                                </div>

                                <!-- Courses Documentation -->
                                <div class="tab-pane fade" id="doc-courses">
                                    <h3><i class="fas fa-book-open text-success me-2"></i>Courses Guide</h3>
                                    <hr>
                                    
                                    <h5>Managing Your Courses</h5>
                                    <p>The Courses page helps you manage all your enrolled courses, access materials, and track progress.</p>
                                    
                                    <h5>Course Enrollment</h5>
                                    <ol>
                                        <li>Browse available courses</li>
                                        <li>Check prerequisites and requirements</li>
                                        <li>Click "Enroll" to join a course</li>
                                        <li>Wait for instructor approval if required</li>
                                    </ol>
                                    
                                    <h5>Accessing Course Materials</h5>
                                    <ul>
                                        <li>Click on a course card to view details</li>
                                        <li>Navigate to "Materials" tab</li>
                                        <li>Download lecture notes, slides, and resources</li>
                                        <li>Watch video lectures if available</li>
                                    </ul>
                                    
                                    <h5>Course Schedule</h5>
                                    <p>View class times, exam dates, and assignment deadlines in the course schedule section.</p>
                                    
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-circle me-2"></i>
                                        <strong>Important:</strong> Make sure you meet all prerequisites before enrolling in a course.
                                    </div>
                                </div>

                                <!-- Exams Documentation -->
                                <div class="tab-pane fade" id="doc-exams">
                                    <h3><i class="fas fa-clipboard-check text-danger me-2"></i>Exams Guide</h3>
                                    <hr>
                                    
                                    <h5>Taking Exams</h5>
                                    <p>The Exams page allows you to view, take, and review all your examinations.</p>
                                    
                                    <h5>Starting an Exam</h5>
                                    <ol>
                                        <li>Go to "Available Exams" tab</li>
                                        <li>Click on the exam you want to take</li>
                                        <li>Read all instructions carefully</li>
                                        <li>Check time limit and number of questions</li>
                                        <li>Click "Start Exam" when ready</li>
                                        <li>Answer all questions before time expires</li>
                                        <li>Click "Submit" to finalize your answers</li>
                                    </ol>
                                    
                                    <h5>Exam Types</h5>
                                    <ul>
                                        <li><strong>Multiple Choice:</strong> Select the best answer</li>
                                        <li><strong>True/False:</strong> Choose true or false</li>
                                        <li><strong>Essay:</strong> Write detailed answers</li>
                                        <li><strong>Mixed:</strong> Combination of question types</li>
                                    </ul>
                                    
                                    <h5>Important Rules</h5>
                                    <ul>
                                        <li>Ensure stable internet connection</li>
                                        <li>Do not refresh the page during exam</li>
                                        <li>Complete within time limit</li>
                                        <li>No external help or resources unless specified</li>
                                        <li>Submit before deadline</li>
                                    </ul>
                                    
                                    <div class="alert alert-danger">
                                        <i class="fas fa-ban me-2"></i>
                                        <strong>Warning:</strong> Academic dishonesty will result in severe penalties. Always follow exam rules.
                                    </div>
                                </div>

                                <!-- Assignments Documentation -->
                                <div class="tab-pane fade" id="doc-assignments">
                                    <h3><i class="fas fa-tasks text-info me-2"></i>Assignments Guide</h3>
                                    <hr>
                                    
                                    <h5>Submitting Assignments</h5>
                                    <p>Complete and submit your assignments on time to maintain good academic standing.</p>
                                    
                                    <h5>How to Submit</h5>
                                    <ol>
                                        <li>Click on the assignment from the list</li>
                                        <li>Read the instructions and requirements</li>
                                        <li>Prepare your work according to guidelines</li>
                                        <li>Click "Submit Assignment"</li>
                                        <li>Upload files or enter text as required</li>
                                        <li>Review your submission</li>
                                        <li>Click "Confirm Submission"</li>
                                        <li>You'll receive a confirmation email</li>
                                    </ol>
                                    
                                    <h5>File Requirements</h5>
                                    <ul>
                                        <li>Accepted formats: PDF, DOCX, TXT, ZIP</li>
                                        <li>Maximum file size: 10MB</li>
                                        <li>Follow naming conventions if specified</li>
                                        <li>Include all required documents</li>
                                    </ul>
                                    
                                    <h5>Late Submissions</h5>
                                    <p>Late submissions may incur penalties. Check the late policy for each assignment. Some assignments may not accept late submissions.</p>
                                    
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle me-2"></i>
                                        <strong>Best Practice:</strong> Submit assignments at least 1 hour before deadline to avoid last-minute issues.
                                    </div>
                                </div>

                                <!-- Results Documentation -->
                                <div class="tab-pane fade" id="doc-results">
                                    <h3><i class="fas fa-chart-line text-primary me-2"></i>Results & Grades Guide</h3>
                                    <hr>
                                    
                                    <h5>Understanding Your Grades</h5>
                                    <p>The Results page shows your academic performance, grades, and GPA calculations.</p>
                                    
                                    <h5>GPA Calculation</h5>
                                    <p>Your GPA is calculated as the weighted average of all course grades:</p>
                                    <ul>
                                        <li>A (90-100) = 4.0</li>
                                        <li>B (80-89) = 3.0</li>
                                        <li>C (70-79) = 2.0</li>
                                        <li>D (60-69) = 1.0</li>
                                        <li>F (Below 60) = 0.0</li>
                                    </ul>
                                    
                                    <h5>Viewing Grade Breakdown</h5>
                                    <ol>
                                        <li>Click on any course to see detailed grades</li>
                                        <li>View scores for exams, assignments, and participation</li>
                                        <li>Check weight distribution for each component</li>
                                        <li>See your overall course grade</li>
                                    </ol>
                                    
                                    <h5>Downloading Transcripts</h5>
                                    <p>Click the "Download Transcript" button to get your official academic record in PDF format.</p>
                                    
                                    <h5>Grade Concerns</h5>
                                    <p>If you have concerns about a grade:</p>
                                    <ol>
                                        <li>Review the grading rubric</li>
                                        <li>Check instructor feedback</li>
                                        <li>Contact your instructor for clarification</li>
                                        <li>File a grade appeal if necessary</li>
                                    </ol>
                                </div>

                                <!-- Resources Documentation -->
                                <div class="tab-pane fade" id="doc-resources">
                                    <h3><i class="fas fa-folder-open text-warning me-2"></i>Resources Guide</h3>
                                    <hr>
                                    
                                    <h5>Accessing Study Materials</h5>
                                    <p>The Resources page provides access to study materials, practice sets, and learning resources.</p>
                                    
                                    <h5>Finding Resources</h5>
                                    <ul>
                                        <li>Use filters to narrow by subject or type</li>
                                        <li>Search for specific topics or keywords</li>
                                        <li>Browse by category (Videos, PDFs, Practice Sets)</li>
                                        <li>Sort by date, popularity, or relevance</li>
                                    </ul>
                                    
                                    <h5>Practice Sets</h5>
                                    <p>Practice sets help you prepare for exams:</p>
                                    <ol>
                                        <li>Select a practice set</li>
                                        <li>Complete the questions</li>
                                        <li>Review answers and explanations</li>
                                        <li>Track your progress</li>
                                    </ol>
                                    
                                    <h5>Video Tutorials</h5>
                                    <ul>
                                        <li>Watch at your own pace</li>
                                        <li>Pause and rewind as needed</li>
                                        <li>Take notes while watching</li>
                                        <li>Access transcripts if available</li>
                                    </ul>
                                    
                                    <h5>Downloading Materials</h5>
                                    <p>Click the download icon on any resource to save it to your device. Ensure you have sufficient storage space.</p>
                                </div>

                                <!-- Announcements Documentation -->
                                <div class="tab-pane fade" id="doc-announcements">
                                    <h3><i class="fas fa-bullhorn text-success me-2"></i>Announcements Guide</h3>
                                    <hr>
                                    
                                    <h5>Managing Announcements</h5>
                                    <p>Stay updated with important notices, events, and updates from instructors and administration.</p>
                                    
                                    <h5>Announcement Categories</h5>
                                    <ul>
                                        <li><strong>General:</strong> General information and updates</li>
                                        <li><strong>Important:</strong> Critical notices requiring attention</li>
                                        <li><strong>Events:</strong> Upcoming events and activities</li>
                                        <li><strong>Course-Specific:</strong> Updates from specific courses</li>
                                    </ul>
                                    
                                    <h5>Filtering Announcements</h5>
                                    <ol>
                                        <li>Use category filters to view specific types</li>
                                        <li>Click "Unread" to see new announcements</li>
                                        <li>Search for specific topics or keywords</li>
                                        <li>Sort by date or importance</li>
                                    </ol>
                                    
                                    <h5>Managing Read Status</h5>
                                    <ul>
                                        <li>Click an announcement to mark it as read</li>
                                        <li>Use "Mark All Read" to clear all notifications</li>
                                        <li>Unread announcements are highlighted</li>
                                    </ul>
                                    
                                    <div class="alert alert-info">
                                        <i class="fas fa-bell me-2"></i>
                                        <strong>Tip:</strong> Check announcements daily to stay informed about important updates and deadlines.
                                    </div>
                                </div>

                                <!-- Violations Documentation -->
                                <div class="tab-pane fade" id="doc-violations">
                                    <h3><i class="fas fa-exclamation-triangle text-danger me-2"></i>Violation History Guide</h3>
                                    <hr>
                                    
                                    <h5>Understanding Violations</h5>
                                    <p>The Violation History page shows all recorded academic integrity incidents and policy breaches.</p>
                                    
                                    <h5>Types of Violations</h5>
                                    <ul>
                                        <li><strong>Academic Dishonesty:</strong> Cheating, plagiarism, unauthorized collaboration</li>
                                        <li><strong>Late Submissions:</strong> Missing deadlines without valid excuse</li>
                                        <li><strong>Exam Violations:</strong> Breaking exam rules and regulations</li>
                                        <li><strong>Policy Breaches:</strong> Violating academic policies</li>
                                    </ul>
                                    
                                    <h5>Severity Levels</h5>
                                    <ul>
                                        <li><strong>Minor:</strong> Warning, no grade penalty</li>
                                        <li><strong>Moderate:</strong> Grade reduction, probation</li>
                                        <li><strong>Major:</strong> Course failure, suspension</li>
                                        <li><strong>Severe:</strong> Expulsion from institution</li>
                                    </ul>
                                    
                                    <h5>Appealing a Violation</h5>
                                    <ol>
                                        <li>Review the violation details carefully</li>
                                        <li>Gather supporting evidence</li>
                                        <li>Create a support ticket with "Academic" category</li>
                                        <li>Provide clear explanation and evidence</li>
                                        <li>Wait for review by academic committee</li>
                                    </ol>
                                    
                                    <h5>Prevention Tips</h5>
                                    <ul>
                                        <li>Always submit work on time</li>
                                        <li>Cite all sources properly</li>
                                        <li>Never share answers or solutions</li>
                                        <li>Follow all exam rules strictly</li>
                                        <li>Ask instructors if unsure about policies</li>
                                    </ul>
                                </div>

                                <!-- Settings Documentation -->
                                <div class="tab-pane fade" id="doc-settings">
                                    <h3><i class="fas fa-cog text-secondary me-2"></i>Settings Guide</h3>
                                    <hr>
                                    
                                    <h5>Account Settings</h5>
                                    <p>Manage your account preferences, security, and personal information.</p>
                                    
                                    <h5>Profile Settings</h5>
                                    <ul>
                                        <li>Update profile photo</li>
                                        <li>Edit bio and personal information</li>
                                        <li>Change contact details</li>
                                        <li>Update emergency contacts</li>
                                    </ul>
                                    
                                    <h5>Security Settings</h5>
                                    <ol>
                                        <li>Go to "Security" tab</li>
                                        <li>Enter current password</li>
                                        <li>Enter new password (min 8 characters)</li>
                                        <li>Confirm new password</li>
                                        <li>Click "Save Changes"</li>
                                    </ol>
                                    
                                    <h5>Notification Preferences</h5>
                                    <p>Control what notifications you receive:</p>
                                    <ul>
                                        <li>Email notifications for grades</li>
                                        <li>Announcement alerts</li>
                                        <li>Assignment reminders</li>
                                        <li>Exam notifications</li>
                                    </ul>
                                    
                                    <h5>Privacy Settings</h5>
                                    <ul>
                                        <li>Control who can see your profile</li>
                                        <li>Manage data sharing preferences</li>
                                        <li>Set visibility for grades and progress</li>
                                    </ul>
                                    
                                    <h5>Theme Settings</h5>
                                    <p>Toggle between light and dark mode using the theme switcher in the navbar.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-warning" onclick="window.print()">
                        <i class="fas fa-print me-2"></i>Print Documentation
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/student/frontend/js/help_chatbot.js"></script>
    <script src="/NewFolder/student/frontend/js/sidebar-common.js"></script>
    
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
