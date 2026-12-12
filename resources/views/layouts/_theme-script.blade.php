<!-- Dark mode detection script (must run before page renders) -->
<script @cspNonce>
    (function () {
        const apply = (isDark) => {
            document.documentElement.classList.toggle('dark', isDark);
            document.documentElement.dataset.theme = isDark ? 'mmdark' : 'mm';
        };
        const query = window.matchMedia('(prefers-color-scheme: dark)');
        apply(query.matches);
        query.addEventListener('change', (e) => apply(e.matches));
    })();
</script>
