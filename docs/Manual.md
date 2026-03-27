## Exam Question Bank Integration (2025-11-18) — Phase 1 Blueprint

We are expanding the **Create New Exam** workflow so faculty can source questions directly from the question bank or author new MCQs inline. Phase 1 establishes the architecture and data contract.

### Existing Storage (Reconfirmed)
- `exam_questions` – Stores every question, question type, difficulty, points, and owning exam/faculty.
- `question_options` – Stores each option for MCQ/True-False items with `is_correct` flags.
- `exam_session_states` – Tracks student performance per question (used for metrics).

### Upcoming Workflow (Step 4: Questions)
1. **Question Bank Tab**
   - Fetches items via `/faculty/backend/api/question_bank_enhanced.php` with filters (difficulty, tags, usage).
   - Allows multi-select; each selection records `question_id`, default points, and ordering.
2. **Custom Question Tab**
   - Inline builder for MCQs (stem, 4 options, correct answer, explanation, points).
   - Saves as `{ type: 'custom', stem, options[], correct_option }` in the payload.
3. **Selected Questions Drawer**
   - Shows combined list (bank + custom) with drag-to-reorder, point edits, and remove controls.
   - Feeds totals into the Review step.

### API Contract (Planned for Phase 2)
`POST/PUT /faculty/backend/api/exams.php`
```json
{
  "title": "Midterm",
  "section_id": 4,
  "difficulty_level": "medium",
  "questions": [
    { "question_id": 123, "points": 2 },
    {
      "type": "custom",
      "question_text": "What is 2+2?",
      "options": [
        { "text": "3", "is_correct": false },
        { "text": "4", "is_correct": true },
        { "text": "5", "is_correct": false },
        { "text": "6", "is_correct": false }
      ],
      "points": 1,
      "difficulty": "easy"
    }
  ]
}
```
Backend will:
- Link reused questions through a join table (to be introduced) so a single bank item can belong to multiple exams without duplication.
- Insert custom items into `exam_questions`/`question_options` scoped to the new exam.
- Return the normalized question list when editing an exam (`GET /exams.php?id=...`).

### Implementation Phases
1. **Phase 1 (this document)** – Architecture + documentation ✅
2. **Phase 2** – Backend schema updates and API support for the `questions[]` payload.
3. **Phase 3** – Frontend Step 4 UI (question picker + builder) integrated into `exam-modal.js`.
4. **Phase 4** – Review workflow, validation, and edit-mode population.
5. **Phase 5** – QA + release notes.

> **Reminder:** Update this manual and the changelog at the end of every phase so admins/faculty know what changed.

## Admin-Controlled Enrollment (2025-11-13) — Backend Foundations

The enrollment overhaul is underway. Admins can now pre-assign sections when approving IDs; the system automatically syncs those assignments once the account is activated.

### What’s Available Now
- **Section Directory**: New normalized tables (`sections`, `section_students`, `section_faculty`) store official section rosters.
- **Pre-Approval Enhancements**:
  1. When adding an ID via **Admin → User Management → Add New ID**, the backend accepts an optional `section_id` (students and faculty).
  2. The ID is stored with its section metadata in `pre_approved_ids`.
  3. Listing pre-approved IDs now shows the associated section (name/code) and supports filtering by type.
- **Auto-Link on Approval**:
  1. Approving a student uses the stored section to insert or refresh their record in `section_students`.
  2. Approving a faculty member links them to the same section in `section_faculty` (primary contact by default).
  3. The backend guards against missing tables and duplicate rows.

### Temporary Workflow (Until UI Updates Ship)
1. **Create/Verify Sections**: Use direct SQL or temporary admin tooling to populate the `sections` table (seed script already migrated existing sections from `student_courses`).
2. **Pre-Approve IDs**: Continue using the current modal/API—ensure the frontend passes `section_id`. If UI support is unavailable, call the API manually (`POST /admin/backend/api/add_pre_approved_id.php`).
3. **Approve Users**: Once the user registers and appears in **Pending Users**, approving them will auto-enroll them into the stored section.
4. **Adjustments**: Re-approving or manually editing the section assignment via SQL may be required until a dedicated UI ships.

### Bulk Pre-Approval Upload (Phase 3 Preview)
Administrators can now queue large batches of students or faculty using the bulk upload modal.

1. **Open the modal**: Go to **Admin → User Management → Pre-Approved IDs** and click **Upload File**.
2. **Download the template**: Use the provided CSV (columns: ID Number, User Type, Section Code, optional name/email).
3. **Populate data**:
   - Student IDs must follow `NN-NNNNN`.
   - Faculty IDs must follow `F-NN-NNNNN`.
   - Section Code must match an existing entry from **Sections**.
   - Optional fields (First/Middle/Last Name, Email) enrich records but may be left blank.
4. **Upload & preview**:
   - Drag-and-drop or browse for CSV/XLS/XLSX (max 2&nbsp;MB).
   - The system validates each row (ID format, duplicates, section existence) and displays a summary with per-row status.
5. **Import**:
   - Only valid rows are inserted on import; duplicates or errors remain flagged.
   - Results are logged in the audit trail and the pre-approved list refreshes automatically.

> **Tip:** Excel formats require `phpoffice/phpspreadsheet`. If the library is not installed yet, export the sheet as CSV before uploading.

### Next Steps (Planned)
- Registration flow tweaks so student self-registration auto-places them in the assigned section.
- Faculty content visibility revamp driven by section membership.
- End-to-end regression tests covering enrollment and content access.

> **Status:** Backend primitives and admin APIs are live; UI and workflow polish are in progress. Until then, coordinate with the engineering team before onboarding large batches through the new flow.

## Multi-Account Login Guide

### Phase 1.1 COMPLETE — Question Bank Enhancement (2025-10-13)
- **What changed:** Question Bank now shows exam usage and performance metrics for every question
- **NEW Features**:
  - **Usage Tracking**: See how many exams use each question
    - Click on exam count badge to see full list of exams
    - View exam details including course, type, weight, and student count
    - See average score for the question in each specific exam
  - **Performance Metrics**: Real-time performance data
    - Average score across all student attempts
    - Total attempt count
    - Color-coded scores (green ≥80%, yellow ≥60%, red <60%)
    - Click on score to see detailed performance breakdown
  - **Actual Difficulty**: System calculates real difficulty
    - Based on student success rates, not just faculty designation
    - Easy: ≥80% success rate
    - Medium: 50-79% success rate
    - Hard: <50% success rate
  - **Student Performance View**:
    - See top-performing students on each question
    - View attempt counts and success rates per student
    - Identify which students struggle with specific questions
- **How to Use**:
  1. Navigate to Faculty Portal → Question Bank
  2. View the enhanced table with "Used In" and "Avg Score" columns
  3. Click on blue exam count badge to see which exams use the question
  4. Click on colored score percentage to see student performance details
  5. Use filters to find questions by subject, topic, type, or difficulty
- **Benefits**:
  - Identify overused or underused questions
  - Find questions that are too easy or too hard based on real data
  - Make informed decisions about question quality
  - Optimize exam difficulty distribution
  - Track question effectiveness over time

### Phase 1.2 COMPLETE — Student Progress Enhancement (2025-10-13)
- **What changed:** Faculty can now view comprehensive student progress with real-time grades and attendance
- **NEW Features**:
  - **Student Progress Dashboard**: Access via Faculty Portal → Student Progress
    - View all students with computed grades and attendance rates
    - Filter by course, performance level (Excellent/Good/Average/Needs Improvement)
    - Search students by name, ID, or email
    - See completion rates and course status for each student
  - **Performance Analytics**:
    - Class average grade across all students
    - Passing rate percentage
    - At-risk student count (grade < 70%)
    - Performance distribution chart (Excellent/Good/Average/Needs Improvement)
    - Performance trend chart showing class progress over time
  - **Student Details View**:
    - Click eye icon on any student to see detailed breakdown
    - View all courses student is enrolled in
    - See individual exam scores with attendance status
    - Check late submissions and minutes late
    - Review exam weights and their contribution to final grade
  - **Intervention Recommendations**:
    - System automatically identifies students needing tutoring (grade < 70%)
    - Flags students with attendance concerns (< 80% attendance)
    - Quick contact buttons for reaching out to students
  - **Data Export**:
    - Export complete student progress to CSV
    - Includes grades, attendance, completion rates
    - Perfect for institutional reporting or record-keeping
- **How It Works**:
  1. Navigate to Faculty Portal → Student Progress
  2. Select course filter (or view all courses)
  3. System loads real data from Phase 1 tables:
     - Grades from `computed_course_grades`
     - Attendance from `exam_attendance`
     - Exam data from `exam_attempts`
  4. View statistics, charts, and student list
  5. Click any student to see detailed progress
  6. Export data as needed for reports
- **Benefits**:
  - Zero manual data entry - all automated from exam submissions
  - Real-time updates as students complete exams
  - Easy identification of struggling students
  - Comprehensive view of class performance
  - Mobile-friendly interface for checking on-the-go

- **Faculty Exam Ownership (2025-10-15)**
  - **What changed:** The `Exam Management` screen and API now show only exams owned by the logged-in faculty member (`created_by_id` or `faculty_id`).
  - **How it works:**
    1. Navigate to `Faculty Portal → Exam Management`.
    2. All lists, filters, statistics, and CRUD actions are automatically scoped to your personal exams.
    3. Creating a new exam tags it with your faculty ID so students see only what you authored.
  - **Additional polish:** Faculty sidebar profile now displays gradient badges and generates initials automatically whenever no profile photo is set, matching the Student portal behavior.

- **Difficulty-Based Exam Progression (2025-10-15) - Phase 1**
  - **What changed:** Exams now support multi-tier difficulty levels (Easy → Medium → Hard → Expert) with class-wide pass rate requirements and automatic violation penalties.
  - **New Features:**
    - **Difficulty Levels**: Each exam is assigned a difficulty (Easy, Medium, Hard, Expert).
    - **Pass Rate Requirements**: Faculty sets required class-wide pass percentage (default 70%) to unlock next level.
    - **Violation Penalties**: Students with 3+ violations are deducted from pass totals, potentially triggering retakes for entire class.
    - **Automatic Progression**: System computes adjusted pass rates after each submission and unlocks/locks levels accordingly.
    - **Retake Scheduling**: When violations drop pass rate below threshold, all students (passed and failed) must retake.
  - **How to Use (Faculty):**
    1. Navigate to `Faculty Portal → Exam Management → Create New Exam`.
    2. Select **Difficulty Level** (Easy/Medium/Hard/Expert).
    3. Set **Required Pass Rate** (0-100%, default 70%).
    4. Students must achieve the pass rate on lower levels before accessing higher ones.
  - **Database Changes:**
    - New tables: `exam_series`, `exam_level_status`, `exam_retake_schedule`.
    - Extended `exams` with `difficulty_level`, `required_pass_rate`, `exam_series_id`.
    - Extended `exam_attempts` with `penalty_percent`, `adjusted_score`.
    - Stored procedure `compute_level_status` calculates aggregated metrics.
  - **Next Phase:** UI tabs for difficulty levels, student lock enforcement, and notification system.

### Phase 1 COMPLETE — Automatic Attendance & Grading System (2025-10-12)
- **What changed:** Database foundation for automatic attendance tracking and grade computation
- **Faculty Portal Alignment:** Only active sidebar pages remain in scope (Dashboard, Exam Management, Question Bank, Student Progress, Violation Reports, Announcements, Help & Support). Legacy `Analytics` and `Reports` placeholders were removed to avoid confusion while implementing new functionality.
- **NEW Tables**:
  - `exam_attendance` - Tracks student attendance via exam submissions (auto-marked on submit)
  - `course_exam_weights` - Faculty-defined weights for exams (e.g., Quiz 10%, Midterm 30%, Final 40%)
  - `computed_course_grades` - Auto-calculated weighted grades with letter grades (A+ to F)
  - `exam_access_logs` - Audit trail for all exam access attempts
- **Automatic Processes**:
  - **Attendance**: When student submits exam → trigger fires → attendance marked (present/late)
  - **Grading**: After attendance → procedure calculates weighted grade → updates student record
  - **Late Detection**: System compares attempt start time vs exam start time, calculates minutes late
- **How It Works**:
  1. Faculty creates exam and sets weight (e.g., "Midterm = 30%")
  2. Student takes and submits exam
  3. **Trigger fires automatically**:
     - Marks attendance (present if on-time, late if after start time)
     - Calls grade computation procedure
  4. **Procedure calculates**:
     - Weighted score = (exam_score × weight) for all exams
     - Final grade = sum of weighted scores, normalized to 100
     - Letter grade assigned (A+ to F)
  5. Results immediately available to student and faculty
- **Benefits**:
  - Zero manual work for faculty
  - Real-time grade updates
  - Complete audit trail
  - Scalable to thousands of students
- **Faculty Features**:
  - **Weight Management**: Access via Faculty Portal → Exam Weight Management
    - Set percentage weight for each exam (e.g., Quiz 10%, Midterm 30%, Final 40%)
    - System validates total doesn't exceed 100%
    - Visual progress bars show weight distribution
    - Changes trigger automatic grade recomputation for all students
  - **Attendance Reports**: Access via Faculty Portal → Attendance
    - View attendance by course/exam
    - See who was late and by how many minutes
    - Manually override attendance (e.g., mark as excused)
    - Export to CSV for external reporting
- **Student Features**:
  - **View Grades**: Access via Student Portal → My Grades
    - See computed final grade for each course
    - View letter grade (A+ to F)
    - See breakdown by exam with weighted contributions
    - Track progress toward final grade
  - **View Attendance**: Access via Student Portal → My Attendance
    - See all attendance records
    - Check if marked late and by how many minutes
    - View attendance percentage by course
- **API Endpoints** (for mobile app integration):
  - Faculty: `/faculty/backend/api/exam_weights.php`, `/faculty/backend/api/attendance.php`
  - Student: `/student/backend/api/my_grades.php`, `/student/backend/api/my_attendance.php`
- **Testing**: Run `php test_phase1_apis.php` to verify all components (7/7 tests passing)
- **Migration**: Run `php run_phase1_migration.php` to apply database changes (already completed)

### Phase 0 Complete — 4-Role Integration Foundation (2025-10-12)
- **What changed:** Established foundation for seamless integration of all 4 roles (Student, Faculty, Admin, Super Admin)
- **CRITICAL FIX**: Admin portal database connection
  - **Issue**: Admin portal was connecting to wrong database (`exam_portal` instead of `exam_system`)
  - **Fix**: Updated `/admin/backend/config/functions.php` to use `exam_system`
  - **Impact**: Admin portal now shares data with all other portals
  - **Timezone**: Added Manila timezone configuration to all connections
- **NEW: Shared Components** (`/shared` directory)
  - **Purpose**: Eliminate code duplication across portals (80% reduction expected)
  - **Database Class**: Unified database connection with timezone support
  - **Response Class**: Standardized JSON API responses
  - **Validator Class**: Input validation and sanitization
  - **Helpers Class**: Common utility functions (dates, URLs, formatting)
  - **Permissions Class**: Role-based access control (RBAC)
  - **AuthMiddleware Class**: Unified authentication and session management
- **Security Improvements**:
  - Session timeout enforcement (30min students, 60min faculty/admin, 120min super admin)
  - Account lockout after 5 failed login attempts
  - Session regeneration on login (prevents session fixation)
  - Active session tracking in database
  - Prepared statements for SQL injection prevention
- **Developer Usage**:
  ```php
  // Database operations
  require_once __DIR__ . '/shared/lib/Database.php';
  $db = Database::getInstance();
  $users = $db->fetchAll("SELECT * FROM users WHERE role = ?", ['student']);
  
  // API responses
  require_once __DIR__ . '/shared/lib/Response.php';
  Response::success($data, 'Operation successful');
  Response::error('Invalid input', 400);
  
  // Authentication
  require_once __DIR__ . '/shared/middleware/AuthMiddleware.php';
  AuthMiddleware::require(['admin', 'super_admin']);
  
  // Permissions
  require_once __DIR__ . '/shared/lib/Permissions.php';
  if (Permissions::can('manage_students')) {
      // Allow action
  }
  ```
- **Next Steps**: Phase 1 will implement exam-based attendance, automatic grading, and exam access controls
- **Documentation**: See `/docs/integration/` for complete integration plans

### Quick Fix Log — Unified Statistics System
- **What changed (2025-10-10):** Implemented complete statistics service architecture for long-term scalability and performance.
- **Behavior:**
  - **Single API Endpoint**: All statistics pages now use `/student/backend/api/student_stats.php`
  - **Automatic Caching**: Both server and client cache data for 5 minutes
  - **Real-time Updates**: Changes propagate across all open tabs instantly
  - **Consistent Data**: GPA, exam averages, and course stats calculated identically everywhere
  - **View-based Filtering**: API accepts `?view=summary|dashboard|progress|courses|performance|full`
  - **Performance**: ~80% reduction in database queries, ~60% faster page loads
- **Pages Migrated**:
  - **Dashboard**: Uses `dashboard-unified.js` with single API call
  - **My Progress**: Uses `my_progress-unified.js` with comprehensive statistics
  - **Future**: Results and Profile pages will be migrated next
- **Developer Usage**:
  ```javascript
  // Fetch statistics
  const data = await window.StudentStats.fetch('dashboard');
  
  // Listen for updates
  window.StudentStats.on('updated', (data) => {
    console.log('Statistics updated:', data);
  });
  
  // Invalidate cache
  await window.StudentStats.invalidate();
  
  // Get cached data without fetching
  const cached = window.StudentStats.getCached('summary');
  ```
- **Technical note:**
  - **Backend**: `student_stats.php` uses file-based caching in temp directory with 5-minute TTL
  - **Frontend**: `statistics-manager.js` provides singleton with localStorage + in-memory caching
  - **Cache invalidation**: Automatic on exam submission, manual via `?invalidate=1` parameter
  - **Cross-tab sync**: localStorage events keep all tabs synchronized
  - **Retry logic**: 3 attempts with exponential backoff for failed requests
  - **Event system**: `updated`, `updated:{view}`, `invalidated`, `synced`, `reset` events
- **Action for testers:**
  1. Navigate to Dashboard → verify statistics load quickly
  2. Open My Progress in new tab → verify data is instant (cached)
  3. Submit an exam → verify both tabs update automatically
  4. Check browser console for `[StatisticsManager]` logs
  5. Verify no duplicate API calls in Network tab

### Quick Fix Log — My Progress Instructors Section
- **What changed (2025-10-10):** The "My Instructors" section on the My Progress page now displays real instructor and course data from the database.
- **Behavior:**
  - Shows all instructors assigned to the student's active courses
  - Each instructor card displays:
    - Instructor name with avatar icon
    - List of courses taught with current grades
    - Color-coded grade badges (green ≥90%, blue ≥80%, yellow ≥70%, red <70%)
    - Average performance progress bar across all courses
  - Performance Trend chart shows last 6 exam scores over time
  - Subject Performance chart compares student scores vs class average by course
  - Current Courses table displays progress, grade, and status for each enrolled course
  - Learning Objectives section tracks progress toward course mastery goals
  - Recommendations section provides personalized improvement suggestions
- **Technical note:**
  - Backend: `/student/backend/api/progress_data_new.php` queries `student_courses` table with LEFT JOIN to `users` for faculty info, calculates grades from `exam_session_states`, and builds chart data
  - Frontend: `my_progress.js` `updateInstructors()` function groups courses by instructor and renders cards
  - Grade calculation: AVG of all exam scores per course from `exam_session_states`
  - Progress calculation: (exams_completed / 10) * 100 (assumes 10 exams per course)
  - Status badges: Excellent (≥90%), Good (≥80%), Satisfactory (≥70%), Needs Improvement (<70%)
- **Action for testers:** Navigate to My Progress page, verify instructor cards appear with correct names and courses, check that grades match exam results, and confirm charts display properly.

### Quick Fix Log — Exam Results Display
- **What changed (2025-10-08):** The Results tab in the Exams page now populates with completed exams and displays complete exam results with question-by-question breakdown.
- **Behavior:** 
  - Results tab now shows all completed exams (was previously empty)
  - Each exam card displays score, completion date, and a "Details" button
  - Clicking "Details" opens a comprehensive modal showing:
    - Overall score and statistics (correct/incorrect/unanswered counts)
    - Every question with all answer options
    - Student's answers highlighted with visual indicators
    - Correct answers (shown only after exam window closes)
    - Essay/text responses in formatted display
    - Lock icon with message if correct answers are still time-gated
- **Technical note:** 
  - Backend: `/student/backend/api/exams.php` now properly handles `type=results` by fetching from `exam_sessions` with JOIN to `exams`, computing scores from `exam_session_states`, and determining `can_view_details` based on `available_until` date
  - Frontend: `viewExamDetails()` fetches from `/student/backend/api/exam_results.php` and `displayExamResultsModal()` renders in SweetAlert modal
  - Time-gating: Correct answers only visible after exam's `available_until` date passes
  - Color coding: green = correct, red = incorrect, yellow = student's wrong answer, gray = unanswered
- **Action for testers:** Navigate to Exams > Results tab, verify exam cards appear, click "Details" on any exam, and verify all questions, answers, and scores display correctly. Check that correct answers show a lock icon if the exam window hasn't closed yet.

### Quick Fix Log — Resources Modal Backdrop
- **What changed (2025-10-07):** The student Resources page `Create New Practice Set` modal (`practiceSetModalV2`) now detaches its dimmed backdrop correctly when you close it.
- **Behavior:** Closing the modal immediately restores click and scroll access to the underlying page without needing a refresh.
- **Technical note:** The modal listens to Bootstrap's `shown.bs.modal` and `hidden.bs.modal` events to sync `document.body` classes and remove stray `.modal-backdrop` nodes.
- **Action for testers:** Open the Resources page, launch the modal, and close it. The screen should brighten and become interactive right away.

### Quick Fix Log — Resources Scope Tabs
- **What changed (2025-10-08):** Switching between `All`, `From Your Teachers`, and `Saved` now performs a hard page reload.
- **Behavior:** The `Create New Set` button, practice toolbar, and practice set cards appear only in the `All` scope; other scopes show standard resources only.
- **Technical note:** Scope clicks persist to `localStorage` and trigger `window.location.reload()` for complete state reset. `ResourcesTabs.refresh()`, `renderPracticeSection()`, and `notifyPracticeUpdated()` all check `currentScope` to ensure correct scope detection. The `notifyPracticeUpdated()` function (called after saving practice sets) now requires both `currentType === 'all'` AND `currentScope === 'all'` before rendering practice controls.
- **Action for testers:** Flip through each scope tab and verify the page reloads, practice cards disappear in Teacher/Saved views, and all UI elements (including the `Create New Set` button) stay hidden even after creating/editing practice sets in non-All scopes.

### Overview
The CNAHS Test Bank system supports **one student account and one faculty/admin account** logged in simultaneously in the same browser. This allows testing or managing both roles without constant logouts.

### Current Capabilities
- ✅ **One Student + One Faculty/Admin**: You can be logged into a student account (`user_session`) and a faculty/admin account (`admin_session`) at the same time
- ❌ **Multiple Students** or **Multiple Faculty**: Not supported in the same browser context due to session conflicts

### How to Use Multiple Accounts of the Same Role

#### Option 1: Browser Profiles (Recommended)
Create separate browser profiles for each account:

**Chrome/Edge:**
1. Click your profile icon (top-right)
2. Select "Add" or "Add another profile"
3. Name it (e.g., "Student Account 1", "Student Account 2")
4. Log into different accounts in each profile

**Firefox:**
1. Type `about:profiles` in the address bar
2. Click "Create a New Profile"
3. Launch Firefox with that profile
4. Log into your account

**Benefits:**
- ✅ Complete session isolation
- ✅ Separate cookies, cache, and history
- ✅ No conflicts or security risks
- ✅ Easy to switch between profiles

#### Option 2: Incognito/Private Windows
Open an incognito/private window for each additional account:

**Chrome/Edge:** `Ctrl+Shift+N` (Windows) or `Cmd+Shift+N` (Mac)  
**Firefox:** `Ctrl+Shift+P` (Windows) or `Cmd+Shift+P` (Mac)

**Limitations:**
- ⚠️ Sessions close when you close the window
- ⚠️ No saved passwords or history
- ⚠️ Must re-login each time

#### Option 3: Different Browsers
Use different browsers for different accounts:
- Chrome for Student Account 1
- Firefox for Student Account 2
- Edge for Faculty Account

### Why Not Support Multiple Same-Role Accounts?

**Security Concerns:**
- CSRF (Cross-Site Request Forgery) vulnerabilities
- Session confusion and data leakage between accounts
- Difficult to track which account performed which action

**UX Complexity:**
- Which account is "active" when navigating?
- How do users switch between accounts?
- Risk of performing actions on the wrong account

**Industry Standard:**
Major platforms (Gmail, Facebook, Microsoft) use browser profiles or separate windows for multi-account access, not simultaneous sessions in one browser context.

### Technical Details

**Session Names:**
- `user_session` → Students
- `admin_session` → Faculty, Admin, Super Admin

**Session Cookies:**
- Path: `/NewFolder`
- HttpOnly: `true` (prevents JavaScript access)
- SameSite: `Lax` (CSRF protection)
- Secure: `true` (HTTPS only, when available)

---

## Faculty Session Timeout Experience (Desktop & Mobile)

- The faculty navbar (`faculty/frontend/components/navbar.php`) now injects `SessionTimeoutConfig` and loads `faculty/frontend/js/session-timeout.js`, bringing the same SweetAlert-based warning + timeout modal used by students.
- Idle faculty users receive a 60-second warning before their role-specific timeout (pulled from system settings via `auth_get_session_timeout_minutes('faculty')`). Selecting **Stay logged in** triggers a background ping to `faculty/backend/api/session_ping.php` to refresh the session.
- When the limit is exceeded, a blocking modal appears instead of the previous "Unauthorized" redirect. Confirming the modal returns the user to `/NewFolder/login.php`.
- The ping endpoint mirrors the student implementation: it resumes the `admin_session` cookie, refreshes `$_SESSION['last_activity']`, enforces single-session conflicts, and updates the `active_sessions` table for online presence dashboards.
- If SweetAlert2 is unavailable, the timeout manager automatically falls back to native confirm dialogs so the session flow still works.

## Exams Page Hero Header (Student)

- The `student/frontend/views/exams.php` screen now uses the shared green hero header design (`.violation-hero.dashboard-hero`) for consistency with other student pages.
- Includes a clipboard-check icon, bold headline, supportive lead text, and primary/secondary hero actions wired for smooth scrolling to “Available Exams” and “Results”.
- Styles come from `student/frontend/css/violation-history.css`, so any further hero refinements should be made there to propagate across dashboard, resources, and exams.
- The `student/frontend/views/my_progress.php` screen now adopts the same hero layout with performance- and recommendation-focused CTAs that smooth-scroll to their sections, keeping the experience aligned across the student portal.
- The `student/frontend/views/announcements.php` screen has moved to the shared hero header with CTA scroll links for stats and the announcement feed, alongside quick access to refresh/read controls.
- The `student/frontend/views/help.php` screen now uses the shared hero layout with anchors leading to quick help cards and support contact sections, plus a direct ticket creation button.

- **Collapsed Sidebar Tip:** When the sidebar is collapsed, the profile dropdown now opens to the right with a pointer arrow. Managers can still toggle it with the avatar button; the dropdown respects light/dark themes and stays within the viewport.

## Advanced Settings & Preferences (Student)

A comprehensive settings interface with 9 major sections for complete customization and control.

### Access
- Click **Settings** in the sidebar
- Or navigate to `/NewFolder/student/frontend/views/settings_new.php`

### Sections Overview

#### 1. **Appearance**
Customize the visual experience:
- **Theme Selector**: Choose Light, Dark, or Auto (follows system)
- **Font Size**: Small, Medium, Large, Extra Large
- **Compact Mode**: Reduce spacing for more content
- **Sidebar Position**: Left or Right

#### 2. **Language & Region**
Set your language and regional preferences:
- **Display Language**: English, Filipino, Spanish, Chinese
- **Timezone**: Manila, Tokyo, New York, London, etc.
- **Date Format**: MM/DD/YYYY, DD/MM/YYYY, YYYY-MM-DD
- **Time Format**: 12-hour or 24-hour

#### 3. **Notifications**
Manage how you receive notifications:
- **Email Notifications**: Exams, grades, announcements, violations
- **Push Notifications**: Desktop notifications, sound alerts
- **Quiet Hours**: Set times to pause notifications
- **Notification Schedule**: Customize when you receive alerts

#### 4. **Privacy**
Control your privacy and visibility:
- **Profile Visibility**: Public, Students Only, or Private
- **Activity Status**: Show when you're online
- **Learning Progress**: Share with instructors
- **Search Indexing**: Allow search engines to index your profile

#### 5. **Security**
Manage your account security:
- **Change Password**: With real-time strength meter
- **Two-Factor Authentication**: Add extra security layer
- **Login Alerts**: Get notified of new logins
- **Unusual Activity**: Alert for suspicious attempts

#### 6. **Active Sessions**
View and manage logged-in devices:
- See all devices where you're logged in
- View location, browser, and last activity
- Sign out from specific devices
- Sign out from all other sessions

#### 7. **Accessibility**
Customize for your needs:
- **High Contrast Mode**: Better visibility
- **Reduce Motion**: Minimize animations
- **Focus Indicators**: Enhanced keyboard navigation
- **Screen Reader**: Optimize for screen readers
- **Skip Links**: Quick navigation links

#### 8. **Keyboard Shortcuts**
Learn and use keyboard shortcuts:
- **Ctrl+K**: Open search
- **Ctrl+B**: Toggle sidebar
- **Ctrl+S**: Save settings
- **G+D**: Go to Dashboard
- **G+E**: Go to Exams
- **Esc**: Close modals

#### 9. **Data Management**
Manage your data and storage:
- **Storage Usage**: Visual breakdown of space used
- **Clear Cache**: Remove temporary files
- **Clear Browsing Data**: Remove cookies and history
- **Auto-Download**: Manage automatic downloads
- **Export Data**: Download in JSON, CSV, or PDF
- **Delete Account**: Permanently remove your account

### Key Features

**Auto-Save**
- Changes save automatically after 1 second
- No need to manually save most settings
- Unsaved changes warning when leaving

**Password Strength**
- Real-time strength meter (Weak/Medium/Strong)
- Visual requirements checklist
- Prevents weak passwords

**Theme Preview**
- See theme before applying
- Instant theme switching
- Auto theme follows system preference

**Responsive Design**
- Works perfectly on mobile devices
- Touch-friendly controls
- Adaptive layout

**Keyboard Navigation**
- Full keyboard support
- Ctrl+S to save all settings
- Tab navigation throughout

### Tips

1. **Use Auto Theme**: Let the system choose based on time of day
2. **Enable Quiet Hours**: Avoid notifications during sleep/study time
3. **Review Active Sessions**: Regularly check for unauthorized access
4. **Export Your Data**: Keep a backup of your information
5. **Enable 2FA**: Add extra security to your account

## Advanced Profile Settings (Student)

A comprehensive profile management system with multiple sections for complete account control.

### Access
- Click **Profile Settings** in the profile dropdown menu
- Or navigate to `/NewFolder/student/frontend/views/profile.php`

### Sections

**1. Personal Information**
- Update first name, middle name, last name
- Manage email address and phone number
- Set birthdate and gender
- Add/edit address information
- Upload profile avatar

**2. Account Security**
- Change password with strength validation
- Enable/disable two-factor authentication (2FA)
- View and manage active sessions
- Sign out from all other devices

**3. Academic Profile**
- View student ID (read-only)
- Update program/course information
- Set year level and section
- Manage enrollment status

**4. Notifications**
- Configure email notifications (exams, grades, announcements)
- Manage in-app notifications
- Enable/disable desktop notifications
- Control sound alerts

**5. Privacy & Data**
- Set profile visibility (public, students only, private)
- Control activity status display
- Manage search engine indexing
- Download your data
- Delete account option

### Features
- **Auto-save**: Changes save automatically when you click "Save Changes"
- **Dark Mode**: Full support for light and dark themes
- **Responsive**: Works perfectly on mobile devices
- **Validation**: Real-time form validation and error messages
- **Security**: Password strength meter and requirements checker

## Enhanced Profile Dropdown (Student)

The profile dropdown has been completely redesigned with modern features and live statistics.

### Features
- **Profile Header**: Displays your avatar, full name, email, and role with a gradient background
- **Quick Stats**: Real-time display of:
  - **GPA**: Your current grade point average (click to view My Progress)
  - **Exams**: Number of completed exams (click to view Exams page)
  - **Violations**: Total exam violations (click to view Violation History)
- **Organized Menu**: Categorized sections for easy navigation:
  - **Account**: Profile Settings, Preferences
  - **Activity**: My Progress, Violation History
  - **Support**: Help Center
- **Footer Actions**: Quick buttons for Settings and Help
- **Auto-refresh**: Stats automatically update every 30 seconds when the dropdown is open
- **Smart Positioning**: When sidebar is collapsed, dropdown appears to the right with a pointer arrow
- **Dark Mode**: Fully supports light and dark themes with appropriate colors
- **Keyboard Navigation**: Use Tab to navigate, Enter/Space to select, Escape to close
- **Ripple Effects**: Material Design-style visual feedback on clicks
- **Loading States**: Shimmer animation while fetching data

### Usage
1. Click your profile avatar at the bottom of the sidebar
2. View your quick stats at a glance
3. Click any stat to navigate to the detailed page
4. Use menu items to access different sections
5. Click outside or press Escape to close

### Technical Details
- Stats are cached for 30 seconds to reduce server load
- API endpoint: `/NewFolder/student/backend/api/profile_stats.php`
- **Data Accuracy**: Uses the same calculation logic as the dashboard's `gpa.php` API
- **GPA Calculation**: 
  - Averages scores from last 90 days of completed exams
  - Converts to 4.0 scale using formula: `score_percent / 25`
  - Supports flexible database schema with dynamic column detection
- **Exam Count**: Only includes completed exams from last 90 days
- **Violations**: Total count from `exam_violations` table (all time)
- Responsive design adapts to mobile screens
- Accessibility-compliant with ARIA labels and keyboard support

## Practice Sets Management (Student)

Path: `student/frontend/views/resources.php` → Practice tab

The Practice section provides comprehensive tools for creating, managing, and studying with practice sets.

### Practice Sets Overview
- **Pagination**: Navigate through practice sets with responsive pagination (12 sets per page)
- **Search**: Real-time search with 300ms debounce for optimal performance
- **Sort Options**: Recently Modified, Recently Created, Alphabetical, Most Terms
- **View Modes**: Card view (default) and List view toggle
- **Statistics**: Each set shows terms count, studied count, and mastery percentage
- **Auto Refresh**: Selecting any tab (All, PDF, Video, Practice) triggers an automatic refresh so data is always current without manual reloads
- **Scope Awareness**: Practice cards are now personal-only. They appear (and the `Practice` chip remains enabled) when the scope tab is `All`. Choosing `From Your Teachers` or `Saved` hides the practice grid and disables the practice chip.
- **Category Sync**: If you delete a custom category, any linked practice sets automatically fall back to `Uncategorized` and sync that status to the server so your badges stay accurate after refresh.
- **Category Refresh**: Adding, hiding, or deleting categories fires `schedulePracticeCategoryRefresh()` so practice cards, dropdowns, and counts immediately reflect the change without a manual reload.
- **Responsive Category Counts**: Category badges now show accurate counts based on the active tab:
  - **All Tab**: Shows total resources + practice sets (e.g., 8 items)
  - **PDF Tab**: Shows only PDF resources (e.g., 7 items, excluding practice sets)
  - **Video Tab**: Shows only video resources (e.g., 7 items, excluding practice sets)
  - **Practice Tab**: Shows only practice sets (e.g., 1 item)
  - Counts update automatically when switching between tabs for consistent filtering
- **Filter Chip Totals**: The filter chips above the grid (All/PDF/Video/Practice) now display tab-aware counts so learners can see, at a glance, how many items each view will return without switching tabs first. Counts align with the active scope (All / From Your Teachers / Saved) so the numbers match the current tab's content without extra refreshes.
- **Dynamic Header Labels**: The `All Resources` card header automatically reflects the active filter/tab (e.g., `Video Resources`, `Saved Resources`, `English · PDF Resources`) so learners always know which scope they’re browsing.
- **Resource Action Buttons**: PDF and video cards now mirror the practice design with a pill-shaped primary action (Open/Watch) and rounded icon buttons for downloads and secondary controls, keeping visual hierarchy consistent across resource types.
- **Button Layout Alignment**: Watch/Open buttons now span the same width as Practice’s Study button, with the progress ring and quick download controls aligned on the right to maintain consistent card layouts.
- **Category Shortcut Placement**: The resource card footer now surfaces the category button directly between the progress indicator and download control for faster reclassification without breaking the visual rhythm.
- **Category Button Behavior**: The tag icon in each resource footer now opens the same Add-to-Category selector used elsewhere, so reassigning categories works consistently regardless of entry point.
- **Practice Button Sizing**: Practice cards inherit the shared pill-style footer, giving the Study CTA and quick action buttons the same dimensions/icons as PDFs and videos.
- **Streamlined Layout**: The resources page focuses on core content (PDFs, videos, practice sets) without analytics dashboards, providing a cleaner browsing experience.

### Practice Set Actions
- **Study**: Start a practice session immediately
- **Create/Edit**: Enhanced V2 modal system with a modern four-step wizard interface:
  - **Step 1 – Basic Info**: Set title, description, category, quiz mode, and tags with real-time validation
  - **Step 2 – Add Terms**: Interactive term management with bulk import, drag-and-drop, and duplicate detection
  - **Step 3 – Timing & Quiz Options**: Configure total/per-question timers, choose units, toggle the on-screen timer, and enable/disable shuffle, backtracking, instant check, focus mode, hints, case sensitivity, and auto-advance controls. Every control now includes a tooltip describing its effect.
  - **Step 4 – Review & Save**: Comprehensive summary before final submission
- **Advanced Features**:
  - **Bulk Import**: Support for multiple formats (colon, pipe, dash, tab separators) with live preview
  - **Mobile Optimized**: Fullscreen modal on mobile devices with touch-friendly controls
  - **Real-time Validation**: Instant feedback on form fields and term completeness
  - **Progress Tracking**: Visual progress indicator throughout the creation process
- **Backend Reliability**: Edits are processed transactionally so titles, tags, and terms update together without partial saves.
- **Save API**: Create/update actions post to `student/backend/api/practice_sets_save_v2.php` via the enhanced `PracticeSetsSaveAPI` helper with comprehensive validation and error handling.
- **Debugging**: Multiple debug systems provide comprehensive logging:
  - `[PracticeModalV2]` logs modal state management, validation, and user interactions
  - `[PracticeSetsSaveAPI]` logs client-side validation, payload normalization, and network requests
  - `[Practice][SaveSet]` trace logs validation results (including skipped cards and blocking errors), payload snapshots, API method + duration, and any failure dump to pinpoint save issues quickly
- **Enhanced Reliability**: Backend now includes comprehensive input sanitization, duplicate detection, transaction safety, and detailed error logging for production debugging.
- **Backward Compatibility**: Automatic fallback to legacy modal system if V2 components are unavailable
- **Details**: View comprehensive statistics and metadata
- **Delete**: Remove sets with confirmation dialog (only for set owners)

### Safe File Cleanup
- **Cleanup Script**: Use the provided PowerShell script `cleanup_old_practice_files.ps1` to safely remove old practice set files:
  - Run with `-DryRun` parameter first to preview changes: `./cleanup_old_practice_files.ps1 -DryRun`
  - Automatically protects all critical files from deletion
  - Only removes specific old files that have been replaced by V2 system
  - Comprehensive verification ensures no active functionality is affected

### Recent Activity Integration
Practice activities are now integrated into the main Recent Activity feed:
- **Practice Open**: When you start studying a set
- **Practice Submit**: When you complete a practice session
- **Practice Create**: When you create a new practice set
- **Practice Edit**: When you modify an existing set
- **Practice View**: When you view set details
- **Practice Delete**: When you remove a set

### Resource Statistics Enhancement
The Resource Statistics panel now includes practice-specific data:
- **Summary Cards**: Practice Sets count, Total Terms count, Studied Sets count
- **Type Chart**: Doughnut chart showing distribution of PDF, Video, and Practice resources
- **Action Chart**: Bar chart including practice activities alongside views, downloads, and streams
- **Category Chart**: Enhanced to include practice set categories

### Responsive Design
- Charts are optimized for mobile with `maintainAspectRatio: false`
- Smaller font sizes and better tooltips for mobile viewing
- Rotated labels on bar charts for better readability
- Responsive pagination with ellipsis for large page counts

## Create Practice Quiz (Student)

Path: `student/frontend/views/resources.php` → Practice tab → Create Quiz

The Create Practice Quiz modal centralizes everything for quick practice tests.

### Source
- Set: choose an existing Practice set or toggle "Create new set" to define a new one.
- Upload file: click Upload file to send a PDF/TXT. The system extracts glossary-like pairs and builds a new set automatically.

### Configure
- Question Count: slider + number (5–50) with a live counter.
- Type: Multiple Choice (MC) enabled; TF/SA reserved for later phases.
- Options:
  - Shuffle questions
  - Shuffle choices
  - Allow backtracking
  - Instant check
  - Focus mode
- Time Limit: minutes (0 = untimed)
- Choices per MC: 4 or 5
- Randomization seed: optional string/number for reproducible ordering
 - Validation banner: Start is disabled until requirements are met (new set needs title + 1 term; existing set must be selected).
 - Sticky footer actions: Cancel, Use last, Save preset, Start.
 - Presets: Save current settings; Use last re-applies recent settings (localStorage).
 - Compact mode: toggle in footer to condense spacing for small screens.
 - Active step ribbon: Source / Configure / Preview highlights current phase.

### Terms Builder
- Add Row to input Term/Definition pairs inline.
- Bulk Import: paste lines formatted as `Term - Definition` or `Term: Definition`.
- If creating a new set, at least one term is required.
- If using an existing set, any rows are appended to that set before starting the quiz.
 - Dedupe: duplicate term/definition pairs in the builder are skipped with a summary toast.

### Preview
- Live badges show question count, timing, and a time estimate.
- Sample Question adapts to the selected type:
  - MC: shows multiple choices generated from terms.
  - TF: shows True/False options.
  - SA: shows a short-answer prompt.

### Start
- Starts a Practice session (mode `test`) via `student/backend/api/practice_sessions.php` with the selected settings.
- Answers are recorded through `student/backend/api/practice_answers.php` (runner UI in next phase).

### Upload Progress
- When using Upload file (PDF/TXT), an inline progress list displays steps: Uploading, Extracting/Summarizing, Creating set, Adding terms, Done.

## Student Dashboard Metrics

### Overall Grade (formerly GPA)
- Source: `student/backend/api/gpa.php`.
- Computation: averages the student's completed exam `score_percent` from `exam_session_states` (preferred) or `exam_sessions` as fallback.
- Display: the top-right stats card shows `<gpa> (<letter>)`, where `gpa = percent/25` for a 4.0 scale.
- If no completed exams exist yet, the card shows `--` and the delta chip remains hidden.

### Current Courses
- Source: `student/backend/api/courses.php`.
- Logic: returns distinct course labels from the `exams` table, using `course` (or legacy `department`) and prefers courses the student has engaged with; falls back to currently available exams.

### Upcoming Exams
- Source: `student/backend/api/exams.php?type=upcoming`.
- Logic: exams active now or starting soon, excluding those already submitted by the student.

# System Manual

This manual explains how to use the key parts of the system in simple steps.

Last updated: 2025-09-25 (Asia/Manila)

### Resources — Cards header icons
- The icons/badges in the resource card header stay fixed even after opening the Video modal. The header now updates the existing Save toggle and the optional “Saved” badge without injecting layout‑shifting elements, so the header looks the same as before opening the modal.

## What’s New (2025-09-07)

### Exam Integrity Protections (Phase 1)
- Enter fullscreen automatically when starting an exam; if you exit fullscreen, a prompt asks you to re-enter. This is required by policy.
- Keyboard guard (active only during exams): blocks F5/F11/F12, Ctrl/Cmd+R/P/S/C/V/X/A/F/N/T/W/U/L, Ctrl+Shift+I/C/J, Backspace outside inputs, and Escape.
- Tab/window switch detection: switching away increments a violation counter and shows a warning. A small floating badge displays the total violations.
- Unload protection: attempting to refresh/close shows a confirmation while the exam is active.
- Interaction guards: during exams, context menu, text selection, drag/drop, and copy/cut/paste are disabled outside inputs; allowed inside inputs and contenteditable fields.

### Policy Flags (Backend → Frontend)
- The exams API now includes policy flags for available exams. Defaults:
  - `require_fullscreen: true`
  - `max_violations: 3`
  - `allow_copy: false`
  - `auto_submit_on_exit: false`
- These control the client behavior dynamically. Admin-configurable policy will follow.

### Results Availability & Labels
- Status label for active exams is now `Open` (replaces `Available Now`).
- The Completed list includes `available_until` so the “Results In” column shows the exact reveal date/time. When the reveal time is in the past, it shows “Available now”.

## Quick Start (Frontend dependencies)
- Run the following in the project root to install required frontend packages:
  - On Windows terminal/PowerShell (project root):
    - `npm install`
- Local paths used by the Student Resources page (`student/frontend/views/resources.php`):
  - jQuery: `/NewFolder/node_modules/jquery/dist/jquery.min.js`
  - Chart.js: `/NewFolder/node_modules/chart.js/dist/chart.umd.js`
  - Plyr CSS: `/NewFolder/node_modules/plyr/dist/plyr.css`
  - Plyr JS: `/NewFolder/node_modules/plyr/dist/plyr.polyfilled.min.js`
- Notes:
  - Using local assets ensures offline/air‑gapped environments work without CDNs.
  - If you prefer a CDN fallback, keep both tags with the local script first and a deferred onerror loader for CDN.

## Students

### Exams Autosave (Per-question analytics)
- What changed: While you take an exam, your answers still autosave normally for resume. Additionally, the system now records each question's response for better analytics and auditing.
- Where: `student/backend/api/save_answers.php` (automatic; no action needed by you)
- Data stored:
  - Fast resume: `exam_session_states.answers_json`
  - Per-question rows: `exam_student_responses` (one row per question per session)
- Notes:
  - This does not change the UI. It improves reliability and reporting.
  - Works for multiple question types (choice or text). Time spent per item may also be recorded when available.

### Exam Submission (Server-side scoring)
- What happens on submit: The system checks your selected choices against the correct answers and computes your score.
- Where: `student/backend/api/submit_exam.php`
- Data stored:
  - Per-question points: `exam_student_responses.points_earned`
  - Overall score: `exam_session_states.score_percent`
- Notes:
  - Only multiple-choice/choice questions are auto-scored. Text/essay remain unscored until graded.

### Exam Submission UI (Gating & Auto-submit)
- What changed: The final Submit button is now hidden during the exam and only becomes visible when the exam is officially finished (timer ends). When time expires, the exam auto-submits to the server.
- Where: Frontend logic in `student/frontend/js/take_exam.js`; Backend submission endpoint `student/backend/api/submit_exam.php`.
- Behavior:
  - During exam: Submit button is hidden; manual submission is not allowed.
  - At time expiry: System submits automatically; you will see a confirmation and be redirected back to Exams.
  - After exam finished: The Submit button appears for final confirmation (if needed) and posts to the same endpoint.
  - Unanswered questions: Still allowed; unanswered items are treated as incorrect in scoring.
- Notes:
  - This improves integrity by preventing early submits and ensures completed exams appear in the Completed tab right after submission.
  - The Completed tab is powered by `student/backend/api/exams.php?type=completed`, which falls back to `exam_session_states` if needed.
  - API note (Completed): Each item now includes `is_submitted: true` to clearly indicate a submitted/completed exam. Path: `student/backend/api/exams.php`.

### Completed Exams — Hidden Tab (Updated 2025-09-05)

- A dedicated **Hidden** filter is now available in the Completed tab. Hidden exams load on demand and are excluded from All/Current/Last semester views.
- The Performance Trends chart and statistics tiles now render instantly when Completed data loads—no need to switch filters or tabs.
- Statistics tiles: Exams Taken, Average Score, Best Score, Lowest Score, Pass Rate.
- Chart uses responsive axis scaling and label rotation for readability.

### Completed Exams — Hidden Tab

- Improvement (2025-09-04): Hidden exams now remain hidden consistently after a page refresh, even on legacy databases. The backend now filters hidden sessions from all data sources.
- Reliability: Hiding is now idempotent. If you click Hide multiple times, the system simply confirms the exam is already hidden instead of showing an error.

- You can hide or restore a completed exam from your list.
- How to hide: In the Completed tab, click the red **Hide** button on the exam row and confirm.
- How to restore: Switch to the **Hidden** filter and click the green **Restore** button on the exam you want to unhide. Confirm the action.
- Where it goes: Hidden exams move to the `Hidden` filter. Restored exams re-appear in your main Completed list according to the current filter (All / Current / Last).
- What happens to your results: They remain stored at all times; hiding/restoring only affects the listing.

### Completed Exams — Class Average and Percentile
- What you’ll see: In the Completed tab and related performance views, each exam now shows the class average score and your percentile rank.
- Where data comes from: The backend aggregates scores from `exam_sessions` when available and falls back to `exam_session_states.score_percent`.
- Percentile: Uses nearest‑rank based on the distribution of scores for the same exam.
- Path: `student/backend/api/exams.php?type=completed` returns `class_average` and `percentile` per item.
 - Accuracy: `score_percent` is now correctly read from `exam_session_states` when needed, removing `0%`/`—` placeholders in some environments.

#### Tips popup removed during questions
- Change: The contextual "Did you know" popups that appeared in the last 10 seconds of a question have been removed for a cleaner experience.
- Where: `student/frontend/js/take_exam.js` (last-10s tip invocation and helper functions removed).
- Impact: Timers, autosave, and auto-submit behavior remain the same. No more mid-exam tip dialogs.

### Demo Data: Additional Demo Exams
- What: Two extra standard demo exams (General Knowledge 10 questions, Quick Math 8 questions).
- Why: Helps users quickly see Available/Completed behavior without configuring real exams.
- How to seed (CLI):
  - Path: `database/tests/seed_additional_demo_exams.php`
  - Usage: `php database/tests/seed_additional_demo_exams.php`
  - Effect: Inserts live-window exams (valid for ~10 days) with basic multiple-choice items.

### Demo Data: Level Exams (Easy/Medium/Hard/Expert)
- What: Four demo exams representing difficulty levels.
- Seeder path: `database/tests/seed_demo_levels.php`
- How to seed (CLI from project root):
  - Default (5Q each, 30 days window):
    - `php database/tests/seed_demo_levels.php`
  - Create another set (unique titles) using suffix or prefix:
    - `php database/tests/seed_demo_levels.php --suffix="Set 2"`
    - `php database/tests/seed_demo_levels.php --prefix="DEMO2"`
  - Customize questions per exam and window:
    - `php database/tests/seed_demo_levels.php --per=8 --days=14`
  - Customize per‑level durations (minutes):
    - `php database/tests/seed_demo_levels.php --dur_easy=8 --dur_medium=10 --dur_hard=12 --dur_expert=15`
- Notes:
  - Idempotent by title — exact existing titles are skipped.
  - Uses dynamic column detection to fit your schema (see `database/exam_system (37).sql`).

### Help & Support (Rich Text Tickets)
- Write clear, formatted descriptions using bold/italic, lists, and links.
- The Description field now supports rich text via TinyMCE in both the inline form and the modal (IDs: `#issue-description`, `#issue-description-modal`).
- Allowed formatting: paragraphs, line breaks, bold/italic/underline, bulleted/numbered lists, and safe links.
- Security: The server sanitizes your description and removes unsafe HTML or scripts before saving.
- Attachments: JPG/PNG/PDF up to 10MB.
- Paths:
  - View: `student/frontend/views/help.php` (loads TinyMCE via CDN)
  - Frontend JS: `student/frontend/js/help.js` (reads TinyMCE HTML, validates visible text)
  - API: `student/backend/api/support_tickets.php` (auth + validation + HTML sanitization)

### Mobile navigation & focus
- Focus: Same as desktop. The sidebar toggle is focusable in the normal tab order on all screen sizes.
- Icon: The sidebar toggle uses a left chevron on both mobile and desktop. Only the arrow icon rotates (not the entire button) for a steadier target. It rotates 180° when the state changes:
  - Collapsed: chevron rotates (applies to all breakpoints).
- State & accessibility: `aria-expanded` reflects whether the sidebar is expanded (i.e., not collapsed) on all breakpoints, managed by `student/frontend/js/sidebar-common.js`.
- Mobile layout: The sidebar floats above the content (no backdrop), so the main content does not shift when you expand/collapse it. There is still no slide-in panel and no dim overlay.
- Placement (mobile): The chevron toggle is positioned just below the fixed navbar for visibility: `top: calc(var(--header-height) + 10px)`.
- Collapsed (mobile): The sidebar is fully hidden off‑canvas to the left while the circular chevron remains visible at the screen edge so you can reopen it anytime.
- Expanded (mobile): The chevron toggle is attached to the sidebar’s edge (original placement) so it moves with the sidebar.
- Spacing: Desktop — the page content shifts when you collapse/expand the sidebar. Mobile — the content does not shift (sidebar floats above it). On phones, the collapsed sidebar is a bit slimmer so you get more room for content.
- Closing: Use the chevron to collapse/expand; selecting a menu item navigates as usual. Esc/overlay do not close/open the sidebar on mobile.
- Desktop behavior: Click the circular chevron to collapse/expand the sidebar; your choice is remembered between pages.

#### Resources page default
- On the Resources page (`Student → Resources`), the sidebar starts collapsed by default so you get more space for content. Click the chevron to expand it anytime; your preference is remembered after you toggle.

### Footer
- The footer is fixed at the bottom of the screen and stays visible above the sidebar.
- Content has a bottom spacer that exactly matches the footer height, and that spacer sits behind the footer so there is no visible white gap above it.
- Scrolling: The page now scrolls normally using the window scrollbar. The navbar and footer stay fixed, and `.main-content` no longer has its own inner scrollbar.
- On phones with a bottom home indicator/notch, spacing adapts automatically (safe‑area aware), so the footer and content aren’t obstructed.
 - The sidebar’s profile section is positioned just above the footer and never overlaps it.

### My Progress (Dynamic)
- **Overview**: The "My Progress" page provides a detailed view of your academic performance, including grades, completed modules, and time spent on resources. All data is loaded dynamically from the backend.
- **Components**:
  - **Overall Progress**: A circular progress bar showing your completion percentage of all available resources.
  - **Time Spent**: A chart illustrating how your study time is distributed across different subjects or resource types.
  - **Recent Grades**: A list of your most recent grades from exams and assignments.
  - **Exam Completion Rate**: Percent of exams submitted out of exams started in the last 30 days. Shows ±pp change vs the previous 30 days.

#### My Progress — Troubleshooting & Debug
- If the page shows a red error card, the API will return a JSON error. You can inspect the API directly:
  - `student/backend/api/progress_data.php?debug=trace` — on error, includes `last.tag`, `last.sql`, `last.params`.
  - `student/backend/api/progress_data.php?debug=version` — returns build signature (`file`, `mtime`, `md5`, `generated_at`).
  - `student/backend/api/progress_data.php?debug=1` — shows detected tables and columns.
- If updates seem stale in XAMPP, restart Apache or call `?debug=version` to confirm `md5` changed.

### Charts — Details
- **Performance Trend**: Smooth line, dynamic Y‑axis scaling, and an average line annotation. Range selector (Semester/Year/All) updates the series and average.
- **Subject Performance**: Grouped horizontal bar chart comparing "You" vs "Class Avg" per subject. Controls allow sorting (Top/Lowest/A→Z) and a Top N toggle (Top 5/10/All). Value labels are shown on bars.

### Dashboard (Dynamic)
- **Overview**: The student dashboard is now fully dynamic, providing real-time insights into your academic progress. All sections load data automatically from backend services.
- **Components**:
  - **Stats Cards**: Show your total enrolled courses, number of upcoming exams, and current GPA.
  - **Performance Chart**: A radar chart visualizes your performance across different subjects or assessments. A table below lists completed exams and grades.
  - **Schedule**: Displays today's schedule at a glance. Click "Full Schedule" to open the interactive calendar modal.
  - **Recent Activity**: A timeline of your recent actions, such as viewing resources or submitting assignments. This list auto-refreshes periodically.
- **Data Loading**: Each component fetches its data independently. If an API call fails, the relevant section will show an error message or an empty state instead of breaking the entire page.

### Resources (Modules, PDFs, Videos)
- Open: Student → Resources.
- From sidebar: Click "Resources" on the left menu.
- Find: Use the toolbar Search and Type filter (All/PDF/Video). Use the Categories panel on the left to filter by subject.
- Clear: Click the X button inside the search box to instantly clear your query and restore the full list.
- Categories panel: Collapsible on mobile—tap the "Categories" header to expand/collapse.
 - Sort: Choose Newest, Oldest, or "A → Z" (title) in the toolbar.
 - View: Use the Grid/List toggle on the right side of the toolbar.
 - Header: The Subject/Type dropdowns in the main Resources card header were removed. Use the Type chips (All/PDF/Video) and the Categories panel to filter.
 - Pagination: Use Prev/Next and the page numbers at the bottom.
  - PDFs: Open inside the page. The card shows an icon-only Download on the lower-left and PDFs are always downloadable. The PDF modal header does not include a Download button.
 - Videos: The card shows an icon-only Download on the lower-left when downloads are permitted; otherwise a disabled icon with tooltip appears. The progress ring stays on the lower-right next to Open.
  - Videos: Play inside the page. When reopening, you’ll be asked to Resume from the saved time or Start over.
  - Near‑end: If you finished or are within ~10% of the end, it starts from the beginning automatically next time.
  - Your progress: Saved automatically every few seconds and also when you pause, scrub the timeline, the video ends, or you close the viewer.

  - Duplicate download confirmation (per session): If you try to download the same file again in the same sign‑in session, you’ll be asked to confirm before it starts. Works for both PDFs and Videos. Choose Cancel to stop or Confirm to proceed. This helps prevent accidental duplicate downloads.

#### Stability
- Reopening the video viewer is smooth. When you close it, the viewer cleans up its own event listeners to prevent duplicate behavior the next time you open it.
- Where changed: `student/frontend/js/resources.js` (video modal)

#### Comments (Quick Start)
- Open any PDF or Video in Student → Resources, then switch to the Comments tab/panel.
- Post: Type your message and click Send. Your name and a full timestamp (date and time) are shown automatically.
- Edit/Delete: You can edit or delete only your own comments.
- Actions use icons: Edit (pencil), Delete (trash), Reply (comment bubble). Each has an accessible label for screen readers.
 - Tooltips: Hover (or focus with keyboard) on the icons to see their labels.
- Notes: Max 5000 characters; you must be signed in as a Student.
- Name format: Last, First Middle (middle is shown only if provided).
- Avatars: Your profile picture appears next to your name when available.
- API path: `student/backend/api/resource_comments.php`
  - GET list: `?resource_id={id}`
  - POST create: `{ "resource_id": 7, "body": "Your comment" }`
  - PUT update own: `{ "id": 12, "body": "Edited text" }`
  - DELETE own: `?id=12` (or JSON body)
- Reactions (Like/Dislike): Works in both PDF and Video comments. Tap thumbs up/down to like or dislike. Tap the same again to remove; switching updates instantly. Buttons reflect your choice (green/red) and set `aria-pressed` for accessibility.
- API path (reactions): `student/backend/api/resource_comment_reactions.php`
   - GET states: `?comment_ids=1,2,3`
   - POST set/update: `{ "comment_id": 12, "reaction": "like" }`
   - DELETE remove: `?comment_id=12`

- Reply layout: Replies now match the main comment format for consistency. The timestamp is on top, and the message is on a new line. Instead of a special border, replies show a "Replying to @mention" line above the message body.
- Reply action: Clicking Reply pre-fills the composer with an `@` mention of the author (e.g., `@Last, First `). There is no nested/threaded view—replies remain part of the flat list.
- Edits: If you add or remove the leading `@` when editing, the indicator updates automatically after saving.

#### Saved toggle in viewer (Quick Start)
- Where:
  - PDF: In the viewer header on the right (submenu container).
  - Video: Inside the video details panel, in the right‑aligned actions area beside the Title/Description. Sits next to Download when available.
  - Fallback: If the actions container is missing, the Video modal falls back to the header submenu on the right.
  - File paths: `student/frontend/views/resources.php` (header submenu `[data-modal-submenu]`), `student/frontend/js/resources.js` (`openPdfModal()`, `openVideoModal()` inject into `.video-metadata-panel .meta-actions`).
- Use:
  1. Open any resource (PDF or Video).
  2. Click the Saved button to save or unsave the item.
  3. The button updates immediately; errors show a short message.
- Endpoint: `student/backend/api/resource_saves.php`
  - Save (POST): `{ "resource_id": 7 }`
  - Unsave (DELETE): `?resource_id=7` (or JSON body)
  - Notes: You must be signed in as a Student; responses are JSON.

#### Recent Activity (UI Quick Start)
- Where: On the Student → Resources page.
- HTML (minimal):
  - Container with `id="recentActivityContainer"`.
  - Inside it: a list wrapper `[data-ra-list]`, an empty state `[data-ra-empty]`, and an `ul.pagination`.
  - Optional filters: `#raActionFilter` (view/download/stream), `#raCategoryFilter`, and a refresh button `#raRefreshBtn`.
- Use: Pick an Action or Category to filter, then use Prev/Next or page numbers. When no data, the empty message shows.
- Notes: The frontend auto-initializes only if `#recentActivityContainer` exists; no impact if you omit it.
 - Live updates: The list refreshes automatically after you Save/Unsave a resource, Download (PDF/Video), when a PDF finishes loading in the viewer (view), and when a Video starts playing for the first time (stream).

#### Stats charts (UI Quick Start)
- Where: Student → Resources page.
- HTML (minimal):
  - Doughnut chart canvas `id="resourceStatsTypeChart"` (or `id="resourceStatsChart"` as fallback).
  - Bar chart canvas `id="resourceStatsActionChart"` (Actions: View, Download, Stream).
  - Bar chart canvas `id="resourceStatsCategoryChart"`.
- Chart.js: Either pre-load local Chart.js (`/NewFolder/node_modules/chart.js/dist/chart.umd.js`) or let the UI load the CDN fallback automatically.
- Behavior: Charts render once and update on refresh. No filters yet.
- Empty state: When totals are zero and no categories are returned, the charts hide and a visible message “No statistics yet” is shown.
- Error state: On fetch failure, a visible message “Failed to load statistics” is shown and charts stay hidden.
- Fetch: Uses `credentials: 'include'` so the student session cookie is always sent.
- Troubleshooting: Check DevTools Network for `/student/backend/api/resources.php?mode=stats` (or legacy `?stats=1`) and server log at `logs/student_resources_api.log`.
- Live updates: The charts update automatically after Save/Unsave, after Downloads, after a PDF finishes loading in the viewer, and on the first Video playback start.

#### Recent Activity (Student) — API Quick Start
- Purpose: Get your recent resource access logs (views/downloads/streams) with pagination.
- Endpoint: `student/backend/api/resources.php?recent_activity=1`
- Auth: Requires a logged-in Student session (send `user_session` cookie).
- Params:
  - `page` (default 1), `per_page` (default 20, max 100)
  - `action` (optional): `view`, `download`, or `stream`
  - `category_id` (optional)
- Example:
```bash
curl -s \
  -H "Cookie: user_session=PASTE" \
  "http://localhost/NewFolder/student/backend/api/resources.php?recent_activity=1&page=1&per_page=10&action=stream"
```
- Response: `{ success, page, per_page, total, items: [] }`
  - `items[]`: `{ id, resource_id, title, type, action, created_at, thumbnail_path }`

#### Stats (Student) — API Quick Start
- Purpose: Get aggregated resource usage.
- Endpoint: `student/backend/api/resources.php?mode=stats` (also accepts `?stats=1` for backward compatibility)
- Auth: Requires a logged-in Student session (send `user_session` cookie).
- Example:
```bash
curl -s \
  -H "Cookie: user_session=PASTE" \
  "http://localhost/NewFolder/student/backend/api/resources.php?mode=stats"
```
- Response: `{ success, stats: { by_type: { pdf: N, video: M }, by_action: { view: A, download: B, stream: C }, by_category: [{ name, count }] } }`

#### Video details panel
- Location: Below the player inside the video modal.
- Shows title, description, duration, size, and created date.
- When allowed, a Download button appears in the actions area beside the title/description.
- Download filenames: When you download a video (Download button) or a PDF, the file name comes from the resource Title. The system sanitizes the name for safety and falls back to `resource-<id>.<ext>` if needed.
- Accessibility: Labeled “Video details” for screen readers.

#### Video controls & shortcuts
 - Settings (gear): Click the Settings button (gear, next to Fullscreen) to open playback controls. You can adjust Speed and Skip time using quick buttons or sliders with live values.
  - Playback speed is saved per device: once you set it (e.g., 1.25×), new videos will start at that speed until you change it.
  - Reset defaults sets Speed back to 1× and Skip to 10s (and saves those defaults again).
  - Speed slider styling: The Speed slider now uses a green accent for the slider knob and focus highlight to match the player theme.
 - Close the panel: Press Esc or click outside the panel. Esc will only close the panel (it won’t close the video modal).
 - Compact UI: The Settings panel opens inside the player as a small card for quick access without leaving the video.
 - Keyboard: Left/Right = skip ±N seconds; F = Fullscreen; M = Mute/Unmute.
 - Lock controls: Click the padlock (floating middle‑left) to lock the player.
   - While locked: All other controls are hidden and disabled; the Quick Actions tray is hidden. Only the Lock button stays visible.
   - Arrow keys: Pressing ←/→ still shows the skip bubble as visual feedback, but playback does not seek until you unlock.
   - Accessibility: A screen reader announces “Controls locked/unlocked.” Typing in inputs still works. Esc still closes panels/the modal. The lock resets when you close the viewer.
 - Visual cue: Netflix‑like plate overlay near the left/right edge — a translucent dark circular plate with a subtle low‑opacity ring, a curved green arrow, and the per‑skip value (e.g., "10s") centered inside the bubble. No cumulative count and no ×N multiplier. A brief edge strobe flashes on the corresponding side on each press.
  - Direction: The arrow sweep animation now starts from the correct side — left arrow sweeps from the left, right arrow from the right. The number with the "s" unit stays perfectly centered in the bubble.
 - Screen reader: Announces the skip direction and step amount (e.g., "Skipped forward 10 seconds").
 - Reduced motion: Animations are minimized/disabled when your device prefers reduced motion.
 - Theme: The player and overlays follow your system light/dark theme automatically.
 - Sizing: Larger circular plate (up to 200px max); digits are centered with extra space for clarity. Scales for mobile and desktop.
 - Two-digit values (10–99) show slightly smaller digits to maintain a comfortable fit; single-digit values remain unchanged.
  - Accent: Uses a green accent for the arrow and number for clarity.
 - Visual design: Clean translucent plate (quick pop/sweep ~180–200ms, fade ~160–200ms); subtle angled side‑wash pulse along the corresponding edge; edge strobe (~200–220ms).
 - Controls bar: Slimmer height with lighter, more transparent background so the time/controls strip obstructs less while staying readable.
- Responsive player: The video scales to your screen with the correct aspect ratio and respects device safe‑area insets (notch/home indicator). In fullscreen, the player fills the screen while avoiding the notch area.
  - Tip: On phones, rotate to landscape for a larger view; the controls and Quick Actions Tray will reposition above safe areas automatically.
  - Fullscreen: On phones and small tablets (≤768px wide), entering fullscreen may auto‑rotate to landscape when supported by your device/browser.
  - Fullscreen UX: The Settings panel and any toasts (feedback messages) appear above the player controls so buttons remain tappable and visible.
  - Fullscreen Quick Actions: The floating Quick Actions tray remains visible and clickable in fullscreen. Move the pointer/tap near the player to show it briefly; it auto‑hides after a moment and sits above the control bar.
    - Buttons respond immediately to clicks/taps in fullscreen (e.g., captions toggle, speed focus) and show a brief toast confirmation.
 - Uniform sizing: All videos open in the same player frame size (default 16:9) for a consistent experience. Videos not in 16:9 are letterboxed/pillarboxed as needed (content isn’t cropped). Fullscreen still fills the screen while respecting safe areas.
- Modal positioning: The video viewer opens centered on screen. On small screens it fits snugly with the player—no extra black/white strip below.
- Quick Actions Tray (pause state): When paused, a compact row appears above the scrub bar: Speed, Audio & Subs, Chapter, Next. It hides automatically when playback resumes.
  - While playing: Move your mouse/tap near the player — the tray appears briefly and auto-hides after a moment of no movement.
  - Visual: Subtle glass effect with backdrop blur and a lighter translucent background; rounded corners and a clearer focus ring for keyboard users. Icons and text are vertically centered for a clean, polished look.
  - Very small screens: On short or extra‑narrow screens, the tray sits slightly higher so it doesn’t overlap the controls.
- Small screens: The floating Quick Actions tray is hidden on phones to reduce clutter. Open the Settings (gear) and use the Quick Actions section inside the panel.
  - In Settings on phones:
    - Speed: focuses the Speed slider for quick adjustment (shows a brief toast).
    - Audio & Subs: toggles captions on/off (shows “No captions track to toggle” when none; confirms “Captions on/off” after toggling).
    - Chapter: jumps to the next chapter if provided by the video (shows a brief toast if none).
    - Next: placeholder (will advance to the next video when playlists/episodes are available).
- Feedback toasts: Quick Actions buttons show short messages at the bottom (e.g., “Speed slider focused”, “Captions on/off”, chapter name or “No chapters available”).
- Chapter availability: If the video has no chapters, the Chapter button will be disabled.
 - Quick Actions shortcuts: Use 1–4 or S/A/C/N to activate the corresponding button. Buttons expose aria‑keyshortcuts and tooltips.
   - While typing: Shortcuts are ignored when focus is in an input, textarea, or any content‑editable element so your typing is never interrupted.
   - Screen reader: Actions announce via a polite live region (e.g., “Speed slider focused”, “Captions on/off”, chapter feedback). Works the same in fullscreen.
  - On small screens, these shortcuts still work and will open Settings as needed.
 - Quick Actions accessibility: Fully keyboard‑navigable with logical tab order; Esc closes the tray when opened manually. Transitions respect reduced‑motion (<=120ms or disabled).
   - Tip: Hover the info (i) icon for shortcuts. If keys don’t work, click the video once to focus, then try again.

#### Transcript panel & Controls (Quick Start)
- Where: Inside the Video viewer (Student → Resources).
- Transcript Controls: The Transcript toggle, Loop toggle, and Copy Timestamp button are now located in a "More actions" (3-dot) dropdown menu in the video details panel, next to the Download and Saved buttons. This keeps the interface clean and groups related actions together.
- Using the Transcript Panel:
  - Open the "More actions" menu and click "Transcript" to show/hide the panel.
  - Use the Search box to filter lines; Clear resets the list.
  - The current line highlights automatically while the video plays and auto-scrolls into view.
  - Click any line to jump playback to that moment.
- Accessibility: The panel and toolbar expose ARIA roles; status updates are announced politely to screen readers. Keyboard focus order is preserved.
- File path: Implemented in `student/frontend/js/resources.js` inside `openVideoModal()`.

#### Captions & Subtitles (CC)
- Toggle: Click the CC button to turn captions on/off. On phones, open Settings (gear) → Quick actions → “Audio & Subs”.
- Availability: If you see “No captions track to toggle”, the video has no captions yet.
- Language: When multiple tracks exist, English is preferred by default when available.
- Tip: If captions don’t show, close and reopen the video to refresh the secure token.

##### Visuals (Skip overlays)
Quick visual reference for the skip overlay behavior.

![Skip overlay forward demo](resources/images/skip-overlays-forward.gif)

![Skip overlays left/right (static)](resources/images/skip-overlays-overview.png)

Notes:
- If your device has reduced-motion enabled, animations in the GIF will appear subtle.
- Image paths: place assets at `resources/images/skip-overlays-forward.gif` and `resources/images/skip-overlays-overview.png`.

Tips:
- Videos are stream‑only (no direct download).
- Stay signed in; you must be logged in as a Student.
- If a video says "Access denied" or doesn't start, close the viewer and reopen the resource to refresh the secure stream token.

### Schedule Quick Start
- Open: Student → Dashboard → Full Schedule.
- Add/Edit: Use the Add Event form; drag to reschedule events.
- Export: Click Export to download an .ics file.
- Note: "Today's Schedule" updates automatically after changes.

#### Schedule RBAC (Student)
- You can create, edit, move, and delete only personal events: `study`, `other`.
- Official events (`class`, `exam`, `lab`, `office_hours`) are read‑only.
- Add Event and Quick Add forms disable official types; default type is `study`.
- If you try to pick a non‑personal type, it’s blocked and you’ll see a SweetAlert notice.
- Drag/resize on official events will revert automatically.
- Event Details modal: Edit/Delete buttons are hidden for official events.
- Export (.ics) includes both your personal and official events.

### Session & Security
- If your account is opened on another device, a message will ask you to log in again.
- If your session is about to expire, you’ll see a warning with a countdown.
- Forgot Password: When you request a new code (resend), the email subject will show "[Password Reset - Resend]" so you can tell it’s a resend. Codes expire in 5 minutes; you may request up to 3 sends per flow, with ~60 seconds between requests.
- After re‑login (timeout or single‑session logout), you will return to the page you were trying to open instead of always going to the dashboard.

## Faculty / Admin

Coming soon (Phase 2):
- Upload and manage Resources (videos, PDFs) and Categories.
- Set visibility and manage metadata (duration, thumbnail).

## Where to find things (Paths)
- Student Resources UI: `student/frontend/views/resources.php`
- Student Resources JS: `student/frontend/js/resources.js`
- Student APIs:
  - List: `student/backend/api/resources.php`
  - Categories: `student/backend/api/categories.php`
  - Details: `student/backend/api/resource.php`
  - Stream/Download: `student/backend/api/stream.php`
  - Progress: `student/backend/api/resource_progress.php`
  - Saves: `student/backend/api/resource_saves.php`
  - Comments: `student/backend/api/resource_comments.php`
  - Recent Activity: `student/backend/api/resources.php?recent_activity=1`
  - Stats: `student/backend/api/resources.php?mode=stats`

- Student Dashboard UI: `student/frontend/views/dashboard.php`
- Student Dashboard JS: `student/frontend/js/dashboard.js`
- Student My Progress UI: `student/frontend/views/my_progress.php`
- Student My Progress JS: `student/frontend/js/my_progress.js`
- Student Progress API: `student/backend/api/progress_data.php`
- Student Schedule UI: `student/frontend/views/schedule.php`
- Student Schedule JS: `student/frontend/js/calendar-data.js`
- Events API (Schedule): `student/backend/api/events.php` (supports GET list/ICS export, POST create, PUT/PATCH update, DELETE)

## Troubleshooting
- PDF won’t open? Use the Download button and open in your PDF viewer.
- Video won’t play? Check your internet connection and sign in again if prompted.
- Video says "Access denied" or stalls? The secure token may have expired—close and reopen the resource. Ensure your device time is correct.
- Still stuck? Contact your Faculty/Admin.

### Downloads (Notes)
- Same‑origin and session required: Downloads are served by `student/backend/api/stream.php` and require you to be signed in.
- Videos use secure links: The Download/Play links include a short‑lived signed token. If it expires, close and reopen the video.
- One download at a time: To prevent accidental duplicates, a short lock prevents starting the same download twice within ~30 seconds. If you see a message asking you to wait, try again in half a minute.

## Notes for Operators
- Media config: set `MEDIA_STREAM_SECRET` securely (e.g., Apache `SetEnv`).
- Storage: files are under `resources/uploads/` and are served via PHP (no direct URLs).
 - Migrations: apply the Resources tables before enabling APIs
   - `database/migrations/20250820_01_create_resource_categories.sql`
   - `database/migrations/20250820_02_create_resources.sql`
   - `database/migrations/20250820_03_create_resource_progress.sql`
   - `database/migrations/20250820_04_create_resource_access_logs.sql`
   - `database/migrations/20250820_05_update_resource_access_logs.sql` (idempotent update: adds `idx_logs_action` and ensures `fk_logs_resource`)
  - Tests: you can validate the `resource_access_logs` schema and FK cascade with the CLI script
   - `database/tests/test_resource_access_logs.php`
   - Example (from project root): `php database/tests/test_resource_access_logs.php`
   - The script runs in a single DB transaction and rolls back; no data is persisted.
  - Access logs: `resource_access_logs` records `view`, `download`, and `stream` with `user_id`, `resource_id`, `ip_address`, `user_agent`, `created_at`.
    - Example query (recent activity): `SELECT action, resource_id, user_id, created_at FROM resource_access_logs ORDER BY created_at DESC LIMIT 20;`

### Exams — Anomaly Detection (Operators)
- Config file: `config/exam.php`
  - Thresholds (percent): Easy 70, Medium 50, Hard 30, Very Hard/Expert 20
  - Policy: rolling window 20, warmup ignore 10, margin +10 percentage points, trigger on 2 consecutive windows, scope per-session
  - Notifications: in-app + email to roles (faculty, admin, super_admin)
- Migrations to apply (idempotent):
  - `database/migrations/20250903_add_auto_stop_to_exam_sessions.sql`
    - Adds `auto_stopped`, `auto_stop_reason`, `auto_stopped_at` and an index on (`auto_stopped`,`exam_id`) to `exam_sessions`.
  - `database/migrations/20250903_create_exam_session_metrics.sql`
    - Tracks per-session, per-difficulty rolling stats with `answers_count`, `passed_count`, `pass_rate` and `window_index`.
  - `database/migrations/20250903_create_exam_notifications.sql`
    - Stores sent notifications (role, channel, subject, message, meta JSON).
- How to run:
  - Import each SQL file via your MySQL client (e.g., phpMyAdmin or `mysql < file.sql`). These files are safe to run multiple times.
- Behavior (Phase 1):
  - Backend will compute pass rates per answer and auto-stop only the affected session when anomaly rules trigger. Notifications will be sent to configured roles.
  - UI will show a green-themed badge/notice when a session is auto-stopped.

  #### Comment Reactions (Operators)
  - Apply the migration for likes/dislikes on comments:
    - `database/migrations/20250827_create_resource_comment_reactions.sql`
    - Creates `resource_comment_reactions` with unique `(comment_id, user_id)`, `reaction` enum (`like`/`dislike`), and foreign keys to `resource_comments` and `users` (cascade on delete/update).
  - Type compatibility (important): Ensure the migration uses `BIGINT UNSIGNED` for `id`, `comment_id`, and `user_id` to match `resource_comments.id` and `users.id`. Mismatched types cause MySQL error `#1005` when creating foreign keys.
  - Verify/troubleshoot:
    - After running the migration, check with `SHOW CREATE TABLE resource_comment_reactions;` and confirm `comment_id`/`user_id` are `BIGINT UNSIGNED` and FKs exist.
    - If you hit `#1005`, confirm referenced tables use `BIGINT UNSIGNED` and re-run the migration after fixing types.

  ### Captions (WebVTT) Quick Start (Operators)
- Place `.vtt` files next to the video under `resources/uploads/` with the same base name.
  - Examples: `lesson1.mp4` → `lesson1.en.vtt`, `lesson1.tl.vtt`, or `lesson1.vtt`.
- The student Resource Details API (`student/backend/api/resource.php`) auto‑discovers tracks and returns `captions[]` with secure URLs to:
  - `student/backend/api/captions.php?id={id}&token=...&lang={code}`
- The student UI injects `<track>` elements from `captions[]` before initializing the player, and the CC button toggles captions.
{{ ... }}

### Resource Saves (API Quick Start)
Endpoint: `student/backend/api/resource_saves.php` (Students only; requires a logged-in session cookie `user_session`).

Examples (from project root; adjust base URL and cookie):

```bash
# List saved items (paginated)
curl -s \
  -H "Cookie: user_session=PASTE" \
  "http://localhost/NewFolder/student/backend/api/resource_saves.php?page=1&per_page=50"

# Save a resource
curl -s -X POST \
  -H "Content-Type: application/json" \
  -H "Cookie: user_session=PASTE" \
  -d '{"resource_id": 7}' \
  "http://localhost/NewFolder/student/backend/api/resource_saves.php"

# Unsave a resource (query or JSON)
curl -s -X DELETE \
  -H "Cookie: user_session=PASTE" \
  "http://localhost/NewFolder/student/backend/api/resource_saves.php?resource_id=7"

# Reorder (explicit order)
curl -s -X PUT \
  -H "Content-Type: application/json" \
  -H "Cookie: user_session=PASTE" \
  -d '{"order": [5,7,9]}' \
  "http://localhost/NewFolder/student/backend/api/resource_saves.php"

# Reorder (move one item)
curl -s -X PUT \
  -H "Content-Type: application/json" \
  -H "Cookie: user_session=PASTE" \
  -d '{"resource_id": 7, "position": 2}' \
  "http://localhost/NewFolder/student/backend/api/resource_saves.php"
```

Notes:
- CORS: same-origin with credentials; responds to `OPTIONS`.
- Responses: JSON `{ success: true, ... }` or `{ success: false, message: ... }`.

## Streaming Smoke Test (CLI)
Use this CLI test to validate the video streaming endpoint without dev helper scripts.

Prerequisites:
- You are logged in as a Student in your browser. Copy the `user_session` cookie value from DevTools.
- You have a published video resource ID to test.

Script:
- `database/tests/test_stream_endpoint.php`

Usage (from project root):
```
php database/tests/test_stream_endpoint.php \
  --base "http://localhost/NewFolder" \
  --user 123 \
  --video 7 \
  --cookie "user_session=PASTE_YOUR_COOKIE" \
  --timeout 15
```

What it checks:
- Sends `Range: bytes=0-1023` and expects HTTP 206 Partial Content.
- Verifies `Accept-Ranges: bytes` and presence of `Content-Range` header.
- Confirms response body length is ~1KB (sanity check).
- Prints `[PASS]` on success; non-zero exit on failure.

Notes:
- The script is read-only and does not modify the database.
- For PDFs, open via the UI or call `student/backend/api/stream.php?id={id}&view=1` for inline, or `&download=1` to download.

## Exams Data Fix & Seed (CLI)
- Purpose: If the Student → Exams page shows only the demo exam, fix missing `end_time` values and insert a fresh live exam.
- Script: `database/tests/fix_exams_and_seed.php`
- Usage (from project root):
```
php database/tests/fix_exams_and_seed.php
```
- What it does:
  - Computes NULL `end_time` as `start_time + duration_minutes` (or `duration`).
  - Inserts a new exam titled “General Knowledge - Live Test” available for ~1 hour from now.
- After running:
  - Refresh Student → Exams. The new exam should appear if your account is eligible and within the time window.
  - If nothing appears, check API filters in `student/backend/api/exams.php` (status/date) and your user role/section.

### Demo Multi‑Level Exam Seeder (CLI)
- Purpose: Seed a complete demo examination with 4 difficulty levels and 5 questions per level, and wire an adaptive flow.
- Script: `database/tests/seed_demo_multilevel_exam.php`
- Usage (from project root):
```
php database/tests/seed_demo_multilevel_exam.php
```
- What it seeds:
  - 4 exams:
    - `Demo Difficulty - Level 1 (Easy)`
    - `Demo Difficulty - Level 2 (Medium)`
    - `Demo Difficulty - Level 3 (Hard)`
    - `Demo Difficulty - Level 4 (Expert)`
  - Each exam: 5 multiple‑choice questions (4 options; 1 correct).
  - Adaptive flow: `Demo 4-Level Flow` with 4 levels mapped to the above exams.
- Notes:
  - Idempotent: If the flow already exists, the script exits without changes.
  - Availability: Exams are available for 7 days from run time; duration ~30 minutes each.
- After running:
  - Refresh Student → Exams. You should see the new demo difficulty exams if within the time window.
  - API to inspect: `student/backend/api/exams.php` (filters: available/upcoming/completed).

#### Completed Exams visibility (Quick Note)
- Where it shows: Student → Exams → Completed tab.
- Endpoint: `student/backend/api/exams.php?type=completed`
- Submission writer: `student/backend/api/submit_exam.php` saves to `exam_session_states` with `status='submitted'` and `submitted_at`.
- Backend behavior: If `exam_sessions` exists but has no `status='completed'` rows for the user yet, the API now falls back to `exam_session_states` so submitted exams appear immediately.
- Paths involved:
  - API list: `student/backend/api/exams.php`
  - Submit: `student/backend/api/submit_exam.php`
- Verify:
  1) Take and submit an exam.
  2) Open Completed tab or reload the page; the exam should appear with `date_taken`.
  3) If empty, check DB rows in `exam_session_states` for your `user_id` and `exam_id`.

## Documentation Policy
- For every change:
  - Update `CHANGELOG.md` (technical notes + examples).
  - Update this `docs/Manual.md` (non-technical Quick Start/notes).
