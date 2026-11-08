<script>
    (function () {
        const key = 'shop-theme';
        const stored = localStorage.getItem(key);
        const theme = stored === 'dark' ? 'dark' : 'light';

        document.documentElement.classList.toggle('dark', theme === 'dark');
        document.documentElement.style.colorScheme = theme;

        if (stored !== theme) {
            localStorage.setItem(key, theme);
        }
    })();
</script>
