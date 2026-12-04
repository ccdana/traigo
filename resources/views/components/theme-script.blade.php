{{-- Elige el tema antes de pintar: sin esto la página parpadea en claro. --}}
<meta name="color-scheme" content="light dark">
<script>
    (function () {
        var theme;
        try { theme = localStorage.getItem('traigo-theme'); } catch (error) {}
        if (theme !== 'dark' && theme !== 'light') {
            theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.dataset.theme = theme;
    })();
</script>
