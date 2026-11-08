const THEME_KEY = 'shop-theme';

export function getStoredTheme() {
    return localStorage.getItem(THEME_KEY);
}

export function getTheme() {
    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
}

export function applyTheme(theme) {
    document.documentElement.classList.toggle('dark', theme === 'dark');
    document.documentElement.style.colorScheme = theme;
    localStorage.setItem(THEME_KEY, theme);
    syncThemeToggleIcons(theme);
}

export function syncThemeToggleIcons(theme = getTheme()) {
    document.querySelectorAll('[data-theme-icon="sun"]').forEach((icon) => {
        icon.classList.toggle('hidden', theme !== 'dark');
    });

    document.querySelectorAll('[data-theme-icon="moon"]').forEach((icon) => {
        icon.classList.toggle('hidden', theme === 'dark');
    });
}

export function initThemeToggle() {
    syncThemeToggleIcons();

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        if (button.dataset.themeBound === 'true') {
            return;
        }

        button.dataset.themeBound = 'true';
        button.addEventListener('click', () => {
            applyTheme(getTheme() === 'dark' ? 'light' : 'dark');
        });
    });
}
