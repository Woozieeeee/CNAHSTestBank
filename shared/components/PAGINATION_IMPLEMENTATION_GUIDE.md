# STANDARD PAGINATION IMPLEMENTATION GUIDE

## 🎯 **MANDATORY STANDARD**

**This pagination design is now the ONLY approved pagination component for the entire system.** All existing and future pagination implementations MUST use this standardized component.

## 📋 **Quick Implementation Steps**

### 1. Include Required Files
```html
<!-- Add to <head> section -->
<link rel="stylesheet" href="/shared/css/pagination.css">

<!-- Add before closing </body> or in scripts section -->
<script src="/shared/js/pagination.js"></script>
```

### 2. Add Pagination HTML
```html
<!-- Place after your table -->
<div class="card-footer">
    <div class="pagination-toolbar" id="yourTablePagination">
        <div class="pagination-toolbar__info text-muted small" id="yourTableInfo">0 - 0 of 0</div>
        <div class="pagination-toolbar__nav" id="yourTableNav" role="navigation" aria-label="Table pagination">
            <button type="button" class="pagination-button" data-action="first" aria-label="First page">
                <i class="fas fa-angle-double-left"></i>
            </button>
            <button type="button" class="pagination-button" data-action="prev" aria-label="Previous page">
                <i class="fas fa-angle-left"></i>
            </button>
            <div class="pagination-pages" id="yourTablePages"></div>
            <button type="button" class="pagination-button" data-action="next" aria-label="Next page">
                <i class="fas fa-angle-right"></i>
            </button>
            <button type="button" class="pagination-button" data-action="last" aria-label="Last page">
                <i class="fas fa-angle-double-right"></i>
            </button>
        </div>
        <div class="pagination-toolbar__page-size">
            <label for="yourTableSelect" class="form-label small mb-0 me-2">Items per page:</label>
            <select id="yourTableSelect" class="form-select form-select-sm">
                <option value="9">9</option>
                <option value="18">18</option>
                <option value="27">27</option>
                <option value="36">36</option>
            </select>
        </div>
    </div>
</div>
```

### 3. Initialize with JavaScript
```javascript
// Method 1: Full control
const pagination = initStandardPagination({
    tableBodyId: 'yourTableBody',
    paginationId: 'yourTablePagination',
    infoId: 'yourTableInfo',
    navId: 'yourTableNav',
    pagesId: 'yourTablePages',
    selectId: 'yourTableSelect',
    ariaLabel: 'Your Table pagination'
});

// Method 2: Quick setup (recommended)
const pagination = quickInitPagination('yourTableBody', 'yourTable', {
    ariaLabel: 'Your Table pagination'
});
```

## 🔧 **Implementation Rules**

### ✅ **MUST DO:**
- Use the exact HTML structure provided
- Use the exact CSS class names
- Use the JavaScript functions as-is
- Include both CSS and JS files
- Follow the naming convention pattern
- Test on mobile devices
- Ensure accessibility compliance

### ❌ **NEVER DO:**
- Modify the core HTML structure
- Change CSS class names
- Alter JavaScript logic
- Create custom pagination styles
- Skip accessibility features
- Use different icon sets
- Change the layout structure

## 📁 **File Locations**

### Core Component Files:
```
/shared/css/pagination.css           # Standardized styling
/shared/js/pagination.js             # JavaScript functions
/shared/components/pagination-template.html  # HTML template
/shared/components/PAGINATION_DOCUMENTATION.md  # Full docs
```

### Required Includes:
```html
<!-- CSS -->
<link rel="stylesheet" href="/shared/css/pagination.css">

<!-- JavaScript -->
<script src="/shared/js/pagination.js"></script>
```

## 🎨 **Design Specifications**

### Layout Structure:
- **Left**: Item range ("1 - 9 of 27")
- **Center**: Navigation controls with chevrons
- **Right**: Items per page dropdown

### Visual Design:
- **Container**: Rounded card with light border
- **Buttons**: Circular with hover states
- **Active Page**: Filled primary color
- **Disabled**: 35% opacity
- **Mobile**: Stacked vertical layout

### Color Scheme:
- **Background**: White (light mode) / Dark card (dark mode)
- **Borders**: Light gray (#e5e7eb)
- **Text**: Muted gray (#6b7280)
- **Active**: Primary blue (#3b82f6)
- **Hover**: Light gray background

## 📊 **Performance Guidelines**

### Client-side Pagination:
- **Best for**: Datasets under 1,000 rows
- **Memory**: Efficient row filtering
- **Speed**: Instant page changes
- **SEO**: No impact on search indexing

### Server-side Pagination:
- **Use when**: Dataset exceeds 1,000 rows
- **Implementation**: Modify API to accept page/limit params
- **Component**: Still use same UI component

## 🧪 **Testing Checklist**

### Functionality Tests:
- [ ] Page navigation works correctly
- [ ] Items per page changes work
- [ ] First/Last buttons function
- [ ] Disabled states appear correctly
- [ ] Page numbers update properly

### Responsive Tests:
- [ ] Mobile layout stacks correctly
- [ ] Tablet layout maintains usability
- [ ] Desktop layout is optimal
- [ ] Touch targets are adequate size

### Accessibility Tests:
- [ ] ARIA labels are present
- [ ] Keyboard navigation works
- [ ] Screen reader compatibility
- [ ] Focus indicators visible
- [ ] Color contrast meets WCAG

### Browser Tests:
- [ ] Chrome/Edge latest
- [ ] Firefox latest
- [ ] Safari latest
- [ ] Mobile browsers

## 🔍 **Quality Assurance**

### Code Review Points:
1. **HTML Structure**: Exact match to template
2. **CSS Classes**: No custom modifications
3. **JavaScript**: Using standard functions only
4. **Naming**: Following ID convention pattern
5. **Accessibility**: All attributes present

### Common Issues to Check:
- Missing CSS/JS file includes
- Incorrect element IDs
- Modified class names
- Missing accessibility attributes
- Broken responsive behavior

## 🚀 **Migration Strategy**

### Phase 1: New Implementations
- All new pagination MUST use this component
- No exceptions allowed

### Phase 2: Existing Updates
- Update existing pagination during maintenance
- Priority: High-traffic pages first
- Test thoroughly before deployment

### Phase 3: Legacy Cleanup
- Remove old pagination code
- Consolidate custom implementations
- Archive outdated components

## 📞 **Support**

### Documentation:
- Full documentation: `/shared/components/PAGINATION_DOCUMENTATION.md`
- Template file: `/shared/components/pagination-template.html`
- Code examples: See existing implementations

### Getting Help:
1. Check documentation first
2. Review existing implementations
3. Follow the exact pattern
4. Test thoroughly

## ⚡ **Quick Reference**

### Standard IDs Pattern:
```
{baseId}Pagination         # Main container
{baseId}Info              # Info display
{baseId}Nav                # Navigation container
{baseId}Pages              # Pages container
{baseId}Select             # Items per page select
```

### Standard Function Calls:
```javascript
// Quick initialization (recommended)
quickInitPagination('tableBodyId', 'baseId', options);

// Full control initialization
initStandardPagination(configObject);
```

### Standard Options:
```javascript
{
    ariaLabel: 'Table Name pagination',
    defaultItemsPerPage: 9,
    itemsPerPageOptions: [9, 18, 27, 36],
    onPageChange: (page, itemsPerPage) => { /* callback */ },
    onItemsPerPageChange: (page, itemsPerPage) => { /* callback */ }
}
```

---

**⚠️ IMPORTANT**: This is now the **ONLY** approved pagination design for the entire system. Any deviation from this standard will be rejected during code review.