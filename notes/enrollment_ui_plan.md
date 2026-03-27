# Enrollment UI Integration Plan

## Current Tools

- Faculty tester: `tests/test_faculty_student_mapping.php`
- Faculty resources UI: `faculty/frontend/views/resources.php`
- Student progress page: `faculty/frontend/views/dashboard.php`

## Proposed Placement

1. Rename **"Student Progress"** module to **"Student Management"**.
2. Under Student Management:
   - Add **Course Enrollment** section (lists students, assigned courses, status, faculty).
   - Provide **Enroll Student** modal/dialog for admins/faculty.
   - Integrate with `student_courses` table.
3. Provide quick action buttons:
   - Enroll student with faculty
   - Edit enrollment (course name, status, faculty)
   - Drop enrollment (status change)
4. Link to the tester for verification (developer-only link).

## Tester Simulation Add-ons

- Added simulated uploader in `tests/test_faculty_student_mapping.php` that creates placeholder entries in `faculty_resources` without storing files.
- Used default fake paths and MIME types (PDF/video) for easy cleanup.
- Recommend flagging simulated records via a dedicated column in future (e.g., `is_simulated`) before production use.
- Next step: add UI notice in admin panels when simulated items exist to avoid confusion.
