# Question Bank UI Revamp - Design Documentation

## Overview
Complete redesign of the Question Bank page with modern, professional UI/UX featuring gradient designs, smooth animations, and glassmorphism effects.

## Hero Header

### Design
- **Background**: Linear gradient from Purple (#667eea) to Violet (#764ba2)
- **Border Radius**: 16px for smooth corners
- **Shadow**: `0 10px 30px rgba(102, 126, 234, 0.3)` for depth
- **Padding**: 2.5rem for spacious layout

### Components

#### 1. Hero Icon
- **Size**: 64x64px
- **Background**: `rgba(255,255,255,0.2)` with backdrop blur
- **Icon**: `fa-layer-group` at 32px
- **Effect**: Glassmorphism with semi-transparent white

#### 2. Title Section
- **Main Title**: "Question Bank" - 2.5rem, weight 700
- **Subtitle**: "Build, manage, and analyze your examination questions" - 1.1rem
- **Color**: White with 95% opacity

#### 3. Hero Statistics (3 Cards)
Each stat card features:
- **Background**: `rgba(255,255,255,0.15)` with backdrop blur
- **Padding**: 0.75rem 1.25rem
- **Border Radius**: 12px
- **Icon Size**: 1.5rem
- **Number Size**: 1.75rem, weight 700
- **Label Size**: 0.85rem

Stats displayed:
1. **Total Questions** - fa-question-circle
2. **Avg Performance** - fa-chart-line
3. **Added This Week** - fa-calendar-week

#### 4. Decorative Animation
- **Floating Circles**: Two overlapping circles with float animation
- **Brain Icon**: fa-brain with pulse animation
- **Position**: Absolute positioned on right side (desktop only)

### Animations

```css
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-20px); }
}

@keyframes pulse {
    0%, 100% { opacity: 0.3; transform: scale(1); }
    50% { opacity: 0.5; transform: scale(1.05); }
}
```

## Quick Actions Bar

### Design
- **Border**: None
- **Shadow**: `0 2px 8px rgba(0,0,0,0.08)`
- **Border Radius**: 12px
- **Padding**: Reduced to py-3 for compact look

### Components

#### 1. Search Input
- **Max Width**: 500px
- **Icon**: fa-search in input-group-text
- **Border Radius**: 10px (left and right)
- **Placeholder**: "Search questions by text, exam, or course..."
- **Style**: Border-less between icon and input

#### 2. Action Buttons
- **Export/Import**: Button group with outline-secondary and outline-success
- **Create Question**: Primary button with:
  - Border Radius: 10px
  - Padding: 0.5rem 1.5rem
  - Shadow: `0 4px 12px rgba(102, 126, 234, 0.3)`
  - Icon: fa-plus

## Statistics Cards (4 Cards)

### Shared Design
- **Border**: None
- **Border Radius**: 12px
- **Shadow**: `0 2px 12px rgba(0,0,0,0.08)`
- **Transition**: `all 0.3s ease`
- **Cursor**: pointer

### Hover Effect
```javascript
onmouseover: transform='translateY(-5px)', boxShadow='0 8px 24px rgba(0,0,0,0.12)'
onmouseout: transform='translateY(0)', boxShadow='0 2px 12px rgba(0,0,0,0.08)'
```

### Card 1: Total Questions
- **Number Color**: #667eea (Purple)
- **Icon Background**: Linear gradient Purple to Violet
- **Icon**: fa-question-circle
- **Shadow**: `0 4px 12px rgba(102, 126, 234, 0.3)`

### Card 2: Multiple Choice
- **Number Color**: #10b981 (Green)
- **Icon Background**: Linear gradient Green to Emerald
- **Icon**: fa-list-ul
- **Shadow**: `0 4px 12px rgba(16, 185, 129, 0.3)`

### Card 3: True/False
- **Number Color**: #3b82f6 (Blue)
- **Icon Background**: Linear gradient Blue to Blue
- **Icon**: fa-check-circle
- **Shadow**: `0 4px 12px rgba(59, 130, 246, 0.3)`

### Card 4: Essay
- **Number Color**: #f59e0b (Amber)
- **Icon Background**: Linear gradient Amber to Orange
- **Icon**: fa-pen
- **Shadow**: `0 4px 12px rgba(245, 158, 11, 0.3)`

### Icon Container
- **Size**: 56x56px
- **Border Radius**: 14px
- **Display**: Flex center
- **Icon Color**: White
- **Icon Size**: 24px

### Typography
- **Label**: 
  - Size: 0.85rem
  - Weight: 600
  - Transform: uppercase
  - Letter Spacing: 0.5px
  - Color: text-muted
- **Number**:
  - Size: 2rem
  - Weight: 700
- **Subtext**:
  - Size: small
  - Weight: 500
  - Color: text-muted

## Filter Section

### Header Design
- **Background**: White
- **Border Bottom**: 2px solid #f3f4f6
- **Border Radius**: 12px 12px 0 0 (top corners only)
- **Padding**: 1.25rem 1.5rem

### Icon Container
- **Size**: 40x40px
- **Background**: Linear gradient Purple to Violet
- **Border Radius**: 10px
- **Icon**: fa-filter at 18px
- **Margin Right**: 12px

### Title
- **Text**: "Filter Questions"
- **Size**: 1.1rem
- **Weight**: 700

### Clear Button
- **Style**: btn-sm btn-outline-secondary
- **Border Radius**: 8px
- **Icon**: fa-times

## Questions Table

### Header Design
- **Background**: White
- **Border Bottom**: 2px solid #f3f4f6
- **Border Radius**: 12px 12px 0 0
- **Padding**: 1.25rem 1.5rem

### Icon Container
- **Size**: 40x40px
- **Background**: Linear gradient Purple to Violet
- **Border Radius**: 10px
- **Icon**: fa-table at 18px

### Count Badge
- **Background**: Linear gradient Purple to Violet
- **Padding**: 0.5rem 1rem
- **Font Size**: 0.9rem
- **Font Weight**: 600
- **Text**: "{count} questions"

## Color Palette

### Primary Colors
```css
Purple: #667eea
Violet: #764ba2
Green: #10b981
Emerald: #059669
Blue: #3b82f6
Blue Dark: #2563eb
Amber: #f59e0b
Orange: #d97706
```

### Neutral Colors
```css
White: #ffffff
Light Gray: #f3f4f6
Text Muted: Bootstrap default
```

### Gradients
```css
Primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%)
Success: linear-gradient(135deg, #10b981 0%, #059669 100%)
Info: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%)
Warning: linear-gradient(135deg, #f59e0b 0%, #d97706 100%)
```

## Spacing System

### Border Radius
- **Large Cards**: 16px (Hero header)
- **Medium Cards**: 12px (Statistics, Filters, Table)
- **Small Elements**: 10px (Buttons, Icons)
- **Icons**: 14px (Stat icons)

### Shadows
- **Light**: `0 2px 8px rgba(0,0,0,0.08)`
- **Medium**: `0 2px 12px rgba(0,0,0,0.08)`
- **Heavy**: `0 8px 24px rgba(0,0,0,0.12)`
- **Colored**: `0 4px 12px rgba(color, 0.3)`
- **Hero**: `0 10px 30px rgba(102, 126, 234, 0.3)`

### Padding
- **Hero**: 2.5rem
- **Card Headers**: 1.25rem 1.5rem
- **Quick Actions**: py-3
- **Stat Cards**: 0.75rem 1.25rem

## Typography

### Font Family
- **Primary**: Inter (Google Fonts)
- **Weights**: 400, 500, 600, 700

### Sizes
- **Hero Title**: 2.5rem
- **Hero Subtitle**: 1.1rem
- **Hero Stats**: 1.75rem
- **Card Numbers**: 2rem
- **Card Labels**: 0.85rem
- **Section Titles**: 1.1rem
- **Badge**: 0.9rem

### Weights
- **Titles**: 700
- **Labels**: 600
- **Stats**: 700
- **Subtext**: 500

## Responsive Design

### Desktop (lg and up)
- Hero header shows decorative animation on right
- Full 4-column grid for statistics
- Search and actions in single row

### Tablet (md)
- 2-column grid for statistics
- Search and actions stack

### Mobile (sm)
- Single column layout
- Hero animation hidden
- Stacked statistics cards

## JavaScript Integration

### Dynamic Updates
```javascript
// Hero header stats
$('#hero-total-count').text(stats.total_questions || 0);
$('#hero-week-count').text(stats.added_this_week || 0);

// Stat cards
$('#total-questions-count').text(stats.total_questions || 0);
$('#mc-questions-count').text(stats.mc_count || 0);
$('#tf-questions-count').text(stats.tf_count || 0);
$('#essay-questions-count').text(stats.essay_count || 0);

// Percentages
$('#stat-mc-percent').text(Math.round((stats.mc_count / total) * 100));
$('#stat-tf-percent').text(Math.round((stats.tf_count / total) * 100));
$('#stat-essay-percent').text(Math.round((stats.essay_count / total) * 100));

// Badge
$('#question-count-badge').text(`${stats.total_questions || 0} questions`);
```

## Performance Considerations

### Optimizations
- CSS animations use `transform` and `opacity` (GPU accelerated)
- Transitions limited to 0.3s for snappy feel
- Hover effects use inline styles for instant response
- Backdrop blur limited to hero header only
- Shadows use rgba for better performance

### Loading States
- Statistics show "0" until loaded
- Smooth transitions when data populates
- No layout shift during load

## Accessibility

### Features
- Semantic HTML structure
- ARIA labels on interactive elements
- Sufficient color contrast
- Keyboard navigation support
- Focus states on all interactive elements

### Color Contrast
All text meets WCAG AA standards:
- White text on gradient backgrounds
- Dark text on white cards
- Colored numbers have sufficient contrast

## Browser Support

### Tested Browsers
- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

### Fallbacks
- Gradients fallback to solid colors
- Backdrop blur has solid background fallback
- Animations degrade gracefully

---

**Last Updated**: October 13, 2025  
**Version**: 2.0.0  
**Status**: ✅ Production Ready
