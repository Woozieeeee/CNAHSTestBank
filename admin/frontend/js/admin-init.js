// Apply saved theme preference immediately to prevent flash of wrong theme
(function () {
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-bs-theme', savedTheme);

    // Apply High Contrast Mode
    const savedHighContrast = localStorage.getItem('highContrast') === 'true';
    if (savedHighContrast) {
        document.documentElement.classList.add('high-contrast');
        // We also add to body when DOM is ready, but adding to html (documentElement) covers early rendering
        document.addEventListener('DOMContentLoaded', () => {
            document.body.classList.add('high-contrast');
        });
    }

    // Apply saved font size
    const savedFontSize = localStorage.getItem('fontSize') || 'medium';
    const sizeMap = {
        'small': '14px',
        'medium': '16px',
        'large': '18px',
        'xlarge': '20px'
    };
    
    // Remove any existing font classes just in case
    document.documentElement.classList.remove(
        'font-small',
        'font-medium',
        'font-large',
        'font-xlarge'
    );
    document.documentElement.classList.add(`font-${savedFontSize}`);
    
    // Also apply to body for consistency with preferences.js
    if (document.body) {
        document.body.classList.remove(
            'font-small',
            'font-medium',
            'font-large',
            'font-xlarge'
        );
        document.body.classList.add(`font-${savedFontSize}`);
    } else {
        document.addEventListener('DOMContentLoaded', () => {
            document.body.classList.remove(
                'font-small',
                'font-medium',
                'font-large',
                'font-xlarge'
            );
            document.body.classList.add(`font-${savedFontSize}`);
            
            // Re-apply High Contrast to body
            if (savedHighContrast) {
                document.body.classList.add('high-contrast');
            }
        });
    }
    
    // Direct style injection for immediate effect
    if (sizeMap[savedFontSize]) {
        document.documentElement.style.fontSize = sizeMap[savedFontSize];
    }

    // Listen for storage events to sync across tabs
    window.addEventListener('storage', (event) => {
        if (event.key === 'theme') {
            const newTheme = event.newValue || 'light';
            document.documentElement.setAttribute('data-bs-theme', newTheme);
            
            // Dispatch custom event for in-page components (like toggles)
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: newTheme } }));
        }
        
        if (event.key === 'highContrast') {
            const isHighContrast = event.newValue === 'true';
            if (isHighContrast) {
                document.documentElement.classList.add('high-contrast');
                document.body.classList.add('high-contrast');
            } else {
                document.documentElement.classList.remove('high-contrast');
                document.body.classList.remove('high-contrast');
            }
            
            // Sync toggle if present
            const toggle = document.getElementById('highContrast');
            if (toggle) toggle.checked = isHighContrast;
        }

        if (event.key === 'fontSize') {
            const newSize = event.newValue || 'medium';
            // Reuse logic? simpler to just reload or re-apply
            document.documentElement.classList.remove('font-small', 'font-medium', 'font-large', 'font-xlarge');
            document.body.classList.remove('font-small', 'font-medium', 'font-large', 'font-xlarge');
            document.documentElement.classList.add(`font-${newSize}`);
            document.body.classList.add(`font-${newSize}`);
            if (sizeMap[newSize]) {
                document.documentElement.style.fontSize = sizeMap[newSize];
            }
            
            const select = document.getElementById('fontSize');
            if (select) select.value = newSize;
        }
    });
})();
