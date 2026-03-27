# System Architecture - 4-Role Integration

**Date**: October 12, 2025  
**Part**: 1 of 6 - System Architecture

---

## 🏗️ **Complete System Architecture**

### **High-Level Overview**

```
┌──────────────────────────────────────────────────────────────────────┐
│                         CLIENT LAYER (Browser)                        │
├───────────────┬───────────────┬───────────────┬──────────────────────┤
│   Student     │    Faculty    │     Admin     │    Super Admin       │
│   Interface   │   Interface   │   Interface   │    Interface         │
│               │               │               │                      │
│ • Dashboard   │ • Dashboard   │ • Dashboard   │ • System Overview    │
│ • Exams       │ • My Courses  │ • Users       │ • Admin Management   │
│ • Results     │ • Students    │ • Reports     │ • Audit Logs         │
│ • Progress    │ • Exams       │ • Settings    │ • Backup/Restore     │
│ • Resources   │ • Analytics   │ • Violations  │ • Security           │
└───────────────┴───────────────┴───────────────┴──────────────────────┘
                                  ↓
┌──────────────────────────────────────────────────────────────────────┐
│                    AUTHENTICATION & SESSION LAYER                     │
├──────────────────────────────────────────────────────────────────────┤
│  /auth/auth_middleware.php                                           │
│  • Session Management (user_session / admin_session)                 │
│  • Role-Based Access Control (RBAC)                                  │
│  • Permission Checking                                               │
│  • Session Timeout Enforcement                                       │
│  • Active Session Tracking                                           │
└──────────────────────────────────────────────────────────────────────┘
                                  ↓
┌──────────────────────────────────────────────────────────────────────┐
│                        ROUTING & API GATEWAY                          │
├──────────────────────────────────────────────────────────────────────┤
│  /shared/api/v1/gateway.php                                          │
│  • Request Routing                                                   │
│  • Rate Limiting (per role)                                          │
│  • Request Validation                                                │
│  • Response Formatting                                               │
│  • Error Handling                                                    │
│  • CORS Management                                                   │
│  • API Versioning                                                    │
└──────────────────────────────────────────────────────────────────────┘
                                  ↓
┌──────────────────────────────────────────────────────────────────────┐
│                       BUSINESS LOGIC LAYER                            │
├──────────────────────────────────────────────────────────────────────┤
│                                                                       │
│  ┌─────────────────┐  ┌─────────────────┐  ┌─────────────────┐    │
│  │ Student Services│  │ Faculty Services│  │  Admin Services │    │
│  ├─────────────────┤  ├─────────────────┤  ├─────────────────┤    │
│  │ • ExamService   │  │ • CourseService │  │ • UserService   │    │
│  │ • ProgressSvc   │  │ • GradingService│  │ • ReportService │    │
│  │ • ResourceSvc   │  │ • EnrollmentSvc │  │ • SettingsSvc   │    │
│  │ • PracticeSvc   │  │ • AnalyticsSvc  │  │ • ViolationSvc  │    │
│  └─────────────────┘  └─────────────────┘  └─────────────────┘    │
│                                                                       │
│  ┌──────────────────────────────────────────────────────────────┐  │
│  │              Shared System Services                           │  │
│  ├──────────────────────────────────────────────────────────────┤  │
│  │ • NotificationService  • AuditService    • CacheService      │  │
│  │ • FileStorageService   • EmailService    • SearchService     │  │
│  │ • AttendanceService    • GradeComputer   • StatisticsService │  │
│  └──────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────────┘
                                  ↓
┌──────────────────────────────────────────────────────────────────────┐
│                        DATA ACCESS LAYER                              │
├──────────────────────────────────────────────────────────────────────┤
│  /shared/lib/Database.php                                            │
│  • PDO Connection Management                                         │
│  • Query Builder                                                     │
│  • Transaction Management                                            │
│  • Connection Pooling                                                │
│  • Prepared Statements                                               │
└──────────────────────────────────────────────────────────────────────┘
                                  ↓
┌──────────────────────────────────────────────────────────────────────┐
│                         DATABASE LAYER                                │
├──────────────────────────────────────────────────────────────────────┤
│  MySQL Database: exam_system                                         │
│  • Users & Authentication                                            │
│  • Courses & Enrollments                                             │
│  • Exams & Questions                                                 │
│  • Grades & Attendance                                               │
│  • Notifications & Audit Logs                                        │
└──────────────────────────────────────────────────────────────────────┘
```

---

## 📁 **Directory Structure**

```
/NewFolder
│
├── /auth                          # Authentication & Authorization
│   ├── auth_middleware.php        # Session & permission management
│   ├── roles.php                  # Role definitions & permissions
│   └── AuthException.php          # Custom auth exceptions
│
├── /config                        # Global Configuration
│   ├── database.php               # Database connection (exam_system)
│   ├── constants.php              # System constants
│   └── settings.php               # System settings
│
├── /shared                        # Shared Components (NEW)
│   ├── /api/v1                    # Unified API Layer
│   │   ├── gateway.php            # API gateway & router
│   │   ├── auth.php               # Authentication endpoints
│   │   ├── users.php              # User management
│   │   ├── stats.php              # Statistics
│   │   ├── notifications.php     # Notifications
│   │   └── audit.php              # Audit logs
│   │
│   ├── /services                  # Business Logic Services
│   │   ├── UserService.php
│   │   ├── ExamService.php
│   │   ├── CourseService.php
│   │   ├── GradingService.php
│   │   ├── AttendanceService.php
│   │   ├── NotificationService.php
│   │   ├── AuditService.php
│   │   ├── CacheService.php
│   │   └── FileStorageService.php
│   │
│   ├── /lib                       # Shared Libraries
│   │   ├── Database.php           # Database abstraction
│   │   ├── QueryBuilder.php       # SQL query builder
│   │   ├── Validator.php          # Input validation
│   │   ├── Response.php           # API response formatter
│   │   └── Helpers.php            # Utility functions
│   │
│   ├── /components                # Reusable UI Components
│   │   ├── Navbar.php             # Unified navbar
│   │   ├── Sidebar.php            # Role-based sidebar
│   │   ├── UserTable.php          # User listing table
│   │   ├── StatsCard.php          # Statistics card
│   │   ├── Modal.php              # Modal dialogs
│   │   └── Pagination.php         # Pagination component
│   │
│   └── /assets                    # Shared Assets
│       ├── /css
│       │   ├── unified-theme.css  # Common theme
│       │   ├── dark-mode.css      # Dark mode styles
│       │   └── responsive.css     # Mobile responsive
│       └── /js
│           ├── api-client.js      # API client library
│           ├── notifications.js   # Notification handler
│           ├── validation.js      # Form validation
│           └── utils.js           # Utility functions
│
├── /student                       # Student Portal
│   ├── /frontend
│   │   ├── /views                 # Student pages
│   │   │   ├── dashboard.php
│   │   │   ├── exams.php
│   │   │   ├── results.php
│   │   │   ├── my_progress.php
│   │   │   ├── resources.php
│   │   │   └── profile.php
│   │   ├── /components            # Student-specific components
│   │   ├── /css                   # Student styles
│   │   └── /js                    # Student scripts
│   │
│   └── /backend
│       └── /api                   # Student APIs
│           ├── exams.php
│           ├── exam_results.php
│           ├── student_stats.php
│           ├── practice_sets.php
│           └── resources.php
│
├── /faculty                       # Faculty Portal
│   ├── /frontend
│   │   ├── /views                 # Faculty pages
│   │   │   ├── dashboard.php
│   │   │   ├── my_courses.php
│   │   │   ├── students_management.php
│   │   │   ├── exams.php
│   │   │   ├── analytics.php
│   │   │   └── violations.php
│   │   ├── /components            # Faculty-specific components
│   │   ├── /css                   # Faculty styles
│   │   └── /js                    # Faculty scripts
│   │
│   └── /backend
│       └── /api                   # Faculty APIs
│           ├── my_courses.php
│           ├── enrollment_approvals.php
│           ├── exams.php
│           ├── grading.php
│           └── analytics.php
│
├── /admin                         # Unified Admin Portal
│   ├── /frontend
│   │   ├── /views                 # Admin pages (role-based)
│   │   │   ├── dashboard.php      # Role-based dashboard
│   │   │   ├── user_management.php # Role-based user mgmt
│   │   │   ├── system_settings.php # Role-based settings
│   │   │   ├── reports.php
│   │   │   ├── violations.php
│   │   │   ├── audit_logs.php     # Super admin only
│   │   │   ├── backup_restore.php # Super admin only
│   │   │   └── security.php       # Super admin only
│   │   ├── /components            # Admin components
│   │   ├── /css                   # Admin styles
│   │   └── /js                    # Admin scripts
│   │
│   └── /backend
│       └── /api                   # Admin APIs (proxy to /shared)
│           ├── dashboard_stats.php
│           ├── users.php          # → /shared/api/v1/users.php
│           ├── settings.php       # → /shared/api/v1/settings.php
│           └── audit.php          # → /shared/api/v1/audit.php
│
├── /super_admin                   # DEPRECATED (Redirects to /admin)
│   └── index.php                  # Redirect to /admin?role=super_admin
│
├── /database                      # Database Management
│   ├── exam_system (39).sql       # Current schema
│   ├── /migrations                # Migration scripts
│   │   ├── 01_base_schema.sql
│   │   ├── 02_enrollment_system.sql
│   │   ├── 03_attendance_grading.sql
│   │   └── 04_unified_admin.sql
│   └── /seeders                   # Test data
│       ├── seed_users.php
│       ├── seed_courses.php
│       └── seed_exams.php
│
└── /docs                          # Documentation
    ├── /integration               # Integration plans
    │   ├── 00_MASTER_INTEGRATION_PLAN.md
    │   ├── 01_SYSTEM_ARCHITECTURE.md (this file)
    │   ├── 02_DATABASE_SCHEMA.md
    │   ├── 03_API_SPECIFICATIONS.md
    │   ├── 04_WORKFLOWS.md
    │   ├── 05_UI_INTEGRATION.md
    │   └── 06_IMPLEMENTATION_ROADMAP.md
    ├── CHANGELOG.md
    └── Manual.md
```

---

## 🔄 **Request Flow Examples**

### **Example 1: Student Views Dashboard**

```
1. Browser → GET /student/frontend/views/dashboard.php
2. dashboard.php includes → /auth/auth_middleware.php
3. Middleware checks → $_SESSION['user_id'] exists?
4. Middleware checks → $_SESSION['role'] === 'student'?
5. Middleware updates → $_SESSION['last_activity']
6. dashboard.php loads → /shared/components/Navbar.php
7. dashboard.php calls → /student/backend/api/student_stats.php?view=dashboard
8. API checks → Session valid?
9. API calls → /shared/services/StatisticsService.php
10. Service checks → Cache (5-minute TTL)
11. Service queries → Database (if cache miss)
12. Service returns → Statistics data
13. API formats → JSON response
14. Frontend renders → Dashboard with charts
```

### **Example 2: Faculty Creates Exam**

```
1. Browser → GET /faculty/frontend/views/exams.php
2. exams.php includes → /auth/auth_middleware.php
3. Middleware checks → $_SESSION['role'] === 'faculty'
4. Faculty clicks → "Create New Exam" button
5. Frontend shows → Exam creation modal
6. Faculty fills → Exam details (title, date, duration, etc.)
7. Faculty clicks → "Save Exam"
8. Frontend validates → Form data
9. Frontend calls → POST /faculty/backend/api/exams.php
10. API validates → Request data
11. API checks → Faculty has permission to create exams
12. API calls → /shared/services/ExamService.php->create()
13. Service begins → Database transaction
14. Service inserts → exams table
15. Service inserts → exam_questions table (if questions provided)
16. Service commits → Transaction
17. Service logs → /shared/services/AuditService.php
18. Service creates → Notification for enrolled students
19. API returns → Success response with exam ID
20. Frontend shows → Success message
21. Frontend refreshes → Exam list
```

### **Example 3: Admin Views Audit Logs**

```
1. Browser → GET /admin/frontend/views/audit_logs.php
2. audit_logs.php includes → /auth/auth_middleware.php
3. Middleware checks → $_SESSION['role'] === 'super_admin'
4. If not super_admin → Redirect to dashboard (403)
5. audit_logs.php loads → /shared/components/Sidebar.php (super admin menu)
6. Frontend calls → GET /shared/api/v1/audit.php?page=1&limit=50
7. API checks → Role is super_admin
8. API calls → /shared/services/AuditService.php->getLogs()
9. Service queries → audit_logs table with pagination
10. Service joins → users table for actor names
11. Service formats → Log entries
12. API returns → Paginated audit logs
13. Frontend renders → Audit log table with filters
```

---

## 🔐 **Authentication Flow**

### **Login Process**

```
1. User visits → /login.php
2. User enters → Username & password
3. Form submits → POST /auth/handle_login.php
4. Script validates → Input format
5. Script queries → users table
6. Script verifies → Password hash (password_verify)
7. Script checks → User status (active/suspended)
8. Script checks → is_locked flag
9. If 2FA enabled → Redirect to /auth/verify_2fa.php
10. Script creates → Session
11. Script sets → $_SESSION['user_id'], $_SESSION['role']
12. Script logs → audit_logs (login event)
13. Script updates → users.last_login
14. Script inserts → active_sessions table
15. Script redirects → Role-specific portal
    • student → /student/
    • faculty → /faculty/
    • admin → /admin/
    • super_admin → /admin/?view=system
```

### **Session Management**

```php
// In /auth/auth_middleware.php

// 1. Check session exists
if (!isset($_SESSION['user_id'])) {
    redirect_to_login();
}

// 2. Check session timeout
$timeout = get_role_timeout($_SESSION['role']); // 30 minutes default
if (time() - $_SESSION['last_activity'] > $timeout * 60) {
    destroy_session();
    redirect_to_login('Session expired');
}

// 3. Update last activity
$_SESSION['last_activity'] = time();

// 4. Update active_sessions table
update_active_session($_SESSION['user_id'], session_id());

// 5. Check role-based access
if (!has_permission($_SESSION['role'], $required_permission)) {
    http_response_code(403);
    die('Access denied');
}
```

---

## 📊 **Data Flow Patterns**

### **Pattern 1: Read-Only Query**
```
Frontend → API → Service → Database → Service → API → Frontend
         (validate)  (cache)  (query)   (format) (JSON)  (render)
```

### **Pattern 2: Create/Update Operation**
```
Frontend → API → Service → Database → Service → Audit → Notification → API → Frontend
         (validate) (transaction) (commit)  (log)   (notify)    (JSON)  (update UI)
```

### **Pattern 3: Complex Workflow**
```
Frontend → API → Service A → Database
                    ↓
                Service B (dependent)
                    ↓
                Service C (notification)
                    ↓
                Cache Invalidation
                    ↓
                API → Frontend
```

---

## 🔄 **Service Communication**

### **Service Layer Architecture**

```php
// Example: GradingService depends on multiple services

class GradingService {
    private $db;
    private $examService;
    private $attendanceService;
    private $notificationService;
    private $auditService;
    
    public function computeCourseGrade($studentId, $courseId) {
        // 1. Get exam weights from CourseService
        $weights = $this->courseService->getExamWeights($courseId);
        
        // 2. Get exam scores from ExamService
        $scores = $this->examService->getStudentScores($studentId, $courseId);
        
        // 3. Calculate weighted average
        $finalGrade = $this->calculateWeightedGrade($scores, $weights);
        
        // 4. Save to database
        $this->db->saveComputedGrade($studentId, $courseId, $finalGrade);
        
        // 5. Log action
        $this->auditService->log('grade_computed', 'computed_course_grades', $studentId);
        
        // 6. Notify student
        $this->notificationService->send($studentId, 'grade_updated', [
            'course' => $courseId,
            'grade' => $finalGrade
        ]);
        
        return $finalGrade;
    }
}
```

---

## 🗄️ **Caching Strategy**

### **Multi-Layer Cache**

```
┌─────────────────────────────────────────────────────────────┐
│                    Layer 1: Browser Cache                    │
│  • Static assets (CSS, JS, images)                          │
│  • Cache-Control headers (1 hour)                           │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│                  Layer 2: Application Cache                  │
│  • In-memory cache (APCu/Redis if available)                │
│  • Session data                                             │
│  • Frequently accessed data (5-minute TTL)                  │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│                    Layer 3: File Cache                       │
│  • Statistics cache (5-minute TTL)                          │
│  • Computed grades cache (until invalidated)                │
│  • System settings cache (1 hour TTL)                       │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│                   Layer 4: Database Cache                    │
│  • MySQL query cache                                        │
│  • InnoDB buffer pool                                       │
└─────────────────────────────────────────────────────────────┘
```

### **Cache Invalidation Rules**

| Event | Invalidate |
|-------|-----------|
| Exam submitted | Student stats, course grades, faculty analytics |
| User created/updated | User list cache, statistics |
| Enrollment approved | Student courses, faculty rosters |
| Grade computed | Student progress, course grades |
| System setting changed | Settings cache |
| Violation reported | Violation stats, student record |

---

## 🔒 **Security Architecture**

### **Defense Layers**

```
┌─────────────────────────────────────────────────────────────┐
│                   Layer 1: Network Security                  │
│  • HTTPS/TLS encryption                                     │
│  • Firewall rules                                           │
│  • DDoS protection                                          │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│                Layer 2: Application Security                 │
│  • Input validation & sanitization                          │
│  • SQL injection prevention (prepared statements)           │
│  • XSS protection (htmlspecialchars)                        │
│  • CSRF tokens                                              │
│  • Rate limiting                                            │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│               Layer 3: Authentication Security               │
│  • Password hashing (bcrypt)                                │
│  • Session management                                       │
│  • 2FA support                                              │
│  • Account lockout (failed attempts)                        │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│               Layer 4: Authorization Security                │
│  • Role-based access control (RBAC)                         │
│  • Permission checking                                      │
│  • Resource ownership validation                            │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│                  Layer 5: Data Security                      │
│  • Sensitive data encryption                                │
│  • Audit logging                                            │
│  • Backup & recovery                                        │
└─────────────────────────────────────────────────────────────┘
```

---

## 📱 **Responsive Design Architecture**

### **Breakpoints**

```css
/* Mobile First Approach */
/* Extra Small (default) - Mobile phones */
/* 0px - 575px */

/* Small - Tablets (portrait) */
@media (min-width: 576px) { }

/* Medium - Tablets (landscape) */
@media (min-width: 768px) { }

/* Large - Desktops */
@media (min-width: 992px) { }

/* Extra Large - Large desktops */
@media (min-width: 1200px) { }

/* XXL - Ultra-wide screens */
@media (min-width: 1400px) { }
```

### **Mobile-Specific Features**

- Touch-optimized buttons (min 44x44px)
- Swipe gestures for navigation
- Collapsible sidebars
- Bottom navigation for mobile
- Reduced data transfer (lazy loading)
- Offline capability (service workers)

---

## 🎨 **Theme System**

### **Color Palette**

```css
:root {
    /* Student Portal - Green Theme */
    --student-primary: #16a34a;
    --student-secondary: #0ea5e9;
    
    /* Faculty Portal - Blue Theme */
    --faculty-primary: #2563eb;
    --faculty-secondary: #7c3aed;
    
    /* Admin Portal - Purple Theme */
    --admin-primary: #7c3aed;
    --admin-secondary: #db2777;
    
    /* Super Admin Portal - Red Theme */
    --super-admin-primary: #dc2626;
    --super-admin-secondary: #ea580c;
    
    /* Common Colors */
    --success: #10b981;
    --warning: #f59e0b;
    --danger: #ef4444;
    --info: #3b82f6;
}
```

### **Dark Mode Support**

```css
[data-theme="dark"] {
    --bg-primary: #1a1a1a;
    --bg-secondary: #2d2d2d;
    --text-primary: #ffffff;
    --text-secondary: #a0a0a0;
}
```

---

**Last Updated**: October 12, 2025  
**Document Version**: 1.0  
**Next**: [02_DATABASE_SCHEMA.md](./02_DATABASE_SCHEMA.md)
