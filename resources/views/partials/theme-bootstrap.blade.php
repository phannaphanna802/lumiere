<script>
    (() => {
        let preference = null;

        try {
            preference = localStorage.getItem('store-theme');
        } catch (error) {
            console.warn('Unable to read the saved theme preference.', error);
        }

        const theme = preference === 'dark'
            || (preference !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches)
            ? 'dark'
            : 'light';

        document.documentElement.dataset.theme = theme;

        const themeColor = document.querySelector('meta[name="theme-color"]');
        if (themeColor) {
            themeColor.content = theme === 'dark' ? '#0B1320' : '#F7F5F2';
        }
    })();
</script>
