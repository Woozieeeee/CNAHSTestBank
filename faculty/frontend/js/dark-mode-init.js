(function() {
    // Apply saved theme preference immediately to prevent flash of wrong theme
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-bs-theme', savedTheme);

    // Apply saved font size
    const savedFontSize = localStorage.getItem('fontSize') || 'medium';
    document.documentElement.classList.add(`font-${savedFontSize}`);
})();
