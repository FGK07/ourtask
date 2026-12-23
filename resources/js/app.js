import Alpine from 'alpinejs';

const THEME_STORAGE_KEY = 'ourtask-theme';

Alpine.data('authThemeToggle', () => ({
    isDark: false,

    init() {
        this.isDark = document.documentElement.classList.contains('dark');
    },

    toggle() {
        this.isDark = !this.isDark;

        const root = document.documentElement;
        root.classList.toggle('dark', this.isDark);
        root.setAttribute('data-theme', this.isDark ? 'dark' : 'light');
        root.setAttribute('data-theme-mode', this.isDark ? 'dark' : 'light');

        try {
            localStorage.setItem(THEME_STORAGE_KEY, this.isDark ? 'dark' : 'light');
        } catch (error) {
            // Storage can be unavailable in private mode; the visual toggle still works.
        }
    },
}));

document.addEventListener('DOMContentLoaded', () => {
    if (!window.Livewire && !window.Alpine) {
        window.Alpine = Alpine;
        Alpine.start();
    }
});
