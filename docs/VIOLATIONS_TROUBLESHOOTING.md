# 🔧 Violations Page Troubleshooting Guide

## Current Issue
The violations page shows HTTP 500 errors for multiple APIs, but detailed console logs are not appearing.

## 🎯 Immediate Steps to Diagnose

### Step 1: Clear Browser Cache
**CRITICAL:** The updated JavaScript with detailed logging may be cached.

**Method 1 - Hard Refresh:**
1. Press `Ctrl + Shift + Delete`
2. Select "Cached images and files"
3. Click "Clear data"
4. Press `Ctrl + F5` to hard refresh

**Method 2 - Disable Cache:**
1. Open DevTools (F12)
2. Go to Network tab
3. Check "Disable cache"
4. Refresh the page

### Step 2: Run API Test Suite
Open this URL in your browser:
```
http://localhost/NewFolder/faculty/backend/api/test_violations_api.html
```

This will test:
- ✅ Session & Database connection
- ✅ Violations Statistics API
- ✅ Violations List API
- ✅ Enrolled Students Count API
- ✅ Faculty Courses API

### Step 3: Check Session Debug
Open this URL directly:
```
http://localhost/NewFolder/faculty/backend/api/debug_session.php
```

Expected output:
```json
{
  "session_status": 2,
  "session_id": "...",
  "session_data": {
    "user_id": 123,
    "role": "faculty",
    "username": "..."
  },
  "database": "Connected",
  "users_count": 5
}
```

## 🔍 What to Look For

### If Session Data is Empty
```json
{
  "session_data": {}
}
```
**Problem:** User not logged in
**Solution:** Log in as faculty user first

### If Database Error Appears
```json
{
  "database_error": "SQLSTATE[HY000] [1049] Unknown database 'exam_system'"
}
```
**Problem:** Database doesn't exist
**Solution:** Run database migrations

### If HTTP 500 Errors Persist
Check server error log:
```
C:\xampp\apache\logs\error.log
```

Look for lines containing:
- `[VIOLATIONS_STATS]`
- `[VIOLATIONS_LIST]`
- `PDOException`
- `Fatal error`

## 📊 Expected Console Output (After Cache Clear)

Once cache is cleared, you should see:
```javascript
[VIOLATIONS] Loading statistics... {semester: "current", url: "...", timestamp: "..."}
[VIOLATIONS] Statistics response received: {...}
[VIOLATIONS] Statistics data: {total: {count: 0}, ...}

[VIOLATIONS] Loading violations list... {page: 1, search: "", ...}
[VIOLATIONS] List response received: {...}
[VIOLATIONS] Violations data: [...]
```

## 🐛 Common Issues & Solutions

### Issue 1: "Faculty user not authenticated"
**Symptoms:** HTTP 401 or authentication error
**Cause:** Not logged in or session expired
**Solution:**
1. Log out completely
2. Log in again as faculty user
3. Refresh violations page

### Issue 2: "Database error occurred"
**Symptoms:** HTTP 500 with SQL error
**Cause:** Missing tables or wrong schema
**Solution:**
1. Check if tables exist: `violations`, `exam_sessions`, `exams`, `enrollments`, `users`
2. Run database migrations if needed
3. Verify table relationships

### Issue 3: Empty Results (0 violations)
**Symptoms:** Page loads but shows 0 everywhere
**Cause:** Faculty has no enrollments or no violations exist
**Solution:**
1. Check if faculty has courses assigned
2. Check if students are enrolled in those courses
3. Check if any violations exist in database

### Issue 4: JavaScript Not Loading
**Symptoms:** No console logs at all
**Cause:** Browser cache or JavaScript error
**Solution:**
1. Hard refresh (Ctrl + F5)
2. Check browser console for JavaScript errors
3. Verify violations.js file exists
4. Check file path in page source

## 📝 Diagnostic Checklist

Run through this checklist:

- [ ] Cleared browser cache completely
- [ ] Hard refreshed the page (Ctrl + F5)
- [ ] Opened test suite (test_violations_api.html)
- [ ] Checked debug_session.php output
- [ ] Verified user is logged in as faculty
- [ ] Checked browser console for `[VIOLATIONS]` logs
- [ ] Checked server error log for `[VIOLATIONS_STATS]` or `[VIOLATIONS_LIST]`
- [ ] Verified database tables exist
- [ ] Confirmed faculty has enrollments

## 🎯 Next Actions

1. **Clear cache and hard refresh first**
2. **Open test suite** to see which APIs fail
3. **Check debug_session.php** to verify session
4. **Share the results** from test suite with specific errors

## 📞 Reporting Issues

When reporting, please provide:
1. Screenshot of test suite results
2. Output from debug_session.php
3. Browser console logs (with `[VIOLATIONS]` prefix)
4. Server error log entries (with `[VIOLATIONS_STATS]` or `[VIOLATIONS_LIST]`)

## 🔗 Quick Links

- Test Suite: `http://localhost/NewFolder/faculty/backend/api/test_violations_api.html`
- Session Debug: `http://localhost/NewFolder/faculty/backend/api/debug_session.php`
- Violations Page: `http://localhost/NewFolder/faculty/frontend/views/violations.php`
- Error Log: `C:\xampp\apache\logs\error.log`
- Database Log: `C:\xampp\htdocs\NewFolder\logs\database_errors.log`
