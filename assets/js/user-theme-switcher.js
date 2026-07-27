/**
 * YBT User Theme Switcher
 * Light/dark mode for user-facing pages with localStorage persistence.
 * Loaded on all [ybt_*] shortcode pages.
 */
(function() {
    'use strict';

    const STORAGE_KEY = 'ybt_user_theme';
    const DARK_CLASS = 'ybt-theme-dark';
    const LIGHT_CLASS = 'ybt-theme-light';
    const body = document.body;

    // Read saved preference
    function getSavedTheme() {
        try {
            return localStorage.getItem(STORAGE_KEY) || 'system';
        } catch (e) {
            return 'system';
        }
    }

    // Save preference
    function saveTheme(mode) {
        try {
            localStorage.setItem(STORAGE_KEY, mode);
        } catch (e) { /* localStorage unavailable */ }
    }

    // Check system preference
    function isSystemDark() {
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    }

    // Apply theme
    function applyTheme(mode) {
        body.classList.remove(DARK_CLASS, LIGHT_CLASS);

        if (mode === 'dark' || (mode === 'system' && isSystemDark())) {
            body.classList.add(DARK_CLASS);
        } else if (mode === 'light') {
            body.classList.add(LIGHT_CLASS);
        }
        // system + light system = no class (defaults to light)
    }

    // Toggle between light and dark
    function toggleTheme() {
        var current = getSavedTheme();
        var next;
        if (current === 'light') {
            next = 'dark';
        } else if (current === 'dark') {
            next = 'system';
        } else {
            next = 'light';
        }
        saveTheme(next);
        applyTheme(next);
        updateToggleIcon(next);
    }

    // Toggle directly between light/dark (quick toggle)
    function quickToggle() {
        var isDark = body.classList.contains(DARK_CLASS);
        var next = isDark ? 'light' : 'dark';
        saveTheme(next);
        applyTheme(next);
        updateToggleIcon(next);
    }

    // Update toggle button icon
    function updateToggleIcon(mode) {
        var toggles = document.querySelectorAll('.ybt-theme-toggle');
        var isDark = body.classList.contains(DARK_CLASS);
        toggles.forEach(function(btn) {
            btn.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');
            btn.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
            // Update emoji
            btn.innerHTML = isDark ? '☀️' : '🌙';
        });
    }

    // Initialize toggle buttons
    function initToggles() {
        var toggles = document.querySelectorAll('.ybt-theme-toggle');
        toggles.forEach(function(btn) {
            btn.removeEventListener('click', quickToggle);
            btn.addEventListener('click', quickToggle);
        });
    }

    // Listen for system theme changes
    function listenSystem() {
        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function() {
                if (getSavedTheme() === 'system') {
                    applyTheme('system');
                    updateToggleIcon('system');
                }
            });
        }
    }

    // Init on DOM ready
    function init() {
        var mode = getSavedTheme();
        applyTheme(mode);
        initToggles();
        updateToggleIcon(mode);
        listenSystem();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // Expose for inline script access
    window.ybtToggleTheme = quickToggle;
})();
