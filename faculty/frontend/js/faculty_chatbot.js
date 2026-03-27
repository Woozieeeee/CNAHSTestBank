/**
 * Faculty Chatbot System - Interactive AI Assistant
 * Context-aware responses for all faculty pages
 */

(function () {
    'use strict';

    // State for tracking used questions
    let usedReplies = new Set();

    // Helper to shuffle array
    function shuffleArray(array) {
        if (!array || !Array.isArray(array)) return [];
        const shuffled = [...array].filter((item) => item !== undefined && item !== null);
        for (let i = shuffled.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [shuffled[i], shuffled[j]] = [shuffled[j], shuffled[i]];
        }
        return shuffled;
    }

    // Detect current page from URL or body class
    function getCurrentPage() {
        const path = window.location.pathname;
        if (path.includes('section_dashboard')) return 'section_dashboard';
        if (path.includes('dashboard')) return 'dashboard';
        if (path.includes('exams')) return 'exams';
        if (path.includes('question_bank') || path.includes('questions')) return 'question_bank';
        if (path.includes('resources')) return 'resources';
        if (path.includes('grading')) return 'grading';
        if (path.includes('student_progress') || path.includes('students'))
            return 'student_progress';
        if (path.includes('violations')) return 'violations';
        if (path.includes('announcements')) return 'announcements';
        if (path.includes('profile')) return 'profile';
        if (path.includes('settings')) return 'settings';
        if (path.includes('help')) return 'help';
        return 'dashboard';
    }

    // Page-specific knowledge bases for faculty
    const pageKnowledgeBases = {
        dashboard: {
            welcome:
                'Welcome to your Faculty Portal! Here you can manage your sections, monitor exams, and track student progress.',
            quickReplies: [
                'Explain dashboard stats',
                'How do I create an exam?',
                'View student progress',
                'Manage section questions',
                'Check pending violations',
                'Quick actions menu',
                'Recent activity logs',
                'System notifications',
                'Live exam status',
                'Total enrollment stats',
                'Violation summary',
                'Upcoming schedules'
            ],
            keywords: {
                'explain dashboard stats':
                    'Your dashboard shows: Total Students enrolled, Total Resources, Question Bank count, Active Exams, and Pending Violations. Each card is clickable for details!',
                'manage section questions':
                    'Each section card now displays the total number of questions in its associated exams. You can manage these by clicking into a section and selecting the Questions module.',
                'how do i create an exam?':
                    "Click 'Create New Exam' in Quick Actions or go to Exam Management. Fill in details, add questions, set duration, and publish!",
                'view student progress':
                    'Go to Student Progress from the sidebar to view detailed analytics, grades, and performance trends for all students.',
                'check pending violations':
                    'Pending violations appear in the red card. Click it or go to Violation Reports to review flagged exam events.',
                'quick actions menu':
                    'The Quick Actions sidebar provides fast access to common tasks like adding students, creating exams, or uploading resources.',
                'recent activity logs':
                    'The activity feed shows the latest actions in your portal, such as exam submissions, new enrollments, or system alerts.',
                'system notifications':
                    'Check the bell icon in the top header for real-time notifications about student activities and system updates.',
                'live exam status':
                    'The Active Exams card shows how many exams are currently being taken by students in real-time.',
                'total enrollment stats':
                    'The Total Students card displays the count of all students across all your sections and courses.',
                'violation summary':
                    'The Pending Violations card highlights suspicious activities that need your immediate review and verification.',
                'upcoming schedules':
                    'Check your calendar or upcoming exams list to see which assessments are scheduled to start soon.'
            }
        },
        section_dashboard: {
            welcome:
                'You are now in the Section Dashboard. Here you can manage students, resources, questions, and exams specifically for this section.',
            quickReplies: [
                'Manage students in section',
                'Upload section resources',
                'Manage section questions',
                'Create section exam',
                'View section stats',
                'Section code explanation',
                'Active exams for section',
                'Student performance here',
                'Resource distribution',
                'Section settings'
            ],
            keywords: {
                'manage students in section':
                    'Click on the "Students" module to view, add, or manage students specifically enrolled in this section.',
                'upload section resources':
                    'Go to the "Resources" module. Any materials you upload here will be automatically assigned to this section.',
                'manage section questions':
                    'The "Questions" module allows you to manage the question bank for this section\'s exams. You can add, edit, or import questions here.',
                'create section exam':
                    'The "Exams" module allows you to create assessments specifically for these students.',
                'view section stats':
                    'The Quick Stats panel on the right shows active students, total resources, and currently running exams for this section.',
                'section code explanation':
                    'The section code (e.g., CS101-A) is the unique identifier students use to recognize their class group.',
                'active exams for section':
                    'The "Active Exams" stat shows how many assessments are currently available for students in this section to take.',
                'student performance here':
                    'Click on "Students" to see individual progress and overall performance metrics for this specific group.',
                'resource distribution':
                    'The "Resources" count indicates how many learning materials have been shared with this section so far.',
                'section settings':
                    'Currently, section details like name and code are managed by the admin, but you can manage all content within these modules.'
            }
        },
        exams: {
            welcome:
                'Exam Management lets you create, edit, monitor, and manage all your exams. How can I assist?',
            quickReplies: [
                'How do I create an exam?',
                'Filter by difficulty',
                'Monitor live exams',
                'Manage exam enrollments',
                'Shuffle questions setting',
                'Set passing score',
                'Configure proctoring',
                'Edit exam details',
                'Archive old exams',
                'Exam duration settings',
                'Attempt limits'
            ],
            keywords: {
                'how do i create an exam?':
                    "Click 'Create New Exam' → Fill in title/subject → Set date/duration → Add questions from bank → Configure settings → Save & Publish!",
                'filter by difficulty':
                    'Use the difficulty tabs (All, Easy, Medium, Hard, Expert) to filter your exams and stay organized.',
                'monitor live exams':
                    'Go to Live Exams to see real-time student activity, track progress, and monitor for violations during active exams.',
                'manage exam enrollments':
                    "Click on an exam → 'Enrollments' tab → Approve/reject student requests or add students manually.",
                'shuffle questions setting':
                    'In Exam Settings, toggle "Shuffle Questions" to give each student a unique question order and reduce cheating.',
                'set passing score':
                    'Specify the minimum percentage required to pass in the Exam Settings. This will be used for auto-grading.',
                'configure proctoring':
                    'Enable features like tab-switching detection, camera monitoring, and copy-paste prevention in the Security tab.',
                'edit exam details':
                    'You can modify titles, descriptions, and instructions for any exam that has not yet started.',
                'archive old exams':
                    'Move completed exams to the Archive tab to keep your active list clean and organized.',
                'exam duration settings':
                    'Set exactly how many minutes students have to complete the assessment once they begin.',
                'attempt limits':
                    'Control how many times a student can take the same exam (default is usually 1 attempt).'
            }
        },
        question_bank: {
            welcome:
                'Question Bank is your repository for all exam questions. I can help you create and organize them.',
            quickReplies: [
                'How do I add questions?',
                'Import from CSV',
                'Bulk delete questions',
                'Filter by difficulty',
                'Question categories',
                'Preview questions',
                'Edit existing questions',
                'Export question list',
                'Search for questions',
                'Question types support',
                'Add explanations'
            ],
            keywords: {
                'how do i add questions?':
                    "Click 'Add New Question' → Choose type (MCQ, T/F, Essay) → Enter text/options → Set correct answer → Save!",
                'import from csv':
                    "Use 'Import CSV' to upload questions in bulk. Download our template first to ensure the format is correct.",
                'bulk delete questions':
                    "Select multiple questions using checkboxes → Click the 'Delete' button to remove them all at once.",
                'filter by difficulty':
                    'Use the colorful difficulty cards at the top to filter your questions by level (Easy to Expert).',
                'question categories':
                    'Organize your bank by creating categories for different subjects or topics for easier retrieval.',
                'preview questions':
                    'Click the eye icon next to any question to see how it will appear to students during an exam.',
                'edit existing questions':
                    'Click the pencil icon to modify any question. Changes will reflect in future exams using this question.',
                'export question list':
                    'You can download your entire question bank or filtered results as a CSV for offline review.',
                'search for questions':
                    'Use the search bar at the top to find questions by keywords, tags, or content.',
                'question types support':
                    'The system supports Multiple Choice, True/False, Multiple Answer, Short Answer, and Essay types.',
                'add explanations':
                    'Provide detailed explanations for the correct answers to help students learn after the exam.'
            }
        },
        grading: {
            welcome:
                'Grading Center helps you review submissions and assign scores. What would you like to do?',
            quickReplies: [
                'How do I grade exams?',
                'Auto-grading vs manual',
                'Provide feedback',
                'Export grades',
                'Remarking a submission',
                'Bulk score update',
                'View submission history',
                'Grade distribution chart',
                'Review essay answers',
                'Penalty for violations',
                'Publishing results'
            ],
            keywords: {
                'how do i grade exams?':
                    "Go to pending submissions → Click a student's exam → Review answers → Score essays → Save grades.",
                'auto-grading vs manual':
                    'Objective questions (MCQ, T/F) are auto-graded. Essay and short-answer questions require your manual review.',
                'provide feedback':
                    'Use the feedback box on each question to provide constructive comments. Students will see this with their results.',
                'export grades':
                    "Click 'Export' to download grade sheets in Excel or CSV format for your external records.",
                'remarking a submission':
                    'You can re-open a graded submission at any time to adjust scores or update feedback if needed.',
                'bulk score update':
                    'Use the bulk actions to apply bonus points or adjustments to all students in a specific exam.',
                'view submission history':
                    'Track when students started, paused, and submitted their exams in the submission details view.',
                'grade distribution chart':
                    'Visualize how your class performed overall with the built-in grading analytics charts.',
                'review essay answers':
                    "Manually assign points to essay questions based on the student's detailed written responses.",
                'penalty for violations':
                    'Verified violations can be linked to automatic or manual point deductions during the grading process.',
                'publishing results':
                    'Once grading is complete, click "Publish" to make scores and feedback visible to students.'
            }
        },
        student_progress: {
            welcome:
                'Student Management shows detailed analytics and allows you to manage student accounts.',
            quickReplies: [
                'How to add a student?',
                'Export student data',
                'Reset student password',
                'Filter by section/dept',
                'View student performance',
                'Deactivate student account',
                'Import student list',
                'Student exam history',
                'Attendance tracking',
                'Search for a student',
                'Bulk section update'
            ],
            keywords: {
                'how to add a student?':
                    "Click 'Add Student' button → Fill in Name, ID, Email, Section, and Dept → Set initial password → Save!",
                'export student data':
                    "Use the 'Export CSV' button to download a list of all students or your currently filtered results.",
                'reset student password':
                    "In the student card, click 'Reset Password' to generate a temporary password for a student who lost access.",
                'filter by section/dept':
                    'Use the dropdown filters at the top to narrow down the list to specific sections or departments.',
                'view student performance':
                    "Click 'View Profile' on a student card to see their exam history, average scores, and progress charts.",
                'deactivate student account':
                    "Toggle the account status in the student's profile or card to temporarily disable their access.",
                'import student list':
                    'You can bulk-add students by uploading a CSV file with their details in the Student Management page.',
                'student exam history':
                    'View every exam a student has taken, along with their scores, dates, and any flagged violations.',
                'attendance tracking':
                    'Monitor which students are actively participating in exams and resource engagement.',
                'search for a student':
                    'Quickly find any student by typing their name or ID into the search bar at the top.',
                'bulk section update':
                    'Select multiple students and use bulk actions to move them to a different section or department.'
            }
        },
        resources: {
            welcome:
                'Resources Management lets you upload and share learning materials. What do you need?',
            quickReplies: [
                'Upload a new resource',
                'Organize by category',
                'Set visibility options',
                'Track resource usage',
                'Supported file types',
                'Resource expiration',
                'Sharing with sections',
                'Preview resources',
                'Resource analytics',
                'Updating files',
                'Resource tags'
            ],
            keywords: {
                'upload a new resource':
                    "Click 'Upload' → Choose file → Fill title/desc → Select category → Set status to Active → Save!",
                'organize by category':
                    'Use categories like "Handouts", "Lectures", or "Videos" to group your resources for students.',
                'set visibility options':
                    'Toggle between Active (visible to students) and Inactive (hidden) for any resource in your library.',
                'track resource usage':
                    'View download counts and view stats to see which materials are most engaged with by students.',
                'supported file types':
                    'You can upload PDFs, Word documents, PowerPoints, and video links (YouTube/Vimeo).',
                'resource expiration':
                    'Set an optional expiration date if you want a resource to automatically become inactive after a certain period.',
                'sharing with sections':
                    'When uploading, you can specify which sections have access to the resource to keep it relevant.',
                'preview resources':
                    'Click the eye icon to view the resource content without downloading it to your device.',
                'resource analytics':
                    'See detailed engagement reports for each resource to understand student study patterns.',
                'updating files':
                    'You can replace an existing resource file with a newer version while keeping the same metadata.',
                'resource tags':
                    'Add searchable tags to your resources to make them easier for students to find by topic.'
            }
        },
        violations: {
            welcome: 'Violation Reports help you monitor exam integrity. How can I guide you?',
            quickReplies: [
                'What are violations?',
                'Review pending cases',
                'Verify or dismiss',
                'View violation history',
                'AI detection settings',
                'Flagging sensitivity',
                'Export violation report',
                'Evidence screenshots',
                'Violation types list',
                'Automatic penalties',
                'Student appeals'
            ],
            keywords: {
                'what are violations?':
                    'Violations include tab switching, multi-face detection, and suspicious activity flagged by the proctoring system.',
                'review pending cases':
                    "Go to 'Pending Review' → Click a violation → Examine the evidence (screenshots/logs) → Take action.",
                'verify or dismiss':
                    "Verify if you're sure cheating occurred; Dismiss if it was a false positive or minor mistake.",
                'view violation history':
                    'The History tab stores all resolved cases, including your decisions and any notes added.',
                'ai detection settings':
                    'Adjust what the system monitors (e.g., camera, browser activity) in the Global Security settings.',
                'flagging sensitivity':
                    'You can tune how strictly the AI flags activities like "looking away" in the proctoring configuration.',
                'export violation report':
                    'Generate a summary PDF of all verified violations for a specific exam or student for official records.',
                'evidence screenshots':
                    'The system captures snapshots when a violation is triggered, allowing you to visually confirm the activity.',
                'violation types list':
                    'Common types: Tab Switching, Copy-Paste, Multiple People Detected, and Out of Camera View.',
                'automatic penalties':
                    'You can configure the system to automatically close an exam if too many violations are detected.',
                'student appeals':
                    'View and respond to justifications provided by students for their flagged activities.'
            }
        },
        announcements: {
            welcome:
                'Announcements let you communicate important updates. What would you like to post?',
            quickReplies: [
                'Create announcement',
                'Target specific sections',
                'Schedule posts',
                'Edit or delete',
                'Pin announcement',
                'Rich text formatting',
                'View student views',
                'Announcements archive',
                'Image attachments',
                'Priority alerts',
                'Comment settings'
            ],
            keywords: {
                'create announcement':
                    "Click 'New Announcement' → Enter title/content → Select recipients → Post or schedule.",
                'target specific sections':
                    'Choose specific classes or sections in the recipients dropdown to send targeted messages.',
                'schedule posts':
                    'Set a future date and time for your announcement to automatically publish when needed.',
                'edit or delete':
                    'Use the actions menu on any announcement card to modify content or remove it entirely.',
                'pin announcement':
                    "Pin important messages to the top of the students' feed so they don't miss critical updates.",
                'rich text formatting':
                    'Use the built-in editor to add bold text, lists, and links to your announcements for better clarity.',
                'view student views':
                    'Check the "Seen by" count to see how many students have actually read your announcement.',
                'announcements archive':
                    'Review past announcements that are no longer active or have been replaced by new updates.',
                'image attachments':
                    'You can embed images directly into your announcement to provide visual guides or posters.',
                'priority alerts':
                    'Mark an announcement as High Priority to ensure it stands out in the student notification feed.',
                'comment settings':
                    'Toggle whether students are allowed to leave comments or ask questions on your announcement.'
            }
        },
        profile: {
            welcome: 'Manage your personal information and account security here.',
            quickReplies: [
                'Update profile picture',
                'Change password',
                'Edit personal info',
                'Notification settings',
                'Account security',
                'Link email',
                'Bio and department',
                'Active sessions',
                'Two-factor auth',
                'Profile visibility',
                'Logout all devices'
            ],
            keywords: {
                'update profile picture':
                    'Click the camera icon on your avatar to upload a new photo (JPG/PNG, max 2MB).',
                'change password':
                    'Go to the Security tab, enter your current password, and then set your new one.',
                'edit personal info':
                    'Update your phone number, bio, and department. Name changes may require admin approval.',
                'notification settings':
                    'Choose which events (like exam submissions) trigger email or in-app alerts.',
                'account security':
                    'Enable Two-Factor Authentication (2FA) for an extra layer of protection on your faculty account.',
                'link email':
                    'Ensure your institutional email is linked for official communications and password recovery.',
                'bio and department':
                    'Keep your professional bio and department info up to date for students and colleagues.',
                'active sessions':
                    'Review all devices and locations where your account is currently logged in.',
                'two-factor auth':
                    'Add an extra security step (SMS or App) to prevent unauthorized access to your portal.',
                'profile visibility':
                    'Control what details like your email or bio are visible to other faculty or students.',
                'logout all devices':
                    'Instantly end all active sessions on other computers or mobile devices for security.'
            }
        },
        help: {
            welcome: 'Need assistance? The Help Center connects you with support.',
            quickReplies: [
                'Contact support',
                'View user guides',
                'Report a bug',
                'System requirements',
                'Video tutorials',
                'FAQs',
                'Keyboard shortcuts',
                'Technical support ticket',
                'Search documentation',
                'Feature requests',
                'Contact admin'
            ],
            keywords: {
                'contact support':
                    'Open a support ticket with details of your issue. We usually respond within 24 hours.',
                'view user guides':
                    'Access comprehensive PDF manuals for every feature in the Faculty Portal.',
                'report a bug':
                    'Found an error? Use the Bug Report form to let our technical team know.',
                'system requirements':
                    'Use the latest Chrome or Edge browser for the best experience, especially for live monitoring.',
                'video tutorials':
                    'Watch short walkthrough videos to master complex features like Exam Creation and Grading.',
                faqs: 'Check our Frequently Asked Questions for quick answers to common faculty queries.',
                'keyboard shortcuts':
                    'Learn the shortcuts for faster navigation and common actions within the portal.',
                'technical support ticket':
                    'Submit a formal ticket if you encounter system errors or connectivity issues.',
                'search documentation':
                    'Use the help search bar to find specific guides or troubleshooting steps.',
                'feature requests':
                    'Have an idea to improve the system? Submit your suggestions to our development team.',
                'contact admin':
                    'Reach out to your department administrator for account-level permissions or policy questions.'
            }
        },
        settings: {
            welcome: 'Manage your application preferences and security.',
            quickReplies: [
                'Change theme',
                'Security settings',
                'Notification preferences',
                'Language options',
                'Privacy settings',
                'API access',
                'Session management',
                'Data privacy policy',
                'Export my data',
                'Interface scaling',
                'Accessibility options'
            ],
            keywords: {
                'change theme':
                    'Toggle between Light and Dark mode using the icon in the top navigation bar.',
                'security settings':
                    'Review active sessions and manage 2FA settings for your account.',
                'notification preferences':
                    'Customize exactly which alerts you want to receive and how (email/push).',
                'language options':
                    'The system currently supports English. More languages are planned for future releases.',
                'privacy settings':
                    'Control what information is visible to other faculty members and students.',
                'api access':
                    'Generate API keys for integrating with external tools (available for advanced users).',
                'session management':
                    'See where you are currently logged in and sign out of other devices for security.',
                'data privacy policy':
                    'Read how we handle your personal information and student data within the portal.',
                'export my data':
                    'Download a copy of all your settings and profile information for your records.',
                'interface scaling':
                    'Adjust the text size and layout density to suit your screen or visual preferences.',
                'accessibility options':
                    'Enable high-contrast modes or screen-reader optimizations for a better experience.'
            }
        }
    };

    // Initialize chatbot
    function initChatbot() {
        console.log('Chatbot initialization started');
        usedReplies.clear(); // Reset used questions on init
        const currentPage = getCurrentPage();
        console.log('Current page detected:', currentPage);

        const pageData = pageKnowledgeBases[currentPage] || pageKnowledgeBases.dashboard;

        if (!pageData) {
            console.error('No knowledge base found for page:', currentPage);
            return;
        }

        // Update welcome message
        updateWelcomeMessage(pageData.welcome);

        // Update quick replies with randomization (Limit to 4)
        const randomizedReplies = shuffleArray(pageData.quickReplies || []).slice(0, 4);
        updateQuickReplies(randomizedReplies);

        // Set up event listeners
        setupEventListeners(pageData);
        console.log('Chatbot initialization complete');
    }

    function updateWelcomeMessage(message) {
        const welcomeMsg = document.querySelector('.chat-message.bot .message-bubble');
        if (welcomeMsg) {
            welcomeMsg.textContent = message || 'How can I assist you today?';
        }
    }

    function updateQuickReplies(replies) {
        const quickRepliesContainer = document.getElementById('quickReplies');
        if (quickRepliesContainer && replies) {
            // Filter out any undefined or empty strings
            const validReplies = replies.filter(
                (r) => r && typeof r === 'string' && r.trim() !== ''
            );

            if (validReplies.length > 0) {
                quickRepliesContainer.innerHTML = validReplies
                    .map(
                        (reply) =>
                            `<div class="quick-reply-btn" data-reply="${reply}">${reply}</div>`
                    )
                    .join('');
                quickRepliesContainer.style.display = 'grid';
                quickRepliesContainer.classList.add('active');
            } else {
                quickRepliesContainer.style.display = 'none';
                quickRepliesContainer.classList.remove('active');
            }
        }
    }

    function setupEventListeners(pageData) {
        const fabBtn = document.getElementById('chatbotFab');
        const chatModal = document.getElementById('chatbotModal');
        const closeBtn = document.getElementById('chatbotClose');

        if (!fabBtn || !chatModal) {
            console.error('Chatbot elements not found: FAB or Modal');
            return;
        }

        fabBtn.addEventListener('click', () => {
            chatModal.classList.toggle('active');
            fabBtn.classList.toggle('active');

            const icon = fabBtn.querySelector('i');
            if (icon) {
                if (fabBtn.classList.contains('active')) {
                    icon.classList.remove('fa-robot');
                    icon.classList.add('fa-times');
                } else {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-robot');
                }
            }
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                chatModal.classList.remove('active');
                fabBtn.classList.remove('active');

                const icon = fabBtn.querySelector('i');
                if (icon) {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-robot');
                }
            });
        }

        // Handle quick reply clicks via delegation on container
        const qrContainer = document.getElementById('quickReplies');
        if (qrContainer) {
            qrContainer.addEventListener('click', (e) => {
                if (e.target.classList.contains('quick-reply-btn')) {
                    const reply = e.target.getAttribute('data-reply');
                    if (reply && reply !== 'undefined') {
                        handleQuickReply(reply, pageData);
                    }
                }
            });
        }

        // Handle external open buttons
        const openChatbotBtns = document.querySelectorAll('#openChatbot, #openChatbotCard');
        openChatbotBtns.forEach((btn) => {
            btn?.addEventListener('click', () => {
                chatModal.classList.add('active');
                fabBtn.classList.add('active');
                const icon = fabBtn.querySelector('i');
                if (icon) {
                    icon.classList.remove('fa-robot');
                    icon.classList.add('fa-times');
                }
            });
        });
    }

    function handleQuickReply(replyText, pageData) {
        usedReplies.add(replyText);

        const qrContainer = document.getElementById('quickReplies');
        if (qrContainer) {
            qrContainer.style.display = 'none';
            qrContainer.innerHTML = '';
            qrContainer.classList.remove('active');
        }

        addMessage(replyText, 'user');

        setTimeout(() => {
            const response = generateResponse(replyText, pageData);
            addMessage(response, 'bot');

            // Show options after bot response
            setTimeout(() => {
                showPostResponseOptions(pageData);
            }, 600);
        }, 500);
    }

    function showPostResponseOptions(pageData) {
        const messagesContainer = document.getElementById('chatbotMessages');
        if (!messagesContainer) return;

        const optionsDiv = document.createElement('div');
        optionsDiv.className = 'chat-message bot options-message';

        const avatar = document.createElement('div');
        avatar.className = 'message-avatar bot';
        avatar.innerHTML = '<i class="fas fa-robot"></i>';

        const content = document.createElement('div');
        content.className = 'message-content';

        const bubble = document.createElement('div');
        bubble.className = 'message-bubble bot options-bubble';
        bubble.innerHTML = `
            <div class="option-title">What would you like to do next?</div>
            <div class="option-buttons-container">
                <button class="chat-option-btn" data-action="report">
                    <i class="fas fa-flag me-1"></i> Submit Report
                </button>
                <button class="chat-option-btn" data-action="ask-another">
                    <i class="fas fa-question-circle me-1"></i> Ask Another Question
                </button>
            </div>
        `;

        content.appendChild(bubble);
        optionsDiv.appendChild(avatar);
        optionsDiv.appendChild(content);

        messagesContainer.appendChild(optionsDiv);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;

        // Add listeners
        const reportBtn = optionsDiv.querySelector('[data-action="report"]');
        const askBtn = optionsDiv.querySelector('[data-action="ask-another"]');

        if (reportBtn) {
            reportBtn.onclick = () => {
                optionsDiv.remove(); // Remove buttons after selection
                handleReportIssue(pageData);
            };
        }

        if (askBtn) {
            askBtn.onclick = () => {
                optionsDiv.remove(); // Remove buttons after selection
                handleAskAnother(pageData);
            };
        }
    }

    function handleAskAnother(pageData) {
        addMessage('Ask Another Question', 'user');
        setTimeout(() => {
            addMessage(
                'Sure! Here are some other things I can help you with in this section:',
                'bot'
            );
            showRemainingQuestions(pageData);
        }, 500);
    }

    function showRemainingQuestions(pageData) {
        const allReplies = pageData.quickReplies || [];
        const remaining = allReplies.filter(
            (r) => !usedReplies.has(r) && r !== undefined && r !== null
        );

        if (remaining.length === 0) {
            addMessage(
                "You've asked everything available for this section! Feel free to contact support if you need more help.",
                'bot'
            );
            return;
        }

        // Shuffle remaining and pick 4
        const randomizedRemaining = shuffleArray(remaining).slice(0, 4);

        updateQuickReplies(randomizedRemaining);
        const qrContainer = document.getElementById('quickReplies');
        if (qrContainer) {
            qrContainer.style.display = 'grid';
            qrContainer.classList.add('active');
        }
    }

    function handleReportIssue(pageData) {
        addMessage('Submit Report', 'user');
        setTimeout(() => {
            addMessage(
                "I'm sorry to hear you're having trouble. If you've encountered an issue or a bug, please contact our technical support team or check the Help Center for troubleshooting guides.",
                'bot'
            );
            // Show follow-up questions after report message
            setTimeout(() => {
                showRemainingQuestions(pageData);
            }, 800);
        }, 500);
    }

    function addMessage(text, sender) {
        const messagesContainer = document.getElementById('chatbotMessages');
        if (!messagesContainer) return;

        const messageDiv = document.createElement('div');
        messageDiv.className = `chat-message ${sender}`;

        const avatar = document.createElement('div');
        avatar.className = `message-avatar ${sender}`;
        avatar.innerHTML =
            sender === 'bot' ? '<i class="fas fa-robot"></i>' : '<i class="fas fa-user"></i>';

        const content = document.createElement('div');
        content.className = 'message-content';

        const bubble = document.createElement('div');
        bubble.className = `message-bubble ${sender}`;
        bubble.textContent = text;

        content.appendChild(bubble);

        if (sender === 'bot') {
            messageDiv.appendChild(avatar);
            messageDiv.appendChild(content);
        } else {
            messageDiv.appendChild(content);
            messageDiv.appendChild(avatar);
        }

        messagesContainer.appendChild(messageDiv);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    function generateResponse(message, pageData) {
        if (!message) return 'I am here to help!';
        const lowerMessage = message.toLowerCase().trim();

        if (pageData.keywords) {
            for (const [key, response] of Object.entries(pageData.keywords)) {
                if (lowerMessage === key || lowerMessage.includes(key)) {
                    return response;
                }
            }
        }

        return 'I can help you with that! Please check the relevant section in the page or contact support if you need further assistance.';
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initChatbot);
    } else {
        initChatbot();
    }
})();
