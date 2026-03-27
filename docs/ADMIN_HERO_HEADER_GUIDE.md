# Admin Hero Header Component Guide

## Overview
The hero header component provides a consistent, modern header design across all admin pages with an orange gradient theme.

## Features
- ✨ Orange/Amber gradient background
- 🎨 Icon + Title + Subtitle layout
- 🔘 Configurable action buttons
- 📱 Responsive design
- 🌙 Dark mode support
- ♿ Accessible markup

## Usage

### Basic Usage

```php
<?php
$heroConfig = [
    'icon' => 'fa-tachometer-alt',
    'title' => 'Dashboard',
    'subtitle' => 'Welcome back! Here\'s what\'s happening in your portal.'
];
include $basePath . '/hero-header.php';
?>
```

### With Action Buttons

```php
<?php
$heroConfig = [
    'icon' => 'fa-users',
    'title' => 'User Management',
    'subtitle' => 'Manage all users in the system',
    'buttons' => [
        [
            'type' => 'outline-primary',
            'icon' => 'fa-sync-alt',
            'text' => 'Refresh',
            'onclick' => 'location.reload()'
        ],
        [
            'type' => 'primary',
            'icon' => 'fa-plus',
            'text' => 'Add User',
            'data-bs-toggle' => 'modal',
            'data-bs-target' => '#addUserModal'
        ]
    ]
];
include $basePath . '/hero-header.php';
?>
```

### With Custom ID

```php
<?php
$heroConfig = [
    'icon' => 'fa-file-alt',
    'title' => 'Exam Management',
    'subtitle' => 'Create, schedule, and manage examinations',
    'buttons' => [
        [
            'type' => 'primary',
            'icon' => 'fa-plus',
            'text' => 'Create Exam',
            'id' => 'createExamBtn',
            'onclick' => 'openExamModal()'
        ]
    ]
];
include $basePath . '/hero-header.php';
?>
```

## Configuration Options

### Main Config Object

| Property | Type | Required | Default | Description |
|----------|------|----------|---------|-------------|
| `icon` | string | No | `fa-home` | FontAwesome icon class |
| `title` | string | No | `Page Title` | Main heading text |
| `subtitle` | string | No | `Page description` | Subtitle/description text |
| `buttons` | array | No | `[]` | Array of button configurations |

### Button Configuration

| Property | Type | Required | Description |
|----------|------|----------|-------------|
| `type` | string | No | Button style: `primary`, `outline-primary`, `secondary`, etc. |
| `icon` | string | No | FontAwesome icon class (without `fas`) |
| `text` | string | Yes | Button label text |
| `onclick` | string | No | JavaScript onclick handler |
| `data-bs-toggle` | string | No | Bootstrap toggle attribute |
| `data-bs-target` | string | No | Bootstrap target attribute |
| `id` | string | No | HTML element ID |

## Icon Examples

### Common Admin Icons

```php
// Dashboard
'icon' => 'fa-tachometer-alt'

// Users
'icon' => 'fa-users'

// User Management
'icon' => 'fa-user-shield'

// Exams
'icon' => 'fa-file-alt'

// Question Bank
'icon' => 'fa-book'

// Reports
'icon' => 'fa-chart-bar'

// Analytics
'icon' => 'fa-chart-line'

// Settings
'icon' => 'fa-cog'

// Announcements
'icon' => 'fa-bullhorn'

// Violations
'icon' => 'fa-exclamation-triangle'

// Backup
'icon' => 'fa-database'

// Help
'icon' => 'fa-question-circle'
```

## Button Types

### Primary Button (White on Orange)
```php
'type' => 'primary'
```
- White background
- Orange text
- Best for main actions

### Outline Primary (Transparent with White Border)
```php
'type' => 'outline-primary'
```
- Transparent background
- White border and text
- Best for secondary actions

## Complete Examples

### User Management Page

```php
<?php
$currentPage = 'user_management';
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <title>User Management - Admin Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/admin-theme.css">
</head>
<body>
    <?php include $basePath . '/navbar.php'; ?>
    <?php include $basePath . '/sidebar.php'; ?>

    <main id="mainContent" class="main-content">
        <?php
        $heroConfig = [
            'icon' => 'fa-users',
            'title' => 'User Management',
            'subtitle' => 'Manage students, faculty, and administrators',
            'buttons' => [
                [
                    'type' => 'outline-primary',
                    'icon' => 'fa-filter',
                    'text' => 'Filter',
                    'onclick' => 'toggleFilters()'
                ],
                [
                    'type' => 'outline-primary',
                    'icon' => 'fa-download',
                    'text' => 'Export',
                    'onclick' => 'exportUsers()'
                ],
                [
                    'type' => 'primary',
                    'icon' => 'fa-plus',
                    'text' => 'Add User',
                    'data-bs-toggle' => 'modal',
                    'data-bs-target' => '#addUserModal'
                ]
            ]
        ];
        include $basePath . '/hero-header.php';
        ?>

        <div class="content-body">
            <!-- Your page content here -->
        </div>
    </main>

    <?php include $basePath . '/footer.php'; ?>
</body>
</html>
```

### Exam Management Page

```php
<?php
$heroConfig = [
    'icon' => 'fa-file-alt',
    'title' => 'Exam Management',
    'subtitle' => 'Create, schedule, and monitor examinations',
    'buttons' => [
        [
            'type' => 'outline-primary',
            'icon' => 'fa-sync-alt',
            'text' => 'Refresh',
            'onclick' => 'refreshExams()'
        ],
        [
            'type' => 'outline-primary',
            'icon' => 'fa-eye',
            'text' => 'View All',
            'onclick' => 'window.location.href="/NewFolder/admin/frontend/views/all_exams.php"'
        ],
        [
            'type' => 'primary',
            'icon' => 'fa-plus',
            'text' => 'Create Exam',
            'id' => 'createExamBtn'
        ]
    ]
];
include $basePath . '/hero-header.php';
?>
```

### Reports Page

```php
<?php
$heroConfig = [
    'icon' => 'fa-chart-bar',
    'title' => 'Reports & Analytics',
    'subtitle' => 'View comprehensive reports and system analytics',
    'buttons' => [
        [
            'type' => 'outline-primary',
            'icon' => 'fa-calendar',
            'text' => 'Date Range',
            'onclick' => 'showDatePicker()'
        ],
        [
            'type' => 'outline-primary',
            'icon' => 'fa-download',
            'text' => 'Export PDF',
            'onclick' => 'exportPDF()'
        ],
        [
            'type' => 'primary',
            'icon' => 'fa-chart-line',
            'text' => 'Generate Report',
            'onclick' => 'generateReport()'
        ]
    ]
];
include $basePath . '/hero-header.php';
?>
```

## Styling

The hero header uses these CSS classes from `admin-theme.css`:

- `.hero-header` - Main container with orange gradient
- `.hero-icon` - Icon container with frosted glass effect
- `.hero-title` - Large white title text
- `.hero-subtitle` - Smaller subtitle text
- `.btn-primary` - White button with orange text
- `.btn-outline-primary` - Transparent button with white border

## Dark Mode

The hero header automatically adapts to dark mode:
- Gradient shifts to deeper orange/red tones
- Enhanced shadows for better contrast
- All text remains white for readability

## Responsive Behavior

- **Desktop**: Full layout with all buttons
- **Tablet**: Buttons wrap to new line if needed
- **Mobile**: Stacked layout with full-width buttons

## Best Practices

1. **Keep titles concise** - 1-4 words maximum
2. **Descriptive subtitles** - Explain the page purpose
3. **Limit buttons** - 2-3 action buttons maximum
4. **Icon consistency** - Use FontAwesome 6.x icons
5. **Action hierarchy** - Primary button for main action, outline for secondary

## Troubleshooting

### Hero header not showing
- Ensure `admin-theme.css` is included
- Check `$basePath` is correctly set
- Verify component file exists

### Buttons not working
- Check JavaScript function names
- Verify onclick handlers are properly escaped
- Ensure Bootstrap JS is loaded for modals

### Styling issues
- Clear browser cache
- Check for CSS conflicts
- Verify Bootstrap 5.x is loaded

---

**Last Updated**: November 7, 2025
**Component Version**: 1.0
**Compatible With**: Bootstrap 5.x, FontAwesome 6.x
