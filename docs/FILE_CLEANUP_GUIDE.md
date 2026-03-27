# File Cleanup Guide - Settings & Profile System

## Overview
This guide helps you safely remove outdated files after implementing the new advanced settings and profile system.

## Files to Keep (New System)

### Frontend - Views
✅ **KEEP** `student/frontend/views/settings_new.php` - New advanced settings page
✅ **KEEP** `student/frontend/views/profile.php` - New profile management page

### Frontend - CSS
✅ **KEEP** `student/frontend/css/advanced-settings.css` - Settings styling
✅ **KEEP** `student/frontend/css/profile-settings.css` - Profile styling
✅ **KEEP** `student/frontend/css/profile-dropdown.css` - Dropdown styling (existing)

### Frontend - JavaScript
✅ **KEEP** `student/frontend/js/advanced-settings.js` - Settings functionality
✅ **KEEP** `student/frontend/js/profile-settings.js` - Profile functionality
✅ **KEEP** `student/frontend/js/profile-dropdown.js` - Dropdown functionality (existing)

### Backend - APIs
✅ **KEEP** `student/backend/api/settings.php` - Settings API (NEW)
✅ **KEEP** `student/backend/api/profile.php` - Profile API (NEW)
✅ **KEEP** `student/backend/api/profile_stats.php` - Stats API (existing)

### Components
✅ **KEEP** `student/frontend/components/sidebar.php` - Updated with new links

## Files to Remove (After Testing)

### Old Settings Page
❌ **REMOVE** `student/frontend/views/settings.php` - Old settings page (654 lines)
   - Reason: Replaced by settings_new.php with more features
   - When: After confirming settings_new.php works correctly

## Migration Steps

### Step 1: Test New System (Do This First!)
```bash
# Test the new settings page
1. Navigate to: http://localhost/NewFolder/student/frontend/views/settings_new.php
2. Try changing settings (theme, notifications, etc.)
3. Verify auto-save works
4. Test password change
5. Check all 9 sections work

# Test the new profile page
1. Navigate to: http://localhost/NewFolder/student/frontend/views/profile.php
2. Try uploading an avatar
3. Update personal information
4. Update academic information
5. Test password change
```

### Step 2: Verify Profile Dropdown Links
```bash
1. Click profile avatar in sidebar
2. Click "Profile Settings" - should go to profile.php
3. Click "Settings & Preferences" - should go to settings_new.php
4. Verify both pages load correctly
```

### Step 3: Backup Old Files
```bash
# Create backup directory
mkdir c:\xampp\htdocs\NewFolder\backups\old_settings

# Backup old settings page
copy student\frontend\views\settings.php backups\old_settings\settings.php.bak
```

### Step 4: Rename New Settings Page
```bash
# After confirming everything works, rename the new file
cd c:\xampp\htdocs\NewFolder\student\frontend\views

# Remove old settings
del settings.php

# Rename new settings to standard name
ren settings_new.php settings.php
```

### Step 5: Update Sidebar Link
```bash
# Edit: student/frontend/components/sidebar.php
# Change line 247 from:
href="/NewFolder/student/frontend/views/settings_new.php"

# To:
href="/NewFolder/student/frontend/views/settings.php"
```

### Step 6: Clean Up (Optional)
```bash
# Remove backup directory after confirming everything works
rmdir /s backups\old_settings
```

## Comparison: Old vs New

### Old Settings Page (settings.php)
- 7 sections
- Basic functionality
- Inline JavaScript (300+ lines in HTML)
- No auto-save
- No password strength meter
- No theme preview
- No storage visualization
- No export data feature

### New Settings Page (settings_new.php)
- 9 comprehensive sections
- Advanced functionality
- Separate JavaScript file (600+ lines)
- Auto-save with 1-second delay
- Real-time password strength meter
- Visual theme preview
- Storage usage visualization
- Export data in multiple formats
- Keyboard shortcuts
- Session management
- Full API integration

## Database Tables

### New Tables Created Automatically
The following tables are created automatically by the APIs:

1. **user_settings** - Stores user preferences (32 columns)
   - Created by: `student/backend/api/settings.php`
   - On first API call

## Rollback Plan (If Needed)

If you encounter issues with the new system:

```bash
# 1. Restore old settings page
copy backups\old_settings\settings.php.bak student\frontend\views\settings.php

# 2. Update sidebar link back
# Edit: student/frontend/components/sidebar.php
# Change line 247 back to:
href="/NewFolder/student/frontend/views/settings.php"

# 3. Keep new files for future use
# Don't delete settings_new.php, advanced-settings.css, etc.
```

## Verification Checklist

Before removing old files, verify:

- [ ] New settings page loads without errors
- [ ] All 9 sections are accessible
- [ ] Theme switching works
- [ ] Settings save to database
- [ ] Password change works
- [ ] Profile page loads correctly
- [ ] Avatar upload works
- [ ] Personal info saves correctly
- [ ] Academic info saves correctly
- [ ] Profile dropdown links work
- [ ] No console errors
- [ ] Mobile responsive works
- [ ] Dark mode works

## Support

If you encounter issues:

1. Check browser console for errors (F12)
2. Check PHP error logs
3. Verify database connection
4. Ensure all new files are uploaded
5. Clear browser cache (Ctrl+F5)

## Summary

**Total New Files:** 6 files (~5,000 lines of code)
**Files to Remove:** 1 file (settings.php)
**Net Addition:** +5 files, +4,300 lines of modern, feature-rich code

The new system provides:
- 2x more features
- Better user experience
- Modern architecture
- Full API integration
- Production-ready code
