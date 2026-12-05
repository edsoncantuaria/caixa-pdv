const STORAGE_KEY = 'pos_theme';

function prefersDark() {
    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

export const posTheme = {
    init() {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved === 'dark' || (!saved && prefersDark())) {
            document.documentElement.classList.add('dark');
        }
    },
    toggle() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem(STORAGE_KEY, isDark ? 'dark' : 'light');
        window.dispatchEvent(new CustomEvent('pos-theme-changed', { detail: { dark: isDark } }));
    },
};
