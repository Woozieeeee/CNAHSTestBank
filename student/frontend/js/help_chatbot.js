/**
 * Global Chatbot System - Florence AI
 * AI-powered nursing assistant with advanced question answering for all pages
 */

(function () {
    'use strict';

    // Context from PHP
    const context = window.chatbotContext || { page: 'dashboard', pageName: 'Dashboard' };

    // Page-specific knowledge bases (aligned with current portal sections)
    const pageKnowledgeBases = {
        dashboard: {
            welcome:
                "You're on the Dashboard. I can help you understand your overview cards, shortcut actions, and notifications.",
            quickReplies: [
                'Explain the dashboard cards',
                'Where can I check my GPA?',
                'Show upcoming tasks',
                'Open exams list'
            ],
            keywords: {
                explain:
                    'Dashboard cards show: Student ID & role, Current Courses count, Upcoming Exams, Overall Grade (with range selector), and quick stats. Each card links to its full section.',
                'dashboard cards':
                    'Dashboard cards show: Student ID & role, Current Courses count, Upcoming Exams, Overall Grade (with range selector), and quick stats. Each card links to its full section.',
                gpa: "Your latest GPA and grade trend live in the Performance Summary widget. Click 'Open Progress' to dive into detailed analytics.",
                'check my gpa':
                    "Your GPA is displayed in the Overall Grade card on your dashboard. Click 'Open Progress' for detailed breakdowns by course and term.",
                upcoming:
                    'The Upcoming Exams and Next Assessments cards list the next items on your schedule with quick links to view all.',
                'upcoming tasks':
                    "Upcoming tasks appear in the Upcoming Exams card. Click 'View All Exams' to see your complete schedule with dates and times.",
                'show upcoming':
                    "Upcoming tasks appear in the Upcoming Exams card. Click 'View All Exams' to see your complete schedule with dates and times.",
                'open exams':
                    "Click the 'View All Exams' button on the Upcoming Exams card, or use the sidebar menu to navigate to the Exams page.",
                'exams list':
                    "Click the 'View All Exams' button on the Upcoming Exams card, or use the sidebar menu to navigate to the Exams page.",
                notifications:
                    'Dashboard notifications highlight new announcements, course updates, and support messages. They refresh automatically every time you sign in.',
                shortcuts:
                    'Use the dashboard quick action buttons to jump straight to Exams, Resources, or My Progress without leaving the page.'
            }
        },
        exams: {
            welcome:
                'Welcome to the Exams portal. Here you can find your upcoming tests, review past scores, and check missed exams.',
            quickReplies: [
                'Show available exams',
                'View my exam history',
                'What if I miss an exam?',
                'How to use filters'
            ],
            keywords: {
                available:
                    "Click the 'Available Exams' tab to see tests you can take right now. If a test is locked, check the difficulty requirements.",
                'show available':
                    "Click the 'Available Exams' tab to see tests you can take right now. If a test is locked, check the difficulty requirements.",
                history:
                    "Click the 'Completed Exams' tab to see your past scores, percentile rank, and class averages.",
                'exam history':
                    "Click the 'Completed Exams' tab to see your past scores, percentile rank, and class averages.",
                missed: "The 'Missed Exams' tab lists any tests you didn't take during their open window. Contact your instructor if you have a valid reason.",
                'miss an exam':
                    "The 'Missed Exams' tab lists any tests you didn't take during their open window. Contact your instructor if you have a valid reason.",
                filters:
                    "Use the 'Filter' button to sort by status or type (Standard/Adaptive), or click the difficulty capsules (Easy, Medium, Hard) to filter by level.",
                'use filters':
                    "Use the 'Filter' button to sort by status or type (Standard/Adaptive), or click the difficulty capsules (Easy, Medium, Hard) to filter by level.",
                launch: "To start an exam, go to 'Available Exams' and click the 'Start Exam' button on the card. Ensure you have a stable connection."
            }
        },
        my_progress: {
            welcome:
                'My Progress tracks your performance trends, grade distribution, and practice insights. What would you like to explore?',
            quickReplies: [
                'Show me my grade trends',
                'Where are my strengths?',
                'Export my progress report',
                'How do I improve?'
            ],
            keywords: {
                trend: 'The Overall Performance graph visualizes your scores term-by-term. Hover or tap data points to reveal exact percentages.',
                'grade trends':
                    'The Overall Performance graph shows your score progression over time. Each point represents an exam or assessment. Hover to see exact scores and dates.',
                'show me my':
                    'The Overall Performance graph shows your score progression over time. Each point represents an exam or assessment. Hover to see exact scores and dates.',
                strength:
                    'Strengths and focus areas are summarized in the Progress Insights panel. Use them to prioritize review time.',
                'where are my':
                    'Your strengths appear in the Progress Insights section, showing subjects where you score consistently high. Focus areas highlight topics needing more review.',
                'my strengths':
                    'Your strengths appear in the Progress Insights section, showing subjects where you score consistently high. Focus areas highlight topics needing more review.',
                export: "Click the 'Download Progress PDF' button in the report header to export a shareable snapshot of your grades.",
                'progress report':
                    "Look for the 'Download Report' or 'Export PDF' button at the top of My Progress. This generates a comprehensive report with all your grades and analytics.",
                'export my':
                    "Look for the 'Download Report' or 'Export PDF' button at the top of My Progress. This generates a comprehensive report with all your grades and analytics.",
                improve:
                    'Combine progress insights with practice sets in Resources and revisit flagged exams to close the gaps faster.',
                'how do i improve':
                    "Review your weak areas in Progress Insights, use practice questions in Resources for those topics, study consistently, and don't hesitate to ask instructors for help."
            }
        },
        resources: {
            welcome:
                'Resources houses study packs, videos, and the Practice hub. Need help finding something specific?',
            quickReplies: [
                'Find nursing study sets',
                'How do practice modes work?',
                'Download materials',
                'Show recent uploads'
            ],
            keywords: {
                nursing:
                    "Use the search bar or filters to find nursing-specific materials. Look for tags like 'Fundamentals', 'Med-Surg', 'Pharmacology', or 'Clinical Skills'.",
                'study sets':
                    "Use the search bar or filters to find nursing-specific materials. Look for tags like 'Fundamentals', 'Med-Surg', 'Pharmacology', or 'Clinical Skills'.",
                'find nursing':
                    "Use the search bar or filters to find nursing-specific materials. Look for tags like 'Fundamentals', 'Med-Surg', 'Pharmacology', or 'Clinical Skills'.",
                practice:
                    'Practice modes include Flashcards, Learn, and Test. Start with Flashcards for quick recall, then progress to Learn and Test for mastery.',
                'practice modes':
                    'Three modes available: 1) Flashcards (flip cards for quick review), 2) Learn (adaptive questions with hints), 3) Test (timed quiz mode). Choose based on your study goal!',
                'how do practice':
                    'Three modes available: 1) Flashcards (flip cards for quick review), 2) Learn (adaptive questions with hints), 3) Test (timed quiz mode). Choose based on your study goal!',
                download:
                    'Select any resource card and use the download icon. We support PDF, video, and slide decks depending on the material.',
                'download materials':
                    'Click the download icon (arrow pointing down) on any resource card. PDFs, videos, and slides can be saved for offline study.',
                recent: "Sort by 'Newest' to bring the latest uploads to the top of your resource list.",
                'recent uploads':
                    "Click the 'Sort by' dropdown and select 'Newest' or 'Recently Added' to see the most recent materials uploaded by instructors.",
                'show recent':
                    "Click the 'Sort by' dropdown and select 'Newest' or 'Recently Added' to see the most recent materials uploaded by instructors.",
                filter: 'Use the scope tabs (All, From Your Teachers, Saved) and left-side categories to narrow by topic, course, or media type.'
            }
        },
        violation_history: {
            welcome:
                'Academic Integrity keeps your record transparent. Ask me about statuses, appeals, or prevention tips.',
            quickReplies: [
                'Explain violation types',
                'How do appeals work?',
                'Show prevention checklist',
                'Contact integrity office'
            ],
            keywords: {
                type: 'Violations are categorized by severity (Warning, Minor, Major). Each entry lists the policy breached, assigned penalty, and resolution.',
                'violation types':
                    'Violations are categorized as: Warning (first-time minor issues), Minor (policy breaches), Major (academic dishonesty). Each has different consequences and appeal processes.',
                'explain violation':
                    'Violations are categorized as: Warning (first-time minor issues), Minor (policy breaches), Major (academic dishonesty). Each has different consequences and appeal processes.',
                appeal: "Use the 'File Appeal' button on a violation card, provide supporting context, and our integrity panel will review it within 3-5 business days.",
                'appeals work':
                    "Click 'File Appeal' on the violation record, write a detailed explanation with supporting evidence, submit it, and the integrity committee will review within 3-5 business days.",
                'how do appeals':
                    "Click 'File Appeal' on the violation record, write a detailed explanation with supporting evidence, submit it, and the integrity committee will review within 3-5 business days.",
                prevention:
                    'Key reminders: submit original work, monitor exam timers, avoid sharing credentials, and clarify guidelines with instructors early.',
                'prevention checklist':
                    'Avoid violations by: 1) Submitting original work, 2) Citing sources properly, 3) Following exam rules strictly, 4) Not sharing login credentials, 5) Asking instructors when unsure.',
                'show prevention':
                    'Avoid violations by: 1) Submitting original work, 2) Citing sources properly, 3) Following exam rules strictly, 4) Not sharing login credentials, 5) Asking instructors when unsure.',
                contact:
                    "For urgent concerns, email integrity@cnahs.edu or open a support ticket tagged 'Academic Integrity'.",
                'integrity office':
                    "Contact the Academic Integrity Office at integrity@cnahs.edu, call (02) 1234-5678 ext. 301, or submit a ticket tagged 'Academic Integrity'.",
                'contact integrity':
                    "Contact the Academic Integrity Office at integrity@cnahs.edu, call (02) 1234-5678 ext. 301, or submit a ticket tagged 'Academic Integrity'."
            }
        },
        announcements: {
            welcome:
                'Announcements keeps you looped into campus updates. Want help finding something important?',
            quickReplies: [
                'Filter announcements',
                'Mark everything read',
                'Find urgent updates',
                'Subscribe to alerts'
            ],
            keywords: {
                filter: 'Use the category chips (General, Exams, Events, System) to keep the list focused on what matters right now.',
                'filter announcements':
                    "Click the category buttons at the top: 'All', 'General', 'Exams', 'Events', or 'System' to filter announcements by type.",
                mark: "Click the 'Mark All Read' action in the toolbar to reset your unread counter once you're up to date.",
                'mark everything':
                    "Look for the 'Mark All as Read' button in the toolbar (usually top-right). Click it to clear all unread badges at once.",
                'everything read':
                    "Look for the 'Mark All as Read' button in the toolbar (usually top-right). Click it to clear all unread badges at once.",
                urgent: "Urgent notices wear a red 'Important' badge and stay pinned to the top until acknowledged.",
                'urgent updates':
                    "Important announcements have a red 'Urgent' or 'Important' badge and stay pinned at the top. Click to read and acknowledge them.",
                'find urgent':
                    "Important announcements have a red 'Urgent' or 'Important' badge and stay pinned at the top. Click to read and acknowledge them.",
                subscribe:
                    'Toggle notification preferences under Settings > Notifications to receive email or push alerts for new announcements.',
                'subscribe to alerts':
                    "Go to Settings > Notifications and enable 'Announcements' to receive email or push notifications when new announcements are posted.",
                alerts: "Go to Settings > Notifications and enable 'Announcements' to receive email or push notifications when new announcements are posted."
            }
        },
        settings: {
            welcome:
                'Settings lets you control your profile, security, and notifications. Which area do you want to update?',
            quickReplies: [
                'Change my password',
                'Update my profile photo',
                'Notification preferences',
                'Enable dark mode'
            ],
            keywords: {
                password:
                    'Navigate to Settings > Security, verify your current password, then enter and confirm the new one to save changes securely.',
                'change my password':
                    "Go to Settings > Security tab, enter your current password for verification, type your new password twice, then click 'Save Changes'.",
                'change password':
                    "Go to Settings > Security tab, enter your current password for verification, type your new password twice, then click 'Save Changes'.",
                'profile photo':
                    'In Settings > Profile tap the avatar placeholder, upload a 1:1 image, and crop as needed before saving.',
                'update my profile':
                    "In Settings > Profile, click your avatar circle, choose 'Upload Photo', select a square image (1:1 ratio works best), crop if needed, then save.",
                'update profile':
                    "In Settings > Profile, click your avatar circle, choose 'Upload Photo', select a square image (1:1 ratio works best), crop if needed, then save.",
                notification:
                    'Settings > Notifications lets you choose email, SMS, or in-app alerts per category.',
                'notification preferences':
                    'Go to Settings > Notifications to control which alerts you receive. Toggle email, SMS, or in-app notifications for exams, announcements, grades, and more.',
                preferences:
                    'Go to Settings > Notifications to control which alerts you receive. Toggle email, SMS, or in-app notifications for exams, announcements, grades, and more.',
                'dark mode':
                    'Toggle the Theme switch at the top-right of Settings to flip between light and dark instantly.',
                'enable dark':
                    'Look for the Theme toggle (sun/moon icon) in the top-right corner of Settings or the navbar. Click it to switch between light and dark mode instantly.'
            }
        },
        section: {
            welcome:
                "You're in the Subject Details view. Here you can access modules, view quick stats, and manage your course work.",
            quickReplies: [
                'Who is the instructor?',
                'Open resources',
                'Check my progress',
                'Show active exams'
            ],
            keywords: {
                instructor:
                    "The instructor's name is displayed at the top of the page, just below the subject title.",
                'who is the instructor':
                    "The instructor's name is displayed at the top of the page, just below the subject title.",
                resources:
                    "Click the 'Resources' card to access course materials, PDFs, videos, and lecture notes for this subject.",
                'open resources':
                    "Click the 'Resources' card to access course materials, PDFs, videos, and lecture notes for this subject.",
                progress:
                    "Click the 'My Progress' card to track your performance, grades, and attendance for this specific subject.",
                'check my progress':
                    "Click the 'My Progress' card to track your performance, grades, and attendance for this specific subject.",
                exams: "Click the 'Exams' card to take assigned exams, quizzes, and view upcoming schedules.",
                'show active exams':
                    "Check the 'Quick Stats' sidebar for the count of Active Exams, or click the 'Exams' module to view them.",
                stats: "The 'Quick Stats' sidebar on the right shows Active Exams, total Resources, and your current Average Grade.",
                'quick stats':
                    "The 'Quick Stats' sidebar on the right shows Active Exams, total Resources, and your current Average Grade."
            }
        },
        help: {
            welcome:
                "You're in Help & Support. I can assist with common fixes or help you raise a ticket.",
            quickReplies: [
                'Reset my password',
                'Troubleshoot exam issues',
                'Contact support',
                'View FAQs'
            ],
            keywords: {
                reset: 'Password reset lives under Settings > Security. Need a link sent to your email instead? I can trigger a support request for you.',
                'reset my password':
                    "If logged in: go to Settings > Security. If locked out: use the 'Forgot Password' link on the login page to receive a reset email.",
                'reset password':
                    "If logged in: go to Settings > Security. If locked out: use the 'Forgot Password' link on the login page to receive a reset email.",
                troubleshoot:
                    'For exam glitches, refresh the page, clear browser cache, and ensure only one device is logged in. Persistent issues should be reported via ticket.',
                'troubleshoot exam':
                    'For exam issues: 1) Refresh the page, 2) Clear browser cache (Ctrl+Shift+Delete), 3) Log out other devices, 4) Try a different browser. Still broken? Create a support ticket.',
                'exam issues':
                    'For exam issues: 1) Refresh the page, 2) Clear browser cache (Ctrl+Shift+Delete), 3) Log out other devices, 4) Try a different browser. Still broken? Create a support ticket.',
                contact:
                    'Reach support via support@cnahs.edu, hotline (02) 1234-5678, or by submitting a ticket through this page.',
                'contact support':
                    "Email: support@cnahs.edu | Phone: (02) 1234-5678 (Mon-Fri, 8AM-5PM) | Ticket: Use the 'Create Ticket' button on this page for 24/7 support.",
                faq: "Scroll to the FAQ section below for step-by-step guides, or ask me anything specific and I'll point you to the right article.",
                'view faqs':
                    'Scroll down to the FAQ section on this page for common questions and step-by-step guides. Use Ctrl+F to search for specific topics.'
            }
        }
    };

    // Initialize Page Knowledge Base
    const pageKB = pageKnowledgeBases[context.page] || pageKnowledgeBases.help;

    // Conversational AI - Greetings & Basic Interactions (Expanded)
    const conversationalAI = {
        // Standard greetings
        hi: "Hi there! 👋 I'm Florence, your CNAHS Test Bank assistant. How can I help you today?",
        hello: "Hello! 😊 I'm Florence. I'm here to assist you with anything you need. What can I help you with?",
        hey: "Hey! 👋 I'm Florence, your AI assistant. What would you like help with today?",
        'good morning': "Good morning! ☀️ I hope you're having a great day! How can I assist you?",
        'good afternoon': 'Good afternoon! 😊 How can I help you today?',
        'good evening': 'Good evening! 🌙 What can I help you with tonight?',
        'good night': 'Good night! 🌙 Rest well, and feel free to reach out anytime you need help!',
        greetings: "Greetings! I'm Florence, your AI assistant. How may I assist you today?",

        // Casual greetings
        'whats up': 'Not much, just here to help you! 😊 What can I assist you with today?',
        sup: "Hey! 👋 I'm here to help. What do you need?",
        yo: 'Yo! 👋 What can I help you with?',
        howdy: "Howdy! 🤠 I'm Florence. What brings you here today?",
        hiya: "Hiya! 👋 I'm ready to help. What do you need?",

        // How are you variations
        'how are you':
            "I'm doing great, thank you for asking! 😊 I'm here and ready to help you with your studies. How are you doing?",
        'how are you doing': "I'm doing wonderful! 😊 Always ready to assist. How about you?",
        'hows it going':
            "It's going great! I'm here to help you succeed. What can I do for you today?",
        'how you doing': "I'm doing fantastic! 😊 Ready to help you with whatever you need.",

        // Gratitude responses
        thank: "You're welcome! I'm always here to help. If you have any other questions, feel free to ask! 😊",
        thanks: "Anytime! I'm here whenever you need me. 😊",
        'thank you': "You're very welcome! Happy to help anytime. 😊",
        thx: 'No problem! Glad I could help! 😊',
        ty: "You're welcome! Feel free to ask anything else.",
        appreciate: 'I appreciate you too! Let me know if you need anything else. 😊',

        // Farewells
        bye: "Goodbye! 👋 Good luck with your studies. I'll be here if you need me!",
        goodbye: 'Goodbye! Take care and study well! 👋',
        'see you': "See you later! 👋 Don't hesitate to come back if you need help!",
        later: 'Catch you later! 👋 Good luck with everything!',
        cya: "See ya! 👋 I'll be here when you need me!",

        // Positive feedback
        awesome: 'Glad you think so! 😊 Let me know if you need anything else.',
        great: "That's great! 😊 Anything else I can help with?",
        perfect: "Perfect! 😊 I'm here if you need more assistance.",
        nice: 'Nice! 😊 What else can I help you with?',
        cool: 'Cool! 😊 Feel free to ask me anything else.',
        ok: 'Okay! Let me know if you need anything else. 😊',
        okay: "Alright! I'm here if you have more questions. 😊",

        // Negative feedback / confusion
        confused:
            'I understand it can be confusing. Let me try to explain better. What specific part would you like me to clarify?',
        'dont understand': 'No worries! Let me break it down differently. What part is unclear?',
        'not clear':
            'I apologize for the confusion. Let me explain it another way. What would you like me to clarify?',
        help: "Of course! I'm here to help. What do you need assistance with?",
        stuck: "I'm here to help you get unstuck! Tell me what you're working on and I'll guide you through it."
    };

    // General knowledge base (applies to all pages) - Expanded
    const generalKnowledge = {
        // Account & Security
        'reset password':
            "You can reset your password in Settings > Security. If you forgot it completely, use the 'Send reset link' option on the login screen.",
        'change password':
            'Head to Settings > Security, verify your current password, then enter and confirm the new one to save.',
        'forgot password':
            "No problem! Use the 'Forgot Password' link on the login page to receive a reset email, or go to Settings > Security if you're already logged in.",
        login: 'To log in, visit the login page and enter your student ID and password. Having trouble? I can help you reset your password or contact support.',
        logout: "To log out, click your profile picture in the sidebar and select 'Logout' from the dropdown menu.",
        account:
            'For account management, go to Settings where you can update your profile, change password, manage notifications, and adjust privacy settings.',
        profile:
            'Update your profile in Settings > Profile. You can change your photo, contact info, and personal details there.',

        // Technical Support
        'technical issue':
            'Standard fixes: refresh the page, clear your browser cache, ensure only one session is active, and try Chrome/Firefox/Opera GX. Still stuck? I can help you log a ticket.',
        error: "If you're seeing an error, try refreshing the page first. If it persists, take a screenshot and create a support ticket so our team can investigate.",
        bug: 'Found a bug? Please report it via a support ticket with details about what happened and when. Screenshots are super helpful!',
        'not working':
            'Sorry to hear that! First, try refreshing the page and clearing your cache. If the issue continues, I can help you create a support ticket.',
        slow: 'If the portal is running slow, try clearing your browser cache, closing unused tabs, or switching to a different browser like Chrome or Firefox.',
        loading:
            'If pages are taking too long to load, check your internet connection and try refreshing. Still slow? Clear your browser cache or try a different browser.',
        crash: 'If the page crashed, try refreshing it. If crashes keep happening, clear your browser cache and create a support ticket with details about when it happens.',

        // Support & Contact
        'support ticket':
            'Need human assistance? I can open the support ticket drawer for you so our help desk can follow up.',
        contact:
            'Support channels: support@cnahs.edu, hotline (02) 1234-5678, or submit a ticket via Help & Support.',
        support:
            'Our support team is here to help! You can email support@cnahs.edu, call (02) 1234-5678, or create a ticket through Help & Support.',
        email: 'You can email our support team at support@cnahs.edu for assistance. For faster response, create a support ticket through the portal.',
        phone: 'Call our support hotline at (02) 1234-5678 during business hours (Mon-Fri, 8AM-5PM). For 24/7 help, create a support ticket.',
        'help desk':
            'Our help desk is available via support ticket, email (support@cnahs.edu), or phone (02) 1234-5678. How can I assist you right now?',

        // About Florence
        'who are you':
            "I'm Florence, your CNAHS Test Bank assistant inspired by Florence Nightingale. My goal is to keep you on track academically and technically.",
        'what can you do':
            'I guide you through portal navigation, exams, resources, study planning, and support requests. Ask me about anything on the current page or general study tips!',
        'your name':
            "I'm Florence! Named after Florence Nightingale, the founder of modern nursing. I'm here to help you succeed in your studies.",
        'are you real':
            "I'm an AI assistant, but I'm very real in my ability to help you! I can answer questions, guide you through the portal, and connect you with human support when needed.",
        'are you human':
            "I'm an AI assistant, not human, but I'm designed to help you just like a real support person would! For complex issues, I can connect you with our human support team.",

        // Navigation
        navigate:
            'You can navigate using the sidebar menu on the left. What section would you like to visit? Dashboard, Exams, Resources, My Progress, or something else?',
        where: "Looking for something specific? Tell me what you need and I'll point you in the right direction!",
        find: 'What are you trying to find? I can help you locate features, resources, or information in the portal.',
        'go to':
            'Where would you like to go? I can guide you to any section: Dashboard, Exams, Resources, My Progress, Settings, or Help & Support.',

        // General Portal Info
        'how to use':
            'The portal has several sections: Dashboard (overview), Exams (take tests), Resources (study materials), My Progress (grades & analytics), and more. What would you like to learn about?',
        tutorial:
            'I can walk you through any feature! What would you like to learn? How to take exams, access resources, check grades, or something else?',
        guide: "I'm here to guide you! What do you need help with? Exams, resources, progress tracking, or general navigation?",
        instructions:
            'I can provide step-by-step instructions for any task. What would you like to do?'
    };

    // Advanced AI Knowledge Base - Nursing & Academic Topics (Expanded)
    const advancedKnowledge = {
        // Nursing-Specific
        nursing:
            'Looking for nursing-specific content? Visit Resources > Practice to access NCLEX-style drills, clinical skills refreshers, and care plan templates.',
        nclex: 'NCLEX prep roadmap: practice 75-question blocks twice weekly, review rationales immediately, and track weak categories inside My Progress.',
        clinical:
            'Clinical preparation checklist: review your competency guide, print log sheets, double-check uniform requirements, and pack PPE one day ahead.',
        medication:
            'For med calculations, revisit dimensional analysis practice sets and always confirm safe dose ranges against the latest drug handbook.',
        pharmacology:
            'Pharmacology resources are in Resources > Study Materials. Focus on drug classes, mechanisms, side effects, and nursing considerations.',
        anatomy:
            'Use the Anatomy video playlist plus labelled diagrams in Resources. Pair it with self-quizzes in Practice mode for retention.',
        physiology:
            'Physiology concepts are best learned through videos and diagrams in Resources. Connect each system to clinical applications for better retention.',
        pathophysiology:
            'Pathophysiology study tip: understand the normal first, then learn what goes wrong. Use case studies in Resources to apply concepts.',
        'care plan':
            'Care plan templates and examples are in Resources. Remember: Assessment → Diagnosis → Planning → Implementation → Evaluation (ADPIE).',
        'nursing diagnosis':
            'Nursing diagnoses follow NANDA format. Check Resources for the complete list and examples of how to write them correctly.',

        // Study Strategies
        'study tips':
            'Smart study plan: use spaced repetition (e.g., 3-day review cycle), mix practice questions with summaries, and block 25-minute focused sessions with 5-minute breaks.',
        'how to study':
            'Effective study methods: 1) Active recall (test yourself), 2) Spaced repetition (review over time), 3) Practice questions, 4) Teach concepts to others, 5) Connect theory to clinical practice.',
        'study plan':
            "Create a study schedule: allocate time for each subject, include practice questions daily, schedule review sessions, and don't forget breaks! Check your Dashboard for upcoming deadlines.",
        'study schedule':
            'Build your schedule around your clinical shifts and classes. Block 2-3 hour study sessions with 10-minute breaks. Use Sunday evenings to plan the week ahead.',
        memorize:
            'Memory techniques: use mnemonics, create acronyms, draw diagrams, teach others, and practice active recall. Flashcards in Resources are great for memorization!',
        flashcards:
            'Flashcards are perfect for memorization! Create your own in Resources > Practice, or use existing sets. Review them daily using spaced repetition.',
        'practice questions':
            'Practice questions are essential! Use them in Resources > Practice. Always review rationales, especially for wrong answers. Track your progress in My Progress.',

        // Time Management
        'time management':
            'Reserve Sunday evenings to review the dashboard, sync deadlines to your calendar, and create a weekly priority list—clinical shifts included.',
        deadline:
            'Track all deadlines in your Dashboard. Set reminders 3 days before due dates. Prioritize by urgency and importance using the Eisenhower Matrix.',
        procrastination:
            'Beat procrastination: break tasks into small steps, start with just 5 minutes, remove distractions, and reward yourself after completing tasks.',
        organize:
            'Stay organized: use a planner or calendar app, create weekly to-do lists, prioritize tasks, and review your Dashboard daily for updates.',
        balance:
            "Balance study and life: schedule study blocks, include breaks and self-care, maintain sleep hygiene, and don't skip meals. Your health matters!",

        // Exam Preparation
        'exam readiness':
            'Before any timed exam: test your browser, close background apps, keep your student ID visible, and have support contacts bookmarked.',
        'exam prep':
            'Exam prep checklist: review all materials, take practice tests, get good sleep, eat well, arrive early (or log in early), and stay calm!',
        'exam tips':
            'Exam-taking tips: read questions carefully, eliminate wrong answers first, manage your time, flag difficult questions to review later, and trust your preparation!',
        'test anxiety':
            "Test anxiety is normal! Manage it with: deep breathing, positive self-talk, good preparation, adequate sleep, and arriving/logging in early. You've got this!",
        'exam strategy':
            'Smart exam strategy: 1) Read all instructions, 2) Answer easy questions first, 3) Flag difficult ones, 4) Eliminate wrong answers, 5) Review flagged questions, 6) Check your work.',
        exam: 'Prep checklist: confirm the schedule in Exams, review rules on the exam details panel, and make sure you launch within the allowed window.',
        test: 'Test preparation: study consistently, take practice tests, review weak areas, get adequate rest, and stay confident. Check Exams for your schedule.',
        quiz: "Quizzes help reinforce learning! Use practice quizzes in Resources regularly. They're great for identifying weak areas before major exams.",

        // Academic Success
        'improve grades':
            'To improve grades: identify weak areas in My Progress, use practice questions, attend study groups, ask instructors for help, and maintain consistent study habits.',
        'better grades':
            'Better grades come from: consistent study, active learning, practice questions, good time management, adequate sleep, and asking for help when needed.',
        failing:
            "If you're struggling, don't give up! Review My Progress to identify weak areas, use Resources for extra practice, consider tutoring, and talk to your instructors. We're here to help!",
        struggling:
            "Struggling is part of learning! Identify specific challenges, use available resources, form study groups, seek help from instructors, and don't hesitate to contact support.",
        motivation:
            "Stay motivated: set small achievable goals, track your progress, celebrate wins, remember your 'why', take breaks, and connect with supportive peers.",
        stress: "Manage stress with: regular breaks, exercise, good sleep, healthy eating, time management, and talking to someone. Remember, it's okay to ask for help!",

        // Resources & Tools
        resources:
            'Resources has everything: study materials, videos, practice sets, and more. Use filters to find what you need quickly!',
        videos: 'Video tutorials are in Resources > Videos. They cover key concepts with visual explanations. Great for visual learners!',
        materials:
            'Study materials are organized by subject in Resources. Download PDFs, watch videos, or use practice sets—whatever works for your learning style!',
        download:
            'Download materials from Resources by clicking the download icon on any resource card. Save them for offline study!',

        // Grades & Progress
        grades: "Check your grades in My Progress. You'll see detailed breakdowns, trends over time, and areas for improvement. Click any course for more details.",
        gpa: 'Your GPA is calculated automatically and shown in My Progress and Dashboard. It updates after each graded exam or assignment.',
        progress:
            "Track your progress in My Progress. You'll see performance trends, strengths, weak areas, and detailed analytics to guide your study plan.",
        performance:
            'View your performance analytics in My Progress. The graphs show trends over time, helping you identify patterns and areas needing attention.'
    };

    // DOM Elements
    const chatbotFab = document.getElementById('chatbotFab');
    const chatbotModal = document.getElementById('chatbotModal');
    const chatbotClose = document.getElementById('chatbotClose');
    const chatbotMessages = document.getElementById('chatbotMessages');
    const chatbotInput = document.getElementById('chatbotInput');
    const chatbotSend = document.getElementById('chatbotSend');
    const quickReplies = document.getElementById('quickReplies');
    const openChatbotBtns = document.querySelectorAll('#openChatbot, #openChatbotCard');

    // Update Welcome Message
    function updateWelcomeMessage(message) {
        const welcomeMsg = document.querySelector('.chat-message.bot .message-bubble');
        if (welcomeMsg) {
            welcomeMsg.textContent = message || 'How can I assist you today?';
        } else {
            addMessage(message || 'How can I assist you today?', 'bot');
        }
    }

    // Initialize
    function init() {
        console.log('Chatbot init called');
        console.log('Context:', context);

        // Re-query DOM elements in case they weren't ready
        const fab = document.getElementById('chatbotFab');
        const modal = document.getElementById('chatbotModal');
        const close = document.getElementById('chatbotClose');

        console.log('Elements found:', { fab: !!fab, modal: !!modal });

        // Reset used replies on init
        usedQuickReplies.clear();

        // Load page-specific quick replies
        loadQuickReplies();

        // Update welcome message
        if (context.page !== 'help') {
            updateWelcomeMessage(pageKB.welcome);
        }

        // Event Listeners
        if (fab) {
            fab.addEventListener('click', (e) => {
                console.log('FAB clicked');
                toggleChatbot();
            });
        } else if (chatbotFab) {
            chatbotFab.addEventListener('click', (e) => {
                console.log('FAB clicked (global var)');
                toggleChatbot();
            });
        }

        if (close) {
            close.addEventListener('click', closeChatbot);
        } else if (chatbotClose) {
            chatbotClose.addEventListener('click', closeChatbot);
        }

        if (chatbotSend) {
            chatbotSend.addEventListener('click', sendMessage);
        }

        if (chatbotInput) {
            chatbotInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') sendMessage();
            });
        }

        // Open Chatbot Buttons
        if (openChatbotBtns && openChatbotBtns.length) {
            openChatbotBtns.forEach((btn) => {
                btn.addEventListener('click', openChatbot);
            });
        }

        // Support Ticket (only on help page)
        const submitTicketBtn = document.getElementById('submitTicket');
        if (submitTicketBtn) {
            submitTicketBtn.addEventListener('click', submitTicket);
        }
    }

    // Track used quick replies
    let usedQuickReplies = new Set();

    // Shuffle Array Utility
    function shuffleArray(array) {
        for (let i = array.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [array[i], array[j]] = [array[j], array[i]];
        }
        return array;
    }

    // Load Quick Replies
    function loadQuickReplies(customReplies = null) {
        // Check if quickReplies element exists
        if (!quickReplies) {
            console.warn('[CHATBOT] Quick replies element not found');
            return;
        }

        function contextual() {
            const list = [];
            const isExams = context.page === 'exams';
            const isResources = context.page === 'resources';
            const isProgress = context.page === 'my_progress';
            const isDashboard = context.page === 'dashboard';
            if (isExams) {
                if (document.getElementById('sectionCourseGridExams'))
                    list.push('Filter exams by instructor');
                if (document.getElementById('availablePager')) list.push('Change items per page');
                if (document.querySelector('.exams-toolbar')) list.push('Apply exam filters');
            }
            if (isResources) {
                if (document.getElementById('categoriesList')) list.push('Browse by category');
                if (document.getElementById('createNewSetBtn')) list.push('Create a practice set');
            }
            if (isProgress) {
                if (document.getElementById('performanceChart'))
                    list.push('Show performance chart');
            }
            if (isDashboard) {
                if (document.querySelector('.welcome-banner'))
                    list.push('Explain the dashboard cards');
            }
            return list;
        }
        const base = customReplies || pageKB.quickReplies;
        const merged = Array.from(new Set([...(base || []), ...contextual()]));
        const remaining = merged.filter((reply) => !usedQuickReplies.has(reply));

        if (remaining.length === 0) {
            quickReplies.classList.remove('active');
            quickReplies.innerHTML = '';
            return;
        }

        // Shuffle and limit to 4
        const repliesToShow = shuffleArray(remaining).slice(0, 4);

        quickReplies.innerHTML = repliesToShow
            .map((reply) => `<div class="quick-reply-btn" data-reply="${reply}">${reply}</div>`)
            .join('');

        quickReplies.classList.add('active');

        // Add event listeners
        quickReplies.querySelectorAll('.quick-reply-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const reply = btn.getAttribute('data-reply');

                // Mark as used
                usedQuickReplies.add(reply);

                // Hide container
                quickReplies.classList.remove('active');
                quickReplies.innerHTML = '';

                sendUserMessage(reply);
            });
        });
    }

    // Toggle Chatbot
    function toggleChatbot() {
        const modal = document.getElementById('chatbotModal');
        console.log(
            'Toggle chatbot. Modal active?',
            modal ? modal.classList.contains('active') : 'no modal'
        );
        if (modal && modal.classList.contains('active')) {
            closeChatbot();
        } else {
            openChatbot();
        }
    }

    // Open Chatbot
    function openChatbot() {
        console.log('Opening chatbot...');
        const modal = document.getElementById('chatbotModal');
        const fab = document.getElementById('chatbotFab');
        const input = document.getElementById('chatbotInput');

        if (modal) {
            modal.classList.add('active');
            // Ensure display is set if CSS doesn't catch it
            modal.style.display = 'flex';
        }
        if (fab) {
            fab.classList.add('active');
            const icon = fab.querySelector('i');
            if (icon) icon.className = 'fas fa-times';
        }
        if (input) input.focus();
        scrollToBottom();
    }

    // Close Chatbot
    function closeChatbot() {
        console.log('Closing chatbot...');
        const modal = document.getElementById('chatbotModal');
        const fab = document.getElementById('chatbotFab');

        if (modal) {
            modal.classList.remove('active');
            setTimeout(() => {
                if (!modal.classList.contains('active')) {
                    modal.style.display = 'none';
                }
            }, 300);
        }
        if (fab) {
            fab.classList.remove('active');
            const icon = fab.querySelector('i');
            if (icon) icon.className = 'fas fa-robot';
        }
    }

    // Send Message
    function sendMessage() {
        const message = chatbotInput.value.trim();
        if (!message) return;

        sendUserMessage(message);
        chatbotInput.value = '';
    }

    // Send User Message
    function sendUserMessage(message) {
        // Add user message
        addMessage(message, 'user');

        // Hide quick replies completely
        if (quickReplies) {
            quickReplies.classList.remove('active');
            quickReplies.innerHTML = ''; // Clear quick replies completely
        }

        // Show typing indicator
        showTypingIndicator();

        // Process message and respond
        setTimeout(
            () => {
                hideTypingIndicator();
                processMessage(message);
            },
            1000 + Math.random() * 1000
        );
    }

    // Get user initials from session/DOM
    function getUserInitials() {
        // Try to get from profile dropdown if available
        const profileInitials = document.querySelector('.profile-initials');
        if (profileInitials) {
            return (
                profileInitials.getAttribute('data-initials') || profileInitials.textContent.trim()
            );
        }
        // Fallback to generic initials
        return 'U';
    }

    // Add Message to Chat
    function addMessage(text, sender) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `chat-message ${sender}`;

        const time = new Date().toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit'
        });

        if (sender === 'bot') {
            messageDiv.innerHTML = `
                <div class="message-avatar bot">
                    <i class="fas fa-robot"></i>
                </div>
                <div class="message-content">
                    <div class="message-bubble bot">${text}</div>
                    <div class="message-time">${time}</div>
                </div>
            `;
        } else {
            const userInitials = getUserInitials();
            messageDiv.innerHTML = `
                <div class="message-content">
                    <div class="message-bubble user">${text}</div>
                    <div class="message-time">${time}</div>
                </div>
                <div class="message-avatar user user-initials">
                    ${userInitials}
                </div>
            `;
        }

        if (chatbotMessages) {
            chatbotMessages.appendChild(messageDiv);
            chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
        }
    }

    // Show Typing Indicator
    function showTypingIndicator() {
        const indicator = document.createElement('div');
        indicator.className = 'chat-message bot';
        indicator.id = 'typingIndicator';
        indicator.innerHTML = `
            <div class="message-avatar bot">
                <i class="fas fa-robot"></i>
            </div>
            <div class="typing-indicator active">
                <span class="typing-dot"></span>
                <span class="typing-dot"></span>
                <span class="typing-dot"></span>
            </div>
        `;
        if (chatbotMessages) {
            chatbotMessages.appendChild(indicator);
            chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
        }
    }

    // Hide Typing Indicator
    function hideTypingIndicator() {
        const indicator = document.getElementById('typingIndicator');
        if (indicator) indicator.remove();
    }

    // Process Message with Advanced AI
    function processMessage(message) {
        const lowerMessage = message.toLowerCase();
        let response = null;
        let matchedCategory = null;

        // Check conversational AI first (greetings, basic interactions)
        for (const [key, value] of Object.entries(conversationalAI)) {
            if (lowerMessage.includes(key)) {
                response = value;
                matchedCategory = 'conversational';
                break;
            }
        }

        // Check page-specific keywords
        if (!response) {
            for (const [key, value] of Object.entries(pageKB.keywords)) {
                if (lowerMessage.includes(key.toLowerCase())) {
                    response = value;
                    matchedCategory = 'page-specific';
                    break;
                }
            }
        }

        // Check advanced nursing knowledge
        if (!response) {
            for (const [key, value] of Object.entries(advancedKnowledge)) {
                if (lowerMessage.includes(key)) {
                    response = value;
                    matchedCategory = 'advanced';
                    break;
                }
            }
        }

        // Check general knowledge
        if (!response) {
            for (const [key, value] of Object.entries(generalKnowledge)) {
                if (lowerMessage.includes(key)) {
                    response = value;
                    matchedCategory = 'general';
                    break;
                }
            }
        }

        // Intelligent default response based on question type and context
        if (!response) {
            // Check if message is a question
            if (
                lowerMessage.includes('?') ||
                lowerMessage.includes('how') ||
                lowerMessage.includes('what') ||
                lowerMessage.includes('where') ||
                lowerMessage.includes('when') ||
                lowerMessage.includes('why') ||
                lowerMessage.includes('can i') ||
                lowerMessage.includes('should i')
            ) {
                response = `That's a great question! While I don't have a specific answer for that, I can help you with:\n\n${pageKB.quickReplies
                    .slice(0, 3)
                    .map((r) => '• ' + r)
                    .join(
                        '\n'
                    )}\n\nI can also assist with:\n• Creating support tickets\n• Navigating the portal\n• Study tips and strategies\n• Technical troubleshooting\n• Account management\n\nWhat would you like to know more about?`;
            }
            // Check if message seems like a command or action request
            else if (
                lowerMessage.includes('show') ||
                lowerMessage.includes('open') ||
                lowerMessage.includes('go to') ||
                lowerMessage.includes('take me')
            ) {
                response = `I can guide you to different sections! Here's what's available on the ${context.pageName} page:\n\n${pageKB.quickReplies
                    .slice(0, 3)
                    .map((r) => '• ' + r)
                    .join(
                        '\n'
                    )}\n\nYou can also navigate to:\n• Dashboard (overview)\n• Exams (take tests)\n• Resources (study materials)\n• My Progress (grades & analytics)\n• Settings (account management)\n\nWhere would you like to go?`;
            }
            // Check if message expresses confusion or difficulty
            else if (
                lowerMessage.includes('confused') ||
                lowerMessage.includes('dont get') ||
                lowerMessage.includes('understand') ||
                lowerMessage.includes('difficult') ||
                lowerMessage.includes('hard')
            ) {
                response = `I understand it can be challenging! Let me help clarify. On the ${context.pageName} page, I can assist with:\n\n${pageKB.quickReplies.map((r) => '• ' + r).join('\n')}\n\nI can also:\n• Provide step-by-step instructions\n• Connect you with support\n• Suggest study resources\n• Answer specific questions\n\nWhat specific part can I help explain?`;
            }
            // Generic helpful response
            else {
                response = `I'm here to help! On the ${context.pageName} page, I can assist with:\n\n${pageKB.quickReplies
                    .slice(0, 3)
                    .map((r) => '• ' + r)
                    .join(
                        '\n'
                    )}\n\nI can also help with:\n• Study tips and strategies\n• Time management\n• Exam preparation\n• Technical support\n• Account questions\n\nWhat would you like help with?`;
            }
            matchedCategory = 'default';
        }

        addMessage(response, 'bot');

        // Add contextual action buttons or follow-up quick replies
        setTimeout(() => {
            showPostResponseOptions(pageKB);
        }, 500);
    }

    function showPostResponseOptions(pageData) {
        if (!chatbotMessages) return;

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

        chatbotMessages.appendChild(optionsDiv);
        chatbotMessages.scrollTop = chatbotMessages.scrollHeight;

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
            addMessage('Sure! Here are some other things I can help you with:', 'bot');
            loadQuickReplies();
        }, 500);
    }

    function handleReportIssue(pageData) {
        closeChatbot();
        const modalEl = document.getElementById('ticketModal');
        if (modalEl) {
            try {
                if (window.bootstrap && typeof bootstrap.Modal === 'function') {
                    const modal = new bootstrap.Modal(modalEl);
                    modal.show();
                } else {
                    modalEl.classList.add('show');
                    modalEl.style.display = 'block';
                    modalEl.setAttribute('aria-modal', 'true');
                    modalEl.removeAttribute('aria-hidden');
                }
            } catch (e) {
                if (window.Swal) {
                    Swal.fire('Error', 'Unable to open the report modal.', 'error');
                }
            }
        } else {
            Swal.fire('Error', 'Support ticket modal not found.', 'error');
        }
    }

    // Submit Support Ticket
    async function submitTicket() {
        const category = document.getElementById('ticketCategory').value;
        const subject = document.getElementById('ticketSubject').value;
        const description = document.getElementById('ticketDescription').value;
        const priority = document.getElementById('ticketPriority').value;

        if (!category || !subject || !description) {
            Swal.fire({
                icon: 'error',
                title: 'Missing Information',
                text: 'Please fill in all required fields',
                confirmButtonColor: '#10b981'
            });
            return;
        }

        // Show loading
        Swal.fire({
            title: 'Submitting Ticket...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        const formData = new FormData();
        formData.append('category', category);
        formData.append('subject', subject);
        formData.append('description', description);
        formData.append('priority', priority);

        try {
            const response = await fetch('/NewFolder/student/backend/api/support_tickets.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Ticket Created!',
                    text: result.message,
                    confirmButtonColor: '#10b981'
                });

                // Close modal
                const modalEl = document.getElementById('ticketModal');
                try {
                    if (window.bootstrap && typeof bootstrap.Modal === 'function') {
                        const modal = bootstrap.Modal.getInstance(modalEl);
                        if (modal) modal.hide();
                    } else {
                        modalEl.classList.remove('show');
                        modalEl.style.display = 'none';
                        modalEl.setAttribute('aria-hidden', 'true');
                        modalEl.removeAttribute('aria-modal');
                    }
                } catch (_) {}

                // Reset form
                document.getElementById('ticketForm').reset();

                // Add to tickets list if on help page
                if (document.getElementById('ticketsList')) {
                    addTicketToList({
                        id:
                            result.ticket_id ||
                            'TKT-' + Math.random().toString(36).substr(2, 9).toUpperCase(),
                        category,
                        subject,
                        priority,
                        status: 'open',
                        date: new Date().toLocaleDateString()
                    });
                }
            } else {
                throw new Error(result.message || 'Failed to submit ticket');
            }
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message,
                confirmButtonColor: '#ef4444'
            });
        }
    }

    // Add Ticket to List
    function addTicketToList(ticket) {
        const ticketsList = document.getElementById('ticketsList');
        if (!ticketsList) return;

        // Remove empty state if exists
        const emptyState = ticketsList.querySelector('.text-center');
        if (emptyState) {
            emptyState.remove();
        }

        const ticketDiv = document.createElement('div');
        ticketDiv.className = 'border-start border-4 border-primary ps-3 mb-3';
        ticketDiv.innerHTML = `
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <h6 class="mb-1">${ticket.subject}</h6>
                    <small class="text-muted">${ticket.id} • ${ticket.date}</small>
                </div>
                <span class="badge bg-warning">${ticket.status}</span>
            </div>
            <div class="d-flex gap-2">
                <span class="badge bg-secondary">${ticket.category}</span>
                <span class="badge bg-info">${ticket.priority}</span>
            </div>
        `;

        ticketsList.insertBefore(ticketDiv, ticketsList.firstChild);
    }

    // Initialize on DOM load
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
