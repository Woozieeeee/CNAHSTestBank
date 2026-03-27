# Standard Pagination Component Documentation

## Overview

This is the **official standardized pagination component** for the entire system, based on the exact design from the admin user management table. This component ensures **100% consistency** across all pagination implementations throughout the application.

## Design Specifications

### Visual Design
- **Layout**: Three-section horizontal layout
  - **Left**: Item range display ("1 - 9 of 27")
  - **Center**: Navigation controls with chevron icons
  - **Right**: Items per page dropdown selector
- **Styling**: Rounded/pill shapes with light gray borders
- **Colors**: Muted gray color scheme with primary color accents
- **Responsive**: Stacks vertically on mobile devices
- **Dark Mode**: Full dark theme support

### Component Structure
```
pagination-toolbar (main container)
├── pagination-toolbar__info (left - item count)
├── pagination-toolbar__nav (center - navigation)
│   ├── pagination-button[data-action="first"]
│   ├── pagination-button[data-action="prev"]
│   ├── pagination-pages (page numbers container)
│   ├── pagination-button[data-action="next"]
│   └── pagination-button[data-action="last"]
└── pagination-toolbar__page-size (right - items per page)
    └── form-select (dropdown)
```

## Files and Locations

### Core Files
1. **HTML Template**: `/shared/components/pagination-template.html`
2. **JavaScript Functions**: `/shared/js/pagination.js`
3. **CSS Styling**: `/shared/css/pagination.css`

### Integration Files
- Include CSS: `<link rel="stylesheet" href="/shared/css/pagination.css">`
- Include JS: `<script src="/shared/js/pagination.js"></script>`

## Usage Instructions

### Method 1: Manual Implementation (Full Control)

1. **Include the HTML template** in your page after your table:
```html
<div class="card-footer">
    <div class="pagination-toolbar" id="myTablePagination">
        <div class="pagination-toolbar__info text-muted small" id="myTableInfo">0 - 0 of 0</div>
        <div class="pagination-toolbar__nav" id="myTableNav" role="navigation" aria-label="Table pagination">
            <button type="button" class="pagination-button" data-action="first" aria-label="First page">
                <i class="fas fa-angle-double-left"></i>
            </button>
            <button type="button" class="pagination-button" data-action="prev" aria-label="Previous page">
                <i class="fas fa-angle-left"></i>
            </button>
            <div class="pagination-pages" id="myTablePages"></div>
            <button type="button" class="pagination-button" data-action="next" aria-label="Next page">
                <i class="fas fa-angle-right"></i>
            </button>
            <button type="button" class="pagination-button" data-action="last" aria-label="Last page">
                <i class="fas fa-angle-double-right"></i>
            </button>
        </div>
        <div class="pagination-toolbar__page-size">
            <label for="myTableSelect" class="form-label small mb-0 me-2">Items per page:</label>
            <select id="myTableSelect" class="form-select form-select-sm">
                <option value="9">9</option>
                <option value="18">18</option>
                <option value="27">27</option>
                <option value="36">36</option>
            </select>
        </div>
    </div>
</div>
```

2. **Initialize the pagination** with JavaScript:
```javascript
const pagination = initStandardPagination({
    tableBodyId: 'myTableBody',
    paginationId: 'myTablePagination',
    infoId: 'myTableInfo',
    navId: 'myTableNav',
    pagesId: 'myTablePages',
    selectId: 'myTableSelect',
    ariaLabel: 'My Table pagination',
    defaultItemsPerPage: 9,
    itemsPerPageOptions: [9, 18, 27, 36],
    onPageChange: (page, itemsPerPage) => {
        console.log(`Page changed to ${page} with ${itemsPerPage} items`);
    },
    onItemsPerPageChange: (page, itemsPerPage) => {
        console.log(`Items per page changed to ${itemsPerPage}`);
    }
});
```

### Method 2: Quick Implementation (Simple Tables)

For simple tables, use the quick initialization function:

```javascript
const pagination = quickInitPagination('myTableBody', 'myTable', {
    ariaLabel: 'My Table pagination',
    defaultItemsPerPage: 9,
    onPageChange: (page, itemsPerPage) => {
        // Optional callback
    }
});
```

This automatically generates the IDs:
- Pagination container: `myTablePagination`
- Info display: `myTablePaginationInfo`
- Navigation: `myTablePaginationNav`
- Pages container: `myTablePaginationPages`
- Select dropdown: `myTableItemsPerPageSelect`

## JavaScript API Reference

### `initStandardPagination(config)`

**Parameters:**
- `tableBodyId` (string, required): ID of the table body element
- `paginationId` (string, required): ID of the pagination container
- `infoId` (string, required): ID of the info display element
- `navId` (string, required): ID of the navigation container
- `pagesId` (string, required): ID of the pages container
- `selectId` (string, required): ID of the items per page select
- `ariaLabel` (string, optional): ARIA label for accessibility (default: "Table pagination")
- `defaultItemsPerPage` (number, optional): Default items per page (default: 9)
- `itemsPerPageOptions` (array, optional): Items per page options (default: [9, 18, 27, 36])
- `onPageChange` (function, optional): Callback when page changes
- `onItemsPerPageChange` (function, optional): Callback when items per page changes

**Returns:** Pagination controller object with methods:
- `update()`: Manually refresh pagination
- `updateFilteredRows(rows)`: Update filtered rows array
- `getCurrentPage()`: Get current page number
- `getItemsPerPage()`: Get current items per page
- `getTotalPages()`: Get total number of pages
- `setPage(page)`: Set current page
- `reset()`: Reset to first page

### `quickInitPagination(tableBodyId, baseId, options)`

**Parameters:**
- `tableBodyId` (string, required): ID of the table body element
- `baseId` (string, required): Base ID for generating element IDs
- `options` (object, optional): Additional options (same as initStandardPagination)

**Returns:** Same pagination controller object

## CSS Classes Reference

### Main Container
- `.pagination-toolbar`: Main pagination container
- `.card-footer`: Wrapper for card-based layouts

### Left Section (Info)
- `.pagination-toolbar__info`: Item count display container
- `.text-muted`: Muted text color
- `.small`: Smaller font size

### Center Section (Navigation)
- `.pagination-toolbar__nav`: Navigation controls container
- `.pagination-button`: Navigation buttons (first, prev, next, last)
- `.pagination-pages`: Page numbers container
- `.pagination-page`: Individual page number buttons
- `.pagination-page.is-active`: Current/active page button
- `.pagination-page.is-ellipsis`: Ellipsis button for truncated ranges

### Right Section (Page Size)
- `.pagination-toolbar__page-size`: Items per page container
- `.form-label`: Label styling
- `.form-select`: Bootstrap select element
- `.form-select-sm`: Small select element

### Responsive Classes
- Media queries handle mobile responsiveness automatically

## Integration Examples

### Example 1: Admin User Management (Already Implemented)
```javascript
// Current implementation in user_management.php
const pagination = initStandardPagination({
    tableBodyId: 'usersTbody',
    paginationId: 'allUsersPagination',
    infoId: 'paginationInfo',
    navId: 'paginationNav',
    pagesId: 'paginationPages',
    selectId: 'itemsPerPageSelect',
    ariaLabel: 'User pagination'
});
```

### Example 2: Faculty Exams Table
```javascript
const pagination = quickInitPagination('examsTableBody', 'exams', {
    ariaLabel: 'Exams pagination',
    defaultItemsPerPage: 12,
    itemsPerPageOptions: [12, 24, 36, 48]
});
```

### Example 3: Student Resources with Custom Callbacks
```javascript
const pagination = initStandardPagination({
    tableBodyId: 'resourcesTableBody',
    paginationId: 'resourcesPagination',
    infoId: 'resourcesInfo',
    navId: 'resourcesNav',
    pagesId: 'resourcesPages',
    selectId: 'resourcesSelect',
    ariaLabel: 'Resources pagination',
    onPageChange: (page, itemsPerPage) => {
        // Log analytics
        gtag('event', 'pagination_change', {
            'page': page,
            'items_per_page': itemsPerPage,
            'table': 'resources'
        });
    }
});
```

## Migration Guide

### Updating Existing Pagination

For existing pagination implementations, follow these steps:

1. **Replace HTML structure** with the standardized template
2. **Update CSS classes** to match the standard naming
3. **Replace JavaScript** with the standard functions
4. **Test functionality** to ensure everything works correctly

### Common Issues and Solutions

**Issue**: "Pagination not working after update"
**Solution**: Ensure all element IDs are unique and match the configuration

**Issue**: "Styling looks different"
**Solution**: Include the standard CSS file and ensure no conflicting styles

**Issue**: "Page numbers not updating"
**Solution**: Call `update()` method after data changes

## Browser Compatibility

- **Modern Browsers**: Full support (Chrome, Firefox, Safari, Edge)
- **IE11**: Basic functionality (some features may be limited)
- **Mobile**: Full responsive support

## Performance Considerations

- **Client-side pagination**: Best for datasets under 1000 rows
- **Memory efficient**: Only renders visible rows
- **Fast updates**: Minimal DOM manipulation
- **Scalable**: Handles large datasets efficiently

## Maintenance Guidelines

### DO:
- ✅ Use the exact HTML structure provided
- ✅ Use the standardized CSS classes
- ✅ Use the JavaScript functions as-is
- ✅ Test across different screen sizes
- ✅ Ensure accessibility compliance

### DON'T:
- ❌ Modify the core HTML structure
- ❌ Change CSS class names
- ❌ Alter the JavaScript logic
- ❌ Skip accessibility features
- ❌ Use different styling approaches

## Support and Updates

This pagination component is the **official standard** for the entire system. Any updates or improvements should be made to the core files:

- `/shared/components/pagination-template.html`
- `/shared/js/pagination.js`
- `/shared/css/pagination.css`

All pages using this component will automatically benefit from updates.