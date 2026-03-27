# Admin Portal Theme Update

## Date
November 7, 2025

## Overview
Updated the admin portal's sidebar, navbar, and footer to match the design patterns from faculty and student portals, with a distinct **Orange/Amber** color theme.

## Color Theme System

### Role-Based Colors
- **Student Portal**: Green (#00573f)
- **Faculty Portal**: Purple (#5a4fcf → #764ba2)
- **Admin Portal**: Orange/Amber (#f97316 → #ea580c) ✨ NEW
- **Super Admin**: Deep Orange (#dc2626 → #b91c1c)

## Changes Made

### 1. **New Admin Theme CSS** (`admin-theme.css`)

Created a comprehensive theme file with:
- Orange/Amber color palette
- Consistent dark mode support
- Responsive design
- Smooth transitions and animations

**Key Colors**:
```css
--sidebar-bg: #f97316;        /* Orange 500 */
--sidebar-hover: #ea580c;     /* Orange 600 */
--sidebar-active: #dc2626;    /* Red 600 */
--primary-color: #f97316;
--navbar-bg: #ea580c;
--footer-bg: #dc2626;
```

### 2. **Updated Sidebar** (`sidebar.php`)

**Before**:
- Emoji icons (🏠, 👥, etc.)
- Basic profile section
- Inconsistent styling

**After**:
- FontAwesome icons (`fa-home`, `fa-users`, etc.)
- Enhanced profile dropdown with avatar/initials
- Role-based menu items (Admin vs Super Admin)
- Smooth collapse/expand animation
- Profile initials fallback with orange gradient
- Consistent with faculty/student design

**Features**:
- Dynamic role display (Administrator / Super Administrator)
- Avatar with initials fallback
- Profile dropdown with settings and logout
- Scrollable menu container for many items
- Custom scrollbar styling

### 3. **Updated Navbar** (`navbar.php`)

**Changes**:
- Removed dummy student session
- Uses admin `$_SESSION['user_id']` for notifications
- Simplified branding: "CNAHS Test Bank - Admin"
- Notification bell with badge
- Dark mode toggle with Alpine.js
- Consistent styling with other portals

### 4. **Footer** (`footer.php`)

- Already matching faculty/student pattern
- No changes needed
- Displays copyright with current year

### 5. **Supporting Files**

**Copied from Faculty Portal**:
- `profile-dropdown.css` - Enhanced dropdown styling
- `sidebar-common.js` - Sidebar toggle and profile dropdown logic

## File Structure

```
/admin/frontend/
├── css/
│   ├── admin-theme.css (NEW - Orange theme)
│   ├── profile-dropdown.css (Copied from faculty)
│   └── main-content.css (Existing, kept for compatibility)
├── js/
│   └── sidebar-common.js (Copied from faculty)
└── components/
    ├── sidebar.php (Updated with FontAwesome icons)
    ├── navbar.php (Updated for admin session)
    └── footer.php (No changes)
```

## Menu Items by Role

### Super Admin Menu
1. Dashboard
2. **System Overview** (Super Admin only)
3. **Admin Management** (Super Admin only)
4. User Management
5. **Live Exams** (Super Admin only)
6. Violations Reports
7. Announcements
8. System Settings
9. **Backup & Restore** (Super Admin only)
10. Help & Support

### Regular Admin Menu
1. Dashboard
2. User Management
3. **Exam Management** (Admin only)
4. **Question Bank** (Admin only)
5. **Reports & Analytics** (Admin only)
6. Violation History
7. Announcements
8. System Settings
9. Help & Support

## Icon Mapping

| Menu Item | Icon | Class |
|-----------|------|-------|
| Dashboard | 🏠 | `fa-home` |
| System Overview | 📈 | `fa-chart-line` |
| Admin Management | 🛡️ | `fa-user-shield` |
| User Management | 👥 | `fa-users` |
| Live Exams | 📹 | `fa-video` |
| Exam Management | 📄 | `fa-file-alt` |
| Question Bank | 📚 | `fa-book` |
| Reports | 📊 | `fa-chart-bar` |
| Violations | ⚠️ | `fa-exclamation-triangle` |
| Announcements | 📢 | `fa-bullhorn` |
| Settings | ⚙️ | `fa-cog` |
| Backup | 💾 | `fa-database` |
| Help | ❓ | `fa-question-circle` |

## Profile Dropdown

**Items**:
1. Profile Settings (`fa-user`)
2. Help Center (`fa-question-circle`)
3. --- (divider)
4. Logout (`fa-sign-out-alt`, red text)

## Dark Mode Support

Both light and dark themes fully supported:

**Light Mode**:
- Orange sidebar (#f97316)
- White content background
- Dark text on light backgrounds

**Dark Mode**:
- Dark sidebar (#1a1a1a)
- Dark content background (#121212)
- Light text on dark backgrounds
- Orange accent colors for active states

## Responsive Design

- **Desktop**: Full sidebar (250px)
- **Collapsed**: Narrow sidebar (70px) with icons only
- **Mobile**: Slide-out sidebar with overlay
- Smooth transitions between states

## Implementation Notes

### To Use the New Theme

1. **Include in views**:
```php
<?php
$currentPage = 'dashboard'; // Set current page
include $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components/navbar.php';
include $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components/sidebar.php';
?>
```

2. **Required Libraries**:
- Bootstrap 5.x
- FontAwesome 6.x
- Alpine.js (for theme toggle)

3. **Session Requirements**:
```php
$_SESSION['user_id']
$_SESSION['role'] // 'admin' or 'super_admin'
$_SESSION['user'] = [
    'first_name' => '...',
    'last_name' => '...',
    'profile_picture' => '...'
];
```

### Profile Avatar Logic

1. Check if user has uploaded profile picture
2. If yes: Display image
3. If no: Generate initials from first/last name
4. Display initials in orange gradient circle
5. Fallback to first 2 characters of name

## Benefits

1. **Consistent UX**: Matches faculty and student portals
2. **Visual Distinction**: Orange theme clearly identifies admin area
3. **Role Clarity**: Different menus for admin vs super admin
4. **Modern Design**: Clean, professional appearance
5. **Accessibility**: Proper ARIA labels and semantic HTML
6. **Maintainability**: Shared CSS and JS with other portals

## Testing Checklist

- [ ] Sidebar displays correct menu items for admin role
- [ ] Sidebar displays correct menu items for super_admin role
- [ ] Profile dropdown shows/hides on click
- [ ] Sidebar collapse/expand works
- [ ] Dark mode toggle works
- [ ] Notifications bell displays
- [ ] All menu links navigate correctly
- [ ] Avatar displays or shows initials
- [ ] Responsive design works on mobile
- [ ] Theme persists across page loads

## Future Enhancements

1. Add notification count to bell icon
2. Implement real-time notification updates
3. Add user online status indicator
4. Create admin-specific dashboard widgets
5. Add customizable sidebar order

---

**Status**: ✅ Complete
**Last Updated**: November 7, 2025
**Author**: Cascade AI Assistant
