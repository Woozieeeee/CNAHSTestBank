# Color Theme System - Role-Based Design

**Last Updated**: 2025-10-05  
**Status**: Active  

---

## 🎨 Overview

Each user role has a distinct color theme to provide visual differentiation and improve user experience. The color system is applied to:
- Navbar
- Sidebar
- Footer
- Primary buttons
- Active states
- Hero sections

---

## 🌈 Color Themes by Role

### 👨‍🎓 Student Portal
**Primary Color**: Green  
**Hex**: `#00573f`  
**Gradient**: `#00573f` → `#004732`

**Usage**:
- Navbar background
- Sidebar background
- Primary buttons
- Active menu items
- Hero section

**CSS Variables**:
```css
--sidebar-bg: #00573f;
--sidebar-hover: #004732;
--sidebar-active: #003d2b;
--primary-color: #00573f;
```

---

### 👨‍🏫 Faculty Portal
**Primary Color**: Purple  
**Hex**: `#667eea`  
**Gradient**: `#667eea` → `#764ba2`

**Usage**:
- Navbar background
- Sidebar background
- Primary buttons
- Active menu items
- Hero section (gradient)

**CSS Variables**:
```css
--sidebar-bg: #667eea;
--sidebar-hover: #5568d3;
--sidebar-active: #4a5bc4;
--primary-color: #667eea;
--primary-dark: #764ba2;
```

**Hero Gradient**:
```css
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
```

---

### 👨‍💼 Admin Portal
**Primary Color**: Blue  
**Hex**: `#0d6efd`  
**Gradient**: `#0d6efd` → `#0a58ca`

**Usage**:
- Navbar background
- Sidebar background
- Primary buttons
- Active menu items
- Hero section

**CSS Variables**:
```css
--sidebar-bg: #0d6efd;
--sidebar-hover: #0a58ca;
--sidebar-active: #084298;
--primary-color: #0d6efd;
```

---

### 👑 Super Admin Portal
**Primary Color**: Dark Blue/Indigo  
**Hex**: `#4e73df`  
**Gradient**: `#4e73df` → `#224abe`

**Usage**:
- Navbar background
- Sidebar background
- Primary buttons
- Active menu items
- Hero section

**CSS Variables**:
```css
--sidebar-bg: #4e73df;
--sidebar-hover: #224abe;
--sidebar-active: #1e3a8a;
--primary-color: #4e73df;
```

---

## 🌓 Dark Mode Support

Each role maintains its color identity in dark mode with adjusted opacity and contrast:

### Dark Mode Variables (All Roles):
```css
[data-bs-theme='dark'] {
    --sidebar-bg: #1a1a1a;
    --sidebar-color: #e0e0e0;
    --sidebar-item-hover: #2d2d2d;
    --sidebar-active-bg: rgba([role-color], 0.2);
    --sidebar-active-color: [role-color];
}
```

**Example (Faculty Purple in Dark Mode)**:
```css
--sidebar-active-bg: rgba(102, 126, 234, 0.2);
--sidebar-active-color: #667eea;
```

---

## 📊 Color Palette Reference

| Role | Primary | Hover | Active | Gradient End |
|------|---------|-------|--------|--------------|
| **Student** | `#00573f` | `#004732` | `#003d2b` | `#004732` |
| **Faculty** | `#667eea` | `#5568d3` | `#4a5bc4` | `#764ba2` |
| **Admin** | `#0d6efd` | `#0a58ca` | `#084298` | `#0a58ca` |
| **Super Admin** | `#4e73df` | `#224abe` | `#1e3a8a` | `#224abe` |

---

## 🎯 Implementation Guide

### 1. CSS File Structure
Each role has its own CSS file:
- `student/frontend/css/main-content.css`
- `faculty/frontend/css/main-content.css`
- `admin/frontend/css/main-content.css`
- `super_admin/frontend/css/main-content.css`

### 2. Applying Theme Colors

**Navbar**:
```css
.navbar {
    background-color: var(--navbar-bg);
}
```

**Sidebar**:
```css
.sidebar {
    background-color: var(--sidebar-bg);
}

.sidebar-item:hover {
    background-color: var(--sidebar-hover);
}

.sidebar-item.active {
    background-color: var(--sidebar-active);
}
```

**Primary Buttons**:
```css
.btn-primary {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
}

.btn-primary:hover {
    background-color: var(--sidebar-hover);
}
```

**Hero Section**:
```html
<!-- Faculty Purple Gradient -->
<div class="hero" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
```

---

## 🔧 Customization

### Adding a New Role Color:

1. **Define CSS Variables** in role's `main-content.css`:
```css
:root {
    --sidebar-bg: #YOUR_COLOR;
    --sidebar-hover: #DARKER_SHADE;
    --sidebar-active: #DARKEST_SHADE;
    --primary-color: #YOUR_COLOR;
}
```

2. **Update Dark Mode**:
```css
[data-bs-theme='dark'] {
    --sidebar-active-bg: rgba(R, G, B, 0.2);
    --sidebar-active-color: #YOUR_COLOR;
}
```

3. **Apply to Components**:
- Navbar: Use `var(--navbar-bg)`
- Sidebar: Use `var(--sidebar-bg)`
- Buttons: Use `var(--primary-color)`

---

## 🎨 Design Principles

### Color Selection Criteria:
1. **Distinctiveness**: Each color should be easily distinguishable
2. **Accessibility**: Meet WCAG 2.1 AA contrast standards
3. **Professional**: Suitable for educational environment
4. **Consistency**: Maintain same saturation/brightness levels

### Contrast Ratios:
- **Text on colored background**: Minimum 4.5:1
- **Large text (18pt+)**: Minimum 3:1
- **UI components**: Minimum 3:1

### Color Psychology:
- **Green (Student)**: Growth, learning, freshness
- **Purple (Faculty)**: Wisdom, creativity, authority
- **Blue (Admin)**: Trust, stability, professionalism
- **Indigo (Super Admin)**: Power, expertise, control

---

## 📱 Responsive Considerations

Colors remain consistent across all screen sizes:
- Mobile: Same color scheme
- Tablet: Same color scheme
- Desktop: Same color scheme

**Exception**: Dark mode may adjust opacity for better readability on smaller screens.

---

## 🧪 Testing Checklist

When implementing a new color theme:

- [ ] Test in light mode
- [ ] Test in dark mode
- [ ] Verify navbar color
- [ ] Verify sidebar color
- [ ] Verify footer color
- [ ] Check hover states
- [ ] Check active states
- [ ] Test button colors
- [ ] Verify hero section gradient
- [ ] Check accessibility (contrast)
- [ ] Test on mobile
- [ ] Test on tablet
- [ ] Test on desktop

---

## 📚 Related Files

### CSS Files:
- `student/frontend/css/main-content.css`
- `faculty/frontend/css/main-content.css`
- `admin/frontend/css/main-content.css`
- `super_admin/frontend/css/main-content.css`

### Component Files:
- `*/frontend/components/navbar.php`
- `*/frontend/components/sidebar.php`
- `*/frontend/components/footer.php`

### Documentation:
- `docs/CHANGELOG.md`
- `docs/FACULTY_REWORK_PLAN.md`
- `docs/Manual.md`

---

## 🔄 Version History

| Version | Date | Changes |
|---------|------|---------|
| 1.0 | 2025-10-05 | Initial color theme system established |
| 1.1 | 2025-10-05 | Faculty changed from Green to Purple |

---

## 💡 Future Enhancements

- [ ] Theme customization per user preference
- [ ] Additional color variants (light/dark)
- [ ] Seasonal themes
- [ ] High contrast mode
- [ ] Colorblind-friendly alternatives
- [ ] Custom brand colors for institutions

---

**Maintained by**: Development Team  
**Contact**: For theme-related questions, see project documentation
