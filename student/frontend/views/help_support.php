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
            margin-right: 0.75rem;
        }

        .message-avatar.user {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            margin-left: 0.75rem;
        }

        .message-bubble {
            max-width: 75%;
            padding: 0.875rem 1.125rem;
            border-radius: 16px;
            font-size: 0.9375rem;
            line-height: 1.5;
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
            cursor: pointer;
            transition: all 0.2s;
        }

        .quick-reply-btn:hover {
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
        }

        .chatbot-input input:focus {
            border-color: #10b981;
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

        html[data-bs-theme='dark'] .quick-replies {
            background: #1f2937;
            border-top-color: #374151;
        }

        html[data-bs-theme='dark'] .quick-reply-btn {
            background: #374151;
            border-color: #4b5563;
            color: #e5e7eb;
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
                            <a href="#docs-section" class="btn btn-warning w-100">
                                Read Docs
                            </a>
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
                                    You can reset your password by clicking on "Forgot Password" on the login page. You'll receive an email with instructions to create a new password.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    How do I submit an assignment?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Navigate to the Assignments page, select the assignment you want to submit, and click the "Submit" button. You can upload files or enter text depending on the assignment type.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    How do I check my grades?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Go to the "My Results" page from the sidebar menu. You'll see all your grades, test scores, and overall performance metrics.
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

    <!-- Global Chatbot & Support Modal -->
    <?php include $basePath . '/chatbot.php'; ?>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <!-- help_chatbot.js is already included by chatbot.php, but help_support might need it earlier or it's fine -->
</body>
</html>
