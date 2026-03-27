# Phase 4: Section-Scoped Resource & Exam Visibility - Audit Report

**Date:** 2025-11-13  
**Status:** Audit Complete - Ready for Implementation

---

## Executive Summary

This audit identifies all resource and exam flows requiring section-based scoping to ensure:
1. **Faculty** can only upload/manage resources and exams for their assigned sections
2. **Students** can only view/access resources and exams from their enrolled sections
3. No global visibility - all content is section-scoped

---

## Database Schema Analysis

### Current Tables

#### `faculty_resources` Table
```sql
CREATE TABLE `faculty_resources` (
  `id` int(11) NOT NULL,
  `faculty_id` bigint(20) UNSIGNED NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('pdf','video') NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_size` bigint(20) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `duration` int(11) DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `downloads` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Missing:** `section_id` column - resources are currently faculty-scoped only, not section-scoped.

#### `exams` Table
```sql
CREATE TABLE `exams` (
  `id` int(11) NOT NULL,
  `course_id` bigint(20) UNSIGNED DEFAULT NULL,
  `faculty_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `course` varchar(100) DEFAULT NULL,
  `status` enum('active','scheduled','draft','archived') NOT NULL DEFAULT 'draft',
  `difficulty_level` enum('easy','medium','hard','expert') DEFAULT 'easy',
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `duration` int(11) DEFAULT NULL,
  ...
  `created_by_id` bigint(20) UNSIGNED DEFAULT NULL,
  ...
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Missing:** `section_id` column - exams are currently faculty-scoped only, not section-scoped.

### Section Management Tables (Already Created)
- ✅ `sections` - Section definitions
- ✅ `section_students` - Student enrollment in sections
- ✅ `section_faculty` - Faculty assignment to sections

---

## API Endpoints Requiring Updates

### Faculty Resource APIs

#### 1. **Upload Resource** - `faculty/backend/api/resources/upload.php`
**Current Behavior:**
- Accepts: `type`, `title`, `description`, `category_id`, `file`
- Inserts into `resources` table with `faculty_id` only
- No section scoping

**Required Changes:**
- ✅ Add `section_id` parameter (required)
- ✅ Validate faculty is assigned to the specified section
- ✅ Store `section_id` in database
- ✅ Reject upload if faculty not assigned to section

#### 2. **Get Resources** - `faculty/backend/api/resources/get_resources.php`
**Current Behavior:**
- Filters by: `category`, `type`, `search`, `sort`
- Returns all resources for `faculty_id`
- No section filtering

**Required Changes:**
- ✅ Add optional `section_id` filter parameter
- ✅ Default: show resources from all faculty's assigned sections
- ✅ When `section_id` specified: filter to that section only
- ✅ Validate faculty has access to requested section
- ✅ Include `section_name` and `section_code` in response

#### 3. **Update Resource** - `faculty/backend/api/resources/update.php`
**Current Behavior:**
- Updates resource metadata
- Validates faculty ownership only

**Required Changes:**
- ✅ Allow updating `section_id` (with validation)
- ✅ Validate faculty is assigned to both old and new sections
- ✅ Audit log section changes

#### 4. **Delete Resource** - `faculty/backend/api/resources/delete.php`
**Current Behavior:**
- Validates faculty ownership
- Deletes resource and file

**Required Changes:**
- ✅ Validate faculty is assigned to resource's section
- ✅ Audit log with section information

---

### Faculty Exam APIs

#### 5. **Create Exam** - `faculty/backend/api/exams.php` (POST)
**Current Behavior:**
- Accepts: `title`, `subject`, `description`, `start_time`, `duration`, etc.
- Stores `faculty_id` and `created_by_id`
- No section scoping

**Required Changes:**
- ✅ Add `section_id` parameter (required)
- ✅ Validate faculty is assigned to the specified section
- ✅ Store `section_id` in database
- ✅ Reject creation if faculty not assigned to section

#### 6. **Get Exams** - `faculty/backend/api/exams.php` (GET)
**Current Behavior:**
- Filters by: `status`, `subject`, `search`, `sort`
- Returns exams where `created_by_id = faculty_id` OR `faculty_id = faculty_id`
- No section filtering

**Required Changes:**
- ✅ Add optional `section_id` filter parameter
- ✅ Default: show exams from all faculty's assigned sections
- ✅ When `section_id` specified: filter to that section only
- ✅ Validate faculty has access to requested section
- ✅ Include `section_name` and `section_code` in response

#### 7. **Update Exam** - `faculty/backend/api/exams.php` (PUT)
**Current Behavior:**
- Updates exam metadata
- Validates faculty ownership

**Required Changes:**
- ✅ Allow updating `section_id` (with validation)
- ✅ Validate faculty is assigned to both old and new sections
- ✅ Audit log section changes

#### 8. **Delete Exam** - `faculty/backend/api/exams.php` (DELETE)
**Current Behavior:**
- Validates faculty ownership
- Checks for existing attempts
- Deletes exam

**Required Changes:**
- ✅ Validate faculty is assigned to exam's section
- ✅ Audit log with section information

#### 9. **Get Exams List** - `faculty/backend/api/exams_list.php`
**Current Behavior:**
- Returns all exams for `faculty_id`
- No section filtering

**Required Changes:**
- ✅ Filter to only exams from faculty's assigned sections
- ✅ Include `section_name` and `section_code` in response

---

### Student Resource APIs

#### 10. **Get Resources** - `student/backend/api/resources.php`
**Current Behavior:**
- Returns all published resources
- No section filtering
- **CRITICAL:** Students can see ALL resources globally

**Required Changes:**
- ✅ Filter to only resources from student's enrolled sections
- ✅ Join `faculty_resources` → `section_students` on `section_id`
- ✅ WHERE `section_students.student_id = current_user_id`
- ✅ Include `section_name`, `section_code`, `faculty_name` in response
- ✅ Add optional `section_id` filter for multi-section students

---

### Student Exam APIs

#### 11. **Get Exams** - `student/backend/api/exams.php`
**Current Behavior:**
- Returns exams by type: `available`, `upcoming`, `missed`, `completed`
- Filters by time windows and completion status
- **CRITICAL:** Students can see ALL active exams globally

**Required Changes:**
- ✅ Filter to only exams from student's enrolled sections
- ✅ Join `exams` → `section_students` on `section_id`
- ✅ WHERE `section_students.student_id = current_user_id`
- ✅ Include `section_name`, `section_code`, `faculty_name` in response
- ✅ Maintain existing time-based filtering logic

#### 12. **Get Profile Stats** - `student/backend/api/profile_stats_new.php`
**Current Behavior:**
- Counts available exams globally
- No section filtering

**Required Changes:**
- ✅ Count only exams from student's enrolled sections
- ✅ Update query to join with `section_students`

---

## Database Migration Required

### Migration: `20251113_add_section_scoping_to_content.sql`

```sql
-- Add section_id to faculty_resources
ALTER TABLE `faculty_resources`
ADD COLUMN `section_id` INT(11) DEFAULT NULL AFTER `faculty_id`,
ADD KEY `idx_faculty_resources_section_id` (`section_id`),
ADD CONSTRAINT `fk_faculty_resources_section`
  FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`)
  ON UPDATE CASCADE ON DELETE RESTRICT;

-- Add section_id to exams
ALTER TABLE `exams`
ADD COLUMN `section_id` INT(11) DEFAULT NULL AFTER `faculty_id`,
ADD KEY `idx_exams_section_id` (`section_id`),
ADD CONSTRAINT `fk_exams_section`
  FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`)
  ON UPDATE CASCADE ON DELETE RESTRICT;

-- Optional: Seed existing resources/exams with default section
-- (Only if you want to preserve existing data)
-- UPDATE faculty_resources fr
-- JOIN section_faculty sf ON fr.faculty_id = sf.faculty_id
-- SET fr.section_id = sf.section_id
-- WHERE fr.section_id IS NULL
-- LIMIT 1; -- Only assign to first section if faculty has multiple

-- UPDATE exams e
-- JOIN section_faculty sf ON e.faculty_id = sf.faculty_id
-- SET e.section_id = sf.section_id
-- WHERE e.section_id IS NULL
-- LIMIT 1;
```

---

## Frontend UI Updates Required

### Faculty Resource Page - `faculty/frontend/views/resources.php`

**Current State:**
- Upload form has no section selector
- Resource cards show no section information
- Filters have no section option

**Required Changes:**
1. ✅ Add section dropdown to upload modal (populated from faculty's assigned sections)
2. ✅ Display section badge on each resource card
3. ✅ Add section filter dropdown in toolbar
4. ✅ Show "All Sections" option by default
5. ✅ Update JavaScript to pass `section_id` on upload
6. ✅ Update JavaScript to filter by `section_id`

### Faculty Exam Page - `faculty/frontend/views/exams.php`

**Current State:**
- Create/edit exam form has no section selector
- Exam cards show no section information
- Filters have no section option

**Required Changes:**
1. ✅ Add section dropdown to create/edit exam modal
2. ✅ Display section badge on each exam card
3. ✅ Add section filter dropdown in toolbar
4. ✅ Show "All Sections" option by default
5. ✅ Update JavaScript to pass `section_id` on create/update
6. ✅ Update JavaScript to filter by `section_id`

### Student Resource Page - `student/frontend/views/resources.php`

**Current State:**
- Shows all resources globally
- No section information displayed

**Required Changes:**
1. ✅ Display section badge on each resource card
2. ✅ Add section filter dropdown (if student enrolled in multiple sections)
3. ✅ Show faculty name who uploaded the resource
4. ✅ Update JavaScript to filter by `section_id`

### Student Exam Page - `student/frontend/views/exams.php`

**Current State:**
- Shows all exams globally
- No section information displayed

**Required Changes:**
1. ✅ Display section badge on each exam card
2. ✅ Add section filter dropdown (if student enrolled in multiple sections)
3. ✅ Show faculty name who created the exam
4. ✅ Update JavaScript to filter by `section_id`

---

## Security Considerations

### Authorization Checks

1. **Faculty Resource Upload:**
   - ✅ Verify faculty is assigned to `section_id` via `section_faculty` table
   - ✅ Reject if not assigned

2. **Faculty Resource Update/Delete:**
   - ✅ Verify faculty owns resource AND is assigned to resource's section
   - ✅ If changing section, verify faculty is assigned to new section

3. **Faculty Exam Create:**
   - ✅ Verify faculty is assigned to `section_id` via `section_faculty` table
   - ✅ Reject if not assigned

4. **Faculty Exam Update/Delete:**
   - ✅ Verify faculty owns exam AND is assigned to exam's section
   - ✅ If changing section, verify faculty is assigned to new section

5. **Student Resource Access:**
   - ✅ Verify student is enrolled in resource's section via `section_students` table
   - ✅ Return 403 if not enrolled

6. **Student Exam Access:**
   - ✅ Verify student is enrolled in exam's section via `section_students` table
   - ✅ Return 403 if not enrolled

---

## Testing Checklist

### Faculty Tests
- [ ] Faculty can only select sections they are assigned to
- [ ] Faculty can upload resource to assigned section
- [ ] Faculty cannot upload resource to unassigned section
- [ ] Faculty can view resources from all assigned sections
- [ ] Faculty can filter resources by section
- [ ] Faculty can create exam for assigned section
- [ ] Faculty cannot create exam for unassigned section
- [ ] Faculty can view exams from all assigned sections
- [ ] Faculty can filter exams by section
- [ ] Faculty can update resource section (if assigned to both)
- [ ] Faculty cannot update resource to unassigned section
- [ ] Faculty can delete own resources in assigned sections
- [ ] Faculty cannot delete resources in unassigned sections

### Student Tests
- [ ] Student can only see resources from enrolled sections
- [ ] Student cannot see resources from non-enrolled sections
- [ ] Student can filter resources by section (if enrolled in multiple)
- [ ] Student can only see exams from enrolled sections
- [ ] Student cannot see exams from non-enrolled sections
- [ ] Student can filter exams by section (if enrolled in multiple)
- [ ] Student profile stats count only section-scoped exams
- [ ] Student cannot access resource file directly if not enrolled
- [ ] Student cannot start exam if not enrolled in section

### Edge Cases
- [ ] Faculty assigned to multiple sections sees all their resources
- [ ] Student enrolled in multiple sections sees all their resources
- [ ] Resource/exam with NULL section_id is not visible (legacy data)
- [ ] Changing resource section updates visibility immediately
- [ ] Deleting section prevents access to its resources/exams
- [ ] Removing faculty from section prevents managing its content
- [ ] Removing student from section prevents accessing its content

---

## Implementation Priority

### Phase 4.1: Database & Backend (High Priority)
1. Run migration to add `section_id` columns
2. Update faculty resource upload API
3. Update faculty resource get/update/delete APIs
4. Update faculty exam create/get/update/delete APIs
5. Update student resource API
6. Update student exam API
7. Update student profile stats API

### Phase 4.2: Frontend UI (Medium Priority)
1. Update faculty resource page with section selector and filters
2. Update faculty exam page with section selector and filters
3. Update student resource page with section badges and filters
4. Update student exam page with section badges and filters

### Phase 4.3: Testing & Documentation (High Priority)
1. Execute comprehensive test plan
2. Update `CHANGELOG.md`
3. Update `Manual.md` with section-scoped content instructions
4. Create admin guide for section management

---

## Rollback Plan

If issues arise:
1. Set `section_id` columns to allow NULL
2. Temporarily disable section filtering in APIs (comment out WHERE clauses)
3. Hide section selectors in frontend
4. Investigate and fix issues
5. Re-enable section scoping

---

## Success Criteria

✅ **Phase 4 Complete When:**
1. All faculty resources are section-scoped
2. All faculty exams are section-scoped
3. Students only see content from their enrolled sections
4. Faculty only manage content for their assigned sections
5. All authorization checks pass
6. All tests pass
7. Documentation updated
8. No global visibility remains

---

**Next Step:** Proceed with Phase 4.1 - Database migration and backend API updates.
