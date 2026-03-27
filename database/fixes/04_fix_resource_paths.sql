-- ============================================
-- Fix: Update Resource File Paths
-- Purpose: Fix incorrect/simulated file paths
-- Date: 2025-10-20
-- ============================================

-- First, let's see what resources have invalid paths
SELECT id, title, type, file_path, file_size
FROM faculty_resources
WHERE file_path LIKE '/simulated/%' OR file_path LIKE '%/simulated/%';

-- ============================================
-- OPTION 1: Update to actual file paths
-- ============================================
-- Replace these paths with your actual file locations
-- Example format: C:/xampp/htdocs/NewFolder/resources/uploads/filename.ext

-- Update Resource #2 (Math PDF)
-- UPDATE faculty_resources 
-- SET file_path = 'C:/xampp/htdocs/NewFolder/resources/uploads/math.pdf'
-- WHERE id = 2;

-- Update Resource #3 (Math PDF)
-- UPDATE faculty_resources 
-- SET file_path = 'C:/xampp/htdocs/NewFolder/resources/uploads/math2.pdf'
-- WHERE id = 3;

-- ============================================
-- OPTION 2: Delete invalid test resources
-- ============================================
-- If these are just test data with no actual files, delete them:

-- DELETE FROM faculty_resources 
-- WHERE file_path LIKE '/simulated/%';

-- ============================================
-- OPTION 3: Create sample test files
-- ============================================
-- You can create dummy PDF files for testing:
-- 1. Create directory: C:/xampp/htdocs/NewFolder/resources/uploads/
-- 2. Place your PDF files there
-- 3. Update the paths above

-- ============================================
-- Verify the fix
-- ============================================
-- After updating, run this to verify:
SELECT id, title, type, file_path, 
       CASE 
           WHEN file_path LIKE 'C:%' OR file_path LIKE '/%' THEN 'Absolute path'
           ELSE 'Relative path'
       END as path_type
FROM faculty_resources
WHERE is_active = 1;
