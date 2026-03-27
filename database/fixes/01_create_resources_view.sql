-- ============================================
-- Fix: Create Resources View
-- Purpose: Map faculty_resources to expected resources schema
-- Date: 2025-10-20
-- ============================================

-- Drop existing view if it exists
DROP VIEW IF EXISTS resources;

-- Create resources view with proper column mapping
CREATE OR REPLACE VIEW resources AS
SELECT
    id,
    faculty_id,
    category_id,
    title,
    description,
    type,
    mime_type,
    file_path,
    file_name,
    file_size AS size_bytes,
    duration,
    views,
    downloads,
    1 AS allow_download,              -- Default: allow downloads
    is_active AS published,            -- Map is_active to published
    NULL AS deleted_at,                -- Soft delete column (not used yet)
    created_at,
    updated_at
FROM faculty_resources;

-- Verify the view was created
SELECT 'Resources view created successfully' AS status;

-- Show sample data
SELECT id, title, type, size_bytes, published 
FROM resources 
LIMIT 5;
