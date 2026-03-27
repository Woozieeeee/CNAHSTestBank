## What Integration Means
- Link grading workflows to roster context so faculty can grade directly from Students Management.
- Use the same grading UI and APIs, pre-filtered by `student_id` and section/course.
- Ensure grading results immediately flow into roster metrics (average score, completion rate, at-risk).

## Current State (Code References)
- Students Management view and inline JS: `faculty/frontend/views/students_management.php:149-173`, actions column at `students_management.php:389-393`.
- Grading view/UI: `faculty/frontend/views/grading.php:134-225`, modals at `grading.php:270-321`.
- Grading logic (frontend): `faculty/frontend/js/grading.js` — loads submissions, opens grading modal, saves grades, batch actions.
- Student Progress API powering roster: `faculty/backend/api/student_progress.php:247-349` queries `exam_sessions` for `average_score`, completion rate.
- Missing grading APIs referenced by `grading.js` under `faculty/backend/api` (e.g., `get_submissions.php`, `save_grades.php`).

## Integration Design
- From Students Management, add quick actions per student to:
  - Open Grading filtered by that student (`grading.php?student_id=...&course_id=...`).
  - Show pending items count badge in the roster row (optional enhancement).
- In Grading UI, accept URL params to pre-populate filters and load submissions for the chosen student/section.
- On saving grades, persist to `exam_sessions` (and per-essay table) so `student_progress.php` reflects updated averages instantly.

## Frontend Changes
- Students Management (`students_management.php`):
  - Add a `Grade` button beside `Details` in the actions column that navigates to `grading.php?student_id=<id>&course_id=<section_id>`.
  - Optional: show a small badge with pending-graded counts per student via a lightweight API call.
- Grading JS (`grading.js`):
  - Read URL params (`student_id`, `course_id`, `exam_id`) to set initial filter state before `loadSubmissions()`.
  - Pass `student_id` to `get_submissions` when present.

## Backend APIs (to implement or align)
- `get_submissions.php` (GET): list submissions with filters: `student_id`, `exam_id`, `subject_id`, `status`, `date_range`, `page`.
- `get_submission_details.php` (GET): return submission info and essay questions, including `max_score`, `student_answer`, `sample_answer`, `existing score/feedback`.
- `save_grades.php` (POST): save per-question grades; update `exam_sessions.manual_graded_score`, recompute `exam_sessions.score`, set `status` to `graded/partially_graded`.
- `publish_grades.php` (POST): mark submissions published, set `published_at`, trigger notifications (optional).
- `get_grading_overview.php` (GET): aggregate counts by status for the faculty (pending/graded/partial/flagged).
- `get_completed_exams.php`, `get_subjects.php`: provide filter lists (can reuse `exams_list.php` / existing tables).
- `apply_batch_grades.php`, `get_common_essay_questions.php`, `flag_submissions.php`, `export_grades.php`: support batch flows already wired in `grading.js`.

## Data Model
- Use `exam_sessions` for submission-level status/score; this is already read by `student_progress.php` for averages.
- Create/confirm a per-essay grading table (e.g., `exam_essay_grades`): fields `id`, `submission_id`, `question_id`, `score`, `feedback`, `max_score`, timestamps.
- Ensure foreign-key constraints to `exam_sessions` and `exam_questions`.

## Permissions & Security
- Reuse `auth_middleware.php` for all new endpoints; require role `faculty`.
- Scope queries by faculty ownership: only submissions for sections/courses the faculty teaches.
- Validate inputs (`student_id`, `exam_id`, `question_id`); use prepared statements everywhere.

## UX Details
- Preserve Grading UX; avoid duplicating grading controls in roster — route users into existing `grading.php`.
- Optionally add a compact drawer in Students Management for last submission preview; keep as a later enhancement.

## Testing & Verification
- Unit-test APIs for list/details/save/publish, including permission checks and status transitions.
- Manual flow: open a student from roster → Grading with filters set → save grades → return to roster and verify `average_score` updated.
- Export CSV from Students Management and confirm updated averages.

## Rollout Steps
1. Implement missing grading APIs under `faculty/backend/api`.
2. Add `Grade` button in `students_management.php` actions.
3. Update `grading.js` to read URL params and pass `student_id` to `get_submissions`.
4. Verify end-to-end data flow; adjust `student_progress.php` only if averages need different aggregation.
5. Add basic tests and smoke test in the local server.

## Alternatives (If needed)
- If you prefer inline grading from roster, add a modal that calls the same `get_submission_details.php` and `save_grades.php` endpoints; this keeps a single source of truth.
