# Resource System Database Fixes

## Overview
This directory contains SQL scripts to fix the resource streaming system errors.

## Problem Summary
The student resource viewer is failing with multiple errors:
1. **Missing `resources` view/table** - Stream API expects `resources` but only `faculty_resources` exists
2. **Foreign key constraint errors** - Type mismatch between `resource_saves.resource_id` and `faculty_resources.id`
3. **Missing optional tables** - `resource_comments`, `resource_notes`, `resource_progress` causing 404 errors

## Fix Order

### 1. Create Resources View (REQUIRED)
**File:** `01_create_resources_view.sql`

**Purpose:** Creates a view that maps `faculty_resources` to the expected `resources` schema.

**Run this in phpMyAdmin:**
```sql
-- Copy and paste the contents of 01_create_resources_view.sql
```

**What it does:**
- Creates `resources` view with proper column mapping
- Maps `file_size` → `size_bytes`
- Maps `is_active` → `published`
- Adds default `allow_download = 1`
- Adds `deleted_at = NULL` for soft delete support

**Verification:**
```sql
SELECT * FROM resources LIMIT 5;
```

---

### 2. Create Resource Saves Table (REQUIRED)
**File:** `02_create_resource_saves.sql`

**Purpose:** Creates the `resource_saves` table with correct foreign key types.

**Run this in phpMyAdmin:**
```sql
-- Copy and paste the contents of 02_create_resource_saves.sql
```

**What it does:**
- Creates `resource_saves` table
- Uses `INT(11)` for `resource_id` (matches `faculty_resources.id`)
- Uses `BIGINT(20) UNSIGNED` for `user_id` (matches `users.id`)
- Adds proper foreign key constraints
- Prevents duplicate saves with unique constraint

**Verification:**
```sql
DESCRIBE resource_saves;
SHOW CREATE TABLE resource_saves;
```

---

### 3. Create Optional Tables (OPTIONAL)
**File:** `03_create_optional_tables.sql`

**Purpose:** Creates tables for comments, notes, and progress tracking.

**Run this in phpMyAdmin:**
```sql
-- Copy and paste the contents of 03_create_optional_tables.sql
```

**What it does:**
- Creates `resource_comments` - Student comments on resources
- Creates `resource_comment_reactions` - Like/love reactions
- Creates `resource_notes` - Private student notes
- Creates `resource_progress` - Track viewing progress

**Note:** These are optional. If you don't run this script, you'll need to disable the frontend calls to these endpoints.

**Verification:**
```sql
SHOW TABLES LIKE 'resource_%';
```

---

## Testing

### Step 1: Run the Tester
After applying the fixes, run the comprehensive tester:

**URL:** `http://localhost/NewFolder/debug/resource_tester.php`

This will:
- ✅ Check database connection
- ✅ Verify all required tables exist
- ✅ Test resources view structure
- ✅ Check faculty resources
- ✅ Test PDF streaming
- ✅ Test video streaming
- ✅ Verify API endpoints
- ✅ Check authentication

### Step 2: Manual Testing

#### Test PDF Resources:
1. Go to: `http://localhost/NewFolder/student/frontend/views/learning_resources.php`
2. Click on any PDF resource
3. Modal should open and display PDF
4. Check browser console - no errors

#### Test Video Resources:
1. Go to: `http://localhost/NewFolder/student/frontend/views/learning_resources.php`
2. Click on any video resource
3. Modal should open and play video
4. Check browser console - no errors

---

## Expected Results

### Before Fixes:
```
❌ SQLSTATE[42S02]: Base table or view not found: 1146 Table 'exam_system.resources' doesn't exist
❌ SQLSTATE[HY000]: General error: 1005 Can't create table (errno: 150 "Foreign key constraint is incorrect")
❌ 404 errors for resource_comments, resource_notes endpoints
```

### After Fixes:
```
✅ Resources view exists and accessible
✅ resource_saves table created with proper foreign keys
✅ Optional tables created (if you ran script 3)
✅ PDF streaming works
✅ Video streaming works
✅ No console errors
```

---

## Troubleshooting

### Issue: "Multiple primary key defined"
**Solution:** The table already has a primary key. Skip the ALTER TABLE command.

### Issue: "Unknown column 'allow_download'"
**Solution:** Run script `01_create_resources_view.sql` to create the view with all required columns.

### Issue: "Foreign key constraint error (errno: 150)"
**Solution:** 
1. Check that `faculty_resources.id` is `INT(11)`
2. Check that `users.id` is `BIGINT(20) UNSIGNED`
3. Run script `02_create_resource_saves.sql`

### Issue: "404 errors for comments/notes"
**Solution:** Either:
- Run script `03_create_optional_tables.sql`, OR
- Disable frontend calls to these endpoints

---

## File Structure
```
database/fixes/
├── README.md                          (This file)
├── 01_create_resources_view.sql       (REQUIRED)
├── 02_create_resource_saves.sql       (REQUIRED)
└── 03_create_optional_tables.sql      (OPTIONAL)
```

---

## Quick Start

1. **Open phpMyAdmin**
2. **Select `exam_system` database**
3. **Go to SQL tab**
4. **Run scripts in order:**
   - Copy/paste `01_create_resources_view.sql` → Execute
   - Copy/paste `02_create_resource_saves.sql` → Execute
   - Copy/paste `03_create_optional_tables.sql` → Execute (optional)
5. **Test:** Visit `http://localhost/NewFolder/debug/resource_tester.php`
6. **Verify:** All tests should pass ✅

---

## Support

If issues persist after running all fixes:
1. Run the tester: `/debug/resource_tester.php`
2. Download the JSON report
3. Check the "Fix Suggestions" section
4. Verify file paths in `faculty_resources` table match actual file locations

---

## Notes

- All scripts are idempotent (safe to run multiple times)
- Scripts use `DROP IF EXISTS` to clean up before creating
- Foreign keys ensure referential integrity
- Indexes optimize query performance
- All tables use UTF8MB4 for proper emoji/unicode support
