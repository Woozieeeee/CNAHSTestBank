# Unified Statistics System - Deployment Instructions
**Date**: 2025-10-10  
**Version**: 1.0.0

---

## Prerequisites

- ✅ PHP 7.4 or higher
- ✅ MySQL/MariaDB database
- ✅ Apache/Nginx web server
- ✅ Write permissions for temp directory
- ✅ Modern browser with JavaScript enabled

---

## Step-by-Step Deployment

### Step 1: Verify File Structure

Ensure all files are in place:

```
/NewFolder/
├── student/
│   ├── backend/
│   │   └── api/
│   │       └── student_stats.php          ✅ NEW
│   └── frontend/
│       ├── js/
│       │   ├── statistics-manager.js      ✅ NEW
│       │   ├── dashboard-unified.js       ✅ NEW
│       │   ├── my_progress-unified.js     ✅ NEW
│       │   └── test-unified-stats.js      ✅ NEW (testing)
│       └── views/
│           ├── dashboard.php
│           └── my_progress.php
└── docs/
    ├── CHANGELOG.md                        ✅ UPDATED
    ├── Manual.md                           ✅ UPDATED
    ├── STATISTICS_INTEGRATION_AUDIT.md     ✅ NEW
    ├── UNIFIED_STATISTICS_IMPLEMENTATION_GUIDE.md  ✅ NEW
    └── DEPLOYMENT_INSTRUCTIONS.md          ✅ THIS FILE
```

### Step 2: Update Page HTML Files

#### Dashboard Page (`dashboard.php`)

Add the statistics manager script **before** the dashboard script:

```php
<!-- OLD (remove or comment out) -->
<!-- <script src="/NewFolder/student/frontend/js/dashboard.js"></script> -->

<!-- NEW (add these) -->
<script src="/NewFolder/student/frontend/js/statistics-manager.js"></script>
<script src="/NewFolder/student/frontend/js/dashboard-unified.js"></script>
```

**Full example**:
```php
<!-- Bootstrap & jQuery Scripts -->
<script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
<script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
<script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Sidebar and Notification Scripts -->
<script src="/NewFolder/student/frontend/js/sidebar-common.js"></script>
<script src="/NewFolder/student/frontend/js/notification.js"></script>

<!-- NEW: Statistics Manager (must load first) -->
<script src="/NewFolder/student/frontend/js/statistics-manager.js"></script>

<!-- NEW: Dashboard Unified -->
<script src="/NewFolder/student/frontend/js/dashboard-unified.js"></script>

<!-- Chatbot -->
<script>window.chatbotContext = { page: 'dashboard', pageName: 'Dashboard' };</script>
<script src="/NewFolder/student/frontend/js/help_chatbot.js"></script>
```

#### My Progress Page (`my_progress.php`)

Add the statistics manager script **before** the my_progress script:

```php
<!-- OLD (remove or comment out) -->
<!-- <script src="/NewFolder/student/frontend/js/my_progress.js"></script> -->

<!-- NEW (add these) -->
<script src="/NewFolder/student/frontend/js/statistics-manager.js"></script>
<script src="/NewFolder/student/frontend/js/my_progress-unified.js"></script>
```

**Full example**:
```php
<!-- Bootstrap & jQuery Scripts -->
<script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
<script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
<script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>

<!-- Chart.js for visualizations and plugins -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-annotation@3"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>

<!-- Sidebar and Notification Scripts -->
<script src="/NewFolder/student/frontend/js/sidebar-common.js"></script>
<script src="/NewFolder/student/frontend/js/notification.js"></script>

<!-- NEW: Statistics Manager (must load first) -->
<script src="/NewFolder/student/frontend/js/statistics-manager.js"></script>

<!-- NEW: My Progress Unified -->
<script src="/NewFolder/student/frontend/js/my_progress-unified.js"></script>

<!-- Chatbot -->
<script>window.chatbotContext = { page: 'results', pageName: 'My Progress' };</script>
<script src="/NewFolder/student/frontend/js/help_chatbot.js"></script>
```

### Step 3: Verify Database Schema

Ensure required tables exist:

```sql
-- Check if tables exist
SHOW TABLES LIKE 'exam_session_states';
SHOW TABLES LIKE 'student_courses';
SHOW TABLES LIKE 'exams';
SHOW TABLES LIKE 'users';

-- Verify student_courses structure
DESCRIBE student_courses;
-- Should have: student_id, course_name, section, faculty_id, status, enrolled_at

-- Verify exam_session_states structure
DESCRIBE exam_session_states;
-- Should have: user_id, exam_id, score_percent, submitted_at, status
```

### Step 4: Seed Sample Data (Optional for Testing)

Run the seed script if you need test data:

```bash
mysql -u root -p exam_system < /xampp/htdocs/NewFolder/database/migrations/seed_student_courses.sql
```

Or manually in phpMyAdmin:
```sql
USE exam_system;

-- Insert sample courses for student ID 36
INSERT INTO student_courses (student_id, course_name, section, faculty_id, status, enrolled_at) VALUES
(36, 'General Science', 'A', 5, 'active', '2025-09-01 08:00:00'),
(36, 'Mathematics', 'B', 5, 'active', '2025-09-01 08:00:00'),
(36, 'English Literature', 'A', 6, 'active', '2025-09-01 08:00:00');
```

### Step 5: Set Cache Directory Permissions

Ensure the cache directory is writable:

```bash
# Linux/Mac
chmod 755 /tmp
# Or create specific directory
mkdir -p /tmp/student_stats_cache
chmod 755 /tmp/student_stats_cache

# Windows (usually no action needed)
# Temp directory is typically C:\Users\[Username]\AppData\Local\Temp
```

### Step 6: Test the Implementation

#### Browser Console Test

1. Open Dashboard page
2. Open browser DevTools (F12)
3. Go to Console tab
4. Run test script:

```javascript
// Copy and paste the entire content of test-unified-stats.js
// Or load it via script tag temporarily
```

#### Manual Verification

1. **Dashboard Page**:
   - Navigate to Dashboard
   - Verify statistics load (GPA, courses, exam average)
   - Check Network tab: should see only 1 call to `student_stats.php?view=dashboard`
   - Verify charts render correctly

2. **My Progress Page**:
   - Navigate to My Progress
   - Verify all statistics load
   - Check instructor cards display
   - Verify charts render
   - Check Network tab: should see only 1 call to `student_stats.php?view=progress`

3. **Cache Verification**:
   - Navigate to Dashboard
   - Open new tab, navigate to My Progress
   - Check Network tab: should see NO API calls (data from cache)
   - Verify data is consistent across tabs

4. **Cross-Tab Sync**:
   - Open Dashboard in Tab 1
   - Open My Progress in Tab 2
   - In Tab 1 console: `await window.StudentStats.invalidate()`
   - Verify Tab 2 updates automatically

### Step 7: Monitor Performance

#### Check Server Logs

```bash
# Apache
tail -f /var/log/apache2/error.log

# Nginx
tail -f /var/log/nginx/error.log

# Look for [StudentStats] entries
```

#### Check Cache Files

```bash
# Linux/Mac
ls -lah /tmp/student_stats_cache/

# Windows
dir C:\Users\[Username]\AppData\Local\Temp\student_stats_cache\
```

#### Monitor API Calls

Use browser DevTools Network tab:
- Filter by `student_stats.php`
- Verify response times < 500ms
- Check cache headers
- Verify no duplicate calls

---

## Rollback Procedure

If you need to rollback to the old system:

### Step 1: Restore Old Scripts

```php
<!-- Dashboard -->
<script src="/NewFolder/student/frontend/js/dashboard.js"></script>

<!-- My Progress -->
<script src="/NewFolder/student/frontend/js/my_progress.js"></script>
```

### Step 2: Remove New Scripts

Comment out or remove:
```php
<!-- <script src="/NewFolder/student/frontend/js/statistics-manager.js"></script> -->
<!-- <script src="/NewFolder/student/frontend/js/dashboard-unified.js"></script> -->
<!-- <script src="/NewFolder/student/frontend/js/my_progress-unified.js"></script> -->
```

### Step 3: Clear Browser Cache

Instruct users to:
- Press Ctrl+Shift+Delete (Windows/Linux) or Cmd+Shift+Delete (Mac)
- Clear cached images and files
- Or hard refresh: Ctrl+F5 (Windows/Linux) or Cmd+Shift+R (Mac)

---

## Troubleshooting

### Issue: "StatisticsManager not loaded" error

**Cause**: Script load order incorrect

**Solution**:
```php
<!-- Ensure statistics-manager.js loads BEFORE page-specific scripts -->
<script src="/NewFolder/student/frontend/js/statistics-manager.js"></script>
<script src="/NewFolder/student/frontend/js/dashboard-unified.js"></script>
```

### Issue: API returns 500 error

**Cause**: Database connection or permissions issue

**Solution**:
1. Check database credentials in `student_stats.php`
2. Verify database tables exist
3. Check PHP error logs
4. Verify temp directory is writable

### Issue: Statistics not updating

**Cause**: Cache not invalidating

**Solution**:
```javascript
// In browser console
await window.StudentStats.invalidate();

// Or clear server cache
// Visit: /NewFolder/student/backend/api/student_stats.php?invalidate=1
```

### Issue: Slow performance

**Cause**: Cache not working or database queries slow

**Solution**:
1. Verify cache directory is writable
2. Check cache TTL settings
3. Optimize database queries
4. Add indexes to database tables:
```sql
CREATE INDEX idx_user_submitted ON exam_session_states(user_id, submitted_at);
CREATE INDEX idx_student_active ON student_courses(student_id, status);
```

### Issue: Cross-tab sync not working

**Cause**: localStorage blocked or disabled

**Solution**:
1. Check browser privacy settings
2. Disable browser extensions that block localStorage
3. Verify localStorage is enabled:
```javascript
// In console
console.log(typeof localStorage !== 'undefined');
```

---

## Post-Deployment Checklist

- [ ] All files deployed correctly
- [ ] Page HTML updated with new scripts
- [ ] Database schema verified
- [ ] Cache directory writable
- [ ] Test script runs successfully (90%+ pass rate)
- [ ] Dashboard loads correctly
- [ ] My Progress loads correctly
- [ ] Cache working (verify in Network tab)
- [ ] Cross-tab sync working
- [ ] No console errors
- [ ] No 404 errors in Network tab
- [ ] Performance acceptable (< 1s page load)
- [ ] Documentation updated
- [ ] Team notified of changes

---

## Monitoring & Maintenance

### Daily Checks

- Monitor server logs for errors
- Check API response times
- Verify cache hit rates

### Weekly Maintenance

- Clear old cache files (optional, auto-expires)
- Review performance metrics
- Check for any reported issues

### Monthly Review

- Analyze usage patterns
- Optimize cache TTL if needed
- Review and update documentation
- Plan next phase migrations (Results, Profile pages)

---

## Next Steps

After successful deployment of Phase 1:

1. **Monitor for 1 week**: Gather performance data and user feedback
2. **Migrate Results Page**: Apply same pattern to Results page
3. **Migrate Profile Page**: Complete the migration
4. **Optimize**: Fine-tune cache TTL and query performance
5. **Enhance**: Add WebSocket for real-time updates (optional)

---

## Support Contacts

For deployment issues:
- Check documentation first
- Review console logs
- Check Network tab
- Verify database connectivity
- Test with provided test script

---

**Deployment Status**: ✅ Ready for Production

**Last Updated**: 2025-10-10

**Version**: 1.0.0
