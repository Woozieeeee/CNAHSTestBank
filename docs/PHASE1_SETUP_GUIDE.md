# Phase 1 Setup Guide - Student Enrollment System

## Overview
Phase 1 implements a complete student enrollment request workflow where students can request to join courses and faculty approve/reject these requests.

---

## 🚀 Quick Start

### Step 1: Run Database Migrations
Execute the all-in-one migration script in phpMyAdmin:

```sql
-- Open phpMyAdmin
-- Select 'exam_system' database
-- Click SQL tab
-- Copy and paste contents of: database/migrations/run_all_migrations.sql
-- Click Go
```

**What this creates:**
- ✅ `exam_enrollments` - Links students to exams
- ✅ `exam_attempts` - Tracks student exam attempts
- ✅ `exam_answers` - Stores student answers
- ✅ `student_courses` - Student course enrollments
- ✅ `enrollment_requests` - Student enrollment requests
- ✅ `faculty_courses` - Faculty course assignments

### Step 2: Verify Installation
Check that tables were created:
```sql
SHOW TABLES LIKE '%enroll%';
SHOW TABLES LIKE '%student_courses%';
SHOW TABLES LIKE '%faculty_courses%';
```

### Step 3: Test the System
1. **Student Side:**
   - Login as student (ID: 36)
   - Go to Dashboard
   - Click "Request Enrollment" button
   - Select course and section
   - Submit request

2. **Faculty Side:**
   - Login as faculty (ID: 5)
   - Check notifications for new enrollment request
   - Approve or reject via API (UI coming in Phase 2)

---

## 📁 Files Created

### Backend APIs
```
student/backend/api/
├── enrollment_requests.php      # Student request management
└── available_courses.php         # List courses for enrollment

faculty/backend/api/
└── enrollment_approvals.php      # Faculty approval workflow
```

### Frontend Components
```
student/frontend/
├── js/enrollment_request.js                    # Request logic
├── components/enrollment-request-modal.php     # Modal UI
└── views/dashboard.php                         # Updated with enrollment section
```

### Database Migrations
```
database/migrations/
├── 02_enrollment_system_clean.sql      # Core enrollment tables
├── 03_enrollment_requests_table.sql    # Request tracking
├── 04_faculty_courses_table.sql        # Faculty assignments
└── run_all_migrations.sql              # All-in-one runner ⭐
```

---

## 🔄 Workflow

### Student Request Flow
1. Student clicks "Request Enrollment" on dashboard
2. Modal opens showing available courses
3. Student selects course, section, faculty
4. Student adds optional notes
5. Request submitted → status: `pending`
6. Notification sent to faculty

### Faculty Approval Flow
1. Faculty receives notification
2. Faculty reviews request details
3. Faculty approves or rejects:
   - **Approve**: Student added to `student_courses`, notification sent
   - **Reject**: Rejection reason required, notification sent
4. Request status updated

### Student Profile Update
- On approval, `student_courses` table populated
- Student profile shows enrolled courses with teacher info
- Student can see course/section/teacher on profile page

---

## 🎯 API Endpoints

### Student APIs

#### GET `/student/backend/api/enrollment_requests.php`
List student's enrollment requests
```json
{
  "success": true,
  "requests": [
    {
      "id": 1,
      "course_name": "Science",
      "section": "Section A",
      "faculty_name": "John Doe",
      "status": "pending",
      "requested_at": "2025-10-06 07:00"
    }
  ]
}
```

#### POST `/student/backend/api/enrollment_requests.php`
Submit enrollment request
```json
{
  "course_name": "Science",
  "section": "Section A",
  "faculty_id": 5,
  "notes": "I want to improve my science skills"
}
```

#### DELETE `/student/backend/api/enrollment_requests.php?id=1`
Cancel pending request

#### GET `/student/backend/api/available_courses.php`
List available courses
```json
{
  "success": true,
  "courses": [
    {
      "course_name": "Science",
      "faculty_id": 5,
      "faculty_name": "John Doe",
      "exam_count": 11
    }
  ],
  "sections": ["Section A", "Section B", "Section C"]
}
```

### Faculty APIs

#### GET `/faculty/backend/api/enrollment_approvals.php`
List enrollment requests for faculty
```json
{
  "success": true,
  "requests": [...],
  "counts": {
    "pending_count": 5,
    "approved_count": 10,
    "rejected_count": 2
  }
}
```

#### POST `/faculty/backend/api/enrollment_approvals.php`
Approve or reject request
```json
{
  "request_id": 1,
  "action": "approve"  // or "reject"
  // "rejection_reason": "Required if rejecting"
}
```

---

## 🔧 Troubleshooting

### Error: Table doesn't exist
**Solution:** Run `database/migrations/run_all_migrations.sql`

### Error: Chart.js canvas already in use
**Fixed:** Error handling added to enrollment_request.js

### Error: 404 - enrollment API not found
**Fixed:** Correct filename used in all references

### No courses showing in dropdown
**Check:** 
1. Faculty has created exams with course names
2. Run faculty_courses seeder:
```sql
INSERT IGNORE INTO faculty_courses (faculty_id, course_name, status)
SELECT DISTINCT created_by_id, course, 'active'
FROM exams WHERE course IS NOT NULL;
```

---

## 📊 Database Schema

### enrollment_requests
```sql
id, student_id, course_name, section, faculty_id, 
status (pending/approved/rejected/cancelled),
notes, rejection_reason, requested_at, processed_at, processed_by
```

### student_courses
```sql
id, student_id, course_name, section, faculty_id,
enrolled_at, status (active/completed/dropped)
```

### faculty_courses
```sql
id, faculty_id, course_name, course_code, description,
semester, academic_year, status (active/inactive/archived)
```

---

## ✅ Testing Checklist

- [ ] Run migration successfully
- [ ] Student can see "Request Enrollment" button
- [ ] Modal opens with course list
- [ ] Can submit enrollment request
- [ ] Request appears in dashboard with "pending" status
- [ ] Can cancel pending request
- [ ] Faculty receives notification
- [ ] Faculty can approve request
- [ ] Student receives approval notification
- [ ] Student appears in `student_courses` table
- [ ] Student profile shows enrolled course (Phase 2)

---

## 🔜 Next Steps (Phase 2)

1. **Faculty Approval UI** - Add approval interface to faculty portal
2. **Student Profile Update** - Show enrolled courses on profile page
3. **Exam Filtering** - Filter exams by student enrollments
4. **Resources Integration** - Link resources to enrolled courses
5. **Progress Tracking** - Track student progress per course

---

## 📝 Notes

- All timestamps use Asia/Manila timezone
- Notifications automatically created on request/approval/rejection
- Duplicate requests prevented by unique constraints
- Faculty can only approve requests assigned to them
- Students can only cancel pending requests

---

**Phase 1 Status: ✅ Complete**
**Ready for:** Phase 2 - Faculty UI & Student Profile Integration
