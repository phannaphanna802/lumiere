export function registerThemeToggle(Alpine) {
    Alpine.data('themeToggle', () => ({
        isDark: document.documentElement.dataset.theme === 'dark',
        toggle() {
            this.isDark = !this.isDark;
            const theme = this.isDark ? 'dark' : 'light';
            document.documentElement.dataset.theme = theme;

            const themeColor = document.querySelector('meta[name="theme-color"]');
            if (themeColor) {
                themeColor.content = this.isDark ? '#0B1320' : '#F7F5F2';
            }

            try {
                localStorage.setItem('store-theme', theme);
            } catch (error) {
                console.warn('Unable to save the theme preference.', error);
            }
        },
    }));
}
